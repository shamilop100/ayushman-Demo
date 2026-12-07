r"""Rebuild the formulations of the Ayurvedic Formulary of India library index from its PDF (ticket 10, decision record
0002, E13).

Reads ai_research/library/afi/index.json (its volumes and "names"), extracts the text of each volume's PDF from the
same folder, finds every formulation with its ingredients and pages, names each ingredient's botanical name from the
API index (the same Sanskrit heading) or from the AFI index's own "names" list, and writes them back into index.json.
--check compares with the current index and writes nothing (exit 1 if it differs). --api is the pharmacopoeia index
the botanical names come from (default: ai_research/library/api/index.json).

  .venv\\Scripts\\python tools\\ai\\build_afi_index.py [--index ai_research\\library\\afi\\index.json] [--api <index.json>] [--check]
"""
import os
import sys

from pypdf import PdfReader

from drugai import afi_index
from drugai import cli
from drugai import library as lib


def main(argv):
    cli.setup()
    args = argv[1:]
    path = lib.formulary_path()
    api_path = lib.default_path()
    check = False
    i = 0
    while i < len(args):
        if args[i] == '--index' and i + 1 < len(args):
            path = args[i + 1]
            i += 1
        elif args[i] == '--api' and i + 1 < len(args):
            api_path = args[i + 1]
            i += 1
        elif args[i] == '--check':
            check = True
        else:
            cli.err('Usage: .venv\\Scripts\\python tools\\ai\\build_afi_index.py [--index <index.json>] [--api <index.json>] [--check]\n')
            return 1
        i += 1
    index = cli.read_json(path)
    if not isinstance(index, dict) or not isinstance(index.get('volumes'), list):
        cli.err('build_afi_index: cannot read %s ({"volumes": [...]})\n' % path)
        return 1
    api = cli.read_json(api_path)
    monographs = api.get('monographs', []) if isinstance(api, dict) else []
    folder = os.path.dirname(os.path.abspath(path))
    found = []
    for v in index['volumes']:
        pdf = os.path.join(folder, v['file'])
        if not os.path.isfile(pdf):
            cli.err('build_afi_index: %s: %s is not in %s\n' % (v['id'], v['file'], folder))
            return 1
        pages = [(p.extract_text() or '') for p in PdfReader(pdf).pages]
        items = afi_index.formulations(pages)
        for f in items:
            f['volume'] = v['id']
        cli.out('%s: %d pages, %d formulations\n' % (v['id'], len(pages), len(items)))
        found += items
    afi_index.scientific_names(found, index.get('names', []), monographs)
    for p in afi_index.problems(found):
        cli.out('check by hand: %s\n' % p)
    named = sum(1 for f in found for g in f['ingredients'] if g['scientific_name'])
    total = sum(len(f['ingredients']) for f in found)
    cli.out('%d of %d ingredient lines have a botanical name\n' % (named, total))
    index['names'] = index.get('names', [])
    index['formulations'] = found
    text = afi_index.dumps(index)
    if check:
        same = cli.read(path) == text
        cli.out('index is current\n' if same else 'index differs from the PDF (run without --check to rewrite it)\n')
        return 0 if same else 1
    if not cli.write(path, text):
        cli.err('build_afi_index: cannot write %s\n' % path)
        return 1
    lib.load_formulary(path)  # the result must load
    cli.out('Wrote %d formulations to %s\n' % (len(found), path))
    return 0


if __name__ == '__main__':
    sys.exit(main(sys.argv))
