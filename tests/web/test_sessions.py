"""The login session on Windows: a locked session file must not log the user out (it did: a page's styles and
scripts, loading at the same time, each rewrote the session file, and a request that found it locked read it as
"no session").

Runs inside Django (no servers).
"""
import builtins

import django
import pytest

django.setup()

from django.conf import settings  # noqa: E402
from django.contrib.sessions.backends import file as file_backend  # noqa: E402
from django.test import Client, override_settings  # noqa: E402

from legacy import session_store  # noqa: E402
from legacy.session import php_session  # noqa: E402
from login import USER_AGENT, log_in  # noqa: E402


@pytest.fixture
def client():
    with override_settings(ALLOWED_HOSTS=['localhost']):
        yield Client(HTTP_USER_AGENT=USER_AGENT)


def session_file(store):
    return store._key_to_file()


def test_sessions_live_outside_onedrive():
    assert settings.SESSION_ENGINE == 'legacy.session_store'
    assert settings.SESSION_SAVE_EVERY_REQUEST is False
    assert 'onedrive' not in str(settings.SESSION_FILE_PATH).lower() or 'ayushman-test-sessions' in str(
        settings.SESSION_FILE_PATH)


def test_styles_and_scripts_do_not_write_the_session(client):
    store = log_in(client, roles=(2,))
    path = session_file(store)
    before = open(path, 'rb').read()
    import os
    stamp = os.stat(path).st_mtime_ns
    for asset in ('/assets/css/bootstrap.min.css', '/js/jquery-latest.js', '/assets/img/back.jpg'):
        assert client.get(asset, HTTP_HOST='localhost').status_code == 200
    assert os.stat(path).st_mtime_ns == stamp and open(path, 'rb').read() == before


def test_a_page_still_opens_while_the_session_file_is_locked(client, monkeypatch):
    store = log_in(client, roles=(2,))
    path = session_file(store)
    locked = {'times': 3}

    def open_locked(name, *args, **kwargs):
        if str(name) == str(path) and locked['times'] > 0:
            locked['times'] -= 1
            raise PermissionError(13, 'Permission denied', str(name))
        return builtins.open(name, *args, **kwargs)

    monkeypatch.setattr(file_backend, 'open', open_locked, raising=False)
    response = client.get('/user/index.php', HTTP_HOST='localhost')
    assert response.status_code == 200, 'not sent back to the login page'
    assert locked['times'] == 0, 'the lock was really hit'


def test_a_save_is_retried_while_the_file_is_locked(monkeypatch):
    store = session_store.SessionStore()
    store['php'] = 'login_id|s:4:"test";'
    store.save()
    real_replace = session_store.os.replace
    locked = {'times': 2}

    def replace_locked(src, dst):
        if locked['times'] > 0:
            locked['times'] -= 1
            raise PermissionError(13, 'Permission denied', dst)
        return real_replace(src, dst)

    monkeypatch.setattr(session_store.os, 'replace', replace_locked)
    store['php'] = 'login_id|s:5:"other";'
    store.save()
    assert locked['times'] == 0
    again = session_store.SessionStore(store.session_key)
    assert again['php'] == 'login_id|s:5:"other";'


def test_a_missing_session_is_still_no_session():
    store = session_store.SessionStore('nosuchsessionkey0000000000000000')
    assert store.load() == {} and store.session_key is None


def test_the_login_survives_many_page_loads(client):
    """What the user did: open the Drug list, then a Drug, with all their files, several times."""
    log_in(client, roles=(2,))
    for _ in range(5):
        for path in ('/user/index.php', '/user/drugs/front_end/index.php', '/user/drugs/front_end/drugs.php?id=1',
                     '/assets/css/hidebar.css', '/assets/css/demo.css'):
            response = client.get(path, HTTP_HOST='localhost')
            assert response.status_code == 200, path
    request = type('R', (), {'session': client.session})()
    assert php_session(request)['login_id'] == 'test'


def test_a_save_that_keeps_failing_is_reported(monkeypatch):
    store = session_store.SessionStore()
    store['php'] = 'x'
    store.save()

    def always_locked(src, dst):
        raise PermissionError(13, 'Permission denied', dst)

    monkeypatch.setattr(session_store.os, 'replace', always_locked)
    monkeypatch.setattr(session_store, '_pause', lambda attempt: None)
    store['php'] = 'y'
    with pytest.raises(PermissionError):
        store.save()
    folder = settings.SESSION_FILE_PATH
    import os
    assert not [f for f in os.listdir(folder) if '_out_' in f], 'no temporary file left behind'
