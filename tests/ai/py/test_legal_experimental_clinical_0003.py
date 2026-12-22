"""Decision record 0003, sections 10, 11 and 20 (ai_research/decisions/0003-context/experimental_pharmacology.md,
clinical_pharmacology.md, legal_status.md): Experimental and Clinical pharmacology as tables with their own columns,
and Legal status with its Classification Name. Pure tests (no database, no web); the public pages are
tests/web/test_legal_experimental_clinical_pages.py.

  .venv\\Scripts\\python -m pytest tests/ai/py/test_legal_experimental_clinical_0003.py -q
"""
import copy
import os

from drugai import export, pharmacology_tables, research, schema, validation, wording

from fixtures import manjista_as, well_sourced

SOURCE = {'url': 'https://pubmed.ncbi.nlm.nih.gov/30117204/', 'label': 'Phytother Res 2018, PMID 30117204'}


def note(html='<p>Learning and memory improved.</p>', sources=None):
    return {'heading': '', 'html': html, 'photo': '', 'photo_tag': '', 'evidence': 'evidence-based',
            'sources': [dict(SOURCE)] if sources is None else sources}


def experimental(**changes):
    row = {'heading': 'Memory-enhancing activity', 'model': 'Mice, in vivo', 'preparation': 'Aqueous root extract',
           'dose': '150 mg/kg orally for 7 days', 'evidence_level': '(Animal, Level 5)',
           'conclusion': 'Improved memory in mice.', 'evidence': 'evidence-based', 'sources': [], 'notes': [note()]}
    row.update(changes)
    return row


def clinical(**changes):
    row = {'heading': 'Functional dyspepsia', 'subject': 'Adults with functional dyspepsia, 100 subjects',
           'preparation': 'Standardised root extract 75 mg twice daily', 'route': 'Oral',
           'evidence_base': 'Randomised, double-blind, placebo-controlled trial, 30 days',
           'evidence_level': '(RCT, Level 1b)', 'grade_basis': 'Blinded, placebo-controlled, adequate size.',
           'conclusion': 'Reduced symptom scores.', 'evidence': 'evidence-based', 'sources': [],
           'notes': [note('<p>Symptom scores fell more than with placebo.</p>')]}
    row.update(changes)
    return row


def legal(**changes):
    row = {'classification_name': 'IUCN Red List category', 'legal_status': 'Least Concern',
           'authority': 'IUCN Red List via GBIF', 'parts_used': 'Whole plant', 'evidence': 'evidence-based',
           'sources': [{'url': 'https://api.gbif.org/v1/species/1/iucnRedListCategory', 'label': 'GBIF, IUCN category'}],
           'notes': [note('<p>Least Concern.</p>', [{'url': 'https://api.gbif.org/v1/species/1/iucnRedListCategory',
                                                      'label': 'GBIF, IUCN category'}])]}
    row.update(changes)
    return row


def doc(experimental_rows=(), clinical_rows=(), legal_rows=()):
    d = well_sourced(manjista_as('Testkin', 'Testia kinetica'))
    d['experimental_pharmacology'] = [copy.deepcopy(r) for r in experimental_rows]
    d['clinical_pharmacology'] = [copy.deepcopy(r) for r in clinical_rows]
    d['legal_status'] = [copy.deepcopy(r) for r in legal_rows]
    return d


def paths(problems):
    return [p for p, _ in problems]


def messages(problems, path):
    return [m for p, m in problems if p == path]


def lists():
    return wording.load()


def read(path):
    with open(os.path.join(os.path.dirname(__file__), '..', '..', '..', path), encoding='utf-8') as f:
        return f.read()


# ---- the columns -------------------------------------------------------------------------------

def test_the_columns_of_each_section():
    assert export.PHARMACOLOGY_COLUMNS['experimental_pharmacology'] == (
        'model', 'preparation', 'dose', 'evidence_level', 'conclusion')
    assert export.PHARMACOLOGY_COLUMNS['clinical_pharmacology'] == (
        'subject', 'preparation', 'route', 'evidence_base', 'evidence_level', 'grade_basis', 'conclusion')


def test_the_schema_knows_the_new_fields():
    whole = schema.load()
    props = whole['properties']
    for key, columns in export.PHARMACOLOGY_COLUMNS.items():
        item = whole['definitions'][props[key]['items']['$ref'].split('/')[-1]]['properties']
        for column in columns:
            assert item[column]['type'] == 'string', (key, column)
    assert props['legal_status']['items']['properties']['classification_name']['type'] == 'string'


def test_the_claim_core_of_each_row_holds_what_the_row_says():
    for field in ('model', 'preparation', 'dose'):
        assert field in validation.core_fields('experimental_pharmacology')
    for field in ('subject', 'preparation', 'route'):
        assert field in validation.core_fields('clinical_pharmacology')
    assert 'classification_name' in validation.core_fields('legal_status')


# ---- Experimental pharmacology (§10) -----------------------------------------------------------

def test_a_complete_experimental_row_passes():
    assert pharmacology_tables.problems(doc([experimental()])) == []


def test_an_experimental_row_needs_its_model_preparation_conclusion_and_evidence_level():
    for field in ('model', 'preparation', 'conclusion', 'evidence_level', 'heading'):
        found = pharmacology_tables.problems(doc([experimental(**{field: ''})]))
        assert 'experimental_pharmacology[0].' + field in paths(found), field


def test_the_dose_may_be_empty_because_a_source_may_give_none():
    assert pharmacology_tables.problems(doc([experimental(dose='')])) == []


def test_an_experimental_row_is_an_animal_or_in_vitro_finding():
    assert pharmacology_tables.problems(doc([experimental(evidence_level='(In vitro, Level 5)')])) == []
    human = pharmacology_tables.problems(doc([experimental(evidence_level='(RCT, Level 1b)')]))
    assert 'experimental_pharmacology[0].evidence_level' in paths(human)
    assert 'animal' in messages(human, 'experimental_pharmacology[0].evidence_level')[0].lower()
    # the OCEBM table still holds
    wrong = pharmacology_tables.problems(doc([experimental(evidence_level='(Animal, Level 1b)')]))
    assert 'experimental_pharmacology[0].evidence_level' in paths(wrong)


def test_the_result_is_a_note_with_its_source_as_the_reference():
    none = pharmacology_tables.problems(doc([experimental(notes=[])]))
    assert 'experimental_pharmacology[0].notes' in paths(none)
    unsourced = pharmacology_tables.problems(doc([experimental(notes=[note(sources=[])])]))
    assert 'experimental_pharmacology[0].notes[0]' in paths(unsourced)


# ---- Clinical pharmacology (§11) ---------------------------------------------------------------

def test_a_complete_clinical_row_passes():
    assert pharmacology_tables.problems(doc(clinical_rows=[clinical()])) == []


def test_a_clinical_row_needs_every_column_but_the_note_is_its_summary():
    for field in ('subject', 'preparation', 'route', 'evidence_base', 'evidence_level', 'grade_basis', 'conclusion',
                  'heading'):
        found = pharmacology_tables.problems(doc(clinical_rows=[clinical(**{field: ''})]))
        assert 'clinical_pharmacology[0].' + field in paths(found), field
    assert 'clinical_pharmacology[0].notes' in paths(pharmacology_tables.problems(doc(clinical_rows=[clinical(notes=[])])))


def test_a_clinical_row_is_a_human_study():
    for label in ('(SR/MA, Level 1a)', '(RCT, Level 1b)', '(Coh, Level 2b)', '(CR, Level 4)'):
        assert pharmacology_tables.problems(doc(clinical_rows=[clinical(evidence_level=label)])) == [], label
    animal = pharmacology_tables.problems(doc(clinical_rows=[clinical(evidence_level='(Animal, Level 5)')]))
    assert 'clinical_pharmacology[0].evidence_level' in paths(animal)
    assert 'human' in messages(animal, 'clinical_pharmacology[0].evidence_level')[0].lower()
    assert 'clinical_pharmacology[0].evidence_level' in paths(
        pharmacology_tables.problems(doc(clinical_rows=[clinical(evidence_level='(EO, Level 5)')])))


# ---- 250 words for the whole section -----------------------------------------------------------

def test_the_limits_are_registered_in_wording_json():
    limits = {limit['where'].split('\\')[0]: limit for limit in lists()['word_limits']
              if limit['where'].startswith(('experimental_pharmacology', 'clinical_pharmacology', 'legal_status'))}
    assert limits['experimental_pharmacology']['max'] == 250 and limits['experimental_pharmacology']['per'] == 'all'
    assert limits['clinical_pharmacology']['max'] == 250 and limits['clinical_pharmacology']['per'] == 'all'
    assert limits['legal_status']['max'] == 3 and limits['legal_status']['per'] == 'cell'


def test_experimental_pharmacology_is_under_250_words_in_all():
    twelve = ' '.join(['mice'] * 12)
    rows = [experimental(heading='Activity %d' % i, conclusion=twelve, notes=[note('<p>%s</p>' % twelve)])
            for i in range(8)]
    assert wording.word_limit_problems(doc(rows[:4]), lists()) == []
    found = wording.word_limit_problems(doc(rows), lists())
    assert 'experimental_pharmacology' in paths(found)
    assert '250' in messages(found, 'experimental_pharmacology')[0]


def test_clinical_pharmacology_is_under_250_words_in_all():
    twenty = ' '.join(['improved'] * 20)
    rows = [clinical(heading='Condition %d' % i, grade_basis=twenty, notes=[note('<p>%s</p>' % twenty)])
            for i in range(8)]
    assert wording.word_limit_problems(doc(clinical_rows=rows[:2]), lists()) == []
    assert 'clinical_pharmacology' in paths(wording.word_limit_problems(doc(clinical_rows=rows), lists()))


def test_the_evidence_label_and_the_reference_do_not_count_as_words():
    rows = [experimental(heading='Activity %d' % i) for i in range(3)]
    assert wording.word_limit_problems(doc(rows), lists()) == []


# ---- Legal status (§20) ------------------------------------------------------------------------

def test_a_legal_status_row_names_its_classification():
    assert research.legal_status_problems(doc(legal_rows=[legal()])) == []
    found = research.legal_status_problems(doc(legal_rows=[legal(classification_name='')]))
    assert 'legal_status[0].classification_name' in paths(found)


def test_a_classification_name_is_one_name():
    found = wording.one_name_problems(doc(legal_rows=[legal(classification_name='IUCN + CITES')]), lists())
    assert 'legal_status[0].classification_name' in paths(found)
    assert wording.one_name_problems(doc(legal_rows=[legal()]), lists()) == []


def test_the_classification_status_is_two_or_three_words():
    ok = ['Least Concern', 'Appendix II', 'Schedule E1']
    for status in ok:
        assert wording.word_limit_problems(doc(legal_rows=[legal(legal_status=status)]), lists()) == [], status
    found = wording.word_limit_problems(doc(legal_rows=[legal(legal_status='Generally recognized as safe, affirmed')]),
                                        lists())
    assert 'legal_status[0].legal_status' in paths(found)


def test_the_classification_name_helps_the_source_check_and_not_listed_still_fails():
    cites = legal(classification_name='CITES Trade Regulation', legal_status='Appendix II', authority='CITES appendices')
    found = research.legal_status_problems(doc(legal_rows=[cites]))
    assert 'legal_status[0]' in paths(found), 'CITES must cite cites.org, not GBIF'
    absent = research.legal_status_problems(doc(legal_rows=[legal(legal_status='Not listed')]))
    assert 'legal_status[0]' in paths(absent)


# ---- the database ------------------------------------------------------------------------------

def test_the_new_columns_are_in_both_sql_files():
    ai_import, schema_sql = read('db/ai_import.sql'), read('db/schema.sql')
    for table, columns in (('drug___experimental_pharmacology', ('model', 'preparation', 'dose', 'evidence_level', 'conclusion')),
                           ('drug___clinical_pharmacology', ('subject', 'preparation', 'route', 'evidence_base',
                                                              'evidence_level', 'grade_basis', 'conclusion')),
                           ('drug___legal_status', ('classification_name',))):
        first = columns[0]
        assert "table_name = '%s' AND column_name = '%s'" % (table, first) in ai_import, table
        assert 'ALTER TABLE %s ADD COLUMN %s' % (table, first) in ai_import, table
        block = schema_sql.split('CREATE TABLE %s ' % table)[1].split('ENGINE=')[0]
        for column in columns:
            assert column in block, (table, column)


def test_the_importer_and_the_export_carry_the_columns():
    importer = read('tools/ai/drugai/importer.py')
    for column in ('classification_name', 'PHARMACOLOGY_COLUMNS'):
        assert column in importer, column


def test_the_admin_forms_have_a_field_for_each_column():
    folder = 'web/phpsite/jinja2/php/Admin/Drugs/front_end/'
    edit = read(folder + 'ajax_for_editing_notes.php')
    for field in ('exp_model', 'exp_preparation', 'exp_dose', 'exp_evidence_level', 'exp_conclusion',
                  'clin_subject', 'clin_preparation', 'clin_route', 'clin_evidence_base', 'clin_evidence_level',
                  'clin_grade_basis', 'clin_conclusion'):
        assert field in edit, field
    assert 'legal_status_classification_name' in read(folder + 'Legal_Status/modal_legal_status.php')
    assert 'legal_status_classification_name' in read(folder + 'Legal_Status/ajax_for_modalEdit_legal_status.php')


def test_the_first_column_of_experimental_and_clinical_is_one_name():
    """X1 and G4: one activity or one condition per row."""
    found = wording.one_name_problems(doc(experimental_rows=[experimental(heading='Anti-ulcer and antioxidant activity')],
                                          clinical_rows=[clinical(heading='Dyspepsia, gastritis')]), lists())
    assert 'experimental_pharmacology[0].heading' in paths(found) and 'clinical_pharmacology[0].heading' in paths(found)
    assert wording.one_name_problems(doc(experimental_rows=[experimental()], clinical_rows=[clinical()]), lists()) == []


def test_the_new_cells_write_the_full_name_first():
    """E14.12 / G10 on the new Experimental and Clinical cells: "Glycyrrhizin (GZ)", never "GZ" alone."""
    found = wording.abbreviation_problems(doc(experimental_rows=[experimental(preparation='GZ given orally')],
                                              clinical_rows=[clinical(subject='Adults with GERD')]), lists())
    assert 'experimental_pharmacology[0].preparation' in paths(found), found
    assert 'clinical_pharmacology[0].subject' in paths(found), found
    ok = wording.abbreviation_problems(doc(experimental_rows=[experimental(preparation='Glycyrrhizin (GZ) given orally')],
                                           clinical_rows=[clinical()]), lists())
    assert [p for p in paths(ok) if p.startswith(('experimental', 'clinical'))] == [], ok
