"""The PHP login, read from Django while both run side by side.

Until the login pages are ported (the last area), users log in on the PHP pages. PHP keeps the login in a session
file (``<PHP_SESSION_DIR>/sess_<PHPSESSID>``). Django reads that file and applies the same check as PHP's
``session_validation()`` in ``admin/session_manager.php``:

1. ``USER_ROLES`` must contain one of the page's roles (1 = ADMIN, 2 = SUBSCRIBER);
2. ``CLIENT_IP`` and ``USER_AGENT`` must match this request (Django's proxy sends PHP the real client address in
   ``X-Forwarded-For`` and drops client-supplied forwarding headers, so ``CLIENT_IP`` cannot be faked).

On a role, IP or browser mismatch PHP destroys the session; so does this. Unlike PHP, a failed check always stops the
page (decision Q18): the view returns the redirect instead of rendering.
"""
import re
import time
from pathlib import Path

from django.conf import settings
from django.http import HttpResponseRedirect

from .php import php_array_values, php_unserialize_session

ADMIN_ROLE_ID = 1
SUBSCRIBER_ROLE_ID = 2
STAFF_ROLE_ID = 3

SESSION_ID = re.compile(r'^[A-Za-z0-9,-]{1,128}$')


def _session_file(request):
    session_id = request.COOKIES.get('PHPSESSID', '')
    if not SESSION_ID.match(session_id):
        return None
    return Path(settings.PHP_SESSION_DIR) / ('sess_' + session_id)


def php_session(request):
    """The PHP session variables of this request, or None when there is no readable session."""
    path = _session_file(request)
    if path is None:
        return None
    for attempt in range(5):  # PHP locks the file while a PHP request uses it
        try:
            data = path.read_bytes()
            break
        except FileNotFoundError:
            return None
        except PermissionError:
            time.sleep(0.05 * (attempt + 1))
    else:
        return None
    try:
        return php_unserialize_session(data)
    except (ValueError, IndexError):
        return None


def _destroy(request):
    path = _session_file(request)
    if path is not None:
        try:
            path.unlink()
        except OSError:
            pass


def client_ip(request):
    return request.META.get('REMOTE_ADDR', '')


def session_check(request, permitted_roles, login_url):
    """None when the PHP session allows this page; otherwise the redirect to the login page."""
    session = php_session(request)
    if session is None or 'USER_ROLES' not in session:
        return HttpResponseRedirect(login_url)
    roles = {str(role) for role in php_array_values(session['USER_ROLES'])}
    if not roles & {str(role) for role in permitted_roles}:
        _destroy(request)
        return HttpResponseRedirect(login_url)
    if 'CLIENT_IP' not in session:
        _destroy(request)
        return HttpResponseRedirect(login_url)
    same_ip = session.get('CLIENT_IP') == client_ip(request)
    same_agent = session.get('USER_AGENT') == request.META.get('HTTP_USER_AGENT')
    if not (same_ip and same_agent):
        _destroy(request)
        return HttpResponseRedirect(login_url)
    return None


def user_page(view):
    """A public (User/) page: subscribers and admins, as ``header.php`` allows."""
    def wrapped(request, *args, **kwargs):
        denied = session_check(request, (SUBSCRIBER_ROLE_ID, ADMIN_ROLE_ID), '/user/login.php')
        if denied is not None:
            return denied
        return view(request, *args, **kwargs)
    wrapped.__name__ = view.__name__
    wrapped.__doc__ = view.__doc__
    return wrapped
