"""Styles, scripts, fonts and images of the site, served by Django from ``admin/`` (the PHP site's folder).

Until now these went through Django to PHP's built-in server. For an address ending in one of the ``TYPES`` below,
Django now answers as PHP's router (``admin/router.php``) and server did: ``//`` in the path is a 301 to the path
with single slashes; ``..``, backslash, ``:``, a trailing dot or space and dotfiles are 404 "Not found"; a missing
file is 404; a real file inside ``admin/`` is sent. Addresses work in any letter case, as on Windows.

In production a web server should serve these files directly; this keeps the demo working with Django in front.
"""
import os
import re
import urllib.parse
from pathlib import Path

from django.conf import settings
from django.http import FileResponse, HttpResponseNotFound, HttpResponsePermanentRedirect

from .proxy import to_php

# extension -> Content-Type (not taken from Windows' registry, which can be wrong, e.g. .js as text/plain)
TYPES = {
    'css': 'text/css', 'js': 'application/javascript', 'map': 'application/json', 'json': 'application/json',
    'svg': 'image/svg+xml', 'png': 'image/png', 'jpg': 'image/jpeg', 'jpeg': 'image/jpeg', 'gif': 'image/gif',
    'webp': 'image/webp', 'ico': 'image/x-icon', 'bmp': 'image/bmp', 'woff': 'font/woff', 'woff2': 'font/woff2',
    'ttf': 'font/ttf', 'otf': 'font/otf', 'eot': 'application/vnd.ms-fontobject',
}
PATTERN = r'(?i)^(?P<path>.+\.(%s))$' % '|'.join(TYPES)
UNSAFE = re.compile(r'[\\:\0]|(^|/)\.\.(/|$)|[. ]+(/|$)|(^|/)\.')


def _decoded(path):
    for _ in range(3):   # as router.php: double encoding (%252e) cannot hide anything
        decoded = urllib.parse.unquote(path)
        if decoded == path:
            break
        path = decoded
    return path


def find(path):
    """The file under ``admin/`` for a request path, or None."""
    path = _decoded(path)
    if UNSAFE.search(path) or '//' in path:
        return None
    extension = path.rpartition('.')[2].lower()
    if extension not in TYPES:
        return None
    root = os.path.normcase(os.path.abspath(settings.PHP_DOCROOT))
    target = os.path.normcase(os.path.abspath(os.path.join(root, path.lstrip('/'))))
    if not target.startswith(root + os.sep) or not os.path.isfile(target):
        return None
    return Path(target)


def asset(request, path):
    if request.method not in ('GET', 'HEAD'):
        return to_php(request)
    raw_path = request.META.get('PATH_INFO') or request.path   # Django's request.path drops a leading '/'
    query = request.META.get('QUERY_STRING', '')
    if '//' in raw_path and not UNSAFE.search(_decoded(raw_path)):
        clean = '/' + re.sub('/{2,}', '/', raw_path).lstrip('/')
        return HttpResponsePermanentRedirect(clean + ('?' + query if query else ''))
    target = find(request.path)
    if target is None:
        return HttpResponseNotFound('Not found', content_type='text/plain; charset=UTF-8')
    extension = target.suffix.lstrip('.').lower()
    return FileResponse(open(target, 'rb'), content_type=TYPES[extension])
