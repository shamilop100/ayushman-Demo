"""Decision record 0003, sections 16, 17 and 12: Dosage forms, Food forms, Basic pharmacology
(ai_research/decisions/0003-context/dosage_food_basic.md). Pure tests (no database): the gate's rules in
drugai/research.py, the cleaner, the Admin fixes, the schema and the briefs.

  .venv\\Scripts\\python -m pytest tests/ai/py/test_dosage_food_basic_0003.py -q
"""
import copy
import os

from drugai import admin_rows, clean, research
from drugai.clean import allowlist_load

from fixtures import manjista_as, well_sourced

DEMO = os.path.join(os.path.dirname(__file__), '..', '..', '..')


def doc():
    return well_sourced(manjista_as('Testdose', 'Testia dosii'))


def paths(found):
    return [p for p, _ in found]


def form(**fields):
    row = copy.deepcopy(doc()['dosage_forms'][0])
    row.update(fields)
    return row


def basic(index_sort):
    return {'heading': '', 'index_sort': index_sort, 'evidence': 'evidence-based', 'sources': [], 'notes': []}


# ---- DF1: company "Generic", "OTC", "POM" or empty -------------------------------------------------

def test_df1_company_values_of_a_dosage_form():
    d = doc()
    for company in ('Generic', 'OTC', 'POM', ''):
        d['dosage_forms'][0]['company'] = company
        assert research.dosage_form_problems(d) == [], company
    for company in ('Testco', 'Proprietary', 'otc ltd'):
        d['dosage_forms'][0]['company'] = company
        found = research.dosage_form_problems(d)
        assert paths(found) == ['dosage_forms[0].company'], company
        assert '"Generic", "OTC" or "POM"' in found[0][1] and 'or leave it empty' in found[0][1], found


def test_ff1_company_name_of_a_food_form_is_generic_or_empty():
    d = doc()
    for company in ('Generic', ''):
        d['food_forms'][0]['company_name'] = company
        assert research.dosage_form_problems(d) == [], company
    for company in ('OTC', 'POM', 'Proprietary', 'Testco'):
        d['food_forms'][0]['company_name'] = company
        found = research.dosage_form_problems(d)
        assert paths(found) == ['food_forms[0].company_name'], company
        assert '"Generic"' in found[0][1] and 'OTC' not in found[0][1], found


def test_company_values_constants():
    assert clean.COMPANY_VALUES == {'dosage_forms': ('Generic', 'OTC', 'POM'), 'food_forms': ('Generic',)}
    assert clean.COMPANY_FIELDS == {'dosage_forms': 'company', 'food_forms': 'company_name'}


def test_the_cleaner_empties_any_other_company_and_keeps_the_values():
    allowlist = allowlist_load()
    d = doc()
    pom = form(dosage_form='Capsule', company='POM')
    named = form(dosage_form='Tablet', company='Testco Ltd')
    old = form(dosage_form='Syrup', company='Proprietary')
    d['dosage_forms'] += [pom, named, old]
    d['food_forms'][0]['company_name'] = 'OTC'
    got = clean.clean_document(d, allowlist)[0]
    assert [r['company'] for r in got['dosage_forms'][1:]] == ['POM', '', '']
    assert got['food_forms'][0]['company_name'] == ''
    d['food_forms'][0]['company_name'] = 'Generic'
    assert clean.clean_document(d, allowlist)[0]['food_forms'][0]['company_name'] == 'Generic'


def test_admin_rows_with_another_company_are_listed():
    d = doc()
    assert [f for f in admin_rows.admin_fixes(d) if f[1] == 'E14.5'] == []
    d['dosage_forms'][0]['company'] = 'Proprietary'
    d['food_forms'][0]['company_name'] = 'POM'
    fixes = [f for f in admin_rows.admin_fixes(d) if f[1] == 'E14.5']
    assert [(p, r) for p, r, _ in fixes] == [('dosage_forms[0].company', 'E14.5'), ('food_forms[0].company_name', 'E14.5')]
    assert '"Generic", "OTC" or "POM"' in fixes[0][2] and 'leave it empty' in fixes[0][2], fixes
    d['dosage_forms'][0]['company'] = ''
    d['food_forms'][0]['company_name'] = ''
    assert [f for f in admin_rows.admin_fixes(d) if f[1] == 'E14.5'] == [], 'empty is allowed'


# ---- DF2: Generic Name ----------------------------------------------------------------------------

def test_df2_generic_name_is_required_and_is_no_company_or_brand_value():
    d = doc()
    for bad in ('', 'Generic product', 'Generic', 'OTC', 'POM'):
        d['dosage_forms'][0]['brand_name'] = bad
        found = research.dosage_form_problems(d)
        assert paths(found) == ['dosage_forms[0].brand_name'], bad
        assert 'generic name' in found[0][1], found
    d['dosage_forms'][0]['brand_name'] = 'Liquorice root powder'
    assert research.dosage_form_problems(d) == []


# ---- DF3: one row per dosage form, part used and company -------------------------------------------

def test_df3_a_second_row_of_a_form_needs_another_part_or_company():
    d = doc()
    first = d['dosage_forms'][0]
    first.update(dosage_form='Powder', part_used='Root', company='Generic')
    d['dosage_forms'].append(form(dosage_form=' POWDER', part_used='Leaf', company='Generic'))
    assert research.dosage_form_problems(d) == [], 'another part used'
    d['dosage_forms'][1].update(part_used='root', company='OTC')
    assert research.dosage_form_problems(d) == [], 'another company'
    d['dosage_forms'][1].update(company=' Generic')
    found = research.dosage_form_problems(d)
    assert paths(found) == ['dosage_forms[1]'], found
    assert 'one row per dosage form, part used and company' in found[0][1], found


# ---- B1: Basic pharmacology, two headings for the AI ----------------------------------------------

def test_b1_the_ai_writes_general_details_and_therapeutic_category_only():
    d = doc()
    d['basic_pharmacology'] = [basic(0), basic(1)]
    assert research.basic_pharmacology_problems(d) == []
    d['basic_pharmacology'] += [basic(2), basic(3)]
    found = research.basic_pharmacology_problems(d)
    assert paths(found) == ['basic_pharmacology[2]', 'basic_pharmacology[3]'], found
    assert 'Dosage forms' in found[0][1], found


def test_b1_dosage_and_route_are_no_research_targets():
    d = doc()
    d['basic_pharmacology'] = [basic(0), basic(1)]
    d['searched'] = []
    assert [t for t in research.unexplained_targets(d) if t.startswith('basic_pharmacology')] == []


def test_b1_the_gate_runs_it():
    assert 'research.basic_pharmacology_problems(doc)' in read('tools', 'ai', 'check_research.py')


# ---- schema, briefs, record --------------------------------------------------------------------------

def read(*parts):
    with open(os.path.join(DEMO, *parts), encoding='utf-8') as f:
        return f.read()


def test_the_schema_describes_the_new_values():
    import json
    schema = json.loads(read('ai_research', 'schema', 'drug.schema.json'))['properties']
    assert '"Generic", "OTC" or "POM"' in schema['dosage_forms']['items']['properties']['company']['description']
    assert 'Generic Name' in schema['dosage_forms']['items']['properties']['brand_name']['description']
    assert 'Proprietary' not in schema['dosage_forms']['description'] + schema['food_forms']['description']
    assert '0, 1' in schema['basic_pharmacology']['description'] or 'General Details' in schema['basic_pharmacology']['description']


def test_the_briefs_carry_the_rules():
    brief = read('ai_research', 'briefs', 'research.md')
    for text in ('0003-context/dosage_food_basic.md', '"OTC"', '"POM"', 'Generic Name'):
        assert text in brief, text
    assert '`"Generic"` or `"Proprietary"`' not in brief
    validator = read('ai_research', 'briefs', 'validator.md')
    assert 'repeats Pharmacokinetics' in validator and '"OTC"' in validator
    assert '"Generic" or "Proprietary"' not in validator


def test_the_decision_record_exists():
    text = read('ai_research', 'decisions', '0003-context', 'dosage_food_basic.md')
    for rule in ('DF1', 'DF2', 'DF3', 'DF4', 'DF5', 'FF1', 'FF2', 'B1', 'B2', 'B3'):
        assert '| %s |' % rule in text, rule
