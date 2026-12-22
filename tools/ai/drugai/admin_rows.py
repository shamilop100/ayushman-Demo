"""Admin rows of an existing Drug, under decision record 0002:
 - E1 placeholders: demo text ("Demo disease B", "Placeholder mechanism of action (demo).", an example.invalid
   link) counts as empty, cell by cell;
 - E2 duplicate keys: an AI row is added to an admin-filled list section only when no admin row has its key;
 - E3 Admin fixes: admin rows that break decision record 0001 (D2, D3, D5, D8) or 0002 (E14.5, E14.6, E15.6), reported,
   never changed.
Pure functions on Drug JSON documents (format v1), no database.
"""
import copy
import difflib
import unicodedata

import regex

from . import php
from .export import HEADING_SECTIONS, SECTIONS

# ---- E1 placeholders ---------------------------------------------------------------------------

_STARTS_DEMO = regex.compile(r'^\s*(?:<[^>]+>\s*)*Demo\s')


def is_placeholder(text):
    """Is this cell demo text? (Starts with "Demo ", or holds "(demo)", "Placeholder", "Demo value",
    "Demo reference" or a link to example.invalid.)"""
    text = php.strval(text)
    if php.trim(text) == '':
        return False
    plain = php.html_entity_decode(php.strip_tags(text))
    if _STARTS_DEMO.match(text) or regex.match(r'^\s*Demo\s', plain):
        return True
    return bool(regex.search(r'\(demo\)|\bplaceholder\b|\bDemo (?:value|reference)\b|example\.invalid', text,
                             regex.IGNORECASE))


# The cell that says what a row is: a placeholder there makes the whole row a placeholder.
MAIN_CELL = {
    'parts_used': ('part', 'name'),
    'adulterants': ('name',),
    'natural_content': ('phyto_chemical',),
    'medical_uses': ('diseases',),
    'dosage_forms': ('dosage_form', 'brand_name'),
    'food_forms': ('food_form_used', 'name_of_product'),
    'important_formulations': ('formulation',),
    'lab_values': ('test_for', 'test_name'),
    'legal_status': ('legal_status', 'authority'),
}
# Sections whose rows are a heading only: the content is in the notes, so a row whose every note is a
# placeholder is a placeholder row (Manjista: "Placeholder mechanism of action (demo).").
NOTE_CONTENT_SECTIONS = ('experimental_pharmacology', 'basic_pharmacology', 'clinical_pharmacology',
                         'pharmacokinetics', 'pharmacodynamics', 'pharmacovigilance')
NOTE_SECTIONS = ('description', 'natural_content_notes', 'medical_uses_notes')


def note_is_placeholder(nt):
    return is_placeholder(nt.get('html')) or is_placeholder(nt.get('heading'))


def row_is_placeholder(key, row):
    if key in MAIN_CELL:
        return any(is_placeholder(row.get(f)) for f in MAIN_CELL[key])
    if key in NOTE_CONTENT_SECTIONS:
        notes = [nt for nt in php.values(row.get('notes') or []) if php.trim(nt.get('html') or '') != '']
        return bool(notes) and all(note_is_placeholder(nt) for nt in notes) \
            or (not notes and is_placeholder(row.get('heading')))
    return False


def placeholders(doc):
    """Every placeholder in a document: [{'path', 'kind': row | note | cell | link, 'text'}], in document order."""
    found = []
    for key in SECTIONS:
        for r, row in enumerate(php.values(doc[key])):
            path = '%s[%d]' % (key, r)
            if key in NOTE_SECTIONS:
                if note_is_placeholder(row):
                    found.append({'path': path, 'kind': 'note', 'text': _short(row.get('html'))})
                continue
            if row_is_placeholder(key, row):
                found.append({'path': path, 'kind': 'row', 'text': _short(_main_text(key, row))})
                continue
            for field, value in row.items():
                if isinstance(value, str) and field not in ('evidence',) and is_placeholder(value):
                    found.append({'path': '%s.%s' % (path, field), 'kind': 'cell', 'text': _short(value)})
            for notes_key in ('notes', 'additional_notes'):
                for i, nt in enumerate(php.values(row.get(notes_key) or [])):
                    npath = '%s.%s[%d]' % (path, notes_key, i)
                    if note_is_placeholder(nt):
                        found.append({'path': npath, 'kind': 'note', 'text': _short(nt.get('html'))})
                    elif any(is_placeholder(s.get('url')) or is_placeholder(s.get('label')) for s in php.values(nt.get('sources') or [])):
                        found.append({'path': npath + '.link', 'kind': 'link', 'text': _short(
                            ' '.join(php.strval(s.get('url')) for s in php.values(nt.get('sources') or [])))})
    return found


def _main_text(key, row):
    if key in MAIN_CELL:
        return ' / '.join(php.strval(row.get(f)) for f in MAIN_CELL[key] if php.trim(php.strval(row.get(f))) != '')
    return ' '.join(php.strval(nt.get('html')) for nt in php.values(row.get('notes') or []))


def _short(text):
    text = php.trim(php.html_entity_decode(php.strip_tags(php.strval(text))))
    return text if len(text) <= 80 else text[:77] + '...'


def without_placeholders(doc):
    """The document as the pipeline sees it (E1): placeholder rows and notes gone, placeholder cells and links blank."""
    doc = copy.deepcopy(doc)
    for key in SECTIONS:
        kept = []
        for row in php.values(doc[key]):
            if key in NOTE_SECTIONS:
                if not note_is_placeholder(row):
                    kept.append(row)
                continue
            if row_is_placeholder(key, row):
                continue
            for field, value in list(row.items()):
                if isinstance(value, str) and field != 'evidence' and is_placeholder(value):
                    row[field] = ''
            for notes_key in ('notes', 'additional_notes'):
                if row.get(notes_key) is None:
                    continue
                notes = []
                for nt in php.values(row[notes_key]):
                    if note_is_placeholder(nt):
                        continue
                    nt['sources'] = [s for s in php.values(nt.get('sources') or [])
                                     if not (is_placeholder(s.get('url')) or is_placeholder(s.get('label')))]
                    notes.append(nt)
                row[notes_key] = notes
            kept.append(row)
        doc[key] = kept
    return doc


# ---- E2 duplicate keys -------------------------------------------------------------------------

# Sections an AI row may be added to when the admins already filled them (names are handled per language).
LIST_SECTIONS = ('natural_content', 'medical_uses', 'dosage_forms', 'food_forms', 'lab_values', 'legal_status',
                 'important_formulations', 'parts_used',   # parts_used: added 3 Dec 2026
                 'adulterants')   # decision record 0003, section 7


def normalise_key(text):
    """Lower case, accents and punctuation removed, Greek letters spelt out: "β-Sitosterol" == "beta sitosterol"."""
    text = php.strip_tags(php.html_entity_decode(php.strval(text)))
    for greek, latin in (('α', 'alpha'), ('β', 'beta'), ('γ', 'gamma'), ('δ', 'delta')):
        text = text.replace(greek, latin + ' ')
    text = unicodedata.normalize('NFKD', text)
    text = ''.join(c for c in text if not unicodedata.combining(c))
    return regex.sub(r'[^\p{L}\p{N}]+', ' ', text.lower()).strip()


def latin_half(name):
    """The Latin-letter part of a name: "Majith - मजीठ" and "मजीठ majith" both give "majith"."""
    return normalise_key(' '.join(regex.findall(r'\p{Latin}[\p{Latin}\p{M}\']*', php.strval(name))))


def row_keys(key, row):
    """The keys a row is matched on (E2): an AI row with any key of an admin row is a duplicate."""
    def k(*fields):
        return [normalise_key(row.get(f)) for f in fields if normalise_key(row.get(f)) != '']
    if key == 'natural_content':
        return k('phyto_chemical')
    if key == 'parts_used':
        return k('part')
    if key == 'adulterants':
        return k('name')
    if key == 'medical_uses':
        level = php.intval(row.get('medical_use_type'))
        return ['%d|%s' % (level, x) for x in k('diseases')]
    if key == 'dosage_forms':
        return k('dosage_form')
    if key == 'food_forms':
        return k('name_of_product', 'food_form_used')
    if key == 'lab_values':
        return k('test_name') or k('test_for')
    if key == 'legal_status':
        return k('authority')
    if key == 'important_formulations':
        return k('formulation')
    return []


def _close(a, b):
    """Two keys that are not equal but may be the same thing: one inside the other, or nearly the same spelling."""
    if a == b or min(len(a), len(b)) < 4:
        return False
    if a in b or b in a:
        return True
    return difflib.SequenceMatcher(None, a, b).ratio() >= 0.85


def match(ai_keys, admin_keys):
    """'duplicate' (a key is equal), 'maybe' (a key is close) or None."""
    for a in ai_keys:
        if a in admin_keys:
            return 'duplicate'
    for a in ai_keys:
        for b in admin_keys:
            if _close(a.split('|')[-1], b.split('|')[-1]) and a.split('|')[:-1] == b.split('|')[:-1]:
                return 'maybe'
    return None


def admin_keys(doc):
    """{section: [keys]} of the admin rows of the list sections, and {lang: [latin halves]} of the names (placeholders excluded)."""
    doc = without_placeholders(doc)
    sections = {}
    for key in LIST_SECTIONS:
        keys = []
        for row in php.values(doc[key]):
            keys += row_keys(key, row)
        if keys:
            sections[key] = keys
    names = {}
    for lang, lst in php.items(doc['names']):
        halves = [latin_half(n['value']) for n in php.values(lst) if latin_half(n['value']) != '']
        if halves:
            names[str(lang)] = halves
    return sections, names


def phyto_count(doc):
    """Major Phyto Chemicals (natural content type 1) the admins entered, placeholders excluded (E4)."""
    return sum(1 for row in php.values(without_placeholders(doc)['natural_content']) if php.intval(row.get('type')) == 1)


# E14.6 columns an Admin row may leave blank without being listed (ticket 05)
OPTIONAL_TABLE_COLUMNS = ('trimester', 'exposure')

# ---- E3 Admin fixes ----------------------------------------------------------------------------

_CLASSICAL_SUFFIX = regex.compile(r'\s-\s?\p{Lu}\p{Ll}+\s*$')   # "Improve skin colour -Varnya"


def formulation_fix(row):
    """Decision record 0002, E15.6: what an Admin formulation (a Drug JSON row) lacks, or None: a classification (Main or
    Minor only with a source that states it, otherwise Unclassified) and a relationship (Named after the Drug, or
    Contains it as an ingredient)."""
    from .export import CLASSIFICATIONS, RELATIONSHIPS, UNCLASSIFIED, stated_classification
    classification = php.trim(php.strval(row.get('classification')))
    missing = []
    if classification not in CLASSIFICATIONS:
        missing.append('the classification (%s; Main or Minor only with a source that states it)' % ', '.join(CLASSIFICATIONS))
    elif stated_classification(classification, row.get('classification_source')) != classification:
        missing.append('the source that states %s (or %s)' % (classification, UNCLASSIFIED))
    if php.trim(php.strval(row.get('relationship'))) not in RELATIONSHIPS:
        missing.append('the relationship (%s)' % ' or '.join(RELATIONSHIPS))
    if not missing:
        return None
    return '"%s": set %s in the Admin' % (php.strval(row.get('formulation')), ' and '.join(missing))


def admin_fixes(doc, banned_words=()):
    """Admin rows that break decision record 0001 or 0002: [(path, rule, message)]. Never changed by the pipeline."""
    from .research import name_format_problems
    fixes = []
    for p in placeholders(doc):
        fixes.append((p['path'], 'E1', 'demo placeholder "%s": replaced by the importer, or delete it' % p['text']))
    clean = without_placeholders(doc)
    for path, message in name_format_problems(clean['names']):
        fixes.append((path, 'D3', message))
    for i, row in enumerate(php.values(clean['pharmacovigilance'])):
        if php.intval(row.get('index')) in (7, 8):
            sourced = any(php.values(nt.get('sources') or []) for nt in php.values(row.get('notes') or []))
            if not sourced and not php.values(row.get('sources') or []):
                fixes.append(('pharmacovigilance[%d]' % i, 'D2', 'a %s with no source: leave it empty unless a source states it'
                              % ('pregnancy category' if php.intval(row['index']) == 7 else 'breast-feeding category')))
    # E14.5 as changed by decision record 0003 (Dosage forms, Food forms): company is one of COMPANY_VALUES or empty;
    # the product name stays in its own column
    from .clean import COMPANY_FIELDS, COMPANY_VALUES
    for key, field in COMPANY_FIELDS.items():
        allowed = ', '.join('"%s"' % v for v in COMPANY_VALUES[key][:-1])
        allowed = (allowed + ' or ' if allowed else '') + '"%s"' % COMPANY_VALUES[key][-1]
        for i, row in enumerate(php.values(clean[key])):
            company = php.trim(php.strval(row.get(field)))
            if company != '' and company not in COMPANY_VALUES[key]:
                fixes.append(('%s[%d].%s' % (key, i, field), 'E14.5', 'company "%s": choose %s, or leave it empty, in the '
                              'Admin; the product name stays in its own column' % (company, allowed)))
    words = [w.lower() for w in banned_words]
    for i, row in enumerate(php.values(clean['medical_uses'])):
        disease = php.strval(row.get('diseases'))
        low = disease.lower()
        if _CLASSICAL_SUFFIX.search(disease) or any(regex.search(r'(?<!\w)%s(?!\w)' % regex.escape(w), low) for w in words):
            fixes.append(('medical_uses[%d]' % i, 'D8', '"%s": column 3 takes the modern term only; a classical term goes '
                          'in the note as "Classical term: ..."' % disease))
    # E14.6: an admin row at a table heading (pharmacodynamics, and pharmacovigilance since ticket 05) with empty columns
    # still has that content in the note (or none); the admins fill them (the pipeline never splits a row). A Severity
    # or Advice outside the fixed values is listed too.
    from .export import ADVICE, TABLE_COLUMNS, severity_values, table_columns
    for key in TABLE_COLUMNS:
        for i, row in enumerate(php.values(clean[key])):
            own = table_columns(key, row.get(HEADING_SECTIONS[key]['field']))
            if not own:
                continue
            # Trimester and Exposure / preparation may stay blank (the gate does not ask for them either)
            empty = [c for c in own if c not in OPTIONAL_TABLE_COLUMNS and php.trim(php.strval(row.get(c))) == '']
            if empty:
                fixes.append(('%s[%d]' % (key, i), 'E14.6', '"%s": fill the empty table columns (%s) in the Admin, '
                              'from the note or a source' % (php.strval(row.get('sub_heading')), ', '.join(empty))))
            # decision record 0003: pharmacovigilance's Severity or category list (pharmacovigilance P4), an
            # interaction's Severity Avoid, Caution, Monitor, Not stated (pharmacodynamics P5)
            index = row.get(HEADING_SECTIONS[key]['field'])
            for col, values in (('severity', severity_values(key, index)), ('advice', ADVICE)):
                value = php.trim(php.strval(row.get(col)))
                if col in own and value != '' and value not in values:
                    fixes.append(('%s[%d].%s' % (key, i, col), 'E14.6', '%s "%s": one of %s, the rest in the note'
                                  % (col.capitalize(), value, ', '.join(values))))
    # E15.6 (ticket 19): the admins classify their formulations (the pipeline never does)
    for i, row in enumerate(php.values(clean['important_formulations'])):
        message = formulation_fix(row)
        if message:
            fixes.append(('important_formulations[%d]' % i, 'E15.6', message))
    count = sum(1 for row in php.values(clean['natural_content']) if php.intval(row.get('type')) == 1)
    if count > 12:
        fixes.append(('natural_content', 'D5', '%d Major Phyto Chemicals: at most 12, ranked by main medicinal effect' % count))
    return fixes
