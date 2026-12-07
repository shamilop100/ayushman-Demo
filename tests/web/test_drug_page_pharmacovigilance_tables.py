"""Decision record 0002, E14.6: on the public Drug page, the pharmacovigilance headings Side effects, Other ADRs,
Contraindicated in / with, Precautions in diseases / with other medicines, Pregnancy and Breast-feeding are searchable
tables with their own columns; Toxicity and Elderly/paediatric use stay heading + notes
(ticket .scratch/drug-rules-e12-e14/issues/05).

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
from parity import SESSION_ID, USER_AGENT, php_session_file  # noqa: E402

NO_IMAGE = '../images/No_Image.png'
NAME = 'E14.6 PV test Drug'


@pytest.fixture
def client(tmp_path):
    php_session_file(tmp_path, roles=(2,))
    with override_settings(ALLOWED_HOSTS=['localhost'], PHP_SESSION_DIR=str(tmp_path)):
        c = Client(HTTP_USER_AGENT=USER_AGENT)
        c.cookies['PHPSESSID'] = SESSION_ID
        yield c


def _insert(query, params):
    with connection.cursor() as cursor:
        cursor.execute(db._sql(query), params)
        return cursor.lastrowid


class Drug:
    def __init__(self):
        self.id = _insert('INSERT INTO drug___single_drug (drug_Name, icon_Image, origin, family_Name, image_tag,'
                          ' strength, demo_hidden) VALUES (?, ?, ?, ?, ?, ?, 0)', [NAME, NO_IMAGE, 'Plant', '', '', ''])

    def add(self, index_sort, main_heading, sub_heading, link='', link_word='', notes='', **columns):
        names = ['single_drug_id', 'main_heading', 'index_sort', 'sub_heading'] + list(columns)
        row = _insert('INSERT INTO drug___pharmacovigilance (%s) VALUES (%s)' % (', '.join(names), ', '.join('?' * len(names))),
                      [self.id, main_heading, index_sort, sub_heading] + list(columns.values()))
        _insert('INSERT INTO notes (heading, notes, link, link_word, photo, photo_tag, ref_tableName, ref_id, context)'
                ' VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)',
                ['', notes, link, link_word, NO_IMAGE, '', 'drug___pharmacovigilance', row, 'PHARMACOVIGILANCE'])


@pytest.fixture
def drug():
    with transaction.atomic():
        yield Drug()
        transaction.set_rollback(True)
    assert db.one('SELECT id FROM drug___single_drug WHERE drug_Name = ?', [NAME]) is None, 'not rolled back'


def page(client, drug):
    response = client.get('/User/Drugs/front_end/drugs.php?id=%d' % drug.id, HTTP_HOST='localhost')
    assert response.status_code == 200
    return response.content.decode('utf-8')


def table_after(text, heading):
    """(header cells, [row cells]) of the table under a green heading, tags stripped."""
    start = text.index('<font color="green">%s</font>' % heading)
    table = text[start:text.index('</table>', start)]
    assert 'data_table_' in table, 'searchable (the page makes every data_table_ table a DataTable)'

    def cells(html):
        return [' '.join(re.sub(r'<[^>]+>', ' ', c).split()) for c in re.findall(r'<t[hd][^>]*>(.*?)</t[hd]>', html, re.S)]
    head = cells(table[table.index('<thead'):table.index('</thead>')])
    rows = [cells(r) for r in re.findall(r'<tr>(.*?)</tr>', table[table.index('<tbody>'):], re.S)]
    return head, rows


ITEM = ['SLNO', 'Item', 'Phytochemical or whole drug', 'Severity']


@pytest.mark.parametrize('index_sort,heading', [(0, 'Side Effects'), (1, 'Other Adverse Drug Reaction(ADR)')])
def test_side_effects_and_other_adrs_are_tables(client, drug, index_sort, heading):
    drug.add(index_sort, heading, 'Nausea', 'https://www.mskcc.org/x', 'MSKCC About Herbs', '<p>Two reports.</p>',
             phytochemical='Whole drug', severity='Mild')
    head, rows = table_after(page(client, drug), heading)
    assert head == ITEM + ['Evidence', 'Notes']
    assert rows == [['1', 'Nausea', 'Whole drug', 'Mild', 'MSKCC About Herbs', '']]


@pytest.mark.parametrize('index_sort,heading', [
    (3, 'Contraindicated in (Diseases or Symptoms)'), (4, 'Contraindicated with (Other Medicine)'),
    (5, 'Precautions /Warning (in Diseases)'), (6, 'Precautions /Warning (with Other Medicines)')])
def test_contraindications_and_precautions_have_advice(client, drug, index_sort, heading):
    drug.add(index_sort, heading, 'Warfarin', phytochemical='Coumarin', severity='Severe', advice='Avoid')
    head, rows = table_after(page(client, drug), heading)
    assert head == ITEM + ['Advice', 'Evidence', 'Notes']
    assert rows == [['1', 'Warfarin', 'Coumarin', 'Severe', 'Avoid', '', '']]


def test_pregnancy_and_breast_feeding_are_tables(client, drug):
    drug.add(7, 'Pregnancy Category', 'Therapeutic Goods Administration (Australia)', 'https://www.tga.gov.au/x',
             'Prescribing medicines in pregnancy database', category='B2', trimester='All trimesters', advice='Caution',
             exposure='Medicinal doses of the root')
    drug.add(8, 'Breast Feeding Category', 'LactMed', category='No data', advice='Caution', exposure='Dietary amounts')
    text = page(client, drug)
    head, rows = table_after(text, 'Pregnancy Category')
    assert head == ['SLNO', 'Classification system', 'Category', 'Trimester', 'Advice', 'Exposure / preparation',
                    'Evidence', 'Notes']
    assert rows == [['1', 'Therapeutic Goods Administration (Australia)', 'B2', 'All trimesters', 'Caution',
                     'Medicinal doses of the root', 'Prescribing medicines in pregnancy database', '']]
    head, rows = table_after(text, 'Breast Feeding Category')
    assert head == ['SLNO', 'Classification system', 'Category', 'Advice', 'Exposure / preparation', 'Evidence', 'Notes']
    assert rows == [['1', 'LactMed', 'No data', 'Caution', 'Dietary amounts', '', '']]


def test_an_admin_row_without_columns_still_shows_its_item_and_note(client, drug):
    drug.add(7, 'Pregnancy Category', 'Caution', notes='<p>Consult your physician.</p>')
    text = page(client, drug)
    head, rows = table_after(text, 'Pregnancy Category')
    assert rows == [['1', 'Caution', '', '', '', '', '', '']]
    assert 'open_notes_modal(' in text, 'the note stays reachable from the Notes column'


def test_toxicity_and_elderly_use_stay_heading_and_notes(client, drug):
    drug.add(2, 'Toxicity / Over dose', '', notes='<p>Whole drug: LD50 above 2 g/kg, oral, rats.</p>')
    drug.add(9, 'Elderly/Pediatric Use', '', notes='<p>Whole drug: no data in children.</p>')
    text = page(client, drug)
    assert 'Whole drug: LD50 above 2 g/kg, oral, rats.' in text and 'Whole drug: no data in children.' in text
    assert '>Phytochemical or whole drug<' not in text and '>Classification system<' not in text
