r"""The pages of the flora library that name a Drug (ticket 14, decision record 0002, E15.1): what the researcher reads
for the description (habit, stem or bark, leaves, flowers, fruit, seed, distribution) and the part used, so it never
searches a 700-page volume.

The Drug is given as the task line's "Common name | Scientific name" (or a bare scientific name); the lookup uses the
scientific name, the scientific names and synonyms of the Drug's API and UPI monographs (Almond: the UPI gives
Amygdalus communis, the name the Flora of British India prints), and any `--name` given (another synonym).

  .venv\Scripts\python tools\ai\flora_pages.py "Almond | Prunus dulcis" [--name <synonym> ...]
      [--out ai_research\out\flora\prunus-dulcis.json] [--flora <index.json>] [--api <index.json>]

Writes JSON (to --out, else stdout): {"drug", "names", "count", "pages": [{"volume", "page", "printed_page",
"matched_on", "source": {"url": "", "label", "page", "library"}}], "missing": [ids of volumes whose PDF is not here]}. `source` is the citation to copy: the label carries
the printed page, `page` the PDF page to read. The first run on a volume reads its PDF's text layer (a minute or two)
and caches it beside the PDF. Exit 1 only when the index or a volume cannot be read; no page, or a volume whose PDF
is not on this computer (skipped, listed in "missing"), is not an error.
"""
import json
import os
import sys

from drugai import cli
from drugai import library as lib


def names_of(drug, extra, library):
    """The scientific name, the names of the Drug's pharmacopoeia monographs, then the extra names; each once."""
    scientific = drug.split('|')[-1].strip()
    names = [scientific]
    for m in library['monographs']:
        if lib.monograph_is_for(m, scientific):
            synonyms = m.get('synonyms') or []
            names += [m['scientific_name']] + (synonyms if isinstance(synonyms, list) else [synonyms])
    names += list(extra)
    seen = set()
    out = []
    for n in names:
        key = lib.name_key(n)
        if key and key not in seen:
            seen.add(key)
            out.append(n.strip())
    return out


def lookup(drug, extra, flora, library):
    names = names_of(drug, extra, library)
    pages = lib.flora_pages(names, flora)
    return {'drug': drug, 'names': names, 'count': len(pages), 'pages': pages, 'missing': lib.flora_missing(flora)}


def main(argv):
    cli.setup()
    args = argv[1:]
    drug = out = flora_path = api_path = None
    extra = []
    i = 0
    while i < len(args):
        a = args[i]
        if a in ('--out', '--flora', '--api', '--name') and i + 1 < len(args):
            value = args[i + 1]
            i += 1
            if a == '--out':
                out = value
            elif a == '--flora':
                flora_path = value
            elif a == '--api':
                api_path = value
            else:
                extra.append(value)
        elif a[:2] != '--' and drug is None:
            drug = a
        else:
            drug = None
            break
        i += 1
    if not drug or not drug.split('|')[-1].strip():
        cli.err('Usage: .venv\\Scripts\\python tools\\ai\\flora_pages.py "<Common name | Scientific name>" '
                '[--name <synonym> ...] [--out <file>] [--flora <index.json>] [--api <index.json>]\n')
        return 1
    try:
        flora = lib.load_flora(flora_path)
        library = lib.load(api_path) if api_path else lib.load()
        doc = lookup(drug, extra, flora, library)
    except lib.LibraryError as e:
        cli.err('flora_pages: %s\n' % e)
        return 1
    text = json.dumps(doc, ensure_ascii=False, indent=2) + '\n'
    if out is None:
        cli.out(text)
        return 0
    os.makedirs(os.path.dirname(os.path.abspath(out)), exist_ok=True)
    if not cli.write(out, text):
        cli.err('flora_pages: cannot write %s\n' % out)
        return 1
    cli.out('Wrote %d flora pages to %s\n' % (doc['count'], out))
    return 0


if __name__ == '__main__':
    sys.exit(main(sys.argv))
