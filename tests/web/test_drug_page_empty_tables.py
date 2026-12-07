"""Decision record 0002, E14.7: the public Drug page hides any section heading or table with no rows, in every
section (ticket .scratch/drug-rules-e12-e14/issues/02).

Runs inside Django (no servers) through the test client. Each test adds a throwaway Drug to the demo database inside
a transaction that is rolled back afterwards, so the database is left as it was.
"""
import django
import pytest

django.setup()

from django.db import connection, transaction  # noqa: E402
from django.test import Client, override_settings  # noqa: E402

from legacy import db  # noqa: E402
from parity import SESSION_ID, USER_AGENT, php_session_file  # noqa: E402

NO_IMAGE = '../images/No_Image.png'


@pytest.fixture
def client(tmp_path):
    php_session_file(tmp_path, roles=(2,))
    with override_settings(ALLOWED_HOSTS=['localhost'], PHP_SESSION_DIR=str(tmp_path)):
        c = Client(HTTP_USER_AGENT=USER_AGENT)
        c.cookies['PHPSESSID'] = SESSION_ID
        yield c


class Drug:
    """A visible Drug added for one test; ``add_*`` put rows in its sections."""

    NAME = 'E14.7 test Drug'

    def __init__(self, strength=''):
        self.id = self._insert('INSERT INTO drug___single_drug (drug_Name, icon_Image, origin, family_Name, image_tag,'
                               ' strength, demo_hidden) VALUES (?, ?, ?, ?, ?, ?, 0)',
                               [self.NAME, NO_IMAGE, 'Plant', '', '', strength])

    @staticmethod
    def _insert(query, params):
        with connection.cursor() as cursor:
            cursor.execute(db._sql(query), params)
            return cursor.lastrowid

    def note(self, table, ref_id, context, heading='', notes=''):
        self._insert('INSERT INTO notes (heading, notes, link, link_word, photo, photo_tag, ref_tableName, ref_id,'
                     ' context) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)',
                     [heading, notes, '', '', NO_IMAGE, '', table, ref_id, context])

    def add_lab_value(self, with_note=True):
        row = self._insert('INSERT INTO drug___lab_values (single_drug_id, type, part_used, test_for, test_name,'
                           ' refrence_value, index_sort) VALUES (?, ?, ?, ?, ?, ?, ?)',
                           [self.id, 'Physical Test', 'Seed', 'Moisture', 'Loss on drying', 'Not more than 8%', 0])
        if with_note:
            self.note('drug___lab_values', row, 'LAB VALUES')

    def add_natural_content(self, with_note=True):
        row = self._insert('INSERT INTO drug___natural_content (single_drug_id, type, category, sub_category,'
                           ' phyto_chemical, parts_used, range_of_value) VALUES (?, ?, ?, ?, ?, ?, ?)',
                           [self.id, 1, 'Flavonoids', '', 'Quercetin', 'Seed', '1%'])
        if with_note:
            self.note('drug___natural_content', row, 'NATURAL CONTENT')

    def add_medical_use(self, part_id):
        self._insert('INSERT INTO drug___medical_uses (single_drug_id, medical_use_Type, type, diseases,'
                     ' disease_condition, part_used_id, ROA, dosage_form, dosage, referene)'
                     ' VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)',
                     [self.id, 0, 1, 'Cough', '', part_id, 'Oral', 'Powder', '3 g', 'API'])

    def add_pharmacology(self, table, context, index_sort, main_heading='Drug interactions', sub_heading='Warfarin'):
        row = self._insert('INSERT INTO %s (single_drug_id, main_heading, index_sort, sub_heading)'
                           ' VALUES (?, ?, ?, ?)' % table, [self.id, main_heading, index_sort, sub_heading])
        self.note(table, row, context)

    def add_pharmacodynamics(self, index_sort):
        self.add_pharmacology('drug___pharmacodynamics', 'PHARMACODYNAMICS', index_sort)

    def add_pharmacovigilance(self, index_sort):
        self.add_pharmacology('drug___pharmacovigilance', 'PHARMACOVIGILANCE', index_sort, 'Side effects', 'Nausea')

    def add_name(self, language, name):
        self._insert('INSERT INTO drug___single_drug_names (drug_id, language, name) VALUES (?, ?, ?)',
                     [self.id, language, name])


def added_drug(**fields):
    with transaction.atomic():
        yield Drug(**fields)
        transaction.set_rollback(True)
    assert db.one('SELECT id FROM drug___single_drug WHERE drug_Name = ?', [Drug.NAME]) is None, 'not rolled back'


@pytest.fixture
def drug():
    yield from added_drug()


@pytest.fixture
def strong_drug():
    yield from added_drug(strength='Standardised to 2% quercetin')


def page(client, drug):
    response = client.get('/User/Drugs/front_end/drugs.php?id=%d' % drug.id, HTTP_HOST='localhost')
    assert response.status_code == 200
    return response.content.decode('utf-8')


STRENGTH = '<b>Strength</b> :'
NAMES_TABLE = '<table class="table" width="100%" cellspacing="0">'


def assert_section_hidden(text, anchor, title):
    assert 'id="%s"' % anchor not in text, title
    assert 'href="#%s"' % anchor not in text, title
    assert '>%s</font>' % title not in text, title


def assert_no_stray_table_end(text):
    """Every </table> closes a table that was opened (an empty group printed only its end tags)."""
    assert text.count('</table>') == text.count('<table'), 'a table end with no table'


def test_a_drug_with_no_lab_values_formulations_or_legal_status_shows_none_of_them(client, drug):
    text = page(client, drug)
    assert_section_hidden(text, 'heavy', 'Lab Values')
    assert_section_hidden(text, 'important', 'Important Formulations')
    assert_section_hidden(text, 'schedule', 'Legal Status')
    assert_no_stray_table_end(text)


def test_lab_values_whose_rows_cannot_be_shown_are_hidden(client, drug):
    drug.add_lab_value(with_note=False)   # the section shows only rows with their LAB VALUES note
    text = page(client, drug)
    assert_section_hidden(text, 'heavy', 'Lab Values')
    assert_no_stray_table_end(text)


def test_natural_contents_whose_rows_cannot_be_shown_are_hidden(client, drug):
    drug.add_natural_content(with_note=False)
    text = page(client, drug)
    assert_section_hidden(text, 'natural', 'Natural Contents')
    assert STRENGTH not in text


def test_a_blank_strength_line_is_hidden(client, drug):
    drug.add_natural_content()
    text = page(client, drug)
    assert '>Natural Contents</font>' in text and 'Quercetin' in text
    assert STRENGTH not in text


def test_a_strength_is_shown(client, strong_drug):
    strong_drug.add_natural_content()
    text = page(client, strong_drug)
    assert STRENGTH in text and 'Standardised to 2% quercetin' in text


def test_medical_uses_whose_rows_cannot_be_shown_are_hidden(client, drug):
    drug.add_medical_use(part_id=2 ** 31 - 1)   # no such part: the section's join drops the row
    text = page(client, drug)
    assert_section_hidden(text, 'medical', 'Medical Uses')


def test_medical_uses_with_notes_but_no_table_rows_shows_only_the_notes(client, drug):
    drug.add_medical_use(part_id=2 ** 31 - 1)
    drug.note('drug___medical_uses', drug.id, 'MEDICAL USES NOTES', heading='Evidence', notes='E14.3 summary')
    text = page(client, drug)
    assert 'id="medical"' in text and 'href="#medical"' in text
    assert '>Medical Uses Notes</font>' in text and 'E14.3 summary' in text
    assert '>Medical Uses</font>' not in text


def test_pharmacodynamics_with_no_shown_heading_is_hidden(client, drug):
    drug.add_pharmacodynamics(index_sort=13)   # the section shows index_sort 0-12 only
    text = page(client, drug)
    assert_section_hidden(text, 'dynamics', 'Pharmacodynamics')


def test_pharmacovigilance_with_no_shown_heading_is_hidden(client, drug):
    drug.add_pharmacovigilance(index_sort=10)   # the section shows index_sort 0-9 only
    text = page(client, drug)
    assert_section_hidden(text, 'vigilance', 'Pharmacovigilance')


def test_a_name_language_with_only_blank_names_is_hidden(client, drug):
    drug.add_name(0, 'Badam')
    drug.add_name(3, '')
    text = page(client, drug)
    assert NAMES_TABLE in text and 'Common Names' in text
    assert 'Hindi Names' not in text


def test_a_drug_with_no_names_has_no_names_table(client, drug):
    drug.add_name(3, '')
    text = page(client, drug)
    assert NAMES_TABLE not in text


def test_sections_with_rows_still_show(client, drug):
    drug.add_lab_value()
    drug.add_natural_content()
    drug.add_pharmacodynamics(index_sort=6)
    drug.add_pharmacovigilance(index_sort=0)
    text = page(client, drug)
    for anchor, title, row in [('heavy', 'Lab Values', 'Loss on drying'), ('natural', 'Natural Contents', 'Quercetin'),
                               ('dynamics', 'Pharmacodynamics', 'Warfarin'),
                               ('vigilance', 'Pharmacovigilance', 'Nausea')]:
        assert 'id="%s"' % anchor in text and 'href="#%s"' % anchor in text, title
        assert '>%s</font>' % title in text, title
        assert row in text, title
    assert_no_stray_table_end(text)

