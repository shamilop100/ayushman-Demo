"""Run a copy of the old PHP site and the Django site side by side and compare their pages (decision Q10).

PHP is no longer part of the demo. To port another area (docs/python-port/porting-an-area.md), bring the PHP back
from the git tag ``php-final`` into a folder next to the demo and set:

    AYUSHMAN_PHP_ROOT   that folder (it holds admin/; copy the demo's .env into it, PHP's env.php reads ../.env)
    AYUSHMAN_PHP_EXE    php.exe (default: ayushman project/php74/php.exe, with its php.ini beside it)

Without them every test that uses ``servers`` / ``SaveServers`` is skipped.

``Servers`` starts both on free ports, each already logged in (no password needed): PHP through a session file in a
temporary folder, Django through a session of its own (tests/web/login.py); ``fetch`` sends both cookies.
``canonical`` turns a page into a list of tokens that ignores what a browser ignores: whitespace, comments, attribute
order and quoting, and entity spelling. PHP's own notices and warnings (``display_errors = On`` prints them into the
page) are removed first and counted: they are PHP bugs, not content.
"""
import contextlib
import html.parser
import os
import re
import socket
import subprocess
import sys
import tempfile
import time
import urllib.error
import urllib.parse
import urllib.request
from pathlib import Path

DEMO = Path(__file__).resolve().parents[2]
PHP_ROOT = Path(os.environ['AYUSHMAN_PHP_ROOT']) if os.environ.get('AYUSHMAN_PHP_ROOT') else None
PHP = Path(os.environ.get('AYUSHMAN_PHP_EXE') or DEMO.parent / 'php74' / 'php.exe')
PHP_INI = PHP.parent / 'php.ini'
PYTHON = Path(sys.executable)
USER_AGENT = 'ayushman-parity-test'
SESSION_ID = 'parityrun0001'
DJANGO_SESSION = {}   # the Django session cookie of the running Servers


def php_available():
    """'' when a PHP copy can be started; otherwise why not."""
    if PHP_ROOT is None:
        return 'AYUSHMAN_PHP_ROOT is not set (see docs/python-port/porting-an-area.md)'
    if not (PHP_ROOT / 'admin').is_dir():
        return 'no admin/ folder in AYUSHMAN_PHP_ROOT (%s)' % PHP_ROOT
    if not (PHP_ROOT / '.env').is_file():
        return "copy the demo's .env into %s (PHP reads it from there)" % PHP_ROOT
    if not PHP.is_file():
        return 'php.exe not found at %s (set AYUSHMAN_PHP_EXE)' % PHP
    return ''


def require_php():
    import pytest
    reason = php_available()
    if reason:
        pytest.skip('no PHP copy: ' + reason)


def django_login(roles=(1, 2), **extra):
    """Log the Django side in (its own session, like the login page leaves it) and remember the cookie."""
    import django
    django.setup()
    from django.conf import settings
    from login import log_in

    class _Client:
        cookies = {}
    store = log_in(_Client, roles=roles, user_agent=USER_AGENT, login_id='parity', **extra)
    DJANGO_SESSION.clear()
    DJANGO_SESSION[settings.SESSION_COOKIE_NAME] = store.session_key
    return store

PHP_MESSAGE = re.compile(r'<br />\s*<b>(Notice|Warning|Deprecated|Fatal error|Parse error)</b>:.*?'
                         r'on line <b>\d+</b><br />\s*', re.S)


def free_port():
    with contextlib.closing(socket.socket()) as sock:
        sock.bind(('127.0.0.1', 0))
        return sock.getsockname()[1]


def php_session_file(folder, roles=(1, 2), client_ip='127.0.0.1', user_agent=USER_AGENT, session_id=SESSION_ID,
                     **items):
    """A PHP session as backend_login.php + create_session() leave it (``items``, e.g. ``drug_id='8'``: as the edit
    pages set them)."""
    def s(text):
        return 's:%d:"%s";' % (len(text.encode('utf-8')), text)
    role_items = ''.join('i:%d;i:%d;' % (i, role) for i, role in enumerate(roles))
    data = ('login_id|%suer_id|i:1;CLIENT_IP|%sUSER_AGENT|%sUSER_ROLES|a:%d:{%s}'
            % (s('parity'), s(client_ip), s(user_agent), len(roles), role_items))
    for name, value in items.items():
        data += '%s|%s' % (name, s(str(value)))
    path = Path(folder) / ('sess_' + session_id)
    path.write_bytes(data.encode('utf-8'))
    return path


class Response:
    def __init__(self, status, headers, body):
        self.status, self.headers, self.body = status, headers, body

    @property
    def text(self):
        return self.body.decode('utf-8', 'replace')


class _NoRedirect(urllib.request.HTTPRedirectHandler):
    def redirect_request(self, *args, **kwargs):
        return None


OPENER = urllib.request.build_opener(_NoRedirect)


def multipart(fields, files):
    """A multipart/form-data body like a browser's form with ``enctype="multipart/form-data"``.

    ``fields``: (name, value) pairs; ``files``: {field: (filename, bytes)}. Returns (body, content type)."""
    boundary = '----ayushmanparity%d' % int(time.time() * 1000)
    parts = []
    for name, value in fields:
        parts.append(('--%s\r\nContent-Disposition: form-data; name="%s"\r\n\r\n' % (boundary, name)).encode()
                     + str(value).encode('utf-8') + b'\r\n')
    for name, (filename, content) in files.items():
        parts.append(('--%s\r\nContent-Disposition: form-data; name="%s"; filename="%s"\r\n'
                      'Content-Type: application/octet-stream\r\n\r\n' % (boundary, name, filename)).encode()
                     + content + b'\r\n')
    return b''.join(parts) + ('--%s--\r\n' % boundary).encode(), 'multipart/form-data; boundary=' + boundary


def fetch(base, path, data=None, cookie=True, user_agent=USER_AGENT, files=None, cookies=None):
    """GET (no ``data``) or POST ``path``. ``data``: a dict or (name, value) pairs; with ``files`` the POST is
    multipart, as the Admin forms send it."""
    headers = {'User-Agent': user_agent}
    jar = dict(dict(DJANGO_SESSION, PHPSESSID=SESSION_ID) if cookie else {}, **(cookies or {}))
    if jar:
        headers['Cookie'] = '; '.join('%s=%s' % item for item in jar.items())
    pairs = list(data.items()) if isinstance(data, dict) else data
    if files is not None:
        body, headers['Content-Type'] = multipart(pairs or [], files)
    elif pairs is not None:
        body = urllib.parse.urlencode(pairs).encode()
        headers['Content-Type'] = 'application/x-www-form-urlencoded'
    else:
        body = None
    request = urllib.request.Request(base + path, data=body, headers=headers)
    try:
        with OPENER.open(request, timeout=60) as response:
            return Response(response.status, response.headers, response.read())
    except urllib.error.HTTPError as error:
        return Response(error.code, error.headers, error.read())


def _php_process(port, sessions, database=None):
    admin = PHP_ROOT / 'admin'
    env = dict(os.environ, AYUSHMAN_PARITY_DB=database) if database else dict(os.environ)
    return subprocess.Popen(
        [str(PHP), '-c', str(PHP_INI), '-d', 'auto_prepend_file=%s' % (admin / 'demo_guard.php'),
         '-d', 'session.save_path=%s' % sessions,
         '-S', '127.0.0.1:%d' % port, '-t', str(admin), str(admin / 'router.php')],
        cwd=str(admin), env=env, stdout=subprocess.DEVNULL, stderr=subprocess.DEVNULL)


def _django_process(port, log, database=None):
    env = dict(os.environ, AYUSHMAN_DEBUG_LOG='1', PYTHONUNBUFFERED='1')
    if database:
        env['AYUSHMAN_PARITY_DB'] = database
    return subprocess.Popen(
        [str(PYTHON), 'manage.py', 'runserver', '--noreload', '--nothreading', '127.0.0.1:%d' % port],
        cwd=str(DEMO / 'web'), env=env, stdout=subprocess.DEVNULL, stderr=open(log, 'wb'))


class Servers:
    """A PHP copy (as start.ps1 ran it) and Django, each logged in as an admin and subscriber."""

    def __init__(self):
        self.tmp = tempfile.TemporaryDirectory(prefix='ayushman-parity-')
        self.sessions = Path(self.tmp.name)
        self.php_port, self.django_port = free_port(), free_port()
        self.php = 'http://127.0.0.1:%d' % self.php_port
        self.django = 'http://127.0.0.1:%d' % self.django_port
        self.procs = []
        self.django_log = Path(tempfile.gettempdir()) / ('ayushman-parity-django-%d.log' % self.django_port)

    def __enter__(self):
        require_php()
        php_session_file(self.sessions)
        django_login()
        self.procs.append(_php_process(self.php_port, self.sessions))
        self.procs.append(_django_process(self.django_port, self.django_log))
        for base in (self.php, self.django):
            self._wait(base)
        return self

    def _wait(self, base):
        deadline = time.time() + 30
        while time.time() < deadline:
            try:
                fetch(base, '/robots.txt', cookie=False)
                return
            except OSError:
                time.sleep(0.2)
        raise RuntimeError('server did not start: ' + base)

    def __exit__(self, *exc):
        for proc in self.procs:
            proc.terminate()
        for proc in self.procs:
            try:
                proc.wait(timeout=10)
            except subprocess.TimeoutExpired:
                proc.kill()
        self.tmp.cleanup()


PARITY_PHP_DB, PARITY_PY_DB = 'ayushman_demo_parity_php', 'ayushman_demo_parity_py'


class SaveServers(Servers):
    """For save handlers: PHP writes to one copy of the demo database, Django to the other
    (``tools/port/setup_parity_dbs.ps1`` creates both), so the rows each one writes can be compared. Both start logged
    in as an admin with ``item`` set as the edit pages set it (e.g. ``{'drug_id': '8'}``); ``django_session()``
    reads back what the Django handlers left in their session, ``php_session()`` PHP's."""

    def __init__(self, item=None):
        super().__init__()
        self.item = dict(item or {})

    def reset_sessions(self):
        php_session_file(self.sessions, roles=(1,), **self.item)
        self.django_store = django_login(roles=(1,), **self.item)

    def php_session(self):
        from legacy.php import php_unserialize_session
        return php_unserialize_session((self.sessions / ('sess_' + SESSION_ID)).read_bytes())

    def django_session(self):
        from importlib import import_module
        from django.conf import settings
        from legacy.php import php_unserialize_session
        store = import_module(settings.SESSION_ENGINE).SessionStore(self.django_store.session_key)
        return php_unserialize_session(store['php'].encode('utf-8'))

    def __enter__(self):
        require_php()
        self.reset_sessions()
        self.procs.append(_php_process(self.php_port, self.sessions, PARITY_PHP_DB))
        self.procs.append(_django_process(self.django_port, self.django_log, PARITY_PY_DB))
        for base in (self.php, self.django):
            self._wait(base)
        return self


class _Tokens(html.parser.HTMLParser):
    def __init__(self):
        super().__init__(convert_charrefs=True)
        self.tokens = []
        self.text = []

    def _flush(self):
        text = ' '.join(''.join(self.text).split())
        if text:
            self.tokens.append('TEXT ' + text)
        self.text = []

    def handle_starttag(self, tag, attrs):
        self._flush()
        attrs = sorted((name, ' '.join((value or '').split())) for name, value in attrs)
        self.tokens.append('<%s %s>' % (tag, ' '.join('%s=%r' % pair for pair in attrs)))

    def handle_startendtag(self, tag, attrs):
        self.handle_starttag(tag, attrs)

    def handle_endtag(self, tag):
        self._flush()
        self.tokens.append('</%s>' % tag)

    def handle_data(self, data):
        self.text.append(data)

    def handle_decl(self, decl):
        self._flush()
        self.tokens.append('<!%s>' % decl.lower())

    def close(self):
        super().close()
        self._flush()


PORT_SCRIPT = re.compile(r'<script id="post-deletes">.*?</script>', re.S)


def strip_port_additions(page):
    """A Django Admin page without what the port adds on purpose (the delete script, decision Q18), and whether
    it had it."""
    return PORT_SCRIPT.subn('', page)


BLANK_STRENGTH = re.compile(r'<h4 class="pull-right">\s*<b>Strength</b> :\s*</h4>')


def strip_blank_strength(page):
    """A PHP Drug page without its blank Natural contents "Strength" line, which the port leaves out on purpose
    (decision record 0002, E14.7)."""
    return BLANK_STRENGTH.sub('', page)


def strip_php_messages(page):
    """The page without PHP's notices/warnings, and how many there were."""
    return PHP_MESSAGE.subn('', page)


def canonical(page):
    parser = _Tokens()
    parser.feed(page)
    parser.close()
    return parser.tokens


def difference(php_page, django_page, context=6, limit=60):
    """'' when the pages are the same; otherwise a readable diff of their tokens."""
    import difflib
    a, b = canonical(php_page), canonical(django_page)
    if a == b:
        return ''
    lines = list(difflib.unified_diff(a, b, 'php', 'django', n=context, lineterm=''))
    return '\n'.join(lines[:limit])
