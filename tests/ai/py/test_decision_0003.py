"""Decision record 0003 (ai_research/decisions/0003-context.md): the general rules of the owner's context document,
shared by every section. Pure tests (no database, no web) on the gate's pieces in drugai/general_rules.py and
drugai/wording.py; the section rerun is in test_section_rerun.py.

  .venv\\Scripts\\python -m pytest tests/ai/py/test_decision_0003.py -q
"""
import copy

import pytest

from drugai import general_rules, research, wording

from fixtures import manjista_as, well_sourced


def doc():
    return well_sourced(manjista_as('Testrule', 'Testia rulei'))


def note(heading, html, sources=None):
    return {'heading': heading, 'html': html, 'photo': '', 'photo_tag': '', 'evidence': 'evidence-based',
            'sources': sources if sources is not None else [{'url': 'https://pubmed.ncbi.nlm.nih.gov/7/',
                                                              'label': 'J Test 2020, PMID 7'}]}


def paths(problems):
    return [p for p, _ in problems]


def lists(**changes):
    return dict(wording.load(), **changes)


# ---- OCEBM evidence labels ---------------------------------------------------------------------

def test_evidence_label_reads_type_and_level():
    assert general_rules.evidence_label('(RCT, Level 1b)') == ('RCT', '1b')
    assert general_rules.evidence_label('( RCT , Level 1b )') == ('RCT', '1b'), 'the docx writes "(RCT, Level 1b )"'
    assert general_rules.evidence_label('(SR/MA, Level 1a)') == ('SR/MA', '1a')
    assert general_rules.evidence_label('(In vitro, Level 5)') == ('In vitro', '5')
    assert general_rules.evidence_label('Classical') == ('Classical', '')
    for text in ('RCT', 'RCT, Level 1b', '(RCT)', '(RCT Level 1b)', '(Trial, Level 1b)', '(RCT, Level 6)', ''):
        assert general_rules.evidence_label(text) is None, text


def test_evidence_label_level_must_match_the_study_type():
    """OCEBM 2009 (owner, 21 Dec 2026): each study type has its levels; animal and in vitro studies are Level 5."""
    ok = ['(SR/MA, Level 1a)', '(SR, Level 2a)', '(MA, Level 3a)', '(RCT, Level 1b)', '(RCT, Level 2b)',
          '(NRCT, Level 2b)', '(Coh, Level 2b)', '(Coh, Level 4)', '(CC, Level 3b)', '(CS, Level 4)', '(CR, Level 4)',
          '(EO, Level 5)', '(Animal, Level 5)', '(In vitro, Level 5)', 'Classical']
    for text in ok:
        assert general_rules.evidence_label_problem(text) == '', text
    for text in ('(RCT, Level 5)', '(Animal, Level 1b)', '(CR, Level 2b)', '(SR/MA, Level 1b)', '(EO, Level 4)'):
        assert 'OCEBM' in general_rules.evidence_label_problem(text), text
    assert 'written' in general_rules.evidence_label_problem('RCT 1b')


def test_evidence_labels_in_cells_and_notes_are_checked():
    d = doc()
    d['experimental_pharmacology'][0]['notes'][0]['html'] = '<p>Reduced oedema in rats (Animal, Level 5).</p>'
    d['experimental_pharmacology'][1]['notes'][0]['html'] = '<p>An RCT (RCT, Level 1b) found ...</p>'
    assert general_rules.evidence_label_problems(d) == []
    d['experimental_pharmacology'][0]['notes'][0]['html'] = '<p>Reduced oedema in rats (Animal, Level 2b).</p>'
    d['medical_uses'][0]['disease_condition'] = '(Trial, Level 1b)'
    assert sorted(paths(general_rules.evidence_label_problems(d))) == [
        'experimental_pharmacology[0].notes[0].html', 'medical_uses[0].disease_condition']


def test_evidence_labels_are_no_abbreviation_in_a_cell():
    d = doc()
    d['pharmacovigilance'][0]['sub_heading'] = 'Hypertension (SR/MA, Level 1a)'
    assert 'pharmacovigilance[0].sub_heading' not in paths(wording.abbreviation_problems(d, lists()))


# ---- short references --------------------------------------------------------------------------

def test_a_journal_article_is_cited_journal_year_and_pmid_or_doi():
    for label in ('J Ethnopharmacol 2020, PMID 31883475', 'Phytother Res 2019, DOI 10.1002/ptr.6355',
                  'RCT · J Ethnopharmacol 2020, PMID 31883475'):   # the legacy medical-use prefix until that chat
        assert general_rules.reference_label_problem(
            {'url': 'https://pubmed.ncbi.nlm.nih.gov/31883475/', 'label': label}, lists()) == '', label
    for label in ('PubMed', 'Glycyrrhiza glabra: a review of its pharmacology. J Ethnopharmacol 2020',
                  'J Ethnopharmacol, PMID 31883475', 'J Ethnopharmacol 2020 PMID 31883475'):
        assert 'Journal, year' in general_rules.reference_label_problem(
            {'url': 'https://pmc.ncbi.nlm.nih.gov/articles/PMC1/', 'label': label}, lists()), label
    assert general_rules.reference_label_problem(
        {'url': 'https://doi.org/10.1071/HC1', 'label': 'J Prim Health Care 2018, DOI 10.1071/HC1'}, lists()) == ''
    # not a journal article: the site's own short name
    assert general_rules.reference_label_problem(
        {'url': 'https://www.mskcc.org/cancer-care/integrative-medicine/herbs/licorice', 'label': 'MSKCC About Herbs'},
        lists()) == ''


def test_a_classical_text_is_cited_in_the_short_form():
    """Owner, 21 Dec 2026: [A.H, C-12, S-56] = Ashtanga Hridaya, Chikitsa sthana chapter 12, shloka 56."""
    for label in ('[A.H, C-12, S-56]', 'Classical · Ayurveda · [C.S, Su-4, S-18]', '[S.S, U-39, S-10-12]'):
        assert general_rules.reference_label_problem({'url': '', 'label': label}, lists()) == '', label
    for label in ('Bhavaprakasha Nighantu, Haritakyadi Varga', '[Charaka, Su-4, S-18]', '[A.H, C12, S56]',
                  '[A.H, Xy-12, S-56]', '[A.H, C-12]'):
        assert general_rules.reference_label_problem({'url': '', 'label': label}, lists()) != '', label
    # a library volume is cited as the book; a classical reference it gives is checked the same way
    book = {'url': '', 'label': 'Ayurvedic Pharmacopoeia of India, Part I, Vol. III, p. 131', 'page': 145,
            'library': 'api-1-3'}
    assert general_rules.reference_label_problem(book, lists()) == ''
    assert general_rules.reference_label_problem(dict(book, label=book['label'] + ' [A.H, C-12, S-56]'), lists()) == ''
    assert general_rules.reference_label_problem(dict(book, label=book['label'] + ' [AH 12.56]'), lists()) != ''
    # the owner extends the texts and the sthanas in wording.json
    assert general_rules.reference_label_problem({'url': '', 'label': '[Y.R, Jw-3, S-7]'},
                                                 lists(classical_texts={'Y.R': 'Yogaratnakara'},
                                                       classical_sections={'Jw': 'Jwara chikitsa'})) == ''


def test_reference_problems_cover_every_source_of_the_file():
    d = doc()
    assert general_rules.reference_problems(d, lists()) == []
    d['pharmacodynamics'][0]['notes'][0]['sources'] = [{'url': 'https://pubmed.ncbi.nlm.nih.gov/9/', 'label': 'PubMed'}]
    d['names']['0'] = [{'value': 'Testroot', 'sources': [{'url': 'https://pmc.ncbi.nlm.nih.gov/articles/PMC9/',
                                                          'label': 'An ethnobotanical survey'}]}]
    assert sorted(paths(general_rules.reference_problems(d, lists()))) == [
        'names.0[0].sources[0]', 'pharmacodynamics[0].notes[0].sources[0]']


# ---- whole drug or phytochemical ---------------------------------------------------------------

def test_every_pharmacology_note_says_whole_drug_or_names_the_phytochemical_in_full():
    """A heading + notes row of pharmacodynamics (0 Mechanism of Action); the rows of a table heading say it in their
    own column instead, pharmacokinetics included (decision record 0003, section 13)."""
    d = doc()
    d['pharmacodynamics'] = [{'index_sort': 0, 'heading': '', 'sub_heading': '', 'evidence': '', 'sources': [],
                              'notes': [note('', '')]}]
    pd = d['pharmacodynamics'][0]['notes'][0]
    for html in ('<p>Whole drug: absorbed.</p>', '<p>Glycyrrhizin (GZ): absorbed.</p>',
                 '<p>Whole drug (glycyrrhizin-containing): absorbed.</p>', '<p>18β-Glycyrrhetinic acid (GA): ...</p>'):
        pd['html'] = html
        assert 'pharmacodynamics[0].notes[0]' not in paths(research.pharmacology_block_problems(d)), html
    for html in ('<p>GZ: absorbed.</p>', '<p>Absorbed well.</p>'):
        pd['html'] = html
        assert 'pharmacodynamics[0].notes[0]' in paths(research.pharmacology_block_problems(d)), html


def test_pregnancy_and_breast_feeding_rows_say_whole_drug_or_the_phytochemical_in_their_note():
    d = doc()
    rows = [i for i, r in enumerate(d['pharmacovigilance']) if r['index'] in (7, 8)]
    assert rows, 'manjista.json has pregnancy or breast-feeding rows'
    i = rows[0]
    d['pharmacovigilance'][i]['notes'] = [note('', '<p>Whole drug: medicinal doses of the root.</p>')]
    assert not [p for p in paths(research.pharmacology_block_problems(d)) if p.startswith('pharmacovigilance[%d]' % i)]
    d['pharmacovigilance'][i]['notes'] = [note('', '<p>Medicinal doses of the root.</p>')]
    assert 'pharmacovigilance[%d].notes[0]' % i in paths(research.pharmacology_block_problems(d))
    d['pharmacovigilance'][i]['notes'] = [note('', '')]
    assert 'pharmacovigilance[%d]' % i in paths(research.pharmacology_block_problems(d)), 'a row that says nothing'


def test_a_heading_row_with_no_text_says_nothing():
    d = doc()
    d['pharmacodynamics'][0]['notes'] = [note('', '')]
    assert 'pharmacodynamics[0]' in paths(research.pharmacology_block_problems(d))


# ---- compounds as "Glycyrrhizin (GZ)" ----------------------------------------------------------

def test_an_abbreviation_in_a_cell_follows_its_full_name():
    d = doc()
    d['natural_content'][0]['phyto_chemical'] = 'Glycyrrhizin (GZ)'
    d['pharmacovigilance'][0]['phytochemical'] = 'Glycyrrhizin (GZ)'
    d['pharmacovigilance'][0]['sub_heading'] = 'Pseudoaldosteronism with glycyrrhizin (GZ) intake above 100 mg; GZ in'
    assert [p for p in paths(wording.abbreviation_problems(d, lists()))
            if p.startswith(('natural_content[0]', 'pharmacovigilance[0]'))] == []
    d['pharmacovigilance'][0]['phytochemical'] = 'GZ'
    d['natural_content'][0]['phyto_chemical'] = '(GZ) Glycyrrhizin'
    assert sorted(p for p in paths(wording.abbreviation_problems(d, lists()))
                  if p.startswith(('natural_content[0]', 'pharmacovigilance[0]'))) == [
        'natural_content[0].phyto_chemical', 'pharmacovigilance[0].phytochemical']


# ---- one item per row --------------------------------------------------------------------------

def test_one_item_per_row_in_the_first_column_of_every_table():
    d = doc()
    d['parts_used'][0]['part'] = 'Root and stolon'
    d['dosage_forms'][0]['dosage_form'] = 'Powder, capsule'
    d['lab_values'][0]['test_name'] = 'Lead / cadmium'
    d['food_forms'] = d['food_forms'] or [{'food_form_used': 'Tea', 'name_of_product': 'Herbal tea', 'parts_used': 'Root',
                                           'company_name': 'Generic', 'evidence': '', 'sources': [], 'notes': []}]
    d['food_forms'][0]['food_form_used'] = 'Tea and candy'
    d['pharmacodynamics'].append({'index_sort': 1, 'heading': '', 'sub_heading': 'Liver and kidney',
                                  'phytochemical': 'Whole drug', 'effect': 'Protective', 'evidence': '',
                                  'sources': [], 'notes': []})
    found = paths(wording.one_name_problems(d, lists()))
    for path in ('parts_used[0].part', 'dosage_forms[0].dosage_form', 'lab_values[0].test_name',
                 'food_forms[0].food_form_used', 'pharmacodynamics[%d].sub_heading' % (len(d['pharmacodynamics']) - 1)):
        assert path in found, path
    # a compound with its abbreviation is one name
    d = doc()
    d['natural_content'][0]['phyto_chemical'] = 'Glycyrrhizin (GZ)'
    assert 'natural_content[0].phyto_chemical' not in paths(wording.one_name_problems(d, lists()))


# ---- word limits the section chats register ----------------------------------------------------

def test_word_limits_fail_over_the_registered_limit():
    d = doc()
    d['description'] = [note('Habit and size', '<p>%s</p>' % ' '.join(['word'] * 12))]
    limits = [{'where': r'description\[\d+\]\.html', 'max': 10, 'per': 'cell', 'rule': '0003-context/description.md'}]
    found = wording.word_limit_problems(d, lists(word_limits=limits))
    assert paths(found) == ['description[0].html'] and '12 words' in found[0][1] and 'description.md' in found[0][1]
    assert wording.word_limit_problems(d, lists(word_limits=[dict(limits[0], max=12)])) == []
    # per "all": the cells together
    d['description'].append(note('Leaves', '<p>one two three</p>'))
    found = wording.word_limit_problems(d, lists(word_limits=[dict(limits[0], max=14, per='all')]))
    assert paths(found) == ['description'] and '15 words' in found[0][1]
    # none registered: nothing to check (the section chats add theirs)
    assert wording.word_limit_problems(d, lists(word_limits=[])) == []


def test_a_bad_word_limit_is_an_error_of_the_list():
    with pytest.raises(RuntimeError):
        wording.word_limit_problems(doc(), lists(word_limits=[{'where': '(', 'max': 1}]))
    with pytest.raises(RuntimeError):
        wording.word_limit_problems(doc(), lists(word_limits=[{'where': 'description', 'max': 'ten'}]))


# ---- vague terms -------------------------------------------------------------------------------

def test_vague_terms_of_the_docx_are_banned():
    banned = [w.lower() for w in wording.load()['banned']]
    for term in ('blood purifier', 'stomach problems', 'liver problems', 'eye diseases', 'throat diseases'):
        assert term in banned
    d = doc()
    d['medical_uses'][0]['diseases'] = 'Cancer'
    d['medical_uses'][1]['diseases'] = 'Breast cancer'   # owner, 21 Dec 2026: "cancer" only alone
    d['experimental_pharmacology'][0]['notes'][0]['html'] = '<p>Used for liver problems.</p>'
    assert sorted(paths(wording.banned_word_problems(d, wording.load()))) == [
        'experimental_pharmacology[0].notes[0].html', 'medical_uses[0].diseases']


# ---- AYUSH terms only in Medical uses, with the English after a hyphen (docx rule 4) ------------

def test_ayush_terms_only_in_medical_uses_followed_by_the_english():
    lst = wording.load()
    d = doc()
    d['medical_uses'][0]['diseases'] = 'Jwara-Fever'
    d['medical_uses'][0]['notes'][0]['html'] = '<p>Indicated in Jwara - Fever and Pandu-Anaemia.</p>'
    d['medical_uses_notes'][0]['html'] = '<p>Ayurveda: a Rasayana-Rejuvenative.</p>'
    d['important_formulations'] = [{'formulation': 'Testarishta', 'parts_used': 'Root', 'system_of_medicine': 'Ayurveda',
                                     'dosage_form_under': 'Arishta', 'dosage_form_som': 'Churna',   # as its system names it
                                     'classification': 'Unclassified', 'classification_source': [],
                                     'relationship': 'Contains it as an ingredient', 'evidence': '', 'sources': [], 'notes': []}]
    assert wording.ayush_term_problems(d, lst) == []
    assert wording.banned_word_problems(d, lst) == [], 'banned AYUSH terms follow this rule, not the banned list'
    d['medical_uses'][1]['diseases'] = 'Jwara'
    d['medical_uses_notes'][0]['html'] = '<p>Calms Vata.</p>'
    d['dosage_forms'][0]['notes'] = [note('Form', '<p>Sold as churna.</p>')]
    d['pharmacodynamics'][0]['notes'][0]['html'] = '<p>Whole drug: calms Vata.</p>'
    found = sorted(paths(wording.ayush_term_problems(d, lst)))
    assert found == ['dosage_forms[0].notes[0].html', 'medical_uses[1].diseases', 'medical_uses_notes[0].html',
                     'pharmacodynamics[0].notes[0].html']
    assert paths(wording.banned_word_problems(d, lst)) == [], 'each cell is reported once'


# ---- §4 Origin: Plant, mineral or animal --------------------------------------------------

def test_origin_is_plant_mineral_or_animal():
    d = doc()
    for origin in ('Plant', 'Mineral', 'Animal', ''):
        d['drug']['origin'] = origin
        assert general_rules.origin_problems(d) == [], origin
    d['drug']['origin'] = 'Herb'
    assert paths(general_rules.origin_problems(d)) == ['drug.origin']
