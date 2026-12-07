"""The Drug save handlers (admin/Admin/Drugs/back_end): the same form sent to PHP and to Django must change the
database the same way (decision Q10), including the audit log, the notes, uploaded and deleted photos and the
session.

Before each case both test copies (``ayushman_demo_parity_php`` for PHP, ``ayushman_demo_parity_py`` for Django;
created once by ``tools/port/setup_parity_dbs.ps1``) are refilled from ``ayushman_demo``, which these tests only
read. Uploaded photos land in the real ``admin/Admin/Drugs/images`` folders and are removed after each case.
"""
import itertools
import re
import struct
import zlib

import pytest

from parity import PARITY_PHP_DB, PARITY_PY_DB, DEMO, SaveServers, fetch, strip_php_messages

BACK_END = '/Admin/Drugs/back_end/'
IMAGES = DEMO / 'admin' / 'Admin' / 'Drugs' / 'images'
DRUG = 1   # has rows in every section
SOURCE_DB = 'ayushman_demo'
WRITTEN = ['drug___basic_pharmacology', 'drug___clinical_pharmacology', 'drug___dosage_form',
           'drug___experimental_pharmacology', 'drug___food_form_used', 'drug___important_formulations',
           'drug___lab_values', 'drug___legal_status', 'drug___medical_uses', 'drug___natural_content', 'drug___part',
           'drug___part_used', 'drug___pharmacodynamics', 'drug___pharmacokinetics', 'drug___pharmacovigilance',
           'drug___single_drug', 'drug___single_drug_names', 'efficency_set_map', 'logs', 'notes']
UPLOAD_NAME = re.compile(r'^(\.\./images/\w+/)\d+\.(\w*)$')


def png(colour=0):
    """A real 1x1 PNG (the Natural Content handler checks the content)."""
    def chunk(kind, data):
        return struct.pack('>I', len(data)) + kind + data + struct.pack('>I', zlib.crc32(kind + data))
    raw = zlib.compress(b'\x00' + bytes([colour, 0, 0]))
    return (b'\x89PNG\r\n\x1a\n' + chunk(b'IHDR', struct.pack('>IIBBBBB', 1, 1, 8, 2, 0, 0, 0)) + chunk(b'IDAT', raw)
            + chunk(b'IEND', b''))


# ---- the two copies -------------------------------------------------------------------------------------------

def _tables(cur):
    cur.execute('SELECT table_name AS t FROM information_schema.tables WHERE table_schema=%s', (SOURCE_DB,))
    return [row['t'] for row in cur.fetchall()]


def _refill(cur, tables, create):
    for db in (PARITY_PHP_DB, PARITY_PY_DB):
        for table in tables:
            if create:
                cur.execute('DROP TABLE IF EXISTS `%s`.`%s`' % (db, table))
                cur.execute('CREATE TABLE `%s`.`%s` LIKE `%s`.`%s`' % (db, table, SOURCE_DB, table))
            else:
                cur.execute('TRUNCATE TABLE `%s`.`%s`' % (db, table))
            cur.execute('INSERT INTO `%s`.`%s` SELECT * FROM `%s`.`%s`' % (db, table, SOURCE_DB, table))


def dump(cur, db):
    """Every written table of one copy; upload names (time + random) and log times left out."""
    tables = {}
    for table in WRITTEN:
        cur.execute('SELECT * FROM `%s`.`%s` ORDER BY id' % (db, table))
        rows = []
        for row in cur.fetchall():
            row.pop('created_at', None)
            for key, value in row.items():
                if isinstance(value, str) and UPLOAD_NAME.match(value):
                    row[key] = UPLOAD_NAME.sub(r'\1<upload>.\2', value)
            rows.append(row)
        tables[table] = rows
    return tables


def table_difference(php, django):
    lines = []
    for table in WRITTEN:
        a, b = php[table], django[table]
        if a != b:
            by_id_a, by_id_b = {r['id']: r for r in a}, {r['id']: r for r in b}
            for row_id in sorted(set(by_id_a) | set(by_id_b)):
                if by_id_a.get(row_id) != by_id_b.get(row_id):
                    lines.append('%s id %s\n  php:    %s\n  django: %s'
                                 % (table, row_id, by_id_a.get(row_id), by_id_b.get(row_id)))
    return '\n'.join(lines[:20])


@pytest.fixture(scope='module')
def copies(database):
    with database.cursor() as cur:
        try:
            _refill(cur, _tables(cur), create=True)
        except Exception as error:   # pymysql's access-denied error, before the setup script was run
            pytest.skip('test databases not set up (run tools/port/setup_parity_dbs.ps1): %s' % error)
    return database


@pytest.fixture(scope='module')
def save_servers(copies):
    with SaveServers(DRUG) as running:
        yield running


def images():
    return {p for p in IMAGES.rglob('*') if p.is_file()}


def visible(page):
    """The text of a page that ends without a redirect (a few echoed values or PHP's photo message): PHP's notices,
    HTML comments and all whitespace removed (PHP's included files add line breaks between the echoes)."""
    page = strip_php_messages(page)[0]
    page = re.sub(r'<!--.*?-->', '', page, flags=re.S)
    return ''.join(page.split())


CSRF = 'paritycsrfsecret0123456789abcdef'   # a 32-character CSRF secret: cookie and form token


def is_delete(path):
    return re.search(r'[?&]del_id', path) is not None


def send(servers, side, path, data, files):
    base = servers.php if side == 'php' else servers.django
    before = images()
    if side == 'django' and data is None and is_delete(path):
        # PHP deletes with a link (GET); Django only with a POST that carries the CSRF token (decision Q18)
        response = fetch(base, path, [('csrfmiddlewaretoken', CSRF)], cookies={'csrftoken': CSRF})
    else:
        response = fetch(base, path, data, files=files)
    if side == 'django' and response.status == 500:
        log = servers.django_log.read_text(encoding='utf-8', errors='replace')
        raise AssertionError('%s: Django error\n%s' % (path, log[-3000:]))
    after = images()
    return response, sorted(after - before), sorted(before - after)


def compare(copies, servers, path, data=None, files=None, php_data=None, django_data=None):
    """Refill both copies, send the form (``php_data``/``django_data``: per-side changes) and require the same
    response, rows, session, new photos and deleted photos."""
    with copies.cursor() as cur:
        _refill(cur, WRITTEN, create=False)
    servers.reset_sessions()
    if data is None and files is None:
        php_form = django_form = None
    else:
        pairs = list(data.items()) if isinstance(data, dict) else list(data or [])
        php_form = pairs + list((php_data or {}).items())
        django_form = pairs + list((django_data or {}).items())
    php, php_new, php_gone = send(servers, 'php', path, php_form, files)
    django, django_new, django_gone = send(servers, 'django', path, django_form, files)
    try:
        assert php.status == django.status, (path, php.status, django.status, django.text[:500])
        if php.status == 302:
            assert php.headers['Location'] == django.headers['Location'], path
        else:
            assert visible(php.text) == visible(django.text), path
        with copies.cursor() as cur:
            diff = table_difference(dump(cur, PARITY_PHP_DB), dump(cur, PARITY_PY_DB))
        assert not diff, '%s: rows differ\n%s' % (path, diff)
        php_session = (servers.sessions / ('sess_' + 'parityrun0001')).read_bytes()
        django_session = (servers.django_sessions / ('sess_' + 'parityrun0001')).read_bytes()
        assert php_session == django_session, (php_session, django_session)
        assert [p.read_bytes() for p in php_new] == [p.read_bytes() for p in django_new], (php_new, django_new)
        assert len(php_gone) == len(django_gone), (php_gone, django_gone)
    finally:
        for p in php_new + django_new:
            p.unlink()
    return php, django


# ---- the cases ------------------------------------------------------------------------------------------------

def note_form(**extra):
    form = {'note_heading': 'Parity heading', 'note_description': '<p>Root used in fever (as decoction).</p>',
            'note_link': 'https://example.org/ref', 'note_link_word': 'fever', 'note_photo_tag': 'tag'}
    form.update(extra)
    return form


# file, table, note context, add button, edit button, edit id field, delete parameter, anchor fields
SECTIONS = [
    ('backend_legal_status.php', 'drug___legal_status', 'LEGAL STATUS', 'btn_Add_legal_status', 'edit_legal_status',
     'legal_status_id', 'del_id', {'legal_status_name': 'Schedule E1', 'legal_status_refrence': 'Ref',
                                   'legal_status_part_used': 'Root'}),
    ('backend_food_form_used.php', 'drug___food_form_used', 'FOOD FORM USED', 'btn_Add_food_form_used',
     'edit_food_form_used', 'food_form_id', 'del_id',
     {'food_form_used_name': 'Powder', 'food_form_used_name_of_product': 'P', 'food_form_used_part_used': 'Leaf',
      'food_form_used_company_name': 'C'}),
    ('backen_important_formulations.php', 'drug___important_formulations', 'IMPORTANT FORMULATION',
     'btn_Add_important_formulations', 'edit_important_formulations', 'important_formulations_id', 'del_id',
     {'important_formulation_name': 'Churna', 'important_formulation_part_used': 'Root',
      'important_formulation_sy_medicine': 'Ayurveda', 'important_formulation_do_form_under': 'x',
      'important_formulation_do_form_SOM': 'y', 'important_formulation_referenece': 'API'}),
    ('backend_dosage_form.php', 'drug___dosage_form', 'DOSAGE FORM', 'btn_Add_dosage_form', 'edit_dosage_form',
     'drug___dosage_id', 'del_id',
     {'dosage_form_part': 'Root', 'dosage_form_brand_name': 'B', 'dosage_form_csp': 'c', 'dosage_form_ccompany': 'C',
      'dosage_form_dform': 'Tablet', 'dosage_form_fuinside': 'i', 'dosage_form_roa': 'Oral',
      'dosage_form_dosage': '1 g', 'dosage_form_usage': 'u'}),
    ('backend_lab_values.php', 'drug___lab_values', 'LAB VALUES', 'btn_Add_lab_values', 'edit_lab_values',
     'lab_values_id', 'del_id',
     {'lab_values_type': 'Heavy Metal Test', 'lab_values_part_used': 'Root', 'lab_values_test_for': 'Lead',
      'lab_values_test_name': 'AAS', 'lab_values_Reference_Value': '< 10 ppm'}),
    ('backend_natural_content.php', 'drug___natural_content', 'NATURAL CONTENT', 'btn_natural_content_detailes',
     'edit_note_detailes_natural_content', 'natural_content_id', 'del_id',
     {'type_naturalContent': '1', 'category_naturalContent': 'Alkaloid', 'sub_category_naturalContent': 's',
      'PhytoChemical_naturalContent': 'Berberine', 'parts_used_naturalContent': 'Root',
      'range_of_naturalContent': '1-2%'}),
    ('backend_parts_used.php', 'drug___part_used', 'PARTS USED NOTES', 'add_parts_used',
     'edit_note_detailes_partUsed', 'part_used_id', 'del_id_parts',
     {'parts_used': 'Root', 'name_parts_used': 'Mula', 'property_partsUsed': 'Bitter'}),
    ('backend_medical_users.php', 'drug___medical_uses', 'MEDICAL USERS', 'add_medical_users', 'edit_medical_uses',
     'medical_users_content_id', 'del_id',
     {'parts_used_medical_users': 'Root', 'type_medical_users': '1', 'type2_medical_users': '2',
      'disease_medical_users': 'Fever', 'diseaseCondition_medical_users': 'Acute', 'roa_medical_users': 'Oral',
      'dosage_form_medical_users': 'Decoction', 'dosage_medical_users': '20 ml', 'Reference_medical_users': 'API'}),
    ('backend_basic_pharmacology.php', 'drug___basic_pharmacology', 'BASIC PHARMACOLOGY',
     'btn_add_basic_Pharmacology', 'edit_basic_Pharmacology', 'edit_id', 'del_id_exp', {'main_heading': '2'}),
    ('backend_clinical_pharmacology.php', 'drug___clinical_pharmacology', 'CLINICAL PHARMACOLOGY',
     'btn_add_clinical_Pharmacology', 'edit_clinical_Pharmacology', 'edit_id', 'del_id_exp',
     {'main_heading': 'Trials'}),
    ('backend_experimental_pharmacology.php', 'drug___experimental_pharmacology', 'EXPERIMENTAL PHARMACOLOGY',
     'btn_add_Experimental_Pharmacology', 'edit_Experimental_Pharmacology', 'edit_id', 'del_id_exp',
     {'main_heading': 'Antipyretic'}),
    ('backend_Pharmacodynamics.php', 'drug___pharmacodynamics', 'PHARMACODYNAMICS', 'btn_add_Pharmacodynamics',
     'edit_Pharmacodynamics', 'edit_id', 'del_id_exp',
     {'main_heading': '11', 'Sub_heading_experimental_prm': 'Sub'}),
    ('backend_Pharmacokinetics.php', 'drug___pharmacokinetics', 'PHARMACOKINETICS', 'btn_add_Pharmacokinetics',
     'edit_Pharmacokinetics', 'edit_id', 'del_id_exp', {'main_heading': '3'}),
    ('backend_Pharmacovigilance.php', 'drug___pharmacovigilance', 'PHARMACOVIGILANCE', 'btn_add_Pharmacovigilance',
     'edit_Pharmacovigilance', 'edit_id', 'del_id_exp', {'main_heading': '12', 'Sub_heading_pharmacov': 'Sub'}),
]
IDS = [s[0].replace('.php', '') for s in SECTIONS]


def a_row_with_note(copies, table, context):
    with copies.cursor() as cur:
        cur.execute('SELECT t.id, n.id AS note_id, n.photo FROM `%s`.`%s` t JOIN `%s`.notes n ON n.ref_id=t.id '
                    'AND n.ref_tableName=%%s AND n.context=%%s ORDER BY t.id LIMIT 1'
                    % (SOURCE_DB, table, SOURCE_DB), (table, context))
        return cur.fetchone()


@pytest.mark.parametrize('section', SECTIONS, ids=IDS)
def test_add(copies, save_servers, section):
    path, _table, _context, add, _edit, _id_field, _delete, fields = section
    form = dict(fields, **note_form(), **{add: ''})
    compare(copies, save_servers, BACK_END + path, form, files={})
    compare(copies, save_servers, BACK_END + path, form, files={'note_photo': ('leaf.PNG', png(1))})
    compare(copies, save_servers, BACK_END + path, dict(form, note_link=''), files={})


@pytest.mark.parametrize('section', SECTIONS, ids=IDS)
def test_edit(copies, save_servers, section):
    path, table, context, _add, edit, id_field, _delete, fields = section
    row = a_row_with_note(copies, table, context)
    assert row, table
    base = dict(fields, **note_form(note_description='Edited <b>fever</b> note.'),
                **{edit: '', id_field: row['id'], 'notes_id': row['note_id']})
    keep = {'old_note_image': row['photo'] or '', 'new_note_image': row['photo'] or ''}
    compare(copies, save_servers, BACK_END + path, dict(base, **keep), files={})
    # a new photo replaces an old one, which is deleted (one file per side, as each side deletes its own)
    folder = IMAGES / 'Legal_Status'
    old = {side: folder / ('parity_old_%s.png' % side) for side in ('php', 'django')}
    for p in old.values():
        p.write_bytes(png(2))
    try:
        compare(copies, save_servers, BACK_END + path, base, files={'note_photo_edit': ('new.png', png(3))},
                php_data={'old_note_image': '../images/Legal_Status/parity_old_php.png',
                          'new_note_image': '../images/Legal_Status/parity_old_php.png'},
                django_data={'old_note_image': '../images/Legal_Status/parity_old_django.png',
                             'new_note_image': '../images/Legal_Status/parity_old_django.png'})
        assert not any(p.exists() for p in old.values()), 'both sides delete the replaced photo'
    finally:
        for p in old.values():
            if p.exists():
                p.unlink()


@pytest.mark.parametrize('section', SECTIONS, ids=IDS)
def test_delete(copies, save_servers, section):
    path, table, context, _add, _edit, _id_field, delete, _fields = section
    row = a_row_with_note(copies, table, context)
    compare(copies, save_servers, BACK_END + path + '?%s=%s' % (delete, row['id']))


def test_section_quirks(copies, save_servers):
    """Branches with their own behaviour: a new part name, efficiency sets, the Natural Content strength and photo
    check, the pharmacology photo check (stops after saving the row), loosely compared heading numbers, unknown
    lab test types, removing a photo."""
    c = lambda path, form, files=None: compare(copies, save_servers, BACK_END + path, form, files=files or {})
    parts = dict(note_form(), add_parts_used='', parts_used='Brand new part', name_parts_used='n',
                 property_partsUsed='p')
    c('backend_parts_used.php', parts)
    c('backend_parts_used.php', parts, {'note_photo': ('doc.pdf', b'%PDF-1.4')})
    medical = dict(SECTIONS[7][7], **note_form(), add_medical_users='', parts_used_medical_users='Brand new part')
    c('backend_medical_users.php', list(medical.items()) + [('eff_set_select[]', '1'), ('eff_set_select[]', '3')])
    row = a_row_with_note(copies, 'drug___medical_uses', 'MEDICAL USERS')
    edit = dict(medical, edit_medical_uses='', medical_users_content_id=row['id'], notes_id=row['note_id'],
                old_note_image='x', new_note_image='x')
    del edit['add_medical_users']
    c('backend_medical_users.php', list(edit.items()) + [('eff_set_select[]', '2')])
    edit['parts_used_medical_users'] = 'Root'
    c('backend_medical_users.php', edit)
    c('backend_natural_content.php', {'btn_natural_content_strength': '', 'natural_content_strength': 'High'})
    natural = dict(SECTIONS[5][7], **note_form(), btn_natural_content_detailes='')
    c('backend_natural_content.php', natural, {'note_photo': ('fake.png', b'not an image')})
    for path, button in [('backend_basic_pharmacology.php', 'btn_add_basic_Pharmacology'),
                         ('backend_Pharmacovigilance.php', 'btn_add_Pharmacovigilance'),
                         ('backend_clinical_pharmacology.php', 'btn_add_clinical_Pharmacology')]:
        c(path, dict(note_form(), main_heading='abc', **{button: ''}), {'note_photo': ('a.txt', b'text')})
        c(path, dict(note_form(), main_heading='', **{button: ''}))
    c('backend_Pharmacokinetics.php', dict(note_form(), main_heading='8.0', btn_add_Pharmacokinetics=''))
    c('backend_lab_values.php', dict(SECTIONS[4][7], **note_form(), lab_values_type='Other', btn_Add_lab_values=''))
    row = a_row_with_note(copies, 'drug___legal_status', 'LEGAL STATUS')
    c('backend_legal_status.php', dict(SECTIONS[0][7], **note_form(), edit_legal_status='', legal_status_id=row['id'],
                                       notes_id=row['note_id'], old_note_image='../images/Legal_Status/gone.png',
                                       new_note_image='../images/No_Image.png'))
    c('backend_legal_status.php', {})   # no button: PHP shows what it echoed, nothing saved
    compare(copies, save_servers, BACK_END + 'backend_parts_used.php?del_id_parts_add=%s' % row['id'])


def test_general_details(copies, save_servers):
    """backend_addGenereal_drugs.php: add (with and without icon), names, notes, edit, delete."""
    path = BACK_END + 'backend_addGenereal_drugs.php'
    drug = {'drug_title': 'Parity herb', 'drug_origin': 'India', 'drug_family': 'Fam', 'icon_image_tag': 'icon'}
    compare(copies, save_servers, path, dict(drug, btn_add_general=''), files={'icon_image': ('i.png', png(4))})
    compare(copies, save_servers, path, dict(drug, btn_add_general=''), files={})
    compare(copies, save_servers, path, {'general_common_names': '', 'drug_generals_name': 'Name', 'languague_id': '3'})
    with copies.cursor() as cur:
        cur.execute('SELECT id FROM drug___single_drug_names WHERE drug_id=%s LIMIT 1', (DRUG,))
        name_id = cur.fetchone()['id']
        cur.execute("SELECT id FROM notes WHERE ref_tableName='drug___single_drug' LIMIT 1")
        note_id = cur.fetchone()['id']
    compare(copies, save_servers, path + '?del_id=%d' % name_id)
    compare(copies, save_servers, path + '?del_id_notes_genDrugs=%d' % note_id)
    edit = dict(drug, btn_edit_general='', single_drug_id=DRUG, old_image_icon_name='a', new_image_icon_name='a')
    compare(copies, save_servers, path, edit, files={})
    compare(copies, save_servers, path, edit, files={'icon_image': ('n.jpg', png(5))})
    compare(copies, save_servers, path + '?del_id_genDrugs=%d' % DRUG)


def test_description_popup(copies, save_servers):
    """notes_modal.php: add and edit a description of the General, Parts Used and Medical Uses sections, and the
    Natural contents general note (decision record 0002, E14.2: back to #natural)."""
    path = BACK_END + 'notes_modal.php'
    with copies.cursor() as cur:
        cur.execute("SELECT id FROM notes WHERE ref_tableName='drug___single_drug' LIMIT 1")
        note_id = cur.fetchone()['id']
    for table, context in itertools.chain([('drug___single_drug', 'SINGLE DRUG NOTES'),
                                           ('drug___part_used', 'PARTS USED NOTES ADDITIONAL'),
                                           ('drug___medical_uses', 'MEDICAL USES NOTES'),
                                           ('drug___natural_content', 'NATURAL CONTENT NOTES'), ('other', 'X')]):
        form = dict(note_form(), ref_table_name=table, context=context, ref_id=DRUG)
        compare(copies, save_servers, path, dict(form, Add_note_detailes_generalDrug=''), files={})
        compare(copies, save_servers, path, dict(form, Add_note_detailes_generalDrug=''),
                files={'note_photo': ('p.gif', b'GIF89a')})
        compare(copies, save_servers, path, dict(form, edit_note_detailes_generalDrug='', note_id=note_id,
                                                 old_note_image='', new_note_image=''), files={})


# ---- intended differences (decision Q18 and the photo fix) ------------------------------------------------------

def test_save_needs_an_admin(save_servers):
    """Without a login Django saves nothing and sends the login page; notes_modal.php checked no login in PHP."""
    for path in ['backend_legal_status.php?del_id=1', 'notes_modal.php']:
        response = fetch(save_servers.django, BACK_END + path, {'Add_note_detailes_generalDrug': ''}, cookie=False)
        assert response.status == 302 and response.headers['Location'] == '/Admin/login.php', path


def test_photo_delete_stays_in_the_images_folder(copies, save_servers):
    """PHP deleted whatever file ``old_note_image`` named; Django only deletes photos under images/<section>/."""
    canary = IMAGES.parent / 'parity_canary.txt'
    canary.write_text('keep me')
    placeholder = IMAGES / 'No_Image.png'
    try:
        row = a_row_with_note(copies, 'drug___legal_status', 'LEGAL STATUS')
        for old in ['../parity_canary.txt', '../images/No_Image.png', '../../../../tools/php/php.ini']:
            form = dict(SECTIONS[0][7], **note_form(), edit_legal_status='', legal_status_id=row['id'],
                        notes_id=row['note_id'], old_note_image=old, new_note_image='')
            assert fetch(save_servers.django, BACK_END + 'backend_legal_status.php', form, files={}).status == 302
        assert canary.exists() and placeholder.exists() and (DEMO / 'tools' / 'php' / 'php.ini').exists()
    finally:
        canary.unlink()


def test_note_delete_ignores_pasted_sql(copies, save_servers):
    """PHP pasted ``del_id_notes_genDrugs`` into ``SELECT photo FROM notes WHERE id=...``: ``5 or 1`` deleted the
    photo of the table's first note. Django only looks up a plain number. Django side only: PHP would delete a real
    photo (it did, once, in this test's first version)."""
    canary = IMAGES / 'Legal_Status' / 'parity_canary.png'
    canary.write_bytes(png(6))
    try:
        with copies.cursor() as cur:
            _refill(cur, WRITTEN, create=False)
            cur.execute('SELECT MIN(id) AS id FROM `%s`.notes' % PARITY_PY_DB)
            first = cur.fetchone()['id']
            cur.execute("UPDATE `%s`.notes SET photo='../images/Legal_Status/parity_canary.png' WHERE id=%%s"
                        % PARITY_PY_DB, (first,))
            cur.execute("SELECT MAX(id) AS id FROM `%s`.notes" % PARITY_PY_DB)
            last = cur.fetchone()['id']
        save_servers.reset_sessions()
        response = fetch(save_servers.django, BACK_END + 'backend_addGenereal_drugs.php?del_id_notes_genDrugs=%d+or+1'
                         % last, [('csrfmiddlewaretoken', CSRF)], cookies={'csrftoken': CSRF})
        assert response.status == 302
        assert canary.exists()
    finally:
        if canary.exists():
            canary.unlink()


def test_delete_needs_a_post_with_a_token(copies, save_servers):
    """Decision Q18: a delete link followed with GET (as from another site's page) or a POST without the CSRF token
    deletes nothing; the Admin page's script sends the POST with the token (test_drugs_admin_parity checks it is
    there)."""
    with copies.cursor() as cur:
        _refill(cur, WRITTEN, create=False)
        before = dump(cur, PARITY_PY_DB)
    row = a_row_with_note(copies, 'drug___legal_status', 'LEGAL STATUS')
    path = BACK_END + 'backend_legal_status.php?del_id=%d' % row['id']
    assert fetch(save_servers.django, path).status == 405
    assert fetch(save_servers.django, path, []).status == 403
    assert fetch(save_servers.django, path, [('csrfmiddlewaretoken', CSRF)]).status == 403, 'no cookie'
    assert fetch(save_servers.django, path, [('csrfmiddlewaretoken', 'x' * 32)],
                 cookies={'csrftoken': CSRF}).status == 403, 'wrong token'
    assert fetch(save_servers.django, BACK_END + 'backend_addGenereal_drugs.php?del_id_genDrugs=%d' % DRUG).status == 405
    with copies.cursor() as cur:
        assert dump(cur, PARITY_PY_DB) == before
    assert fetch(save_servers.django, path, [('csrfmiddlewaretoken', CSRF)], cookies={'csrftoken': CSRF}).status == 302


def test_admin_page_token_works_for_deletes(copies, save_servers):
    """The token in the edit page's delete script, with the cookie the page sets, is accepted."""
    page = fetch(save_servers.django, '/Admin/Drugs/front_end/add_drug.php?id=%d' % DRUG)
    token = re.search(r'var token = "([^"]+)";', page.text).group(1)
    cookie = re.search(r'csrftoken=([^;]+)', page.headers['Set-Cookie']).group(1)
    with copies.cursor() as cur:
        _refill(cur, WRITTEN, create=False)
    save_servers.reset_sessions()
    row = a_row_with_note(copies, 'drug___legal_status', 'LEGAL STATUS')
    response = fetch(save_servers.django, BACK_END + 'backend_legal_status.php?del_id=%d' % row['id'],
                     [('csrfmiddlewaretoken', token)], cookies={'csrftoken': cookie})
    assert response.status == 302


# ---- decision record 0002, E14.6: the Pharmacodynamics table columns (ticket 04) ---------------------------------

PD_COLUMNS = {'pd_phytochemical': 'Whole drug', 'pd_effect': 'Lowers serum transaminases',
              'pd_mechanism': 'Inhibits platelet aggregation', 'pd_severity': 'Moderate'}


def last_dynamics_row(copies):
    with copies.cursor() as cur:
        cur.execute('SELECT index_sort, sub_heading, phytochemical, effect, mechanism, severity FROM `%s`.'
                    'drug___pharmacodynamics ORDER BY id DESC LIMIT 1' % PARITY_PY_DB)
        return cur.fetchone()


def test_pharmacodynamics_table_columns(copies, save_servers):
    """Each table heading stores its own columns, the other headings none; Severity only as a fixed value."""
    path = BACK_END + 'backend_Pharmacodynamics.php'
    cases = [
        ('6', PD_COLUMNS, {'phytochemical': 'Whole drug', 'effect': None, 'mechanism': 'Inhibits platelet aggregation',
                           'severity': 'Moderate'}),
        ('1', PD_COLUMNS, {'phytochemical': 'Whole drug', 'effect': 'Lowers serum transaminases', 'mechanism': None,
                           'severity': None}),
        ('7', dict(PD_COLUMNS, pd_severity='Avoid'), {'phytochemical': 'Whole drug', 'effect': None,
                                                      'mechanism': 'Inhibits platelet aggregation', 'severity': None}),
        ('11', PD_COLUMNS, {'phytochemical': None, 'effect': None, 'mechanism': None, 'severity': None}),
    ]
    for heading, columns, stored in cases:
        form = dict(note_form(), main_heading=heading, Sub_heading_experimental_prm='Warfarin', btn_add_Pharmacodynamics='',
                    **columns)
        compare(copies, save_servers, path, form, files={})
        row = last_dynamics_row(copies)
        assert {k: row[k] for k in stored} == stored, (heading, row)
    # an edit moves an admin row to a table heading and fills its columns
    row = a_row_with_note(copies, 'drug___pharmacodynamics', 'PHARMACODYNAMICS')
    form = dict(note_form(), main_heading='6', Sub_heading_experimental_prm='Warfarin', edit_Pharmacodynamics='',
                edit_id=row['id'], notes_id=row['note_id'], old_note_image=row['photo'] or '',
                new_note_image=row['photo'] or '', **PD_COLUMNS)
    compare(copies, save_servers, path, form, files={})
    with copies.cursor() as cur:
        cur.execute('SELECT phytochemical, severity FROM `%s`.drug___pharmacodynamics WHERE id = %%s' % PARITY_PY_DB,
                    (row['id'],))
        assert cur.fetchone() == {'phytochemical': 'Whole drug', 'severity': 'Moderate'}


# ---- decision record 0002, E14.6: the Pharmacovigilance table columns (ticket 05) --------------------------------

PV_COLUMNS = {'pv_phytochemical': 'Whole drug', 'pv_severity': 'Mild', 'pv_advice': 'Caution', 'pv_category': 'B2',
              'pv_trimester': 'All trimesters', 'pv_exposure': 'Medicinal doses'}
PV_NONE = {'phytochemical': None, 'severity': None, 'advice': None, 'category': None, 'trimester': None,
           'exposure': None}


def last_vigilance_row(copies):
    with copies.cursor() as cur:
        cur.execute('SELECT index_sort, sub_heading, phytochemical, severity, advice, category, trimester, exposure'
                    ' FROM `%s`.drug___pharmacovigilance ORDER BY id DESC LIMIT 1' % PARITY_PY_DB)
        return cur.fetchone()


def test_pharmacovigilance_table_columns(copies, save_servers):
    """Each table heading stores its own columns, the other headings none; Severity and Advice only as fixed values."""
    path = BACK_END + 'backend_Pharmacovigilance.php'
    cases = [
        ('0', PV_COLUMNS, dict(PV_NONE, phytochemical='Whole drug', severity='Mild')),
        ('4', PV_COLUMNS, dict(PV_NONE, phytochemical='Whole drug', severity='Mild', advice='Caution')),
        ('7', PV_COLUMNS, dict(PV_NONE, category='B2', trimester='All trimesters', advice='Caution',
                               exposure='Medicinal doses')),
        ('8', PV_COLUMNS, dict(PV_NONE, category='B2', advice='Caution', exposure='Medicinal doses')),
        ('5', dict(PV_COLUMNS, pv_severity='Major', pv_advice='Avoid or monitor'),
         dict(PV_NONE, phytochemical='Whole drug')),
        ('2', PV_COLUMNS, PV_NONE),
        ('9', PV_COLUMNS, PV_NONE),
    ]
    for heading, columns, stored in cases:
        form = dict(note_form(), main_heading=heading, Sub_heading_pharmacov='Nausea', btn_add_Pharmacovigilance='',
                    **columns)
        compare(copies, save_servers, path, form, files={})
        row = last_vigilance_row(copies)
        assert {k: row[k] for k in stored} == stored, (heading, row)
    # an edit moves an admin row to Pregnancy and fills its columns
    row = a_row_with_note(copies, 'drug___pharmacovigilance', 'PHARMACOVIGILANCE')
    form = dict(note_form(), main_heading='7', Sub_heading_pharmacov='Therapeutic Goods Administration',
                edit_Pharmacovigilance='', edit_id=row['id'], notes_id=row['note_id'], old_note_image=row['photo'] or '',
                new_note_image=row['photo'] or '', **PV_COLUMNS)
    compare(copies, save_servers, path, form, files={})
    with copies.cursor() as cur:
        cur.execute('SELECT phytochemical, category, advice FROM `%s`.drug___pharmacovigilance WHERE id = %%s'
                    % PARITY_PY_DB, (row['id'],))
        assert cur.fetchone() == {'phytochemical': None, 'category': 'B2', 'advice': 'Caution'}
