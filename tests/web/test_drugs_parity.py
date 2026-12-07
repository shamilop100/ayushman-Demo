"""The public Drug pages: Django must give the same page as PHP (decision Q10), and the intended changes (Q18)."""
import os

import pytest

from parity import (SESSION_ID, canonical, difference, fetch, php_session_file, strip_blank_strength,
                    strip_php_messages)
from drugs.search import QUERIES

SEARCH_PAGES = sorted(QUERIES) + ['langauge']


def same_page(servers, path, data=None, **kwargs):
    php = fetch(servers.php, path, data, **kwargs)
    django = fetch(servers.django, path, data, **kwargs)
    assert php.status == django.status == 200, (path, php.status, django.status, django.text[:500])
    php_page, notices = strip_php_messages(php.text)
    php_page = strip_blank_strength(php_page)
    diff = difference(php_page, django.text)
    assert not diff, '%s differs:\n%s' % (path, diff)
    return notices


@pytest.fixture(scope='module')
def drug_ids(database):
    """The Drugs to compare: every Drug when AYUSHMAN_PARITY_ALL_DRUGS=1 (un-hidden for the run), else the shown
    ones; plus hidden and missing ids, which both sites answer with "Drug not found."."""
    with database.cursor() as cur:
        cur.execute('SELECT id, demo_hidden FROM drug___single_drug ORDER BY id')
        flags = {row['id']: row['demo_hidden'] for row in cur.fetchall()}
    all_drugs = os.environ.get('AYUSHMAN_PARITY_ALL_DRUGS') == '1'
    if all_drugs:
        with database.cursor() as cur:
            cur.execute('UPDATE drug___single_drug SET demo_hidden = 0')
    try:
        shown = sorted(i for i, hidden in flags.items() if all_drugs or not hidden)
        hidden = sorted(i for i, hidden in flags.items() if hidden and not all_drugs)[:3]
        yield shown, hidden
    finally:
        if all_drugs:
            with database.cursor() as cur:
                for drug_id, hidden in flags.items():
                    cur.execute('UPDATE drug___single_drug SET demo_hidden = %s WHERE id = %s', (hidden, drug_id))


def test_drug_list(servers, drug_ids):
    same_page(servers, '/User/Drugs/front_end/index.php')
    same_page(servers, '/user/drugs/front_end/index.php')


def test_every_drug_page(servers, drug_ids):
    shown, hidden = drug_ids
    assert shown, 'no Drug to compare'
    notices = 0
    for drug_id in shown:
        notices += same_page(servers, '/User/Drugs/front_end/drugs.php?id=%d' % drug_id)
    print('%d Drug pages identical (PHP printed %d notices, ignored)' % (len(shown), notices))


def test_hidden_missing_and_odd_ids(servers, drug_ids):
    shown, hidden = drug_ids
    for path in ['/User/Drugs/front_end/drugs.php?id=%d' % i for i in hidden] + [
            '/User/Drugs/front_end/drugs.php?id=999999', '/User/Drugs/front_end/drugs.php',
            '/User/Drugs/front_end/drugs.php?id=', '/User/Drugs/front_end/drugs.php?id=%dabc' % shown[0],
            '/user/drugs/front_end/drugs.php?id=%d' % shown[0]]:
        same_page(servers, path)


def test_search_pages(servers, drug_ids):
    same_page(servers, '/User/Drugs/Search/index.php')
    for page in SEARCH_PAGES:
        same_page(servers, '/User/Drugs/Search/%s.php' % page)


def test_notes_popup(servers, drug_ids, database):
    """The NOTES pop-up for real notes of every notes table, as the pages ask for it (POST note_id_user) and as the
    Admin pages do (note_id)."""
    tables = ['notes', 'suppliments___note', 'for___notes', 'modal___notes', 'disease___notes']
    with database.cursor() as cur:
        cur.execute("SELECT table_name AS t FROM information_schema.tables WHERE table_schema = DATABASE()")
        existing = {row['t'] for row in cur.fetchall()}
        asked = []
        for table in [t for t in tables if t in existing]:  # the demo database has only the Drug tables
            cur.execute('SELECT id FROM %s ORDER BY id DESC LIMIT 40' % table)
            asked += [(table, row['id']) for row in cur.fetchall()]
    assert asked
    for table, note_id in asked:
        same_page(servers, '/modal_notes_view.php', {'note_id_user': note_id, 'tableName': table})
        same_page(servers, '/modal_notes_view.php', {'note_id': note_id, 'tableName': table})
    same_page(servers, '/modal_notes_view.php')


def test_not_logged_in_redirects_without_the_page(servers, drug_ids, tmp_path):
    """Decision Q18: PHP sent a redirect but still built the page; Django redirects and sends no page."""
    shown, _ = drug_ids
    for path in ['/User/Drugs/front_end/index.php', '/User/Drugs/front_end/drugs.php?id=%d' % shown[0],
                 '/User/Drugs/Search/family.php']:
        php = fetch(servers.php, path, cookie=False)
        django = fetch(servers.django, path, cookie=False)
        assert php.status == django.status == 302, path
        assert 'card' in php.text, 'PHP builds the page anyway'
        assert django.headers['Location'] == '/user/login.php' and django.body == b'', path


def test_other_browser_loses_the_session(servers, drug_ids):
    """As in PHP, a request with the session cookie from another browser (User-Agent) is refused and the session
    destroyed."""
    shown, _ = drug_ids
    response = fetch(servers.django, '/User/Drugs/front_end/drugs.php?id=%d' % shown[0], user_agent='other')
    assert response.status == 302 and response.headers['Location'] == '/user/login.php'
    session = servers.sessions / ('sess_' + SESSION_ID)
    assert not session.exists()
    php_session_file(servers.sessions)
    assert fetch(servers.django, '/User/Drugs/front_end/index.php').status == 200


def test_unported_pages_pass_through_to_php(servers, drug_ids):
    for path in ['/User/Formulas/front_end/index.php', '/assets/css/bootstrap.min.css', '/robots.txt']:
        php = fetch(servers.php, path)
        django = fetch(servers.django, path)
        assert php.status == django.status, path
        assert canonical(php.text) == canonical(django.text) or php.body == django.body, path
