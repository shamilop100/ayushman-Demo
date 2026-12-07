"""Build the monograph list of a pharmacopoeia library index (ai_research/library/api/index.json, .../upi/index.json)
from the volumes' PDF text (ticket 18, decision 6; first built by hand for ticket 16; the UPI, decision record 0002, E13).

A volume's "format" says how its pages are laid out:
- "api" (the default), the Ayurvedic Pharmacopoeia of India: a monograph starts on a page whose text begins with its
  printed number and heading ("54. Musta (Rz.)") and whose opening says what the drug consists of ("consist(s) of",
  "is the dried root of", "is a resin obtained from").
- "upi", the Unani Pharmacopoeia of India: a monograph page begins with the printed page number, the heading in
  capitals ("AAK") and an opening ("Drug Aak consists of", "is the dried"), or "OTHER NAMES" where the book prints
  no opening. Its number and name come from the contents list in the front matter ("1. Aak 3", matched by printed
  page).
- "scanned": a volume without a text layer; its monographs are entered by hand in the index's "by_hand" list,
  each with number, name, scientific_name, synonyms, volume and pages (and "note": why a name the book does not
  print is among the synonyms, e.g. the accepted name the Drug carries), and are taken as they are.
A monograph ends on the page before the next one, or before the appendices for the last one. The botanical name
is the first "of <Genus> <species>" (or "from ...", "on ...") in the opening, its epithet in lower case even where
the book capitalises it ("Pongamia Pinnata"), synonyms are the "Syn." names (an abbreviated
genus, "syn. A. lamarckii", takes the genus of the botanical name).
What the text cannot give (a book that names several source species, a misprinted number) is set in
the index's own "overrides" list: {"volume", "number", "note" (why), and the fields to set}, applied after parsing.
"""
import json
import re

HEADER = re.compile(r'\s*(\d{1,3})\s*\.\s+(\S[^\n]*)\n')
OPENING = re.compile(r'\bconsists?\b|\bis\s+the\s+dried|\bis\s+(?:the|a|an)\s+[^.]{0,120}?\b(?:of|from)\s+[A-Z]')
UPI_HEADER = re.compile(r'\s*(\d{1,3})\s*\n\s*([A-Z][A-Z\'() -]*[A-Z)])\s*\n')
UPI_OPENING = re.compile(r'\bconsists?\b|\bis\s+the\b|^\s*OTHER\s+NAMES', re.M)
CONTENTS_LINE = re.compile(r'^\s*(\d{1,3})\s*\.\s+(\S.*?)\s+(\d{1,3})\s*$', re.M)
SCIENTIFIC = re.compile(r'\b(?:of|from|on)\s+\.?([A-Z][a-z]+)\s+([A-Za-z][a-z]{2,}(?:-[a-z]{3,})?)')
SYNONYM = re.compile(r'\b[Ss]yn\.?\s*:?\s*([A-Z](?:[a-z]+|\.?))\s+([A-Za-z][a-z]{2,}(?:-[a-z]{3,})?)')
APPENDIX = re.compile(r'\s*(?:\d{1,3}\s*\n\s*)?APPENDI')
FRONT_MATTER_PAGES = 8  # contents, preface: never a monograph


def monographs(volume_id, pages, layout='api'):
    """The monographs of one volume from its pages' text (index 0 = PDF page 1), in page order.
    layout: the volume's "format", "api" or "upi" (a "scanned" volume has no text: no monographs)."""
    if layout == 'upi':
        starts = _upi_starts(pages)
    elif layout == 'api':
        starts = _api_starts(pages)
    else:
        return []
    if not starts:
        return []
    last = starts[-1][0]
    appendix = next((i + 1 for i, t in enumerate(pages) if i + 1 > last and APPENDIX.match(t)), len(pages) + 1)
    out = []
    for k, (page, number, title, text) in enumerate(starts):
        end = starts[k + 1][0] - 1 if k + 1 < len(starts) else appendix - 1
        flat = re.sub(r'\s+', ' ', text)
        sci = SCIENTIFIC.search(flat[:700])
        genus = sci.group(1) if sci else ''
        out.append({
            'number': number,
            'name': title,
            'scientific_name': sci.group(1) + ' ' + sci.group(2).lower() if sci else '',
            'synonyms': [_genus(a, genus) + ' ' + b.lower() for a, b in SYNONYM.findall(flat[:1500]) if _genus(a, genus)],
            'volume': volume_id,
            'pages': [page, end],
        })
    return out


def _genus(word, genus):
    """A synonym's genus: as written, or the botanical name's genus for an abbreviation of it ("A." or "A" for Argyreia)."""
    if len(word.rstrip('.')) > 1:
        return word
    return genus if genus and genus[0] == word[0] else ''


def _api_starts(pages):
    starts = []
    for i, text in enumerate(pages):
        if i < FRONT_MATTER_PAGES:
            continue
        m = HEADER.match(text)
        if m and OPENING.search(text[:900]):
            starts.append((i + 1, int(m.group(1)), m.group(2).strip(), text))
    return starts


def _upi_starts(pages):
    found = []
    for i, text in enumerate(pages):
        m = UPI_HEADER.match(text)
        if m and UPI_OPENING.search(text[:900]):
            found.append((i + 1, int(m.group(1)), m.group(2).strip(), text))
    if not found:
        return []
    contents = {}
    for text in pages[:found[0][0] - 1]:
        for number, name, printed in CONTENTS_LINE.findall(text):
            contents.setdefault(int(printed), (int(number), name.strip()))
    starts = []
    for k, (page, printed, heading, text) in enumerate(found):
        number, name = contents.get(printed, (k + 1, heading.title()))
        starts.append((page, number, name, text))
    return starts


def by_hand(entries, volumes):
    """The hand-entered monographs (the index's "by_hand" list) and what is wrong with them."""
    errors = []
    keys = ('number', 'name', 'scientific_name', 'synonyms', 'volume', 'pages')
    for e in entries:
        if not isinstance(e, dict) or any(k not in e for k in keys) or e['volume'] not in volumes \
                or not (isinstance(e['pages'], list) and len(e['pages']) == 2 and e['pages'][0] <= e['pages'][1]):
            errors.append('by_hand entry %r: needs %s, a volume listed in volumes and pages [first, last]'
                          % (e.get('name') if isinstance(e, dict) else e, ', '.join(keys)))
    return [] if errors else [{k: e[k] for k in keys + ('note',) if k in e} for e in entries], errors


def apply_overrides(found, overrides):
    """Set the fields an override gives on the monograph it names (volume + number); unknown ones are errors."""
    errors = []
    for o in overrides:
        hits = [m for m in found if m['volume'] == o.get('volume') and m['number'] == o.get('number')]
        if len(hits) != 1:
            errors.append('override %s #%s matches %d monographs' % (o.get('volume'), o.get('number'), len(hits)))
            continue
        for key, value in o.items():
            if key not in ('volume', 'number', 'note'):
                hits[0][key] = value
    return errors


def problems(found):
    """What a person should look at: monographs without a botanical name, and unusually long page ranges."""
    out = []
    for m in found:
        if not m['scientific_name']:
            out.append('%s #%d %s: no botanical name found' % (m['volume'], m['number'], m['name']))
        if m['pages'][1] - m['pages'][0] > 4:
            out.append('%s #%d %s: %d pages long' % (m['volume'], m['number'], m['name'], m['pages'][1] - m['pages'][0] + 1))
    return out


def dumps(index):
    """index.json as written: 2-space indent, lists of plain values on one line."""
    def enc(v, depth):
        pad = '  ' * (depth + 1)
        if isinstance(v, dict):
            if not v:
                return '{}'
            items = ['%s%s: %s' % (pad, json.dumps(k, ensure_ascii=False), enc(x, depth + 1)) for k, x in v.items()]
            return '{\n' + ',\n'.join(items) + '\n' + '  ' * depth + '}'
        if isinstance(v, list):
            if all(not isinstance(x, (dict, list)) for x in v):
                return '[' + ', '.join(json.dumps(x, ensure_ascii=False) for x in v) + ']'
            return '[\n' + ',\n'.join(pad + enc(x, depth + 1) for x in v) + '\n' + '  ' * depth + ']'
        return json.dumps(v, ensure_ascii=False)
    return enc(index, 0) + '\n'
