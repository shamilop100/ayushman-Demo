"""PHP built-ins and site helper functions that converted pages call, written in Python.

Built-ins follow PHP 7's behaviour for the inputs the site passes. Site helpers are ports of PHP functions that
return a value (a Jinja macro can only print), each named after and documented with its PHP source.
"""
import json
import posixpath
import re
from urllib.parse import quote, quote_plus

from . import db
from .php import php_str

ENT_QUOTES = 3
ENT_COMPAT = 2

TAG = re.compile(r'<!--.*?-->|<\?.*?\?>|</?([A-Za-z][A-Za-z0-9]*)\b[^>]*>|<[^>]*$', re.S)


def _s(value):
    from jinja2 import Undefined
    return '' if isinstance(value, Undefined) else php_str(value)


def strip_tags(value, allowed=''):
    """``strip_tags($str, '<sub><sup>')``: remove tags except the allowed ones (and comments, PHP code)."""
    keep = {name.lower() for name in re.findall(r'<([A-Za-z][A-Za-z0-9]*)>', _s(allowed))}

    def replace(m):
        name = m.group(1)
        return m.group(0) if name and name.lower() in keep else ''
    return TAG.sub(replace, _s(value))


def rtrim(value, chars=None):
    return _s(value).rstrip(chars if chars is not None else ' \t\n\r\0\x0b')


def ltrim(value, chars=None):
    return _s(value).lstrip(chars if chars is not None else ' \t\n\r\0\x0b')


def strcasecmp(a, b):
    a, b = _s(a).lower(), _s(b).lower()
    return (a > b) - (a < b)


def substr(value, start, length=None):
    text = _s(value)
    start = int(start)
    if length is None:
        return text[start:]
    length = int(length)
    end = len(text) + length if length < 0 else (start if start >= 0 else len(text) + start) + length
    return text[start:end]


def ucwords(value):
    return re.sub(r'(^|[ \t\r\n\f\v])(\S)', lambda m: m.group(1) + m.group(2).upper(), _s(value))


def array_key_exists(key, array):
    return isinstance(array, dict) and key in array


def is_array(value):
    return isinstance(value, (list, dict))


def number_format(value, decimals=0):
    return '{:,.{}f}'.format(float(_s(value) or 0), int(decimals))


def php_round(value, precision=0):
    return round(float(_s(value) or 0), int(precision))


def str_pad(value, length, pad=' ', kind=1):
    text = _s(value)
    return text.ljust(int(length), pad[:1] or ' ') if kind == 1 else text.rjust(int(length), pad[:1] or ' ')


def json_encode(value):
    return json.dumps(value, separators=(',', ':')).replace('/', '\\/')


def urlencode(value):
    return quote_plus(_s(value), safe='')


def rawurlencode(value):
    return quote(_s(value), safe='-_.~')


def basename(value):
    return posixpath.basename(_s(value).rstrip('/'))


def natural_content_categories(con=None):
    """Port of ``Admin/Drugs/back_end/natural_content_categories.php``: every distinct saved category, cleaned."""
    sql = ("SELECT DISTINCT TRIM(REPLACE(REPLACE(REPLACE(category, '\\t', ' '), '\\r', ' '), '\\n', ' ')) AS category\n"
           "                FROM drug___natural_content\n"
           "                WHERE TRIM(REPLACE(REPLACE(REPLACE(category, '\\t', ' '), '\\r', ' '), '\\n', ' ')) <> ''\n"
           "                ORDER BY 1")
    return [row['category'] for row in db.rows(sql)]


def prepare_notes_with_link(notes, link_word, link):
    """Port of ``prepare_notes_with_link()`` (``Admin/*/back_end/php_functions_*.php``): wrap every occurrence of the
    link word in the note in a link, word by word, keeping the HTML tags around each word."""
    link_word = _s(link_word).strip(' \t\n\r\0\x0b')
    link_word_original = link_word
    for a, b in (('&', '&amp;'), ('<', '&lt;'), ('>', '&gt;')):
        link_word = link_word.replace(a, b)
        link_word_original = link_word_original.replace(a, b)
    link_word = link_word.replace(' ', '_')
    notes = _s(notes)
    for a, b in (('.', ' .'), ('(', '( '), (')', ' )'), ('&nbsp;', ' '), ('\n', ' '), ('\r', ''),
                 ('<span style="text-decoration: underline;">', '<underlinespan>')):
        notes = notes.replace(a, b)
    notes = notes.replace(link_word_original, link_word) if link_word_original != '' else notes
    prepared = ''
    for word in notes.split(' '):
        clean = strip_tags(word, '<sup><sub>')
        if clean != '':
            pieces = word.split(clean)
            if strcasecmp(link_word, clean) == 0:
                prepared_word = '<a href="' + _s(link) + '" target="_blank">' + clean + '</a>'
            else:
                prepared_word = clean
            prepared = prepared + ' ' + pieces[0] + prepared_word + (pieces[1] if len(pieces) > 1 else '')
        else:
            prepared = prepared + ' ' + word
    if link_word != '':
        prepared = prepared.replace(link_word, link_word_original)
    for a, b in (('<underlinespan>', '<span style="text-decoration: underline;">'), (' .', '.'), ('( ', '('),
                 (' ) ', ')')):
        prepared = prepared.replace(a, b)
    return prepared


def array_intersect(first, *others):
    """``array_intersect($a, $b, ...)``: the items of ``$a`` (keys kept) whose string value is in every other array."""
    def items(value):
        if isinstance(value, dict):
            return list(value.items())
        return list(enumerate(value or []))
    others = [{php_str(v) for _k, v in items(other)} for other in others]
    return {key: value for key, value in items(first) if all(php_str(value) in other for other in others)}


FUNCTIONS = {
    'strip_tags': strip_tags, 'rtrim': rtrim, 'ltrim': ltrim, 'strcasecmp': strcasecmp, 'substr': substr,
    'ucwords': ucwords, 'array_key_exists': array_key_exists, 'is_array': is_array, 'number_format': number_format,
    'round': php_round, 'str_pad': str_pad, 'json_encode': json_encode, 'urlencode': urlencode,
    'rawurlencode': rawurlencode, 'basename': basename, 'natural_content_categories': natural_content_categories,
    'prepare_notes_with_link': prepare_notes_with_link, 'ENT_QUOTES': ENT_QUOTES, 'ENT_COMPAT': ENT_COMPAT,
    'con': True, 'array_intersect': array_intersect,
}
