"""Validation step of the AI research pipeline (spec decision 3, ticket 07).
 - claims(): every claim of a research file with its sources: what the validator agent judges,
   one verdict per (claim, source).
 - apply(): applies those verdicts. It can only remove: a source counts only if it is supported
   AND on the allowlist; a claim left without one is blanked. One supporting source is enough for
   every claim (ticket 19). A source without a verdict counts as unsupported. The one thing it writes is "Not
   stated" in an empty Severity or Advice cell whose read source states none (decision record 0002, E15.2).
"""
import copy
import re

import regex

from . import php
from .clean import NOTE_SECTIONS, PRODUCT_SECTIONS, clean_document, source_counts
from .export import HEADING_SECTIONS, PHARMACOVIGILANCE_HEADINGS, SECTIONS, UNCLASSIFIED
from .export import has_heading, stated_classification, table_columns
from .research import (DESCRIPTION_ELEMENTS, HEADING_TARGETS, TARGETS, VALIDATION_EMPTIED_NOTE,
                       description_elements_present, description_target, heading_target)

VERDICTS = ('supported', 'partly_supported', 'unsupported', 'unreachable')

# Decision record 0002, E5: the validator blanks only what a source does not support. A row's core must be supported
# (a source that does not support it is "unsupported"); any other text field it may list as unsupported_fields
# ("partly_supported"), and in a note the phrases it does not support (unsupported_phrases, copied exactly).
CORE = {
    'parts_used': ('part',),
    'natural_content': ('type', 'phyto_chemical', 'parts_used'),
    # decision record 0003, Medical uses (M6): the Evidence Level says what the first source is ("(RCT, Level 1b)",
    # "Classical"), so it is core: never blanked, the row goes when it is unsupported
    'medical_uses': ('medical_use_type', 'type', 'diseases', 'evidence_level'),
    'dosage_forms': ('dosage_form',),
    'food_forms': ('food_form_used', 'name_of_product'),
    'important_formulations': ('formulation', 'system_of_medicine'),
    # decision record 0003, Lab values: the Subheading and the phytochemical say what the row is
    'lab_values': ('type', 'sub_heading', 'phytochemical', 'test_for', 'test_name', 'reference_value'),
    # decision record 0003, section 20: the classification name says what the status is
    'legal_status': ('classification_name', 'authority', 'legal_status'),
}
HEADING_CORE = ('heading', 'sub_heading', 'index', 'index_sort')
# decision record 0002, E14.6: a table row's phytochemical says what it describes (as the "Whole drug:" start of a note
# did) and the gate requires it, so it is core: never blanked, its row goes when it is unsupported
# decision record 0002, E15.4: a preclinical finding's model too (a finding without its model reads as human data)
CORE['pharmacodynamics'] = HEADING_CORE + ('phytochemical', 'model')
# the same for pharmacovigilance (ticket 05); at Pregnancy and Breast-feeding the category is what the row says (D2)
CORE['pharmacovigilance'] = HEADING_CORE + ('phytochemical', 'category')
# decision record 0003, section 13: a pharmacokinetics row's subject says what it describes, so it is core too; its
# evidence label is another field of the row claim (the validator judges the study behind it)
CORE['pharmacokinetics'] = HEADING_CORE + ('subject',)
# decision record 0003, sections 10 and 11: what a row says of its model, subject, preparation and route is core too
# (its evidence level, evidence base, basis for grade and conclusion are other fields of the row claim)
CORE['experimental_pharmacology'] = HEADING_CORE + ('model', 'preparation', 'dose')
CORE['clinical_pharmacology'] = HEADING_CORE + ('subject', 'preparation', 'route')
# a dosage form keeps its dose or its route: with both blanked the row goes
CORE_ANY = {'dosage_forms': ('dosage', 'roa')}
# D6: fixed values, never judged; E15.6: a formulation's relationship too (made from the Drug's names)
NOT_JUDGED = ('brand_name', 'company', 'relationship')
# Decision record 0002, E15.2: the table columns an empty cell of which becomes "Not stated" when the validator read the
# row's source and it states none (the verdict lists them in "not_stated")
NOT_STATED_COLUMNS = ('severity', 'advice')
NOT_STATED = 'Not stated'

# Decision record 0002, E15.6 (ticket 19): a formulation's Main or Minor is a claim of its own, on its own source
# (classification_source); the row's sources are not asked about it. Unsupported, the formulation stays, Unclassified.
CLASSIFICATION_FIELDS = ('classification', 'classification_source')

LANGUAGES = {'0': 'Common (English)', '2': 'Sanskrit', '3': 'Hindi', '4': 'Urdu', '5': 'Tamil', '6': 'Malayalam'}

# Sections whose rows are a heading only: their content is in the notes, so a row goes when all its notes do.
NOTE_CONTENT_SECTIONS = ('experimental_pharmacology', 'basic_pharmacology', 'clinical_pharmacology',
                         'pharmacokinetics', 'pharmacodynamics', 'pharmacovigilance')

def source_key(source):
    """How a verdict names a source: its url, or for a source without one (a book), its label."""
    return source['url'] if source['url'] != '' else source['label']


def row_text(key, row):
    """A section row's own fields as "field: value" text (not notes, sources or evidence)."""
    parts = []
    if key == 'pharmacovigilance':
        parts.append('heading: ' + PHARMACOVIGILANCE_HEADINGS[php.intval(row['index'])])
    for field, value in row.items():
        if field in ('evidence', 'sources', 'notes', 'additional_notes', 'index') + CLASSIFICATION_FIELDS:
            continue
        if php.is_array(value):
            value = ', '.join(php.strval(x) for x in php.values(value))
        if value != '' and value is not None:
            parts.append('%s: %s' % (field, php.trim(php.strip_tags(php.strval(value)))))
    return '%s: %s' % (key, '; '.join(parts))


_BLOCK_END = re.compile(r'(</p\s*>|<br\s*/?>|</li\s*>)\s*', re.IGNORECASE)


def note_text(nt):
    """A note as plain text: "Heading: text". Paragraphs and lines are joined by a space, so a sentence ending one
    paragraph stays a sentence end (the E5 second look counts sentences)."""
    html = _BLOCK_END.sub(r'\1 ', nt['html'])
    return php.trim((nt['heading'] + ': ' if nt['heading'] != '' else '') + php.html_entity_decode(php.strip_tags(html)))


def _genus(name):
    for tok in name.split(' '):
        if tok != '':
            return tok
    return ''


def claim_role(path):
    """The role a claim's sources are counted for (clean.source_counts): taxonomy, names, product (a dosage or
    food form row itself, not its notes) or False."""
    if path in ('drug', 'drug.family'):
        return 'taxonomy'
    if path.startswith('names.'):
        return 'names'
    if re.fullmatch(r'(%s)\[\d+\]' % '|'.join(PRODUCT_SECTIONS), path):
        return 'product'
    return False


def core_fields(key):
    return CORE.get(key, HEADING_CORE)


def row_core(key, row):
    """The core fields of a row (E5) that hold something: a source must support all of them."""
    return [f for f in core_fields(key) if f in row and php.trim(php.strval(row[f])) != '']


def not_stated_columns(key, row):
    """The Severity and Advice columns of a table row (decision record 0002, E14.6), which the validator answers
    "not stated" for (E15.2)."""
    if key not in HEADING_SECTIONS:
        return []
    own = table_columns(key, row.get(HEADING_SECTIONS[key]['field']))
    return [c for c in NOT_STATED_COLUMNS if c in own]


def claims(doc):
    """Every claim of a Drug JSON document, in document order: {path, text, evidence, sources}; a section row's
    claim also lists its core fields (decision record 0002, E5), and a table row's its Severity and Advice columns
    (not_stated_columns, E15.2)."""
    out = []

    def add(path, text, evidence, sources, core=None, columns=None):
        c = {'path': path, 'text': text, 'evidence': evidence, 'sources': php.values(sources)}
        if core is not None:
            c['core'] = core
        if columns:
            c['not_stated_columns'] = columns
        out.append(c)
    d = doc['drug']
    # the Drug's own fields are two claims on the same sources: a page often states the name but not the family
    add('drug', 'scientific name: %s; common name: %s; synonyms: %s; origin: %s' % (
        d['scientific_name'], d['common_name'], ', '.join(php.values(d['synonyms'])), d['origin']), '', d['sources'])
    if php.trim(d['family']) != '':
        add('drug.family', 'family of %s (the family of its genus %s): %s' % (
            d['scientific_name'], _genus(d['scientific_name']), d['family']), '', d['sources'])
    for lang, names in php.items(doc['names']):
        for i, n in enumerate(php.values(names)):
            add('names.%s[%d]' % (lang, i), '%s name of %s: %s' % (LANGUAGES[str(lang)], d['scientific_name'], n['value']),
                '', n['sources'])
    for key in SECTIONS:
        for r, row in enumerate(php.values(doc[key])):
            if key in NOTE_SECTIONS:
                add('%s[%d]' % (key, r), '%s: %s' % (key, note_text(row)), row['evidence'], row['sources'])
                continue
            add('%s[%d]' % (key, r), row_text(key, row), row['evidence'], row['sources'], row_core(key, row),
                not_stated_columns(key, row))
            if php.values(row.get('classification_source') or []):
                add('%s[%d].classification' % (key, r), 'classification of the formulation %s for %s: %s' % (
                    row['formulation'], d['scientific_name'], row['classification']), row['evidence'],
                    row['classification_source'])
            for notes_key in ('notes', 'additional_notes'):
                for i, nt in enumerate(php.values(row.get(notes_key) or [])):
                    add('%s[%d].%s[%d]' % (key, r, notes_key, i), note_text(nt),
                        nt['evidence'] if nt['evidence'] != '' else row['evidence'], nt['sources'])
    return out


_SENTENCE_END = regex.compile(r'[.!?](?=\s+\p{Lu}|\s*$)')


def is_note_path(path):
    """A note's claim: "<section>[r].notes[i]" / ".additional_notes[i]", or a row of a note section (description ...)."""
    m = _ROW_PATH.match(path)
    return bool(_NOTE_PATH.match(path)) or bool(m and m.group(1) in NOTE_SECTIONS)


def recheck_claims(all_claims, verdicts):
    """Decision record 0002, E5 second look: the note claims of more than one sentence that no source supported, even in
    part (a later verdict for the same claim and source wins, as in apply())."""
    final = {}
    for v in php.values(verdicts):
        if isinstance(v, dict) and v.get('path') is not None:
            final[(php.strval(v['path']), php.strval(v.get('source')))] = php.strval(v.get('verdict'))
    out = []
    for c in all_claims:
        if not is_note_path(c['path']) or len(_SENTENCE_END.findall(c['text'])) < 2:
            continue
        judged = [final.get((c['path'], source_key(s))) for s in c['sources']]
        if judged and not any(j in ('supported', 'partly_supported') for j in judged):
            out.append(c)
    return out


_LEAD_ROW = re.compile(r'^(names\.\d|[a-z_]+)\[(\d+)\]$', re.ASCII)


def _row_identity(key, row):
    """What identifies a row across validation: its core fields (E5 keeps them), or a name's value."""
    if key.startswith('names.'):
        return php.strval(row.get('value'))
    return tuple(php.strval(row.get(f)) for f in core_fields(key) if f in row) or php.json_encode(row.get('notes'))


def remap_leads(researched, validated):
    """Decision record 0002, E8: a lead that names a row of the research file names the same row of the validated
    file; a lead whose row validation removed becomes a searched lead saying so."""
    out = []
    for lead in php.values(researched.get('leads') or []):
        lead = dict(lead)
        m = _LEAD_ROW.match(php.strval(lead.get('path'))) if lead.get('outcome') == 'row' else None
        if m:
            key, i = m.group(1), int(m.group(2))
            before = php.values(researched['names'][key[6:]]) if key.startswith('names.') else php.values(researched.get(key) or [])
            after = php.values(validated['names'][key[6:]]) if key.startswith('names.') else php.values(validated.get(key) or [])
            new = None
            if i < len(before):
                wanted = _row_identity(key, before[i])
                new = next((j for j, row in enumerate(after) if _row_identity(key, row) == wanted), None)
            if new is None:
                lead = {k: v for k, v in lead.items() if k != 'path'}
                lead['outcome'] = 'searched'
                lead['note'] = 'Researched as %s[%d], but validation removed it (no supported source); see the report.' % (key, i)
            else:
                lead['path'] = '%s[%d]' % (key, new)
        out.append(lead)
    return out


_TAGS = r'(?:<[^<>]+>)*'


def phrase_pattern(phrase):
    """A regex that finds a phrase copied from a note's plain text (claim text) in the note's HTML: inline tags may sit
    around or between its words ("<em>Saraca asoca</em>"), and & < > may be written as entities."""
    words = [w for w in regex.split(r'\s+', php.trim(php.strval(phrase))) if w != '']
    if not words:
        return None
    parts = []
    for w in words:
        plain = regex.escape(w)
        escaped = regex.escape(w.replace('&', '&amp;').replace('<', '&lt;').replace('>', '&gt;'))
        parts.append(_TAGS + ('(?:%s|%s)' % (plain, escaped) if plain != escaped else plain) + _TAGS)
    return regex.compile(r'(?:\s|&nbsp;|<[^<>]+>)+'.join(parts))


def cut_phrase(html, phrase):
    """The note's HTML without the phrase (first occurrence), or None when it is not in the note."""
    pattern = phrase_pattern(phrase)
    m = pattern.search(html) if pattern else None
    if m is None:
        return None
    html = html[:m.start()] + html[m.end():]
    return regex.sub(r'<(em|strong|u|sup|sub|i|b)>\s*</\1>', '', html)   # an emptied <em></em>


def tidy_punctuation(html):
    """After phrases were cut out of a note (E5): no stray "(, ", ", )", "( )", ";.", ",," or doubled spaces."""
    for _ in range(3):
        html = regex.sub(r'[ \t]{2,}', ' ', html)
        html = regex.sub(r'\s+([.,;:)\]])', r'\1', html)            # "word ." -> "word."
        html = regex.sub(r'([(\[])\s*[,;:]\s*', r'\1', html)        # "(, almond" -> "(almond"
        html = regex.sub(r'\s*[,;:]\s*([)\]])', r'\1', html)        # "oil, )" -> "oil)"
        html = regex.sub(r'\(\s*\)|\[\s*\]', '', html)              # "( )" -> ""
        html = regex.sub(r'[,;:]+\s*([.!?])', r'\1', html)          # ";." -> "."
        html = regex.sub(r'([,;:])\s*[,;:]+', r'\1', html)          # ",," / ", ;" -> ","
        html = regex.sub(r'(<p>|^)\s*[,;:.]\s*', r'\1', html)       # a paragraph starting with ", "
        html = regex.sub(r'[,;:]\s*(</p>)', r'.\1', html)           # a paragraph ending with ","
    return html


_ROW_PATH = re.compile(r'^([a-z_]+)\[(\d+)\]$', re.ASCII)
_NOTE_PATH = re.compile(r'^([a-z_]+)\[(\d+)\]\.(notes|additional_notes)\[(\d+)\]$', re.ASCII)


def partly(doc, path, v, entry):
    """A partly_supported verdict (decision record 0002, E5), checked: on a row it may list only text fields outside the
    row's core (unsupported_fields); on a note only phrases found in the note (unsupported_phrases). Anything else
    makes the source unsupported, so nothing is blanked that the rules do not allow."""
    def unsupported(why):
        return {'verdict': 'unsupported', 'reason': '%s (partly_supported not applicable: %s)' % (entry['reason'], why)}
    fields = [php.strval(f) for f in php.values(v.get('unsupported_fields') or []) if isinstance(f, str)]
    phrases = [php.strval(p) for p in php.values(v.get('unsupported_phrases') or []) if isinstance(p, str) and php.trim(p) != '']
    m = _ROW_PATH.match(path)
    if m and m.group(1) in SECTIONS and m.group(1) not in NOTE_SECTIONS:
        key, r = m.group(1), int(m.group(2))
        rows = php.values(doc[key])
        if r >= len(rows) or not fields or phrases:
            return unsupported('a row lists unsupported_fields only')
        row = rows[r]
        for f in fields:
            if f in core_fields(key) or f in NOT_JUDGED or not isinstance(row.get(f), str):
                return unsupported('"%s" is part of the row\'s core or not a text field' % f)
        return dict(entry, fields=fields)
    note = None
    if m and m.group(1) in NOTE_SECTIONS:
        rows = php.values(doc[m.group(1)])
        note = rows[int(m.group(2))] if int(m.group(2)) < len(rows) else None
    n = _NOTE_PATH.match(path)
    if n and n.group(1) in SECTIONS:
        rows = php.values(doc[n.group(1)])
        r, i = int(n.group(2)), int(n.group(4))
        notes = php.values(rows[r].get(n.group(3)) or []) if r < len(rows) else []
        note = notes[i] if i < len(notes) else None
    if note is None or fields or not phrases:
        return unsupported('only a section row (unsupported_fields) or a note (unsupported_phrases) can be partly supported')
    for p in phrases:
        if cut_phrase(note['html'], p) is None:
            return unsupported('the phrase "%s" is not in the note as written' % p)
    return dict(entry, phrases=phrases)


def apply(doc, verdicts, allowlist):
    """Apply verdicts ([{path, source, verdict, reason}]) to a research document.
    Returns (validated document, report)."""
    doc = copy.deepcopy(doc)
    researched = copy.deepcopy(doc)
    researched_targets = [key for key in TARGETS if php.truthy(doc[key])]
    researched_headings = [t for t, (section, index) in HEADING_TARGETS.items() if has_heading(doc, section, index)]
    all_claims = claims(doc)
    cited = {}
    for c in all_claims:
        for s in c['sources']:
            cited.setdefault(c['path'], {})[source_key(s)] = True
    judged = {}
    ignored = {}
    for v in php.values(verdicts):
        v = v if isinstance(v, dict) else {}
        path = php.strval(v['path']) if v.get('path') is not None else ''
        source = php.strval(v['source']) if v.get('source') is not None else ''
        if source not in cited.get(path, {}):
            # a verdict can only judge a source the research file cites for that claim
            ignored['%s @ %s' % (path if path != '' else '(no path)', source)] = True
            continue
        valid = v.get('verdict') is not None and php.in_array_strict(v['verdict'], VERDICTS)
        entry = {
            'verdict': v['verdict'] if valid else 'unsupported',
            'reason': (php.strval(v['reason']) if v.get('reason') is not None else '') if valid
            else 'invalid verdict ' + php.json_encode(v.get('verdict'), unescaped_slashes=False, unescaped_unicode=False),
        }
        if entry['verdict'] in ('supported', 'partly_supported'):
            entry['not_stated'] = [php.strval(f) for f in php.values(v.get('not_stated') or []) if isinstance(f, str)]
        if entry['verdict'] == 'partly_supported':
            entry = partly(doc, path, v, entry)
        judged.setdefault(path, {})[source] = entry

    # per claim: each source's verdict; a source counts only if supported and on the allowlist
    report = {}
    counts = {}
    for c in all_claims:
        entry = {'path': c['path'], 'text': c['text'], 'outcome': 'kept', 'reason': '', 'sources': []}
        role = claim_role(c['path'])
        for s in c['sources']:
            k = source_key(s)
            j = judged.get(c['path'], {}).get(k, {'verdict': 'unsupported', 'reason': 'no verdict'})
            entry['sources'].append({'source': k, 'verdict': j['verdict'], 'reason': j['reason']})
            counts.setdefault(c['path'], {})[k] = j['verdict'] in ('supported', 'partly_supported') \
                and source_counts(s, c['evidence'], allowlist, role, c['path'].split('[')[0])
        report[c['path']] = entry

    def trim(path):
        """E5: what to blank in a kept claim: (fields, phrases) none of its counting sources supports; nothing when
        one counting source supports it whole."""
        verdicts = [judged.get(path, {}).get(k) for k, ok in counts.get(path, {}).items() if ok]
        if not verdicts or any(j['verdict'] == 'supported' for j in verdicts):
            return [], []
        fields = set(verdicts[0].get('fields', []))
        for j in verdicts[1:]:
            fields &= set(j.get('fields', []))
        phrases = [p for p in verdicts[0].get('phrases', [])
                   if all(any(p in q or q in p for q in j.get('phrases', [])) for j in verdicts[1:])]
        return sorted(fields), phrases

    def trim_note(nt, path):
        _, phrases = trim(path)
        if not phrases:
            return
        for p in phrases:
            cut = cut_phrase(nt['html'], p)
            nt['html'] = cut if cut is not None else nt['html']
        nt['html'] = tidy_punctuation(nt['html'])
        if not regex.search(r'\p{L}', php.html_entity_decode(php.strip_tags(nt['html']))):
            nt['html'] = ''
            nt['heading'] = ''
            nt['sources'] = []
        report[path]['trimmed'] = phrases
        report[path]['reason'] = 'partly supported: unsupported phrases removed'

    def fill_not_stated(key, row, path):
        """E15.2: an empty Severity or Advice cell of a kept table row becomes "Not stated" when every source that
        counts for the row was read (supported or partly supported) and its verdict says the page states none. An
        unreachable source never counts, so it never produces "Not stated" (the row follows E5)."""
        own = not_stated_columns(key, row)
        read = [judged.get(path, {}).get(k) for k, ok in counts.get(path, {}).items() if ok]
        filled = []
        for col in own:
            if php.trim(php.strval(row.get(col))) == '' and read and all(col in j.get('not_stated', []) for j in read):
                row[col] = NOT_STATED
                filled.append(col)
        if filled:
            report[path]['not_stated'] = filled

    def keep(sources, path):
        return [s for s in php.values(sources) if counts.get(path, {}).get(source_key(s))]

    # the Drug: its sources must support the name; the family additionally needs one of its own
    name_sources = keep(doc['drug']['sources'], 'drug')
    family_sources = keep(doc['drug']['sources'], 'drug.family') if 'drug.family' in report else []
    if 'drug.family' in report and (not name_sources or not family_sources):
        doc['drug']['family'] = ''
        report['drug.family']['outcome'] = 'blanked'
        report['drug.family']['reason'] = ('no supported source: family left blank' if name_sources
                                           else 'no supported source for the Drug itself: family left blank')
    doc['drug']['sources'] = [s for s in php.values(doc['drug']['sources'])
                              if counts.get('drug', {}).get(source_key(s)) or counts.get('drug.family', {}).get(source_key(s))
                              ] if name_sources else []

    for lang, names in php.items(doc['names']):
        for i, n in enumerate(php.values(names)):
            path = 'names.%s[%d]' % (lang, i)
            kept = keep(n['sources'], path)
            if kept and len(kept) < len(php.values(n['sources'])):
                # ticket 22: each source may vouch for one half ("<Latin> - <native script>"); a rejected one leaves
                # a half unchecked, so the name goes
                kept = []
                report[path]['reason'] = 'not every source supports it (each may vouch for one half of the name)'
            n['sources'] = kept
    original_sources = {'medical_uses': [copy.deepcopy(row['sources']) for row in php.values(doc['medical_uses'])]}
    for key in SECTIONS:
        doc[key] = php.values(doc[key])
        for r, row in enumerate(doc[key]):
            original = copy.deepcopy(row)
            row_path = '%s[%d]' % (key, r)
            row['sources'] = keep(original['sources'], row_path)
            if row['sources'] and key in NOTE_SECTIONS:
                trim_note(row, row_path)
            elif row['sources']:
                fields, _ = trim(row_path)
                if fields:
                    for f in fields:
                        row[f] = ''
                    if 'classification' in fields:
                        # E15.6: an unsupported classification is Unclassified, with no source
                        row['classification'] = UNCLASSIFIED
                        row['classification_source'] = []
                    report[row_path]['trimmed'] = fields
                    report[row_path]['reason'] = 'partly supported: %s blanked' % ', '.join(fields)
                    if key in CORE_ANY and all(php.trim(php.strval(row.get(f))) == '' for f in CORE_ANY[key]):
                        row['sources'] = []
                        report[row_path]['reason'] = 'partly supported, but neither %s is supported' % ' nor '.join(CORE_ANY[key])
                if row['sources']:
                    fill_not_stated(key, row, row_path)
            notes = 0
            rejected = 0
            for notes_key in ('notes', 'additional_notes'):
                if row.get(notes_key) is None:
                    continue
                row[notes_key] = php.values(row[notes_key])
                for i, nt in enumerate(row[notes_key]):
                    path = '%s[%d].%s[%d]' % (key, r, notes_key, i)
                    had_sources = bool(php.values(nt['sources']))
                    nt['sources'] = keep(nt['sources'], path)
                    if nt['sources']:
                        trim_note(nt, path)
                    notes += 1
                    if had_sources and not nt['sources']:
                        # the note cited sources and none supports it: its text goes, even if the row's own source would cover it
                        nt['heading'] = ''
                        nt['html'] = ''
                        report[path]['outcome'] = 'blanked'
                        report[path]['reason'] = 'no supported source: its own sources were judged unsupported or unreachable'
                        rejected += 1
            if notes > 0 and rejected == notes and key in NOTE_CONTENT_SECTIONS:
                row['sources'] = []  # a row whose content is its notes goes with them
            path = row_path + '.classification'
            if path in report:
                # E15.6: a Main or Minor no counting source states: the formulation stays, Unclassified
                row['classification_source'] = keep(row['classification_source'], path)
                row['classification'] = stated_classification(row['classification'], row['classification_source'])
                if row['classification'] == UNCLASSIFIED:
                    row['classification_source'] = []
                    report[path]['outcome'] = 'blanked'
                    report[path]['reason'] = 'no supported source: the formulation stays, %s' % UNCLASSIFIED

    # decision record 0003, Medical uses (M4, M6; before, ticket 20): a medical use's Evidence Level and SOM-Reference
    # describe its first source; if validation dropped that source, the row goes (a later source never takes its place)
    for r, row in enumerate(doc['medical_uses']):
        first = php.values(original_sources['medical_uses'][r])[:1]
        if first and (not row['sources'] or row['sources'][0] != first[0]):
            if row['sources']:
                report['medical_uses[%d]' % r]['reason'] = ('its first source ("%s"), which its Evidence Level and '
                                                           'reference describe, is not supported; a later source never '
                                                           'takes its place' % first[0]['label'])
            row['sources'] = []
            for nt in php.values(row['notes']):
                nt['sources'] = []

    # blank what is left without a counting source (same rules as the importer)
    validated, _, core_supported, log = clean_document(doc, allowlist)
    for line in log:
        m = re.match(r'(\S+): blanked', line, re.ASCII)
        if not m:
            continue
        for path, entry in report.items():
            if path == m.group(1) or path.startswith(m.group(1) + '.'):
                entry['outcome'] = 'blanked'
                if entry['reason'] == '':
                    entry['reason'] = 'no supported source'
    if not core_supported:
        report['drug']['outcome'] = 'blanked'
        report['drug']['reason'] = 'no supported source: a new Drug will be not-enough-evidence'
    # a research target the validation emptied: say so, so the file still explains every empty target
    # (decision record 0002, E6.4: also each fixed heading it emptied in a section that keeps other rows)
    emptied = [key for key in researched_targets if not validated[key]]
    emptied += [t for t in researched_headings if not has_heading(validated, *HEADING_TARGETS[t])]
    for key, spec in HEADING_SECTIONS.items():
        if not validated[key]:
            continue
        for index in range(spec['count']):
            target = heading_target(key, index)
            if has_heading(researched, key, index) and not has_heading(validated, key, index) and target not in emptied:
                emptied.append(target)
    # E14.1: a description element whose note it removed, in a description that keeps other notes
    if validated['description']:
        removed = description_elements_present(researched) - description_elements_present(validated)
        emptied += [description_target(e) for e in DESCRIPTION_ELEMENTS if e in removed]
    for target in emptied:
        validated['searched'] = php.values(validated.get('searched') or [])
        validated['searched'].append({'section': target, 'note': VALIDATION_EMPTIED_NOTE})

    validated['leads'] = remap_leads(researched, validated)
    if not validated['leads']:
        del validated['leads']

    summary = {'claims': len(report), 'kept': 0, 'blanked': 0, 'trimmed': 0, 'supported': 0, 'partly_supported': 0,
               'unsupported': 0, 'unreachable': 0, 'not_stated': 0}
    for entry in report.values():
        summary[entry['outcome']] += 1
        if entry['outcome'] == 'kept' and entry.get('not_stated'):
            summary['not_stated'] += len(entry['not_stated'])
        if entry['outcome'] == 'kept' and entry.get('trimmed'):
            summary['trimmed'] += 1
        for s in entry['sources']:
            summary[s['verdict']] += 1
    return validated, {'summary': summary, 'claims': list(report.values()), 'ignored_verdicts': list(ignored.keys())}
