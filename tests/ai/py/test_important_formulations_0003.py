"""Decision record 0003, Important formulations (ai_research/decisions/0003-context/important_formulations.md, docx
section 18): rows by system (Ayurveda, Siddha, Unani, Homeopathy, Sowa-Rigpa), within a system the Drug's major
formulations first (a source states Main), then by the Drug's quantity, largest first. Classification and relationship
are still recorded, but no longer set the order. Nothing here uses the database."""
import json
import os

import pytest

from drugai import export, formulations, importer, research, wording

MAIN_SOURCE = {'url': 'https://pmc.ncbi.nlm.nih.gov/articles/PMC9/', 'label': 'J Test 2020, PMID 9'}


def row(name, system='Ayurveda', quantity='', classification='Unclassified'):
    return {'formulation': name, 'parts_used': 'Root', 'system_of_medicine': system, 'dosage_form_under': '',
            'dosage_form_som': '', 'quantity': quantity, 'classification': classification,
            'classification_source': [dict(MAIN_SOURCE)] if classification in ('Main', 'Minor') else [],
            'relationship': 'Contains it as an ingredient', 'evidence': 'traditional-use', 'sources': [], 'notes': []}


def doc(*rows):
    return {'important_formulations': list(rows)}


def paths(problems):
    return [p for p, _ in problems]


# ---- the quantity -----------------------------------------------------------------------------------------------

@pytest.mark.parametrize('text, expected', [
    ('4.800 kg', ('mass', 4800.0)), ('250 g', ('mass', 250.0)), ('500 mg', ('mass', 0.5)),
    ('1.5 l', ('volume', 1500.0)), ('200 ml', ('volume', 200.0)), ('1 Part', ('part', 1.0)),
    ('Prakṣepa dravya', None), ('Q.S. for mardana', None), ('', None), (None, None)])
def test_a_quantity_is_a_number_and_a_unit_or_nothing(text, expected):
    assert formulations.quantity_value(text) == expected


# ---- the order --------------------------------------------------------------------------------------------------

def test_by_system_then_quantity_descending_passes():
    d = doc(row('Abhayarishta', quantity='4.800 kg'), row('Dashamoolarishta', quantity='2.400 kg'),
            row('Triphala churna', quantity='500 g'), row('Siddha one', 'Siddha', '1 Part'),
            row('Unani one', 'Unani'), row('Homeo one', 'Homeopathy'), row('Sowa one', 'Sowa-Rigpa'))
    assert research.formulation_problems(d) == []
    assert wording.count_problems(dict(d, natural_content=[])) == []


def test_a_smaller_quantity_before_a_larger_one_fails():
    d = doc(row('Small', quantity='2.400 kg'), row('Large', quantity='4.800 kg'))
    assert paths(formulations.order_problems(d['important_formulations'])) == ['important_formulations[1]']


def test_units_are_compared_in_grams_and_millilitres():
    d = doc(row('Half a kilo', quantity='500 g'), row('A kilo', quantity='1 kg'))
    assert paths(formulations.order_problems(d['important_formulations'])) == ['important_formulations[1]']
    d = doc(row('A kilo', quantity='1 kg'), row('Half a kilo', quantity='500 g'))
    assert formulations.order_problems(d['important_formulations']) == []


def test_unmeasured_quantities_and_other_unit_families_are_not_compared():
    d = doc(row('Mass', quantity='1 kg'), row('Q.S.', quantity='Q.S. for mardana'), row('Empty'),
            row('Volume', quantity='5 l'), row('Smaller mass', quantity='500 g'))
    assert formulations.order_problems(d['important_formulations']) == []


def test_a_main_formulation_comes_before_a_larger_unclassified_one():
    d = doc(row('Main small', quantity='1 kg', classification='Main'), row('Big one', quantity='9 kg'))
    assert formulations.order_problems(d['important_formulations']) == []
    d = doc(row('Big one', quantity='9 kg'), row('Main small', quantity='1 kg', classification='Main'))
    assert paths(formulations.order_problems(d['important_formulations'])) == ['important_formulations[1]'], \
        'a Main one after an Unclassified one'


def test_minor_no_longer_goes_last_and_unclassified_is_not_before_it():
    d = doc(row('Minor large', quantity='9 kg', classification='Minor'), row('Unclassified', quantity='1 kg'))
    assert formulations.order_problems(d['important_formulations']) == [], 'a Minor row is ordered by quantity'
    d = doc(row('Unclassified', quantity='1 kg'), row('Minor large', quantity='9 kg', classification='Minor'))
    assert paths(formulations.order_problems(d['important_formulations'])) == ['important_formulations[1]']


def test_main_rows_are_ordered_by_quantity_among_themselves():
    d = doc(row('A', quantity='1 kg', classification='Main'), row('B', quantity='2 kg', classification='Main'))
    assert paths(formulations.order_problems(d['important_formulations'])) == ['important_formulations[1]']


def test_each_system_is_ordered_on_its_own():
    d = doc(row('Ayu big', quantity='9 kg'), row('Siddha small', 'Siddha', '1 kg'), row('Siddha big', 'Siddha', '3 kg'))
    assert paths(formulations.order_problems(d['important_formulations'])) == ['important_formulations[2]']


def test_formulation_problems_reports_the_order():
    d = doc(row('Small', quantity='2 kg'), row('Large', quantity='4 kg'))
    assert paths(research.formulation_problems(d)) == ['important_formulations[1]']


def test_the_old_classification_order_is_gone():
    # Minor before Unclassified no longer fails: the classification does not set the order
    d = doc(row('Minor first', classification='Minor'), row('Unclassified second'))
    assert research.formulation_problems(d) == []


# ---- the systems ------------------------------------------------------------------------------------------------

def test_the_systems_are_five_in_this_order():
    assert research.SYSTEMS == ('Ayurveda', 'Siddha', 'Unani', 'Homeopathy', 'Sowa-Rigpa')


def test_sowa_rigpa_is_a_known_system_and_comes_last():
    d = dict(doc(row('Sowa one', 'Sowa-Rigpa'), row('Ayu one')), natural_content=[])
    assert paths(wording.count_problems(d)) == ['important_formulations[1]'], 'Ayurveda after Sowa-Rigpa'
    d = dict(doc(*[row('Sowa %d' % n, 'Sowa-Rigpa') for n in range(9)]), natural_content=[])
    assert paths(wording.count_problems(d)) == ['important_formulations'], 'at most 8 per system, Sowa-Rigpa too'


def test_sowa_rigpa_has_an_admin_code_and_other_codes_stay():
    assert export.system_code('Sowa-Rigpa') == '8'
    assert export.system_name('8') == 'Sowa-Rigpa'
    assert [export.system_code(n) for n in ('Ayurveda', 'Homeopathy', 'Siddha', 'Unani', 'Allopathic')] == \
        ['0', '1', '2', '3', '4']
    assert export.system_code('Other') == '7'


# ---- the new column ---------------------------------------------------------------------------------------------

def test_the_importer_stores_the_quantity_and_an_old_file_stores_none():
    build = importer.structured_sections()['important_formulations'][2]
    stored = build(row('Abhayarishta', quantity='4.800 kg'), 1)
    assert stored['quantity'] == '4.800 kg' and stored['system_of_medicine'] == '0'
    older = row('Abhayarishta')
    del older['quantity']
    assert build(older, 1)['quantity'] is None
    assert build(row('Sowa', 'Sowa-Rigpa'), 1)['system_of_medicine'] == '8'


def test_the_export_reads_the_quantity_back():
    raw = {'rows': {'drug___important_formulations': [{
        'id': 1, 'single_drug_id': 1, 'formulation': 'X', 'parts_used': 'Root', 'system_of_medicine': '8',
        'dosage_form_under': '', 'dosage_form_som': '', 'refrence': '', 'classification': None,
        'classification_source': None, 'relationship': None, 'quantity': '4.800 kg'}]}, 'notes': []}
    out = export.important_formulations(raw)
    assert out[0]['system_of_medicine'] == 'Sowa-Rigpa' and out[0]['quantity'] == '4.800 kg'
    assert list(out[0]).index('quantity') == list(out[0]).index('relationship') + 1, "the export's key order"
    raw['rows']['drug___important_formulations'][0].pop('quantity')
    assert export.important_formulations(raw)[0]['quantity'] == '', 'a database without the column'


def test_the_schema_knows_the_quantity():
    schema_path = os.path.join(os.path.dirname(__file__), '..', '..', '..', 'ai_research', 'schema', 'drug.schema.json')
    with open(schema_path, encoding='utf-8') as f:
        props = json.load(f)['properties']['important_formulations']['items']['properties']
    assert props['quantity']['type'] == 'string'
