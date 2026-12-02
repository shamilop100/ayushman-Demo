"""What the converted PHP pages call while they render.

``tools/port/php2jinja.py`` turns a PHP page into a Jinja template mechanically: every PHP variable becomes an
attribute of the page's ``php`` namespace, every query a ``query()`` call, every ``include`` an include of the
converted file. This module supplies those calls and renders a converted page the way PHP ran it:

- ``query(sql, params)`` runs one PHP query (``?`` placeholders, rows as dicts; ``first`` = ``mysqli_fetch_array``);
- ``eq``/``ne``/``same``/``lt``/``cat``/``add``... are PHP 7's operators;
- ``session_validation(roles)`` stops the page with a redirect to the login page (PHP sent the redirect and went on);
- ``session_set`` writes ``$_SESSION`` back to the PHP session file (the PHP save handlers still read it);
- ``header('Location: ...')`` and ``exit`` work as in PHP: the page so far is sent, with the header.

The page is rendered with ``Template.generate`` so that ``exit`` keeps everything printed before it.
"""
import decimal
import itertools
import posixpath
import re
import time

from django.conf import settings
from django.http import HttpResponse, HttpResponseRedirect
from jinja2.utils import Namespace

from . import db
from .php import _number, _to_number, php_bool, php_eq, php_intval, php_str
from .session import ADMIN_ROLE_ID, STAFF_ROLE_ID, SUBSCRIBER_ROLE_ID, _session_file, php_session, session_check


class PhpExit(Exception):
    """``exit`` / ``die``: stop the page and send what was printed."""


class PhpRedirect(Exception):
    """A failed ``session_validation``: send only the redirect (decision Q18)."""

    def __init__(self, location):
        super().__init__(location)
        self.location = location


class Php(Namespace):
    """The variables of a running PHP page. A missing variable reads as PHP's null (an undefined Jinja value)."""

    METHODS = ('assign', 'get')

    def __getattribute__(self, name):
        # Namespace serves every attribute from its variables; the two methods must still be reachable
        if name in Php.METHODS or name == '__class__':
            return object.__getattribute__(self, name)
        return Namespace.__getattribute__(self, name)

    def get(self, name, default=None):
        return object.__getattribute__(self, '_Namespace__attrs').get(name, default)

    def assign(self, name, value):
        object.__getattribute__(self, '_Namespace__attrs')[name] = value
        return value


class Page:
    """Per-request state shared by the templates of one PHP page."""

    def __init__(self, request, script):
        self.request = request
        self.script = script  # e.g. 'Admin/Drugs/front_end/add_drug.php' (PHP's working directory is its folder)
        self.cwd = posixpath.dirname(script)
        self.headers = []
        self.status = 200
        self.session = php_session(request) or {}
        self.session_changed = False
        self.declared = set()


def _defined(value):
    from jinja2 import Undefined
    return None if isinstance(value, Undefined) else value


# ---- PHP operators -------------------------------------------------------------------------------------------

def eq(a, b):
    return php_eq(_defined(a), _defined(b))


def ne(a, b):
    return not eq(a, b)


def same(a, b):
    """``===``: same type and value (int and str differ)."""
    a, b = _defined(a), _defined(b)
    if type(a) is not type(b):
        if isinstance(a, (int, float)) and isinstance(b, (int, float)) and not isinstance(a, bool):
            return False
        return False
    return a == b


def not_same(a, b):
    return not same(a, b)


def _cmp_values(a, b):
    a, b = _defined(a), _defined(b)
    if isinstance(a, str) and isinstance(b, str):
        from .php import NUMERIC
        if not (NUMERIC.match(a) and NUMERIC.match(b)):
            return (a > b) - (a < b)
    x, y = _to_number(a if a is not None else 0), _to_number(b if b is not None else 0)
    return (x > y) - (x < y)


def lt(a, b):
    return _cmp_values(a, b) < 0


def gt(a, b):
    return _cmp_values(a, b) > 0


def le(a, b):
    return _cmp_values(a, b) <= 0


def ge(a, b):
    return _cmp_values(a, b) >= 0


def truthy(value):
    return php_bool(_defined(value))


def cat(*parts):
    """PHP's ``.``"""
    return ''.join(php_str(_defined(part)) for part in parts)


def _num(value):
    value = _defined(value)
    if isinstance(value, bool):
        return int(value)
    if isinstance(value, (int, float)):
        return value
    if isinstance(value, decimal.Decimal):
        return float(value)
    return _number(php_str(value))


def add(a, b):
    return _num(a) + _num(b)


def sub(a, b):
    return _num(a) - _num(b)


def mul(a, b):
    return _num(a) * _num(b)


def div(a, b):
    result = _num(a) / _num(b)
    return int(result) if result == int(result) else result


def neg(a):
    return -_num(a)


def post_inc(php, name):
    old = php.get(name)
    php.assign(name, _num(old) + 1 if old is not None else 1)
    return old


def pre_inc(php, name):
    return php.assign(name, _num(php.get(name)) + 1)


def post_dec(php, name):
    old = php.get(name)
    php.assign(name, _num(old) - 1)
    return old


def ternary(condition, yes, no):
    return yes if truthy(condition) else no


# ---- PHP functions the pages use -----------------------------------------------------------------------------

def isset(*values):
    return all(_defined(value) is not None for value in values)


def empty(value):
    return not truthy(value)


def count(value):
    value = _defined(value)
    if value is None:
        return 0
    if isinstance(value, (list, tuple, dict)):
        return len(value)
    return 1


def in_array(needle, haystack):
    haystack = _defined(haystack) or []
    values = haystack.values() if isinstance(haystack, dict) else haystack
    return any(eq(item, needle) for item in values)


def array(*items):
    return list(items)


def array_push(array_value, *items):
    array_value.extend(items)
    return len(array_value)


def php_trim(value, chars=None):
    text = php_str(_defined(value))
    return text.strip(chars) if chars is not None else text.strip(' \t\n\r\0\x0b')


def strtolower(value):
    return php_str(_defined(value)).lower()


def strtoupper(value):
    return php_str(_defined(value)).upper()


def ucfirst(value):
    text = php_str(_defined(value))
    return text[:1].upper() + text[1:]


def htmlspecialchars(value, *args):
    text = php_str(_defined(value))
    return (text.replace('&', '&amp;').replace('<', '&lt;').replace('>', '&gt;').replace('"', '&quot;')
            .replace("'", '&#039;'))


def nl2br(value):
    return re.sub(r'(\r\n|\n\r|\n|\r)', r'<br />\1', php_str(_defined(value)))


def str_replace(search, replace, subject):
    return php_str(_defined(subject)).replace(php_str(search), php_str(replace))


def explode(separator, value):
    return php_str(_defined(value)).split(separator)


def implode(glue, values):
    if isinstance(glue, list):
        glue, values = values, glue
    return php_str(glue).join(php_str(v) for v in (_defined(values) or []))


def strlen(value):
    return len(php_str(_defined(value)).encode('utf-8'))


def intval(value):
    return php_intval(_defined(value))


def is_numeric(value):
    from .php import NUMERIC
    value = _defined(value)
    return isinstance(value, (int, float)) and not isinstance(value, bool) or (
        isinstance(value, str) and bool(NUMERIC.match(value)))


def items(value):
    """``foreach ($array as $key => $value)``"""
    value = _defined(value)
    if value is None:
        return []
    if isinstance(value, dict):
        return list(value.items())
    return list(enumerate(value))


def set_index(php, name, key, value):
    """``$name[$key] = $value`` (``$name[] = $value`` when key is None)."""
    container = php.get(name)
    if container is None:
        container = {} if key is not None else []
        php.assign(name, container)
    if key is None:
        if isinstance(container, dict):
            container[len(container)] = value
        else:
            container.append(value)
    else:
        if isinstance(container, list):
            container = dict(enumerate(container))
            php.assign(name, container)
        container[key] = value
    return value


def forever():
    """The loop a converted ``while`` runs in (it stops with ``break``)."""
    return itertools.count()


# ---- database ------------------------------------------------------------------------------------------------

class Result(list):
    """A mysqli result: its rows, read one at a time by ``fetch``."""
    pos = 0


def query(sql, params=(), prepared=False):
    """One PHP query: the rows as dicts (later duplicate column names win, as in ``fetch_assoc``).

    A query MySQL refuses: ``mysqli_query`` returned false and the page went on (an empty result here); a
    prepared statement's ``prepare`` returned false and the next call on it was a fatal error that ended the page."""
    from django.db import DatabaseError
    try:
        return Result(db.rows(sql, [_param(p) for p in params]))
    except DatabaseError:
        if prepared:
            raise PhpExit('')
        return Result()


def fetch(result):
    """``$result->fetch_assoc()`` / ``mysqli_fetch_array($result)``: the next row, or null at the end."""
    result = _defined(result)
    if not isinstance(result, Result) or result.pos >= len(result):
        return None
    row = result[result.pos]
    result.pos += 1
    return row


def _param(value):
    value = _defined(value)
    return php_str(value) if isinstance(value, (bool, decimal.Decimal)) else value


def first(rows):
    """``mysqli_fetch_array($result)``: the first row, or null."""
    rows = _defined(rows)
    return rows[0] if rows else None


def num_rows(rows):
    rows = _defined(rows)
    return len(rows) if rows else 0


# ---- request, session, response ------------------------------------------------------------------------------

def request_globals(request):
    """``$_GET``, ``$_POST``, ``$_REQUEST`` (POST over GET) and ``$_FILES`` names as plain dicts."""
    get = {k: request.GET.get(k) for k in request.GET}
    post = {k: request.POST.get(k) for k in request.POST}
    merged = dict(get)
    merged.update(post)
    return {'_GET': get, '_POST': post, '_REQUEST': merged, '_SERVER': {'REQUEST_METHOD': request.method}}


def _php_serialize(value):
    if value is None:
        return b'N;'
    if isinstance(value, bool):
        return b'b:%d;' % int(value)
    if isinstance(value, int):
        return b'i:%d;' % value
    if isinstance(value, float):
        return ('d:%s;' % repr(value)).encode()
    if isinstance(value, dict):
        body = b''.join(_php_serialize(k) + _php_serialize(v) for k, v in value.items())
        return b'a:%d:{%s}' % (len(value), body)
    if isinstance(value, (list, tuple)):
        return _php_serialize(dict(enumerate(value)))
    text = php_str(value).encode('utf-8')
    return b's:%d:"%s";' % (len(text), text)


def write_php_session(request, values):
    """Write the session back in PHP's format, so the PHP pages see what this page set."""
    path = _session_file(request)
    if path is None:
        return
    data = b''.join(name.encode('utf-8') + b'|' + _php_serialize(value) for name, value in values.items())
    for attempt in range(5):
        try:
            path.write_bytes(data)
            return
        except PermissionError:
            time.sleep(0.05 * (attempt + 1))


class Runtime:
    """The template globals bound to one request (``page``)."""

    def __init__(self, page):
        self.page = page

    def session_validation(self, roles):
        roles = _defined(roles) or []
        login = '/Admin/login.php' if self.page.script.lower().startswith('admin/') else '/user/login.php'
        denied = session_check(self.page.request, [php_intval(r) for r in roles], login)
        if denied is not None:
            raise PhpRedirect(denied['Location'])
        self.page.session = php_session(self.page.request) or {}
        return ''

    def session_get(self, name):
        return self.page.session.get(name)

    def session_set(self, name, value):
        self.page.session[name] = _defined(value)
        self.page.session_changed = True
        return ''

    def header(self, line, *args):
        name, _, value = php_str(line).partition(':')
        self.page.headers.append((name.strip(), value.strip()))
        return ''

    def http_response_code(self, code):
        self.page.status = int(code)
        return ''

    def php_exit(self, message=None):
        raise PhpExit(php_str(_defined(message)) if message is not None else '')

    def resolve(self, path, including_dir):
        """``include 'x.php'``: './' and '../' paths from the page's folder; a bare name from the page's folder,
        else from the including file's folder (PHP's include_path '.' then the caller's directory)."""
        path = php_str(path).replace('\\', '/')
        candidates = []
        if path.startswith('/'):
            candidates.append(path.lstrip('/'))
        elif path.startswith('./') or path.startswith('../'):
            candidates.append(posixpath.normpath(posixpath.join(self.page.cwd, path)))
        else:
            candidates.append(posixpath.normpath(posixpath.join(self.page.cwd, path)))
            candidates.append(posixpath.normpath(posixpath.join(including_dir, path)))
        for candidate in candidates:
            name = template_name(candidate)
            if template_exists(name):
                return name
        return template_name(candidates[0])

    def declare_functions(self, path):
        """A file that defines functions, included again: PHP stops with "Cannot redeclare"."""
        if path in self.page.declared:
            raise PhpExit('')
        self.page.declared.add(path)
        return ''

    def notes_for(self, key):
        from .notes import notes_popup
        params = dict(self.page.request.GET.items())
        params.update(self.page.request.POST.items())
        return notes_popup(params, key)

    def globals(self):
        return {
            'notes_for': self.notes_for, 'declare_functions': self.declare_functions,
            'session_validation': self.session_validation, 'session_get': self.session_get,
            'session_set': self.session_set, 'header': self.header, 'php_exit': self.php_exit,
            'http_response_code': self.http_response_code, 'resolve': self.resolve,
            'ADMIN_ROLE_ID': ADMIN_ROLE_ID, 'SUBSCRIBER_ROLE_ID': SUBSCRIBER_ROLE_ID, 'STAFF_ROLE_ID': STAFF_ROLE_ID,
        }


PURE_GLOBALS = {
    'eq': eq, 'ne': ne, 'same': same, 'not_same': not_same, 'lt': lt, 'gt': gt, 'le': le, 'ge': ge,
    'truthy': truthy, 'cat': cat, 'add': add, 'sub': sub, 'mul': mul, 'div': div, 'neg': neg,
    'post_inc': post_inc, 'pre_inc': pre_inc, 'post_dec': post_dec, 'ternary': ternary,
    'isset': isset, 'empty': empty, 'count': count, 'in_array': in_array, 'array': array, 'array_push': array_push,
    'trim': php_trim, 'strtolower': strtolower, 'strtoupper': strtoupper, 'ucfirst': ucfirst,
    'htmlspecialchars': htmlspecialchars, 'nl2br': nl2br, 'str_replace': str_replace, 'explode': explode,
    'implode': implode, 'strlen': strlen, 'intval': intval, 'is_numeric': is_numeric,
    'query': query, 'first': first, 'fetch': fetch, 'num_rows': num_rows, 'php_str': php_str, 'Php': Php,
    'items': items, 'set_index': set_index, 'forever': forever,
    'function_exists': lambda name: False, 'defined': lambda name: True,
    # constants from constant-values.php
    'MAJOR_NUTRIENTS': 0, 'MAJOR_PHYTO_CHEMICAL': 1, 'CLASSICAL': 0, 'PHARMACOLOGICAL_STUDY': 1,
    'THERAPUTIC_ACTION': 0, 'IN_DISEASE': 1, 'IN_SIGNS_AND_SYMPTOMS': 2, 'OTHER': 1,
}


def _notes_popup_img_src(root_uri, fold, photo):
    from .notes import notes_popup_img_src
    return notes_popup_img_src(fold, photo)


def _register_functions():
    from .phpfuncs import FUNCTIONS
    PURE_GLOBALS.update(FUNCTIONS)
    PURE_GLOBALS['notes_popup_img_src'] = _notes_popup_img_src


_register_functions()


def template_name(php_path):
    """The converted template of a PHP file: 'php/<path from admin/>'."""
    return 'php/' + posixpath.normpath(php_path.replace('\\', '/')).lstrip('/')


def template_exists(name):
    return (settings.WEB_DIR / 'phpsite' / 'jinja2' / name).is_file()


def render_php(request, script, extra=None):
    """Run the converted PHP page ``script`` (path from ``admin/``) and return the response PHP would send."""
    from django.template import engines
    env = engines['jinja2'].env
    page = Page(request, script)
    runtime = Runtime(page)
    template = env.get_template(template_name(script))
    php = Php()
    from .site_address import root_uris
    context = dict(request_globals(request), php=php, **runtime.globals())
    context.update(root_uris(request))
    if extra:
        context.update(extra)
    chunks = []
    try:
        for chunk in template.generate(context):
            chunks.append(chunk)
    except PhpRedirect as redirect:
        return HttpResponseRedirect(redirect.location)
    except PhpExit as stop:
        chunks.append(str(stop))
    if page.session_changed:
        write_php_session(request, page.session)
    response = HttpResponse(''.join(chunks), status=page.status, content_type='text/html; charset=UTF-8')
    for name, value in page.headers:
        if name.lower() == 'location':
            response.status_code = 302
        response[name] = value
    return response
