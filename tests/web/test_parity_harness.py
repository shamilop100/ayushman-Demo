"""The comparison harness (parity.py) still runs a PHP copy beside Django, for porting the other areas
(docs/python-port/porting-an-area.md). Skipped unless a PHP copy is set up (AYUSHMAN_PHP_ROOT).

The Drug comparison tests that used it are retired (PHP's Drug pages no longer change with Django's); they are in the
php-final git tag, as examples for writing an area's tests."""
from parity import fetch


def test_both_sites_run_and_are_logged_in(servers):
    php, django = fetch(servers.php, '/robots.txt'), fetch(servers.django, '/robots.txt')
    assert php.status == django.status == 200 and php.body == django.body
    for base in (servers.php, servers.django):
        response = fetch(base, '/user/index.php')
        assert response.status == 200 and 'DRUGS' in response.text, base


def test_php_still_has_the_areas_to_port(servers):
    """What the comparison is for: PHP's pages of an area not in the demo (Django shows its notice)."""
    php = fetch(servers.php, '/user/Diseases/Search/')
    assert php.status == 200 and 'not in the demo yet' not in php.text
    assert 'not in the demo yet' in fetch(servers.django, '/user/Diseases/Search/').text
