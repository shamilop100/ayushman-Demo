"""PHP behaviour the pipeline relies on, so the Python port gives byte-identical results (ticket 18).

JSON documents are handled the way PHP's json_decode($json, true) sees them: an object and a list
are both "arrays"; a dict whose keys are "0".."n-1" in order, or an empty one, encodes as a JSON list.
PhpObject marks a dict that must stay a JSON object (PHP's `(object)` cast).
"""
import html.entities
import re
from urllib.parse import urlsplit

_TRIM = ' \t\n\r\0\x0b'


def trim(s):
    """PHP trim(): strips only space, tab, newline, carriage return, NUL and vertical tab."""
    return s.strip(_TRIM)


def rtrim(s, chars=_TRIM):
    return s.rstrip(chars)


def ltrim(s, chars=_TRIM):
    return s.lstrip(chars)


def strtolower(s):
    """PHP 7.4 strtolower(): ASCII letters only."""
    return s.translate(_LOWER)


_LOWER = {c: c + 32 for c in range(ord('A'), ord('Z') + 1)}


def mb_strtolower(s):
    return s.lower()


class PhpObject(dict):
    """A dict that json_encode always writes as a JSON object, like PHP's (object) cast."""


def is_list(v):
    """drug_schema_is_list(): a JSON list, or an object PHP would read as one (keys 0..n-1 in order, or empty)."""
    if isinstance(v, list):
        return True
    if isinstance(v, dict) and not isinstance(v, PhpObject):
        return list(v.keys()) == [str(i) for i in range(len(v))] or all(
            isinstance(k, int) for k in v) and list(v.keys()) == list(range(len(v)))
    return False


def is_array(v):
    return isinstance(v, (list, dict))


def items(v):
    """foreach ($v as $k => $x) over a list or a dict."""
    return enumerate(v) if isinstance(v, list) else v.items()


def values(v):
    return list(v.values()) if isinstance(v, dict) else list(v)


def same(a, b):
    """PHP ===."""
    if isinstance(a, bool) or isinstance(b, bool):
        return isinstance(a, bool) and isinstance(b, bool) and a == b
    if type(a) is not type(b):
        if is_array(a) and is_array(b):
            ka, kb = list(_keys(a)), list(_keys(b))
            return ka == kb and all(same(x, y) for x, y in zip(values(a), values(b)))
        return False
    if is_array(a):
        ka, kb = list(_keys(a)), list(_keys(b))
        return ka == kb and all(same(x, y) for x, y in zip(values(a), values(b)))
    return a == b


def _keys(v):
    return [str(k) for k in (range(len(v)) if isinstance(v, list) else v.keys())]


def in_array_strict(v, seq):
    return any(same(v, x) for x in values(seq))


def json_encode(v, pretty=False, unescaped_slashes=True, unescaped_unicode=True):
    """PHP json_encode() with JSON_UNESCAPED_SLASHES / JSON_UNESCAPED_UNICODE / JSON_PRETTY_PRINT."""
    out = []
    _encode(v, out, pretty, 0, unescaped_slashes, unescaped_unicode)
    return ''.join(out)


def _encode(v, out, pretty, depth, slashes, uni):
    if v is None:
        out.append('null')
    elif v is True:
        out.append('true')
    elif v is False:
        out.append('false')
    elif isinstance(v, int):
        out.append(str(v))
    elif isinstance(v, float):
        out.append(_float(v))
    elif isinstance(v, str):
        out.append(_string(v, slashes, uni))
    elif isinstance(v, (list, dict)):
        as_list = isinstance(v, list) or (not isinstance(v, PhpObject) and is_list(v))
        vals = values(v)
        if not vals:
            out.append('[]' if as_list else '{}')
            return
        open_, close = ('[', ']') if as_list else ('{', '}')
        out.append(open_)
        pad = '\n' + '    ' * (depth + 1) if pretty else ''
        for i, (k, x) in enumerate(zip(_keys(v), vals)):
            if i:
                out.append(',')
            out.append(pad)
            if not as_list:
                out.append(_string(k, slashes, uni))
                out.append(': ' if pretty else ':')
            _encode(x, out, pretty, depth + 1, slashes, uni)
        if pretty:
            out.append('\n' + '    ' * depth)
        out.append(close)
    else:
        raise TypeError('cannot encode %r' % (v,))


def _float(f):
    if f != f or f in (float('inf'), float('-inf')):
        raise ValueError('Inf and NaN cannot be JSON encoded')
    if f == int(f) and abs(f) < 1e15:
        return '%d.0' % f
    r = repr(f)
    if 'e' in r:
        mant, exp = r.split('e')
        if '.' not in mant:
            mant += '.0'
        r = mant + 'e' + ('+' + exp if exp[0] != '-' else exp)
    return r


_ESC = {'"': '\\"', '\\': '\\\\', '\b': '\\b', '\f': '\\f', '\n': '\\n', '\r': '\\r', '\t': '\\t'}


def _string(s, slashes, uni):
    out = ['"']
    for ch in s:
        o = ord(ch)
        if ch in _ESC:
            out.append(_ESC[ch])
        elif ch == '/' and not slashes:
            out.append('\\/')
        elif o < 0x20:
            out.append('\\u%04x' % o)
        elif o < 0x80:
            out.append(ch)
        elif uni and o not in (0x2028, 0x2029):
            out.append(ch)
        elif o > 0xFFFF:
            o -= 0x10000
            out.append('\\u%04x\\u%04x' % (0xD800 + (o >> 10), 0xDC00 + (o & 0x3FF)))
        else:
            out.append('\\u%04x' % o)
    out.append('"')
    return ''.join(out)


def parse_url(url):
    """The parts of parse_url() the pipeline uses: dict with scheme, host, path (missing keys absent), or None."""
    try:
        p = urlsplit(url)
        host = p.hostname
    except ValueError:
        return None
    parts = {}
    if p.scheme:
        parts['scheme'] = p.scheme
    if p.netloc and host:
        parts['host'] = host
    if p.path:
        parts['path'] = p.path
    if url.startswith('https://') or url.startswith('http://'):
        if not host and p.scheme:
            return None
    return parts


def url_host(url):
    p = parse_url(url)
    return p.get('host', '') if p else ''


def url_path(url):
    p = parse_url(url)
    return p.get('path', '') if p else ''


def strip_tags(s):
    """PHP strip_tags() without allowed tags: removes tags, comments and PHP blocks."""
    out = []
    i, n = 0, len(s)
    while i < n:
        ch = s[i]
        if ch == '<' and i + 1 < n and not s[i + 1].isspace():
            if s.startswith('<!--', i):
                end = s.find('-->', i + 4)
                i = n if end < 0 else end + 3
                continue
            j, quote = i + 1, None
            while j < n:
                c = s[j]
                if quote:
                    if c == quote:
                        quote = None
                elif c in '"\'':
                    quote = c
                elif c == '>':
                    break
                j += 1
            i = j + 1
            continue
        if ch == '<' and i + 1 >= n:
            i += 1
            continue
        out.append(ch)
        i += 1
    return ''.join(out)


_ENTITY = re.compile(r'&(#[0-9]+|#[xX][0-9a-fA-F]+|[A-Za-z][A-Za-z0-9]*);')


def html_entity_decode(s):
    """html_entity_decode($s, ENT_QUOTES, 'UTF-8') (HTML 4.01 entities, numeric references)."""
    def repl(m):
        name = m.group(1)
        if name[0] == '#':
            try:
                code = int(name[2:], 16) if name[1] in 'xX' else int(name[1:])
                if code == 0 or code > 0x10FFFF or 0xD800 <= code <= 0xDFFF:
                    return m.group(0)
                return chr(code)
            except ValueError:
                return m.group(0)
        if name in html.entities.name2codepoint:
            return chr(html.entities.name2codepoint[name])
        return m.group(0)
    return _ENTITY.sub(repl, s)


def htmlspecialchars(s):
    """htmlspecialchars($s, ENT_QUOTES, 'UTF-8')."""
    return (s.replace('&', '&amp;').replace('"', '&quot;').replace("'", '&#039;')
            .replace('<', '&lt;').replace('>', '&gt;'))


def is_digits(s):
    """ctype_digit() on a non-empty string."""
    return bool(re.fullmatch(r'[0-9]+', s))


def intval(v):
    """(int) cast of a JSON scalar."""
    if v is None:
        return 0
    if isinstance(v, bool):
        return int(v)
    if isinstance(v, (int, float)):
        return int(v)
    m = re.match(r'\s*([+-]?[0-9]+)', str(v))
    return int(m.group(1)) if m else 0


def strval(v):
    """(string) cast."""
    if v is None:
        return ''
    if v is True:
        return '1'
    if v is False:
        return ''
    if isinstance(v, float):
        r = repr(v)
        return r[:-2] if r.endswith('.0') else r
    return str(v)


def empty(v):
    """PHP empty()."""
    return v is None or v is False or v == 0 and not isinstance(v, str) or v == '' or v == '0' or (
        is_array(v) and len(v) == 0)


def truthy(v):
    return not empty(v)
