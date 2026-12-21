"""Decision record 0003, Medical uses (ai_research/decisions/0003-context/medical_uses.md, ticket
.scratch/liquorice-review/issues/01-medical_uses.md): the Evidence Level in its own column, "(RCT, Level 1b)" or
"Classical"; the SOM-Reference "<SOM> · <short reference>" on a Classical row and the short reference alone on a
Pharmacological one (no "RCT · " prefix); Classical column 3 written "<classical term>-<English>".
Pure tests (no database, no web).

  .venv\\Scripts\\python -m pytest tests/ai/py/test_medical_uses_0003.py -q
"""
import copy

import pytest

from drugai import export, importer, research, validation
from drugai import schema as drug_schema

from fixtures import manjista_as, well_sourced


def doc():
    return well_sourced(manjista_as('Testuse', 'Testia usei'))


def classical(d):
    return next(i for i, r in enumerate(d['medical_uses']) if r['medical_use_type'] == 0)


def pharmacological(d):
    return next(i for i, r in enumerate(d['medical_uses']) if r['medical_use_type'] == 1)


def problems_at(d, i):
    return [m for p, m in research.medical_use_problems(d) if p == 'medical_uses[%d]' % i]


def test_the_fixture_record_follows_the_rules():
    d = doc()
    assert research.medical_use_problems(d) == []
    c, p = d['medical_uses'][classical(d)], d['medical_uses'][pharmacological(d)]
    assert c['evidence_level'] == 'Classical' and c['sources'][0]['label'].startswith('Ayu · ')
    assert '-' in c['diseases']
    assert p['evidence_level'] == '(RCT, Level 1b)' and ' · ' not in p['sources'][0]['label']


# ---- M6: the Evidence Level ---------------------------------------------------------------------

def test_every_medical_use_has_an_evidence_level():
    d = doc()
    for i in (classical(d), pharmacological(d)):
        d['medical_uses'][i]['evidence_level'] = ''
    for i in (classical(d), pharmacological(d)):
        assert any('Evidence Level' in m for m in problems_at(d, i)), problems_at(d, i)
    del d['medical_uses'][classical(d)]['evidence_level']
    assert any('Evidence Level' in m for m in problems_at(d, classical(d))), 'a missing field is an empty one'


def test_a_classical_indication_is_classical():
    d = doc()
    i = classical(d)
    d['medical_uses'][i]['evidence_level'] = '(RCT, Level 1b)'
    assert any('"Classical"' in m for m in problems_at(d, i)), problems_at(d, i)


@pytest.mark.parametrize('level', ['(RCT, Level 1b)', '(RCT, Level 2b)', '(SR/MA, Level 1a)', '(SR, Level 2a)',
                                   '(MA, Level 1a)', '(NRCT, Level 2b)', '(Coh, Level 2b)', '(CC, Level 3b)',
                                   '(CS, Level 4)', '(CR, Level 4)'])
def test_a_pharmacological_action_rests_on_a_human_study(level):
    d = doc()
    i = pharmacological(d)
    d['medical_uses'][i]['evidence_level'] = level
    assert problems_at(d, i) == []


@pytest.mark.parametrize('level, words', [
    ('(Animal, Level 5)', 'experimental_pharmacology'),
    ('(In vitro, Level 5)', 'experimental_pharmacology'),
    ('(EO, Level 5)', 'human study'),
    ('Classical', 'human study'),
    ('(RCT, Level 4)', 'OCEBM level'),       # the level must belong to the study type (G6)
    ('RCT', 'evidence label'),
    ('Clinical evidence', 'evidence label'),
])
def test_a_pharmacological_action_refuses_other_levels(level, words):
    d = doc()
    i = pharmacological(d)
    d['medical_uses'][i]['evidence_level'] = level
    found = problems_at(d, i)
    assert any(words in m for m in found), (level, found)


# ---- M4: the SOM-Reference ----------------------------------------------------------------------

@pytest.mark.parametrize('som', ['Ayu', 'Siddha', 'Homeo', 'Unani', 'So-Ri'])
def test_a_classical_reference_starts_with_its_system_of_medicine(som):
    d = doc()
    i = classical(d)
    d['medical_uses'][i]['sources'][0]['label'] = som + ' · Bhavaprakasha, Haritakyadi Varga [B.P, Su-6, S-1]'
    assert problems_at(d, i) == []


@pytest.mark.parametrize('label', ['Bhavaprakasha, Haritakyadi Varga [B.P, Su-6, S-1]',
                                   'Ayurveda · Bhavaprakasha, Haritakyadi Varga [B.P, Su-6, S-1]',
                                   'Classical · Ayurveda · Bhavaprakasha, Haritakyadi Varga [B.P, Su-6, S-1]'])
def test_a_classical_reference_without_its_som_fails(label):
    d = doc()
    i = classical(d)
    d['medical_uses'][i]['sources'][0]['label'] = label
    found = problems_at(d, i)
    assert any('SOM' in m for m in found), found


@pytest.mark.parametrize('label, words', [
    ('RCT · J Test 2020, PMID 16', 'Evidence Level'),
    ('SR/MA · J Test 2020, PMID 16', 'Evidence Level'),
    ('Non-randomised trial · J Test 2020, PMID 16', 'Evidence Level'),
    ('Ayu · J Test 2020, PMID 16', 'system of medicine'),
])
def test_a_pharmacological_reference_is_the_short_reference_alone(label, words):
    d = doc()
    i = pharmacological(d)
    d['medical_uses'][i]['sources'][0]['label'] = label
    found = problems_at(d, i)
    assert any(words in m for m in found), (label, found)


def test_a_classical_reference_carries_no_evidence_level_either():
    d = doc()
    i = classical(d)
    d['medical_uses'][i]['sources'][0]['label'] = 'Classical · Bhavaprakasha, Haritakyadi Varga [B.P, Su-6, S-1]'
    found = problems_at(d, i)
    assert any('Evidence Level' in m for m in found), found


# ---- M3: classical terms in column 3 ------------------------------------------------------------

@pytest.mark.parametrize('name', ['Kasa-Cough', 'Jwaram-Fever', 'Deepana-Appetite stimulant', 'Pandu - Anemia',
                                  'Mohallil-e-Waram-Anti-inflammatory', 'Zeequn Nafas-Asthma'])
def test_a_classical_row_names_its_classical_term_and_its_english(name):
    d = doc()
    i = classical(d)
    d['medical_uses'][i]['diseases'] = name
    assert problems_at(d, i) == []


@pytest.mark.parametrize('name', ['Cough', 'Kasa', 'Kasa-', '-Cough', 'Kasa -'])
def test_a_classical_row_without_the_hyphen_form_fails(name):
    d = doc()
    i = classical(d)
    d['medical_uses'][i]['diseases'] = name
    found = problems_at(d, i)
    assert any('<classical term>-<English>' in m for m in found), (name, found)


def test_a_pharmacological_row_keeps_the_modern_term():
    d = doc()
    i = pharmacological(d)
    d['medical_uses'][i]['diseases'] = 'Functional dyspepsia'
    assert problems_at(d, i) == []


def test_rows_without_a_source_are_left_to_the_source_checks():
    d = doc()
    i = pharmacological(d)
    d['medical_uses'][i]['sources'] = []
    assert problems_at(d, i) == []


# ---- validator, importer, export, schema ------------------------------------------------------------

def test_the_evidence_level_is_core_for_the_validator():
    assert 'evidence_level' in validation.CORE['medical_uses']


def test_the_importer_writes_the_evidence_level():
    d = doc()
    table, context, columns, ref_column = importer.structured_sections()['medical_uses']
    for row in d['medical_uses']:
        cols = columns(row, lambda part: 1)
        assert cols['evidence_level'] == row['evidence_level']
        assert importer.ref_value(row['sources']).startswith(row['sources'][0]['label'])
    row = dict(d['medical_uses'][0])
    del row['evidence_level']
    assert columns(row, lambda part: 1)['evidence_level'] is None, 'a file written before it: NULL'


def test_the_export_reads_the_evidence_level():
    raw = {'rows': {'drug___medical_uses': [
        {'id': 10, 'single_drug_id': 1, 'medical_use_Type': '1', 'type': '1', 'diseases': 'Functional dyspepsia',
         'disease_condition': '', 'part_used_id': None, 'ROA': 'Oral', 'dosage_form': '', 'dosage': '',
         'referene': 'J Test 2020, PMID 1 (https://pubmed.ncbi.nlm.nih.gov/1/)', 'evidence_level': '(RCT, Level 1b)'},
        {'id': 11, 'single_drug_id': 1, 'medical_use_Type': '0', 'type': '0', 'diseases': 'Admin row',
         'disease_condition': '', 'part_used_id': None, 'ROA': '', 'dosage_form': '', 'dosage': '',
         'referene': 'Charaka samhitha', 'evidence_level': None},
        {'id': 12, 'single_drug_id': 1, 'medical_use_Type': '0', 'type': '0', 'diseases': 'Not migrated',
         'disease_condition': '', 'part_used_id': None, 'ROA': '', 'dosage_form': '', 'dosage': '',
         'referene': ''}]},
        'notes': [], 'efficacy': {}, 'parts': {}}
    rows = export.medical_uses(raw)
    assert [r['evidence_level'] for r in rows] == ['(RCT, Level 1b)', '', '']
    assert rows[0]['sources'] == [{'url': 'https://pubmed.ncbi.nlm.nih.gov/1/', 'label': 'J Test 2020, PMID 1'}]


def test_the_schema_takes_the_evidence_level():
    schema = drug_schema.load()
    d = doc()
    assert drug_schema.validate(d, schema) == []
    d['medical_uses'][0]['evidence_level'] = 5
    assert drug_schema.validate(d, schema) != []
    old = copy.deepcopy(doc())
    for row in old['medical_uses']:
        del row['evidence_level']
    assert drug_schema.validate(old, schema) == [], 'files written before it stay valid (the checker requires it)'
