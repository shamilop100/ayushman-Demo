"""Sharing through the Cloudflare tunnel (hosting decisions Q7, Q11, Q13): a request whose Host is REVIEW_HOST gets
the shared address in every page, cannot open the Admin panel or the demo status page, and starts at /review/.
Requests on this PC are unchanged. Runs inside Django (no servers), reading the demo database."""
import django
import pytest

django.setup()

from django.test import Client, override_settings  # noqa: E402

from parity import USER_AGENT, SESSION_ID, php_session_file  # noqa: E402

REVIEW = 'review.example.test'
HOSTS = ['localhost', '127.0.0.1', REVIEW]


@pytest.fixture
def client(tmp_path):
    php_session_file(tmp_path, roles=(2,))   # a subscriber, as the partner will be
    with override_settings(REVIEW_HOST=REVIEW, ALLOWED_HOSTS=HOSTS, PHP_SESSION_DIR=str(tmp_path)):
        c = Client(HTTP_USER_AGENT=USER_AGENT)
        c.cookies['PHPSESSID'] = SESSION_ID
        yield c


def get(client, path, host):
    return client.get(path, HTTP_HOST=host)


def test_tunnel_visitors_cannot_open_the_admin(client):
    for path in ['/Admin/', '/Admin/index.php', '/admin/drugs/front_end/add_drug.php?id=1', '/ADMIN',
                 '/Admin/Drugs/back_end/backend_legal_status.php?del_id=1', '/Admin/login.php',
                 '/%2541dmin/index.php', '/demo-status', '/demo_status.php', '/Admin/set_session_ajax.php']:
        response = get(client, path, REVIEW)
        assert response.status_code == 404, path
    # the photos and styles the public pages use stay open
    assert get(client, '/Admin/Drugs/images/No_Image.png', REVIEW).status_code == 200


def test_pages_use_the_shared_address_through_the_tunnel(client):
    shared = get(client, '/User/Drugs/front_end/drugs.php?id=1181', REVIEW)
    assert shared.status_code == 200
    text = shared.content.decode('utf-8')
    assert 'https://%s/' % REVIEW in text and 'localhost:8081' not in text
    local = get(client, '/User/Drugs/front_end/drugs.php?id=1181', 'localhost:8081')
    assert 'http://localhost:8081/' in local.content.decode('utf-8')
    assert REVIEW not in local.content.decode('utf-8')


def test_review_page(client):
    response = get(client, '/review/', REVIEW)
    assert response.status_code == 200
    text = response.content.decode('utf-8')
    for expected in ['drugs.php?id=1181', 'drugs.php?id=1182', 'drugs.php?id=1167', 'drugs.php?id=1168', 'drugs.php?id=24', 'drugs.php?id=1', 'round 4',
                     'Decision Record 0002', '<table>']:
        assert expected in text, expected
    assert get(client, '/REVIEW', REVIEW).status_code == 200


def test_unknown_hosts_are_refused(client):
    assert get(client, '/review/', 'evil.example.com').status_code == 400


def test_any_cloudflare_visitor_is_kept_out_of_the_admin(client):
    """Cloudflare adds Cf-Connecting-Ip to every tunnelled request: the Admin stays closed even if the Host differs
    (the quick link's random address)."""
    response = client.get('/Admin/index.php', HTTP_HOST='localhost:8081', HTTP_CF_CONNECTING_IP='203.0.113.9')
    assert response.status_code == 404
    assert client.get('/Admin/Drugs/images/No_Image.png', HTTP_HOST='localhost:8081',
                      HTTP_CF_CONNECTING_IP='203.0.113.9').status_code == 200
