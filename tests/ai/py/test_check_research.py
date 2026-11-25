"""End-to-end tests for tools/ai/check_research.py, the gate every research file must pass before
validation and import. No database, no web: fixture files and a small state file.
Python port of tests/ai/test_check_research.php (ticket 18).

  .venv\\Scripts\\python -m pytest tests/ai/py/test_check_research.py -q
"""
import copy
import os

import pytest

from fixtures import (DRUG_SECTIONS, api_library_fixture, api_source, manjista_as, run_script,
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
    one['pharmacovigilance'][0]['sources'] = [{'url': 'https://pubmed.ncbi.nlm.nih.gov/1/', 'label': 'PubMed'}]
    one['pharmacovigilance'][0]['notes'][0]['sources'] = [{'url': 'https://pubmed.ncbi.nlm.nih.gov/1/', 'label': 'PubMed, same paper'}]
    one['legal_status'][0]['sources'] = [{'url': 'https://www.iucnredlist.org/a', 'label': 'IUCN'},
                                         {'url': 'https://cites.org/b', 'label': 'CITES'}]
    one['legal_status'][0]['notes'][0]['sources'] = []
    one['medical_uses'][0]['dosage'] = '1-3 g'
    one['medical_uses'][0]['sources'] = [{'url': 'https://pubmed.ncbi.nlm.nih.gov/3/', 'label': 'Classical · Ayurveda · PubMed'}]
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
    ash = well_sourced(manjista_as('Ashwagandha', 'Withania somnifera (L.) Dunal'))
    code, out = env.check_cli(env.write('withania-somnifera.json', ash), env.state)
    assert code == 1, 'researching a filled section of an existing Drug fails\n' + out
    assert 'natural_content' in out and 'names.6' in out and 'Drug 2' in out, 'names the filled section and language\n' + out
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


def test_legal_status_authority_page_and_not_listed(env):
    """ticket 19: "Not listed" stands on the named authority's own (search) page; any official list may be named."""
    def row(status, authority, urls, note_urls=()):
        return {'legal_status': status, 'authority': authority, 'parts_used': '', 'evidence': 'evidence-based',
                'sources': [{'url': u, 'label': 'page'} for u in urls],
                'notes': [{'heading': '', 'html': '<p>Checked.</p>', 'photo': '', 'photo_tag': '', 'evidence': 'evidence-based',
                           'sources': [{'url': u, 'label': 'page'} for u in note_urls]}] if note_urls else []}
    legal = well_sourced(manjista_as('Testlegal', 'Testia legalii'))
    legal['legal_status'] = [
        row('Not listed', 'CITES', ['https://checklist.cites.org/#/en/search/output_layout=alphabetical&scientific_name=Testia']),
        row('Not listed', 'CITES', ['https://www.iucnredlist.org/search?query=Testia']),
        row('Not yet assessed', 'IUCN', [], ['https://www.iucnredlist.org/search?query=Testia']),
        row('Not listed', 'CAMP', ['https://pubmed.ncbi.nlm.nih.gov/5/']),
        row('Schedule E(1)', 'Drugs and Cosmetics Rules, 1945', ['https://pubmed.ncbi.nlm.nih.gov/6/']),
        row('Appendix II', 'CITES', ['https://www.iucnredlist.org/species/1/1']),
        row('Not listed', 'IUCN Red List', ['https://www.iucnredlist.org/search?query=Testia']),
    ]
    code, out = env.check_cli(env.write('testia-legalii.json', legal), env.state)
    assert code == 1, 'a "not listed" without its authority page fails\n' + out
    assert 'legal_status[0]' not in out, '"Not listed" from the CITES checklist search passes\n' + out
    assert 'legal_status[1]' in out and 'cites.org' in out, '"Not listed" in CITES from the IUCN page fails, naming the site it needs\n' + out
    assert 'legal_status[2]' not in out, '"Not yet assessed" from the IUCN search, cited on the note, passes\n' + out
    assert 'legal_status[3]' in out, '"Not listed" for an authority without a known site fails\n' + out
    assert 'legal_status[4]' not in out, 'another official list (Schedule E(1)) passes\n' + out
    assert 'legal_status[5]' not in out, 'a positive status needs only one counting source\n' + out
    assert 'legal_status[6]' not in out, 'the authority is recognised in a longer name ("IUCN Red List")\n' + out


# ---- ticket 20: evidence level and system on medical uses; human evidence only for pharmacological rows ----

def test_medical_use_reference_starts_with_evidence_level_and_system(env):
    doc = well_sourced(manjista_as('Testlevel', 'Testia levelii'))
    code, out = env.check_cli(env.write('testia-levelii.json', doc), env.state)
    assert code == 0, '"Classical · Ayurveda · ..." and "RCT · ..." references pass\n' + out

    bad = copy.deepcopy(doc)
    bad['medical_uses'][0]['sources'][0]['label'] = 'Charaka samhitha'
    bad['medical_uses'][1]['sources'][0]['label'] = 'Classical · Charaka samhitha'
    bad['medical_uses'][2]['sources'][0]['label'] = 'Animal · Demo reference 3'
    code, out = env.check_cli(env.write('testia-levelii.json', bad), env.state)
    assert code == 1, 'references without their labels fail\n' + out
    assert 'medical_uses[0]' in out and 'evidence level' in out, 'a reference without an evidence level fails\n' + out
    assert 'medical_uses[1]' in out and 'system' in out, 'a classical reference without its system fails\n' + out
    assert 'medical_uses[2]' in out and 'experimental_pharmacology' in out, \
        'an animal study in medical uses fails and says where it belongs\n' + out

    human = copy.deepcopy(doc)
    human['medical_uses'][2]['sources'][0]['label'] = 'Classical · Ayurveda · Demo reference 3'
    code, out = env.check_cli(env.write('testia-levelii.json', human), env.state)
    assert code == 1 and 'medical_uses[2]' in out and 'human' in out, \
        'a pharmacological row needs a human study (SR/MA, RCT, Cohort, Case report)\n' + out
    for level in ('SR/MA', 'Cohort', 'Case report'):
        human['medical_uses'][2]['sources'][0]['label'] = level + ' · Demo reference 3'
        code, out = env.check_cli(env.write('testia-levelii.json', human), env.state)
        assert code == 0, '%s is a human study\n%s' % (level, out)


def test_pharmacology_blocks_say_what_they_describe(env):
    """ticket 20: every pharmacokinetics / pharmacodynamics / pharmacovigilance note starts with "Whole drug:" or
    "<phytochemical>:"; interaction rows (pharmacodynamics 6, 7) and pharmacovigilance rows name their item in sub_heading."""
    doc = well_sourced(manjista_as('Testblock', 'Testia blockii'))
    note = {'heading': '', 'html': '<p>Cyperene: inhibits platelet aggregation in vitro.</p>', 'photo': '', 'photo_tag': '',
            'evidence': 'evidence-based', 'sources': [{'url': 'https://pubmed.ncbi.nlm.nih.gov/70/', 'label': 'PubMed'}]}
    doc['pharmacodynamics'].append({'heading': '', 'sub_heading': 'Warfarin', 'index_sort': 6, 'evidence': 'evidence-based',
                                    'sources': [], 'notes': [note]})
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


def test_pregnancy_and_breast_feeding_category_are_research_targets(env):
    """ticket 20: pharmacovigilance headings 7 (Pregnancy Category) and 8 (Breast Feeding Category) each need a row or a
    searched line (pregnancy_category, breast_feeding_category); for an existing Drug only when empty in the demo."""
    doc = well_sourced(manjista_as('Testpreg', 'Testia pregii'))
    doc['pharmacovigilance'] = [r for r in doc['pharmacovigilance'] if r['index'] not in (7, 8)]
    doc['searched'] = [s for s in doc['searched'] if s['section'] not in ('pregnancy_category', 'breast_feeding_category')]
    code, out = env.check_cli(env.write('testia-pregii.json', doc), env.state)
    assert code == 1 and 'pregnancy_category' in out and 'breast_feeding_category' in out, \
        'missing pregnancy and breast-feeding categories without searched lines fail\n' + out

    doc['searched'].append({'section': 'pregnancy_category', 'note': 'LactMed and PubMed: no pregnancy data for this herb.'})
    preg = copy.deepcopy(doc['pharmacovigilance'][0])
    preg.update(index=8, sub_heading='Breast feeding')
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
    t['searched'] = []
    code, out = env.check_cli(env.write('testia-targetii.json', t), env.state)
    assert code == 1, 'an empty research target without a searched line fails\n' + out
    assert 'lab_values' in out and 'important_formulations' in out, 'names every empty target\n' + out
    assert 'clinical_pharmacology' not in out, 'does not ask about a section that is no target\n' + out
    t['searched'] = [{'section': 'lab_values', 'note': 'No API monograph in the library; no PMC paper gives limits.'},
                     {'section': 'important_formulations', 'note': ''}]
    code, out = env.check_cli(env.write('testia-targetii.json', t), env.state)
    assert code == 1, 'a blank searched note does not count\n' + out
    assert 'important_formulations' in out and 'lab_values' not in out, 'only the target with the blank note is named\n' + out
    t['searched'][1]['note'] = 'Searched the Ayurvedic Formulary references on PMC; none names this Drug.'
    code, out = env.check_cli(env.write('testia-targetii.json', t), env.state)
    assert code == 0, 'every empty target with a searched line passes\n' + out


def test_existing_drug_targets_the_demo_has_need_no_searched_line(env):
    """an existing Drug: a target the demo already has is not researched, so needs no searched line."""
    ash_t = ashwagandha()
    ash_t['searched'] = []
    code, out = env.check_cli(env.write('withania-somnifera.json', ash_t), env.state)
    assert code == 1, 'an existing Drug: an empty target the demo lacks needs a searched line\n' + out
    sections2 = dict(env.sections)
    sections2['important_formulations'] = 'filled'
    state2 = env.state_file('state2.json', sections2)
    code, out = env.check_cli(env.write('withania-somnifera.json', ash_t), state2)
    assert code == 0, 'an existing Drug: a target the demo already has needs none\n' + out


def test_existing_drug_fixed_heading_section_partly_filled(env):
    """an existing Drug with a fixed-heading section partly filled: only its empty headings are researched."""
    sections3 = dict(env.sections)
    sections3['important_formulations'] = 'filled'
    sections3['pharmacodynamics'] = 'filled'
    sections3['pharmacovigilance'] = 'filled'
    state3 = env.state_file('state3.json', sections3, {'filled_headings': {'pharmacodynamics': [0], 'pharmacovigilance': [2]}})
    ash_h = ashwagandha()
    # the pregnancy / breast-feeding targets (ticket 20) are empty in state3: they say what was searched
    ash_h['searched'] = [{'section': t, 'note': 'LactMed and PubMed: nothing for this herb.'}
                         for t in ('pregnancy_category', 'breast_feeding_category')]
    ash_h['pharmacovigilance'] = []   # pharmacovigilance is partly filled in state3 too: tested below
    pd_row = dict(ash_h['pharmacodynamics'][0], sub_heading='Warfarin')   # an interaction row names its drug (ticket 20)
    ash_h['pharmacodynamics'] = [dict(copy.deepcopy(pd_row), index_sort=6), dict(copy.deepcopy(pd_row), index_sort=0)]
    code, out = env.check_cli(env.write('withania-somnifera.json', ash_h), state3)
    assert code == 1, 'a row at a heading the demo already has fails\n' + out
    assert 'pharmacodynamics[1]' in out and 'pharmacodynamics[0]' not in out, 'names only that row\n' + out
    ash_h['pharmacodynamics'] = [dict(copy.deepcopy(pd_row), index_sort=6)]
    code, out = env.check_cli(env.write('withania-somnifera.json', ash_h), state3)
    assert code == 0, ('a row at an empty heading of a filled section passes '
                       '(Drug Interactions into a pharmacodynamics with only a mechanism)\n' + out)
    pv_row = well_sourced(manjista_as('X', 'Testia xii'))['pharmacovigilance'][0]
    ash_h['pharmacovigilance'] = [dict(copy.deepcopy(pv_row), index=0), dict(copy.deepcopy(pv_row), index=2)]
    code, out = env.check_cli(env.write('withania-somnifera.json', ash_h), state3)
    assert code == 1 and 'pharmacovigilance[1]' in out and 'pharmacovigilance[0]' not in out, \
        'pharmacovigilance is filled per heading too (its heading is `index`)\n' + out


# ---- names: the script must fit the language (ticket 14) ------------------------------------

def test_names_script_must_fit_the_language(env):
    sc = well_sourced(manjista_as('Testscript', 'Testia scriptii'))
    powo = [{'url': 'https://www.wikidata.org/wiki/Q2', 'label': 'Wikidata'}]
    sc['names']['3'].append({'value': 'மஞ்சிட்டி', 'sources': copy.deepcopy(powo)})   # Tamil script as a Hindi name
    sc['names']['0'].append({'value': 'मजीठ', 'sources': copy.deepcopy(powo)})        # Devanagari as an English name
    sc['names']['5'].append({'value': 'Manjitti', 'sources': copy.deepcopy(powo)})    # a transliteration is fine
    code, out = env.check_cli(env.write('testia-scriptii.json', sc), env.state)
    assert code == 1, 'a name in the wrong script fails\n' + out
    assert 'names.3[%d]' % (len(sc['names']['3']) - 1) in out and 'names.0[0]' in out, 'names both wrong-script names\n' + out
    assert 'names.5[' not in out, 'a transliteration is accepted\n' + out


def test_name_only_sources_count_for_names_only(env):
    """the India Biodiversity Portal and the NMPB count for names only."""
    nm = well_sourced(manjista_as('Testnames', 'Testia namesii'))
    nm['names']['3'].append({'value': 'मजीठ', 'sources': [{'url': 'https://indiabiodiversity.org/species/show/1', 'label': 'IBP'}]})
    nm['names']['5'].append({'value': 'Manjitti', 'sources': [{'url': 'https://www.nmpb.nic.in/medicinal_list', 'label': 'NMPB'}]})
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
    ns['names']['3'].append({'value': 'Majith', 'sources': [{'url': 'https://powo.science.kew.org/taxon/1', 'label': 'POWO'}]})
    ns['names']['5'].append({'value': 'Manjitti', 'sources': [{'url': 'https://pmc.ncbi.nlm.nih.gov/articles/PMC1/', 'label': 'PMC'}]})
    code, out = env.check_cli(env.write('testia-namesrcii.json', ns), env.state)
    assert code == 1, 'a name from a site that is no name source fails\n' + out
    expected = 'names.3[%d]: source https://powo.science.kew.org/taxon/1 is not a name source' % (len(ns['names']['3']) - 1)
    assert expected in out, 'names it\n' + out
    assert 'names.5[' not in out, 'a PMC paper is a name source\n' + out


# ---- a dose from the library's pharmacopoeia may stand on that one source (ticket 15) --------

def test_library_pharmacopoeia_dose(env):
    api = well_sourced(manjista_as('Testapi', 'Testia apii'))
    api['medical_uses'][0]['dosage'] = '3-6 g (powder)'
    api['medical_uses'][0]['sources'] = [dict(api_source(122), label='Classical · Ayurveda · ' + api_source(122)['label'])]
    api['lab_values'][0]['sources'] = [api_source(123)]      # the book counts for an evidence-based claim too
    api['lab_values'][0]['notes'][0]['sources'] = []
    api['names']['2'].append({'value': 'Testamusta', 'sources': [api_source(121)]})   # and for a name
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
