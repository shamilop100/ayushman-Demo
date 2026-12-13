"""Decision record 0002, E15.6: a formulation is Main, Minor or Unclassified (Main or Minor only with a source that
states it) and, apart from that, Named after the Drug or Contains it as an ingredient. The public Drug page shows both
and lists each system's formulations Main first, then Unclassified, then Minor; the Admin forms set them (ticket
.scratch/drug-rules-e12-e14/issues/19).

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

    def add(self, formulation, system='0', classification=None, relationship=None, classification_source=None):
        row = _insert('INSERT INTO drug___important_formulations (single_drug_id, formulation, parts_used,'
                      ' system_of_medicine, dosage_form_under, dosage_form_som, refrence, classification,'
                      ' classification_source, relationship) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)',
                      [self.id, formulation, 'Root', system, '', '', '', classification, classification_source,
                       relationship])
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


def test_main_then_unclassified_then_minor_in_each_system(client, drug):
    drug.add('Chandanadi taila', classification='Minor', relationship=INGREDIENT, classification_source=SOURCE)
    drug.add('Mahatiktaka ghrita', classification='Unclassified', relationship=INGREDIENT)
    drug.add('Majun ushba', '3', classification='Main', relationship=INGREDIENT, classification_source=SOURCE)
    drug.add('Admin arishta')   # an Admin row the admins have not classified yet: no source states Main or Minor
    drug.add('Manjishthadi kwatha', classification='Main', relationship=NAMED_AFTER, classification_source=SOURCE)
    head, rows = formulations_table(page(client, drug))
    assert head[:7] == ['SLNO', 'Formulation Name', 'Common Name', 'Part Used', 'System of Medicine', 'Classification',
                        'Relationship']
    assert [(r[1], r[4], r[5], r[6]) for r in rows] == [
        ('Manjishthadi kwatha', 'Ayurveda', 'Main Review of Manjishtha formulations', NAMED_AFTER),
        ('Mahatiktaka ghrita', 'Ayurveda', 'Unclassified', INGREDIENT),
        ('Admin arishta', 'Ayurveda', 'Unclassified', ''),
        ('Chandanadi taila', 'Ayurveda', 'Minor Review of Manjishtha formulations', INGREDIENT),
        ('Majun ushba', 'Unani', 'Main Review of Manjishtha formulations', INGREDIENT)], \
        'never dropped for an unknown classification; the source that states Main or Minor is shown with it'
    assert '<a href="https://pmc.ncbi.nlm.nih.gov/articles/PMC9/" target="_blank">Review of Manjishtha formulations</a>' \
        in page(client, drug)


def test_an_admin_main_or_minor_without_a_source_shows_as_unclassified(client, drug):
    drug.add('Chandanadi taila', classification='Minor', relationship=INGREDIENT)
    drug.add('Mahatiktaka ghrita', classification='Unclassified', relationship=INGREDIENT)
    drug.add('Admin churna', classification='Main', relationship=INGREDIENT, classification_source='  ')
    drug.add('Manjishthadi kwatha', classification='Main', relationship=NAMED_AFTER, classification_source=SOURCE)
    _, rows = formulations_table(page(client, drug))
    assert [(r[1], r[5]) for r in rows] == [
        ('Manjishthadi kwatha', 'Main Review of Manjishtha formulations'), ('Admin churna', 'Unclassified'),
        ('Mahatiktaka ghrita', 'Unclassified'), ('Chandanadi taila', 'Unclassified')], \
        'Main or Minor only with a stated source, else shown (and listed) as Unclassified'
    stored = db.one('SELECT classification FROM drug___important_formulations WHERE formulation = ?'
                    ' AND single_drug_id = ?', ['Admin churna', drug.id])
    assert stored['classification'] == 'Main', 'display only: the Admin row is never changed'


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
        'the Admin list shows the columns'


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
