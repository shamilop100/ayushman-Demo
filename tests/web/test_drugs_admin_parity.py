"""The Drug Admin pages (admin/Admin/Drugs/front_end, converted by tools/port/php2jinja.py): Django must give the
same pages as PHP, including every edit and notes pop-up a Drug's page can open."""
import re
import urllib.parse

import pytest

from legacy.post_deletes import DELETE_LINK
from parity import difference, fetch, strip_php_messages, strip_port_additions

ADMIN = '/Admin/Drugs/front_end/'


def compare(servers, path, data=None, **kwargs):
    php = fetch(servers.php, path, data, **kwargs)
    django = fetch(servers.django, path, data, **kwargs)
    if django.status == 500:
        log = servers.django_log.read_text(encoding='utf-8', errors='replace')
        raise AssertionError('%s %s: Django error\n%s' % (path, data, log[-3000:]))
    assert php.status == django.status, (path, data, php.status, django.status, django.text[:800])
    php_page, notices = strip_php_messages(php.text)
    django_page, scripts = strip_port_additions(django.text)
    assert scripts == (1 if DELETE_LINK.search(php_page) else 0), (path, 'the delete script, once, on pages with deletes')
    diff = difference(php_page, django_page)
    assert not diff, '%s %s differs:\n%s' % (path, data or '', diff)
    return php


@pytest.fixture(scope='module')
def admin_drugs(database, servers):
    with database.cursor() as cur:
        cur.execute('SELECT id FROM drug___single_drug ORDER BY id')
        return [row['id'] for row in cur.fetchall()]


def test_drug_admin_list(servers, admin_drugs):
    compare(servers, ADMIN + 'index.php')
    compare(servers, '/admin/drugs/front_end/index.php')


def test_every_drug_edit_page(servers, admin_drugs):
    for drug_id in admin_drugs:
        compare(servers, ADMIN + 'add_drug.php?id=%d' % drug_id)


# the pop-ups the edit page opens, read from its buttons
CALLS = [
    (re.compile(r"edit_note_modalwithout_form\((\d+),\s*'(\w+)',\s*'(\w+)'\)"),
     lambda m: (ADMIN + '%s/ajax_for_%s.php' % (m.group(3), m.group(2)), {'id_of_table_edited': m.group(1)})),
    (re.compile(r"edit_experimentl_pharmacology\((\d+),\s*'(\w+)'\)"),
     lambda m: (ADMIN + 'ajax_for_editing_notes.php', {'id_of_table_edited' + m.group(2): m.group(1)})),
    (re.compile(r"edit_note_modal\((\d+)\)"),
     lambda m: (ADMIN + 'General_drugs/' + urllib.parse.quote('ajax_for _drugs.php'), {'note_id': m.group(1)})),
    (re.compile(r"open_notes_modal\((\d+),\s*'(\w+)'\)"),
     lambda m: ('/modal_notes_view.php', {'note_id': m.group(1), 'tableName': m.group(2)})),
]


def test_every_popup_of_every_drug(servers, admin_drugs):
    asked = set()
    for drug_id in admin_drugs:
        page = fetch(servers.php, ADMIN + 'add_drug.php?id=%d' % drug_id).text
        for pattern, request in CALLS:
            for m in pattern.finditer(page):
                path, data = request(m)
                key = (path, tuple(sorted(data.items())))
                if key in asked:
                    continue
                asked.add(key)
                compare(servers, path, data)
    kinds = {path.rsplit('/', 1)[-1] for path, _ in asked}
    print('%d pop-ups compared (%d kinds)' % (len(asked), len(kinds)))
    assert len(kinds) >= 10, kinds


def test_admin_pages_need_an_admin(servers, admin_drugs, tmp_path):
    """Decision Q18: a pop-up endpoint PHP served to anyone needs an admin login in Django."""
    for path in [ADMIN + 'index.php', ADMIN + 'Legal_Status/ajax_for_modalEdit_legal_status.php']:
        response = fetch(servers.django, path, {'id_of_table_edited': '1'}, cookie=False)
        assert response.status == 302 and response.headers['Location'] == '/Admin/login.php', path
        assert response.body == b''


def test_edit_page_tells_the_php_save_handlers_which_drug(servers, admin_drugs):
    """add_drug.php sets $_SESSION['drug_id']; the PHP save handlers (not ported yet) read it. Django must write it
    to the PHP session file and keep the login in it."""
    from parity import SESSION_ID
    from legacy.php import php_unserialize_session
    drug_id = admin_drugs[-1]
    assert fetch(servers.django, ADMIN + 'add_drug.php?id=%d' % drug_id).status == 200
    session = php_unserialize_session((servers.sessions / ('sess_' + SESSION_ID)).read_bytes())
    assert str(session['drug_id']) == str(drug_id)
    assert session['USER_ROLES'] and session['CLIENT_IP'] == '127.0.0.1'
    assert fetch(servers.django, ADMIN + 'index.php').status == 200, 'still logged in'
