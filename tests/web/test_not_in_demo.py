"""Step 5 of removing PHP: the areas not in the demo answer with a notice, not a broken page.

Runs inside Django (no servers)."""
import django
import pytest

django.setup()

from django.test import Client, override_settings  # noqa: E402

from login import USER_AGENT  # noqa: E402


@pytest.fixture
def client():
    with override_settings(ALLOWED_HOSTS=['localhost']):
        yield Client(HTTP_USER_AGENT=USER_AGENT)


@pytest.mark.parametrize('path, area, back', [
    ('/user/Diseases', 'Diseases', '/user/index.php'),
    ('/user/Diseases/Search', 'Diseases', '/user/index.php'),
    ('/user/Formulas/front_end/formulas.php?id=3', 'Formulas', '/user/index.php'),
    ('/user/Supplements/', 'Supplements', '/user/index.php'),
    ('/user/modalities/Search', 'Modalities', '/user/index.php'),
    ('/user/Dictionary/', 'Dictionary', '/user/index.php'),
    ('/Admin/Formula', 'Formulas', '/Admin/index.php'),
    ('/Admin/Settings/settings.php', 'Settings', '/Admin/index.php'),
    ('/Admin/Diseases/front_end/index.php', 'Diseases', '/Admin/index.php'),
])
def test_areas_not_in_the_demo(client, path, area, back):
    response = client.get(path, HTTP_HOST='localhost')
    html = response.content.decode()
    assert response.status_code == 200, path
    assert 'not in the demo yet' in html and '<h4 class="title">%s</h4>' % area in html and back in html


def test_their_files_are_not_pages(client):
    assert client.get('/user/Diseases/images/x.png', HTTP_HOST='localhost').status_code == 404


def test_the_drug_area_is_not_caught(client):
    assert 'not in the demo' not in client.get('/user/drugs/front_end/index.php', HTTP_HOST='localhost').content.decode()


@pytest.mark.parametrize('path, location', [
    ('/user/drugs', '/user/drugs/'), ('/user/drugs/Search', '/user/drugs/Search/'),
    ('/User/Drugs/front_end?x=1', '/User/Drugs/front_end/?x=1'), ('/Admin/Drugs', '/Admin/Drugs/'),
    ('/Admin/Drugs/front_end', '/Admin/Drugs/front_end/'),
])
def test_a_folder_without_its_slash_is_redirected(client, path, location):
    response = client.get(path, HTTP_HOST='localhost')
    assert response.status_code == 301 and response['Location'] == location, path


@pytest.mark.parametrize('path', ['/nothing-here', '/user/nothing.php', '/Admin/ajax_for_admin.php',
                                  '/Admin/Drugs/front_end/no_such_page.php', '/Admin/Drugs/front_end/General_drugs'])
def test_anything_else_is_not_found(client, path):
    response = client.get(path, HTTP_HOST='localhost')
    assert response.status_code == 404 and response.content == b'Not found', path
