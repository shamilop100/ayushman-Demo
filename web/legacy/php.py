"""PHP 7 behaviour the ported pages depend on.

The PHP pages echo database values, compare them with PHP's loose ``==`` and test them with PHP truthiness.
These helpers reproduce exactly that, so a ported template prints what the PHP page printed:

- ``php_str``: what ``echo $value`` prints (null -> "", true -> "1", 1.0 -> "1").
- ``php_eq`` / ``php_ne``: PHP 7 ``==`` / ``!=`` (null == "" is true; "abc" == 0 is true in PHP 7).
- ``php_bool``: PHP truthiness ("0" and "" are false).
- ``php_intval``: ``(int)`` / ``bind_param("i")`` of a request value ("362abc" -> 362).
- ``php_unserialize_session``: reads a PHP session file (``session.serialize_handler = php``).
"""
import datetime
import decimal
import re

NUMERIC = re.compile(r'^[ \t\n\r\v\f]*[+-]?(\d+(\.\d*)?|\.\d+)([eE][+-]?\d+)?$')
LEADING_NUMBER = re.compile(r'^[ \t\n\r\v\f]*[+-]?(\d+(\.\d*)?|\.\d+)([eE][+-]?\d+)?')


def php_str(value):
    """The text ``echo $value`` prints for a value fetched with mysqli."""
    if value is None or value is False:
        return ''
    if value is True:
        return '1'
    if isinstance(value, float):
        return php_float(value)
    if isinstance(value, (bytes, bytearray)):
        return bytes(value).decode('utf-8', 'replace')
    if isinstance(value, datetime.datetime):
        return value.strftime('%Y-%m-%d %H:%M:%S')
    if isinstance(value, datetime.date):
        return value.strftime('%Y-%m-%d')
    if isinstance(value, datetime.timedelta):
        seconds = int(value.total_seconds())
        sign = '-' if seconds < 0 else ''
        seconds = abs(seconds)
        return '%s%02d:%02d:%02d' % (sign, seconds // 3600, seconds // 60 % 60, seconds % 60)
    if isinstance(value, decimal.Decimal):
        return str(value)
    return str(value)


def php_float(value):
    """PHP 7 ``echo`` of a float (``precision = 14``)."""
    if value != value:
        return 'NAN'
    if value in (float('inf'), float('-inf')):
        return 'INF' if value > 0 else '-INF'
    text = '%.14G' % value
    if 'E' in text:
        mantissa, exponent = text.split('E')
        if '.' not in mantissa:
            mantissa += '.0'
        sign = exponent[0]
        return '%sE%s%d' % (mantissa, sign, int(exponent[1:]))
    return text


def _number(text):
    """PHP 7 string-to-number conversion: the leading number, or 0."""
    match = LEADING_NUMBER.match(text)
    if not match:
        return 0
    number = match.group(0).strip()
    return float(number) if any(c in number for c in '.eE') else int(number)


def _to_number(value):
    if isinstance(value, bool):
        return int(value)
    if isinstance(value, (int, float)):
        return value
    if isinstance(value, decimal.Decimal):
        return float(value)
    return _number(php_str(value))


def php_bool(value):
    """PHP truthiness."""
    if value is None:
        return False
    if isinstance(value, (bool, int, float, decimal.Decimal)):
        return bool(value)
    if isinstance(value, (list, tuple, dict)):
        return len(value) > 0
    text = php_str(value)
    return text not in ('', '0')


def php_eq(a, b):
    """PHP 7 loose equality ``$a == $b`` for scalars fetched with mysqli or taken from a request."""
    if isinstance(a, (bytes, bytearray, decimal.Decimal, datetime.date, datetime.timedelta)):
        a = php_str(a)
    if isinstance(b, (bytes, bytearray, decimal.Decimal, datetime.date, datetime.timedelta)):
        b = php_str(b)
    if a is None and b is None:
        return True
    if isinstance(a, bool) or isinstance(b, bool):
        return php_bool(a) == php_bool(b)
    if a is None:
        return php_str(b) == '' if isinstance(b, str) else not php_bool(b)
    if b is None:
        return php_str(a) == '' if isinstance(a, str) else not php_bool(a)
    if isinstance(a, str) and isinstance(b, str):
        if NUMERIC.match(a) and NUMERIC.match(b):
            return _number(a) == _number(b)
        return a == b
    return _to_number(a) == _to_number(b)


def php_ne(a, b):
    return not php_eq(a, b)


def php_in_array(needle, haystack):
    """``in_array($needle, $haystack)`` (loose)."""
    return any(php_eq(item, needle) for item in haystack)


def php_intval(value):
    """``(int)$value`` for a request value; also what ``bind_param("i", ...)`` sends."""
    if value is None:
        return 0
    if isinstance(value, bool):
        return int(value)
    if isinstance(value, int):
        return value
    number = _number(str(value))
    return int(number)


class _Reader:
    def __init__(self, data):
        self.data = data
        self.pos = 0

    def until(self, char):
        end = self.data.index(char, self.pos)
        text = self.data[self.pos:end]
        self.pos = end + 1
        return text

    def take(self, count):
        text = self.data[self.pos:self.pos + count]
        self.pos += count
        return text

    def value(self):
        kind = self.take(2)
        if kind == b'N;':
            return None
        if kind == b'b:':
            return self.until(b';') == b'1'
        if kind == b'i:':
            return int(self.until(b';'))
        if kind == b'd:':
            return float(self.until(b';'))
        if kind == b's:':
            length = int(self.until(b':'))
            self.take(1)  # opening quote
            text = self.take(length)
            self.take(2)  # closing quote and ;
            return text.decode('utf-8', 'replace')
        if kind == b'a:':
            count = int(self.until(b':'))
            self.take(1)  # {
            items = {}
            for _ in range(count):
                key = self.value()
                items[key] = self.value()
            self.take(1)  # }
            return items
        raise ValueError('unsupported PHP serialized type %r at %d' % (kind, self.pos))


def php_unserialize_session(data):
    """The variables in a PHP session file written with ``session.serialize_handler = php``."""
    reader = _Reader(data)
    values = {}
    while reader.pos < len(data):
        name = reader.until(b'|').decode('utf-8', 'replace')
        values[name] = reader.value()
    return values


def php_serialize(value):
    """PHP's ``serialize()`` of one value (lists become PHP arrays keyed 0, 1, ...)."""
    if value is None:
        return b'N;'
    if isinstance(value, bool):
        return b'b:%d;' % int(value)
    if isinstance(value, int):
        return b'i:%d;' % value
    if isinstance(value, float):
        return ('d:%s;' % repr(value)).encode()
    if isinstance(value, dict):
        body = b''.join(php_serialize(k) + php_serialize(v) for k, v in value.items())
        return b'a:%d:{%s}' % (len(value), body)
    if isinstance(value, (list, tuple)):
        return php_serialize(dict(enumerate(value)))
    text = php_str(value).encode('utf-8')
    return b's:%d:"%s";' % (len(text), text)


def php_serialize_session(values):
    """Session variables in PHP's session format (``session.serialize_handler = php``)."""
    return b''.join(name.encode('utf-8') + b'|' + php_serialize(value) for name, value in values.items())


def php_array_values(value):
    """A PHP array (a dict after unserializing) as a list of its values."""
    if isinstance(value, dict):
        return list(value.values())
    if isinstance(value, (list, tuple)):
        return list(value)
    return []
