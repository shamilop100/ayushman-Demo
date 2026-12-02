"""The last PHP pieces behind the Drug pages: the Admin home page, set_session_ajax.php, include-only files and the
site's files (styles, scripts, fonts, images)."""
import random

from legacy.php import php_unserialize_session
from parity import DEMO, SESSION_ID, difference, fetch, php_session_file, strip_php_messages

ADMIN_DIR = DEMO / 'admin'


def test_admin_home_page(servers):
    for path in ['/Admin/index.php', '/Admin/', '/admin/', '/ADMIN/INDEX.PHP']:
        php, django = fetch(servers.php, path), fetch(servers.django, path)
        assert php.status == django.status == 200, (path, php.status, django.status)
        diff = difference(strip_php_messages(php.text)[0], django.text)
        assert not diff, '%s differs:\n%s' % (path, diff)
    # a subscriber-only login is sent to the login page, as by PHP
    php_session_file(servers.sessions, roles=(2,))
    try:
        response = fetch(servers.django, '/Admin/index.php')
        assert response.status == 302 and 'login.php' in response.headers['Location']
    finally:
        php_session_file(servers.sessions)


def _session(servers):
    return php_unserialize_session((servers.sessions / ('sess_' + SESSION_ID)).read_bytes())


def test_set_session_ajax(servers):
    """Same session change as PHP for every type; an unknown type or no id changes nothing."""
    cases = [{'id': '7', 'type': 'Drugs'}, {'id': '3', 'type': 'Disease'}, {'id': '4', 'type': 'Suppliment'},
             {'id': '5', 'type': 'Formulas'}, {'id': '6', 'type': 'Modal'}, {'id': '9', 'type': 'Other'},
             {'type': 'Drugs'}]
    for form in cases:
        results = []
        for base in (servers.php, servers.django):
            php_session_file(servers.sessions)
            response = fetch(base, '/Admin/set_session_ajax.php', form)
            assert response.status == 200 and response.body.strip() == b'', (base, form)
            results.append(_session(servers))
        assert results[0] == results[1], (form, results)
    php_session_file(servers.sessions)
    assert fetch(servers.django, '/Admin/set_session_ajax.php?id=8&type=Drugs').status == 200
    assert str(_session(servers)['drug_id']) == '8', 'GET works too ($_REQUEST)'
    response = fetch(servers.django, '/Admin/set_session_ajax.php', {'id': '1', 'type': 'Drugs'}, cookie=False)
    assert response.status == 302, 'decision Q18: an admin login is needed (PHP checked none)'
    php_session_file(servers.sessions)


def test_include_only_files_are_not_pages(servers):
    from phpsite.admin_views import INCLUDE_ONLY
    for path in INCLUDE_ONLY:
        assert (ADMIN_DIR / path).is_file(), path
        assert fetch(servers.django, '/' + path).status == 404, path
        assert fetch(servers.django, '/' + path.lower()).status == 404, path


def test_site_files_are_served_like_php(servers):
    """Every kind of file, byte for byte as PHP's server sends it, in any letter case."""
    from legacy.static_files import TYPES
    files = [p for p in ADMIN_DIR.rglob('*') if p.is_file() and p.suffix.lstrip('.').lower() in TYPES
             and not any(part.startswith('.') or part.endswith((' ', '.')) for part in p.relative_to(ADMIN_DIR).parts)]
    by_type = {}
    for p in files:
        by_type.setdefault(p.suffix.lower(), []).append(p)
    rng = random.Random(1)
    sample = [p for group in by_type.values() for p in rng.sample(group, min(3, len(group)))]
    for p in sample:
        path = '/' + '/'.join(p.relative_to(ADMIN_DIR).parts)
        path = path.replace(' ', '%20')
        php, django = fetch(servers.php, path), fetch(servers.django, path)
        assert php.status == django.status == 200, (path, php.status, django.status)
        assert php.body == django.body, path
        assert django.headers['Content-Type'] == TYPES[p.suffix.lstrip('.').lower()], path
        assert fetch(servers.django, path.upper()).body == php.body, path
    assert len(by_type) >= 10, sorted(by_type)


def test_blocked_and_missing_files_answer_like_php(servers):
    """What PHP's router refuses, redirects or does not have, Django answers with the same status (and the same
    redirect); files in ported folders (Drug photos, styles) are Django's too."""
    for path in ['/assets/css/missing.css', '/assets/css/x.css.', '/assets/%2e%2e/env.css', '/.git/x.js',
                 '/Admin/Drugs/images/No_Image.png.', '/assets//css/material-dashboard.css',
                 '/Admin/Drugs/images/missing.png', '/select7/select7.css']:
        php, django = fetch(servers.php, path), fetch(servers.django, path)
        assert php.status == django.status, (path, php.status, django.status)
        assert django.status != 200, path
        if php.status == 301:
            assert php.headers['Location'] == django.headers['Location'], path
    # a leading "//" (pages build $ROOT_URI.'/assets/...'): PHP redirects; Python's HTTP server already collapses it
    django = fetch(servers.django, '//assets/js/jquery.js?v=1')
    assert django.status == 200 and django.body == fetch(servers.php, '/assets/js/jquery.js').body
    for path in ['/Admin/Drugs/images/No_Image.png', '/admin/drugs/front_end/css/datatable_.css',
                 '/User/Drugs/front_end/js/general_drugs.js']:
        php, django = fetch(servers.php, path), fetch(servers.django, path)
        assert php.status == django.status == 200 and php.body == django.body, path


def test_files_are_not_sent_to_php():
    """Django itself answers every file address (PHP is no longer asked)."""
    from django.test import RequestFactory
    from django.urls import resolve
    from legacy import proxy
    calls = []
    original = proxy.to_php
    factory = RequestFactory()
    try:
        import legacy.static_files as static_files
        import phpsite.views as views
        static_files.to_php = views.to_php = lambda request, *a, **k: calls.append(request.path)
        for path in ['/Admin/Drugs/images/No_Image.png', '/assets/css/missing.css', '/assets//css/x.css',
                     '/User/Drugs/front_end/css/index.css']:
            match = resolve(path)
            match.func(factory.get(path), *match.args, **match.kwargs)
    finally:
        static_files.to_php = views.to_php = original
    assert calls == []


def test_folder_without_slash(servers):
    for path in ['/Admin/Drugs', '/admin/drugs?x=1', '/Admin/Drugs/front_end', '/Admin/Drugs/images/General']:
        php, django = fetch(servers.php, path), fetch(servers.django, path)
        assert php.status == django.status == 301, (path, php.status, django.status)
        assert php.headers['Location'] == django.headers['Location'], path
