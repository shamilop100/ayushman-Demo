"""Decision record 0003, section 19: Lab values (ai_research/decisions/0003-context/lab_values.md).

The row's type is one of five Headings (L1) and its sub_heading one of that Heading's Subheadings, a closed list in
ai_research/wording.json `lab_subheadings` (L2); rows follow the Heading and Subheading order (L3); an assay of a marker
compound names it (L4); every row has a note with its own source (L7); a "General limit for all herbal drugs" only under
Contaminants and safety (L8). The measured values (E14.10, L9) are research.lab_value_problems; the 60-word note limit is
in wording.json `word_limits`.
"""
import regex

from . import php
from .export import LAB_HEADINGS

HEADINGS = LAB_HEADINGS
CONTAMINANTS = 'Contaminants and safety'
MARKER_ASSAY = 'Assay of Marker Compounds'
GENERAL_LABEL = 'General limit for all herbal drugs'
GENERAL_NOTE = regex.compile(r'^\s*%s' % regex.escape(GENERAL_LABEL), regex.IGNORECASE)
RULE = 'decision record 0003, Lab values'


def _plain(html):
    return php.trim(php.html_entity_decode(php.strip_tags(php.strval(html))))


def subheadings(lists):
    """{Heading: [Subheading, ...]} from wording.json `lab_subheadings`, in the Headings' order; RuntimeError when a
    Heading is missing or unknown, or a list is not a list of names."""
    table = lists.get('lab_subheadings')
    if not isinstance(table, dict) or sorted(table) != sorted(HEADINGS) or not all(
            isinstance(v, list) and v and all(isinstance(x, str) and x.strip() for x in v) for v in table.values()):
        raise RuntimeError('ai_research/wording.json, lab_subheadings: give each of the five Headings (%s) its list of '
                           'Subheadings' % '; '.join(HEADINGS))
    return {h: list(table[h]) for h in HEADINGS}


def is_general_limit(row):
    """L8: a row noted "General limit for all herbal drugs"."""
    return any(GENERAL_NOTE.match(_plain(nt.get('html'))) for nt in php.values(row.get('notes') or []))


def problems(doc, lists):
    """L1-L4, L7, L8: (path, message)."""
    subs = subheadings(lists)
    found = []
    last = None   # (rank, index) of the last row with a known Heading and Subheading
    for i, row in enumerate(php.values(doc['lab_values'])):
        path = 'lab_values[%d]' % i
        heading = php.trim(php.strval(row.get('type')))
        sub = php.trim(php.strval(row.get('sub_heading')))
        rank = None
        if heading not in subs:
            found.append((path + '.type', '"%s" is not a Heading: write one of %s (%s)'
                          % (heading, '; '.join(HEADINGS), RULE)))
        elif sub not in subs[heading]:
            found.append((path + '.sub_heading', '"%s" is not a Subheading of %s: write one of %s (ai_research/'
                          'wording.json, lab_subheadings; %s)' % (sub, heading, '; '.join(subs[heading]), RULE)))
        else:
            rank = (HEADINGS.index(heading), subs[heading].index(sub))
        if rank is not None:
            if last is not None and rank < last[0]:
                found.append((path, '%s, %s after a row of a later Heading or Subheading (lab_values[%d]): rows go by '
                              'Heading, then Subheading, in the list\'s order (%s)' % (heading, sub, last[1], RULE)))
            else:
                last = (rank, i)
        if sub == MARKER_ASSAY and php.trim(php.strval(row.get('phytochemical'))) == '':
            found.append((path + '.phytochemical', 'an assay of a marker compound names the compound, full name first: '
                          '"Glycyrrhizin (GZ)" (%s)' % RULE))
        notes = [nt for nt in php.values(row.get('notes') or [])]
        if not any(_plain(nt.get('html')) for nt in notes):
            found.append((path + '.notes', 'no note: say what the test shows for this Drug, with its source (%s)' % RULE))
        for j, nt in enumerate(notes):
            if _plain(nt.get('html')) and not php.values(nt.get('sources') or []):
                found.append(('%s.notes[%d]' % (path, j), 'the note cites no source: cite the one that gives the '
                              'test\'s relevance (%s)' % RULE))
            if GENERAL_NOTE.match(_plain(nt.get('html'))) and heading != CONTAMINANTS:
                found.append(('%s.notes[%d]' % (path, j), '"%s" only under %s (%s)' % (GENERAL_LABEL, CONTAMINANTS,
                                                                                      RULE)))
    return found
