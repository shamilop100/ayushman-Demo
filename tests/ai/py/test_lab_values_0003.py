"""Decision record 0003, section 19: Lab values (ai_research/decisions/0003-context/lab_values.md). Pure tests (no
database): the gate's rules in drugai/lab_values.py, the measured-value rule (E14.10) per Heading and Subheading, the
word limit, the schema, the importer's row, the Admin form's index_sort and the public page's tables.

  .venv\\Scripts\\python -m pytest tests/ai/py/test_lab_values_0003.py -q
"""
import copy

import pytest

from drugai import export, importer, lab_values, research, schema, validation, wording

from fixtures import manjista_as, well_sourced

IDENTITY, PHYSICAL, CHEMICAL, FINGERPRINT, CONTAMINANTS = lab_values.HEADINGS
WHO = {'url': 'https://iris.who.int/handle/10665/44479', 'label': 'WHO, Quality control methods for herbal materials (2011)'}
API = {'url': '', 'label': 'Ayurvedic Pharmacopoeia of India, Part I, Vol. I, p. 169', 'page': 181, 'library': 'api-1-1'}


def note(html, sources=None):
    return {'heading': '', 'html': html, 'photo': '', 'photo_tag': '', 'evidence': 'evidence-based',
            'sources': [dict(WHO)] if sources is None else sources}


def lab(heading, sub_heading, test, value='Not more than 10 per cent', phytochemical='', sources=None, notes=None):
    return {'type': heading, 'sub_heading': sub_heading, 'phytochemical': phytochemical, 'part_used': 'Root',
            'test_for': test, 'test_name': test, 'reference_value': value, 'index_sort': None,
            'evidence': 'evidence-based', 'sources': [dict(API)] if sources is None else sources,
            'notes': [note('<p>Shows the inorganic matter left after burning, a measure of purity.</p>')]
            if notes is None else notes}


def doc(*rows):
    d = well_sourced(manjista_as('Testlab', 'Testia labii'))
    d['lab_values'] = list(rows)
    return d


def problems(d):
    return lab_values.problems(d, wording.load())


def paths(found):
    return [p for p, _ in found]


def good_rows():
    return [lab(IDENTITY, 'Macroscopic / Organoleptic Evaluation', 'Taste', 'Sweetish'),
            lab(PHYSICAL, 'Ash Values', 'Total ash'),
            lab(PHYSICAL, 'Ash Values', 'Acid-insoluble ash', 'Not more than 2.5 per cent'),
            lab(PHYSICAL, 'Extractive Values', 'Water-soluble extractive', 'Not less than 20 per cent'),
            lab(CHEMICAL, 'Assay of Marker Compounds', 'Glycyrrhizin', 'Not less than 2.5 per cent',
                phytochemical='Glycyrrhizin (GZ)'),
            lab(CONTAMINANTS, 'Heavy Metals / Toxic Elements', 'Lead', 'Not more than 10 ppm',
                notes=[note('<p>General limit for all herbal drugs (API, Appendix 2.3.4). Lead is a toxic metal '
                            'taken up from soil.</p>')])]


# ---- L1, L2: five Headings, a closed list of Subheadings ----------------------------------------

def test_the_five_headings_in_their_order():
    assert lab_values.HEADINGS == ('Identity and authentication', 'Physical constants',
                                   'Chemical and phytochemical profiling',
                                   'Chromatographic and spectroscopic fingerprinting', 'Contaminants and safety')


def test_every_heading_has_its_subheadings_in_wording_json():
    subs = lab_values.subheadings(wording.load())
    assert list(subs) == list(lab_values.HEADINGS)
    assert subs[IDENTITY][0] == 'Macroscopic / Organoleptic Evaluation'
    assert 'Ash Values' in subs[PHYSICAL] and 'Assay of Marker Compounds' in subs[CHEMICAL]
    assert 'HPTLC Fingerprint' in subs[FINGERPRINT] and 'Microbial Limit Tests' in subs[CONTAMINANTS]
    assert sum(len(v) for v in subs.values()) == 5 + 9 + 4 + 7 + 8


def test_a_bad_subheading_list_is_an_error():
    with pytest.raises(RuntimeError, match='lab_subheadings'):
        lab_values.subheadings(dict(wording.load(), lab_subheadings={'Physical Test': ['Ash Values']}))


def test_good_rows_pass():
    d = doc(*good_rows())
    assert problems(d) == []
    assert research.lab_value_problems(d) == []


def test_an_old_type_or_another_heading_fails():
    d = doc(lab('Physical Test', 'Ash Values', 'Total ash'))
    found = problems(d)
    assert paths(found) == ['lab_values[0].type'] and 'Identity and authentication' in found[0][1]


def test_a_subheading_off_its_headings_list_fails():
    d = doc(lab(PHYSICAL, 'Ash value', 'Total ash'), lab(PHYSICAL, 'TLC Profile', 'Rf value'))
    found = problems(d)
    assert paths(found) == ['lab_values[0].sub_heading', 'lab_values[1].sub_heading']
    assert 'Ash Values' in found[0][1], 'names the Heading\'s list'


# ---- L3: order -------------------------------------------------------------------------------

def test_rows_follow_the_heading_and_subheading_order():
    rows = good_rows()
    d = doc(rows[1], rows[0], *rows[2:])
    assert paths(problems(d)) == ['lab_values[1]']
    d = doc(rows[0], rows[3], rows[1], rows[2], *rows[4:])
    assert paths(problems(d)) == ['lab_values[2]', 'lab_values[3]'], 'Ash Values before Extractive Values'


# ---- L4: Name of Drug / Signature Phytochemical ----------------------------------------------

def test_a_marker_assay_names_its_phytochemical():
    rows = good_rows()
    rows[4]['phytochemical'] = ''
    found = problems(doc(*rows))
    assert paths(found) == ['lab_values[4].phytochemical']


def test_the_phytochemical_is_one_name_written_in_full():
    rows = good_rows()
    rows[4]['phytochemical'] = 'GZ'
    d = doc(*rows)
    assert 'lab_values[4].phytochemical' in paths(wording.abbreviation_problems(d, wording.load()))
    rows[4]['phytochemical'] = 'Glycyrrhizin and liquiritin'
    assert 'lab_values[4].phytochemical' in paths(wording.one_name_problems(doc(*rows), wording.load()))


def test_a_subheading_is_a_fixed_name_not_checked_for_abbreviations():
    d = doc(lab(FINGERPRINT, 'HPTLC Fingerprint', 'Glycyrrhizin', 'Band at Rf 0.35',
                phytochemical='Glycyrrhizin (GZ)'))
    assert 'lab_values[0].sub_heading' not in paths(wording.abbreviation_problems(d, wording.load()))


# ---- L7: a sourced note on every row; 60 words --------------------------------------------------

def test_every_row_has_a_note_with_its_own_source():
    rows = good_rows()
    rows[1]['notes'] = []
    rows[2]['notes'][0]['sources'] = []
    rows[3]['notes'][0]['html'] = '<p> </p>'
    found = problems(doc(*rows))
    assert paths(found) == ['lab_values[1].notes', 'lab_values[2].notes[0]', 'lab_values[3].notes']


def test_a_note_is_under_60_words():
    rows = good_rows()
    rows[1]['notes'][0]['html'] = '<p>%s</p>' % ' '.join(['word'] * 61)
    found = wording.word_limit_problems(doc(*rows), wording.load())
    assert paths(found) == ['lab_values[1].notes[0].html'] and 'over the limit of 60' in found[0][1]
    rows[1]['notes'][0]['html'] = '<p>%s</p>' % ' '.join(['word'] * 60)
    assert wording.word_limit_problems(doc(*rows), wording.load()) == []


# ---- L8, L9: general limits; measured values per Heading and Subheading -----------------------

def test_a_general_limit_only_under_contaminants_and_safety():
    rows = good_rows()
    rows[1]['notes'] = [note('<p>General limit for all herbal drugs (WHO). Ash shows purity.</p>')]
    found = problems(doc(*rows))
    assert paths(found) == ['lab_values[1].notes[0]'] and CONTAMINANTS in found[0][1]


def test_a_general_limit_is_a_limit_not_a_measured_value():
    rows = good_rows()
    rows[5]['sources'] = [dict(WHO)]     # WHO's guideline, not a pharmacopoeia
    assert research.lab_value_problems(doc(*rows)) == []


def test_measured_values_follow_the_limits_of_their_own_subheading():
    study = {'url': 'https://pubmed.ncbi.nlm.nih.gov/5/', 'label': 'J Test 2020, PMID 5'}
    measured = lab(PHYSICAL, 'Ash Values', 'Sulphated ash', '4.1 per cent', sources=[study],
                   notes=[note('<p>Measured in one sample, J Test 2020. Shows purity.</p>', [study])])
    rows = good_rows()
    d = doc(rows[0], rows[1], measured, rows[3])
    assert research.lab_value_problems(d) == [], 'a limit of another Subheading may follow a measured value'
    d = doc(rows[0], measured, rows[1])
    assert paths(research.lab_value_problems(d)) == ['lab_values[2]'], 'a limit after a measured one, same Subheading'


# ---- the gate, schema, validator, importer, Admin form, page --------------------------------

def test_the_gate_reports_lab_value_problems(tmp_path):
    from fixtures import run_script, write_json, api_library_fixture
    d = doc(*good_rows())
    d['lab_values'][0]['type'] = 'Physical Test'
    state = write_json(tmp_path, 'state.json', {'schema_version': 1, 'drugs': []})
    code, out, err = run_script('check_research.py', [write_json(tmp_path, 'testia-labii.json', d), '--state', state,
                                                      '--library', api_library_fixture(tmp_path)])
    assert code == 1 and 'lab_values[0].type: ' in out + err, out + err


def test_schema_takes_the_new_fields():
    s = schema.load()
    d = doc(*good_rows())
    assert schema.validate(d, s) == []
    bad = copy.deepcopy(d)
    bad['lab_values'][0]['type'] = 'Smell Test'
    assert schema.validate(bad, s) != []


def test_validator_keeps_heading_subheading_and_phytochemical_as_core():
    assert {'type', 'sub_heading', 'phytochemical'} <= set(validation.CORE['lab_values'])


def test_importer_stores_the_new_columns_and_the_headings_index_sort():
    table, context, columns, _ = importer.structured_sections()['lab_values']
    row = columns(lab(CHEMICAL, 'Assay of Marker Compounds', 'Glycyrrhizin', phytochemical='Glycyrrhizin (GZ)'), None)
    assert (table, context) == ('drug___lab_values', 'LAB VALUES')
    assert row['type'] == CHEMICAL and row['sub_heading'] == 'Assay of Marker Compounds'
    assert row['phytochemical'] == 'Glycyrrhizin (GZ)' and row['index_sort'] == 10
    old = dict(lab(PHYSICAL, '', 'Total ash'), type='Physical Test')
    del old['sub_heading'], old['phytochemical']        # an older Drug file
    row = columns(old, None)
    assert row['index_sort'] == 0 and row['sub_heading'] is None and row['phytochemical'] is None


def test_index_sort_of_headings_after_the_old_types():
    assert [export.lab_index(h) for h in lab_values.HEADINGS] == [8, 9, 10, 11, 12]
    assert export.lab_index('Physical Test') == 0 and export.lab_index('Smell Test') == 7


def test_export_reads_the_new_columns():
    raw_row = {'id': 1, 'type': CHEMICAL, 'sub_heading': 'Assay of Marker Compounds', 'phytochemical': 'Glycyrrhizin (GZ)',
               'part_used': 'Root', 'test_for': 'Glycyrrhizin', 'test_name': 'Glycyrrhizin', 'refrence_value': 'x',
               'index_sort': 10}
    row = export.lab_value_fields(raw_row)
    assert row['sub_heading'] == 'Assay of Marker Compounds' and row['phytochemical'] == 'Glycyrrhizin (GZ)'
    del raw_row['sub_heading'], raw_row['phytochemical']    # a database before db/ai_import.sql
    row = export.lab_value_fields(raw_row)
    assert row['sub_heading'] == '' and row['phytochemical'] == ''
