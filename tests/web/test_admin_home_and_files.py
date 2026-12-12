"""The Admin home page, set_session_ajax.php, include-only files and the site's files, in Django alone.

These were compared with PHP (the pages, sessions and files were identical) until PHP left the demo; the comparison
version is in the php-final git tag. Runs inside Django (no servers).
"""
import django
import pytest

django.setup()

from django.conf import settings  # noqa: E402
from django.test import Client, override_settings  # noqa: E402

from legacy.session import php_session  # noqa: E402
from login import USER_AGENT, log_in  # noqa: E402
from phpsite.admin_views import INCLUDE_ONLY, SESSION_KEYS  # noqa: E402


@pytest.fixture
def client():
    with override_settings(ALLOWED_HOSTS=['localhost']):
        yield Client(HTTP_USER_AGENT=USER_AGENT)


def get(client, path, **data):
    return client.get(path, data, HTTP_HOST='localhost')


def session_of(client):
    return php_session(type('R', (), {'session': client.session})())


@pytest.mark.parametrize('path', ['/Admin/index.php', '/Admin/', '/admin/', '/ADMIN/INDEX.PHP'])
def test_admin_home_page(client, path):
    log_in(client, roles=(1,))
    response = get(client, path)
    assert response.status_code == 200 and '<font color="green">DRUGS' in response.content.decode(), path


def test_the_admin_home_page_needs_an_admin(client):
    log_in(client, roles=(2,))
    response = get(client, '/Admin/index.php')
    assert response.status_code == 302 and response['Location'] == '/Admin/login.php'


@pytest.mark.parametrize('kind, key', SESSION_KEYS)
def test_set_session_ajax_remembers_the_item(client, kind, key):
    log_in(client, roles=(1,))
    response = client.post('/Admin/set_session_ajax.php', {'id': '7', 'type': kind}, HTTP_HOST='localhost')
    assert response.status_code == 200 and response.content == b''
    assert session_of(client)[key] == '7'


@pytest.mark.parametrize('form', [{'id': '9', 'type': 'Other'}, {'type': 'Drugs'}])
def test_set_session_ajax_changes_nothing_else(client, form):
    log_in(client, roles=(1,))
    before = session_of(client)
    assert client.post('/Admin/set_session_ajax.php', form, HTTP_HOST='localhost').status_code == 200
    assert session_of(client) == before


def test_set_session_ajax_reads_get_too_and_needs_an_admin(client):
    log_in(client, roles=(1,))
    assert get(client, '/Admin/set_session_ajax.php', id='8', type='Drugs').status_code == 200
    assert session_of(client)['drug_id'] == '8', 'GET works too ($_REQUEST)'
    response = Client(HTTP_USER_AGENT=USER_AGENT).post('/Admin/set_session_ajax.php', {'id': '1', 'type': 'Drugs'},
                                                       HTTP_HOST='localhost')
    assert response.status_code == 302, 'decision Q18: an admin login is needed (PHP checked none)'


@pytest.mark.parametrize('path', INCLUDE_ONLY)
def test_include_only_files_are_not_pages(client, path):
    log_in(client, roles=(1, 2))
    assert get(client, '/' + path).status_code == 404
    assert get(client, '/' + path.lower()).status_code == 404


@pytest.mark.parametrize('path', ['/assets/css/missing.css', '/assets/css/x.css.', '/assets/%2e%2e/env.css',
                                  '/.git/x.js', '/Admin/Drugs/images/No_Image.png.', '/Admin/Drugs/images/missing.png',
                                  '/select7/select7.css'])
def test_blocked_and_missing_files(client, path):
    assert get(client, path).status_code == 404, path


@pytest.mark.parametrize('path', ['/Admin/Drugs/images/No_Image.png', '/admin/drugs/front_end/css/datatable_.css',
                                  '/User/Drugs/front_end/js/general_drugs.js'])
def test_files_in_the_drug_folders(client, path):
    response = get(client, path)
    assert response.status_code == 200, path
    real = next(p for p in (settings.SITE_STATIC_DIR, settings.SITE_MEDIA_DIR)
                if (p / path.lstrip('/')).is_file())
    assert b''.join(response.streaming_content) == (real / path.lstrip('/')).read_bytes()


@pytest.mark.parametrize('path, location', [('/Admin/Drugs', '/Admin/Drugs/'), ('/admin/drugs?x=1', '/admin/drugs/?x=1'),
                                            ('/Admin/Drugs/front_end', '/Admin/Drugs/front_end/')])
def test_folder_without_slash(client, path, location):
    response = client.get(path, HTTP_HOST='localhost')
    assert response.status_code == 301 and response['Location'] == location, path
