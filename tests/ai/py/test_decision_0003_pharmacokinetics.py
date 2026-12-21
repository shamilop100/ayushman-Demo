"""Decision record 0003, section 13 (ai_research/decisions/0003-context/pharmacokinetics.md): Pharmacokinetics is one
table, Parameter | Whole drug or phytochemical | Finding | Evidence | Reference. Pure tests (no database, no web) on
the gate's pieces; the public table is tests/web/test_drug_page_pharmacokinetics_table.py.

  .venv\\Scripts\\python -m pytest tests/ai/py/test_decision_0003_pharmacokinetics.py -q
"""
import copy
import json
import os

import pytest

from drugai import export, research, schema, wording

from fixtures import manjista_as, well_sourced

SOURCE = {'url': 'https://pubmed.ncbi.nlm.nih.gov/31883475/', 'label': 'J Ethnopharmacol 2020, PMID 31883475'}


def note(html, sources=None):
    return {'heading': '', 'html': html, 'photo': '', 'photo_tag': '', 'evidence': 'evidence-based',
            'sources': [dict(SOURCE)] if sources is None else sources}


def row(index_sort=0, subject='Whole drug', evidence_level='(RCT, Level 1b)', html='<p>Poorly absorbed.</p>',
        sources=None):
    return {'heading': '', 'index_sort': index_sort, 'subject': subject, 'evidence_level': evidence_level,
            'evidence': 'evidence-based', 'sources': [], 'notes': [note(html, sources)]}


def doc(*rows):
    d = well_sourced(manjista_as('Testkin', 'Testia kinetica'))
    d['pharmacokinetics'] = [copy.deepcopy(r) for r in rows]
    return d


def paths(problems):
    return [p for p, _ in problems]


def messages(problems, prefix):
    return [m for p, m in problems if p.startswith(prefix)]


def lists(**changes):
    return dict(wording.load(), **changes)


# ---- the table and its columns -----------------------------------------------------------------

def test_every_pharmacokinetics_heading_is_a_table_row_with_the_same_two_columns():
    """E14.15 ("stays heading + notes") is replaced: all ten parameters are rows of one table."""
    for index in range(10):
        assert export.table_columns('pharmacokinetics', index) == ('subject', 'evidence_level'), index
    assert export.all_table_columns('pharmacokinetics') == ('subject', 'evidence_level')


def test_the_schema_requires_the_two_columns():
    pk = schema.load()['properties']['pharmacokinetics']['items']
    assert 'subject' in pk['required'] and 'evidence_level' in pk['required']
    assert pk['properties']['subject']['type'] == 'string'


def test_a_row_without_a_subject_fails():
    problems = research.pharmacokinetics_table_problems(doc(row(subject='')))
    assert 'pharmacokinetics[0].subject' in paths(problems)
    assert 'Whole drug' in messages(problems, 'pharmacokinetics[0].subject')[0]


def test_a_subject_is_whole_drug_or_a_phytochemical_in_full():
    for subject in ('Whole drug', 'Glycyrrhizin (GZ)', '18beta-Glycyrrhetinic acid'):
        assert research.pharmacokinetics_table_problems(doc(row(subject=subject))) == [], subject
    # G10: an abbreviation on its own is refused in a table cell by the shared check
    found = wording.abbreviation_problems(doc(row(subject='GZ')), lists())
    assert 'pharmacokinetics[0].subject' in paths(found)


def test_a_subject_holds_one_name():
    found = wording.one_name_problems(doc(row(subject='Glycyrrhizin (GZ) and glycyrrhetinic acid')), lists())
    assert 'pharmacokinetics[0].subject' in paths(found)
    assert wording.one_name_problems(doc(row(subject='Whole drug')), lists()) == []


def test_every_row_carries_an_ocebm_evidence_label():
    assert research.pharmacokinetics_table_problems(doc(row(evidence_level=''))) != []
    bad = research.pharmacokinetics_table_problems(doc(row(evidence_level='(RCT, Level 5)')))
    assert 'pharmacokinetics[0].evidence_level' in paths(bad)
    assert 'OCEBM' in messages(bad, 'pharmacokinetics[0].evidence_level')[0]
    assert research.pharmacokinetics_table_problems(doc(row(evidence_level='(Coh, Level 2b)'))) == []


def test_the_note_is_the_finding_and_needs_no_whole_drug_start():
    """G5 is kept, but this section says it in the subject column, so the Finding starts with the finding."""
    d = doc(row(html='<p>Poorly absorbed from the gastrointestinal tract.</p>'))
    assert [p for p in paths(research.pharmacology_block_problems(d)) if p.startswith('pharmacokinetics')] == []


# ---- whole drug first, then one or two phytochemicals ------------------------------------------

def test_whole_drug_rows_come_before_the_phytochemical_rows_of_the_same_parameter():
    good = doc(row(subject='Whole drug'), row(subject='Glycyrrhizin (GZ)'))
    assert research.pharmacokinetics_table_problems(good) == []
    bad = doc(row(subject='Glycyrrhizin (GZ)'), row(subject='Whole drug'))
    assert 'pharmacokinetics[1]' in paths(research.pharmacokinetics_table_problems(bad))
    # another parameter starts again
    ok = doc(row(index_sort=0, subject='Glycyrrhizin (GZ)'), row(index_sort=1, subject='Whole drug'))
    assert research.pharmacokinetics_table_problems(ok) == []


def test_at_most_two_phytochemicals_in_the_section():
    two = doc(row(subject='Glycyrrhizin (GZ)'), row(index_sort=1, subject='Glycyrrhetinic acid (GA)'),
              row(index_sort=2, subject='Glycyrrhizin (GZ)'))
    assert research.pharmacokinetics_table_problems(two) == []
    three = copy.deepcopy(two)
    three['pharmacokinetics'].append(row(index_sort=3, subject='Liquiritigenin'))
    problems = research.pharmacokinetics_table_problems(three)
    assert 'pharmacokinetics[3].subject' in paths(problems)
    assert 'two' in messages(problems, 'pharmacokinetics[3].subject')[0]


# ---- the evidence behind a row -----------------------------------------------------------------

def test_animal_data_only_where_no_human_study_stands_for_that_parameter_and_subject():
    animal = row(evidence_level='(Animal, Level 5)', html='<p>Peak plasma level 2 h after the extract, rats.</p>')
    assert research.pharmacokinetics_table_problems(doc(animal)) == [], 'animal data fill an empty parameter (E7)'
    both = doc(row(), animal)
    problems = research.pharmacokinetics_table_problems(both)
    assert 'pharmacokinetics[1]' in paths(problems)
    assert 'human' in messages(problems, 'pharmacokinetics[1]')[0]
    # a human study of the whole drug leaves a phytochemical's animal data alone
    other = doc(row(), dict(animal, subject='Glycyrrhizin (GZ)'))
    assert research.pharmacokinetics_table_problems(other) == []


def test_an_isolated_compound_study_supports_a_phytochemical_row_but_never_the_whole_drug():
    html = '<p>Half-life 6 h after glycyrrhizin alone (isolated compound, not the crude drug).</p>'
    ok = doc(row(index_sort=9, subject='Glycyrrhizin (GZ)', html=html))
    assert research.isolated_compound_problems(ok) == []
    bad = doc(row(index_sort=9, subject='Whole drug', html=html))
    assert 'pharmacokinetics[0].notes[0]' in paths(research.isolated_compound_problems(bad))
    # the rule stands in the other sections
    d = doc()
    d['pharmacodynamics'][0]['notes'][0]['html'] = html
    assert 'pharmacodynamics[0].notes[0]' in paths(research.isolated_compound_problems(d))


# ---- word limit --------------------------------------------------------------------------------

def test_each_finding_is_under_a_hundred_words():
    limits = [limit for limit in wording.load()['word_limits']
              if limit['where'].startswith('pharmacokinetics')]
    assert limits, 'the Finding limit is registered in ai_research/wording.json'
    assert [limit['max'] for limit in limits] == [100] and [limit['per'] for limit in limits] == ['cell']
    long = '<p>%s</p>' % ' '.join(['absorbed'] * 101)
    problems = wording.word_limit_problems(doc(row(html=long)), lists())
    assert 'pharmacokinetics[0].notes[0].html' in paths(problems)
    assert wording.word_limit_problems(doc(row()), lists()) == []


# ---- the database columns ----------------------------------------------------------------------

def read(path):
    with open(os.path.join(os.path.dirname(__file__), '..', '..', '..', path), encoding='utf-8') as f:
        return f.read()


def test_the_new_columns_are_in_both_sql_files():
    ai_import = read('db/ai_import.sql')
    assert "table_name = 'drug___pharmacokinetics' AND column_name = 'subject'" in ai_import, 'guarded ALTER TABLE'
    assert 'ALTER TABLE drug___pharmacokinetics ADD COLUMN subject' in ai_import
    assert 'evidence_level' in ai_import
    kinetics = read('db/schema.sql').split('CREATE TABLE drug___pharmacokinetics')[1].split(';')[0]
    assert 'subject' in kinetics and 'evidence_level' in kinetics


def test_the_admin_form_has_a_field_for_each_column():
    add = read('web/phpsite/jinja2/php/Admin/Drugs/front_end/Pharmacokinetics/modal_pharmacokinetics.php')
    edit = read('web/phpsite/jinja2/php/Admin/Drugs/front_end/ajax_for_editing_notes.php')
    for field in ('pk_subject', 'pk_evidence_level'):
        assert field in add, field
        assert field in edit, field
