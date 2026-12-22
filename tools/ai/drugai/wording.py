"""Ticket 21's wording and structure rules, which the gate (check_research.py) applies to a research file:
 - banned words (ai_research/wording.json) anywhere in the content; an AYUSH term among them follows the AYUSH rule;
 - decision record 0003 (replacing 0002, E14.4): AYUSH terms only in Medical uses, each followed by its English after a
   hyphen ("Jwara-Fever"), and nowhere else; decision record 0002: invented categories (E14.8), "Not retrieved" rows
   (E14.13), each from its list in ai_research/wording.json;
 - abbreviations in table cells (E14.12, E15.3; decision record 0003: one that follows its full name, "Glycyrrhizin
   (GZ)", and an evidence label "(RCT, Level 1b)" pass);
 - one item per row: one name per cell in the first column of every table (decision record 0003);
 - word limits the section chats register in ai_research/wording.json (decision record 0003);
 - count and order limits on natural content and formulations.
Each check returns a list of (path, message). The name format ("<Latin> - <native script>") is in research.py.
"""
import json
import os

import regex

from . import php
from .export import SECTIONS
from .paths import DEMO_DIR
from .export import table_columns
from .research import SYSTEMS


def wording_path():
    return os.path.join(DEMO_DIR, 'ai_research', 'wording.json')


LISTS = ('banned', 'banned_alone', 'one_name_exceptions', 'ayush_terms', 'invented_categories', 'not_retrieved',
         'abbreviations_allowed')
# decision record 0003: the classical texts and sthanas of the short form [A.H, C-12, S-56] (abbreviation => name)
TABLES = ('classical_texts', 'classical_sections')


def load(path=None):
    """The wording lists: {'banned': [...], 'banned_alone': [...], 'one_name_exceptions': [...], 'ayush_terms': [...],
    'invented_categories': [...], 'not_retrieved': [...], 'abbreviations_allowed': [...], 'classical_texts': {...},
    'classical_sections': {...}, 'word_limits': [{where, max, per, rule}, ...]}."""
    path = path or wording_path()
    try:
        with open(path, encoding='utf-8') as f:
            data = json.load(f)
    except (OSError, ValueError) as e:
        raise RuntimeError('cannot read the wording lists %s: %s' % (path, e))
    lists = {k: [str(w) for w in data.get(k) or []] for k in LISTS}
    for k in TABLES:
        table = data.get(k) or {}
        if not isinstance(table, dict):
            raise RuntimeError('%s: %s must be an object {"abbreviation": "name"}' % (path, k))
        lists[k] = {str(a): str(n) for a, n in table.items()}
    limits = data.get('word_limits') or []
    if not isinstance(limits, list) or not all(isinstance(x, dict) for x in limits):
        raise RuntimeError('%s: word_limits must be a list of {"where", "max", "per", "rule"}' % path)
    lists['word_limits'] = limits
    # decision record 0003, Lab values: {Heading: [Subheading, ...]}, checked by lab_values.subheadings()
    lists['lab_subheadings'] = data.get('lab_subheadings') or {}
    return lists


# Row fields that are not content: enums (a formulation's classification and relationship too: decision record 0002,
# E15.6), file paths, and proper names (a formulation, product, brand or company), and a formulation's quantity as the
# AFI prints it (decision record 0003). The drug block (taxonomy) and names are not content either.
NOT_CONTENT = ('evidence', 'photo', 'formulation', 'name_of_product', 'company_name', 'brand_name', 'company',
               'sources', 'notes', 'additional_notes', 'classification', 'relationship', 'quantity')
NOTES_ONLY_SECTIONS = ('description', 'natural_content_notes', 'medical_uses_notes')


def cell_text(value):
    """A cell as read: tags removed, entities decoded, trimmed."""
    return php.trim(php.html_entity_decode(php.strip_tags(value)))


def content_cells(doc):
    """Every content cell of the sections, as (path, text): row fields and notes (heading, html, photo_tag).
    Names, the drug block, source labels and `searched` lines are not content."""
    cells = []

    def notes(path, lst):
        for j, note in enumerate(php.values(lst)):
            for field in ('heading', 'html', 'photo_tag'):
                cells.append(('%s[%d].%s' % (path, j, field), cell_text(note[field])))

    for key in SECTIONS:
        if key in NOTES_ONLY_SECTIONS:
            notes(key, doc[key])
            continue
        for i, row in enumerate(php.values(doc[key])):
            path = '%s[%d]' % (key, i)
            for field, value in row.items():
                if field not in NOT_CONTENT and isinstance(value, str):
                    cells.append(('%s.%s' % (path, field), cell_text(value)))
            for notes_key in ('notes', 'additional_notes'):
                if notes_key in row:
                    notes('%s.%s' % (path, notes_key), row[notes_key])
    return cells


def word_pattern(word):
    """A whole-word, any-case pattern for a word or phrase (any run of spaces between its words)."""
    body = r'\s+'.join(regex.escape(w) for w in word.split())
    return regex.compile(r'(?<![\p{L}\p{N}])' + body + r'(?![\p{L}\p{N}])', regex.IGNORECASE)


# Decision record 0003, docx rule 4 (replacing 0002, E14.4): AYUSH terms are used only in Medical uses (its cells, its
# rows' notes and the Medical uses general notes), each followed by its English translation after a hyphen
# ("Jwaram-Fever", "Pandu - Anaemia"), and nowhere else in the monograph. A formulation's own name is no content, and
# its dosage forms as its system names them (dosage_form_under, dosage_form_som: "Churna") may be AYUSH terms.
AYUSH_MEDICAL_USES = regex.compile(r'medical_uses\[\d+\]\..+|medical_uses_notes\[\d+\]\.\w+')
AYUSH_EXEMPT = regex.compile(r'important_formulations\[\d+\]\.(?:dosage_form_under|dosage_form_som)')
# what follows an AYUSH term in Medical uses: a hyphen (or dash) and an English word
TRANSLATED = regex.compile(r'\s*[-\u2013\u2014]\s*\p{L}')


def word_list(lists, key):
    """One wording list, blank entries left out."""
    return [w for w in lists.get(key) or [] if php.trim(w) != '']


def banned_word_problems(doc, lists):
    """Cells using a banned word, or holding only a `banned_alone` word. A banned word that is an AYUSH term follows
    the AYUSH rule instead (ayush_term_problems reports it), so a cell is reported once."""
    problems = []
    ayush = {php.strtolower(php.trim(w)) for w in word_list(lists, 'ayush_terms')}
    patterns = [(w, word_pattern(w)) for w in word_list(lists, 'banned')]
    alone = {php.strtolower(php.trim(w)) for w in lists['banned_alone']}
    for path, text in content_cells(doc):
        for word, pattern in patterns:
            if php.strtolower(php.trim(word)) in ayush:
                continue
            if pattern.search(text):
                problems.append((path, '"%s" is a banned word (ai_research/wording.json): name the specific condition, '
                                       'action or modern term instead' % php.strtolower(word)))
        whole = php.strtolower(text.rstrip('.'))
        if whole in alone:
            problems.append((path, '"%s" alone is too vague (ai_research/wording.json): name the specific kind' % whole))
    return problems


def phrase_problems(doc, lists, key, message, where=None):
    """[(path, message % word)] for every content cell holding a word of the list; `where`, if given, a predicate on
    the cell's path that picks the cells checked."""
    patterns = [(w, word_pattern(w)) for w in word_list(lists, key)]
    problems = []
    for path, text in content_cells(doc):
        if where is not None and not where(path):
            continue
        found = [w for w, pattern in patterns if pattern.search(text)]
        if found:
            problems.append((path, message % php.strtolower(found[0])))
    return problems


def ayush_term_problems(doc, lists):
    """Decision record 0003 (docx rule 4, replacing 0002, E14.4): an AYUSH term outside Medical uses, or in Medical uses
    without its English translation after a hyphen ("Jwara-Fever")."""
    patterns = [(w, word_pattern(w)) for w in word_list(lists, 'ayush_terms')]
    problems = []
    for path, text in content_cells(doc):
        if AYUSH_EXEMPT.fullmatch(path):
            continue
        medical = AYUSH_MEDICAL_USES.fullmatch(path) is not None
        for word, pattern in patterns:
            bad = [m for m in pattern.finditer(text) if not medical or not TRANSLATED.match(text, m.end())]
            if not bad:
                continue
            if medical:
                problems.append((path, '"%s" is an AYUSH term: in Medical uses write its English translation after a '
                                       'hyphen, e.g. "Jwara-Fever" (ai_research/wording.json, ayush_terms; decision '
                                       'record 0003)' % php.strtolower(bad[0].group(0))))
            else:
                problems.append((path, '"%s" is an AYUSH term: AYUSH terms are used only in Medical uses, written with '
                                       'their English ("Jwara-Fever"); elsewhere use the modern term (ai_research/'
                                       'wording.json, ayush_terms; decision record 0003)' % php.strtolower(bad[0].group(0))))
            break
    return problems


def invented_category_problems(doc, lists):
    """Decision record 0002, E14.8: a category no source states ("working equivalent", "D-equivalent", editorial)."""
    return phrase_problems(doc, lists, 'invented_categories',
                           '"%s": only a category a source states, never a working equivalent or an editorial one; with '
                           'none, leave it out and write a searched line (ai_research/wording.json; E14.8)')


# E12 reports a legal status of "Not retrieved" (research.legal_status_problems)
LEGAL_STATUS_CELL = regex.compile(r'legal_status\[\d+\]\.legal_status')


def not_retrieved_problems(doc, lists):
    """Decision record 0002, E14.13: a row or note saying nothing was found ("Not retrieved", "Left empty")."""
    return phrase_problems(doc, lists, 'not_retrieved',
                           '"%s" is never a row or note: leave it out and say what was searched in a searched line '
                           '(ai_research/wording.json; E14.13)',
                           lambda path: LEGAL_STATUS_CELL.fullmatch(path) is None)


# Decision record 0002, E14.12: table cells give full names ("glycyrrhizin", not "GZ"); an abbreviation goes only in a
# note, after the full name once. An abbreviation is a word with two or more capital letters and no small one ("GZ",
# "INR", "COX-2", "CYP3A4"); `abbreviations_allowed` lists the ones the owner accepts in cells (E15.3: "UPI", "LDL").
ABBREVIATION = regex.compile(r'(?<![\p{L}\p{N}-])(?=(?:[\p{N}-]*\p{Lu}){2})[\p{Lu}\p{N}-]+(?![\p{L}\p{N}-])')
# A Roman numeral (I to XXXIX) after a word ("Type II", "Vol. III", "Appendix II") is a number, no abbreviation
ROMAN_NUMERAL = regex.compile(r'X{0,3}(?:IX|IV|V?I{0,3})')
AFTER_A_WORD = regex.compile(r'\p{L}\.?\s+$')


def abbreviations(text):
    """The abbreviations in a cell's text, in order."""
    return [m.group(0) for m in _abbreviation_matches(text)]


def _abbreviation_matches(text):
    return [m for m in ABBREVIATION.finditer(text)
            if not (ROMAN_NUMERAL.fullmatch(m.group(0)) and AFTER_A_WORD.search(text[:m.start()]))]


# Decision record 0003: a compound is written "Glycyrrhizin (GZ)", the full name first; the abbreviation may follow in
# the same cell. Up to 8 words, "(", the abbreviation, ")"; the words spell it: its first letter starts one of them and
# its other letters follow in order ("High-performance liquid chromatography (HPLC)", not "0.4 per cent (HPLC)").
DEFINED_BEFORE = regex.compile(r'((?:[\p{L}\p{N}][\p{L}\p{N}\'-]*[\s,]+){0,7}\p{L}[\p{L}\p{N}\'-]*)\s*\(\s*$')
DEFINED_AFTER = regex.compile(r'\s*\)')


def spells(name, abbreviation):
    """Do the words of a name spell the abbreviation (its letters in order, the first at the start of a word)?"""
    letters = [c for c in php.strtolower(abbreviation) if c.isalpha()]
    name = php.strtolower(name)
    if not letters:
        return False
    for start in [m.start() for m in regex.finditer(r'(?<![\p{L}\p{N}])\p{L}', name)]:
        if name[start] != letters[0]:
            continue
        at = start + 1
        for c in letters[1:]:
            at = name.find(c, at) + 1
            if at == 0:
                break
        else:
            return True
    return False


def undefined_abbreviations(text, allowed=()):
    """The abbreviations in a text that are neither allowed (lower-case set), part of an evidence label "(RCT, Level
    1b)", nor written after their full name ("Glycyrrhizin (GZ)") earlier in the same text."""
    from .general_rules import EVIDENCE_LABEL
    labels = [(m.start(), m.end()) for m in EVIDENCE_LABEL.finditer(text)]
    defined = set()
    found = []
    for m in _abbreviation_matches(text):
        word = m.group(0)
        if php.strtolower(word) in allowed or word in defined or any(a <= m.start() < b for a, b in labels):
            continue
        before = DEFINED_BEFORE.search(text[:m.start()])
        if before and DEFINED_AFTER.match(text, m.end()) and spells(before.group(1), word):
            defined.add(word)
            continue
        found.append(word)
    return found


# The sections shown as tables on the public page, one row per table row (names and notes are not cells)
LIST_TABLES = ('parts_used', 'adulterants', 'natural_content', 'medical_uses', 'dosage_forms', 'food_forms', 'important_formulations',
               'lab_values', 'legal_status',
               # decision record 0003, sections 10 and 11: tables with their own columns (E14.12 / G10 on the new cells)
               'experimental_pharmacology', 'clinical_pharmacology')


def table_cells(doc):
    """The table cells, as (path, text): every content field of a row of the list tables (LIST_TABLES), and the
    first column (sub_heading) and the columns of every row at an E14.6 table heading. Notes are not cells, nor are
    the rows at a heading + notes heading."""
    from .export import HEADING_SECTIONS, TABLE_COLUMNS, table_columns
    cells = []
    for key in LIST_TABLES:
        for i, row in enumerate(php.values(doc[key])):
            for field, value in row.items():
                if key == 'lab_values' and field == 'sub_heading':
                    continue   # decision record 0003, Lab values: a fixed name from wording.json lab_subheadings
                if field not in NOT_CONTENT and isinstance(value, str):
                    cells.append(('%s[%d].%s' % (key, i, field), cell_text(value)))
    for key in TABLE_COLUMNS:
        for i, row in enumerate(php.values(doc[key])):
            own = table_columns(key, row.get(HEADING_SECTIONS[key]['field']))
            if not own:
                continue
            for field in ('sub_heading',) + own:
                cells.append(('%s[%d].%s' % (key, i, field), cell_text(php.strval(row.get(field)))))
    return cells


def abbreviation_problems(doc, lists):
    """Decision record 0002, E14.12 and 0003: an abbreviation in a table cell not written after its full name
    ("Glycyrrhizin (GZ)"), unless accepted (E15.3) or part of an evidence label (notes are not checked)."""
    allowed = {php.strtolower(php.trim(w)) for w in word_list(lists, 'abbreviations_allowed')}
    problems = []
    for path, text in table_cells(doc):
        found = undefined_abbreviations(text, allowed)
        if found:
            problems.append((path, '"%s" is an abbreviation: write the full name first, e.g. "Glycyrrhizin (GZ)" '
                                   '(ai_research/wording.json, abbreviations_allowed; E14.12, decision record 0003)'
                             % found[0]))
    return problems


# Name-type cells: one name each (section => the field; pharmacodynamics only on its table rows). Decision record 0003,
# one item per row: the first column of every table (legal status's authority is an official body's own name).
NAME_FIELDS = (('parts_used', 'part'), ('adulterants', 'name'), ('natural_content', 'phyto_chemical'), ('medical_uses', 'diseases'),
               ('dosage_forms', 'dosage_form'), ('food_forms', 'food_form_used'),
               ('important_formulations', 'formulation'), ('lab_values', 'test_name'), ('lab_values', 'phytochemical'),
               ('pharmacodynamics', 'sub_heading'), ('pharmacovigilance', 'sub_heading'),
               # decision record 0003, section 13: one subject per pharmacokinetics row
               ('pharmacokinetics', 'subject'),
               # decision record 0003, section 20: one classification per legal status row
               ('legal_status', 'classification_name'),
               # decision record 0003, X1 and G4: one activity, one condition per row
               ('experimental_pharmacology', 'heading'), ('clinical_pharmacology', 'heading'))
# "," (not between digits: "1,8-cineole" is one name), "+", "/", " and "
CLUSTER = regex.compile(r'(?<!\d),|,(?!\d)|\+|/|\sand\s', regex.IGNORECASE)


def one_name_problems(doc, lists):
    """Name-type cells holding more than one name."""
    problems = []
    exceptions = {php.strtolower(php.trim(w)) for w in lists['one_name_exceptions']}
    for key, field in NAME_FIELDS:
        for i, row in enumerate(php.values(doc[key])):
            if key == 'pharmacodynamics' and not table_columns(key, row['index_sort']):
                continue   # a heading + notes row: sub_heading is a free sub-heading
            # decision record 0002, E14.6: at Pregnancy and Breast-feeding sub_heading is the classification system,
            # one name written in full (E14.12), which may contain "and" ("Food and Drug Administration")
            if key == 'pharmacovigilance' and php.intval(row['index']) in (7, 8):
                continue
            text = cell_text(php.strval(row.get(field)))
            if CLUSTER.search(text) and php.strtolower(text) not in exceptions:
                problems.append(('%s[%d].%s' % (key, i, field), '"%s" holds more than one name: give one name per row '
                                 '(a real name with ",", "+", "/" or " and " goes in one_name_exceptions, '
                                 'ai_research/wording.json)' % text))
    return problems


# Natural content: at most this many distinct names per type (0 nutrients, 1 phytochemicals).
NATURAL_CONTENT_LIMITS = {0: ('nutrients', 10), 1: ('phytochemicals', 12)}
FORMULATIONS_PER_SYSTEM = 8


def count_problems(doc):
    """Natural content over its limits; formulations over 8 per system, of an unknown system, or out of system order."""
    problems = []
    for kind, (what, limit) in NATURAL_CONTENT_LIMITS.items():
        names = {php.strtolower(cell_text(r['phyto_chemical'])) for r in php.values(doc['natural_content'])
                 if r['type'] == kind and cell_text(r['phyto_chemical']) != ''}
        if len(names) > limit:
            problems.append(('natural_content', '%d %s: keep the %d most important' % (len(names), what, limit)))
    counts = {}
    highest_rank = -1
    for i, row in enumerate(php.values(doc['important_formulations'])):
        system = php.trim(row['system_of_medicine'])
        if system not in SYSTEMS:
            problems.append(('important_formulations[%d].system_of_medicine' % i,
                             '"%s" is not one of %s' % (system, ', '.join(SYSTEMS))))
            continue
        counts[system] = counts.get(system, 0) + 1
        rank = SYSTEMS.index(system)
        if rank < highest_rank:
            problems.append(('important_formulations[%d]' % i, 'out of order: rows go by system, %s' % ', '.join(SYSTEMS)))
        highest_rank = max(highest_rank, rank)
    for system in SYSTEMS:
        if counts.get(system, 0) > FORMULATIONS_PER_SYSTEM:
            problems.append(('important_formulations', '%d %s formulations: keep the %d most important'
                             % (counts[system], system, FORMULATIONS_PER_SYSTEM)))
    return problems


# Decision record 0003: word limits. The section chats register theirs in ai_research/wording.json, `word_limits`:
# {"where": a regular expression matched against a whole cell path (as content_cells gives them, e.g.
# "description\\[\\d+\\]\\.html"), "max": the most words, "per": "cell" (each cell, the default) or "all" (the
# matching cells together), "rule": where the limit is written (e.g. "0003-context/description.md")}.
WORD = regex.compile(r'[\p{L}\p{N}]+(?:[\'\u2019.-][\p{L}\p{N}]+)*')


def word_count(text):
    """Words in a cell's text (tags already removed)."""
    return len(WORD.findall(text))


def _rows_at_heading(doc, heading):
    """0003-context/pharmacovigilance.md: the row paths ("pharmacovigilance[3]") of the fixed-heading sections' rows at
    this heading (index or index_sort), for a word_limits entry with "heading"."""
    from .export import HEADING_SECTIONS
    out = set()
    for key, spec in HEADING_SECTIONS.items():
        for i, row in enumerate(php.values(doc.get(key) or [])):
            if php.intval(row.get(spec['field'])) == heading:
                out.add('%s[%d]' % (key, i))
    return out


def word_limit_problems(doc, lists):
    """Cells (or groups of cells) over a word limit registered in wording.json; a bad entry raises RuntimeError. An
    entry with "heading" counts only the rows at that fixed heading (0003-context/pharmacovigilance.md)."""
    problems = []
    cells = content_cells(doc)
    for limit in lists.get('word_limits') or []:
        try:
            where = regex.compile(php.strval(limit.get('where')))
        except regex.error as e:
            raise RuntimeError('ai_research/wording.json, word_limits: "%s" is not a regular expression (%s)'
                               % (limit.get('where'), e))
        most = limit.get('max')
        per = limit.get('per') or 'cell'
        if not isinstance(most, int) or isinstance(most, bool) or most < 1 or per not in ('cell', 'all'):
            raise RuntimeError('ai_research/wording.json, word_limits: %s needs "max" (a whole number) and "per" '
                               '("cell" or "all")' % json.dumps(limit, ensure_ascii=False))
        rule = php.strval(limit.get('rule')) or 'ai_research/wording.json, word_limits'
        heading = limit.get('heading')
        if heading is not None and (not isinstance(heading, int) or isinstance(heading, bool)):
            raise RuntimeError('ai_research/wording.json, word_limits: %s: "heading" is the fixed heading\'s number '
                               '(index or index_sort), e.g. 2' % json.dumps(limit, ensure_ascii=False))
        rows = _rows_at_heading(doc, heading) if heading is not None else None
        matched = [(path, word_count(text)) for path, text in cells if where.fullmatch(path)
                   and (rows is None or path.split('.')[0] in rows)]
        if not matched:
            continue
        if per == 'all':
            total = sum(n for _, n in matched)
            if total > most:
                section = matched[0][0].split('[')[0]
                problems.append((section, '%d words in all, over the limit of %d (%s)' % (total, most, rule)))
            continue
        for path, n in matched:
            if n > most:
                problems.append((path, '%d words, over the limit of %d (%s)' % (n, most, rule)))
    return problems
