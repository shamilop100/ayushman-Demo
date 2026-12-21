"""Decision record 0002, E15.6: a formulation is Main, Minor or Unclassified (Main or Minor only with a source that
states it) and, apart from that, Named after the Drug or Contains it as an ingredient; the Admin forms set them (ticket
.scratch/drug-rules-e12-e14/issues/19). Decision record 0003, Important formulations (docx section 18): the public
Drug page shows the nine columns of the owner's table, not the classification or the relationship; it lists the
systems as Ayurveda, Siddha, Unani, Homeopathy, Sowa-Rigpa, and in each the Main ones first, then the rest in the order
imported (the quantity order).

Runs inside Django (no servers) through the test client, on a throwaway Drug added inside a transaction that is
rolled back afterwards (as test_drug_page_pharmacodynamics_tables.py).
"""
import re

import django
import pytest

django.setup()

from django.db import connection, transaction  # noqa: E402
from django.test import Client, override_settings  # noqa: E402

from legacy import db  # noqa: E402
from login import USER_AGENT, log_in  # noqa: E402

NO_IMAGE = '../images/No_Image.png'
NAME = 'E15.6 test Drug'
NAMED_AFTER = 'Named after the Drug'
INGREDIENT = 'Contains it as an ingredient'
SOURCE = 'Review of Manjishtha formulations (https://pmc.ncbi.nlm.nih.gov/articles/PMC9/)'


@pytest.fixture
def client():
    with override_settings(ALLOWED_HOSTS=['localhost']):
        c = Client(HTTP_USER_AGENT=USER_AGENT)
        log_in(c, roles=(2,))   # a subscriber, as the partner will be
        yield c


def _insert(query, params):
    with connection.cursor() as cursor:
        cursor.execute(db._sql(query), params)
        return cursor.lastrowid


class Drug:
    def __init__(self):
        self.id = _insert('INSERT INTO drug___single_drug (drug_Name, icon_Image, origin, family_Name, image_tag,'
                          ' strength, demo_hidden) VALUES (?, ?, ?, ?, ?, ?, 0)', [NAME, NO_IMAGE, 'Plant', '', '', ''])

    def add(self, formulation, system='0', classification=None, relationship=None, classification_source=None,
            quantity=None):
        row = _insert('INSERT INTO drug___important_formulations (single_drug_id, formulation, parts_used,'
                      ' system_of_medicine, dosage_form_under, dosage_form_som, refrence, classification,'
                      ' classification_source, relationship, quantity) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)',
                      [self.id, formulation, 'Root', system, '', '', '', classification, classification_source,
                       relationship, quantity])
        _insert('INSERT INTO notes (heading, notes, link, link_word, photo, photo_tag, ref_tableName, ref_id, context)'
                ' VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)',
                ['', '', '', '', NO_IMAGE, '', 'drug___important_formulations', row, 'IMPORTANT FORMULATION'])
        return row


@pytest.fixture
def drug():
    with transaction.atomic():
        yield Drug()
        transaction.set_rollback(True)
    assert db.one('SELECT id FROM drug___single_drug WHERE drug_Name = ?', [NAME]) is None, 'not rolled back'


def cells(html):
    return [' '.join(re.sub(r'<[^>]+>', ' ', c).split()) for c in re.findall(r'<t[hd][^>]*>(.*?)</t[hd]>', html, re.S)]


def formulations_table(text):
    """(header cells, [row cells]) of the Important Formulations table, tags stripped."""
    start = text.index('<font color="green">Important Formulations</font>')
    table = text[start:text.index('</table>', start)]
    head = cells(table[table.index('<thead'):table.index('</thead>')])
    rows = [cells(r) for r in re.findall(r'<tr>(.*?)</tr>', table[table.index('<tbody>'):], re.S)]
    return head, rows


def page(client, drug):
    response = client.get('/User/Drugs/front_end/drugs.php?id=%d' % drug.id, HTTP_HOST='localhost')
    assert response.status_code == 200
    return response.content.decode('utf-8')


HEAD9 = ['SLNO', 'Formulation Name', 'Common Name', 'Part Used', 'System of Medicine', 'Dosage Form Under',
         'Dosage Form Described in System of Medicine', 'Reference', 'Notes']


def test_the_nine_columns_of_the_owners_table(client, drug):
    drug.add('Manjishthadi kwatha', classification='Main', relationship=NAMED_AFTER, classification_source=SOURCE)
    head, rows = formulations_table(page(client, drug))
    assert head == HEAD9, 'no Classification or Relationship column'
    assert 'Review of Manjishtha formulations' not in ' '.join(rows[0]), 'the classification source is not shown'


def test_systems_in_the_owners_order_and_in_each_the_main_ones_first_then_by_import_order(client, drug):
    # codes: 0 Ayurveda, 1 Homeopathy, 2 Siddha, 3 Unani, 8 Sowa-Rigpa; inserted in quantity order within a system
    drug.add('Sowa pill', '8')
    drug.add('Homeo drops', '1')
    drug.add('Unani majun', '3', classification='Main', classification_source=SOURCE)
    drug.add('Ayu big', quantity='4.800 kg')
    drug.add('Ayu small', quantity='2.400 kg')
    drug.add('Ayu minor', classification='Minor', classification_source=SOURCE, quantity='1 kg')
    drug.add('Ayu main', classification='Main', classification_source=SOURCE, quantity='0.5 kg')
    drug.add('Siddha one', '2')
    drug.add('Admin main, no source', classification='Main', classification_source='  ')
    _, rows = formulations_table(page(client, drug))
    assert [(r[1], r[4]) for r in rows] == [
        ('Ayu main', 'Ayurveda'), ('Ayu big', 'Ayurveda'), ('Ayu small', 'Ayurveda'), ('Ayu minor', 'Ayurveda'),
        ('Admin main, no source', 'Ayurveda'), ('Siddha one', 'Siddha'), ('Unani majun', 'Unani'),
        ('Homeo drops', 'Homeopathy'), ('Sowa pill', 'Sowa-Rigpa')], \
        'Main first (a Main with no source is not Main), then the order imported; Minor does not go last'


def test_the_quantity_is_stored_but_not_shown(client, drug):
    drug.add('Abhayarishta', quantity='4.800 kg')
    assert '4.800 kg' not in page(client, drug)
    assert db.one('SELECT quantity FROM drug___important_formulations WHERE single_drug_id = ?',
                  [drug.id])['quantity'] == '4.800 kg'


def formulation_row(drug):
    return db.one('SELECT * FROM drug___important_formulations WHERE single_drug_id = ?', [drug.id])


def test_the_admin_forms_set_the_classification_and_relationship(client, drug):
    log_in(client, roles=(1,), drug_id=str(drug.id))
    add_form = client.get('/Admin/Drugs/front_end/add_drug.php?id=%d' % drug.id, HTTP_HOST='localhost')
    assert add_form.status_code == 200
    html = add_form.content.decode('utf-8')
    assert 'name="important_formulation_classification"' in html and '<option value="Main">Main</option>' in html
    assert 'name="important_formulation_classification_source"' in html
    assert 'name="important_formulation_relationship"' in html and '<option value="%s">%s</option>' % (
        NAMED_AFTER, NAMED_AFTER) in html
    fields = {'important_formulation_name': 'Manjishthadi kwatha', 'important_formulation_part_used': 'Root',
              'important_formulation_sy_medicine': '0', 'important_formulation_do_form_under': '',
              'important_formulation_do_form_SOM': '', 'important_formulation_referenece': '',
              'note_heading': '', 'note_link': '', 'note_link_word': '', 'note_photo_tag': ''}
    added = client.post('/Admin/Drugs/back_end/backen_important_formulations.php', dict(
        fields, btn_Add_important_formulations='', important_formulation_classification='Main',
        important_formulation_classification_source=SOURCE, important_formulation_relationship=NAMED_AFTER),
        HTTP_HOST='localhost')
    assert added.status_code == 302, added.content[:300]
    row = formulation_row(drug)
    assert (row['classification'], row['classification_source'], row['relationship']) == ('Main', SOURCE, NAMED_AFTER)

    edit_form = client.post('/Admin/Drugs/front_end/Important_Formulations/ajax_for_modalEdit_important_formulations.php',
                            {'id_of_table_edited': row['id']}, HTTP_HOST='localhost')
    html = edit_form.content.decode('utf-8')
    assert '<option value="Main" selected>Main</option>' in html
    assert 'name="important_formulation_classification_source" class="form-control" value="%s"' % SOURCE in html
    assert '<option value="%s" selected>%s</option>' % (NAMED_AFTER, NAMED_AFTER) in html
    note_id = db.one('SELECT id FROM notes WHERE ref_id = ? AND ref_tableName = ?',
                     [row['id'], 'drug___important_formulations'])['id']
    saved = client.post('/Admin/Drugs/back_end/backen_important_formulations.php', dict(
        fields, edit_important_formulations='', important_formulations_id=row['id'], notes_id=note_id,
        old_note_image=NO_IMAGE, new_note_image=NO_IMAGE, important_formulation_classification='Unclassified',
        important_formulation_classification_source=SOURCE, important_formulation_relationship=INGREDIENT),
        HTTP_HOST='localhost')
    assert saved.status_code == 302, saved.content[:300]
    row = formulation_row(drug)
    assert (row['classification'], row['classification_source'], row['relationship']) == \
        ('Unclassified', None, INGREDIENT), 'an Unclassified formulation keeps no classification source'

    admin = client.get('/Admin/Drugs/front_end/add_drug.php?id=%d' % drug.id, HTTP_HOST='localhost').content.decode('utf-8')
    start = admin.index('<font color="green">Important Formulations</font>')
    table = admin[start:admin.index('</table>', start)]
    assert '<b>Classification</b>' in table and '<td>Unclassified</td>' in table and '<td>%s</td>' % INGREDIENT in table, \
        'the Admin list still shows the columns'


def test_the_admin_form_refuses_main_or_minor_without_a_source(client, drug):
    log_in(client, roles=(1,), drug_id=str(drug.id))
    fields = {'important_formulation_name': 'Manjishthadi kwatha', 'important_formulation_part_used': 'Root',
              'important_formulation_sy_medicine': '0', 'important_formulation_do_form_under': '',
              'important_formulation_do_form_SOM': '', 'important_formulation_referenece': '',
              'important_formulation_classification_source': ' ', 'important_formulation_relationship': NAMED_AFTER,
              'note_heading': '', 'note_link': '', 'note_link_word': '', 'note_photo_tag': ''}
    url = '/Admin/Drugs/back_end/backen_important_formulations.php'
    for classification in ('Main', 'Minor'):
        added = client.post(url, dict(fields, btn_Add_important_formulations='',
                                      important_formulation_classification=classification), HTTP_HOST='localhost')
        assert added.status_code == 200 and 'needs the source that states it' in added.content.decode('utf-8'), \
            added.content[:300]
        assert formulation_row(drug) is None, 'nothing saved'

    row_id = drug.add('Admin arishta', classification='Unclassified', relationship=INGREDIENT)
    note_id = db.one('SELECT id FROM notes WHERE ref_id = ? AND ref_tableName = ?',
                     [row_id, 'drug___important_formulations'])['id']
    saved = client.post(url, dict(fields, edit_important_formulations='', important_formulations_id=row_id,
                                  notes_id=note_id, old_note_image=NO_IMAGE, new_note_image=NO_IMAGE,
                                  important_formulation_classification='Main'), HTTP_HOST='localhost')
    assert saved.status_code == 200 and 'needs the source that states it' in saved.content.decode('utf-8')
    row = formulation_row(drug)
    assert (row['formulation'], row['classification'], row['relationship']) == \
        ('Admin arishta', 'Unclassified', INGREDIENT), 'nothing saved'


def test_an_unset_admin_choice_stores_null(client, drug):
    log_in(client, roles=(1,), drug_id=str(drug.id))
    added = client.post('/Admin/Drugs/back_end/backen_important_formulations.php', {
        'btn_Add_important_formulations': '', 'important_formulation_name': 'Admin arishta',
        'important_formulation_part_used': 'Root', 'important_formulation_sy_medicine': '0',
        'important_formulation_do_form_under': '', 'important_formulation_do_form_SOM': '',
        'important_formulation_referenece': '', 'important_formulation_classification': 'Primary',
        'important_formulation_classification_source': '', 'important_formulation_relationship': '',
        'note_heading': '', 'note_link': '', 'note_link_word': '', 'note_photo_tag': ''}, HTTP_HOST='localhost')
    assert added.status_code == 302, added.content[:300]
    row = formulation_row(drug)
    assert (row['classification'], row['classification_source'], row['relationship']) == (None, None, None), \
        'only the fixed values are stored; anything else is not set'


def test_the_admin_form_offers_sowa_rigpa_and_stores_code_8(client, drug):
    log_in(client, roles=(1,), drug_id=str(drug.id))
    html = client.get('/Admin/Drugs/front_end/add_drug.php?id=%d' % drug.id, HTTP_HOST='localhost').content.decode('utf-8')
    assert '<option value="8">Sowa-Rigpa</option>' in html and 'Dosage Form Described in System of Medicine' in html
    added = client.post('/Admin/Drugs/back_end/backen_important_formulations.php', {
        'btn_Add_important_formulations': '', 'important_formulation_name': 'Sowa pill',
        'important_formulation_part_used': 'Root', 'important_formulation_sy_medicine': '8',
        'important_formulation_do_form_under': '', 'important_formulation_do_form_SOM': '',
        'important_formulation_referenece': '', 'note_heading': '', 'note_link': '', 'note_link_word': '',
        'note_photo_tag': ''}, HTTP_HOST='localhost')
    assert added.status_code == 302, added.content[:300]
    row = formulation_row(drug)
    assert (row['system_of_medicine'], row['quantity']) == ('8', None), 'an Admin row keeps the quantity empty'
    edit = client.post('/Admin/Drugs/front_end/Important_Formulations/ajax_for_modalEdit_important_formulations.php',
                       {'id_of_table_edited': row['id']}, HTTP_HOST='localhost').content.decode('utf-8')
    assert '<option value="8">' in edit and 'Sowa-Rigpa' in edit
