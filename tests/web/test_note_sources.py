"""Ticket 13 (.scratch/drug-rules-e12-e14/issues/13-note-sources-footer.md): the NOTES pop-up ends with a small
footer naming the note's sources, only when it has a valid one: "Source: ..." for one, a collapsed "Sources (N)" list
for more. The first source is the note's link / link_word (where the Admin keeps it); the AI importer stores the
further ones in ai_note_source.

note_sources() is tested on its own; the pop-up through the test client, on throwaway notes added inside a
transaction that is rolled back afterwards (as test_drug_page_empty_tables.py).
"""
import django
import pytest

django.setup()

from django.db import connection, transaction  # noqa: E402
from django.test import Client, override_settings  # noqa: E402

from legacy import db  # noqa: E402
from legacy.notes import note_sources  # noqa: E402
from login import USER_AGENT  # noqa: E402

HEADING = 'Ticket 13 test note'


def src(url, label):
    return {'url': url, 'label': label}


# ---- which sources are shown ----------------------------------------------------------------------

def test_no_link_and_no_extras_is_no_source():
    assert note_sources('', '', []) == []
    assert note_sources(None, None, []) == []


def test_the_link_is_the_first_source():
    assert note_sources('https://a.example/x', 'API', [src('https://b.example/y', 'PMC')]) == [
        src('https://a.example/x', 'API'), src('https://b.example/y', 'PMC')]


def test_blank_and_placeholder_sources_are_dropped():
    for word in ('', '  ', '-', '#', 'n/a', 'N/A', 'na', 'nil', 'None', 'NULL'):
        assert note_sources(word, word, []) == [], repr(word)
    assert note_sources('', '', [src('', ''), src(' ', '-')]) == []


def test_a_url_that_is_not_http_shows_its_label_as_text():
    assert note_sources('www.example.com', 'API Part I Vol 1, p. 23', []) == [src('', 'API Part I Vol 1, p. 23')]
    assert note_sources('javascript:alert(1)', 'Book', []) == [src('', 'Book')]
    assert note_sources('#', '', []) == []


def test_a_link_without_a_label_shows_the_url():
    assert note_sources(' https://a.example/x ', '', []) == [src('https://a.example/x', 'https://a.example/x')]


def test_a_book_label_without_a_url_is_kept():
    assert note_sources('', 'API Part I Vol 1, p. 23', []) == [src('', 'API Part I Vol 1, p. 23')]


def test_duplicates_are_dropped_in_order():
    found = note_sources('https://a.example/x', 'API', [
        src('https://a.example/x', 'API again'), src('', 'Book, p. 3'), src('', 'book, p. 3'),
        src('https://c.example/z', 'C')])
    assert found == [src('https://a.example/x', 'API'), src('', 'Book, p. 3'), src('https://c.example/z', 'C')]


def test_a_link_the_note_text_already_has_is_not_repeated():
    text = '<p>See <a href="https://a.example/x?a=1&amp;b=2" target="_blank">API</a>.</p>'
    assert note_sources('https://a.example/x?a=1&b=2', 'API', [src('https://c.example/z', 'C')], text) == [
        src('https://c.example/z', 'C')]
    assert note_sources('https://a.example/x', 'API', [], "<a href='https://a.example/x'>API</a>") == []
    assert note_sources('https://a.example/x', 'API', [], '<p>https://a.example/x</p>') == [src('https://a.example/x', 'API')]


# ---- the pop-up -------------------------------------------------------------------------------------

@pytest.fixture
def client():
    with override_settings(ALLOWED_HOSTS=['localhost']):
        yield Client(HTTP_USER_AGENT=USER_AGENT)


@pytest.fixture
def notes():
    """add(link, link_word, extras=[(url, label)]) -> the id of a new Drug note; all rolled back afterwards."""
    def add(link='', link_word='', extras=()):
        with connection.cursor() as cursor:
            cursor.execute(db._sql('INSERT INTO notes (heading, notes, link, link_word, photo, photo_tag, ref_tableName,'
                                   ' ref_id, context) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)'),
                           [HEADING, '<p>Grows on hills.</p>', link, link_word, '../images/No_Image.png', '',
                            'drug___single_drug', 0, 'SINGLE DRUG NOTES'])
            note_id = cursor.lastrowid
            for position, (url, label) in enumerate(extras, start=2):
                cursor.execute(db._sql('INSERT INTO ai_note_source (note_id, position, url, label) VALUES (?, ?, ?, ?)'),
                               [note_id, position, url, label])
        return note_id
    with transaction.atomic():
        yield add
        transaction.set_rollback(True)
    assert db.one('SELECT id FROM notes WHERE heading = ?', [HEADING]) is None, 'not rolled back'


def popup(client, note_id, key='note_id_user'):
    response = client.post('/modal_notes_view.php', {key: note_id, 'tableName': 'notes'}, HTTP_HOST='localhost')
    assert response.status_code == 200
    text = response.content.decode('utf-8')
    assert 'Grows on hills.' in text
    return text


def test_a_note_without_a_valid_source_has_no_footer(client, notes):
    for note_id in (notes(), notes('#', '-')):
        text = popup(client, note_id)
        assert 'note-sources' not in text and 'Source' not in text


def test_one_source_is_a_source_line(client, notes):
    text = popup(client, notes('https://a.example/x', 'API'))
    assert 'Source: <a href="https://a.example/x" target="_blank" rel="noopener">API</a>' in text
    assert '<details' not in text
    assert text.index('Grows on hills.') < text.index('Source:'), 'under the note'


def test_a_book_source_is_text(client, notes):
    text = popup(client, notes('', 'API Part I Vol 1, p. 23'))
    assert 'Source: API Part I Vol 1, p. 23' in text


def test_several_sources_are_a_collapsed_list(client, notes):
    text = popup(client, notes('https://a.example/x', 'API', [('https://b.example/y', 'PMC'), ('', 'Book, p. 3')]))
    assert 'Sources (3)</summary>' in text
    assert '<details' in text and '<details open' not in text, 'closed until clicked'
    footer = text[text.index('<details'):text.index('</details>')]
    assert footer.count('<li>') == 3
    assert footer.index('>API</a>') < footer.index('>PMC</a>') < footer.index('Book, p. 3'), 'in order'
    assert 'Source:' not in text


def test_further_sources_without_a_link_still_show(client, notes):
    text = popup(client, notes('', '', [('https://b.example/y', 'PMC')]))
    assert 'Source: <a href="https://b.example/y" target="_blank" rel="noopener">PMC</a>' in text


def test_the_admin_popup_has_the_footer_too(client, notes):
    text = popup(client, notes('https://a.example/x', 'API'), key='note_id')
    assert 'Source: <a href="https://a.example/x"' in text


def test_sources_are_escaped(client, notes):
    text = popup(client, notes('https://a.example/x?a=1&b="2"', '<b>API</b>'))
    assert 'href="https://a.example/x?a=1&amp;b=&#34;2&#34;"' in text
    assert '&lt;b&gt;API&lt;/b&gt;' in text and '<b>API</b>' not in text


def test_other_notes_tables_have_no_further_sources(client, notes):
    """ai_note_source holds Drug notes only: a Formula note with the same id does not read it."""
    note_id = notes('', '', [('https://b.example/y', 'PMC')])
    response = client.post('/modal_notes_view.php', {'note_id_user': note_id, 'tableName': 'for___notes'},
                           HTTP_HOST='localhost')
    assert 'PMC' not in response.content.decode('utf-8')
