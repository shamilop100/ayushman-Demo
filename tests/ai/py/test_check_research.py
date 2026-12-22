"""End-to-end tests for tools/ai/check_research.py, the gate every research file must pass before
validation and import. No database, no web: fixture files and a small state file.
Python port of tests/ai/test_check_research.php (ticket 18).

  .venv\\Scripts\\python -m pytest tests/ai/py/test_check_research.py -q
"""
import copy
import os

import pytest

from drugai.research import VALIDATION_EMPTIED_NOTE

from fixtures import (DRUG_SECTIONS, api_library_fixture, api_source, heading_lines, manjista_as, run_script,
                      searched_for_empty, well_sourced, write_json)


class Env:
    def __init__(self, tmp_path):
        self.dir = tmp_path
        self.library = api_library_fixture(tmp_path)
        # demo state: one existing Drug with only its scientific name and natural content
        self.sections = {k: 'empty' for k in DRUG_SECTIONS}
        self.sections['natural_content'] = 'filled'
        self.state = self.state_file('state.json', self.sections)

    def write(self, name, value):
        return write_json(self.dir, name, value)

    def state_file(self, name, sections, extra=None):
        entry = {'id': 2, 'drug_name': 'Ashwagandha', 'scientific_name': 'Withania somnifera',
                 'names': {'0': 'empty', '1': 'filled', '2': 'empty', '3': 'empty', '4': 'empty', '5': 'empty', '6': 'filled'},
                 'sections': sections}
        entry.update(extra or {})
        return self.write(name, {'schema_version': 1, 'drugs': [entry]})

    def check_cli(self, file, state):
        """Run the checker; returns (exit code, stdout + stderr)."""
        code, out, err = run_script('check_research.py', [file, '--state', state, '--library', self.library])
        return code, out + err


@pytest.fixture
def env(tmp_path):
    return Env(tmp_path)


def ashwagandha():
    """Ashwagandha researched with only the sections empty in the demo state."""
    ash = well_sourced(manjista_as('Ashwagandha', 'Withania somnifera (L.) Dunal'))
    ash['natural_content'] = []
    ash['names']['6'] = []
    return ash


def one_source():
    one = well_sourced(manjista_as('Testone', 'Testia oneii'))
    # decision record 0003, 0003-context/pharmacovigilance.md, P6: with its evidence label
    one['pharmacovigilance'][0]['sources'] = [{'url': 'https://pubmed.ncbi.nlm.nih.gov/1/', 'label': '(CR, Level 4) J Test 2020, PMID 1'}]
    one['pharmacovigilance'][0]['notes'][0]['sources'] = [{'url': 'https://pubmed.ncbi.nlm.nih.gov/1/', 'label': '(CR, Level 4) J Test 2020, PMID 1'}]
    one['legal_status'][0]['sources'] = [{'url': 'https://www.iucnredlist.org/a', 'label': 'IUCN'},
                                         {'url': 'https://cites.org/b', 'label': 'CITES'}]
    one['legal_status'][0]['notes'][0]['sources'] = []
    one['medical_uses'][0]['dosage'] = '1-3 g'
    one['medical_uses'][0]['sources'] = [dict(api_source(112), label='Ayu · ' + api_source(112)['label'])]
    one['medical_uses'][1]['dosage'] = ''
    one['medical_uses'][2]['dosage'] = ''
    return one


# ---- a good new Drug passes -------------------------------------------------------

def test_good_new_drug_passes(env):
    code, out = env.check_cli(env.write('testia-goodii.json', well_sourced(manjista_as('Testgood', 'Testia goodii'))), env.state)
    assert code == 0, 'good research file passes\n' + out
    assert 'OK' in out, 'says OK\n' + out


# ---- broken files fail with a reason ---------------------------------------------------

def test_broken_files_fail_with_a_reason(env):
    code, out = env.check_cli(env.write('testia-brokenii.json', '{ not json'), env.state)
    assert code == 1, 'unreadable JSON fails\n' + out
    bad = manjista_as('Testbad', 'Testia badii')
    bad['pharmacovigilance'][0]['index'] = 10
    code, out = env.check_cli(env.write('testia-badii.json', bad), env.state)
    assert code == 1, 'schema error fails\n' + out
    assert '$.pharmacovigilance[0].index' in out, 'schema error names the field\n' + out


# ---- every claim needs an allowlisted source ------------------------------------------

def test_every_claim_needs_an_allowlisted_source(env):
    uncited = manjista_as('Testuncited', 'Testia uncitedii')
    uncited['natural_content'][0]['sources'] = [{'url': 'https://www.planetayurveda.com/x', 'label': 'Blog'}]
    uncited['natural_content'][0]['notes'][0]['sources'] = []
    uncited['names']['2'][0]['sources'] = []
    code, out = env.check_cli(env.write('testia-uncitedii.json', uncited), env.state)
    assert code == 1, 'claim without an allowlisted source fails\n' + out
    assert 'natural_content[0]' in out and 'names.2[0]' in out, 'names the uncited row and name\n' + out
    assert 'https://www.planetayurveda.com/x' in out, 'names the dropped source\n' + out


# ---- an existing Drug: filled sections and languages are not researched -------------------

def test_existing_drug_filled_sections_and_languages_are_not_researched(env):
    """Decision record 0002, E2: rows may be added to the admin's list sections (natural content) and name languages;
    any other filled section is still not researched."""
    ash = well_sourced(manjista_as('Ashwagandha', 'Withania somnifera (L.) Dunal'))
    code, out = env.check_cli(env.write('withania-somnifera.json', ash), env.state)
    assert code == 0, 'adding to a filled list section and a filled name language passes (E2)\n' + out
    sections = dict(env.sections, description='filled')
    code, out = env.check_cli(env.write('withania-somnifera.json', ash), env.state_file('desc.json', sections))
    assert code == 1, 'researching a filled section that is no list section fails\n' + out
    assert 'description is already filled' in out and 'Drug 2' in out, 'names the filled section\n' + out
    code, out = env.check_cli(env.write('withania-somnifera.json', ashwagandha()), env.state)
    assert code == 0, 'existing Drug with only empty sections researched passes\n' + out


# ---- file name must be the scientific-name slug -----------------------------------------

def test_file_name_must_be_the_scientific_name_slug(env):
    code, out = env.check_cli(env.write('ashwagandha.json', ashwagandha()), env.state)
    assert code == 1, 'wrong file name fails\n' + out
    assert 'withania-somnifera.json' in out, 'says the expected name\n' + out


# ---- dosage, pharmacovigilance and legal status: one source is enough ------

def test_one_source_is_enough_for_dosage_pharmacovigilance_and_legal_status(env):
    """ticket 19: Ayurveda is a developing science; one source (still checked by the validator) is enough."""
    code, out = env.check_cli(env.write('testia-oneii.json', one_source()), env.state)
    assert code == 0, 'a dose, a pharmacovigilance row and a legal status on one source pass\n' + out


def legal_row(status, authority, urls, note_urls=()):
    return {'legal_status': status, 'authority': authority, 'parts_used': '', 'evidence': 'evidence-based',
            'sources': [{'url': u, 'label': short_label(u)} for u in urls],
            'notes': [{'heading': '', 'html': '<p>Checked.</p>', 'photo': '', 'photo_tag': '', 'evidence': 'evidence-based',
                       'sources': [{'url': u, 'label': short_label(u)} for u in note_urls]}] if note_urls else []}


def short_label(url):
    """decision record 0003: a journal article is cited "Journal year, PMID n"; any other page by its name."""
    pmid = url.rstrip('/').rsplit('/', 1)[-1]
    return 'J Test 2020, PMID %s' % pmid if 'pubmed.' in url and pmid.isdigit() else 'page'


GBIF_IUCN = 'https://api.gbif.org/v1/species/7458904/iucnRedListCategory'
# decision record 0002, E14.12: the lists and bodies are named in full in the table's cells
IUCN = 'International Union for Conservation of Nature Red List'
CITES = 'Convention on International Trade in Endangered Species'
CAMP = 'Conservation Assessment and Management Prioritisation'
FDA = 'Food and Drug Administration (United States)'
FSSAI = 'Food Safety and Standards Authority of India'


def test_legal_status_absence_is_a_searched_line_never_a_row(env):
    """decision record 0002, E12: no "Not listed" (CITES) and no "Not evaluated" (IUCN) rows; a classification
    with no readable source is a searched line, never a "Not retrieved" row."""
    legal = well_sourced(manjista_as('Testlegal', 'Testia legalii'))
    legal['legal_status'] = [
        legal_row('Not listed', CITES, ['https://checklist.cites.org/#/en/search/scientific_name=Testia']),
        legal_row('Not evaluated', IUCN, [GBIF_IUCN]),
        legal_row('Not retrieved', FSSAI, ['https://www.fssai.gov.in/a']),
        legal_row('Unknown', CAMP, ['https://pubmed.ncbi.nlm.nih.gov/5/']),
        legal_row('Appendix II', CITES, ['https://pubmed.ncbi.nlm.nih.gov/6/']),
        legal_row('Vulnerable', CAMP, ['https://pubmed.ncbi.nlm.nih.gov/7/']),
    ]
    code, out = env.check_cli(env.write('testia-legalii.json', legal), env.state)
    assert code == 1, out
    for i in range(4):
        assert 'legal_status[%d]' % i in out, 'an absence or "not retrieved" row fails\n' + out
    assert 'searched line' in out, 'the error says to write a searched line instead\n' + out
    assert 'legal_status[4]' not in out, 'a CITES listing a readable paper states passes\n' + out
    assert 'legal_status[5]' not in out, 'another list (CAMP) on any counting source passes\n' + out


def test_legal_status_classifications_cite_their_official_readable_source(env):
    """decision record 0002, E12: the IUCN category via GBIF; FDA GRAS (eCFR), EMA/HMPC, FSSAI and Drugs and Cosmetics
    Rules Schedule E(1) only when the official source states them; GBIF for the IUCN category only. Each is known by
    its full name (E14.12) as well as by its abbreviation."""
    legal = well_sourced(manjista_as('Testlegal', 'Testia legalii'))
    legal['legal_status'] = [
        legal_row('Near Threatened', IUCN + ' (category via the Global Biodiversity Information Facility)', [GBIF_IUCN]),
        legal_row('Near Threatened', IUCN, ['https://pubmed.ncbi.nlm.nih.gov/8/']),
        legal_row('Generally recognised as safe (Code of Federal Regulations, Title 21, 182.20)', FDA,
                  ['https://www.ecfr.gov/current/title-21/section-182.20']),
        legal_row('Generally recognised as safe', FDA, ['https://pubmed.ncbi.nlm.nih.gov/9/']),
        legal_row('Community herbal monograph', 'European Medicines Agency, Committee on Herbal Medicinal Products', [],
                  ['https://www.ema.europa.eu/en/medicines/herbal/x']),
        legal_row('Schedule E(1)', 'Drugs and Cosmetics Rules, 1945', ['https://pubmed.ncbi.nlm.nih.gov/10/']),
        legal_row('Schedule E(1)', 'Drugs and Cosmetics Rules, 1945', ['https://cdsco.gov.in/opencms/rules.pdf']),
        legal_row('Appendix II', CITES, [GBIF_IUCN]),
        legal_row('Permitted', FSSAI, ['https://www.fssai.gov.in/upload/x.pdf']),
        legal_row('Community herbal monograph', 'European Medicines Agency', ['https://pubmed.ncbi.nlm.nih.gov/11/']),
        legal_row('Permitted', FSSAI, ['https://pubmed.ncbi.nlm.nih.gov/12/']),
        legal_row('Near Threatened', 'IUCN Red List', ['https://pubmed.ncbi.nlm.nih.gov/13/']),
    ]
    legal['medical_uses'][0]['sources'].append({'url': GBIF_IUCN, 'label': 'GBIF'})
    code, out = env.check_cli(env.write('testia-legalii.json', legal), env.state)
    assert code == 1, out
    for i in (0, 2, 4, 6, 8):
        assert 'legal_status[%d]' % i not in out, 'a classification on its official readable source passes\n' + out
    assert 'legal_status[1]' in out and 'gbif.org' in out, 'the IUCN category comes from GBIF\n' + out
    assert 'legal_status[3]' in out and 'ecfr.gov' in out, 'GRAS from a paper fails, naming eCFR\n' + out
    assert 'legal_status[5]' in out and 'cdsco.gov.in' in out, 'Schedule E(1) from a paper fails\n' + out
    assert 'legal_status[7]' in out, 'GBIF is no source for CITES\n' + out
    assert 'legal_status[9]' in out and 'ema.europa.eu' in out, 'EMA/HMPC from a paper fails\n' + out
    assert 'legal_status[10]' in out and 'fssai.gov.in' in out, 'FSSAI from a paper fails\n' + out
    assert 'ERROR: legal_status[11]: IUCN' in out, 'the abbreviation is known too (E14.12 refuses it in the cell)\n' + out
    assert 'medical_uses[0]' in out and 'gbif.org' in out, 'GBIF is no source outside the IUCN category\n' + out


def test_new_allowed_sources_and_the_ones_that_stay_out(env):
    """decision record 0002, E14.14: MSKCC, the MSD/Merck Manual and the JPHC "Potion or Poison?" column (by DOI) count;
    Scribd, the Egyptian Drug Authority and title-only citations do not, Scribd not even as a product page."""
    doc = well_sourced(manjista_as('Testsrc', 'Testia srcii'))
    pv = doc['pharmacovigilance']
    pv += [copy.deepcopy(pv[0]) for _ in range(7 - len(pv))]
    pv[0]['sources'] = [{'url': 'https://www.mskcc.org/cancer-care/integrative-medicine/herbs/almond', 'label': 'MSKCC'}]
    pv[1]['sources'] = [{'url': 'https://www.msdmanuals.com/professional/special-subjects/x', 'label': 'MSD Manual'}]
    pv[2]['sources'] = [{'url': 'https://doi.org/10.1071/HC20001', 'label': 'J Test 2020, DOI 10.1071/HC20001'}]
    pv[3]['sources'] = [{'url': 'https://www.scribd.com/document/1/almond', 'label': 'Scribd'}]
    pv[4]['sources'] = [{'url': 'https://www.edaegypt.gov.eg/media/x.pdf', 'label': 'EDA monograph'}]
    pv[5]['sources'] = [{'url': '', 'label': 'Smith J. Almond safety. 2019.'}]
    pv[6]['sources'] = [{'url': 'https://doi.org/10.1000/other', 'label': 'J Test 2020, DOI 10.1000/other'}]
    for row in pv[:7]:
        for nt in row['notes']:
            nt['sources'] = []
    pv[1]['sources'][0]['url'] = 'https://dx.doi.org/10.1071/HC20002'
    pv.append(copy.deepcopy(pv[1]))
    pv[7]['sources'] = [{'url': 'https://www.msdmanuals.com/professional/special-subjects/x', 'label': 'MSD Manual'}]
    doc['medical_uses'][0]['sources'] = [{'url': 'https://www.mskcc.org/cancer-care/integrative-medicine/herbs/x',
                                          'label': 'MSKCC'}]
    doc['dosage_forms'][0]['sources'] = [{'url': 'https://www.scribd.com/document/2/capsules', 'label': 'Scribd'}]
    code, out = env.check_cli(env.write('testia-srcii.json', doc), env.state)
    assert code == 1, out
    for i in (0, 1, 2, 7):
        assert 'pharmacovigilance[%d]: source' % i not in out, 'an allowed clinical or safety source counts\n' + out
    assert 'medical_uses[0]: source https://www.mskcc.org' in out, 'MSKCC counts for interactions and safety only\n' + out
    for i, host in ((3, 'scribd.com'), (4, 'edaegypt.gov.eg'), (5, 'Smith J.'), (6, 'doi.org/10.1000')):
        assert 'pharmacovigilance[%d]: source' % i in out and host in out, host + ' does not count\n' + out
    assert 'dosage_forms[0]: source https://www.scribd.com' in out, 'Scribd is not even a product page\n' + out


# ---- decision record 0003, Medical uses (replacing ticket 20's reference prefix): Evidence Level, SOM-Reference,
# classical terms; human evidence only for pharmacological rows ----

def test_medical_use_evidence_level_som_reference_and_classical_term(env):
    doc = well_sourced(manjista_as('Testlevel', 'Testia levelii'))
    code, out = env.check_cli(env.write('testia-levelii.json', doc), env.state)
    assert code == 0, '"Classical" and "Ayu · ..." on classical rows, "(RCT, Level 1b)" on pharmacological ones pass\n' + out

    bad = copy.deepcopy(doc)
    bad['medical_uses'][0]['evidence_level'] = ''
    bad['medical_uses'][1]['sources'][0]['label'] = 'Classical · Ayurveda · Charaka samhitha'
    bad['medical_uses'][1]['diseases'] = 'Skin disease'
    bad['medical_uses'][2]['evidence_level'] = '(Animal, Level 5)'
    code, out = env.check_cli(env.write('testia-levelii.json', bad), env.state)
    assert code == 1, 'medical uses without their Evidence Level, SOM or classical term fail\n' + out
    assert 'medical_uses[0]: the Evidence Level (evidence_level) is empty' in out, out
    assert 'medical_uses[1]: the reference "Classical · Ayurveda · Charaka samhitha" carries no evidence level' in out, out
    assert 'medical_uses[1]: a classical indication\'s SOM-Reference starts with its system of medicine' in out, out
    assert 'medical_uses[1]: "Skin disease": a classical indication names its classical term' in out, out
    assert 'medical_uses[2]' in out and 'experimental_pharmacology' in out, \
        'an animal study in medical uses fails and says where it belongs\n' + out

    human = copy.deepcopy(doc)
    human['medical_uses'][2]['evidence_level'] = 'Classical'
    code, out = env.check_cli(env.write('testia-levelii.json', human), env.state)
    assert code == 1 and 'medical_uses[2]' in out and 'human study' in out, \
        'a pharmacological row needs a human study\n' + out
    for level in ('(SR/MA, Level 1a)', '(Coh, Level 2b)', '(CR, Level 4)', '(NRCT, Level 2b)'):
        human['medical_uses'][2]['evidence_level'] = level
        code, out = env.check_cli(env.write('testia-levelii.json', human), env.state)
        assert code == 0, '%s is a human study\n%s' % (level, out)


def test_pharmacology_blocks_say_what_they_describe(env):
    """ticket 20: every pharmacokinetics / pharmacodynamics / pharmacovigilance note starts with "Whole drug:" or
    "<phytochemical>:"; interaction rows (pharmacodynamics 6, 7) and pharmacovigilance rows name their item in sub_heading."""
    doc = well_sourced(manjista_as('Testblock', 'Testia blockii'))
    note = {'heading': '', 'html': '<p>Cyperene: inhibits platelet aggregation in vitro. Possible interaction, based on '
                                    'animal/lab study only</p>', 'photo': '', 'photo_tag': '',
            'evidence': 'evidence-based', 'sources': [{'url': 'https://pubmed.ncbi.nlm.nih.gov/70/', 'label': 'J Test 2020, PMID 70'}]}
    doc['pharmacodynamics'].append({'heading': '', 'sub_heading': 'Warfarin', 'index_sort': 6, 'evidence': 'evidence-based',
                                    'sources': [], 'notes': [note], 'phytochemical': 'Cyperene'})
    code, out = env.check_cli(env.write('testia-blockii.json', doc), env.state)
    assert code == 0, 'labelled blocks and a named interacting drug pass\n' + out

    bad = copy.deepcopy(doc)
    bad['pharmacodynamics'][-1]['sub_heading'] = ''
    bad['pharmacovigilance'][0]['sub_heading'] = ' '
    bad['pharmacodynamics'][0]['notes'][0]['html'] = '<p>Placeholder mechanism of action (demo).</p>'
    code, out = env.check_cli(env.write('testia-blockii.json', bad), env.state)
    assert code == 1, 'unlabelled blocks fail\n' + out
    assert 'pharmacodynamics[%d]' % (len(bad['pharmacodynamics']) - 1) in out and 'sub_heading' in out, \
        'an interaction row without the interacting drug fails\n' + out
    assert 'pharmacovigilance[0]' in out and 'sub_heading' in out, 'a pharmacovigilance row without its item fails\n' + out
    assert 'pharmacodynamics[0].notes[0]' in out and 'Whole drug:' in out, 'a note that does not say what it describes fails\n' + out

    colon = copy.deepcopy(doc)
    colon['pharmacodynamics'][0]['notes'][0]['html'] = '<p>https://pubmed.ncbi.nlm.nih.gov/5/ reports it.</p>'
    colon['pharmacodynamics'][1]['notes'][0]['html'] = '<p>In rats (200 mg/kg): reduced oedema.</p>'
    code, out = env.check_cli(env.write('testia-blockii.json', colon), env.state)
    assert 'pharmacodynamics[0].notes[0]' in out and 'pharmacodynamics[1].notes[0]' in out, \
        'a colon in a link or a study description is not a subject\n' + out
    named = copy.deepcopy(doc)
    named['pharmacodynamics'][0]['notes'][0]['html'] = '<p>1,8-cineole: binds GABA-A receptors.</p>'
    code, out = env.check_cli(env.write('testia-blockii.json', named), env.state)
    assert code == 0, 'a phytochemical name with digits and a comma is a subject\n' + out



def test_animal_lab_interactions_carry_the_label(env):
    """Decision record 0001, D1: a drug or food interaction from animal or lab data may be shown, with the exact label
    "Possible interaction, based on animal/lab study only" in its note."""
    doc = well_sourced(manjista_as('Testlabel', 'Testia labelii'))
    label = 'Possible interaction, based on animal/lab study only'

    def interaction(html, index=6, **columns):
        return {'heading': '', 'sub_heading': 'Anticoagulants', 'index_sort': index, 'evidence': 'evidence-based', 'sources': [],
                'notes': [{'heading': '', 'html': html, 'photo': '', 'photo_tag': '', 'evidence': 'evidence-based',
                           'sources': [{'url': 'https://pubmed.ncbi.nlm.nih.gov/71/', 'label': 'J Test 2020, PMID 71'}]}],
                'phytochemical': 'Whole drug', **columns}
    ok = copy.deepcopy(doc)
    ok['pharmacodynamics'] += [interaction('<p>Whole drug: Mechanism: inhibited platelet aggregation in rats. %s</p>' % label),
                               interaction('<p>Whole drug: Mechanism: raises the INR (case report).</p>'),
                               interaction('<p>Whole drug: Mechanism: AChE inhibition in vitro. %s</p>' % label, 7),
                               # decision record 0002, E14.6: the mechanism in its own column, the label in the note
                               interaction('<p>%s</p>' % label, mechanism='Inhibited platelet aggregation in rats',
                                           severity='')]   # E15.2: "Not stated" is the validator's
    code, out = env.check_cli(env.write('testia-labelii.json', ok), env.state)
    assert code == 0, 'labelled animal/lab interactions and a human one pass\n' + out

    n = len(doc['pharmacodynamics'])
    bad = copy.deepcopy(doc)
    bad['pharmacodynamics'] += [interaction('<p>Whole drug: Mechanism: inhibited platelet aggregation in rats.</p>'),
                                interaction('<p>Whole drug: Potential interaction (animal data): antiplatelet.</p>'),
                                interaction('<p>Whole drug: AChE inhibition. Possible interaction based on lab study.</p>', 7),
                                interaction('<p>Two reports.</p>', mechanism='Inhibited platelet aggregation in rats')]
    code, out = env.check_cli(env.write('testia-labelii.json', bad), env.state)
    assert code == 1, 'animal/lab interactions without the exact label fail\n' + out
    for i in range(n, n + 3):
        assert 'pharmacodynamics[%d].notes[0]: an interaction based on animal or lab data' % i in out, (i, out)
    assert 'pharmacodynamics[%d].mechanism: an interaction based on animal or lab data' % (n + 3) in out, \
        'a Mechanism cell resting on animal data needs the label in the note (E14.6)\n' + out
    other = copy.deepcopy(doc)
    other['pharmacodynamics'][0]['notes'][0]['html'] = '<p>Whole drug: inhibited platelet aggregation in rats.</p>'
    code, out = env.check_cli(env.write('testia-labelii.json', other), env.state)
    assert 'must carry the exact label' not in out, 'only interaction headings (6, 7) need the label\n' + out


def test_dosage_forms_are_generic(env):
    """Decision record 0003, Dosage forms and Food forms (replacing 0002, E14.5): company "Generic", "OTC", "POM" or
    empty, the product's generic name in its own column; one row per dosage form, part used and company (replacing
    0001, D6)."""
    doc = well_sourced(manjista_as('Testform', 'Testia formii'))
    code, out = env.check_cli(env.write('testia-formii.json', doc), env.state)
    assert code == 0, 'generic dosage forms pass\n' + out
    otc = copy.deepcopy(doc)
    otc['dosage_forms'][0]['company'] = 'OTC'
    code, out = env.check_cli(env.write('testia-formii.json', otc), env.state)
    assert code == 0, 'an OTC product passes\n' + out
    otc['dosage_forms'][0]['company'] = ''
    code, out = env.check_cli(env.write('testia-formii.json', otc), env.state)
    assert code == 0, 'an empty company passes\n' + out
    two_parts = copy.deepcopy(doc)
    other_part = copy.deepcopy(two_parts['dosage_forms'][0])
    other_part['part_used'] = 'Leaf'
    two_parts['dosage_forms'].append(other_part)
    code, out = env.check_cli(env.write('testia-formii.json', two_parts), env.state)
    assert 'second' not in out, 'the same form of another part used is allowed\n' + out
    bad = copy.deepcopy(doc)
    second = copy.deepcopy(bad['dosage_forms'][0])
    second['dosage_form'] = ' ' + second['dosage_form'].upper()
    bad['dosage_forms'][0].update(company='Testco', brand_name='Generic product')
    second['company'] = 'Testco'
    bad['dosage_forms'].append(second)
    bad['food_forms'] = [{'food_form_used': 'Tea', 'name_of_product': 'Herbal tea', 'parts_used': 'Root', 'company_name': 'Testco',
                          'evidence': 'evidence-based', 'sources': [{'url': 'https://pubmed.ncbi.nlm.nih.gov/94/', 'label': 'J Test 2020, PMID 94'}],
                          'notes': []}]
    code, out = env.check_cli(env.write('testia-formii.json', bad), env.state)
    assert code == 1, 'a company name, no product name or a second row of the same form fails\n' + out
    assert 'dosage_forms[0].company: write "Generic", "OTC" or "POM", or leave it empty' in out, out
    assert "dosage_forms[0].brand_name: write the product's generic name" in out, out
    assert 'dosage_forms[1]: a second' in out and 'one row per dosage form, part used and company' in out, out
    assert 'food_forms[0].company_name: write "Generic", or leave it empty' in out, out


def test_ayush_terms_in_medical_use_notes_only(env):
    """Decision record 0003 (replacing 0002, E14.4): AYUSH terms stand only in Medical uses, each followed by its
    English ("Jwara-Fever"), and stay banned elsewhere."""
    doc = well_sourced(manjista_as('Testterm', 'Testia termii'))
    doc['medical_uses'][0]['diseases'] = 'Jwara-Fever'
    doc['medical_uses'][0]['notes'][0]['html'] = '<p>Jwara-Fever. Traditionally said to calm Vata-Air element.</p>'
    code, out = env.check_cli(env.write('testia-termii.json', doc), env.state)
    assert code == 0, 'AYUSH terms in a medical use note pass\n' + out

    bad = copy.deepcopy(doc)
    bad['medical_uses'][0]['diseases'] = 'Jwara'
    bad['description'][0]['html'] = '<p>Classical term: Jwara.</p>'
    code, out = env.check_cli(env.write('testia-termii.json', bad), env.state)
    assert code == 1, out
    assert 'medical_uses[0].diseases: "jwara" is an AYUSH term' in out, 'column 3 keeps modern terms\n' + out
    assert 'medical_uses[0].notes[0].html' not in out, out
    assert 'description[0].html: "jwara"' in out, 'outside the E14.4 notes the term stays banned\n' + out


def test_pregnancy_and_breast_feeding_category_are_research_targets(env):
    """ticket 20: pharmacovigilance headings 7 (Pregnancy Category) and 8 (Breast Feeding Category) each need a row or a
    searched line (pregnancy_category, breast_feeding_category); for an existing Drug only when empty in the demo."""
    doc = well_sourced(manjista_as('Testpreg', 'Testia pregii'))
    doc['pharmacovigilance'] = [r for r in doc['pharmacovigilance'] if r['index'] not in (7, 8)]
    doc['searched'] = [s for s in doc['searched'] if s['section'] not in ('pregnancy_category', 'breast_feeding_category')]
    code, out = env.check_cli(env.write('testia-pregii.json', doc), env.state)
    assert code == 1 and 'pregnancy_category' in out and 'breast_feeding_category' in out, \
        'missing pregnancy and breast-feeding categories without searched lines fail\n' + out

    doc['searched'].append({'section': 'pregnancy_category', 'note': 'LactMed, WHO monographs and PubMed: no pregnancy data for this herb.'})
    preg = copy.deepcopy(doc['pharmacovigilance'][0])
    # decision record 0002, E14.6: a breast-feeding row is a table row with its category, not a side effect's columns
    for column in ('phytochemical', 'severity', 'advice'):
        preg.pop(column, None)
    preg.update(index=8, sub_heading='LactMed', category='No data', advice='Caution')
    doc['pharmacovigilance'].append(preg)
    code, out = env.check_cli(env.write('testia-pregii.json', doc), env.state)
    assert code == 0, 'a searched line or a row at the heading passes\n' + out

    sections = dict(env.sections, pharmacovigilance='filled')
    state = env.state_file('state-preg.json', sections, {'filled_headings': {'pharmacovigilance': [0, 7, 8]}})
    ash = ashwagandha()
    ash['pharmacovigilance'] = []
    ash['searched'] = [s for s in ash['searched'] if s['section'] not in ('pregnancy_category', 'breast_feeding_category')]
    code, out = env.check_cli(env.write('withania-somnifera.json', ash), state)
    assert 'pregnancy_category' not in out and 'breast_feeding_category' not in out, \
        'an existing Drug whose demo record has both categories is not asked for them\n' + out


def test_food_forms_is_a_research_target(env):
    """ticket 17: food forms is a research target."""
    food = well_sourced(manjista_as('Testfood', 'Testia foodii'))
    food['food_forms'] = []
    food['searched'] = []
    code, out = env.check_cli(env.write('testia-foodii.json', food), env.state)
    assert code == 1 and 'food_forms' in out, 'an empty food forms section needs a searched line\n' + out


# ---- bad arguments print the usage --------------------------------------------------------

def test_bad_arguments_print_the_usage(env):
    code, out = env.check_cli('--state', '--help')
    assert code == 1, 'unknown flag is not taken as the file\n' + out
    assert 'Usage:' in out, 'prints the usage\n' + out


# ---- --reject: a file that fails is moved aside, so a resumed batch does not take it as done ----

def test_reject_moves_a_failing_file_aside(env):
    reject_file = env.write('testia-rejectii.json', one_source())
    code, out, _ = run_script('check_research.py', [reject_file, '--state', env.state, '--reject'])
    assert code == 1, '--reject still fails\n' + out
    assert not os.path.isfile(reject_file) and os.path.isfile(reject_file + '.rejected'), '--reject moves the failing file aside\n' + out


# ---- nothing found is allowed, but reported -------------------------------------------------

def test_nothing_found_is_allowed_but_reported(env):
    empty = manjista_as('Testempty', 'Testia emptii')
    empty['drug']['family'] = ''
    for key in DRUG_SECTIONS:
        empty[key] = []
    empty = searched_for_empty(empty)
    code, out = env.check_cli(env.write('testia-emptii.json', empty), env.state)
    assert code == 0, 'a file with no evidence found still passes when it says what was searched\n' + out
    assert 'not-enough-evidence' in out, 'warns it will be not-enough-evidence\n' + out


# ---- research targets: an empty target needs a `searched` line (ticket 13) ----------------

def test_empty_research_target_needs_a_searched_line(env):
    t = well_sourced(manjista_as('Testtarget', 'Testia targetii'))
    t['lab_values'] = []
    t['important_formulations'] = []
    t['searched'] = []
    code, out = env.check_cli(env.write('testia-targetii.json', t), env.state)
    assert code == 1, 'an empty research target without a searched line fails\n' + out
    assert 'lab_values' in out and 'important_formulations' in out, 'names every empty target\n' + out
    assert 'legal_status is empty' not in out, 'does not ask about a section that has rows\n' + out
    assert 'pharmacodynamics.6 is empty' in out, 'names an empty heading of a section that has rows (0002, E6.4)\n' + out
    t['searched'] = heading_lines(t, skip=('lab_values', 'important_formulations')) + [
        {'section': 'lab_values', 'note': 'No API monograph in the library; no PMC paper gives limits.'},
        {'section': 'important_formulations', 'note': ''}]
    code, out = env.check_cli(env.write('testia-targetii.json', t), env.state)
    assert code == 1, 'a blank searched note does not count\n' + out
    assert 'important_formulations' in out and 'lab_values' not in out, 'only the target with the blank note is named\n' + out
    t['searched'][-1]['note'] = 'Searched the Ayurvedic Formulary references on PMC; none names this Drug.'
    code, out = env.check_cli(env.write('testia-targetii.json', t), env.state)
    assert code == 0, 'every empty target with a searched line passes\n' + out


def test_existing_drug_targets_the_demo_has_need_no_searched_line(env):
    """an existing Drug: a target the demo already has is not researched, so needs no searched line."""
    ash_t = ashwagandha()
    ash_t['important_formulations'] = []
    ash_t['clinical_pharmacology'] = []
    ash_t['searched'] = heading_lines(ash_t, skip=('important_formulations', 'clinical_pharmacology'))
    code, out = env.check_cli(env.write('withania-somnifera.json', ash_t), env.state)
    assert code == 1, 'an existing Drug: an empty target the demo lacks needs a searched line\n' + out
    sections2 = dict(env.sections)
    sections2['important_formulations'] = 'filled'
    sections2['clinical_pharmacology'] = 'filled'
    state2 = env.state_file('state2.json', sections2)
    code, out = env.check_cli(env.write('withania-somnifera.json', ash_t), state2)
    assert code == 0, 'an existing Drug: a target the demo already has needs none\n' + out


def test_existing_drug_fixed_heading_section_partly_filled(env):
    """an existing Drug with a fixed-heading section partly filled: only its empty headings are researched."""
    sections3 = dict(env.sections)
    sections3['important_formulations'] = 'filled'
    sections3['clinical_pharmacology'] = 'filled'
    sections3['pharmacodynamics'] = 'filled'
    sections3['pharmacovigilance'] = 'filled'
    state3 = env.state_file('state3.json', sections3, {'filled_headings': {'pharmacodynamics': [0], 'pharmacovigilance': [2]}})
    ash_h = ashwagandha()
    # the pregnancy / breast-feeding targets (ticket 20) are empty in state3: they say what was searched
    ash_h['searched'] = [{'section': t, 'note': 'LactMed, WHO monographs and PubMed: nothing for this herb.'}
                         for t in ('pregnancy_category', 'breast_feeding_category')]
    ash_h['pharmacovigilance'] = []   # pharmacovigilance is partly filled in state3 too: tested below
    pd_row = dict(ash_h['pharmacodynamics'][0], sub_heading='Warfarin')   # an interaction row names its drug (ticket 20)
    ash_h['pharmacodynamics'] = [dict(copy.deepcopy(pd_row), index_sort=6, phytochemical='Whole drug'),
                                 dict(copy.deepcopy(pd_row), index_sort=0)]
    code, out = env.check_cli(env.write('withania-somnifera.json', ash_h), state3)
    assert code == 1, 'a row at a heading the demo already has fails\n' + out
    assert 'pharmacodynamics[1]' in out and 'pharmacodynamics[0]' not in out, 'names only that row\n' + out
    ash_h['pharmacodynamics'] = [dict(copy.deepcopy(pd_row), index_sort=6, phytochemical='Whole drug')]
    # decision record 0002, E6.4: every other empty heading (of the sections it may research) says what was searched
    ash_h['searched'] = heading_lines(ash_h, [k for k, v in sections3.items() if v == 'empty'],
                                      {'pharmacodynamics': [0], 'pharmacovigilance': [2]})
    code, out = env.check_cli(env.write('withania-somnifera.json', ash_h), state3)
    assert code == 0, ('a row at an empty heading of a filled section passes '
                       '(Drug Interactions into a pharmacodynamics with only a mechanism)\n' + out)
    pv_row = well_sourced(manjista_as('X', 'Testia xii'))['pharmacovigilance'][0]
    ash_h['pharmacovigilance'] = [dict(copy.deepcopy(pv_row), index=0), dict(copy.deepcopy(pv_row), index=2)]
    code, out = env.check_cli(env.write('withania-somnifera.json', ash_h), state3)
    assert code == 1 and 'pharmacovigilance[1]' in out and 'pharmacovigilance[0]' not in out, \
        'pharmacovigilance is filled per heading too (its heading is `index`)\n' + out


# ---- names: "<Latin> - <native script>", one name per row (tickets 14, 21) ---------------------

def test_names_are_latin_dash_native_script(env):
    """ticket 21: a Sanskrit, Hindi, Urdu, Tamil or Malayalam name is "<Latin> - <native script>" (Latin letters, then
    only the language's script), one name; a common name is plain Latin."""
    sc = well_sourced(manjista_as('Testscript', 'Testia scriptii'))
    src = [{'url': 'https://www.wikidata.org/wiki/Q2', 'label': 'Wikidata'}]
    sc['names']['0'] = [{'value': 'Indian Madder', 'sources': copy.deepcopy(src)}]
    sc['names']['4'] = [{'value': "Saad-e-kufi - سعد کوفی", 'sources': copy.deepcopy(src)}]
    code, out = env.check_cli(env.write('testia-scriptii.json', sc), env.state)
    assert code == 0, 'well-formed names pass\n' + out

    bad = copy.deepcopy(sc)
    wrong = {'0': 'मजीठ',                       # Devanagari as a common name
             '2': 'Manjishtha',                 # Latin half only
             '3': 'Majith - மஞ்சிட்டி',          # Tamil script as Hindi
             '4': 'مجيٿهہ - Majith',            # halves the wrong way round
             '5': 'Mancitti, Manjitti - மஞ்சிட்டி',   # two names
             '6': 'Manjatti-മഞ്ചട്ടി'}           # no " - "
    bad['names']['0'] = [{'value': 'Madder - Munjeet', 'sources': copy.deepcopy(src)}]   # a dash in a common name
    bad['names']['4'] = [{'value': 'Majith - مجيٿهہ، فوہ', 'sources': copy.deepcopy(src)}]   # two names, Urdu comma
    for lang, value in wrong.items():
        bad['names'][lang] = [{'value': value, 'sources': copy.deepcopy(src)}]
    code, out = env.check_cli(env.write('testia-scriptii.json', bad), env.state)
    assert code == 1, 'badly formed names fail\n' + out
    for lang in wrong:
        assert 'names.%s[0]: ' % lang in out, 'names.%s fails\n' % lang + out


def test_name_only_sources_count_for_names_only(env):
    """the India Biodiversity Portal and the NMPB count for names only."""
    nm = well_sourced(manjista_as('Testnames', 'Testia namesii'))
    nm['names']['3'].append({'value': 'Majith - मजीठ', 'sources': [{'url': 'https://indiabiodiversity.org/species/show/1', 'label': 'IBP'}]})
    nm['names']['5'].append({'value': 'Manjitti - மஞ்சிட்டி', 'sources': [{'url': 'https://www.nmpb.nic.in/medicinal_list', 'label': 'NMPB'}]})
    nm['natural_content'][0]['sources'] = [{'url': 'https://indiabiodiversity.org/species/show/1', 'label': 'IBP'}]
    nm['natural_content'][0]['notes'][0]['sources'] = []
    code, out = env.check_cli(env.write('testia-namesii.json', nm), env.state)
    assert 'names.3[' not in out and 'names.5[' not in out, 'a name from the India Biodiversity Portal or the NMPB counts\n' + out
    assert code == 1 and 'natural_content[0]' in out, 'but not a section claim\n' + out
    tx = well_sourced(manjista_as('Testtaxon', 'Testia taxonii'))
    tx['drug']['sources'] = [{'url': 'https://indiabiodiversity.org/species/show/1', 'label': 'IBP'}]
    code, out = env.check_cli(env.write('testia-taxonii.json', tx), env.state)
    assert 'drug: source https://indiabiodiversity.org' in out, 'nor the Drug taxonomy (names only)\n' + out


def test_name_only_from_the_name_sources(env):
    """a name only from the name sources: POWO and the other allowlisted sites do not give names."""
    ns = well_sourced(manjista_as('Testnamesrc', 'Testia namesrcii'))
    ns['names']['3'].append({'value': 'Majith - मजीठ', 'sources': [{'url': 'https://powo.science.kew.org/taxon/1', 'label': 'POWO'}]})
    ns['names']['5'].append({'value': 'Manjitti - மஞ்சிட்டி', 'sources': [{'url': 'https://pmc.ncbi.nlm.nih.gov/articles/PMC1/', 'label': 'J Test 2020, PMID 1'}]})
    code, out = env.check_cli(env.write('testia-namesrcii.json', ns), env.state)
    assert code == 1, 'a name from a site that is no name source fails\n' + out
    expected = 'names.3[%d]: source https://powo.science.kew.org/taxon/1 is not a name source' % (len(ns['names']['3']) - 1)
    assert expected in out, 'names it\n' + out
    assert 'names.5[' not in out, 'a PMC paper is a name source\n' + out


# ---- a dose from the library's pharmacopoeia may stand on that one source (ticket 15) --------

def test_library_pharmacopoeia_dose(env):
    api = well_sourced(manjista_as('Testapi', 'Testia apii'))
    api['medical_uses'][0]['dosage'] = '3-6 g (powder)'
    api['medical_uses'][0]['sources'] = [dict(api_source(122), label='Ayu · ' + api_source(122)['label'])]
    api['lab_values'][0]['sources'] = [api_source(123)]      # the book counts for an evidence-based claim too
    for nt in api['lab_values'][0]['notes']:      # decision record 0003, Lab values: a note cites its own source
        nt['sources'] = [api_source(123)]
    api['names']['2'].append({'value': 'Testamusta - टेस्टमुस्ता', 'sources': [api_source(121)]})   # and for a name
    code, out = env.check_cli(env.write('testia-apii.json', api), env.state)
    assert code == 0, 'a dose cited from the library pharmacopoeia alone passes\n' + out
    assert 'lab_values[0]' not in out and 'names.2[' not in out, 'the library book counts for an evidence-based claim and a name\n' + out

    unknown = copy.deepcopy(api)
    unknown['lab_values'][0]['sources'][0]['library'] = 'api-9-9'
    code, out = env.check_cli(env.write('testia-apii.json', unknown), env.state)
    assert code == 1 and 'lab_values[0]' in out, 'a book citing a volume the library does not have does not count\n' + out
    book = copy.deepcopy(api)
    del book['lab_values'][0]['sources'][0]['library']
    code, out = env.check_cli(env.write('testia-apii.json', book), env.state)
    assert code == 1 and 'lab_values[0]' in out, 'the same book without the library field counts only for traditional use\n' + out


# ---- a broken library index is an error, never silently ignored ------------------------------

def test_broken_library_index_is_an_error(env):
    bad_lib = env.write('badlib.json', {'volumes': [{'id': 'v', 'label': 'x', 'file': '../../secret.pdf'}], 'monographs': []})
    good = env.write('testia-goodii.json', well_sourced(manjista_as('Testgood', 'Testia goodii')))
    code, out, _ = run_script('check_research.py', [good, '--state', env.state, '--library', bad_lib])
    assert code == 1, 'a volume file that is a path fails\n' + out
    assert 'file must be a file name' in out, 'says why\n' + out


# ---- ticket 21: wording, one name per cell, count limits, name format ------------------------

def test_banned_words_are_refused(env):
    """ticket 21: the words in ai_research/wording.json are refused anywhere in the content (whole words, any
    case); a `banned_alone` word only as a whole cell. Names, formulation names and source labels are not checked."""
    doc = well_sourced(manjista_as('Testword', 'Testia wordii'))
    doc['medical_uses'][2]['diseases'] = 'Breast cancer'      # a pharmacological action: the modern term
    doc['medical_uses'][1]['sources'][0]['label'] += ' (Amavata chapter)'
    doc['important_formulations'] = [{'formulation': 'Jwarahara kashaya', 'parts_used': 'Root', 'system_of_medicine': 'Ayurveda',
                                      'dosage_form_under': '', 'dosage_form_som': '', 'classification': 'Unclassified',
                                      'relationship': 'Contains it as an ingredient', 'evidence': 'traditional-use',
                                      'sources': [{'url': 'https://pubmed.ncbi.nlm.nih.gov/90/', 'label': 'J Test 2020, PMID 90'}], 'notes': []}]
    code, out = env.check_cli(env.write('testia-wordii.json', doc), env.state)
    assert code == 0, 'specific wording, a formulation name and a source label pass\n' + out

    bad = copy.deepcopy(doc)
    bad['description'][0]['html'] = '<p>Used as a Blood Purifier.</p>'
    bad['medical_uses'][2]['diseases'] = 'Cancer.'
    bad['food_forms'] = [{'food_form_used': 'Tea', 'name_of_product': 'Pitta Shamak tea', 'parts_used': 'Root',
                          'company_name': 'Generic', 'evidence': 'evidence-based',
                          'sources': [{'url': 'https://pubmed.ncbi.nlm.nih.gov/93/', 'label': 'J Test 2020, PMID 93'}], 'notes': []}]
    bad['pharmacodynamics'][0]['notes'][0]['html'] = '<p>Whole drug: balances Vata DOSHA.</p>'
    code, out = env.check_cli(env.write('testia-wordii.json', bad), env.state)
    assert code == 1, 'banned words fail\n' + out
    assert 'description[0].html: "blood purifier"' in out, 'a vague term in a note fails\n' + out
    assert 'medical_uses[2].diseases: "cancer" alone' in out, '"cancer" alone fails, a final full stop too\n' + out
    assert 'pharmacodynamics[0].notes[0].html: "dosha"' in out, 'a classical term fails, in any case\n' + out
    assert 'food_forms[0]' not in out, 'a product name is a proper name, not checked\n' + out


def test_one_name_per_cell(env):
    """ticket 21: a phytochemical, disease / action, formulation, interacting drug or food, or pharmacovigilance item
    is one name: "," "+" "/" " and " are refused, except a comma between digits and the exceptions in wording.json."""
    doc = well_sourced(manjista_as('Testone', 'Testia onenameii'))
    doc['natural_content'][0]['phyto_chemical'] = '1,8-cineole'
    doc['medical_uses'][2]['diseases'] = 'Nausea And Vomiting'           # an exception, any case
    code, out = env.check_cli(env.write('testia-onenameii.json', doc), env.state)
    assert code == 0, 'a comma between digits and a listed exception pass\n' + out

    bad = copy.deepcopy(doc)
    bad['natural_content'][0]['phyto_chemical'] = 'Alizarin, purpurin'
    bad['medical_uses'][1]['diseases'] = 'Diarrhoea and dysentery'
    bad['pharmacovigilance'][0]['sub_heading'] = 'Nausea/headache'
    bad['pharmacodynamics'].append({'heading': '', 'sub_heading': 'Warfarin + aspirin', 'index_sort': 6, 'evidence': 'evidence-based',
                                    'sources': [], 'notes': copy.deepcopy(bad['pharmacodynamics'][0]['notes']),
                                    'phytochemical': 'Whole drug'})
    bad['important_formulations'] = [{'formulation': 'Manjishthadi kwatha and churna', 'parts_used': 'Root',
                                      'system_of_medicine': 'Ayurveda', 'dosage_form_under': '', 'dosage_form_som': '',
                                      'evidence': 'traditional-use',
                                      'sources': [{'url': 'https://pubmed.ncbi.nlm.nih.gov/91/', 'label': 'J Test 2020, PMID 91'}], 'notes': []}]
    code, out = env.check_cli(env.write('testia-onenameii.json', bad), env.state)
    assert code == 1, 'clusters fail\n' + out
    for path in ('natural_content[0].phyto_chemical', 'medical_uses[1].diseases', 'pharmacovigilance[0].sub_heading',
                 'pharmacodynamics[%d].sub_heading' % (len(bad['pharmacodynamics']) - 1), 'important_formulations[0].formulation'):
        assert any(line.startswith('ERROR: ' + path + ': ') and 'more than one name' in line for line in out.splitlines()), \
            path + ' fails\n' + out


def test_count_and_order_limits(env):
    """ticket 21: natural content at most 10 nutrients (type 0) and 12 phytochemicals (type 1), distinct names;
    formulations at most 8 per system, system one of Ayurveda, Siddha, Unani, Homeopathy, rows in that order."""
    doc = well_sourced(manjista_as('Testcount', 'Testia countii'))
    base = copy.deepcopy(doc['natural_content'][0])

    def chem(kind, name):
        return dict(copy.deepcopy(base), type=kind, phyto_chemical=name)

    def form(system, name):
        return {'formulation': name, 'parts_used': 'Root', 'system_of_medicine': system, 'dosage_form_under': '',
                'dosage_form_som': '', 'classification': 'Unclassified', 'relationship': 'Contains it as an ingredient',
                'evidence': 'traditional-use',
                'sources': [{'url': 'https://pubmed.ncbi.nlm.nih.gov/92/', 'label': 'J Test 2020, PMID 92'}], 'notes': []}

    doc['natural_content'] = ([chem(0, 'Nutrient %d' % n) for n in range(10)] + [chem(0, 'Nutrient 0')]
                              + [chem(1, 'Chemical %d' % n) for n in range(12)])
    doc['important_formulations'] = ([form('Ayurveda', 'Ayur %d' % n) for n in range(8)] + [form('Siddha', 'Sid')]
                                     + [form('Unani', 'Una')] + [form('Homeopathy', 'Hom')])
    code, out = env.check_cli(env.write('testia-countii.json', doc), env.state)
    assert code == 0, '10 nutrients (one named twice), 12 phytochemicals, 8 formulations per system in order pass\n' + out

    bad = copy.deepcopy(doc)
    bad['natural_content'] += [chem(0, 'Nutrient 10'), chem(1, 'Chemical 12')]
    bad['important_formulations'].insert(0, form('Ayurveda', 'Ayur 8'))
    code, out = env.check_cli(env.write('testia-countii.json', bad), env.state)
    assert code == 1, 'too many fail\n' + out
    assert 'natural_content: 11 nutrients' in out and 'natural_content: 13 phytochemicals' in out, 'names both counts\n' + out
    assert 'important_formulations: 9 Ayurveda' in out, 'names the system over 8\n' + out

    order = copy.deepcopy(doc)
    order['important_formulations'] = [form('Unani', 'Una'), form('Ayurveda', 'Ayur'), form('Folk', 'Folk')]
    code, out = env.check_cli(env.write('testia-countii.json', order), env.state)
    assert code == 1, 'wrong order or an unknown system fails\n' + out
    assert 'important_formulations[1]: out of order' in out, 'a row out of system order fails\n' + out
    assert 'important_formulations[2].system_of_medicine' in out, 'an unknown system fails\n' + out


def test_natural_contents_rules_of_decision_0003(env):
    """0003, Natural contents: Range/Value is empty or an amount with a unit, every row has a note, the general note
    is bullet points each under 200 words."""
    doc = well_sourced(manjista_as('Testnatc', 'Testia natcii'))
    code, out = env.check_cli(env.write('testia-natcii.json', doc), env.state)
    assert code == 0, out
    bad = copy.deepcopy(doc)
    bad['natural_content'][0]['range_of_value'] = 'high'
    bad['natural_content'][1]['notes'] = []
    bad['natural_content_notes'][0]['html'] = '<p>Not bullets.</p>'
    code, out = env.check_cli(env.write('testia-natcii.json', bad), env.state)
    assert code == 1, out
    for path in ('natural_content[0].range_of_value', 'natural_content[1].notes', 'natural_content_notes[0].html'):
        assert 'ERROR: ' + path + ': ' in out, path + '\n' + out


# ---- ticket 22 round 2: mandatory searches, regional Wikipedias -----------------------------

def test_trial_and_safety_searches_are_mandatory(env):
    """an empty clinical pharmacology must have searched ClinicalTrials.gov, CTRI and PubMed; an empty pregnancy
    category WHO, an empty breast-feeding category LactMed and WHO (each named in its searched note)."""
    doc = well_sourced(manjista_as('Testsearch', 'Testia searchii'))
    doc['clinical_pharmacology'] = []
    doc['pharmacovigilance'] = [r for r in doc['pharmacovigilance'] if r['index'] not in (7, 8)]
    doc = searched_for_empty(doc)
    code, out = env.check_cli(env.write('testia-searchii.json', doc), env.state)
    assert code == 0, 'searched notes naming the required sources pass\n' + out

    for s in doc['searched']:
        if s['section'] == 'clinical_pharmacology':
            s['note'] = 'Searched PubMed; no trial.'
        elif s['section'] == 'pregnancy_category':
            s['note'] = 'Searched PubMed; nothing on who should avoid it.'
        elif s['section'] == 'breast_feeding_category':
            s['note'] = 'Searched WHO monographs; nothing.'
    code, out = env.check_cli(env.write('testia-searchii.json', doc), env.state)
    assert code == 1, 'a searched note missing a required source fails\n' + out
    assert 'clinical_pharmacology: the searched note must name ClinicalTrials.gov, CTRI' in out, 'names the missing ones\n' + out
    assert 'pregnancy_category: the searched note must name WHO' in out, '"who" in prose is not WHO\n' + out
    assert 'breast_feeding_category: the searched note must name LactMed' in out, out

    for s in doc['searched']:
        if s['section'] == 'clinical_pharmacology':
            s['note'] = 'Searched clinicaltrials.gov, ctri and pubmed.'
    code, out = env.check_cli(env.write('testia-searchii.json', doc), env.state)
    assert 'clinical_pharmacology: the searched note' not in out, 'the names match in any case (but WHO)\n' + out

    # a validated file whose rows validation removed: apply_validation's own note stands for the search
    for s in doc['searched']:
        s['note'] = VALIDATION_EMPTIED_NOTE
    code, out = env.check_cli(env.write('testia-searchii.json', doc), env.state)
    assert code == 0, 'a target the validation emptied passes the gate\n' + out


def test_regional_wikipedias_count_for_names_only(env):
    """sa, hi, ur, ta and ml.wikipedia.org may give a name (its native-script half); not en.wikipedia.org, and not a
    section claim."""
    nm = well_sourced(manjista_as('Testwiki', 'Testia wikii'))
    nm['names']['2'].append({'value': 'Musta - मुस्ता', 'sources': [{'url': 'https://sa.wikipedia.org/wiki/x', 'label': 'Sanskrit Wikipedia'}]})
    nm['names']['4'].append({'value': 'Saad Kufi - سعد کوفی', 'sources': [{'url': 'https://ur.wikipedia.org/wiki/x', 'label': 'Urdu Wikipedia'}]})
    nm['names']['3'].append({'value': 'Motha - मोथा', 'sources': [{'url': 'https://en.wikipedia.org/wiki/x', 'label': 'English Wikipedia'}]})
    nm['natural_content'][0]['sources'] = [{'url': 'https://hi.wikipedia.org/wiki/x', 'label': 'Hindi Wikipedia'}]
    nm['natural_content'][0]['notes'][0]['sources'] = []
    code, out = env.check_cli(env.write('testia-wikii.json', nm), env.state)
    assert code == 1, out
    assert 'names.2[' not in out and 'names.4[' not in out, 'a name from a regional Wikipedia counts\n' + out
    assert 'https://en.wikipedia.org/wiki/x does not count' in out, 'English Wikipedia is no name source\n' + out
    assert 'natural_content[0]' in out, 'a regional Wikipedia is no source for a section claim\n' + out


# ---- decision record 0002, E14 writing rules (ticket 07) --------------------------------------

def test_e14_2_natural_contents_general_note_at_the_gate(env):
    """E14.2: natural contents (the file's or the admin's) need the Natural contents general note; the admin's counts."""
    doc = well_sourced(manjista_as('Testnatural', 'Testia naturalii'))
    code, out = env.check_cli(env.write('testia-naturalii.json', doc), env.state)
    assert code == 0, out
    bad = dict(doc, natural_content_notes=[], searched=doc['searched'] + [{'section': 'natural_content_notes', 'note': 'Nothing.'}])
    code, out = env.check_cli(env.write('testia-naturalii.json', bad), env.state)
    assert code == 1 and 'natural_content_notes: ' in out and 'E14.2' in out, out

    # an existing Drug: the admin's natural contents need the note too, and the admin's note counts
    ash = dict(ashwagandha(), natural_content_notes=[])
    ash['searched'] = ash['searched'] + [{'section': 'natural_content_notes', 'note': 'Nothing.'}]
    sections = dict(env.sections, natural_content='filled')
    code, out = env.check_cli(env.write('withania-somnifera.json', ash), env.state_file('ncn.json', sections))
    assert code == 1 and 'E14.2' in out, out
    sections = dict(sections, natural_content_notes='filled')
    code, out = env.check_cli(env.write('withania-somnifera.json', ash), env.state_file('ncn2.json', sections))
    assert code == 0, out


def test_e14_writing_rules_at_the_gate(env):
    """An empty Adulterants section with no searched line (decision record 0003, section 7), E14.3 the Medical uses
    general note, E14.4 AYUSH terms in cells, E14.8 invented categories, E14.13 "Not retrieved" rows: each fails the
    gate with its rule named."""
    doc = well_sourced(manjista_as('Testwrite', 'Testia writei'))
    code, out = env.check_cli(env.write('testia-writei.json', doc), env.state)
    assert code == 0, out

    bad = copy.deepcopy(doc)
    bad['searched'] = [s for s in bad['searched'] if s['section'] != 'adulterants']
    bad['medical_uses_notes'] = []
    bad['searched'].append({'section': 'medical_uses_notes', 'note': 'Nothing.'})
    bad['medical_uses'][0]['diseases'] = 'Kapha disorders'
    bad['pharmacovigilance'][0]['sub_heading'] = 'Working equivalent'
    bad['lab_values'][0]['reference_value'] = 'Not retrieved'
    code, out = env.check_cli(env.write('testia-writei.json', bad), env.state)
    assert code == 1, out
    assert 'adulterants is empty with no `searched` line' in out, 'adulterants\n' + out
    assert 'medical_uses_notes: ' in out and 'E14.3' in out, out
    assert 'medical_uses[0].diseases: "kapha"' in out and 'decision record 0003' in out, out
    assert 'pharmacovigilance[0].sub_heading: ' in out and 'E14.8' in out, out
    assert 'lab_values[0].reference_value: ' in out and 'E14.13' in out, out

    # an existing Drug whose demo has the Medical uses notes: the admin's note counts
    sections = dict(env.sections, medical_uses_notes='filled')
    ash = ashwagandha()
    ash['medical_uses_notes'] = []
    code, out = env.check_cli(env.write('withania-somnifera.json', ash), env.state_file('mun.json', sections))
    assert code == 0, out
    no_note = dict(ash, searched=ash['searched'] + [{'section': 'medical_uses_notes', 'note': 'Nothing.'}])
    code, out = env.check_cli(env.write('withania-somnifera.json', no_note), env.state_file('mun2.json', dict(env.sections)))
    assert code == 1 and 'E14.3' in out, out
    # the admin's medical uses need the note too, when this file adds none
    sections = dict(env.sections, medical_uses='filled')
    code, out = env.check_cli(env.write('withania-somnifera.json', dict(no_note, medical_uses=[])),
                              env.state_file('mun3.json', sections))
    assert code == 1 and 'E14.3' in out, out
