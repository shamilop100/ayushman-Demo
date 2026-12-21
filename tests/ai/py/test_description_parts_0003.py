"""Decision record 0003, sections 6 and 7: Description, Part used and Adulterants
(ai_research/decisions/0003-context/description.md and parts_used.md). Pure tests (no database): the gate's rules in
drugai/description_parts.py, the word limits, the empty-target rule, the schema, the exporter's and importer's rows,
the section rerun's group and the SQL files.

  .venv\\Scripts\\python -m pytest tests/ai/py/test_description_parts_0003.py -q
"""
import copy
import os

import pytest

from drugai import (admin_rows, description_parts, export, importer, research, schema, sections, validation, wording)
from drugai.clean import allowlist_load, clean_document

from fixtures import DEMO, manjista_as, well_sourced

PMC = {'url': 'https://pmc.ncbi.nlm.nih.gov/articles/PMC1/', 'label': 'J Test 2020, PMID 1'}


def words(n):
    return ' '.join(['word'] * n)


def note(html, heading='Description', sources=None):
    return {'heading': heading, 'html': html, 'photo': '', 'photo_tag': '', 'evidence': 'evidence-based',
            'sources': [dict(PMC)] if sources is None else sources}


def part(name='Root', colloquial='Mulethi', description='<p>Dried, cylindrical, sweet.</p>'):
    return {'part': name, 'name': colloquial, 'property_html': description, 'evidence': 'evidence-based',
            'sources': [dict(PMC)], 'notes': [], 'additional_notes': []}


def adulterant(name='Abrus precatorius', scientific='Abrus precatorius L.', common='Gunja', part_used='Root',
               description='<p>Roots are woody and bitter, not sweet.</p>'):
    return {'name': name, 'scientific_name': scientific, 'common_name': common, 'part_used': part_used,
            'description_html': description, 'evidence': 'evidence-based', 'sources': [dict(PMC)], 'notes': []}


def doc(description=None, parts=None, adulterants=None):
    d = well_sourced(manjista_as('Testparts', 'Testia partsi'))
    if description is not None:
        d['description'] = description
    if parts is not None:
        d['parts_used'] = parts
    if adulterants is not None:
        d['adulterants'] = adulterants
    return d


def problems(d):
    return description_parts.problems(d)


def limits(d):
    return wording.word_limit_problems(d, wording.load())


def paths(found):
    return [p for p, _ in found]


# ---- Description (§6, D1 to D5) ---------------------------------------------------------------

def test_the_fixture_description_is_one_block():
    d = doc()
    assert [n['heading'] for n in d['description']] == ['Description']
    assert problems(d) == []


def test_d1_one_note_headed_description():
    d = doc([note('<p>A perennial herb.</p>'), note('<p>Leaves are pinnate.</p>')])
    assert paths(problems(d)) == ['description[1]']
    d = doc([note('<p>A perennial herb.</p>', heading='Habit and size')])
    assert paths(problems(d)) == ['description[0].heading']
    assert paths(problems(doc([note('<p>A perennial herb.</p>', heading='description')]))) == [], 'any case'
    assert paths(problems(doc([note('<p>A perennial herb.</p>', heading='')]))) == [], 'no heading: the page says it'


def test_d2_under_400_words_in_all():
    assert limits(doc([note('<p>%s</p>' % words(400))])) == []
    found = limits(doc([note('<p>%s</p>' % words(401))]))
    assert paths(found) == ['description'] and '401 words' in found[0][1] and '400' in found[0][1]


def test_d3_no_part_used_in_the_description():
    d = doc([note('<p>The part used is the root.</p>')])
    found = problems(d)
    assert paths(found) == ['description[0].html'] and 'Part used' in found[0][1]
    assert paths(problems(doc([note('<p>The parts used are root and rhizome.</p>')]))) == ['description[0].html']
    assert paths(problems(doc([note('<p>Roots are long; the plant is a shrub.</p>', heading='Part used')]))) \
        == ['description[0].heading']
    assert problems(doc([note('<p>Flowers in racemes, May to July; fruit a legume.</p>')])) == []


def test_d5_an_empty_description_needs_one_searched_line_and_no_element_lines():
    d = doc()
    assert research.unexplained_targets(d) == [], 'the fixture explains its empty targets'
    assert not [s for s in d['searched'] if s['section'].startswith('description.')], 'no element lines are asked for'
    d['description'] = []
    assert 'description' in research.unexplained_targets(d)
    d['searched'].append({'section': 'description', 'note': 'Searched PMC and the library; nothing qualified.'})
    assert research.unexplained_targets(d) == []


def test_the_old_element_names_are_gone_but_an_older_file_still_validates():
    names = research.all_target_names()
    assert 'description' in names and 'adulterants' in names and 'description.leaves' not in names
    d = doc()
    d['searched'].append({'section': 'description.seed', 'note': 'Flora of India does not describe the seed.'})
    assert [e for e in schema.validate(d, schema.load()) if 'searched' in e] == [], 'an older file keeps its lines'


# ---- Part used (§7, P1 to P5) -----------------------------------------------------------------

def test_p3_each_part_description_under_300_words():
    assert limits(doc(parts=[part(description='<p>%s</p>' % words(300))])) == []
    found = limits(doc(parts=[part(), part('Rhizome', 'Rhizome', '<p>%s</p>' % words(301))]))
    assert paths(found) == ['parts_used[1].property_html'] and '301 words' in found[0][1]


def test_p1_one_part_per_row_and_p2_the_colloquial_name_is_allowed():
    d = doc(parts=[part('Oil (seed)', 'Castor oil')])
    assert wording.one_name_problems(d, wording.load()) == []
    assert problems(d) == []
    d = doc(parts=[part('Root and Rhizome', '')])
    assert 'parts_used[0].part' in paths(wording.one_name_problems(d, wording.load()))


def test_p4_a_research_row_has_no_adulterants_and_substitutes_note():
    row = part()
    row['additional_notes'] = [note('<p>Abrus precatorius root is a common adulterant.</p>',
                                    heading='Adulterants and substitutes')]
    found = problems(doc(parts=[row]))
    assert paths(found) == ['parts_used[0].additional_notes'] and 'Adulterants table' in found[0][1]
    assert problems(doc(parts=[part()])) == []


# ---- Adulterants (§7, A1 to A5) ---------------------------------------------------------------

def test_adulterants_is_a_section_and_a_research_target():
    assert 'adulterants' in export.SECTIONS and 'adulterants' in research.TARGETS
    assert export.SECTIONS.index('adulterants') == export.SECTIONS.index('parts_used') + 1


def test_a4_no_adulterant_found_needs_a_searched_line():
    d = doc()
    assert d['adulterants'] == [] and research.unexplained_targets(d) == []
    d['searched'] = [s for s in d['searched'] if s['section'] != 'adulterants']
    assert research.unexplained_targets(d) == ['adulterants']
    d['adulterants'] = [adulterant()]
    assert research.unexplained_targets(d) == [], 'with a row the section is not empty'


def test_a1_one_adulterant_per_row():
    cfg = wording.load()
    d = doc(adulterants=[adulterant()])
    assert wording.one_name_problems(d, cfg) == []
    d = doc(adulterants=[adulterant(name='Abrus precatorius and Cassia fistula')])
    assert paths(wording.one_name_problems(d, cfg)) == ['adulterants[0].name']


def test_a3_each_description_under_200_words():
    assert limits(doc(adulterants=[adulterant(description='<p>%s</p>' % words(200))])) == []
    found = limits(doc(adulterants=[adulterant(), adulterant(description='<p>%s</p>' % words(201))]))
    assert paths(found) == ['adulterants[1].description_html'] and '201 words' in found[0][1]


def test_a5_the_general_wording_rules_reach_the_cells():
    cfg = wording.load()
    d = doc(adulterants=[adulterant(description='<p>Sold as a blood purifier.</p>')])
    assert 'adulterants[0].description_html' in paths(wording.banned_word_problems(d, cfg))
    d = doc(adulterants=[adulterant(common='GZ')])
    assert 'adulterants[0].common_name' in paths(wording.abbreviation_problems(d, cfg))
    d = doc(adulterants=[adulterant()])
    assert wording.abbreviation_problems(d, cfg) == [] and wording.banned_word_problems(d, cfg) == []


def test_an_adulterant_row_without_a_source_is_blanked_like_any_row():
    allowlist = allowlist_load(None, {'volumes': {'api-1-3': {}}})
    d = doc(adulterants=[adulterant(), dict(adulterant('Cassia fistula'), sources=[])])
    cleaned, blanked, _, log = clean_document(d, allowlist)
    assert [r['name'] for r in cleaned['adulterants']] == ['Abrus precatorius'] and blanked >= 1


def test_validation_keeps_the_adulterant_name_part_and_names_as_core():
    """A row whose name or part is unsupported goes whole (never a blanked cell); the description may be trimmed."""
    assert validation.CORE['adulterants'] == ('name', 'scientific_name', 'common_name', 'part_used')


# ---- Drug JSON: the exporter, the default for an older file, the schema -----------------------

def test_an_older_file_gets_an_empty_adulterants_after_parts_used():
    old = {k: v for k, v in doc().items() if k != 'adulterants'}
    new = export.with_defaults(old)
    assert new['adulterants'] == []
    keys = list(new)
    assert keys.index('adulterants') == keys.index('parts_used') + 1
    assert export.with_defaults(new) == new and 'adulterants' not in old, 'idempotent; the input is not changed'
    assert export.with_defaults(['not a drug']) == ['not a drug']


def test_the_exporter_reads_the_adulterants_table():
    raw = {'drug': {'id': 1, 'drug_Name': 'X', 'icon_Image': None, 'origin': 'Plant', 'family_Name': 'F',
                    'image_tag': None, 'strength': None},
           'names': [], 'parts': {}, 'efficacy': {}, 'notes': [],
           'rows': {'drug___adulterants': [
               {'id': 7, 'single_drug_id': 1, 'adulterant_name': 'Abrus precatorius', 'scientific_name': 'Abrus L.',
                'common_name': 'Gunja', 'part_used': 'Root', 'adulterant_description': 'Woody.'}]}}
    out = export.assemble(raw)
    assert list(out).index('adulterants') == list(out).index('parts_used') + 1
    row = out['adulterants'][0]
    assert list(row) == ['name', 'scientific_name', 'common_name', 'part_used', 'description_html', 'evidence', 'sources',
                         'notes']
    assert row['name'] == 'Abrus precatorius' and row['description_html'] == 'Woody.' and row['notes'] == []
    raw['rows'] = {}
    assert export.assemble(raw)['adulterants'] == [], 'a database without rows (or the table) gives none'


def test_the_schema_has_adulterants_and_keeps_older_searched_lines():
    d = doc(adulterants=[adulterant()])
    assert schema.validate(d, schema.load()) == []
    d['adulterants'][0]['colour'] = 'red'
    assert any('adulterants' in e for e in schema.validate(d, schema.load())), 'no unknown field'
    d = doc()
    d['searched'].append({'section': 'adulterants', 'note': 'x'})
    assert schema.validate(d, schema.load()) == []


# ---- the importer, the section rerun, the Admin keys ------------------------------------------

def test_the_importer_writes_adulterants_to_its_table():
    spec = importer.structured_sections()['adulterants']
    table, context, columns, ref = spec
    assert table == 'drug___adulterants' and context == 'ADULTERANTS' and ref is None
    assert columns(adulterant(), lambda p: None) == {
        'adulterant_name': 'Abrus precatorius', 'scientific_name': 'Abrus precatorius L.', 'common_name': 'Gunja',
        'part_used': 'Root', 'adulterant_description': '<p>Roots are woody and bitter, not sweet.</p>'}
    assert 'drug___adulterants' in importer.TABLES and 'drug___adulterants' in importer.DRUG_SECTION_TABLES
    assert importer.section_note_contexts()['drug___adulterants'] == ['ADULTERANTS']
    assert importer.PLACEHOLDER_MAIN['drug___adulterants'] == ('adulterant_name',)


def test_an_adulterant_is_matched_by_its_name_against_the_admins():
    assert admin_rows.row_keys('adulterants', {'name': 'Abrus precatorius'}) == ['abrus precatorius']
    assert 'adulterants' in admin_rows.LIST_SECTIONS
    assert admin_rows.MAIN_CELL['adulterants'] == ('name',)
    assert importer.KEY_COLUMNS['adulterants'] == {'name': 'adulterant_name'}


def test_the_part_used_group_is_both_keys_and_description_has_no_element_targets():
    assert sections.keys('parts_used') == ('parts_used', 'adulterants')
    assert sections.targets('parts_used') == ['parts_used', 'adulterants']
    assert sections.targets('description') == ['description']
    assert sections.owns('parts_used', 'adulterants[0].name: one name per cell')
    assert sections.owns('parts_used', 'adulterants is empty with no `searched` line')
    assert not sections.owns('parts_used', 'description[0]: x')
    assert sections.owns('description', 'description: 401 words in all')


def test_restrict_keeps_the_adulterants_with_the_part_used_group():
    d = doc(adulterants=[adulterant()])
    kept = sections.restrict(d, 'parts_used')
    assert kept['adulterants'] and kept['parts_used'] and kept['description'] == []
    assert sections.restrict(d, 'description')['adulterants'] == []


# ---- the SQL files ----------------------------------------------------------------------------

def read(*parts):
    with open(os.path.join(DEMO, *parts), encoding='utf-8', newline='') as f:
        return f.read()


@pytest.mark.parametrize('name', ['schema.sql', 'ai_import.sql'])
def test_the_database_has_the_adulterants_table(name):
    sql = read('db', name)
    assert 'drug___adulterants' in sql
    for column in ('single_drug_id', 'adulterant_name', 'scientific_name', 'common_name', 'part_used',
                   'adulterant_description'):
        assert column in sql.split('drug___adulterants', 1)[1][:900], column


def test_the_import_script_creates_the_table_only_when_it_is_missing():
    sql = read('db', 'ai_import.sql')
    assert 'CREATE TABLE IF NOT EXISTS drug___adulterants' in sql
