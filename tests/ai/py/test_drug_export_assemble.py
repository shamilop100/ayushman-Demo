"""Tests for export.assemble(): raw demo DB rows for one Drug -> Drug JSON (format v1).
Pure: no database. Fixture rows mirror seed.sql (Manjista). Port of tests/ai/test_drug_export_assemble.php
(one test per PHP check, 33).
"""
import copy
import json

import pytest

from drugai import export, php, schema


def same(expected, actual):
    """PHP ===: equal values, same types and the same key order (checked through PHP's json_encode)."""
    assert expected == actual
    assert php.json_encode(expected) == php.json_encode(actual)


def note_row(ref_table, ref_id, context, heading, html, extra=None):
    row = {
        'id': None, 'heading': heading, 'notes': html, 'link': None, 'link_word': None,
        'photo': None, 'photo_tag': None, 'ref_tableName': ref_table, 'ref_id': ref_id, 'context': context,
    }
    row.update(extra or {})
    return row


def n(heading, html, photo='', tag='', sources=None):
    return {'heading': heading, 'html': html, 'photo': photo, 'photo_tag': tag, 'evidence': '',
            'sources': sources if sources is not None else []}


def minimal_raw():
    return {
        'drug': {'id': 1, 'drug_Name': 'Manjista', 'icon_Image': 'images/x.png', 'origin': 'Plant',
                 'family_Name': 'Rubiaceae', 'image_tag': 'tag', 'strength': None},
        'names': [
            {'drug_id': 1, 'language': 0, 'name': 'Indian Madder'},
            {'drug_id': 1, 'language': 0, 'name': 'Madder'},
            {'drug_id': 1, 'language': 1, 'name': 'Rubia cordifolia'},
            {'drug_id': 1, 'language': 1, 'name': 'Rubia manjith'},
            {'drug_id': 1, 'language': 2, 'name': 'Manjishtha'},
            {'drug_id': 1, 'language': 6, 'name': 'Manjetti'},
        ],
        'parts': {},
        'efficacy': {},
        'rows': {},
        'notes': [],
    }


# ---- core + names --------------------------------------------------------

def test_schema_version_is_1():
    same(1, export.assemble(minimal_raw())['schema_version'])


def test_drug_core():
    same({
        'display_name': 'Manjista',
        'common_name': 'Indian Madder',
        'scientific_name': 'Rubia cordifolia',
        'synonyms': ['Rubia manjith'],
        'family': 'Rubiaceae',
        'origin': 'Plant',
        'strength': '',
        'sources': [],
    }, export.assemble(minimal_raw())['drug'])


def test_names_per_language_language_1_excluded_empty_languages_blank():
    same({
        '0': [{'value': 'Indian Madder', 'sources': []}, {'value': 'Madder', 'sources': []}],
        '2': [{'value': 'Manjishtha', 'sources': []}],
        '3': [], '4': [], '5': [],
        '6': [{'value': 'Manjetti', 'sources': []}],
    }, export.assemble(minimal_raw())['names'])


def _no_names_doc():
    raw = minimal_raw()
    raw['names'] = []
    return export.assemble(raw)


def test_no_names_common_name_falls_back_to_drug_name():
    same('Manjista', _no_names_doc()['drug']['common_name'])


def test_no_names_scientific_name_blank():
    same('', _no_names_doc()['drug']['scientific_name'])


# ---- drug-level notes: description + medical uses notes -------------------

@pytest.fixture
def notes_doc():
    raw = minimal_raw()
    raw['notes'] = [
        note_row('drug___single_drug', 1, 'SINGLE DRUG NOTES', 'Description', '<p>About Manjista.</p>',
                 {'link': 'https://example.invalid/1', 'link_word': 'Link 1', 'photo': '../images/No_Image.png'}),
        note_row('drug___single_drug', 1, 'SINGLE DRUG NOTES', 'Habitat', '<p>Hills.</p>',
                 {'photo': '../images/General/a.png', 'photo_tag': 'plant'}),
        note_row('drug___medical_uses', 1, 'MEDICAL USES NOTES', 'Unani', '<p>Unani note.</p>'),
        note_row('drug___natural_content', 1, 'NATURAL CONTENT NOTES', 'General note', '<p>Anthraquinones.</p>'),
        # other Drug / other context: must not leak in
        note_row('drug___single_drug', 2, 'SINGLE DRUG NOTES', 'Other', '<p>Other drug.</p>'),
        note_row('drug___medical_uses', 1, 'MEDICAL USERS', 'Note', '<p>row note</p>'),
    ]
    return export.assemble(raw)


def test_description_single_drug_notes_link_to_source_no_image_photo_blank(notes_doc):
    same([
        {'heading': 'Description', 'html': '<p>About Manjista.</p>', 'photo': '', 'photo_tag': '', 'evidence': '',
         'sources': [{'url': 'https://example.invalid/1', 'label': 'Link 1'}]},
        {'heading': 'Habitat', 'html': '<p>Hills.</p>', 'photo': '../images/General/a.png', 'photo_tag': 'plant',
         'evidence': '', 'sources': []},
    ], notes_doc['description'])


def test_medical_uses_notes_with_ref_id_drug_id(notes_doc):
    same([
        {'heading': 'Unani', 'html': '<p>Unani note.</p>', 'photo': '', 'photo_tag': '', 'evidence': '', 'sources': []},
    ], notes_doc['medical_uses_notes'])


def test_natural_content_notes_with_ref_id_drug_id(notes_doc):
    """Decision record 0002, E14.2: the Natural contents general note hangs off the Drug, as Medical uses notes."""
    same([
        {'heading': 'General note', 'html': '<p>Anthraquinones.</p>', 'photo': '', 'photo_tag': '', 'evidence': '',
         'sources': []},
    ], notes_doc['natural_content_notes'])


# ---- structured rows: parts used, natural content, medical uses -----------

def structured_raw():
    raw = minimal_raw()
    raw['parts'] = {1: 'Root', 2: 'Stem'}
    raw['efficacy'] = {10: ['High', 'Moderate']}
    raw['rows'] = {
        'drug___part_used': [
            {'id': 5, 'single_drug_id': 1, 'part_used_id': 1, 'name_of_partUsed': 'Root', 'property_partUsed': '<p>Bitter.</p>'},
        ],
        'drug___natural_content': [
            {'id': 7, 'single_drug_id': 1, 'type': '1', 'category': 'Anthraquinone', 'sub_category': None,
             'phyto_chemical': 'Purpurin', 'parts_used': 'Root', 'range_of_value': '0.5 %'},
        ],
        'drug___medical_uses': [
            {'id': 10, 'single_drug_id': 1, 'medical_use_Type': '0', 'type': '2', 'diseases': 'Skin disease',
             'disease_condition': 'Eczema', 'part_used_id': '2', 'ROA': 'Oral', 'dosage_form': 'Powder',
             'dosage': '1-3 g', 'referene': 'Charaka Samhita'},
            {'id': 11, 'single_drug_id': 1, 'medical_use_Type': None, 'type': None, 'diseases': 'X',
             'disease_condition': None, 'part_used_id': None, 'ROA': None, 'dosage_form': None,
             'dosage': None, 'referene': 'https://pubmed.ncbi.nlm.nih.gov/1/'},
        ],
    }
    raw['notes'] = [
        note_row('drug___part_used', 5, 'PARTS USED NOTES', 'Parts used', '<p>Main.</p>'),
        note_row('drug___part_used', 5, 'PARTS USED NOTES ADDITIONAL', 'More', '<p>Extra.</p>'),
        note_row('drug___natural_content', 7, 'NATURAL CONTENT', 'Note', '<p>NC.</p>'),
        note_row('drug___medical_uses', 10, 'MEDICAL USERS', 'Note', '<p>MU.</p>'),
        # MEDICAL USES NOTES with ref_id 10 is a drug-level note of Drug 10, not of medical use 10
        note_row('drug___medical_uses', 10, 'MEDICAL USES NOTES', 'Unani', '<p>not mine</p>'),
        # likewise NATURAL CONTENT NOTES with ref_id 7 is Drug 7's general note, not natural content row 7's
        note_row('drug___natural_content', 7, 'NATURAL CONTENT NOTES', 'General note', '<p>not mine</p>'),
    ]
    return raw


def test_parts_used_row_part_via_lookup_notes_and_additional_notes_split():
    same([{
        'part': 'Root', 'name': 'Root', 'property_html': '<p>Bitter.</p>', 'evidence': '', 'sources': [],
        'notes': [{'heading': 'Parts used', 'html': '<p>Main.</p>', 'photo': '', 'photo_tag': '', 'evidence': '', 'sources': []}],
        'additional_notes': [{'heading': 'More', 'html': '<p>Extra.</p>', 'photo': '', 'photo_tag': '', 'evidence': '', 'sources': []}],
    }], export.assemble(structured_raw())['parts_used'])


def test_natural_content_row_type_as_int_null_to_blank():
    same([{
        'type': 1, 'category': 'Anthraquinone', 'sub_category': '', 'phyto_chemical': 'Purpurin',
        'parts_used': 'Root', 'range_of_value': '0.5 %', 'evidence': '', 'sources': [],
        'notes': [{'heading': 'Note', 'html': '<p>NC.</p>', 'photo': '', 'photo_tag': '', 'evidence': '', 'sources': []}],
    }], export.assemble(structured_raw())['natural_content'])


def test_medical_uses_ints_part_via_lookup_efficacy_referene_to_label_or_url():
    same([
        {'medical_use_type': 0, 'type': 2, 'diseases': 'Skin disease', 'disease_condition': 'Eczema',
         'part': 'Stem', 'roa': 'Oral', 'dosage_form': 'Powder', 'dosage': '1-3 g',
         'efficacy': ['High', 'Moderate'], 'evidence': '', 'evidence_level': '',   # decision record 0003: Admin rows have none
         'sources': [{'url': '', 'label': 'Charaka Samhita'}],
         'notes': [{'heading': 'Note', 'html': '<p>MU.</p>', 'photo': '', 'photo_tag': '', 'evidence': '', 'sources': []}]},
        {'medical_use_type': None, 'type': None, 'diseases': 'X', 'disease_condition': '',
         'part': '', 'roa': '', 'dosage_form': '', 'dosage': '',
         'efficacy': [], 'evidence': '', 'evidence_level': '',
         'sources': [{'url': 'https://pubmed.ncbi.nlm.nih.gov/1/', 'label': ''}],
         'notes': []},
    ], export.assemble(structured_raw())['medical_uses'])


# the importer writes a labelled link into referene as "Label (url)"; export reads both back
def test_referene_label_url_to_label_and_url():
    raw = structured_raw()
    raw['rows']['drug___medical_uses'][0]['referene'] = 'PubMed (https://pubmed.ncbi.nlm.nih.gov/5/)'
    same([{'url': 'https://pubmed.ncbi.nlm.nih.gov/5/', 'label': 'PubMed'}],
         export.assemble(raw)['medical_uses'][0]['sources'])


def test_referene_url_may_contain_parentheses():
    raw = structured_raw()
    raw['rows']['drug___medical_uses'][0]['referene'] = 'WHO (https://www.who.int/a_(b))'
    same([{'url': 'https://www.who.int/a_(b)', 'label': 'WHO'}],
         export.assemble(raw)['medical_uses'][0]['sources'])


# medical-use evidence comes from its Reliability (efficency_set): Traditional use wins, then evidence
def test_reliability_traditional_use_wins_then_pre_clinical_evidence_is_evidence_based():
    raw = structured_raw()
    raw['efficacy'] = {10: ['Clinical evidence', 'Traditional use'], 11: ['Preclinical evidence']}
    doc = export.assemble(raw)
    same(['traditional-use', 'evidence-based'], [m['evidence'] for m in doc['medical_uses']])


# ---- pharmacology sections ------------------------------------------------

@pytest.fixture
def pharma_doc():
    raw = minimal_raw()
    raw['rows'] = {
        'drug___experimental_pharmacology': [{'id': 1, 'single_drug_id': 1, 'main_heading': 'Antioxidant'}],
        'drug___basic_pharmacology': [{'id': 2, 'single_drug_id': 1, 'main__heading': 'General Details', 'index_sort': '1'}],
        'drug___clinical_pharmacology': [{'id': 3, 'single_drug_id': 1, 'main_heading': 'Trial'}],
        'drug___pharmacokinetics': [{'id': 4, 'single_drug_id': 1, 'main_heading': 'Absorption', 'index_sort': None}],
        'drug___pharmacodynamics': [{'id': 5, 'single_drug_id': 1, 'main_heading': 'Mechanism of Action', 'index_sort': '0', 'sub_heading': None}],
        'drug___pharmacovigilance': [{'id': 6, 'single_drug_id': 1, 'main_heading': 'Toxicity / Over dose', 'index_sort': '2', 'sub_heading': 'Acute'}],
    }
    raw['notes'] = [
        note_row('drug___experimental_pharmacology', 1, 'EXPERIMENTAL PHARMACOLOGY', 'Rats', '<p>E</p>',
                 {'photo': '../images/Experimental_Pharmacology/1.png', 'photo_tag': 'fig'}),
        note_row('drug___basic_pharmacology', 2, 'BASIC PHARMACOLOGY', 'GD', '<p>B</p>',
                 {'link': 'https://x.invalid/2', 'link_word': 'Link 2'}),
        note_row('drug___clinical_pharmacology', 3, 'CLINICAL PHARMACOLOGY', 'C', '<p>C</p>'),
        note_row('drug___pharmacokinetics', 4, 'PHARMACOKINETICS', 'K', '<p>K</p>'),
        note_row('drug___pharmacodynamics', 5, 'PHARMACODYNAMICS', 'D', '<p>D</p>'),
        note_row('drug___pharmacovigilance', 6, 'PHARMACOVIGILANCE', 'V', '<p>V</p>'),
    ]
    return export.assemble(raw)


def test_experimental_pharmacology(pharma_doc):
    same([{'heading': 'Antioxidant', 'model': '', 'preparation': '', 'dose': '', 'evidence_level': '', 'conclusion': '', 'evidence': '', 'sources': [],
           'notes': [n('Rats', '<p>E</p>', '../images/Experimental_Pharmacology/1.png', 'fig')]}],
         pharma_doc['experimental_pharmacology'])


def test_basic_pharmacology_reads_main__heading(pharma_doc):
    same([{'heading': 'General Details', 'index_sort': 1, 'evidence': '', 'sources': [],
           'notes': [n('GD', '<p>B</p>', '', '', [{'url': 'https://x.invalid/2', 'label': 'Link 2'}])]}],
         pharma_doc['basic_pharmacology'])


def test_clinical_pharmacology(pharma_doc):
    same([{'heading': 'Trial', 'subject': '', 'preparation': '', 'route': '', 'evidence_base': '', 'evidence_level': '', 'grade_basis': '', 'conclusion': '', 'evidence': '', 'sources': [], 'notes': [n('C', '<p>C</p>')]}],
         pharma_doc['clinical_pharmacology'])


def test_pharmacokinetics_null_index_sort_to_null(pharma_doc):
    """Decision record 0003, section 13: every row carries the section's own columns, empty on an admin row."""
    same([{'heading': 'Absorption', 'index_sort': None, 'subject': '', 'evidence_level': '', 'evidence': '',
           'sources': [], 'notes': [n('K', '<p>K</p>')]}],
         pharma_doc['pharmacokinetics'])


def test_pharmacodynamics(pharma_doc):
    same([{'heading': 'Mechanism of Action', 'sub_heading': '', 'index_sort': 0, 'evidence': '', 'sources': [],
           'notes': [n('D', '<p>D</p>')]}],
         pharma_doc['pharmacodynamics'])


def test_pharmacovigilance_index_from_index_sort(pharma_doc):
    same([{'index': 2, 'heading': 'Toxicity / Over dose', 'sub_heading': 'Acute', 'evidence': '', 'sources': [],
           'notes': [n('V', '<p>V</p>')]}],
         pharma_doc['pharmacovigilance'])


# ---- product / lab / legal sections ---------------------------------------

def product_raw():
    raw = minimal_raw()
    raw['rows'] = {
        'drug___dosage_form': [{'id': 1, 'single_drug_id': 1, 'part_used': 'Root', 'brand_name': 'B',
                                'content_specification': 'CS', 'company': 'Co', 'dosage_form': 'Capsule', 'form_used_inside': 'Gel',
                                'roa': 'Oral', 'dosage': '1 cap', 'uses': '<p>U</p>'}],
        'drug___food_form_used': [{'id': 2, 'single_drug_id': 1, 'food_form_used': 'Tea',
                                   'name_of_product': 'T', 'parts_used': 'Root', 'company_name': None}],
        'drug___important_formulations': [{'id': 3, 'single_drug_id': 1, 'formulation': 'Manjishthadi Kwath',
                                           'parts_used': 'Root', 'system_of_medicine': 'Ayurveda', 'dosage_form_under': 'Kwath',
                                           'dosage_form_som': 'Decoction', 'refrence': 'AFI Part I'}],
        'drug___lab_values': [{'id': 4, 'single_drug_id': 1, 'type': 'Microscopic Test', 'part_used': 'Root',
                               'test_for': 'Identity', 'test_name': 'Quantitative Microscopy', 'refrence_value': 'NMT 10 %',
                               'index_sort': '3'}],
        'drug___legal_status': [{'id': 5, 'single_drug_id': 1, 'legal_status': 'Least Concern',
                                 'refrence': 'IUCN', 'parts_used': 'Whole plant'}],
    }
    raw['notes'] = [
        note_row('drug___dosage_form', 1, 'DOSAGE FORM', 'Note', '<p>DF</p>'),
        note_row('drug___food_form_used', 2, 'FOOD FORM USED', 'Note', '<p>FF</p>'),
        note_row('drug___important_formulations', 3, 'IMPORTANT FORMULATION', 'Note', '<p>IF</p>'),
        note_row('drug___lab_values', 4, 'LAB VALUES', 'Note', '<p>LV</p>'),
        note_row('drug___legal_status', 5, 'LEGAL STATUS', 'Note', '<p>LS</p>'),
    ]
    return raw


@pytest.fixture
def product_doc():
    return export.assemble(product_raw())


def test_dosage_forms(product_doc):
    same([{'part_used': 'Root', 'brand_name': 'B', 'content_specification': 'CS', 'company': 'Co',
           'dosage_form': 'Capsule', 'form_used_inside': 'Gel', 'roa': 'Oral', 'dosage': '1 cap', 'uses_html': '<p>U</p>',
           'evidence': '', 'sources': [], 'notes': [n('Note', '<p>DF</p>')]}], product_doc['dosage_forms'])


def test_food_forms(product_doc):
    same([{'food_form_used': 'Tea', 'name_of_product': 'T', 'parts_used': 'Root', 'company_name': '',
           'evidence': '', 'sources': [], 'notes': [n('Note', '<p>FF</p>')]}], product_doc['food_forms'])


def test_important_formulations_refrence_to_source(product_doc):
    same([{'formulation': 'Manjishthadi Kwath', 'parts_used': 'Root',
           'system_of_medicine': 'Ayurveda', 'dosage_form_under': 'Kwath', 'dosage_form_som': 'Decoction',
           'classification': '', 'classification_source': [], 'relationship': '', 'quantity': '',
           'evidence': '', 'sources': [{'url': '', 'label': 'AFI Part I'}], 'notes': [n('Note', '<p>IF</p>')]}],
         product_doc['important_formulations'])


def test_formulation_classification_columns():
    """Decision record 0002, E15.6 (ticket 19): classification, its source ("Label (url)", like refrence) and the
    relationship come back from their columns."""
    raw = product_raw()
    raw['rows']['drug___important_formulations'][0].update({
        'classification': 'Main', 'classification_source': 'Review of Manjishtha formulations (https://pmc.ncbi.nlm.nih.gov/articles/PMC9/)',
        'relationship': 'Named after the Drug'})
    row = export.assemble(raw)['important_formulations'][0]
    same(['Main', [{'url': 'https://pmc.ncbi.nlm.nih.gov/articles/PMC9/', 'label': 'Review of Manjishtha formulations'}],
          'Named after the Drug'], [row['classification'], row['classification_source'], row['relationship']])


def test_lab_values_refrence_value_to_reference_value(product_doc):
    # decision record 0003, Lab values: sub_heading and phytochemical, empty on a database without them
    same([{'type': 'Microscopic Test', 'part_used': 'Root',
           'test_for': 'Identity', 'test_name': 'Quantitative Microscopy', 'reference_value': 'NMT 10 %',
           'sub_heading': '', 'phytochemical': '', 'index_sort': 3,
           'evidence': '', 'sources': [], 'notes': [n('Note', '<p>LV</p>')]}], product_doc['lab_values'])


def test_legal_status_refrence_column_is_the_authority_not_a_source(product_doc):
    same([{'classification_name': '', 'legal_status': 'Least Concern', 'authority': 'IUCN', 'parts_used': 'Whole plant',
           'evidence': '', 'sources': [], 'notes': [n('Note', '<p>LS</p>')]}], product_doc['legal_status'])


# ---- the assembled document conforms to ai_research/schema/drug.schema.json -

@pytest.fixture(scope='module')
def drug_schema():
    return schema.load()


def full_raw():
    full = copy.deepcopy(product_raw())   # product/lab/legal fixture from above
    # PHP `+=` on arrays: add only the keys not already present
    for k, v in {
        'drug___pharmacovigilance': [{'id': 6, 'single_drug_id': 1, 'main_heading': 'Side Effects', 'index_sort': '0', 'sub_heading': None}],
        'drug___medical_uses': [{'id': 10, 'single_drug_id': 1, 'medical_use_Type': '1', 'type': '0', 'diseases': 'D',
                                 'disease_condition': None, 'part_used_id': None, 'ROA': None, 'dosage_form': None,
                                 'dosage': None, 'referene': None}],
    }.items():
        full['rows'].setdefault(k, v)
    full['notes'].append(note_row('drug___single_drug', 1, 'SINGLE DRUG NOTES', 'Description', '<p>D</p>',
                                  {'link': 'https://x.invalid', 'link_word': 'Link 1'}))
    return full


def test_full_document_validates(drug_schema):
    same([], schema.validate(export.assemble(full_raw()), drug_schema))


def test_drug_with_every_section_blank_validates(drug_schema):
    same([], schema.validate(export.assemble(minimal_raw()), drug_schema))


# the document must also survive a JSON round trip (names keys stay "0".."6", empty lists stay lists)
def test_json_round_trip_validates(drug_schema):
    round_trip = json.loads(php.json_encode(export.assemble(minimal_raw())))
    same([], schema.validate(round_trip, drug_schema))


def test_out_of_list_stored_values_are_reported_with_their_path(drug_schema):
    bad = minimal_raw()
    bad['rows']['drug___pharmacovigilance'] = [{'id': 6, 'single_drug_id': 1, 'main_heading': '?', 'index_sort': '12', 'sub_heading': None}]
    bad['rows']['drug___lab_values'] = [{'id': 4, 'single_drug_id': 1, 'type': 'Smell Test', 'part_used': None,
                                         'test_for': None, 'test_name': None, 'refrence_value': None, 'index_sort': None}]
    same([
        '$.pharmacovigilance[0].index: 12 is not one of [0,1,2,3,4,5,6,7,8,9]',
        '$.lab_values[0].type: "Smell Test" is not one of ["","Identity and authentication","Physical constants",'
        '"Chemical and phytochemical profiling","Chromatographic and spectroscopic fingerprinting",'
        '"Contaminants and safety","Physical Test","Chemical Test","Heavy Metal Test",'
        '"Microscopic Test","Bacteriological Test","Test for Pesticides","Chromatographic Fingerprinting Test",'
        '"Quantitative Microscopy"]',
    ], schema.validate(export.assemble(bad), drug_schema))


# ---- filled / empty report ------------------------------------------------

def test_names_language_filled_when_it_has_a_name():
    status = export.section_status(export.assemble(full_raw()))
    same({'0': 'filled', '1': 'filled', '2': 'filled', '3': 'empty', '4': 'empty', '5': 'empty', '6': 'filled'},
         status['names'])


def test_sections_filled_when_they_have_a_row_or_note_in_schema_order():
    status = export.section_status(export.assemble(full_raw()))
    same({
        'description': 'filled', 'parts_used': 'empty', 'adulterants': 'empty', 'natural_content': 'empty',
        'natural_content_notes': 'empty',
        'medical_uses': 'filled', 'medical_uses_notes': 'empty', 'experimental_pharmacology': 'empty', 'basic_pharmacology': 'empty',
        'clinical_pharmacology': 'empty', 'pharmacokinetics': 'empty', 'pharmacodynamics': 'empty',
        'pharmacovigilance': 'filled', 'dosage_forms': 'filled', 'food_forms': 'filled',
        'important_formulations': 'filled', 'lab_values': 'filled', 'legal_status': 'filled',
    }, status['sections'])


def test_state_entry_names_object_empty_sections_listed():
    entry = json.loads(php.json_encode(export.state_entry(1, 'Manjista', export.assemble(full_raw()), [])))
    entry = {k: v for k, v in entry.items() if k != 'sections'}
    same({'id': 1, 'drug_name': 'Manjista', 'scientific_name': 'Rubia cordifolia',
          'names': {'0': 'filled', '1': 'filled', '2': 'filled', '3': 'empty', '4': 'empty', '5': 'empty', '6': 'filled'},
          'empty_sections': ['parts_used', 'adulterants', 'natural_content', 'natural_content_notes', 'medical_uses_notes',
                             'experimental_pharmacology',
                             'basic_pharmacology', 'clinical_pharmacology', 'pharmacokinetics', 'pharmacodynamics'],
          'filled_headings': {'pharmacovigilance': [0]},   # only Side Effects (index 0) has a row
          # decision record 0002: placeholders (E1), the admin rows' keys and names (E2), the admin's phytochemicals (E4)
          'placeholders': [],
          'admin_keys': {'medical_uses': ['1|d'], 'dosage_forms': ['capsule'], 'food_forms': ['t', 'tea'],
                         'lab_values': ['quantitative microscopy'], 'legal_status': ['iucn'],
                         'important_formulations': ['manjishthadi kwath']},
          'admin_names': {'0': ['indian madder', 'madder'], '2': ['manjishtha'], '6': ['manjetti']},
          'admin_phyto_count': 0,
          'schema_errors': []},
         entry)


def test_state_entry_placeholders_count_as_empty():
    """Decision record 0002, E1: a demo placeholder row is listed and does not make its section filled."""
    raw = full_raw()
    doc = export.assemble(raw)
    doc['natural_content'] = [{'type': 0, 'category': 'Lectin', 'sub_category': '', 'phyto_chemical': 'Demo lectin compound',
                               'parts_used': 'Root', 'range_of_value': 'Demo value', 'evidence': '', 'sources': [], 'notes': []}]
    doc['pharmacodynamics'] = [{'heading': '', 'sub_heading': '', 'index_sort': 0, 'evidence': '', 'sources': [],
                                'notes': [n('', '<p>Placeholder mechanism of action (demo).</p>')]}]
    entry = export.state_entry(1, 'Manjista', doc, [])
    assert entry['sections']['natural_content'] == 'empty' and 'natural_content' in entry['empty_sections']
    assert entry['sections']['pharmacodynamics'] == 'empty' and 'pharmacodynamics' not in entry['filled_headings']
    assert [p['path'] for p in entry['placeholders']] == ['natural_content[0]', 'pharmacodynamics[0]']


def test_state_entry_names_is_a_json_object():
    assert '"names":{' in php.json_encode(export.state_entry(1, 'M', export.assemble(full_raw()), []))


def test_no_scientific_name_language_1_empty():
    raw = minimal_raw()
    raw['names'] = []
    same('empty', export.section_status(export.assemble(raw))['names']['1'])
