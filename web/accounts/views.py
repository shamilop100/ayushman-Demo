"""The login pages, ported from PHP: ``User/`` and ``Admin/`` ``login.php``, ``backend_login.php``, ``logout.php``,
and the site's front door (``index.php``).

The two areas differ as in PHP: the Admin login also keeps ``MASTER`` (from ``login_user_profile_data``) and its
page has the footer. Both accept any user with a matching password; the pages then check the roles. Intended
changes (decision Q18): the password is checked on the server and old hashes are upgraded (``passwords.py``), the
form has a CSRF token, and the session is Django's (``legacy.session``).
"""
from django.http import HttpResponse, HttpResponsePermanentRedirect, HttpResponseRedirect
from django.middleware.csrf import get_token
from django.utils.html import format_html

from legacy import db
from legacy.php import php_str
from legacy.runtime import render_php
from legacy.session import client_ip, destroy_session, php_session, write_php_session

from . import passwords

AREAS = {'user': 'User', 'admin': 'Admin'}

# copied from User/backend_login.php and Admin/backend_login.php
PASSWORD_SQL = {
    'User': 'SELECT password,id FROM login_user_credential WHERE login_id = ? ',
    'Admin': 'SELECT PASSWORD,id,(\nSELECT MASTER\nFROM login_user_profile_data\nWHERE user_id=id) AS MASTER\n'
             'FROM login_user_credential\nWHERE login_id = ? ',
}
PASSWORD_COLUMN = {'User': 'password', 'Admin': 'PASSWORD'}
# session_manager.php, create_session()
ROLES_SQL = "SELECT role_id FROM login_user_role where user_credential_id=? and status='Active'"
UPGRADE_SQL = 'UPDATE login_user_credential SET `PASSWORD` = ? WHERE id = ?'


def _area(area):
    return AREAS[area.lower()]


def login_page(request, area):
    csrf_input = format_html('<input type="hidden" name="csrfmiddlewaretoken" value="{}">', get_token(request))
    return render_php(request, _area(area) + '/login.php', extra={'csrf_input': csrf_input})


def backend_login(request, area):
    area = _area(area)
    if request.method != 'POST' or 'btnLogin' not in request.POST:
        return HttpResponse('')  # PHP printed nothing
    login_id, password = request.POST.get('ayush_username'), request.POST.get('password')
    if login_id is None or password is None:
        return HttpResponse('')
    row = db.one(PASSWORD_SQL[area], [login_id])
    if row is None:
        destroy_session(request)
        return HttpResponseRedirect('login.php')
    matches, upgrade = passwords.verify(password, php_str(row[PASSWORD_COLUMN[area]]))
    if not matches:
        destroy_session(request)
        return HttpResponseRedirect('login.php')
    if upgrade:
        db.execute(UPGRADE_SQL, [passwords.hash_password(password), row['id']])
    session = php_session(request) or {}
    request.session.cycle_key()  # session_regenerate_id()
    session['login_id'] = login_id
    session['uer_id'] = row['id']
    if area == 'Admin':
        session['MASTER'] = row['MASTER']
    session['CLIENT_IP'] = client_ip(request)
    session['USER_AGENT'] = request.META.get('HTTP_USER_AGENT')
    session['USER_ROLES'] = [r['role_id'] for r in db.rows(ROLES_SQL, [row['id']])]
    write_php_session(request, session)
    return HttpResponseRedirect('./')


def logout(request, area):
    if 'id' not in request.GET:
        return HttpResponse('\n\n')  # PHP printed the two blank lines before its <?php
    destroy_session(request)
    return HttpResponseRedirect('login.php')


def front_door(request):
    """``admin/index.php``: straight to the user home page."""
    return HttpResponseRedirect('./user/index.php')


def stray_login(request, path=''):
    """A page's relative ``login.php`` outside ``/user/`` and ``/Admin/`` (PHP's router sent these to the right one)."""
    return HttpResponseRedirect('/Admin/login.php' if path.lower().startswith('admin/') else '/user/login.php')


def add_slash(request):
    """``/user`` -> ``/user/``, as PHP's router did for a folder."""
    query = request.META.get('QUERY_STRING', '')
    return HttpResponsePermanentRedirect(request.path + '/' + ('?' + query if query else ''))
