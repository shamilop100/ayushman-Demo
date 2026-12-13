"""Tests for the Ayurvedic Formulary of India library (ticket 10, decision record 0002, E13): the index builder
(tools/ai/drugai/afi_index.py, tools/ai/build_afi_index.py), the loader and the "formulations containing this Drug"
lookup (tools/ai/drugai/library.py, tools/ai/afi_formulations.py). The builder is tested on page text, no PDF needed;
the committed index is tested for what the researcher relies on."""
import json
import os
import subprocess
import sys

import pytest

from drugai import afi_index
from drugai import library as lib

DEMO = os.path.dirname(os.path.dirname(os.path.dirname(os.path.dirname(os.path.abspath(__file__)))))

ABBREVIATIONS = 'Abbreviations for Parts of Plants\n1 (Fr. ) Fruit\n2 (P. ) Pericarp\n3 (Rt. ) Root\n4 (Rz. ) Rhizome\n5 (Dr.Fr. ) Dry Fruit\n'

# the e-book's legacy font: ¡ = ā, ¢ = ī, ¤ = ṛ, · = ḍ, ´ = ṅ, À = ṣ, ¿ = ś; capitals Ë = Ā, â = Ṣ, Ù = Ṭ
PAGES = [
    ABBREVIATIONS,
    '1. ASAVA AND ARISHTA\n1.  ËSAVA  AND ARIâÙA\nDefinition\nËsavas are preparations ...\n2',
    '1 ABHAYËRIâTA BhaiÀajyaratn¡val¢, Ar¿orog¡dhik¡ra\n105-110\n2 MUSTAKËRIâÙA BhaiÀajyaratn¡val¢\n108-111\n3',
    '  1 :  1  ABHAYËRIâÙA \n(BhaiÀajyaratn¡val¢, Ar¿orog¡dhik¡ra: 105-110) \n \n¨ÉvÉÖEò¨É verse\n'
    ' 1. Abhay¡ (Har¢tak¢)           (P.)               4.800 kg\n'
    '2. M¤dv¢k¡ (Dr¡kÀ¡)              (Dr.Fr.)  2.400 kg\n'
    '3. Vi·a´ga                              (Fr.)              480 g\n'
    '4. Water for decoction         49.152 l\n'
    'reduced to                       12.288 l\n'
    ' \nDose \n 48 g \nImportant Therapeutic Uses \nT¤À¸¡ (Thirst) \n  \n'
    ' 1 :  2  MUSTAKËRIâÙA \n(BhaiÀajyaratn¡val¢, Agnim¡dy¡dirog¡dhik¡ra: 108-111) \n \nverse\n'
    ' 1. Mustaka                         (Rz.)  9.600 kg\n'
    '2. Abhay¡ (Har¢tak¢)           (P.)   2.400 kg\n4',
    '3. Vi·a´ga   (Fr.)  480 g\n'
    'Important Therapeutic Uses \nAgnim¡ndya (Digestive impairment) \n5',
    '14. SATTVA\n14.  SATTVA\nDefinition\nSattva is water extractable solid.\n1 GUÚÍCÌ SATTVA Yogaratn¡kara 14 :  1  \n6',
    'GUÚÍCÌ SATTVA \n(Yogaratn¡kara, R¡jayakÀm¡cikits¡: Page 328) \n \nverse\n'
    ' 1. Gu·£c¢                               (St.)  1 Part\n2. Water                                21 Parts \n'
    '  Special Method of Preparation \n Mature Gu·£c¢ ... \nDose \n 1 g \nImportant Therapeutic Uses \nKÀaya \n7',
]

API_MONOGRAPHS = [
    {'number': 1, 'name': 'Haritaki (Fr.)', 'scientific_name': 'Terminalia chebula', 'synonyms': [], 'volume': 'api-1-1', 'pages': [1, 2]},
    {'number': 2, 'name': 'Musta (Rz.)', 'scientific_name': 'Cyperus rotundus', 'synonyms': [], 'volume': 'api-1-1', 'pages': [3, 4]},
    {'number': 3, 'name': 'Amalaki (Fr.)', 'scientific_name': 'Emblica officinalis', 'synonyms': ['Phyllanthus emblica'],
     'volume': 'api-1-1', 'pages': [5, 6]},
]


def parsed():
    return afi_index.formulations(PAGES)


# --- the index builder ---------------------------------------------------------------------------------------------

def test_names_are_decoded_and_keyed_by_plain_spelling():
    assert afi_index.decode('Vi·a´ga M¤dv¢k¡ Su¸¶h¢ Ar¿orog¡') == 'Viḍaṅga Mṛdvīkā Suṇṭhī Arśorogā'
    assert afi_index.key('Su¸¶h¢') == afi_index.key('Śuṇṭhī') == afi_index.key('Shunthi') == 'sunthi'
    assert afi_index.key('Aśvagandhā') == afi_index.key('Ashwagandha') == afi_index.key('Aswagandha')


def test_formulations_with_numbers_names_references_and_pages():
    found = parsed()
    assert [(f['number'], f['name']) for f in found] == [
        ('1:1', 'Abhayāriṣṭa'), ('1:2', 'Mustakāriṣṭa'), ('14:1', 'Guḍūcī Sattva')]
    first = found[0]
    assert first['reference'] == 'Bhaiṣajyaratnāvalī, Arśorogādhikāra: 105-110'
    assert first['pages'] == [4, 4]
    assert found[1]['pages'] == [4, 5]   # an entry can run onto the next page


def test_a_sections_first_formulation_can_have_no_printed_number():
    sattva = parsed()[2]
    assert sattva['number'] == '14:1'   # the number of the section, and the first one in it
    assert sattva['reference'] == 'Yogaratnākara, Rājayakṣmācikitsā: Page 328'
    assert [i['name'] for i in sattva['ingredients']] == ['Guḍūcī', 'Water']


def test_the_list_of_a_sections_formulations_is_not_a_formulation():
    assert len(parsed()) == 3   # pages 2, 3 and 6 (the section intros and their lists) add nothing


def test_ingredients_with_common_name_part_amount_and_page():
    first, second = parsed()[0], parsed()[1]
    assert first['ingredients'][:3] == [
        {'name': 'Abhayā', 'also': ['Harītakī'], 'part': 'P.', 'amount': '4.800 kg', 'page': 4, 'named_after': True},
        {'name': 'Mṛdvīkā', 'also': ['Drākṣā'], 'part': 'Dr.Fr.', 'amount': '2.400 kg', 'page': 4,
         'named_after': False},
        {'name': 'Viḍaṅga', 'also': [], 'part': 'Fr.', 'amount': '480 g', 'page': 4, 'named_after': False},
    ]
    # a line that wraps keeps its amount; the list stops at "Dose"
    assert first['ingredients'][3]['name'] == 'Water for decoction'
    assert first['ingredients'][3]['amount'] == '49.152 l reduced to 12.288 l'
    assert len(first['ingredients']) == 4
    # the ingredient is printed on the page it is on, not the page the entry starts on
    assert [(i['name'], i['page']) for i in second['ingredients']] == [('Mustaka', 4), ('Abhayā', 4), ('Viḍaṅga', 5)]


def test_an_ingredient_is_named_after_when_the_formulation_is_named_after_it():
    first, second = parsed()[0], parsed()[1]
    assert [i['name'] for i in first['ingredients'] if i['named_after']] == ['Abhayā']        # Abhayāriṣṭa
    assert [i['name'] for i in second['ingredients'] if i['named_after']] == ['Mustaka']      # Mustakāriṣṭa


def test_prakshepa_ingredients_are_listed_after_the_numbered_ones():
    text = ('x 1 :  1  TEST CÍRÛA \n(Source: 1) \n 1. Nimba (St.Bk.)  1 Part\n'
            'Prak¿epa dravya: Gu·a, Ka¸¡ (Pippal¢), Saindhava\nDose\n 1 g\nImportant Therapeutic Uses\n x\n')
    found = afi_index.formulations([ABBREVIATIONS, text.replace('x 1 :', ' 1 :')])
    names = [(i['name'], i['amount']) for i in found[0]['ingredients']]
    assert names[0][0] == 'Nimba'
    assert ('Kaṇā', 'Prakṣepa dravya') in names and ('Guḍa', 'Prakṣepa dravya') in names


def test_botanical_names_come_from_the_names_list_then_the_pharmacopoeia_heading():
    found = afi_index.scientific_names(parsed(), [{'ingredient': 'Mṛdvīkā', 'scientific_name': 'Vitis vinifera'}], API_MONOGRAPHS)
    by_name = {i['name']: i['scientific_name'] for i in found[0]['ingredients']}
    assert by_name == {'Abhayā': 'Terminalia chebula',   # not the heading "Abhaya": the common name Harītakī is the API's "Haritaki"
                       'Mṛdvīkā': 'Vitis vinifera', 'Viḍaṅga': '', 'Water for decoction': ''}
    assert {i['name']: i['scientific_name'] for i in found[1]['ingredients']}['Mustaka'] == ''   # the API says "Musta", not "Mustaka"


def test_problems_list_formulations_without_ingredients_or_with_a_repeated_number():
    items = [{'number': '1:1', 'name': 'A', 'reference': 'r', 'ingredients': []},
             {'number': '1:1', 'name': 'B', 'reference': '', 'ingredients': [{'name': 'x'}]}]
    assert afi_index.problems(items) == [
        '1:1 A: no ingredients found',
        '1:1 B: no classical reference found',
        '1:1 B: number printed twice in the book (also A)',
    ]


def test_file_format():
    index = {'volumes': [{'id': 'v'}], 'formulations': [{'number': '1:1', 'ingredients': [{'name': 'a', 'also': ['b']}]}]}
    text = afi_index.dumps(index)
    assert text == ('{\n  "volumes": [\n    {"id": "v"}\n  ],\n  "formulations": [\n    {\n      "number": "1:1",\n'
                    '      "ingredients": [\n        {"name": "a", "also": ["b"]}\n      ]\n    }\n  ]\n}\n')


# --- the loader and the lookup ---------------------------------------------------------------------------------------

def formulary():
    found = afi_index.scientific_names(parsed(), [], API_MONOGRAPHS)
    for f in found:
        f['volume'] = 'afi-1-a'
    return {'volumes': {'afi-1-a': {'id': 'afi-1-a', 'label': 'Ayurvedic Formulary of India, Part I', 'file': 'x.pdf', 'path': '/x.pdf'}},
            'formulations': found, 'names': []}


def api():
    return {'volumes': {}, 'monographs': API_MONOGRAPHS}


def test_formulations_are_found_by_scientific_name_named_after_first():
    hits = lib.formulations_containing('Terminalia chebula', formulary(), api())
    # Abhayāriṣṭa is named after Abhayā; Mustakāriṣṭa contains it
    assert [(h['number'], h['named_after']) for h in hits] == [('1:1', True), ('1:2', False)]
    assert hits[0]['volume'] == 'afi-1-a' and hits[0]['page'] == 4 and hits[0]['ingredient'] == 'Abhayā'


def test_formulations_are_found_by_sanskrit_or_common_name_in_any_spelling():
    for name in ('Haritaki', 'Harītakī', 'Abhaya', 'Abhayā'):
        assert [h['number'] for h in lib.formulations_containing(name, formulary())] == ['1:1', '1:2'], name


def test_the_pharmacopoeia_adds_the_drugs_synonyms_and_sanskrit_heading():
    # the AFI prints no Latin names: "Mustaka" is a formulation's name for Musta; the API's heading "Musta" does not
    # match it, but the AFI prints "Mustā" in Mustākaraṅjādi-type entries and the key of the API heading finds them
    f = formulary()
    f['formulations'][1]['ingredients'].append({'name': 'Mustā', 'also': [], 'part': 'Rz.', 'amount': '1 Part', 'page': 5,
                                                'scientific_name': '', 'named_after': False})
    assert [h['number'] for h in lib.formulations_containing('Cyperus rotundus', f, api())] == ['1:2']
    assert lib.formulations_containing('Cyperus rotundus', f) == []   # without the pharmacopoeia, nothing names it
    # a botanical name the AFI's ingredient is filed under by another spelling
    g = formulary()
    g['formulations'][0]['ingredients'].append({'name': 'Dhātrī', 'also': ['Āmalakī'], 'part': 'P.', 'amount': '1 Part',
                                                'page': 4, 'scientific_name': 'Emblica officinalis',
                                                'named_after': False})
    assert [h['number'] for h in lib.formulations_containing('Phyllanthus emblica', g, api())] == ['1:1']


def test_a_formulation_counts_once_and_a_drug_in_none_has_none():
    f = formulary()
    f['formulations'][0]['ingredients'].append(dict(f['formulations'][0]['ingredients'][0]))
    assert len(lib.formulations_containing('Haritaki', f)) == 2   # 1:1 once, 1:2 once
    assert lib.formulations_containing('Prunus dulcis', f, api()) == []


def test_loader_checks_the_index(tmp_path):
    def write(data):
        p = tmp_path / 'index.json'
        p.write_text(json.dumps(data), encoding='utf-8')
        return str(p)
    good_volume = {'id': 'afi-1-a', 'label': 'L', 'file': 'a.pdf'}
    good = {'number': '1:1', 'name': 'N', 'volume': 'afi-1-a', 'pages': [1, 2],
            'ingredients': [{'name': 'x', 'page': 1}]}
    loaded = lib.load_formulary(write({'volumes': [good_volume], 'formulations': [good]}))
    assert loaded['volumes']['afi-1-a']['path'].endswith('/a.pdf')
    for bad in ({'volumes': [good_volume]},
                {'volumes': [{'id': 'v', 'label': 'L'}], 'formulations': []},
                {'volumes': [dict(good_volume, file='../a.pdf')], 'formulations': []},
                {'volumes': [good_volume], 'formulations': [dict(good, volume='other')]},
                {'volumes': [good_volume], 'formulations': [dict(good, pages=[1])]},
                {'volumes': [good_volume], 'formulations': [dict(good, ingredients=[{'name': 'x'}])]}):
        with pytest.raises(lib.LibraryError):
            lib.load_formulary(write(bad))


def test_the_afi_volume_is_citable_like_a_pharmacopoeia_volume():
    assert 'afi-1-a' in lib.load()['volumes']   # the gate (clean.allowlist_load) and list_claims take it from here
    source = lib.annotate({'url': '', 'label': 'Ayurvedic Formulary of India, Part I, p. 81', 'page': 81, 'library': 'afi-1-a'},
                          'Cyperus rotundus', lib.load())
    assert source['local']['file'].endswith('afi-part-i_part_a_formulations1.pdf') and source['local']['page'] == 81


# --- the committed index (what the researcher relies on) -------------------------------------------------------------

def test_committed_index_is_in_the_format_the_builder_writes():
    with open(lib.formulary_path(), encoding='utf-8', newline='') as f:
        text = f.read()
    assert afi_index.dumps(json.loads(text)) == text


def test_committed_index_holds_the_books_444_formulations_with_ingredients_and_pages():
    f = lib.load_formulary()
    assert len(f['formulations']) == 444
    assert all(x['ingredients'] and x['reference'] for x in f['formulations'])
    assert all(1 <= x['pages'][0] <= x['pages'][1] <= 756 for x in f['formulations'])


def test_committed_index_finds_a_herb_by_latin_and_by_sanskrit_name():
    f, a = lib.load_formulary(), lib.load()
    by_latin = lib.formulations_containing('Cyperus rotundus', f, a)
    by_sanskrit = lib.formulations_containing('Mustaka', f)
    first = by_latin[0]
    assert (first['number'], first['name'], first['named_after'], first['page']) == ('1:26', 'Mustakāriṣṭa', True, 81)
    assert first['number'] in [h['number'] for h in by_sanskrit]
    assert lib.formulations_containing('Prunus dulcis', f, a) == []   # the book has no Almond (ticket 10 comment)


# --- the lookup script ---------------------------------------------------------------------------------------------------

def run_lookup(*args):
    return subprocess.run([sys.executable, os.path.join(DEMO, 'tools', 'ai', 'afi_formulations.py'), *args],
                          capture_output=True, text=True, encoding='utf-8')


def test_lookup_script_gives_the_citation_to_copy_and_the_relationship_never_a_classification(tmp_path):
    out = tmp_path / 'afi' / 'cyperus-rotundus.json'
    p = run_lookup('Musta | Cyperus rotundus', '--out', str(out))
    assert p.returncode == 0, p.stderr
    doc = json.loads(out.read_text(encoding='utf-8'))
    assert doc['volume'] == 'afi-1-a' and doc['count'] == len(doc['formulations']) and doc['named_after_count'] >= 1
    relationships = [x['relationship'] for x in doc['formulations']]
    assert set(relationships) == {'Named after the Drug', 'Contains it as an ingredient'}
    assert relationships == sorted(relationships, key=lambda r: r != 'Named after the Drug'), 'named after it first'
    # decision record 0002, E15.6: the book states no formulation's place for a Drug, so the lookup classifies none
    assert {x['classification'] for x in doc['formulations']} == {'Unclassified'}
    assert all('main' not in x for x in doc['formulations'])
    top = doc['formulations'][0]
    assert top['source'] == {'url': '', 'label': 'Ayurvedic Formulary of India, Part I, p. 81', 'page': 81, 'library': 'afi-1-a'}


def test_lookup_script_for_a_drug_the_book_lacks_is_not_an_error():
    p = run_lookup('Almond | Prunus dulcis')
    assert p.returncode == 0, p.stderr
    assert json.loads(p.stdout)['formulations'] == []


def test_lookup_script_takes_an_extra_sanskrit_name():
    p = run_lookup('Almond | Prunus dulcis', '--name', 'Mustaka')
    assert any(x['ingredient'] == 'Mustaka' for x in json.loads(p.stdout)['formulations'])


def test_lookup_script_refuses_a_missing_drug_and_an_unreadable_index(tmp_path):
    assert run_lookup().returncode == 1
    bad = tmp_path / 'index.json'
    bad.write_text('{}')
    p = run_lookup('x | Y z', '--afi', str(bad))
    assert p.returncode == 1 and 'cannot read the formulary index' in p.stderr
