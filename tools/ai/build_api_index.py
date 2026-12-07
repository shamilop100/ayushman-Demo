"""Rebuild the monographs of a pharmacopoeia library index from its PDFs (ticket 18, decision 6; the UPI,
decision record 0002, E13).

Reads an index (default ai_research/library/api/index.json; the UPI's is ai_research/library/upi/index.json): its
volumes, overrides and by_hand monographs. Extracts the text of each volume's PDF from the same folder, finds the
monographs as the volume's "format" says ("api", the default; "upi"; "scanned": no text, its monographs are the
index's "by_hand" entries) and writes them back into the index.
To add a volume: put the PDF in the folder, add it to "volumes" (id, label, file, downloaded_from, format),
and run this. --check compares with the current index and writes nothing (exit 1 if it differs).

  .venv\\Scripts\\python tools\\ai\\build_api_index.py [--index ai_research\\library\\upi\\index.json] [--check]
"""
import os
import sys

from pypdf import PdfReader

from drugai import api_index
from drugai import cli
from drugai import library as lib


def main(argv):
    cli.setup()
    args = argv[1:]
    path = lib.default_path()
    check = False
    i = 0
    while i < len(args):
        if args[i] == '--index' and i + 1 < len(args):
            path = args[i + 1]
            i += 1
        elif args[i] == '--check':
            check = True
        else:
            cli.err('Usage: .venv\\Scripts\\python tools\\ai\\build_api_index.py [--index <index.json>] [--check]\n')
            return 1
        i += 1
    index = cli.read_json(path)
    if not isinstance(index, dict) or not isinstance(index.get('volumes'), list):
        cli.err('build_api_index: cannot read %s ({"volumes": [...]})\n' % path)
        return 1
    folder = os.path.dirname(os.path.abspath(path))
    found = []
    for v in index['volumes']:
        pdf = os.path.join(folder, v['file'])
        if not os.path.isfile(pdf):
            cli.err('build_api_index: %s: %s is not in %s\n' % (v['id'], v['file'], folder))
            return 1
        layout = v.get('format', 'api')
        if layout not in ('api', 'upi', 'scanned'):
            cli.err('build_api_index: %s: format must be api, upi or scanned\n' % v['id'])
            return 1
        if layout == 'scanned':
            cli.out('%s: scanned, monographs entered by hand\n' % v['id'])
            continue
        pages = [(p.extract_text() or '') for p in PdfReader(pdf).pages]
        mono = api_index.monographs(v['id'], pages, layout)
        cli.out('%s: %d pages, %d monographs\n' % (v['id'], len(pages), len(mono)))
        found += mono
    errors = api_index.apply_overrides(found, index.get('overrides', []))
    hand, hand_errors = api_index.by_hand(index.get('by_hand', []), [v['id'] for v in index['volumes']])
    errors += hand_errors
    order = [v['id'] for v in index['volumes']]
    found = sorted(found + hand, key=lambda m: (order.index(m['volume']), m['pages'][0]))
    for e in errors:
        cli.err('build_api_index: %s\n' % e)
    if errors:
        return 1
    for p in api_index.problems(found):
        cli.out('check by hand: %s\n' % p)
    index['monographs'] = found
    text = api_index.dumps(index)
    if check:
        same = cli.read(path) == text
        cli.out('index is current\n' if same else 'index differs from the PDFs (run without --check to rewrite it)\n')
        return 0 if same else 1
    if not cli.write(path, text):
        cli.err('build_api_index: cannot write %s\n' % path)
        return 1
    lib.load(path)  # the result must load
    cli.out('Wrote %d monographs to %s\n' % (len(found), path))
    return 0


if __name__ == '__main__':
    sys.exit(main(sys.argv))
