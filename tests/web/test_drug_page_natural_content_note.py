"""Decision record 0002, E14.2: the public Drug page shows the Natural contents general note above the natural contents
table (ticket .scratch/drug-rules-e12-e14/issues/03). The note is stored like the Medical uses notes: a notes row with
ref_tableName drug___natural_content, ref_id the Drug's id and context NATURAL CONTENT NOTES.

Runs inside Django (no servers) through the test client, on a throwaway Drug added inside a transaction that is
rolled back afterwards (as test_drug_page_empty_tables.py).
"""
import django
import pytest

django.setup()

from django.db import transaction  # noqa: E402

from legacy import db  # noqa: E402
from test_drug_page_empty_tables import Drug, client, page  # noqa: E402,F401 (client: a fixture)

NOTE = 'Anthraquinones are the signature compounds; their content varies with origin and processing.'


class NoteDrug(Drug):
    NAME = 'E14.2 test Drug'

    def add_general_note(self, heading='General note', notes='<p>%s</p>' % NOTE):
        self.note('drug___natural_content', self.id, 'NATURAL CONTENT NOTES', heading=heading, notes=notes)


@pytest.fixture
def drug():
    with transaction.atomic():
        yield NoteDrug()
        transaction.set_rollback(True)
    assert db.one('SELECT id FROM drug___single_drug WHERE drug_Name = ?', [NoteDrug.NAME]) is None, 'not rolled back'


def test_the_general_note_is_shown_above_the_natural_contents_table(client, drug):
    drug.add_natural_content()
    drug.add_general_note()
    text = page(client, drug)
    assert NOTE in text
    assert '>General note</font>' in text, 'the note keeps its heading'
    assert text.index(NOTE) < text.index('Quercetin'), 'the note comes before the table'
    assert text.index('id="natural"') < text.index(NOTE), 'inside the Natural contents section'


def test_a_drug_with_only_the_general_note_still_shows_the_section(client, drug):
    drug.add_general_note()
    text = page(client, drug)
    assert 'id="natural"' in text and 'href="#natural"' in text
    assert NOTE in text
    assert 'Major Phyto Chemical' not in text, 'no empty table (E14.7)'


def test_without_a_note_the_section_is_as_before(client, drug):
    drug.add_natural_content()
    text = page(client, drug)
    assert 'Quercetin' in text
    assert '>General note</font>' not in text


def test_a_row_note_of_the_same_id_is_not_the_general_note(client, drug):
    """A row's own note (context NATURAL CONTENT) whose ref_id happens to equal the Drug's id is not shown as the
    general note, and the general note is never a row's note."""
    drug.add_natural_content()
    drug.note('drug___natural_content', drug.id, 'NATURAL CONTENT', heading='Row note', notes='<p>row note</p>')
    text = page(client, drug)
    assert 'row note' not in text
