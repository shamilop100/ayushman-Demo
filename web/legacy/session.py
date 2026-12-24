"""The login session, kept by Django (the PHP login pages are ported: ``web/accounts``).

The pages still read and write ``$_SESSION`` with PHP's names and types (``login_id``, ``uer_id``, ``USER_ROLES``,
``CLIENT_IP``, ``USER_AGENT``, ``drug_id``...). Django's session (file sessions in ``.sessions/``, no database
table) keeps them as one value, ``php``: the variables in PHP's session format, so ints stay ints and PHP arrays
stay PHP arrays (``legacy.php.php_serialize_session``).

``session_check`` applies the check of PHP's ``session_validation()`` (``admin/session_manager.php``):

1. ``USER_ROLES`` must contain one of the page's roles (1 = ADMIN, 2 = SUBSCRIBER);
2. ``CLIENT_IP`` and ``USER_AGENT`` must match this request.

On a role, IP or browser mismatch PHP destroyed the session; so does this. Unlike PHP, a failed check always stops the
page (decision Q18): the view returns the redirect instead of rendering.
"""
from django.conf import settings
from django.http import HttpResponseRedirect

from .php import php_array_values, php_serialize_session, php_unserialize_session

ADMIN_ROLE_ID = 1
SUBSCRIBER_ROLE_ID = 2
STAFF_ROLE_ID = 3

KEY = 'php'


def php_session(request):
    """The ``$_SESSION`` variables of this request, or None when there is no session."""
    data = request.session.get(KEY)
    if not data:
        return None
    try:
        return php_unserialize_session(data.encode('utf-8'))
    except (ValueError, IndexError):
        return None


def write_php_session(request, values):
    """Store ``$_SESSION`` (a dict of PHP values) for the next requests."""
    request.session[KEY] = php_serialize_session(values).decode('utf-8')


def destroy_session(request):
    """PHP's ``session_destroy()``: the variables go, and the old session id stops working."""
    request.session.flush()


def client_ip(request):
    if settings.SERVER:   # REMOTE_ADDR is Render's proxy, which can differ from one request to the next
        forwarded = request.META.get('HTTP_X_FORWARDED_FOR', '').split(',')[0].strip()
        if forwarded:
            return forwarded
    return request.META.get('REMOTE_ADDR', '')


def session_check(request, permitted_roles, login_url):
    """None when the session allows this page; otherwise the redirect to the login page."""
    session = php_session(request)
    if session is None or 'USER_ROLES' not in session:
        return HttpResponseRedirect(login_url)
    roles = {str(role) for role in php_array_values(session['USER_ROLES'])}
    if not roles & {str(role) for role in permitted_roles}:
        destroy_session(request)
        return HttpResponseRedirect(login_url)
    if 'CLIENT_IP' not in session:
        destroy_session(request)
        return HttpResponseRedirect(login_url)
    same_ip = session.get('CLIENT_IP') == client_ip(request)
    same_agent = session.get('USER_AGENT') == request.META.get('HTTP_USER_AGENT')
    if not (same_ip and same_agent):
        destroy_session(request)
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
