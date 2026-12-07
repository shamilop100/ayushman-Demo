"""Decision record 0002, E14.6: on the public Drug page, Site of therapeutic action, Drug interactions and Food
interactions are searchable tables with their own columns (ticket .scratch/drug-rules-e12-e14/issues/04).

Runs inside Django (no servers) through the test client, on a throwaway Drug added inside a transaction that is
rolled back afterwards (as test_drug_page_empty_tables.py).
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
NAME = 'E14.6 test Drug'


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
        row = _insert('INSERT INTO drug___pharmacodynamics (%s) VALUES (%s)' % (', '.join(names), ', '.join('?' * len(names))),
                      [self.id, main_heading, index_sort, sub_heading] + list(columns.values()))
        _insert('INSERT INTO notes (heading, notes, link, link_word, photo, photo_tag, ref_tableName, ref_id, context)'
                ' VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)',
                ['', notes, link, link_word, NO_IMAGE, '', 'drug___pharmacodynamics', row, 'PHARMACODYNAMICS'])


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


def test_site_of_therapeutic_action_is_a_table(client, drug):
    drug.add(1, 'Site Therapeutic Action', 'Liver', 'https://pubmed.ncbi.nlm.nih.gov/1/', 'Hepatology study',
             phytochemical='Purpurin', effect='Lowers serum transaminases')
    head, rows = table_after(page(client, drug), 'Site Therapeutic Action')
    assert head == ['SLNO', 'Site', 'Compound', 'Effect', 'Evidence', 'Notes']
    assert rows == [['1', 'Liver', 'Purpurin', 'Lowers serum transaminases', 'Hepatology study', '']]


def test_drug_and_food_interactions_are_tables(client, drug):
    drug.add(6, 'Drug Interactions', 'Warfarin', 'https://www.mskcc.org/x', 'MSKCC About Herbs', '<p>Two reports.</p>',
             phytochemical='Whole drug', mechanism='Inhibits platelet aggregation', severity='Moderate')
    drug.add(7, 'Food Interaction', 'Grapefruit juice', phytochemical='Whole drug',
             mechanism='Inhibits intestinal metabolism', severity='Not stated')
    text = page(client, drug)
    head, rows = table_after(text, 'Drug Interactions')
    assert head == ['SLNO', 'Interacting drug', 'Phytochemical', 'Mechanism', 'Severity', 'Evidence', 'Notes']
    assert rows == [['1', 'Warfarin', 'Whole drug', 'Inhibits platelet aggregation', 'Moderate', 'MSKCC About Herbs', '']]
    assert '<a href="https://www.mskcc.org/x" target="_blank">MSKCC About Herbs</a>' in text, 'Evidence links its source'
    head, rows = table_after(text, 'Food Interaction')
    assert head == ['SLNO', 'Food', 'Phytochemical', 'Mechanism', 'Severity', 'Evidence', 'Notes']
    assert rows == [['1', 'Grapefruit juice', 'Whole drug', 'Inhibits intestinal metabolism', 'Not stated', '', '']]


def test_an_admin_row_without_columns_still_shows_its_item_and_note(client, drug):
    drug.add(6, 'Drug Interactions', 'Aspirin', notes='<p>Whole drug: may add to bleeding.</p>')
    text = page(client, drug)
    head, rows = table_after(text, 'Drug Interactions')
    assert rows == [['1', 'Aspirin', '', '', '', '', '']]
    assert 'open_notes_modal(' in text, 'the note stays reachable from the Notes column'


def test_other_headings_stay_heading_and_notes(client, drug):
    drug.add(0, 'Mechanism of Action', '', notes='<p>Whole drug: inhibits COX-2.</p>')
    text = page(client, drug)
    assert 'Whole drug: inhibits COX-2.' in text
    assert '>Compound<' not in text and '>Mechanism<' not in text
