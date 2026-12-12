"""Log a Django test client in, as the login page would (web/accounts/views.py), without a password."""
from importlib import import_module

from django.conf import settings

from legacy.php import php_serialize_session
from legacy.session import KEY

USER_AGENT = 'ayushman-test'


def log_in(client, roles=(2,), user_agent=USER_AGENT, **extra):
    """A session for ``client`` with these role ids (1 = admin, 2 = subscriber); returns the session store."""
    store = import_module(settings.SESSION_ENGINE).SessionStore()
    values = {'login_id': 'test', 'uer_id': 1, 'CLIENT_IP': '127.0.0.1', 'USER_AGENT': user_agent,
              'USER_ROLES': list(roles)}
    values.update(extra)
    store[KEY] = php_serialize_session(values).decode('utf-8')
    store.save()
    client.cookies[settings.SESSION_COOKIE_NAME] = store.session_key
    return store
