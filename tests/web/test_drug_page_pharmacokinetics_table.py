"""Decision record 0003, section 13 (ai_research/decisions/0003-context/pharmacokinetics.md): on the public Drug page
Pharmacokinetics is one searchable table, Parameter | Whole drug or phytochemical | Finding | Evidence | Reference,
instead of heading + notes (E14.15). Ticket .scratch/liquorice-review/issues/04.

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
NAME = '0003 section 13 test Drug'


@pytest.fixture
def client():
    with override_settings(ALLOWED_HOSTS=['localhost']):
        c = Client(HTTP_USER_AGENT=USER_AGENT)
        log_in(c, roles=(2,))
        yield c


def _insert(query, params):
    with connection.cursor() as cursor:
        cursor.execute(db._sql(query), params)
        return cursor.lastrowid


class Drug:
    def __init__(self):
        self.id = _insert('INSERT INTO drug___single_drug (drug_Name, icon_Image, origin, family_Name, image_tag,'
                          ' strength, demo_hidden) VALUES (?, ?, ?, ?, ?, ?, 0)', [NAME, NO_IMAGE, 'Plant', '', '', ''])

    def add(self, index_sort, main_heading, link='', link_word='', notes='', **columns):
        names = ['single_drug_id', 'main_heading', 'index_sort'] + list(columns)
        row = _insert('INSERT INTO drug___pharmacokinetics (%s) VALUES (%s)'
                      % (', '.join(names), ', '.join('?' * len(names))),
                      [self.id, main_heading, index_sort] + list(columns.values()))
        _insert('INSERT INTO notes (heading, notes, link, link_word, photo, photo_tag, ref_tableName, ref_id, context)'
                ' VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)',
                ['', notes, link, link_word, NO_IMAGE, '', 'drug___pharmacokinetics', row, 'PHARMACOKINETICS'])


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


def table(html):
    """The Pharmacokinetics table, from its anchor to the end of the card."""
    body = html.split('id="kinetics"', 1)[1]
    return body.split('</table>', 1)[0]


def test_the_section_is_a_table_with_the_five_columns(client, drug):
    drug.add(0, 'Absorption', subject='Whole drug', evidence_level='(RCT, Level 1b)',
             notes='<p>Poorly absorbed from the gastrointestinal tract.</p>',
             link='https://pubmed.ncbi.nlm.nih.gov/31883475/', link_word='J Ethnopharmacol 2020, PMID 31883475')
    found = table(page(client, drug))
    for header in ('Parameter', 'Whole drug or phytochemical', 'Finding', 'Evidence', 'Reference'):
        assert header in found, header
    assert 'Absorption' in found and 'Whole drug' in found
    assert 'Poorly absorbed from the gastrointestinal tract.' in found
    assert '(RCT, Level 1b)' in found
    assert 'https://pubmed.ncbi.nlm.nih.gov/31883475/' in found and 'J Ethnopharmacol 2020, PMID 31883475' in found


def test_the_rows_keep_the_parameter_order_of_the_admin_headings(client, drug):
    drug.add(9, 'Plasma Half Life(t 1/2)', subject='Glycyrrhizin (GZ)', evidence_level='(Coh, Level 2b)',
             notes='<p>Half-life about 6 h.</p>')
    drug.add(0, 'Absorption', subject='Whole drug', evidence_level='(RCT, Level 1b)', notes='<p>Poorly absorbed.</p>')
    found = table(page(client, drug))
    assert found.index('Absorption') < found.index('Plasma Half Life(t 1/2)')


def test_an_admin_row_without_the_new_columns_still_shows_its_finding(client, drug):
    drug.add(2, 'Distribution', notes='<p>An admin row, written before the columns existed.</p>')
    found = table(page(client, drug))
    assert 'An admin row, written before the columns existed.' in found
    assert len(re.findall(r'<tr>', found)) == 1
