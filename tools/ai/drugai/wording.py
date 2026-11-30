"""Ticket 21's wording and structure rules, which the gate (check_research.py) applies to a research file:
 - banned words (ai_research/wording.json) anywhere in the content, except the classical term in a medical use's
   "Classical term: <term>" note label (decision record 0001, D8);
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


def load(path=None):
    """The wording lists: {'banned': [...], 'banned_alone': [...], 'one_name_exceptions': [...]}."""
    path = path or wording_path()
    try:
        with open(path, encoding='utf-8') as f:
            data = json.load(f)
    except (OSError, ValueError) as e:
        raise RuntimeError('cannot read the wording lists %s: %s' % (path, e))
    return {k: [str(w) for w in data.get(k) or []] for k in ('banned', 'banned_alone', 'one_name_exceptions')}


# Row fields that are not content: enums, file paths, and proper names (a formulation, product, brand or company).
# The drug block (taxonomy) and names are not content either.
NOT_CONTENT = ('evidence', 'photo', 'formulation', 'name_of_product', 'company_name', 'brand_name', 'company',
               'sources', 'notes', 'additional_notes')
NOTES_ONLY_SECTIONS = ('description', 'medical_uses_notes')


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


# Decision record 0001, D8: a medical use's Notes (column 11) may name the classical term as a label only,
# "Classical term: Jwara"; the term runs to the end of the sentence. Column 3 (diseases) keeps modern terms only.
CLASSICAL_TERM = regex.compile(r'Classical term:[^.;\n]*')
CLASSICAL_TERM_CELL = regex.compile(r'medical_uses\[\d+\]\.notes\[\d+\]\.html')


def banned_word_problems(doc, lists):
    """Cells using a banned word, or holding only a `banned_alone` word."""
    problems = []
    patterns = [(w, word_pattern(w)) for w in lists['banned'] if php.trim(w) != '']
    alone = {php.strtolower(php.trim(w)) for w in lists['banned_alone']}
    for path, text in content_cells(doc):
        if CLASSICAL_TERM_CELL.fullmatch(path):
            text = CLASSICAL_TERM.sub('', text)  # the label may hold the classical term (D8)
        for word, pattern in patterns:
            if pattern.search(text):
                problems.append((path, '"%s" is a banned word (ai_research/wording.json): name the specific condition, '
                                       'action or modern term instead' % php.strtolower(word)))
        whole = php.strtolower(text.rstrip('.'))
        if whole in alone:
            problems.append((path, '"%s" alone is too vague (ai_research/wording.json): name the specific kind' % whole))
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
