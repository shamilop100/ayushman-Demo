"""Decision record 0003, section 8: Natural contents (ai_research/decisions/0003-context/natural_content.md).

At most 10 Major Nutrients/Chemicals and 12 Major Phyto Chemicals, distinct names (N1: the counts are in
wording.NATURAL_CONTENT_LIMITS and PHYTO_CAP of the importer); a Range/Value is empty or a number with its unit (N4);
every row has a note (N5); the general note is bullet points, each under 200 words (N6).
"""
import regex

from . import php
from .wording import word_count

BULLET_LIMIT = 200
RULE = 'decision record 0003, Natural contents'
# "100-200 mg/g", "2.5 %", "0.5-1.5 per cent", "3 mg/100 g": a number (or a range of numbers), then a unit
RANGE_VALUE = regex.compile(r'\d[\d.,]*(?:\s*[-\u2013]\s*\d[\d.,]*)?\s*(?:%|\p{L}+)')
LIST_ITEM = regex.compile(r'<li\b[^>]*>(.*?)</li\s*>', regex.IGNORECASE | regex.DOTALL)
LIST_WRAPPER = regex.compile(r'</?(?:ul|ol)\b[^>]*>', regex.IGNORECASE)


def _plain(html):
    return php.trim(php.html_entity_decode(php.strip_tags(php.strval(html))))


def bullets(html):
    """([bullet text, ...], the text outside the bullets) of a note's html."""
    html = php.strval(html)
    items = [_plain(m.group(1)) for m in LIST_ITEM.finditer(html)]
    outside = _plain(LIST_WRAPPER.sub(' ', LIST_ITEM.sub(' ', html)))
    return items, outside


def range_value_problem(text):
    """N4: None, or the message for a Range/Value that is neither empty nor a number with a unit."""
    text = _plain(text)
    if text == '' or RANGE_VALUE.search(text):
        return None
    return ('"%s" is not an amount with its unit (e.g. "100-200 mg/g"); leave the cell empty when no source gives one '
            '(%s, N4)' % (text, RULE))


def problems(doc):
    """[(path, message)]: the rules of section 8 that wording.py's counts and abbreviation check do not already hold."""
    found = []
    for i, row in enumerate(php.values(doc['natural_content'])):
        message = range_value_problem(row.get('range_of_value'))
        if message:
            found.append(('natural_content[%d].range_of_value' % i, message))
        if not any(_plain(nt.get('html')) != '' for nt in php.values(row.get('notes') or [])):
            found.append(('natural_content[%d].notes' % i, 'the row has no note: give the compound\'s specific indication '
                          'with its source (%s, N5)' % RULE))
    for j, note in enumerate(php.values(doc['natural_content_notes'])):
        items, outside = bullets(note.get('html'))
        path = 'natural_content_notes[%d].html' % j
        if _plain(note.get('html')) == '':
            continue
        if not items or outside != '':
            found.append((path, 'the general note is bullet points only (<ul><li>...</li></ul>), no text outside '
                                'them (%s, N6)' % RULE))
        for k, item in enumerate(items):
            if word_count(item) > BULLET_LIMIT:
                found.append((path, 'bullet %d has %d words, over the limit of %d (%s, N6)'
                              % (k + 1, word_count(item), BULLET_LIMIT, RULE)))
    return found
