"""Ticket 21's wording and structure rules, which the gate (check_research.py) applies to a research file:
 - banned words (ai_research/wording.json) anywhere in the content; an AYUSH term among them is allowed in the notes
   that decision record 0002, E14.4 names (before E14.4: only as a medical use's "Classical term: <term>" label, D8);
 - decision record 0002: AYUSH terms in the Medical uses and Dosage forms cells (E14.4), invented categories (E14.8),
   "Not retrieved" rows (E14.13), each from its list in ai_research/wording.json;
 - one name per cell in name-type fields;
 - count and order limits on natural content and formulations.
Each check returns a list of (path, message). The name format ("<Latin> - <native script>") is in research.py.
"""
import json
import os

import regex

from . import php
from .export import SECTIONS
from .paths import DEMO_DIR
from .research import INTERACTION_HEADINGS, SYSTEMS


def wording_path():
    return os.path.join(DEMO_DIR, 'ai_research', 'wording.json')


LISTS = ('banned', 'banned_alone', 'one_name_exceptions', 'ayush_terms', 'invented_categories', 'not_retrieved',
         'abbreviations_allowed')


def load(path=None):
    """The wording lists: {'banned': [...], 'banned_alone': [...], 'one_name_exceptions': [...], 'ayush_terms': [...],
    'invented_categories': [...], 'not_retrieved': [...], 'abbreviations_allowed': [...]}."""
    path = path or wording_path()
    try:
        with open(path, encoding='utf-8') as f:
            data = json.load(f)
    except (OSError, ValueError) as e:
        raise RuntimeError('cannot read the wording lists %s: %s' % (path, e))
    return {k: [str(w) for w in data.get(k) or []] for k in LISTS}


# Row fields that are not content: enums (a formulation's classification and relationship too: decision record 0002,
# E15.6), file paths, and proper names (a formulation, product, brand or company). The drug block (taxonomy) and names
# are not content either.
NOT_CONTENT = ('evidence', 'photo', 'formulation', 'name_of_product', 'company_name', 'brand_name', 'company',
               'sources', 'notes', 'additional_notes', 'classification', 'relationship')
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


# Decision record 0002, E14.4 (replacing 0001, D8's "Classical term: <term>" label): AYUSH terms go only in the
# Medical uses notes (a row's notes and the general notes) and the Dosage form notes; the cells of those two tables
# use modern medical terms only.
AYUSH_NOTE_CELL = regex.compile(r'(?:medical_uses|dosage_forms)\[\d+\]\.notes\[\d+\]\.\w+|medical_uses_notes\[\d+\]\.\w+')
AYUSH_CELL = regex.compile(r'(?:medical_uses|dosage_forms)\[\d+\]\.\w+')


def word_list(lists, key):
    """One wording list, blank entries left out."""
    return [w for w in lists.get(key) or [] if php.trim(w) != '']


def banned_word_problems(doc, lists):
    """Cells using a banned word, or holding only a `banned_alone` word. A banned word that is an AYUSH term is
    allowed in the E14.4 notes, and in the E14.4 cells ayush_term_problems reports it."""
    problems = []
    ayush = {php.strtolower(php.trim(w)) for w in word_list(lists, 'ayush_terms')}
    patterns = [(w, word_pattern(w)) for w in word_list(lists, 'banned')]
    alone = {php.strtolower(php.trim(w)) for w in lists['banned_alone']}
    for path, text in content_cells(doc):
        e14_4 = AYUSH_NOTE_CELL.fullmatch(path) or AYUSH_CELL.fullmatch(path)
        for word, pattern in patterns:
            if e14_4 and php.strtolower(php.trim(word)) in ayush:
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
    """Decision record 0002, E14.4: an AYUSH term in a Medical uses or Dosage forms cell (not its notes)."""
    return phrase_problems(doc, lists, 'ayush_terms',
                           '"%s" is an AYUSH term: the Medical uses and Dosage forms cells use modern medical terms; the '
                           'AYUSH term goes in the row\'s notes (ai_research/wording.json, ayush_terms; E14.4)',
                           lambda path: AYUSH_CELL.fullmatch(path) is not None)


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
    return [m.group(0) for m in ABBREVIATION.finditer(text)
            if not (ROMAN_NUMERAL.fullmatch(m.group(0)) and AFTER_A_WORD.search(text[:m.start()]))]


# The sections shown as tables on the public page, one row per table row (names and notes are not cells)
LIST_TABLES = ('parts_used', 'natural_content', 'medical_uses', 'dosage_forms', 'food_forms', 'important_formulations',
               'lab_values', 'legal_status')


def table_cells(doc):
    """The table cells, as (path, text): every content field of a row of the list tables (LIST_TABLES), and the
    first column (sub_heading) and the columns of every row at an E14.6 table heading. Notes are not cells, nor are
    the rows at a heading + notes heading."""
    from .export import HEADING_SECTIONS, TABLE_COLUMNS, table_columns
    cells = []
    for key in LIST_TABLES:
        for i, row in enumerate(php.values(doc[key])):
            for field, value in row.items():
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
    """Decision record 0002, E14.12: an abbreviation in a table cell (notes may use one, after the full name)."""
    allowed = {php.strtolower(php.trim(w)) for w in word_list(lists, 'abbreviations_allowed')}
    problems = []
    for path, text in table_cells(doc):
        found = [w for w in abbreviations(text) if php.strtolower(w) not in allowed]
        if found:
            problems.append((path, '"%s" is an abbreviation: write the full name in a table cell; the abbreviation may '
                                   'follow it once in the note (ai_research/wording.json, abbreviations_allowed; E14.12)'
                             % found[0]))
    return problems


# Name-type cells: one name each (section => the field; pharmacodynamics only on interaction rows).
NAME_FIELDS = (('natural_content', 'phyto_chemical'), ('medical_uses', 'diseases'),
               ('important_formulations', 'formulation'), ('pharmacodynamics', 'sub_heading'),
               ('pharmacovigilance', 'sub_heading'))
# "," (not between digits: "1,8-cineole" is one name), "+", "/", " and "
CLUSTER = regex.compile(r'(?<!\d),|,(?!\d)|\+|/|\sand\s', regex.IGNORECASE)


def one_name_problems(doc, lists):
    """Name-type cells holding more than one name."""
    problems = []
    exceptions = {php.strtolower(php.trim(w)) for w in lists['one_name_exceptions']}
    for key, field in NAME_FIELDS:
        for i, row in enumerate(php.values(doc[key])):
            if key == 'pharmacodynamics' and php.intval(row['index_sort']) not in INTERACTION_HEADINGS:
                continue
            # decision record 0002, E14.6: at Pregnancy and Breast-feeding sub_heading is the classification system,
            # one name written in full (E14.12), which may contain "and" ("Food and Drug Administration")
            if key == 'pharmacovigilance' and php.intval(row['index']) in (7, 8):
                continue
            text = cell_text(row[field])
            if CLUSTER.search(text) and php.strtolower(text) not in exceptions:
                problems.append(('%s[%d].%s' % (key, i, field), '"%s" holds more than one name: give one name per row '
                                 '(a real name with ",", "+", "/" or " and " goes in one_name_exceptions, '
                                 'ai_research/wording.json)' % text))
    return problems


# Natural content: at most this many distinct names per type (0 nutrients, 1 phytochemicals).
NATURAL_CONTENT_LIMITS = {0: ('nutrients', 6), 1: ('phytochemicals', 10)}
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
