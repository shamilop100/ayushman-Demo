"""Serve converted PHP pages (templates made by tools/port/php2jinja.py) at their PHP addresses.

``PORTED`` lists the folders whose pages are converted. A request for ``<folder>/<file>.php`` runs the converted
template of that file; anything else in the folder falls through to PHP. Every Admin page requires an admin login
first (decision Q18: in PHP some Admin files checked nothing).
"""
import posixpath
import re

from django.http import Http404
from django.views.decorators.csrf import csrf_exempt

from legacy import post_deletes, static_files
from legacy.fallback import not_found
from legacy.runtime import render_php, template_exists, template_name
from legacy.session import ADMIN_ROLE_ID, session_check

# folders (from admin/) whose .php files are served by Django: the real folder name, matched in any letter case
PORTED = ['Admin/Drugs/front_end']
# single converted files outside those folders
PORTED_FILES = ['Admin/index.php', 'User/index.php']
# addresses that are only a redirect in PHP: path -> script
REDIRECTS = {'admin/drugs/index.php': 'Admin/Drugs/index.php', 'admin/drugs/': 'Admin/Drugs/index.php'}

_FOLDERS = {folder.lower(): folder for folder in PORTED}
_FILE = re.compile(r'^[A-Za-z0-9_ .-]+\.php$')


def find_script(path):
    """The converted PHP file for a request path, or None. Matches folders and files in any letter case."""
    path = path.lstrip('/')
    lower = path.lower()
    if lower in REDIRECTS:
        return REDIRECTS[lower]
    if lower.endswith('/'):
        lower += 'index.php'
        path += 'index.php'
    for single in PORTED_FILES:
        if lower == single.lower():
            return single
    folder, _, name = path.rpartition('/')
    real = _real_folder(folder)
    if real is None or not _FILE.match(name):
        return None
    script = real + '/' + _real_file(real, name)
    return script if template_exists(template_name(script)) else None


def _real_folder(folder):
    lower = folder.lower()
    for ported_lower, real in _FOLDERS.items():
        if lower == ported_lower or lower.startswith(ported_lower + '/'):
            rest = folder[len(ported_lower):]
            return real + _real_subfolders(real, rest)
    return None


def _real_subfolders(base, rest):
    """The real spelling of sub-folders under ``base`` (the PHP site runs on Windows: any case works)."""
    from django.conf import settings
    real = base
    for part in [p for p in rest.split('/') if p]:
        folder = settings.WEB_DIR / 'phpsite' / 'jinja2' / 'php' / real
        match = next((child.name for child in folder.iterdir() if child.name.lower() == part.lower()), part) \
            if folder.is_dir() else part
        real = posixpath.join(real, match)
    return real[len(base):]


def _real_file(folder, name):
    from django.conf import settings
    directory = settings.WEB_DIR / 'phpsite' / 'jinja2' / 'php' / folder
    if directory.is_dir():
        for child in directory.iterdir():
            if child.name.lower() == name.lower():
                return child.name
    return name


@csrf_exempt
def php_page(request, path):
    script = find_script(path)
    if script is None:
        if re.match(static_files.PATTERN, path):
            return static_files.asset(request, path)   # a photo, style or script in a ported folder
        if not path.endswith('/') and find_script(path + '/') is not None:
            return add_slash(request, path)   # a folder without its slash
        return not_found()
    if script.lower().startswith('admin/'):
        denied = session_check(request, (ADMIN_ROLE_ID,), '/Admin/login.php')
        if denied is not None:
            return denied
    try:
        response = render_php(request, script)
    except FileNotFoundError:
        raise Http404
    if script.lower().startswith('admin/') and response.status_code == 200:
        response.content = post_deletes.add_script(request, response.content.decode('utf-8')).encode('utf-8')
    return response


def add_slash(request, path, *rest):
    """``/Admin/Drugs`` -> 301 ``/Admin/Drugs/`` (when that folder has a page), keeping the query, like Apache."""
    from django.http import HttpResponsePermanentRedirect
    if find_script(path + '/') is None:
        return not_found()
    query = request.META.get('QUERY_STRING', '')
    return HttpResponsePermanentRedirect(request.path + '/' + ('?' + query if query else ''))
