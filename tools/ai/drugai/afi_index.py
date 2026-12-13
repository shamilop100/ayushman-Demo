"""Build the formulation list of the Ayurvedic Formulary of India (AFI) library index
(ai_research/library/afi/index.json) from the PDF text (ticket 10; decision record 0002, E13).

The e-book (Part I, Part A, compound formulations) is laid out as: a section per dosage form ("1. ASAVA AND ARISHTA",
page starts "1. <NAME>" then the same name again), a list of the section's formulations, then one entry per
formulation:

    1 :  1  ABHAYËRIâTA                      <- "<section> : <number>  <NAME>"
    (BhaiÀajyaratn¡val¢, Ar¿orog¡dhik¡ra: 105-110)       <- its classical reference
    <Devanagari verse, unreadable text>
     1. Abhay¡ (Har¢tak¢)    (P.)    4.800 kg   <- ingredient: official name, (common name), (part used), quantity
     2. M¤dv¢k¡ (Dr¡kÀ¡)     (Dr.Fr.) 2.400 kg
    Dose ... Anup¡na ... Important Therapeutic Uses ...

A formulation keeps its printed number ("1:1"), name, reference, PDF pages (the e-book's printed page numbers are the PDF
pages) and its ingredients. The book prints Sanskrit names only, in a legacy font whose diacritics are single odd
characters (¡ = ā, ¢ = ī, ¸ = ṇ ...): `decode` turns them into standard transliteration and `key` into the plain
lower-case spelling a Drug is looked up by. Latin names are not in the e-book: `scientific_names` takes them from the
pharmacopoeia index (an API monograph's heading is the same Sanskrit name) and from the AFI index's own "names" list
({"ingredient", "scientific_name", "note"}), which the builder keeps.

An ingredient is "main" for a formulation when the formulation is named after it (Mustakāriṣṭa: Mustaka). The book
never states a role, so "main" means "named after" and nothing more: it is the formulation's relationship to the Drug,
never its classification (decision record 0002, E15.6: Main or Minor only when a source states it).
"""
import json
import re
import unicodedata

# the e-book's legacy font: one character for each transliteration diacritic
LEGACY = {
    '¡': 'ā', '¢': 'ī', '£': 'ū', '¤': 'ṛ', '¥': 'ṝ', '·': 'ḍ', '¸': 'ṇ', '¶': 'ṭ', '´': 'ṅ', 'À': 'ṣ', '¿': 'ś',
    'Æ': 'ṃ', 'ê': 'ṃ', 'µ': 'ñ', 'Å': 'ḥ', 'é': 'ḥ', '®': 'ē', '°': 'ō',
    'Ë': 'Ā', 'Ì': 'Ī', 'Í': 'Ū', 'Î': 'Ṛ', 'Ú': 'Ḍ', 'Û': 'Ṇ', 'Ù': 'Ṭ', 'â': 'Ṣ', 'á': 'Ś', '×': 'Ṅ', 'Ø': 'Ñ',
}
LEGACY_TABLE = {ord(k): v for k, v in LEGACY.items()}

SECTION_INTRO = re.compile(r'\A\s*(\d{1,2})\s*\.\s+([^a-z\n]*[A-Z][^a-z\n]*)\n\s*\1\s*\.\s+[^a-z\n]*[A-Z][^a-z\n]*\n')
HEADER = re.compile(r'^[ \t]*(\d{1,2})[ \t]*:[ \t]*(\d{1,3})[ \t]+(\S[^\n]*?)[ \t]*$', re.M)
TITLE_ONLY = re.compile(r'\A[ \t]*([^\n(][^\n]*?)[ \t]*\n[ \t]*\(([^\n]*)\)[ \t]*\n')
REFERENCE = re.compile(r'\(\s*([^()]*?(?:\([^()]*\)[^()]*?)*)\s*\)\s*\n', re.S)
ITEM = re.compile(r'(?m)^[ \t]*(\d{1,3})[ \t]*\.[ \t]+(?=\S)')
BLOCK_END = re.compile(r'(?m)^[ \t]*(?:Dose\b|Special\s+Method|Method\b|Direction|Anup|Important\s+Therapeutic|Note\b)')
PRAKSHEPA = re.compile(r'(?mi)^[ \t]*Prak\S*pa\s+dravya\s*:\s*(.+)$')
SYNONYM_IN_NAME = re.compile(r'\(\s*[Ss]ynonyms?\s*:?\s*([^)]*)\)')
PAGE_NUMBER = re.compile(r'\n[ \t]*\d{1,3}[ \t]*\Z')
ABBREVIATION_LINE = re.compile(r'^\s*\d{1,3}\s*\(\s*([A-Za-z][A-Za-z./ ]*?)\s*\)\s+\S', re.M)


def decode(text):
    """The e-book's legacy-font characters as standard transliteration (Vi·a´ga -> Viḍaṅga)."""
    return text.translate(LEGACY_TABLE)


def key(text):
    """The plain spelling a name is looked up by: no diacritics, lower case, "sh" as "s", "ch" as "c", "w" as "v", "ee" as "i",
    "oo" as "u" (Aśvagandhā, Ashwagandha and Aswagandha are one key)."""
    s = unicodedata.normalize('NFKD', decode(text))
    s = ''.join(c for c in s if not unicodedata.combining(c)).lower()
    s = re.sub(r'[^a-z ]+', ' ', s)
    s = re.sub(r'sh', 's', s).replace('ch', 'c').replace('w', 'v').replace('ee', 'i').replace('oo', 'u')
    return re.sub(r'\s+', ' ', s).strip()


def part_abbreviations(pages):
    """The book's own list of plant-part abbreviations ("Abbreviations for Parts of Plants": "1 (A.R. ) Arial Roots"),
    as a set of upper-case tokens without dots or spaces."""
    found = set()
    for text in pages[:20]:
        if 'Abbreviations for Parts of Plants' not in text and not found:
            continue
        for abbr in ABBREVIATION_LINE.findall(text):
            found.add(_token(abbr))
    return found


def _token(s):
    return re.sub(r'[\s.]+', '', s).upper()


def _is_part(group, abbreviations):
    """Is a bracketed word the part used ("Rt./St.Bk.", "P.") and not a common name ("Harītakī")?"""
    pieces = [_token(p) for p in group.split('/')]
    return all(p and (p in abbreviations or p == 'RESIN') for p in pieces)


def formulations(pages, first_page=1):
    """The formulations of the e-book from its pages' text (index 0 = PDF page 1), in book order."""
    abbreviations = part_abbreviations(pages)
    found = []   # {'section', 'number', 'title', 'text': [(page, chunk)]}
    current = None
    section = None
    for i, raw in enumerate(pages):
        page = i + 1
        if page < first_page:
            continue
        text = PAGE_NUMBER.sub('', raw.rstrip())
        intro = SECTION_INTRO.match(text)
        if intro:
            section, current = int(intro.group(1)), None   # its list of formulations belongs to none of them
        marks = [(m.start(), m.end(), int(m.group(1)), int(m.group(2)), m.group(3)) for m in HEADER.finditer(text)]
        if current is not None and not marks and not text.strip():
            continue
        if not marks and current is None and section is not None:
            # a section's first formulation can carry no number ("GUÚÍCÌ SATTVA" at the top of the page)
            m = TITLE_ONLY.match(text)
            if m and ITEM.search(text):
                number = 1 + sum(1 for f in found if f['section'] == section)
                current = {'section': section, 'number': number, 'title': m.group(1), 'text': []}
                found.append(current)
                current['text'].append((page, text))
                continue
        pos = 0
        for start, end, sec, number, title in marks:
            before = text[pos:start]
            if current is not None and before.strip():
                current['text'].append((page, before))
            current = {'section': sec, 'number': number, 'title': title, 'text': []}
            found.append(current)
            section = sec
            pos = end
        tail = text[pos:]
        if current is not None and tail.strip():
            current['text'].append((page, tail))
    return [_formulation(f, abbreviations) for f in found]


def _formulation(f, abbreviations):
    pages = [p for p, _ in f['text']]
    body, starts = '', []   # the entry's text, and where each page's text starts in it
    for page, chunk in f['text']:
        starts.append((len(body), page))
        body += chunk + '\n'
    name, synonyms = _name(f['title'])
    return {
        'number': '%d:%d' % (f['section'], f['number']),
        'name': name,
        'synonyms': synonyms,
        'reference': _reference(body),
        'volume': None,
        'pages': [min(pages), max(pages)] if pages else [0, 0],
        'ingredients': ingredients(body, name, abbreviations, starts),
    }


def _name(title):
    synonyms = []
    for m in SYNONYM_IN_NAME.finditer(title):
        synonyms += [decode(s).strip().title() for s in re.split(r'[,;]', m.group(1)) if s.strip()]
    plain = SYNONYM_IN_NAME.sub('', title)
    plain = re.sub(r'\s*\([^)]*\)\s*$', '', plain)
    return ' '.join(w[:1].upper() + w[1:].lower() for w in decode(plain).split()), synonyms


def _reference(body):
    m = REFERENCE.search(body)
    return re.sub(r'\s+', ' ', decode(m.group(1))).strip() if m else ''


def ingredients(body, formulation_name, abbreviations, page_starts=()):
    """The ingredients of one formulation's text: [{name, also, part, amount, page, main}] in the order of the book.
    page_starts: [(offset in body, page)], to say on which page each ingredient is printed."""
    first = ITEM.search(body)
    if not first:
        return []
    block = body[first.start():]
    end = BLOCK_END.search(block)
    block = block[:end.start()] if end else block
    out = []
    expected = 1
    cuts = []
    for m in ITEM.finditer(block):
        if int(m.group(1)) == expected:   # list items are numbered 1, 2, 3 ...; a stray "2." in a note is not one
            cuts.append(m)
            expected += 1
    for k, m in enumerate(cuts):
        text = block[m.end():cuts[k + 1].start() if k + 1 < len(cuts) else len(block)]
        item = _ingredient(re.sub(r'\s+', ' ', text).strip(), abbreviations)
        if item:
            item['page'] = _page_at(first.start() + m.start(), page_starts)
            out.append(item)
    for m in PRAKSHEPA.finditer(body):
        for piece in re.split(r',(?![^()]*\))', m.group(1)):
            item = _ingredient(piece.strip(' .'), abbreviations)
            if item:
                item['amount'] = 'Prakṣepa dravya'
                item['page'] = _page_at(m.start(), page_starts)
                out.append(item)
    stem = key(formulation_name)
    for item in out:
        item['main'] = _named_after(stem, item['name'])
    return out


def _page_at(offset, page_starts):
    page = page_starts[0][1] if page_starts else 0
    for start, p in page_starts:
        if start <= offset:
            page = p
    return page


def _ingredient(text, abbreviations):
    """"Abhay¡ (Har¢tak¢) (P.) 4.800 kg" -> name Abhayā, also [Harītakī], part P., amount 4.800 kg."""
    if not text:
        return None
    amount = ''
    # the amount starts at the first quantity-looking token after the name ("4.800 kg", "1 Part", "Q.S. for mardana")
    m = next((c for c in re.finditer(r'(?:(?<=\s)|^)(Q\.?\s*S\.?|\d[\d.,/]*)(?=\s|$)', text) if c.start() > 0), None)
    head = text
    if m:
        head, amount = text[:m.start()].strip(), re.sub(r'\s+', ' ', text[m.start():]).strip()
    part = ''
    also = []
    groups = list(re.finditer(r'\(([^()]*)\)', head))
    for g in groups:
        inner = g.group(1).strip()
        if _is_part(inner, abbreviations):
            part = re.sub(r'\s+', '', inner)
        elif inner:
            also += [decode(a).strip() for a in re.split(r'[,/]| or ', inner) if a.strip()]
    name = decode(re.sub(r'\([^()]*\)', ' ', head))
    name = re.sub(r'\s+', ' ', name).strip(' -–.,;')
    if not name or not re.search(r'[A-Za-zāīūṛṣśṭḍṇṅñ]', name):
        return None
    return {'name': name, 'also': also, 'part': part, 'amount': amount}


def named_after(formulation_name, drug_name):
    """Is the formulation named after this name of a Drug ("Mustakarishta", "Musta")? The relationship of decision
    record 0002, E15.6, never its classification. A name of more than one word is never a formulation's stem."""
    return _named_after(key(formulation_name), drug_name)


def _named_after(stem, ingredient_name):
    k = key(ingredient_name)
    if not k or ' ' in k:
        return False
    base = re.sub(r'[aiu]+$', '', k)
    return len(base) >= 3 and stem.replace(' ', '').startswith(base)


def scientific_names(items, names, monographs):
    """Add `scientific_name` to every ingredient: the index's own "names" list first ({"ingredient", "scientific_name"}),
    then a pharmacopoeia monograph whose heading is the ingredient's name or one of its common names. The monographs
    are the API index's ({name: "Musta (Rz.)", scientific_name}). An ingredient the books do not name stays ''."""
    table = {}
    for m in monographs:
        heading = key(re.sub(r'\([^)]*\)', ' ', m['name']))
        if heading and m['scientific_name']:
            table.setdefault(heading, m['scientific_name'])
    for n in names:
        table[key(n['ingredient'])] = n['scientific_name']
    for f in items:
        for ing in f['ingredients']:
            ing['scientific_name'] = ''
            for candidate in [ing['name']] + ing['also']:
                found = table.get(key(candidate))
                if found:
                    ing['scientific_name'] = found
                    break
    return items


def problems(items):
    """What a person should look at: formulations with no ingredients, a number out of order, a reference not found."""
    out = []
    seen = {}
    for f in items:
        label = '%s %s' % (f['number'], f['name'])
        if not f['ingredients']:
            out.append('%s: no ingredients found' % label)
        if not f['reference']:
            out.append('%s: no classical reference found' % label)
        if f['number'] in seen:
            out.append('%s: number printed twice in the book (also %s)' % (label, seen[f['number']]))
        seen[f['number']] = f['name']
    return out


def dumps(index):
    """index.json as written: 2-space indent; a formulation's ingredients one to a line, every other list of plain
    values and every dict of plain values on one line."""
    def plain(v):
        return not isinstance(v, (dict, list)) or (isinstance(v, list) and all(not isinstance(x, (dict, list)) for x in v))

    def enc(v, depth):
        pad = '  ' * (depth + 1)
        if isinstance(v, dict):
            if not v:
                return '{}'
            if all(plain(x) for x in v.values()) and depth > 1:
                return '{' + ', '.join('%s: %s' % (json.dumps(k, ensure_ascii=False), enc(x, depth + 1)) for k, x in v.items()) + '}'
            items = ['%s%s: %s' % (pad, json.dumps(k, ensure_ascii=False), enc(x, depth + 1)) for k, x in v.items()]
            return '{\n' + ',\n'.join(items) + '\n' + '  ' * depth + '}'
        if isinstance(v, list):
            if all(not isinstance(x, (dict, list)) for x in v):
                return '[' + ', '.join(json.dumps(x, ensure_ascii=False) for x in v) + ']'
            return '[\n' + ',\n'.join(pad + enc(x, depth + 1) for x in v) + '\n' + '  ' * depth + ']'
        return json.dumps(v, ensure_ascii=False)
    return enc(index, 0) + '\n'
