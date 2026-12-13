r"""The formulations of the Ayurvedic Formulary of India (AFI) that contain a Drug (ticket 10, decision record 0002,
E13; E15.6, ticket 19): what the researcher reads for `important_formulations`, so it never reads the 756-page book.

The Drug is given as the task line's "Common name | Scientific name" (or a bare scientific name); the lookup uses the
scientific name, the scientific names and the Sanskrit heading of the Drug's API monographs, and any `--name` given
(a Sanskrit or common name as the AFI prints it, e.g. --name Mustaka). Formulations named after the Drug come first.
The book states no formulation's place for a Drug, so every one is "Unclassified" (decision record 0002, E15.6: Main or
Minor only when a source states it); "relationship" is "Named after the Drug" (the index's `main`: nothing more) or
"Contains it as an ingredient".

  .venv\Scripts\python tools\ai\afi_formulations.py "Musta | Cyperus rotundus" [--name <Sanskrit name> ...]
      [--out ai_research\out\afi\cyperus-rotundus.json] [--afi <index.json>] [--api <index.json>]

Writes JSON (to --out, else stdout): {"drug", "volume", "count", "named_after_count", "formulations": [{"number",
"name", "reference", "pages", "ingredient", "part", "amount", "position", "relationship", "classification",
"source": {"url": "", "label", "page", "library"}}]}.
`source` is the citation to copy: the label carries the printed page (the e-book's printed pages are its PDF pages)
of the page the ingredient is listed on. Exit 1 only when the index cannot be read; no formulation is not an error.
"""
import json
import os
import sys

from drugai import cli
from drugai import library as lib
from drugai.export import INGREDIENT, NAMED_AFTER, UNCLASSIFIED


def lookup(drug, names, formulary, library):
    """The JSON document for one Drug: every formulation containing it, those named after it first."""
    scientific = drug.split('|')[-1].strip()
    seen = {}
    for name in [scientific] + list(names):
        for hit in lib.formulations_containing(name, formulary, library):
            seen.setdefault(hit['number'] + '|' + hit['name'], hit)
    hits = list(seen.values())
    hits = [h for h in hits if h['named_after']] + [h for h in hits if not h['named_after']]
    volumes = sorted(formulary['volumes'])
    return {
        'drug': drug,
        'volume': volumes[0] if len(volumes) == 1 else volumes,
        'count': len(hits),
        'named_after_count': sum(1 for h in hits if h['named_after']),
        'formulations': [{
            'number': h['number'], 'name': h['name'], 'reference': h['reference'], 'pages': h['pages'],
            'ingredient': h['ingredient'], 'part': h['part'], 'amount': h['amount'], 'position': h['position'],
            'relationship': NAMED_AFTER if h['named_after'] else INGREDIENT, 'classification': UNCLASSIFIED,
            'source': {'url': '', 'label': '%s, p. %d' % (h['volume_label'], h['page']), 'page': h['page'],
                       'library': h['volume']},
        } for h in hits],
    }


def main(argv):
    cli.setup()
    args = argv[1:]
    drug = out = afi_path = api_path = None
    names = []
    i = 0
    while i < len(args):
        a = args[i]
        if a in ('--out', '--afi', '--api', '--name') and i + 1 < len(args):
            value = args[i + 1]
            i += 1
            if a == '--out':
                out = value
            elif a == '--afi':
                afi_path = value
            elif a == '--api':
                api_path = value
            else:
                names.append(value)
        elif a[:2] != '--' and drug is None:
            drug = a
        else:
            drug = None
            break
        i += 1
    if not drug or not drug.split('|')[-1].strip():
        cli.err('Usage: .venv\\Scripts\\python tools\\ai\\afi_formulations.py "<Common name | Scientific name>" '
                '[--name <Sanskrit name> ...] [--out <file>] [--afi <index.json>] [--api <index.json>]\n')
        return 1
    try:
        formulary = lib.load_formulary(afi_path)
        library = lib.load(api_path) if api_path else lib.load()
    except lib.LibraryError as e:
        cli.err('afi_formulations: %s\n' % e)
        return 1
    text = json.dumps(lookup(drug, names, formulary, library), ensure_ascii=False, indent=2) + '\n'
    if out is None:
        cli.out(text)
        return 0
    os.makedirs(os.path.dirname(os.path.abspath(out)), exist_ok=True)
    if not cli.write(out, text):
        cli.err('afi_formulations: cannot write %s\n' % out)
        return 1
    doc = json.loads(text)
    cli.out('Wrote %d formulations (%d named after the Drug) to %s\n' % (doc['count'], doc['named_after_count'], out))
    return 0


if __name__ == '__main__':
    sys.exit(main(sys.argv))
