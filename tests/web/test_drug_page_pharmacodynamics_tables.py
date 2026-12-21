"""Decision record 0002, E14.6: on the public Drug page, Site of therapeutic action, Drug interactions and Food
interactions are searchable tables with their own columns (ticket .scratch/drug-rules-e12-e14/issues/04); since
decision record 0003 (ai_research/decisions/0003-context/pharmacodynamics.md) the context document's exact columns.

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
from login import USER_AGENT, log_in  # noqa: E402

NO_IMAGE = '../images/No_Image.png'
NAME = 'E14.6 test Drug'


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
    assert head == ['SLNO', 'Site', 'Compound', 'Effect', 'Evidence']
    assert rows == [['1', 'Liver', 'Purpurin', 'Lowers serum transaminases', 'Hepatology study']]


def test_drug_and_food_interactions_are_tables(client, drug):
    drug.add(6, 'Drug Interactions', 'Warfarin', 'https://www.mskcc.org/x', 'MSKCC About Herbs', '<p>Two reports.</p>',
             phytochemical='Whole drug', mechanism='Inhibits platelet aggregation', severity='Caution')
    drug.add(7, 'Food Interaction', 'Grapefruit juice', phytochemical='Whole drug',
             mechanism='Inhibits intestinal metabolism', severity='Not stated')
    text = page(client, drug)
    head, rows = table_after(text, 'Drug Interactions')
    assert head == ['SLNO', 'Interacting drug', 'Phytochemical involved', 'Mechanism', 'Severity', 'Notes']
    assert rows == [['1', 'Warfarin', 'Whole drug', 'Inhibits platelet aggregation', 'Caution',
                     'Two reports. [ MSKCC About Herbs ]']]
    assert '<a href="https://www.mskcc.org/x" target="_blank">MSKCC About Herbs</a>' in text, 'the reference links'
    head, rows = table_after(text, 'Food Interaction')
    assert head == ['SLNO', 'Food', 'Phytochemical involved', 'Mechanism', 'Severity', 'Notes']
    assert rows == [['1', 'Grapefruit juice', 'Whole drug', 'Inhibits intestinal metabolism', 'Not stated', '']]


def test_an_admin_row_without_columns_still_shows_its_item_and_note(client, drug):
    drug.add(6, 'Drug Interactions', 'Aspirin', notes='<p>Whole drug: may add to bleeding.</p>')
    text = page(client, drug)
    head, rows = table_after(text, 'Drug Interactions')
    assert rows == [['1', 'Aspirin', '', '', '', 'Whole drug: may add to bleeding.']], 'the note is the Notes cell'


def test_other_headings_stay_heading_and_notes(client, drug):
    drug.add(0, 'Mechanism of Action', '', notes='<p>Whole drug: inhibits COX-2.</p>')
    text = page(client, drug)
    assert 'Whole drug: inhibits COX-2.' in text
    assert '>Compound<' not in text and '>Mechanism<' not in text


# ---- decision record 0002, E15.4: Preclinical pharmacological findings, apart from drug interactions (ticket 17) ----

FINDINGS = 'Preclinical Pharmacological Findings'


def test_preclinical_findings_are_a_table_of_their_own(client, drug):
    drug.add(6, 'Drug Interactions', 'Warfarin', phytochemical='Whole drug', mechanism='Inhibits platelet aggregation',
             severity='Moderate')
    drug.add(13, FINDINGS, 'Reduced brain acetylcholinesterase activity', 'https://pmc.ncbi.nlm.nih.gov/articles/PMC2937319/',
             'Indian J Pharmacol 2010, PMID 20871769', '<p>150-600 mg/kg/day orally for 28 days.</p>',
             phytochemical='Almond paste', model='Rats', effect='Improved memory in the elevated plus maze')
    text = page(client, drug)
    head, rows = table_after(text, FINDINGS)
    assert head == ['SLNO', 'Finding', 'Phytochemical or preparation', 'Model', 'Effect', 'Evidence', 'Notes']
    assert rows == [['1', 'Reduced brain acetylcholinesterase activity', 'Almond paste', 'Rats',
                     'Improved memory in the elevated plus maze', 'Indian J Pharmacol 2010, PMID 20871769', '']]
    assert text.index('>Drug Interactions<') < text.index('>%s<' % FINDINGS), 'after the other headings'
    head, rows = table_after(text, 'Drug Interactions')
    assert [r[1] for r in rows] == ['Warfarin'], 'the finding is not an interaction row'


def test_no_findings_no_table(client, drug):
    drug.add(6, 'Drug Interactions', 'Warfarin', phytochemical='Whole drug', mechanism='Inhibits platelet aggregation',
             severity='Moderate')
    text = page(client, drug)
    assert FINDINGS not in text and '>Model<' not in text, 'an empty table is hidden (E14.7)'


def finding_row(drug):
    """A finding added through the Admin's add form (backend_Pharmacodynamics.php)."""
    return db.one('SELECT * FROM drug___pharmacodynamics WHERE single_drug_id = ? AND index_sort = 13', [drug.id])


def test_the_admin_forms_add_and_edit_a_preclinical_finding(client, drug):
    log_in(client, roles=(1,), drug_id=str(drug.id))
    add_form = client.get('/Admin/Drugs/front_end/add_drug.php?id=%d' % drug.id, HTTP_HOST='localhost')
    assert add_form.status_code == 200
    html = add_form.content.decode('utf-8')
    assert '<option value="13" >%s</option>' % FINDINGS in html and 'name="pd_model"' in html
    added = client.post('/Admin/Drugs/back_end/backend_Pharmacodynamics.php', {
        'btn_add_Pharmacodynamics': '', 'main_heading': '13',
        'Sub_heading_experimental_prm': 'Reduced brain acetylcholinesterase activity', 'pd_phytochemical': 'Almond paste',
        'pd_model': 'Rats', 'pd_effect': 'Improved memory', 'pd_mechanism': 'Not a finding column',
        'pd_severity': 'Moderate', 'note_heading': '', 'note_link': '', 'note_link_word': '', 'note_photo_tag': ''},
        HTTP_HOST='localhost')
    assert added.status_code == 302, added.content[:300]
    row = finding_row(drug)
    assert {k: row[k] for k in ('main_heading', 'sub_heading', 'phytochemical', 'model', 'effect', 'mechanism',
                                'severity')} == {
        'main_heading': FINDINGS, 'sub_heading': 'Reduced brain acetylcholinesterase activity',
        'phytochemical': 'Almond paste', 'model': 'Rats', 'effect': 'Improved memory', 'mechanism': None,
        'severity': None}, 'only the finding columns are saved'
    edit_form = client.post('/Admin/Drugs/front_end/ajax_for_editing_notes.php',
                            {'id_of_table_editedmodalEdit_Pharmacodynamics': row['id']}, HTTP_HOST='localhost')
    html = edit_form.content.decode('utf-8')
    assert '<option value="13">%s</option>' % FINDINGS in html
    assert 'name="pd_model" class="form-control" value="Rats"' in html
    note_id = db.one('SELECT id FROM notes WHERE ref_id = ? AND ref_tableName = ?', [row['id'], 'drug___pharmacodynamics'])['id']
    saved = client.post('/Admin/Drugs/back_end/backend_Pharmacodynamics.php', {
        'edit_Pharmacodynamics': '', 'edit_id': row['id'], 'main_heading': '13',
        'Sub_heading_experimental_prm': 'Reduced brain acetylcholinesterase activity', 'pd_phytochemical': 'Almond paste',
        'pd_model': 'Wistar rats', 'pd_effect': 'Improved memory', 'notes_id': note_id, 'note_heading': '',
        'note_link': '', 'note_link_word': '', 'note_photo_tag': '', 'old_note_image': NO_IMAGE,
        'new_note_image': NO_IMAGE}, HTTP_HOST='localhost')
    assert saved.status_code == 302, saved.content[:300]
    assert finding_row(drug)['model'] == 'Wistar rats'
    admin = client.get('/Admin/Drugs/front_end/add_drug.php?id=%d' % drug.id, HTTP_HOST='localhost').content.decode('utf-8')
    start = admin.index('<font color="green">%s</font>' % FINDINGS)
    table = admin[start:admin.index('</table>', start)]
    assert '<b>Model</b>' in table and '<td>Wistar rats</td>' in table, 'the Admin list shows the columns'
