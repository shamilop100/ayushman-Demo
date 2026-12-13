"""Tests for the UPI library (ticket 09, decision record 0002, E13): the Unani Pharmacopoeia of India indexed like the
API (tools/ai/drugai/api_index.py, tools/ai/build_api_index.py) and loaded with it (tools/ai/drugai/library.py).
Pages are given as text; only the committed-index tests read ai_research/library."""
import json
import os
import subprocess
import sys

import pytest

from drugai import api_index
from drugai import library as lib

DEMO = os.path.dirname(os.path.dirname(os.path.dirname(os.path.dirname(os.path.abspath(__file__)))))
BUILDER = os.path.join(DEMO, 'tools', 'ai', 'build_api_index.py')


# --- the UPI page layout ---------------------------------------------------------------------------------------------

def upi_pages():
    return [
        'v\nCONTENTS\nMONOGRAPHS\n1. Aak 3\n2. Heel Khurd 5\n3. Sumbul-ut-Teeb 7\n',   # PDF 1: contents
        '1\nMONOGRAPHS\n',                                                               # PDF 2: divider
        '3\nAAK\nDrug Aak (Madar) consists of dried leaves of Calotropis procera (Ait). R. Br. of Asclepiadaceae\n'
        'family.\nOTHER NAMES:\nArabic : Ushr\n',                                         # PDF 3: printed p. 3
        '4\nIDENTITY, PURITY AND STRENGTH:\nTotal Ash : Not more than 21 per cent\n',
        '5\nHEEL KHURD\nDrug Heel Khurd consists seeds of dried fruits of Elettaria Cardamomum (Linn.) Maton\n',
        '6\nDESCRIPTION :\nmore\n',
        '7\nSUMBUL-UT-TEEB\nOTHER NAMES:\nArabic : Sumbul-ut-teeb\n',                     # the book prints no opening
        '8\nIDENTITY, PURITY AND STRENGTH:\n',
        '9\n',
        '10\nAPPENDICES\n',
    ]


def test_upi_monographs_take_number_and_name_from_the_contents_and_end_before_the_appendices():
    assert api_index.monographs('upi-1-1', upi_pages(), 'upi') == [
        {'number': 1, 'name': 'Aak', 'scientific_name': 'Calotropis procera', 'synonyms': [],
         'volume': 'upi-1-1', 'pages': [3, 4]},
        # "consists seeds of" is an opening too; a capitalised epithet is written in lower case
        {'number': 2, 'name': 'Heel Khurd', 'scientific_name': 'Elettaria cardamomum', 'synonyms': [],
         'volume': 'upi-1-1', 'pages': [5, 6]},
        # no opening sentence: found by its OTHER NAMES, no botanical name (an override gives it)
        {'number': 3, 'name': 'Sumbul-ut-Teeb', 'scientific_name': '', 'synonyms': [],
         'volume': 'upi-1-1', 'pages': [7, 9]},
    ]


def test_upi_heading_without_a_contents_entry_is_numbered_in_order():
    pages = upi_pages()
    pages[0] = 'v\nCONTENTS\n'
    found = api_index.monographs('upi-1-1', pages, 'upi')
    assert [(m['number'], m['name']) for m in found] == [(1, 'Aak'), (2, 'Heel Khurd'), (3, 'Sumbul-Ut-Teeb')]


def test_a_scanned_volume_has_no_monographs_from_text():
    assert api_index.monographs('upi-1-2', upi_pages(), 'scanned') == []


def test_api_openings_the_book_also_uses():
    front = ['Contents\n'] * 8
    pages = front + [
        '3. Ankolaha (Lf)\nAnkolah consist of dried leaf of Alangium salviifolium (Linn. f.) Wang. syn. A. lamarckii Thw.\n',
        '74. Rumimastagi (Resin)\nRumimastagi is a resin obtained from Pistacia lentiscus Linn. (Fam. Anacardiaceae)\n',
        '30. Mayyaku (Gall.)\nMayakku consists of dried galls found on Quercus infectoria Olivo (Fam. Fagaceae)\n',
        '48. Methika (Sd.)\nMethika consists of seeds of Trigonella foenum-graecum Linn.\n',
        'APPENDIX 1\n',
    ]
    found = api_index.monographs('api-1-5', pages)
    assert [(m['scientific_name'], m['synonyms']) for m in found] == [
        ('Alangium salviifolium', ['Alangium lamarckii']),   # lower-case "syn.", abbreviated genus
        ('Pistacia lentiscus', []),
        ('Quercus infectoria', []),
        ('Trigonella foenum-graecum', []),
    ]


# --- hand-entered monographs (a scanned volume) ----------------------------------------------------------------------

BADAM = {'number': 9, 'name': 'Badam Shireen (Seed)', 'scientific_name': 'Prunus amygdalus',
         'synonyms': ['Prunus communis', 'Prunus dulcis'], 'volume': 'upi-1-2', 'pages': [53, 54],
         'note': 'Prunus dulcis is the accepted name'}


def test_by_hand_entries_are_kept_with_their_note():
    found, errors = api_index.by_hand([BADAM], ['upi-1-2'])
    assert errors == []
    assert found == [BADAM]


def test_by_hand_entries_need_every_field_and_a_known_volume():
    no_pages = {k: v for k, v in BADAM.items() if k != 'pages'}
    found, errors = api_index.by_hand([no_pages, dict(BADAM, volume='upi-1-9')], ['upi-1-2'])
    assert found == []
    assert len(errors) == 2


def test_builder_takes_a_scanned_volume_from_by_hand(tmp_path):
    (tmp_path / 'scan.pdf').write_bytes(b'not read: the volume is scanned')
    index = tmp_path / 'index.json'
    index.write_text(json.dumps({
        'volumes': [{'id': 'upi-1-2', 'label': 'Unani Pharmacopoeia of India, Part I, Vol. II', 'file': 'scan.pdf',
                     'format': 'scanned'}],
        'overrides': [], 'by_hand': [BADAM], 'monographs': []}), encoding='utf-8')
    p = subprocess.run([sys.executable, BUILDER, '--index', str(index)], capture_output=True, text=True)
    assert p.returncode == 0, p.stderr
    assert json.loads(index.read_text(encoding='utf-8'))['monographs'] == [BADAM]
    assert lib.monograph_pages('Prunus dulcis', 'upi-1-2', lib.load(str(index))) == [53, 54]


def test_builder_refuses_an_unknown_format(tmp_path):
    (tmp_path / 'v.pdf').write_bytes(b'x')
    index = tmp_path / 'index.json'
    index.write_text(json.dumps({'volumes': [{'id': 'v', 'label': 'L', 'file': 'v.pdf', 'format': 'siddha'}],
                                 'monographs': []}), encoding='utf-8')
    p = subprocess.run([sys.executable, BUILDER, '--index', str(index), '--check'], capture_output=True, text=True)
    assert p.returncode == 1
    assert 'format must be api, upi or scanned' in p.stderr


# --- the loader: the API and the UPI as one library ------------------------------------------------------------------

def write_index(directory, volume_id, label, monographs):
    os.makedirs(str(directory), exist_ok=True)
    path = os.path.join(str(directory), 'index.json')
    with open(path, 'w', encoding='utf-8') as f:
        json.dump({'volumes': [{'id': volume_id, 'label': label, 'file': volume_id + '.pdf'}],
                   'monographs': monographs}, f)
    return path


@pytest.fixture
def two_books(tmp_path, monkeypatch):
    api = write_index(tmp_path / 'api', 'api-1-1', 'Ayurvedic Pharmacopoeia of India, Part I, Vol. I', [
        {'scientific_name': 'Withania somnifera', 'name': 'Asvagandha (Rt.)', 'volume': 'api-1-1', 'pages': [20, 21]}])
    upi = write_index(tmp_path / 'upi', 'upi-1-1', 'Unani Pharmacopoeia of India, Part I, Vol. I', [
        {'scientific_name': 'Withania somnifera', 'name': 'Asgand', 'volume': 'upi-1-1', 'pages': [36, 37]},
        {'scientific_name': 'Prunus amygdalus', 'synonyms': ['Prunus dulcis'], 'name': 'Badam Shireen',
         'volume': 'upi-1-1', 'pages': [53, 54]}])
    monkeypatch.setattr(lib, 'default_path', lambda: api)
    monkeypatch.setattr(lib, 'upi_path', lambda: upi)
    monkeypatch.setattr(lib, 'formulary_path', lambda: str(tmp_path / 'no-afi' / 'index.json'))
    monkeypatch.setattr(lib, 'flora_path', lambda: str(tmp_path / 'no-flora' / 'index.json'))
    return tmp_path


def test_the_default_library_holds_the_upi_after_the_api(two_books):
    library = lib.load()
    assert list(library['volumes']) == ['api-1-1', 'upi-1-1']
    assert [m['volume'] for m in library['monographs']] == ['api-1-1', 'upi-1-1', 'upi-1-1']
    # API first: the first monograph of a Drug both books have is the API's
    first = next(m for m in library['monographs'] if lib.monograph_is_for(m, 'Withania somnifera'))
    assert first['volume'] == 'api-1-1'


def test_a_drug_the_api_lacks_is_found_in_the_upi_and_read_from_its_folder(two_books):
    library = lib.load()
    assert [m['volume'] for m in library['monographs'] if lib.monograph_is_for(m, 'Prunus dulcis')] == ['upi-1-1']
    source = {'url': '', 'label': 'Unani Pharmacopoeia of India, Part I, Vol. I, p. 17', 'page': 53, 'library': 'upi-1-1'}
    local = lib.annotate(source, 'Prunus dulcis', library)['local']
    assert local['file'].endswith('/upi/upi-1-1.pdf')
    assert local['page'] == 53
    assert local['monograph_pages'] == [53, 54]


def test_a_upi_volume_counts_as_a_library_source(two_books):
    from drugai.clean import allowlist_load
    assert 'upi-1-1' in allowlist_load(None, lib.load())['library_volumes']


def test_an_explicit_index_is_loaded_alone(two_books):
    assert list(lib.load(lib.upi_path())['volumes']) == ['upi-1-1']


def test_a_volume_id_in_both_indexes_is_refused(two_books, monkeypatch):
    clash = write_index(two_books / 'clash', 'api-1-1', 'L', [])
    monkeypatch.setattr(lib, 'upi_path', lambda: clash)
    with pytest.raises(lib.LibraryError, match='already in the library: api-1-1'):
        lib.load()


def test_without_a_upi_index_the_library_is_the_api(two_books, monkeypatch):
    monkeypatch.setattr(lib, 'upi_path', lambda: str(two_books / 'none' / 'index.json'))
    assert list(lib.load()['volumes']) == ['api-1-1']


# --- the committed indexes -------------------------------------------------------------------------------------------

def committed(*parts):
    path = os.path.join(DEMO, 'ai_research', 'library', *parts)
    with open(path, encoding='utf-8', newline='') as f:
        return path, f.read()


def test_committed_upi_index_is_in_the_format_the_builder_writes():
    _, text = committed('upi', 'index.json')
    assert api_index.dumps(json.loads(text)) == text


def test_almond_is_in_the_upi_and_not_in_the_api():
    """Ticket 09: Almond (Prunus dulcis) has no API monograph; the UPI Vol. II has Badam Shireen (sweet almond)."""
    library = lib.load()
    hits = [(m['volume'], m['pages']) for m in library['monographs'] if lib.monograph_is_for(m, 'Prunus dulcis')]
    assert hits == [('upi-1-2', [53, 54])]


def test_committed_library_has_every_volume_of_both_books():
    library = lib.load()
    for vid in ('api-1-1', 'api-1-2', 'api-1-3', 'api-1-4', 'api-1-5', 'upi-1-1', 'upi-1-2'):
        assert vid in library['volumes']
    counts = {}
    for m in library['monographs']:
        counts[m['volume']] = counts.get(m['volume'], 0) + 1
    # as the books' contents list them
    assert counts == {'api-1-1': 80, 'api-1-2': 78, 'api-1-3': 100, 'api-1-4': 68, 'api-1-5': 92,
                      'upi-1-1': 45, 'upi-1-2': 50}
