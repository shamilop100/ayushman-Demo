"""The login pages ported from PHP (web/accounts): login, logout, the user home page, the front door and
/demo-status.

Runs inside Django (no servers) through the test client. Each test adds a throwaway user to the demo database inside
a transaction that is rolled back afterwards, so the database is left as it was.
"""
import hashlib

import django
import pytest

django.setup()

from django.db import transaction  # noqa: E402
from django.test import Client, override_settings  # noqa: E402

from accounts import passwords  # noqa: E402
from legacy import db  # noqa: E402
from legacy.session import php_session  # noqa: E402
from login import USER_AGENT, log_in  # noqa: E402

LOGIN_ID = 'login-test-user'
PASSWORD = 'correct horse'


class User:
    def __init__(self, roles=(2,), master=0):
        self.profile = self._insert('INSERT INTO login_user_profile_data (name, `MASTER`, status) VALUES (?, ?, ?)',
                                    ['Login test', master, 'Active'])
        old_hash = hashlib.sha256(PASSWORD.encode()).hexdigest()   # what PHP stored
        self.id = self._insert('INSERT INTO login_user_credential (user_id, login_id, `PASSWORD`, status)'
                               ' VALUES (?, ?, ?, ?)', [self.profile, LOGIN_ID, old_hash, 'Active'])
        for role in roles:
            self._insert('INSERT INTO login_user_role (user_credential_id, role_id, status) VALUES (?, ?, ?)',
                         [self.id, role, 'Active'])
        self._insert('INSERT INTO login_user_role (user_credential_id, role_id, status) VALUES (?, ?, ?)',
                     [self.id, 3, 'Inactive'])   # an inactive role is not given

    @staticmethod
    def _insert(sql, params):
        db.execute(sql, params)
        return db.one('SELECT LAST_INSERT_ID() AS id')['id']

    def stored_password(self):
        return db.one('SELECT `PASSWORD` FROM login_user_credential WHERE id = ?', [self.id])['PASSWORD']


@pytest.fixture
def client():
    with override_settings(ALLOWED_HOSTS=['localhost', 'review.example.com'], REVIEW_HOST='review.example.com'):
        yield Client(HTTP_USER_AGENT=USER_AGENT)


@pytest.fixture
def rollback():
    with transaction.atomic():
        yield
        transaction.set_rollback(True)
    assert db.one('SELECT id FROM login_user_credential WHERE login_id = ?', [LOGIN_ID]) is None, 'not rolled back'


def log_in_with(client, area, password=PASSWORD, login_id=LOGIN_ID):
    return client.post('/%s/backend_login.php' % area,
                       {'ayush_username': login_id, 'password': password, 'btnLogin': ''}, HTTP_HOST='localhost')


def session_of(client):
    request = type('R', (), {})()
    request.session = client.session
    return php_session(request)


@pytest.mark.parametrize('area, heading', [('user', 'AYUSHMAN User Login'), ('Admin', 'AYUSHMAN Admin Panel')])
def test_login_page(client, area, heading):
    response = client.get('/%s/login.php' % area, HTTP_HOST='localhost')
    html = response.content.decode()
    assert response.status_code == 200 and heading in html
    assert 'name="csrfmiddlewaretoken"' in html and 'name="password"' in html
    assert 'sha256' not in html and 'random_number' not in html, 'the browser no longer hashes the password'
    assert ('material-dashboard.js' in html) == (area == 'Admin'), 'only the Admin login has the footer'


def test_a_user_logs_in_and_the_old_hash_is_upgraded(client, rollback):
    user = User(roles=(2,))
    response = log_in_with(client, 'user')
    assert response.status_code == 302 and response['Location'] == './'
    session = session_of(client)
    assert session['login_id'] == LOGIN_ID and session['uer_id'] == user.id
    assert list(session['USER_ROLES'].values()) == [2], 'active roles only'
    assert session['CLIENT_IP'] == '127.0.0.1' and session['USER_AGENT'] == USER_AGENT
    assert 'MASTER' not in session
    stored = user.stored_password()
    assert stored.startswith(passwords.PREFIX), 'upgraded from sha256'
    client.get('/user/logout.php?id', HTTP_HOST='localhost')
    assert log_in_with(client, 'user')['Location'] == './', 'the upgraded hash works'
    assert user.stored_password() == stored, 'not upgraded twice'


def test_the_admin_login_keeps_master(client, rollback):
    User(roles=(1,), master=1)
    assert log_in_with(client, 'Admin')['Location'] == './'
    assert session_of(client)['MASTER'] == 1
    assert client.get('/Admin/index.php', HTTP_HOST='localhost').status_code == 200


@pytest.mark.parametrize('login_id, password', [(LOGIN_ID, 'wrong'), ('nobody-at-all', PASSWORD)])
def test_a_failed_login_goes_back_and_ends_the_session(client, rollback, login_id, password):
    User()
    log_in(client, roles=(2,))
    response = log_in_with(client, 'user', password=password, login_id=login_id)
    assert response.status_code == 302 and response['Location'] == 'login.php'
    assert session_of(client) is None


def test_backend_login_without_the_button_does_nothing(client):
    response = client.post('/user/backend_login.php', {'ayush_username': LOGIN_ID, 'password': PASSWORD},
                           HTTP_HOST='localhost')
    assert response.status_code == 200 and response.content == b''


def test_the_login_form_needs_its_csrf_token(rollback):
    User()
    client = Client(HTTP_USER_AGENT=USER_AGENT, enforce_csrf_checks=True)
    with override_settings(ALLOWED_HOSTS=['localhost']):
        assert log_in_with(client, 'user').status_code == 403


def test_logout(client):
    log_in(client, roles=(2,))
    assert client.get('/user/logout.php', HTTP_HOST='localhost').content == b'\n\n', 'without ?id: nothing, as PHP'
    assert session_of(client) is not None
    response = client.get('/user/logout.php?id', HTTP_HOST='localhost')
    assert response.status_code == 302 and response['Location'] == 'login.php'
    assert session_of(client) is None


def test_the_user_home_page(client):
    assert client.get('/user/index.php', HTTP_HOST='localhost')['Location'] == '/user/login.php'
    log_in(client, roles=(2,))
    html = client.get('/user/', HTTP_HOST='localhost').content.decode()
    assert 'DRUGS' in html and 'DISEASES' in html and './logout.php?id' in html
    assert '../Admin/index.php' not in html, 'a subscriber sees no Admin link'
    log_in(client, roles=(1,))
    assert '../Admin/index.php' in client.get('/User/index.php', HTTP_HOST='localhost').content.decode()


def test_front_door_and_folders(client):
    assert client.get('/', HTTP_HOST='localhost')['Location'] == './user/index.php'
    assert client.get('/index.php', HTTP_HOST='localhost')['Location'] == './user/index.php'
    response = client.get('/user?x=1', HTTP_HOST='localhost')
    assert response.status_code == 301 and response['Location'] == '/user/?x=1'
    assert client.get('/user/drugs/front_end/login.php', HTTP_HOST='localhost')['Location'] == '/user/login.php'
    assert client.get('/Admin/Drugs/login.php', HTTP_HOST='localhost')['Location'] == '/Admin/login.php'


def test_demo_status(client):
    html = client.get('/demo-status', HTTP_HOST='localhost').content.decode()
    assert 'connected' in html and 'ayushman_demo' in html and 'DB_PASS' not in html
    assert client.get('/demo-status', HTTP_HOST='review.example.com').status_code == 404, 'closed to the tunnel'
    assert client.get('/Admin/login.php', HTTP_HOST='review.example.com').status_code == 404
    assert client.get('/user/login.php', HTTP_HOST='review.example.com').status_code == 200


def test_set_password_command(client, rollback, monkeypatch):
    from django.core.management import call_command
    from django.core.management.base import CommandError
    user = User()
    answers = iter(['new secret', 'new secret'])
    monkeypatch.setattr('getpass.getpass', lambda prompt='': next(answers))
    call_command('set_password', LOGIN_ID)
    assert user.stored_password().startswith(passwords.PREFIX)
    assert log_in_with(client, 'user', password='new secret')['Location'] == './'
    assert log_in_with(client, 'user')['Location'] == 'login.php', 'the old password no longer works'
    answers = iter(['one', 'two'])
    with pytest.raises(CommandError):
        call_command('set_password', LOGIN_ID)
    with pytest.raises(CommandError):
        call_command('set_password', 'nobody-at-all')
