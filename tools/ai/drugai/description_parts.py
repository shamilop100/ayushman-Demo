"""Decision record 0003, sections 6 and 7: Description, Part used and Adulterants
(ai_research/decisions/0003-context/description.md and parts_used.md).

The Description is one text block: one note headed "Description" (D1), with no part used in it (D3). A research Part used
row has no "Adulterants and substitutes" note any more (P4): the adulterants are the Adulterants table. The word limits
(D2 400 words in all, P3 300 a part, A3 200 an adulterant) are in wording.json `word_limits`; one item per row (P1, A1) is
`wording.one_name_problems`; an empty Adulterants section needs a `searched` line like any section (A4).
"""
import regex

from . import php

DESCRIPTION_HEADING = 'description'
# "part used" and "parts used", whatever the spacing, as words
PART_USED = regex.compile(r'(?<![\p{L}\p{N}])parts?\s+used(?![\p{L}\p{N}])', regex.IGNORECASE)
RULE_DESCRIPTION = 'decision record 0003, Description'
RULE_PARTS = 'decision record 0003, Part used'


def _plain(html):
    return php.trim(php.html_entity_decode(php.strip_tags(php.strval(html))))


def description_problems(doc):
    """D1 and D3: (path, message). Only a note with some text counts (a blank one is cleaned away)."""
    found = []
    seen = 0
    for i, nt in enumerate(php.values(doc['description'])):
        text = _plain(nt.get('html'))
        if text == '':
            continue
        path = 'description[%d]' % i
        seen += 1
        heading = php.trim(php.strval(nt.get('heading')))
        if seen > 1:
            found.append((path, 'the Description is one text block: put it in the first note, not a second (%s, D1)'
                          % RULE_DESCRIPTION))
            continue
        if PART_USED.fullmatch(heading):
            found.append((path + '.heading', 'the part used is described in the Part used table, not in the Description '
                          '(%s, D3)' % RULE_DESCRIPTION))
        elif heading != '' and php.strtolower(heading) != DESCRIPTION_HEADING:
            found.append((path + '.heading', '"%s" is not the Description\'s heading: head the one note "Description" '
                          '(%s, D1)' % (heading, RULE_DESCRIPTION)))
        if PART_USED.search(text):
            found.append((path + '.html', 'the Description does not discuss the Part used ("%s"): that is the Part used '
                          'table (%s, D3)' % (PART_USED.search(text).group(0), RULE_DESCRIPTION)))
    return found


def parts_used_problems(doc):
    """P4: a research Part used row carries no "Adulterants and substitutes" note: (path, message)."""
    found = []
    for i, row in enumerate(php.values(doc['parts_used'])):
        if any(_plain(nt.get('html')) or php.trim(php.strval(nt.get('heading'))) != ''
               for nt in php.values(row.get('additional_notes') or [])):
            found.append(('parts_used[%d].additional_notes' % i, 'write the adulterants in the Adulterants table, not as '
                          'a note of the part, and the part\'s colloquial name in `name` (%s, P4)' % RULE_PARTS))
    return found


def problems(doc):
    """Every rule of sections 6 and 7 that is not a word limit or a wording rule: (path, message)."""
    return description_problems(doc) + parts_used_problems(doc)
