"""Build the monograph list of the pharmacopoeia library (ai_research/library/api/index.json) from the
volumes' PDF text (ticket 18, decision 6; first built by hand for ticket 16).

A monograph starts on a page whose text begins with its printed number and heading ("54. Musta (Rz.)")
and whose opening says what the drug "consists" of or "is the dried" part of a plant; it ends on the
page before the next monograph, or before the appendices for the last one. The botanical name is the
first "of <Genus> <species>" in the opening, synonyms are the "Syn." names.
What the text cannot give (a book that names several source species, a misprinted number) is set in
the index's own "overrides" list: {"volume", "number", "note" (why), and the fields to set}, applied after parsing.
"""
import json
import re

HEADER = re.compile(r'\s*(\d{1,3})\s*\.\s+(\S[^\n]*)\n')
OPENING = re.compile(r'\bconsists\b|\bis\s+the\s+dried')
SCIENTIFIC = re.compile(r'\bof\s+\.?([A-Z][a-z]+)\s+([a-z]{3,})')
SYNONYM = re.compile(r'Syn\.?\s*:?\s*([A-Z][a-z]+)\s+([a-z]+)')
APPENDIX = re.compile(r'\s*APPENDI')
FRONT_MATTER_PAGES = 8  # contents, preface: never a monograph


def monographs(volume_id, pages):
    """The monographs of one volume from its pages' text (index 0 = PDF page 1), in page order."""
    starts = []
    for i, text in enumerate(pages):
        if i < FRONT_MATTER_PAGES:
            continue
        m = HEADER.match(text)
        if m and OPENING.search(text[:900]):
            starts.append((i + 1, int(m.group(1)), m.group(2).strip(), text))
    if not starts:
        return []
    last = starts[-1][0]
    appendix = next((i + 1 for i, t in enumerate(pages) if i + 1 > last and APPENDIX.match(t)), len(pages) + 1)
    out = []
    for k, (page, number, title, text) in enumerate(starts):
        end = starts[k + 1][0] - 1 if k + 1 < len(starts) else appendix - 1
        flat = re.sub(r'\s+', ' ', text)
        sci = SCIENTIFIC.search(flat[:700])
        out.append({
            'number': number,
            'name': title,
            'scientific_name': sci.group(1) + ' ' + sci.group(2) if sci else '',
            'synonyms': [a + ' ' + b for a, b in SYNONYM.findall(flat[:1500])],
            'volume': volume_id,
            'pages': [page, end],
        })
    return out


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
