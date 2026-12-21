"""Decision record 0002 (ai_research/decisions/0002-reference-comparison.md): the rules set from the Almond, Ashoka
and Manjista reference comparison. Pure tests (no database, no web) on the gate's rules, validation and the admin
rows module; the importer's side (placeholders replaced and restored, additions) is in test_import_drugs.py.

  .venv\\Scripts\\python -m pytest tests/ai/py/test_decision_0002.py -q
"""
import copy

from drugai import admin_rows, research
from drugai.clean import allowlist_load
from drugai.validation import apply, claims, source_key

from fixtures import api_library_fixture, manjista_as, run_script, well_sourced, write_json


def doc():
    return well_sourced(manjista_as('Testrule', 'Testia rulei'))


def clinical(url):
    """A clinical pharmacology row on one human study."""
    return {'heading': 'Open-label study', 'evidence': '', 'sources': [],
            'notes': [{'heading': 'Trial', 'html': '<p>Whole drug: an open-label study.</p>', 'photo': '', 'photo_tag': '',
                       'evidence': 'evidence-based', 'sources': [{'url': url, 'label': 'J Test 2020, PMID %s'
                                                                  % url.rstrip('/').rsplit('/', 1)[-1]}]}]}


def paths(problems):
    return [p for p, _ in problems]


# ---- E1 placeholders -----------------------------------------------------------------------

def test_e1_placeholder_text():
    for text in ('Demo disease B', '<p>Demo lab-value note 1.</p>', 'Pharmacological action (demo) C',
                 'Placeholder mechanism of action (demo).', 'Demo reference value', 'https://example.invalid/demo-link-3'):
        assert admin_rows.is_placeholder(text), text
    for text in ('Demonstrated anti-inflammatory activity', 'Dementia', 'Indian Madder', '', 'Musta - मुस्ता'):
        assert not admin_rows.is_placeholder(text), text


def test_e1_placeholders_cell_by_cell():
    d = doc()
    d['medical_uses'][0]['diseases'] = 'Demo disease B'                       # main cell: the whole row
    d['lab_values'][0]['reference_value'] = 'Demo reference value'            # one cell
    d['natural_content'][0]['notes'][0]['html'] = '<p>Demo note for natural content row 2.</p>'   # one note
    found = {p['path']: p['kind'] for p in admin_rows.placeholders(d)}
    assert found == {'medical_uses[0]': 'row', 'lab_values[0].reference_value': 'cell',
                     'natural_content[0].notes[0]': 'note'}
    clean = admin_rows.without_placeholders(d)
    assert len(clean['medical_uses']) == len(d['medical_uses']) - 1
    assert clean['lab_values'][0]['reference_value'] == '' and clean['lab_values'][0]['test_name'] == d['lab_values'][0]['test_name']
    assert len(clean['natural_content'][0]['notes']) == len(d['natural_content'][0]['notes']) - 1


# ---- E2 duplicate keys ---------------------------------------------------------------------

def test_e2_duplicate_keys():
    assert admin_rows.normalise_key('β-Sitosterol') == admin_rows.normalise_key('beta sitosterol')
    assert admin_rows.latin_half('Majith - मजीठ') == admin_rows.latin_half('मजीठ majith') == 'majith'
    assert admin_rows.match(['purpurin'], ['purpurin', 'mollugin']) == 'duplicate'
    assert admin_rows.match(['rubiadin 1 methyl ether'], ['rubiadin']) == 'maybe'
    assert admin_rows.match(['alizarin'], ['purpurin']) is None
    # a medical use matches only at the same level
    assert admin_rows.match(admin_rows.row_keys('medical_uses', {'medical_use_type': 1, 'diseases': 'Fever'}),
                            admin_rows.row_keys('medical_uses', {'medical_use_type': 0, 'diseases': 'Fever'})) is None


# ---- E3 Admin fixes ------------------------------------------------------------------------

def test_e3_admin_fixes():
    d = doc()
    d['dosage_forms'][0]['brand_name'] = 'Majishta Powder'
    d['dosage_forms'][0]['company'] = 'Consumer product'
    d['medical_uses'][0]['diseases'] = 'Improve skin colour -Varnya'
    d['pharmacovigilance'].append({'index': 7, 'heading': '', 'sub_heading': 'Pregnancy', 'evidence': '', 'sources': [],
                                   'notes': [{'heading': '', 'html': '<p>Caution-consult your physician</p>', 'photo': '',
                                              'photo_tag': '', 'evidence': '', 'sources': []}]})
    d['names']['3'] = [{'value': 'मजीठ majith', 'sources': []}]
    rules = {rule for _, rule, _ in admin_rows.admin_fixes(d, ['jwara'])}
    assert {'D2', 'D3', 'E14.5', 'D8'} <= rules


# ---- E6 follow-through -----------------------------------------------------------------------

def test_e6_1_human_study_needs_a_pharmacological_row():
    d = doc()
    assert research.human_study_problems(d) == []
    d['clinical_pharmacology'] = [clinical('https://pmc.ncbi.nlm.nih.gov/articles/PMC13574237/')]
    assert paths(research.human_study_problems(d)) == ['clinical_pharmacology[0]']
    d['medical_uses'].append({'medical_use_type': 1, 'type': 1, 'diseases': 'Heavy menstrual bleeding',
                              'disease_condition': '', 'part': '', 'roa': '', 'dosage_form': '', 'dosage': '',
                              'efficacy': ['Clinical evidence'], 'evidence': 'evidence-based',
                              'evidence_level': '(NRCT, Level 2b)',
                              'sources': [{'url': 'https://pmc.ncbi.nlm.nih.gov/articles/PMC13574237',
                                           'label': 'J Ayurveda 2025'}], 'notes': []})
    assert research.human_study_problems(d) == [], 'same article, url written slightly differently'


def test_e6_2_named_parts_need_a_parts_used_row():
    d = doc()
    assert research.part_problems(d) == []
    d['experimental_pharmacology'][0]['notes'][0]['html'] = '<p>A flower extract reduced inflammation in rats.</p>'
    d['natural_content'][0]['parts_used'] = 'Seeds'
    assert sorted(m.split('"')[1] for _, m in research.part_problems(d)) == ['Flower', 'Seed']
    # "flowering in March" names no preparation of the flower
    d2 = doc()
    d2['experimental_pharmacology'][0]['notes'][0]['html'] = '<p>Flowering in March; the bark is used.</p>'
    assert research.part_problems(d2) == []


def test_e6_3_classical_rows_cite_a_classical_source():
    d = doc()
    assert research.classical_source_problems(d) == []
    row = next(r for r in d['medical_uses'] if r['medical_use_type'] == 0)
    row['sources'][0] = {'url': 'https://pmc.ncbi.nlm.nih.gov/articles/PMC1/', 'label': 'Ayu · Toxicol Rep review'}
    assert len(research.classical_source_problems(d)) == 1


def test_e6_4_every_empty_heading_needs_a_searched_line():
    d = doc()
    assert research.unexplained_targets(d) == []
    d['searched'] = [s for s in d['searched'] if s['section'] != 'pharmacodynamics.6']
    assert research.unexplained_targets(d) == ['pharmacodynamics.6']
    # a section with no rows at all is one target (plus pregnancy / breast feeding for pharmacovigilance)
    d['pharmacokinetics'] = []
    d['searched'] = [s for s in d['searched'] if not s['section'].startswith('pharmacokinetics')]
    assert 'pharmacokinetics' in research.unexplained_targets(d)
    assert not any(t.startswith('pharmacokinetics.') for t in research.unexplained_targets(d))


# ---- E7, E9, E10 ---------------------------------------------------------------------------

def test_e7_isolated_compound_only_in_natural_content_and_experimental():
    d = doc()
    d['pharmacovigilance'][0]['notes'][0]['html'] = '<p>RA-700: fever (isolated compound, not the crude drug).</p>'
    assert paths(research.isolated_compound_problems(d)) == ['pharmacovigilance[0].notes[0]']
    d['pharmacovigilance'][0]['notes'][0]['html'] = '<p>Whole drug: mild nausea.</p>'
    d['experimental_pharmacology'][0]['notes'][0]['html'] = '<p>RA-700 (isolated compound, not the crude drug): cytotoxic in vitro.</p>'
    assert research.isolated_compound_problems(d) == []


def test_e9_food_products_are_not_dosage_forms():
    d = doc()
    assert research.food_in_dosage_problems(d) == []
    d['dosage_forms'][0]['dosage_form'] = 'Almond milk'
    assert paths(research.food_in_dosage_problems(d)) == ['dosage_forms[0].dosage_form']


def test_e10_non_randomised_trial_is_a_human_level():
    """E10's "Non-randomised trial" is the NRCT of decision record 0003 (Medical uses, M6): a human study."""
    assert 'NRCT' in research.HUMAN_STUDY_TYPES
    d = doc()
    row = next(r for r in d['medical_uses'] if r['medical_use_type'] == 1)
    row['evidence_level'] = '(NRCT, Level 2b)'
    assert research.medical_use_problems(d) == []


# ---- E8 leads ------------------------------------------------------------------------------

def test_e8_leads():
    d = doc()
    assert research.lead_problems(d, False) == []
    assert paths(research.lead_problems(d, True)) == ['leads']
    d['leads'] = [{'item': 'Purpurin', 'section': 'natural_content', 'outcome': 'row', 'path': 'natural_content[0]'},
                  {'item': 'PMOS', 'section': 'medical_uses', 'outcome': 'searched',
                   'note': 'PubMed: animal and in silico studies only; no human study.'},
                  {'item': 'Kankeli', 'section': 'names', 'outcome': 'searched', 'note': ''},
                  {'item': 'Catechin', 'section': 'natural_content', 'outcome': 'row', 'path': 'natural_content[99]'}]
    assert paths(research.lead_problems(d, True)) == ['leads[2]', 'leads[3]']


def test_e8_gate_skips_follow_through_on_validated_files(tmp_path):
    d = doc()
    d['clinical_pharmacology'] = [clinical('https://pubmed.ncbi.nlm.nih.gov/424242/')]
    d['searched'] = [s for s in d['searched'] if s['section'] != 'clinical_pharmacology']
    path = write_json(tmp_path, 'testia-rulei.json', d)
    library = api_library_fixture(tmp_path)
    code, out, _ = run_script('check_research.py', [path, '--library', library, '--reference-dir', str(tmp_path)])
    assert code == 1 and 'E6.1' in out, out
    code, out, _ = run_script('check_research.py', [path, '--library', library, '--reference-dir', str(tmp_path), '--validated'])
    assert code == 0, out
    write_json(tmp_path, 'testia-rulei.pdf', 'not really a pdf')
    code, out, _ = run_script('check_research.py', [path, '--library', library, '--reference-dir', str(tmp_path)])
    assert 'leads' in out and 'E8' in out, out


# ---- E5 validation blanks only what is unsupported ---------------------------------------------

def dosage_doc():
    d = doc()
    d['dosage_forms'] = [{'part_used': 'Seed', 'brand_name': 'Almond oil', 'content_specification': 'Oil from ripe kernels',
                          'company': 'Generic', 'dosage_form': 'Oil', 'form_used_inside': '', 'roa': 'Oral',
                          'dosage': '10 mL twice daily (trial)', 'uses_html': '', 'evidence': 'evidence-based',
                          'sources': [{'url': 'https://pmc.ncbi.nlm.nih.gov/articles/PMC7146189/', 'label': 'PMC'}],
                          'notes': []}]
    return d


def verdicts(d, special):
    out = []
    for c in claims(d):
        for s in c['sources']:
            v = {'path': c['path'], 'source': source_key(s), 'verdict': 'supported', 'reason': 'ok'}
            v.update(special.get(c['path'], {}))
            out.append(v)
    return out


def test_e5_partly_supported_row_keeps_its_core(tmp_path):
    allowlist = allowlist_load(None, {'volumes': {'api-1-3': {}}})
    d = dosage_doc()
    row_claim = next(c for c in claims(d) if c['path'] == 'dosage_forms[0]')
    assert row_claim['core'] == ['dosage_form']
    validated, report = apply(d, verdicts(d, {'dosage_forms[0]': {
        'verdict': 'partly_supported', 'unsupported_fields': ['content_specification']}}), allowlist)
    row = validated['dosage_forms'][0]
    assert row['dosage_form'] == 'Oil' and row['dosage'] == '10 mL twice daily (trial)' and row['content_specification'] == ''
    assert report['summary']['trimmed'] >= 1
    # the core cannot be "partly" supported: the source is then unsupported and the row goes
    validated, _ = apply(d, verdicts(d, {'dosage_forms[0]': {
        'verdict': 'partly_supported', 'unsupported_fields': ['dosage_form']}}), allowlist)
    assert validated['dosage_forms'] == []
    # a dosage form keeps its dose or its route: both unsupported, the row goes
    validated, _ = apply(d, verdicts(d, {'dosage_forms[0]': {
        'verdict': 'partly_supported', 'unsupported_fields': ['dosage', 'roa']}}), allowlist)
    assert validated['dosage_forms'] == []


def test_e5_partly_supported_note_loses_only_its_phrase():
    allowlist = allowlist_load(None, {'volumes': {'api-1-3': {}}})
    d = doc()
    d['parts_used'][0]['additional_notes'] = [{
        'heading': 'Adulterants and substitutes',
        'html': '<p>Polyalthia longifolia bark is a common adulterant. It is told apart by its fibrous fracture.</p>',
        'photo': '', 'photo_tag': '', 'evidence': 'evidence-based',
        'sources': [{'url': 'https://pmc.ncbi.nlm.nih.gov/articles/PMC3330942/', 'label': 'PMC'},
                    {'url': 'https://pmc.ncbi.nlm.nih.gov/articles/PMC5125291/', 'label': 'PMC'}]}]
    path = 'parts_used[0].additional_notes[0]'
    validated, report = apply(d, verdicts(d, {path: {
        'verdict': 'partly_supported', 'unsupported_phrases': ['It is told apart by its fibrous fracture.']}}), allowlist)
    html = validated['parts_used'][0]['additional_notes'][0]['html']
    assert 'Polyalthia longifolia' in html and 'fibrous' not in html
    # a phrase not in the note as written: that source is unsupported (nothing is guessed)
    v = verdicts(d, {path: {'verdict': 'partly_supported', 'unsupported_phrases': ['not in the note']}})
    validated, report = apply(d, v, allowlist)
    entry = next(c for c in report['claims'] if c['path'] == path)
    assert all(s['verdict'] == 'unsupported' for s in entry['sources'])


def test_e5_validation_explains_a_heading_it_emptied():
    allowlist = allowlist_load(None, {'volumes': {'api-1-3': {}}})
    d = doc()
    index = d['pharmacovigilance'][0]['index']
    special = {'pharmacovigilance[0]': {'verdict': 'unsupported'},
               'pharmacovigilance[0].notes[0]': {'verdict': 'unsupported'}}
    assert len({r['index'] for r in d['pharmacovigilance']}) > 1, 'the section keeps other headings'
    validated, _ = apply(d, verdicts(d, special), allowlist)
    target = research.heading_target('pharmacovigilance', index)
    if not any(r['index'] == index for r in validated['pharmacovigilance']):
        assert target in [s['section'] for s in validated['searched']]
    assert target not in research.unexplained_targets(validated)


# ---- fixes from the round 4 comparison --------------------------------------------------------

def test_e5_tidy_punctuation_after_a_phrase_is_cut():
    from drugai.validation import tidy_punctuation
    assert tidy_punctuation('<p>Taken oral (, almond oil) daily.</p>') == '<p>Taken oral (almond oil) daily.</p>'
    assert tidy_punctuation('<p>Lowered LDL;. In rats</p>') == '<p>Lowered LDL. In rats</p>'
    assert tidy_punctuation('<p>Seed ( ) oil, , used.</p>') == '<p>Seed oil, used.</p>'
    assert tidy_punctuation('<p>1,8-cineole: 2.5 mg, rats.</p>') == '<p>1,8-cineole: 2.5 mg, rats.</p>'


def test_medical_use_without_its_first_source_goes():
    """A medical use whose first source (the evidence level) is not supported goes, even when a note keeps a source."""
    allowlist = allowlist_load(None, {'volumes': {'api-1-3': {}}})
    d = doc()
    i = next(i for i, r in enumerate(d['medical_uses']) if r['medical_use_type'] == 1)
    d['medical_uses'][i]['notes'] = [{'heading': '', 'html': '<p>Lowered LDL.</p>', 'photo': '', 'photo_tag': '',
                                      'evidence': 'evidence-based',
                                      'sources': [{'url': 'https://pubmed.ncbi.nlm.nih.gov/777/', 'label': 'J Test 2020, PMID 777'}]}]
    disease = d['medical_uses'][i]['diseases']
    validated, _ = apply(d, verdicts(d, {'medical_uses[%d]' % i: {'verdict': 'unsupported'}}), allowlist)
    assert disease not in [r['diseases'] for r in validated['medical_uses']]


def test_e8_leads_follow_their_rows_through_validation():
    allowlist = allowlist_load(None, {'volumes': {'api-1-3': {}}})
    d = doc()
    first, second = d['natural_content'][0]['phyto_chemical'], d['natural_content'][1]['phyto_chemical']
    d['leads'] = [{'item': first, 'section': 'natural_content', 'outcome': 'row', 'path': 'natural_content[0]'},
                  {'item': second, 'section': 'natural_content', 'outcome': 'row', 'path': 'natural_content[1]'}]
    special = {'natural_content[0]': {'verdict': 'unsupported'}}
    special.update({'natural_content[0].notes[%d]' % j: {'verdict': 'unsupported'} for j in range(len(d['natural_content'][0]['notes']))})
    validated, _ = apply(d, verdicts(d, special), allowlist)
    leads = validated['leads']
    assert leads[0]['outcome'] == 'searched' and 'validation removed it' in leads[0]['note']
    assert leads[1]['outcome'] == 'row' and validated['natural_content'][int(leads[1]['path'][16:-1])]['phyto_chemical'] == second

# ---- 3 Dec additions: second look (E5), parts used in E2, Admin check (E11) ---------------------

def test_e5_second_look_lists_whole_rejected_multi_sentence_notes():
    from drugai.validation import recheck_claims
    d = doc()
    cl = claims(d)
    note = next(c for c in cl if '.notes[' in c['path'])
    note = dict(note, text='First sentence. Second sentence.')
    row = next(c for c in cl if c['path'] == 'natural_content[0]')
    v = [{'path': note['path'], 'source': source_key(s), 'verdict': 'unsupported'} for s in note['sources']]
    v += [{'path': row['path'], 'source': source_key(s), 'verdict': 'unsupported'} for s in row['sources']]
    assert [c['path'] for c in recheck_claims([note, row], v)] == [note['path']], 'notes only, not rows'
    one = dict(note, text='Only one sentence.')
    assert recheck_claims([one], v) == []
    later = v + [{'path': note['path'], 'source': source_key(note['sources'][0]), 'verdict': 'partly_supported'}]
    assert recheck_claims([note], later) == [], 'a later partly verdict wins'


def test_e5_second_look_counts_sentences_across_paragraphs():
    # Almond, 13 Dec 2026: "<p>... calyx campanulate.</p><p>Flowering takes place in March.</p>" (Hooker + UPI, each
    # source one paragraph) became "campanulate.Flowering", one sentence, so the second look skipped it and it was blanked
    from drugai.validation import recheck_claims
    d = doc()
    d['description'][0]['heading'] = 'Flowers'
    d['description'][0]['html'] = '<p>Flowers peduncled; calyx campanulate.</p><p>Flowering takes place in March.</p>'
    note = next(c for c in claims(d) if c['path'] == 'description[0]')
    assert note['text'] == 'description: Flowers: Flowers peduncled; calyx campanulate. Flowering takes place in March.'
    v = [{'path': note['path'], 'source': source_key(s), 'verdict': 'unsupported'} for s in note['sources']]
    assert [c['path'] for c in recheck_claims([note], v)] == ['description[0]']


def test_parts_used_is_an_e2_section():
    assert 'parts_used' in admin_rows.LIST_SECTIONS
    assert admin_rows.row_keys('parts_used', {'part': 'Root'}) == ['root']
    d = doc()
    d['natural_content'][0]['parts_used'] = 'Stem'
    d['parts_used'] = [r for r in d['parts_used'] if r['part'] != 'Stem']
    assert research.part_problems(d), 'Stem named, no row'
    assert research.part_problems(d, ['stem']) == [], "the admin's Stem row counts"


def test_e11_admin_check_actions():
    from drugai import admin_check
    d = doc()
    claim_list = [dict(c, db={'table': 'x', 'id': i}) for i, c in enumerate(claims(d))
                  if c['path'] in ('lab_values[0]', 'natural_content[0]', 'medical_uses[0]', 'dosage_forms[0]')]
    v = [{'path': 'lab_values[0]', 'source': '', 'verdict': 'unsupported', 'reason': 'API gives another value'},
         {'path': 'natural_content[0]', 'source': '', 'verdict': 'no_source_found', 'reason': 'nothing found'},
         {'path': 'medical_uses[0]', 'source': '', 'verdict': 'supported', 'reason': 'API p. 112'},
         {'path': 'dosage_forms[0]', 'source': '', 'verdict': 'partly_supported', 'unsupported_fields': ['dosage'],
          'reason': 'form yes, dose no'}]
    acts, no_source = admin_check.actions(claim_list, v, d)
    by = {a['path']: a for a in acts}
    assert by['lab_values[0]']['do'] == 'delete'
    assert by['dosage_forms[0]']['do'] == 'blank' and by['dosage_forms[0]']['columns'] == ['dosage']
    assert 'medical_uses[0]' not in by and 'natural_content[0]' not in by
    assert [n['path'] for n in no_source] == ['natural_content[0]']
    # unreachable keeps the row (E11: only an opened source removes one)
    acts, no_source = admin_check.actions(claim_list, [dict(v[0], verdict='unreachable')], d)
    assert 'lab_values[0]' not in {a['path'] for a in acts} and 'lab_values[0]' in {n['path'] for n in no_source}

def test_e5_phrase_with_tags_inside_is_found_and_cut():
    from drugai.validation import cut_phrase
    html = '<p>Industry-funded, so the effect cannot be attributed to <em>Saraca asoca</em> alone. Blood loss fell by 54%.</p>'
    cut = cut_phrase(html, 'so the effect cannot be attributed to Saraca asoca alone.')
    assert cut is not None and 'attributed' not in cut and 'Blood loss fell by 54%.' in cut and '<em></em>' not in cut
    assert cut_phrase('<p>A &amp; B were found.</p>', 'A & B were found.') is not None
    assert cut_phrase(html, 'not in the note') is None

# ---- E14 writing rules (ticket 07): description, Medical uses general note, AYUSH terms, categories, "Not retrieved" ----

def note(heading, html):
    return {'heading': heading, 'html': html, 'photo': '', 'photo_tag': '', 'evidence': 'evidence-based',
            'sources': [{'url': 'https://pmc.ncbi.nlm.nih.gov/articles/PMC1/', 'label': 'J Test 2020, PMID 1'}]}


def test_e14_1_every_description_element_is_present_or_searched():
    d = doc()
    assert research.unexplained_targets(d) == []
    assert {'description.' + e for e in research.DESCRIPTION_ELEMENTS} <= {s['section'] for s in d['searched']}, \
        'the fixture searched every element its description lacks'
    d['searched'] = [s for s in d['searched'] if s['section'] != 'description.leaves']
    assert research.unexplained_targets(d) == ['description.leaves']
    d['description'].append(note('Leaves', ''))
    assert research.unexplained_targets(d) == ['description.leaves'], 'a blank note is not the element'
    d['description'][-1] = note('leaves ', '<p>Leaves in whorls of four to six.</p>')
    assert research.unexplained_targets(d) == [], 'a note headed with the element (any case) is the element'
    # a description with no notes at all is one target, as a section
    d['description'] = []
    d['searched'] = [s for s in d['searched'] if not s['section'].startswith('description')]
    assert research.unexplained_targets(d) == ['description']
    # an existing Drug whose description is filled in the demo: not researched, nothing asked
    assert research.unexplained_targets(d, only_these=['lab_values']) == []
    assert 'description.leaves' in research.all_target_names()


def test_e14_1_validation_explains_a_description_element_it_removed():
    allowlist = allowlist_load(None, {'volumes': {'api-1-3': {}}})
    d = doc()
    d['description'].append(note('Leaves', '<p>Leaves in whorls of four to six.</p>'))
    d['searched'] = [s for s in d['searched'] if s['section'] != 'description.leaves']
    assert research.unexplained_targets(d) == []
    leaves = 'description[%d]' % (len(d['description']) - 1)
    validated, _ = apply(d, verdicts(d, {leaves: {'verdict': 'unsupported'}}), allowlist)
    assert validated['description'], 'the description keeps its other notes'
    assert 'description.leaves' in [s['section'] for s in validated['searched']]
    assert research.unexplained_targets(validated) == []


def test_e14_3_medical_uses_general_note_is_required_with_medical_uses():
    d = doc()
    assert research.medical_uses_note_problems(d) == []
    d['medical_uses_notes'] = [note('General note', '<p> </p>')]
    assert paths(research.medical_uses_note_problems(d)) == ['medical_uses_notes']
    assert research.medical_uses_note_problems(d, admin_has_note=True) == [], "the admin's note counts"
    d['medical_uses'] = []
    assert research.medical_uses_note_problems(d) == [], 'no medical uses, no note needed'
    assert paths(research.medical_uses_note_problems(d, admin_has_uses=True)) == ['medical_uses_notes'], \
        "the admin's medical uses need the note too"


def test_e14_2_natural_contents_general_note_is_required_with_natural_contents():
    d = doc()
    assert d['natural_content'] and research.natural_content_note_problems(d) == []
    d['natural_content_notes'] = [note('General note', '<p> </p>')]
    assert paths(research.natural_content_note_problems(d)) == ['natural_content_notes']
    assert research.natural_content_note_problems(d, admin_has_note=True) == [], "the admin's note counts"
    d['natural_content'] = []
    assert research.natural_content_note_problems(d) == [], 'no natural contents, no note needed'
    assert paths(research.natural_content_note_problems(d, admin_has_rows=True)) == ['natural_content_notes'], \
        "the admin's natural contents need the note too"


def test_e14_2_the_natural_contents_note_is_not_a_table_cell():
    """E14.12 forbids abbreviations in table cells only; the general note may use one after the full name."""
    from drugai import wording
    d = doc()
    d['natural_content_notes'] = [note('General note', '<p>Glycyrrhizin (GZ) is the signature compound.</p>')]
    assert [p for p, _ in wording.abbreviation_problems(d, wording.load()) if p.startswith('natural_content_notes')] == []


def test_e14_4_replaced_by_decision_record_0003():
    """E14.4 (AYUSH terms in a medical use's notes and dosage-form notes only) is replaced by decision record 0003:
    AYUSH terms stand only in Medical uses, each followed by its English ("Jwara-Fever"); dosage-form notes lose their
    exception (test_decision_0003.py has the rule). The list is still the owner's (wording.json, ayush_terms)."""
    from drugai import wording
    lists = wording.load()
    assert 'vata' in [w.lower() for w in lists['ayush_terms']]
    d = doc()
    d['dosage_forms'][0]['notes'] = [note('Form', '<p>Sold as Manjishtha churna.</p>')]
    assert paths(wording.ayush_term_problems(d, lists)) == ['dosage_forms[0].notes[0].html']
    # the owner extends the list (Varnya, from Manjista's admin row, was added on 7 Dec 2026)
    d = doc()
    d['medical_uses'][0]['diseases'] = 'Varnya'
    assert paths(wording.ayush_term_problems(d, lists)) == ['medical_uses[0].diseases']
    d['medical_uses'][0]['diseases'] = 'Medhya'
    assert wording.ayush_term_problems(d, lists) == []
    assert paths(wording.ayush_term_problems(d, dict(lists, ayush_terms=lists['ayush_terms'] + ['Medhya']))) == \
        ['medical_uses[0].diseases']
    # the Unani terms of the UPI (ticket 09: Badam Shireen's action and therapeutic use)
    d['medical_uses'][0]['diseases'] = 'Muqawwi-e-Dimagh'
    assert paths(wording.ayush_term_problems(d, lists)) == ['medical_uses[0].diseases']
    d['medical_uses'][0]['diseases'] = 'Muqawwi-e-Dimagh-Brain tonic'
    assert wording.ayush_term_problems(d, lists) == []


def test_e14_8_no_invented_categories():
    from drugai import wording
    lists = wording.load()
    d = doc()
    assert wording.invented_category_problems(d, lists) == []
    d['pharmacovigilance'][0]['sub_heading'] = 'Working equivalent (editorial, not official)'
    d['pharmacovigilance'][0]['notes'][0]['html'] = '<p>Whole drug: D-equivalent for heavy intake.</p>'
    d['pharmacodynamics'][0]['notes'][0]['html'] = '<p>Glycyrrhizin: a dose equivalent to 100 mg.</p>'
    assert sorted(paths(wording.invented_category_problems(d, lists))) == [
        'pharmacovigilance[0].notes[0].html', 'pharmacovigilance[0].sub_heading']


def test_e14_13_not_retrieved_is_never_a_row():
    from drugai import wording
    lists = wording.load()
    d = doc()
    assert wording.not_retrieved_problems(d, lists) == []
    d['natural_content'][0]['range_of_value'] = 'Not retrieved'
    d['experimental_pharmacology'][0]['notes'][0]['html'] = '<p>Dose left empty.</p>'
    d['searched'].append({'section': 'lab_values', 'note': 'API has no monograph; left empty, not retrieved.'})
    assert sorted(paths(wording.not_retrieved_problems(d, lists))) == [
        'experimental_pharmacology[0].notes[0].html', 'natural_content[0].range_of_value']
    # a legal status of "Not retrieved" is reported once, by E12
    d = doc()
    d['legal_status'][0]['legal_status'] = 'Not retrieved'
    assert wording.not_retrieved_problems(d, lists) == []


# ---- E14.6 pharmacodynamics tables (ticket 04) ---------------------------------------------

def pd_row(index_sort, sub_heading, note_html='', **columns):
    """A pharmacodynamics row on one source, with its E14.6 columns."""
    row = {'heading': '', 'sub_heading': sub_heading, 'index_sort': index_sort, 'evidence': 'evidence-based',
           'sources': [{'url': 'https://pubmed.ncbi.nlm.nih.gov/12345678/', 'label': 'J Test 2020, PMID 12345678'}],
           'notes': [note('', note_html)] if note_html else []}
    row.update(columns)
    return row


def test_e14_6_pharmacodynamics_table_columns():
    d = doc()
    d['pharmacodynamics'] += [
        pd_row(1, 'Liver', phytochemical='Purpurin', effect='Lowers serum transaminases'),
        pd_row(6, 'Warfarin', '<p>Two case reports.</p>', phytochemical='Whole drug',
               mechanism='Inhibits platelet aggregation', severity='Moderate'),
        pd_row(7, 'Grapefruit juice', phytochemical='Whole drug', mechanism='Inhibits intestinal metabolism',
               severity='Not stated'),
    ]
    assert research.pharmacodynamics_table_problems(d) == []
    assert research.pharmacology_block_problems(d) == [], 'a table row names its phytochemical in its column, not the note'
    d['pharmacodynamics'][2]['severity'] = 'Moderate to severe'           # not a fixed value
    d['pharmacodynamics'][3]['phytochemical'] = ''                          # a table row names what it describes
    d['pharmacodynamics'][4]['effect'] = 'Lowers absorption'                # Effect is a Site column only
    d['pharmacodynamics'][0]['mechanism'] = 'Inhibits COX-2'                # Mechanism of Action stays heading + notes
    assert sorted(paths(research.pharmacodynamics_table_problems(d))) == [
        'pharmacodynamics[0].mechanism', 'pharmacodynamics[2].severity', 'pharmacodynamics[3].phytochemical',
        'pharmacodynamics[4].effect']


def test_e14_6_and_e14_12_gate_on_a_file_with_pharmacodynamics_tables(tmp_path):
    d = doc()
    d['pharmacodynamics'] += [
        pd_row(1, 'Liver', phytochemical='Purpurin', effect='Lowers serum transaminases'),
        pd_row(6, 'Warfarin', '<p>Two case reports; the international normalised ratio (INR) rose.</p>',
               phytochemical='Whole drug', mechanism='Inhibits platelet aggregation', severity='Moderate'),
    ]
    library = api_library_fixture(tmp_path)
    path = write_json(tmp_path, 'testia-rulei.json', d)
    code, out, _ = run_script('check_research.py', [path, '--library', library, '--reference-dir', str(tmp_path)])
    assert code == 0, out
    d['pharmacodynamics'][-1]['severity'] = 'Avoid or monitor'
    d['pharmacodynamics'][-1]['phytochemical'] = 'GZ'                         # E14.12: "glycyrrhizin", not "GZ"
    d['pharmacodynamics'][-2]['effect'] = 'Lowers ALT and AST'
    write_json(tmp_path, 'testia-rulei.json', d)
    code, out, _ = run_script('check_research.py', [path, '--library', library, '--reference-dir', str(tmp_path)])
    assert code == 1
    errors = [line for line in out.splitlines() if line.startswith('ERROR')]
    assert len(errors) == 3, out
    assert 'pharmacodynamics[3].severity' in out and 'E14.6' in out, out
    assert 'pharmacodynamics[3].phytochemical' in out and '"GZ"' in out, out
    assert 'pharmacodynamics[2].effect' in out and '"ALT"' in out and 'E14.12' in out, out


def test_e14_12_abbreviations_only_in_notes():
    from drugai import wording
    lists = wording.load()
    d = doc()
    d['pharmacodynamics'] += [pd_row(6, 'MAO inhibitors', '<p>Monoamine oxidase (MAO) inhibitors.</p>',
                                     phytochemical='Whole drug', mechanism='Raises serotonin', severity='Not stated')]
    assert paths(wording.abbreviation_problems(d, lists)) == ['pharmacodynamics[2].sub_heading'], 'cells only, not notes'
    d['pharmacodynamics'][2]['sub_heading'] = 'Monoamine oxidase inhibitors'
    d['pharmacodynamics'][2]['mechanism'] = 'Inhibits ACE'
    assert paths(wording.abbreviation_problems(d, lists)) == ['pharmacodynamics[2].mechanism']
    # the owner may allow a term written in capitals
    assert wording.abbreviation_problems(d, dict(lists, abbreviations_allowed=['ACE'])) == []
    # rows that are not tables keep their sub_heading as it is (heading + notes)
    d['pharmacodynamics'][0]['sub_heading'] = 'COX-2'
    assert paths(wording.abbreviation_problems(d, dict(lists, abbreviations_allowed=['ACE']))) == []


def test_e14_6_admin_table_rows_are_listed_never_split():
    d = doc()
    d['pharmacodynamics'] += [
        pd_row(6, 'Warfarin', '<p>Whole drug: Mechanism: inhibits platelet aggregation; Severity: moderate</p>'),
        pd_row(7, 'Grapefruit juice', '<p>Avoid.</p>', phytochemical='Whole drug', mechanism='Not known',
               severity='Avoid'),
        pd_row(1, 'Liver', phytochemical='Purpurin', effect='Lowers serum transaminases'),
    ]
    fixes = [(path, rule) for path, rule, _ in admin_rows.admin_fixes(d) if rule == 'E14.6']
    assert fixes == [('pharmacodynamics[2]', 'E14.6'), ('pharmacodynamics[3].severity', 'E14.6')], \
        'a row with its columns in the note, and a Severity that is not a fixed value'


def test_e14_6_a_table_rows_phytochemical_is_core():
    """The validator cannot blank a table row's phytochemical (the gate requires it): unsupported, the row goes (E5)."""
    d = doc()
    d['pharmacodynamics'] += [pd_row(6, 'Warfarin', phytochemical='Whole drug', mechanism='Inhibits platelet aggregation',
                                     severity='Moderate')]
    claim = [c for c in claims(d) if c['path'] == 'pharmacodynamics[2]'][0]
    assert 'phytochemical' in claim['core'] and 'mechanism' not in claim['core']


def test_e14_6_admin_rows_with_empty_columns_are_listed():
    d = doc()
    d['pharmacodynamics'] += [pd_row(6, 'Warfarin', '<p>Severity: moderate</p>', phytochemical='Whole drug',
                                     mechanism='Inhibits platelet aggregation')]
    assert [(p, r) for p, r, _ in admin_rows.admin_fixes(d) if r == 'E14.6'] == [('pharmacodynamics[2]', 'E14.6')], \
        'a partly filled row: its empty Severity is listed'


# ---- E14.5 company values; E14.10 measured lab values (E14.9 formulations: E15.6 below) ------------------------

def test_e14_5_company_is_generic_or_proprietary():
    d = doc()
    assert research.dosage_form_problems(d) == []
    d['dosage_forms'][0]['company'] = 'Testco'
    d['food_forms'][0]['company_name'] = ''
    assert paths(research.dosage_form_problems(d)) == ['dosage_forms[0].company', 'food_forms[0].company_name']
    d['dosage_forms'][0]['company'] = 'Proprietary'
    d['food_forms'][0]['company_name'] = 'Generic'
    assert research.dosage_form_problems(d) == []
    # the product's name stays in its own column; "Generic product" is no longer written there
    d['dosage_forms'][0]['brand_name'] = 'Generic product'
    assert paths(research.dosage_form_problems(d)) == ['dosage_forms[0].brand_name']
    d['dosage_forms'][0]['brand_name'] = ''
    assert paths(research.dosage_form_problems(d)) == ['dosage_forms[0].brand_name']


def test_e14_5_admin_rows_with_other_company_values_are_listed():
    d = doc()
    assert [f for f in admin_rows.admin_fixes(d) if f[1] in ('E14.5', 'D6')] == []
    d['dosage_forms'][0]['company'] = 'Consumer product'
    d['dosage_forms'][0]['brand_name'] = 'Majishta Powder'                  # a product name in its own column: allowed
    d['food_forms'][0]['company_name'] = ''
    assert [(p, r) for p, r, _ in admin_rows.admin_fixes(d) if r in ('E14.5', 'D6')] == [
        ('dosage_forms[0].company', 'E14.5'), ('food_forms[0].company_name', 'E14.5')]


NAMED_AFTER = 'Named after the Drug'
INGREDIENT = 'Contains it as an ingredient'
# a source that states the formulation's place for this Drug (decision record 0002, E15.6)
STATES_MAIN = {'url': 'https://pmc.ncbi.nlm.nih.gov/articles/PMC9/', 'label': 'J Test 2020, PMID 9'}


def formulation(name, system='Ayurveda', note=None, note_sources=(), classification='Unclassified',
                relationship=INGREDIENT, classification_source=()):
    notes = [] if note is None else [{'heading': '', 'html': '<p>%s</p>' % note, 'photo': '', 'photo_tag': '',
                                      'evidence': 'evidence-based', 'sources': list(note_sources)}]
    return {'formulation': name, 'parts_used': 'Root', 'system_of_medicine': system, 'dosage_form_under': '',
            'dosage_form_som': '', 'classification': classification,
            'classification_source': [dict(s) for s in classification_source], 'relationship': relationship,
            'evidence': 'traditional-use',
            'sources': [{'url': '', 'label': 'Ayurvedic Formulary of India, Part I, p. 12'}], 'notes': notes}


# ---- E15.6 Main, Minor or Unclassified formulations (replaces E14.9's "main = named after the Drug") ----

def test_e15_6_every_formulation_has_a_classification_and_a_relationship():
    d = doc()
    d['important_formulations'] = [formulation('Manjishthadi kwatha', relationship=NAMED_AFTER),
                                   formulation('Chandanadi taila')]
    assert research.formulation_problems(d) == []
    d['important_formulations'][0]['classification'] = ''
    d['important_formulations'][1]['relationship'] = 'Main ingredient'
    assert paths(research.formulation_problems(d)) == ['important_formulations[0].classification',
                                                       'important_formulations[1].relationship']
    del d['important_formulations'][0]['classification']
    assert paths(research.formulation_problems(d))[0] == 'important_formulations[0].classification', \
        'a file written before E15.6 has none'


def test_e15_6_main_or_minor_only_with_a_source_that_states_it():
    d = doc()
    d['important_formulations'] = [formulation('Manjishthadi kwatha', classification='Main', relationship=NAMED_AFTER)]
    assert paths(research.formulation_problems(d)) == ['important_formulations[0].classification_source'], \
        'never from the name: named after the Drug is no reason for Main'
    d['important_formulations'][0]['classification_source'] = [dict(STATES_MAIN)]
    assert research.formulation_problems(d) == []
    d['important_formulations'] = [formulation('Chandanadi taila', classification='Minor')]
    assert paths(research.formulation_problems(d)) == ['important_formulations[0].classification_source']
    d['important_formulations'] = [formulation('Chandanadi taila', classification_source=[STATES_MAIN])]
    assert paths(research.formulation_problems(d)) == ['important_formulations[0].classification_source'], \
        'a source for an Unclassified formulation: Main or Minor as it states, or no source'


def test_e15_6_order_main_then_unclassified_then_minor():
    d = doc()
    main = dict(classification='Main', classification_source=[STATES_MAIN])
    minor = dict(classification='Minor', classification_source=[STATES_MAIN])
    d['important_formulations'] = [formulation('Manjishthadi kwatha', **main), formulation('Mahatiktaka ghrita'),
                                   formulation('Chandanadi taila', **minor), formulation('Itrifal', 'Unani'),
                                   formulation('Majun ushba', 'Unani', **minor)]
    assert research.formulation_problems(d) == [], 'Main, Unclassified, Minor in each system'
    d['important_formulations'][1], d['important_formulations'][2] = d['important_formulations'][2], d['important_formulations'][1]
    assert paths(research.formulation_problems(d)) == ['important_formulations[2]'], 'an Unclassified one after a Minor one'
    d['important_formulations'][0], d['important_formulations'][2] = d['important_formulations'][2], d['important_formulations'][0]
    assert 'important_formulations[2]' in paths(research.formulation_problems(d)), 'a Main one after others'


def test_e15_6_the_classification_is_never_a_note():
    d = doc()
    d['important_formulations'] = [formulation('Chandanadi taila', note='Minor ingredient; role not described')]
    assert paths(research.formulation_problems(d)) == ['important_formulations[0].notes[0]'], \
        'E14.9\'s note is replaced by the classification'
    d['important_formulations'] = [formulation('Chandanadi taila', note='Adds colour to the oil.')]
    assert research.formulation_problems(d) == []


def classified_doc():
    d = doc()
    d['important_formulations'] = [formulation('Manjishthadi kwatha', classification='Main', relationship=NAMED_AFTER,
                                               classification_source=[STATES_MAIN])]
    return d


def test_e15_6_a_classification_its_source_does_not_state_becomes_unclassified():
    allowlist = allowlist_load(None, {'volumes': {'api-1-3': {}}})
    d = classified_doc()
    claim = next(c for c in claims(d) if c['path'] == 'important_formulations[0].classification')
    assert claim['sources'] == [STATES_MAIN] and 'Main' in claim['text']
    row_claim = next(c for c in claims(d) if c['path'] == 'important_formulations[0]')
    assert 'classification' not in row_claim['text'], 'the row\'s own source is not asked about the classification'
    validated, _ = apply(d, verdicts(d, {}), allowlist)
    assert validated['important_formulations'][0]['classification'] == 'Main'
    validated, report = apply(d, verdicts(d, {'important_formulations[0].classification': {'verdict': 'unsupported'}}),
                              allowlist)
    row = validated['important_formulations'][0]
    assert (row['formulation'], row['classification'], row['classification_source']) == \
        ('Manjishthadi kwatha', 'Unclassified', []), 'never dropped for its classification'
    entry = next(c for c in report['claims'] if c['path'] == 'important_formulations[0].classification')
    assert entry['outcome'] == 'blanked'


def test_e15_6_a_partly_supported_row_never_blanks_its_relationship():
    allowlist = allowlist_load(None, {'volumes': {'api-1-3': {}}})
    d = classified_doc()
    validated, report = apply(d, verdicts(d, {'important_formulations[0]': {
        'verdict': 'partly_supported', 'unsupported_fields': ['relationship']}}), allowlist)
    assert [row['relationship'] for row in validated['important_formulations']] in ([], [NAMED_AFTER]), \
        'a fixed value made from the names, never judged: never blanked'
    entry = next(c for c in report['claims'] if c['path'] == 'important_formulations[0]')
    assert entry['sources'][0]['verdict'] == 'unsupported' and 'not applicable' in entry['sources'][0]['reason'], entry


def test_e15_6_a_partly_supported_classification_becomes_unclassified_never_empty():
    allowlist = allowlist_load(None, {'volumes': {'api-1-3': {}}})
    d = classified_doc()
    d['important_formulations'][0]['dosage_form_som'] = 'Kwatha'
    validated, _ = apply(d, verdicts(d, {'important_formulations[0]': {
        'verdict': 'partly_supported', 'unsupported_fields': ['classification', 'dosage_form_som']}}), allowlist)
    row = validated['important_formulations'][0]
    assert (row['formulation'], row['dosage_form_som'], row['classification'], row['classification_source']) == \
        ('Manjishthadi kwatha', '', 'Unclassified', [])


def test_e15_6_a_classification_source_that_does_not_count_leaves_it_unclassified():
    from drugai.clean import clean_document
    allowlist = allowlist_load(None, {'volumes': {'api-1-3': {}}})
    d = classified_doc()
    d['important_formulations'][0]['classification_source'] = [{'url': 'https://www.example-shop.com/kwatha',
                                                                'label': 'Shop'}]
    clean, _, _, log = clean_document(d, allowlist)
    assert clean['important_formulations'][0]['classification'] == 'Unclassified'
    assert any(line.startswith('important_formulations[0].classification_source') for line in log), log


def test_e15_6_admin_formulations_without_a_classification_are_listed():
    d = classified_doc()
    assert [f for f in admin_rows.admin_fixes(d) if f[1] == 'E15.6'] == []
    d['important_formulations'] += [formulation('Chandanadi taila', classification='', relationship=''),
                                    formulation('Itrifal', 'Unani', classification='Minor')]
    assert [(p, r) for p, r, _ in admin_rows.admin_fixes(d) if r == 'E15.6'] == [
        ('important_formulations[1]', 'E15.6'), ('important_formulations[2]', 'E15.6')], \
        'no classification or relationship; a Minor with no source'


API_LIMIT = {'url': '', 'label': 'Ayurvedic Pharmacopoeia of India, Part I, Vol. III, p. 115', 'page': 115,
             'library': 'api-1-3'}
ANALYSIS = {'url': 'https://pmc.ncbi.nlm.nih.gov/articles/PMC7/', 'label': 'J Test 2020, PMID 7'}


def lab(test, value, sources, note=None, kind='Physical Test'):
    notes = [] if note is None else [{'heading': '', 'html': '<p>%s</p>' % note, 'photo': '', 'photo_tag': '',
                                      'evidence': 'evidence-based', 'sources': []}]
    return {'type': kind, 'part_used': 'Seed', 'test_for': test, 'test_name': test, 'reference_value': value,
            'index_sort': None, 'evidence': 'evidence-based', 'sources': [dict(s) for s in sources], 'notes': notes}


def test_e14_10_measured_lab_values_are_labelled():
    d = doc()
    measured = 'Measured in one sample, Nutrient analysis of almond kernels (2019).'
    d['lab_values'] = [lab('Total ash', 'Not more than 5 per cent', [API_LIMIT]),
                       lab('Moisture', '4.7 per cent', [ANALYSIS], measured)]
    assert research.lab_value_problems(d) == [], 'a pharmacopoeia limit, then a labelled measured value'
    d['lab_values'][1]['notes'] = []
    assert paths(research.lab_value_problems(d)) == ['lab_values[1]'], 'a measured value needs its label'
    d['lab_values'][1] = lab('Moisture', '4.7 per cent', [ANALYSIS], 'Measured in one sample.')
    assert paths(research.lab_value_problems(d)) == ['lab_values[1]'], 'the label names the study'


def test_e14_10_measured_values_are_never_limits_and_come_after_pharmacopoeia_limits():
    d = doc()
    measured = 'Measured in one sample, Nutrient analysis of almond kernels (2019).'
    d['lab_values'] = [lab('Moisture', 'Not more than 5 per cent', [ANALYSIS], measured)]
    assert paths(research.lab_value_problems(d)) == ['lab_values[0].reference_value'], 'never presented as a limit'
    d['lab_values'] = [lab('Moisture', '4.7 per cent', [ANALYSIS], measured),
                       lab('Total ash', 'Not more than 5 per cent', [API_LIMIT]),
                       lab('Fat', '50.6 per cent', [ANALYSIS], measured, kind='Chemical Test')]
    assert paths(research.lab_value_problems(d)) == ['lab_values[1]'], 'pharmacopoeia limits first within their type'
    # a pharmacopoeia named in the label counts as one (a volume not in the library)
    d['lab_values'] = [lab('Total ash', 'Not more than 5 per cent',
                           [{'url': '', 'label': 'Unani Pharmacopoeia of India, Part I, Vol. I, p. 20'}])]
    assert research.lab_value_problems(d) == []
    # so does a pharmacopoeia cited on the row's note
    d['lab_values'] = [lab('Total ash', 'Not more than 5 per cent', [], 'Total ash of the dried kernel.')]
    d['lab_values'][0]['notes'][0]['sources'] = [dict(API_LIMIT)]
    assert research.lab_value_problems(d) == []
    # a time or an absorbance maximum in a measured value is not a limit
    d['lab_values'] = [lab('Loss on drying', '5.1 per cent (105 degrees, 30 min)', [ANALYSIS], measured),
                       lab('UV spectrum', 'Maximum absorbance at 254 nm', [ANALYSIS], measured)]
    assert research.lab_value_problems(d) == []


# ---- E14.6 pharmacovigilance tables (ticket 05) --------------------------------------------

MSKCC = {'url': 'https://www.mskcc.org/cancer-care/integrative-medicine/herbs/testia', 'label': 'MSKCC About Herbs'}


def pv_row(index, sub_heading, note_html='', sourced=True, **columns):
    """A pharmacovigilance row (on one source, unless sourced is False), with its E14.6 columns."""
    row = {'index': index, 'heading': '', 'sub_heading': sub_heading, 'evidence': 'evidence-based',
           'sources': [dict(MSKCC)] if sourced else [], 'notes': [note('', note_html)] if note_html else []}
    row.update(columns)
    if index not in (2, 9):
        # decision record 0003, 0003-context/pharmacovigilance.md, P6: a journal article on a table row carries its
        # evidence label
        for nt in row['notes']:
            for source in nt['sources']:
                source['label'] = '(CR, Level 4) ' + source['label']
    return row


def pv_tables():
    return [
        pv_row(0, 'Nausea', phytochemical='Whole drug', severity='Mild'),
        pv_row(1, 'Contact dermatitis', phytochemical='Whole drug', severity=''),   # E15.2: the validator's to fill
        pv_row(2, 'Acute toxicity', '<p>Whole drug: LD50 above 2 g/kg, oral, rats.</p>'),
        pv_row(3, 'Kidney stones', phytochemical='Oxalic acid', severity='', advice='Avoid'),
        pv_row(4, 'Warfarin', '<p>Contraindicated (regulatory wording).</p>', phytochemical='Coumarin',
               severity='Severe', advice='Monitor'),
        # decision record 0003: every pharmacovigilance row says what it describes, in a note when no column does
        pv_row(7, 'Therapeutic Goods Administration (Australia)', '<p>Whole drug: category B2.</p>', category='Category B2',
               trimester='All trimesters', advice='Caution', exposure='Medicinal doses of the root'),
        pv_row(8, 'LactMed', '<p>Whole drug: no data in breast feeding.</p>', category='No data', advice='Caution',
               exposure='Dietary amounts'),
        pv_row(9, 'Children', '<p>Whole drug: no data in children.</p>'),
        pv_row(5, 'Diabetes', phytochemical='Whole drug', severity='', advice='Monitor'),
    ]


def test_e14_6_pharmacovigilance_table_columns():
    d = doc()
    d['pharmacovigilance'] = pv_tables()
    assert research.pharmacovigilance_table_problems(d) == []
    assert research.pharmacology_block_problems(d) == [], 'a table row names what it describes in its columns'
    pv = d['pharmacovigilance']
    pv[0]['advice'] = 'Avoid'                    # Side effects have no Advice column
    pv[1]['phytochemical'] = ''                  # a table row names what it describes
    pv[2]['severity'] = 'Mild'                   # Toxicity stays heading + notes
    pv[3]['advice'] = 'Avoid or monitor'         # the stricter value, the rest in Notes
    pv[4]['severity'] = 'Major'                  # not a fixed value
    pv[5]['phytochemical'] = 'Whole drug'        # Pregnancy has no Phytochemical column
    pv[6]['trimester'] = 'Third'                 # Trimester is pregnancy only
    pv[6]['category'] = ''                       # a Pregnancy / Breast-feeding row gives its category
    assert sorted(paths(research.pharmacovigilance_table_problems(d))) == [
        'pharmacovigilance[0].advice', 'pharmacovigilance[1].phytochemical', 'pharmacovigilance[2].severity',
        'pharmacovigilance[3].advice', 'pharmacovigilance[4].severity', 'pharmacovigilance[5].phytochemical',
        'pharmacovigilance[6].category', 'pharmacovigilance[6].trimester']


def test_e14_8_a_pregnancy_category_only_as_a_source_states_it():
    d = doc()
    d['pharmacovigilance'] = [pv_row(7, 'Natural Medicines', category='Possibly unsafe', advice='Avoid', sourced=False)]
    assert paths(research.pharmacovigilance_table_problems(d)) == ['pharmacovigilance[0].category'], \
        'a category with no source is refused'
    d['pharmacovigilance'][0]['notes'] = [dict(note('', '<p>Uterine stimulant.</p>'), sources=[dict(MSKCC)])]
    assert research.pharmacovigilance_table_problems(d) == [], "a source on the row's note counts"
    for value in ('Caution', 'avoid', 'Not stated', 'Moderate'):   # Advice or Severity wording is not a category
        d['pharmacovigilance'][0]['category'] = value
        assert paths(research.pharmacovigilance_table_problems(d)) == ['pharmacovigilance[0].category'], value


def test_e14_6_e14_8_and_e14_12_gate_on_a_file_with_pharmacovigilance_tables(tmp_path):
    d = doc()
    d['pharmacovigilance'] = pv_tables()
    library = api_library_fixture(tmp_path)
    path = write_json(tmp_path, 'testia-rulei.json', d)
    code, out, _ = run_script('check_research.py', [path, '--library', library, '--reference-dir', str(tmp_path)])
    assert code == 0, out
    d['pharmacovigilance'][5]['category'] = 'B2 (working equivalent)'          # E14.8: no invented category
    d['pharmacovigilance'][6]['sub_heading'] = 'FDA'                            # E14.12: the full name in a cell
    d['pharmacovigilance'][3]['advice'] = 'Contraindicated'                     # regulatory wording goes in Notes
    write_json(tmp_path, 'testia-rulei.json', d)
    code, out, _ = run_script('check_research.py', [path, '--library', library, '--reference-dir', str(tmp_path)])
    assert code == 1
    errors = [line for line in out.splitlines() if line.startswith('ERROR')]
    assert len(errors) == 3, out
    assert 'pharmacovigilance[5].category' in out and 'E14.8' in out, out
    assert 'pharmacovigilance[6].sub_heading' in out and '"FDA"' in out, out
    assert 'pharmacovigilance[3].advice' in out and 'Avoid, Caution, Monitor' in out, out


def test_e14_6_pharmacovigilance_admin_rows_are_listed_never_split():
    d = doc()
    d['pharmacovigilance'] = [
        pv_row(0, 'Nausea', '<p>Whole drug: Severity: mild</p>'),                                # columns in the note
        pv_row(3, 'Kidney stones', phytochemical='Whole drug', severity='Not stated', advice='Avoid or monitor'),
        # Trimester and Exposure / preparation may stay blank
        pv_row(7, 'Therapeutic Goods Administration (Australia)', category='B2', advice='Caution'),
        pv_row(2, 'Acute toxicity', '<p>Whole drug: LD50 above 2 g/kg, oral, rats.</p>'),
    ]
    fixes = [(path, rule) for path, rule, _ in admin_rows.admin_fixes(d) if rule == 'E14.6']
    assert fixes == [('pharmacovigilance[0]', 'E14.6'), ('pharmacovigilance[1].advice', 'E14.6')], fixes


def test_e14_6_a_pharmacovigilance_rows_phytochemical_or_category_is_core():
    """The gate requires them, so the validator cannot blank them: unsupported, the row goes (E5)."""
    d = doc()
    d['pharmacovigilance'] = pv_tables()
    core = {c['path']: c['core'] for c in claims(d) if c['path'].startswith('pharmacovigilance[') and 'core' in c}
    assert 'phytochemical' in core['pharmacovigilance[0]'] and 'severity' not in core['pharmacovigilance[0]']
    assert 'category' in core['pharmacovigilance[5]'] and 'advice' not in core['pharmacovigilance[5]']


def test_e14_12_a_classification_system_is_one_name_written_in_full():
    """At Pregnancy and Breast-feeding the first column is the classification system: its full name may contain "and"
    ("Food and Drug Administration"), while an item at the other headings is still one name per row."""
    from drugai import wording
    lists = wording.load()
    d = doc()
    d['pharmacovigilance'] = [
        pv_row(7, 'Food and Drug Administration (United States)', category='Category C', advice='Caution'),
        pv_row(0, 'Nausea and headache', phytochemical='Whole drug', severity='Mild'),
    ]
    assert paths(wording.one_name_problems(d, lists)) == ['pharmacovigilance[1].sub_heading']


# ---- E15.2 "Not stated" only after the source was read ---------------------------------------------

def test_e15_2_advice_has_not_stated_as_a_fourth_value(tmp_path):
    d = doc()
    d['pharmacovigilance'] = pv_tables()
    d['pharmacovigilance'][3]['advice'] = 'Not stated'             # Contraindicated in
    d['pharmacovigilance'][6]['advice'] = 'Not stated'             # Breast-feeding
    assert research.pharmacovigilance_table_problems(d) == []
    d['pharmacovigilance'][3]['advice'] = 'Unknown'
    library = api_library_fixture(tmp_path)
    path = write_json(tmp_path, 'testia-rulei.json', d)
    code, out, _ = run_script('check_research.py', [path, '--library', library, '--reference-dir', str(tmp_path)])
    assert code == 1
    assert 'pharmacovigilance[3].advice' in out and 'Avoid, Caution, Monitor, Not stated' in out, out
    d['pharmacovigilance'][3]['advice'] = 'Avoid'
    d['pharmacovigilance'][6]['category'] = 'Not stated'           # still Advice wording, not a category
    assert paths(research.pharmacovigilance_table_problems(d)) == ['pharmacovigilance[6].category']


def test_e15_2_a_research_file_leaves_severity_and_advice_empty_for_the_validator(tmp_path):
    d = doc()
    d['pharmacovigilance'] = pv_tables()
    pv = d['pharmacovigilance']
    pv[6]['advice'] = ''
    pd = len(d['pharmacodynamics'])
    d['pharmacodynamics'].append(pd_row(6, 'Warfarin', '<p>Possible interaction, based on animal/lab study only.</p>',
                                        phytochemical='Whole drug', mechanism='Antiplatelet effect', severity=''))
    library = api_library_fixture(tmp_path)
    path = write_json(tmp_path, 'testia-rulei.json', d)

    def gate(*flags):
        return run_script('check_research.py', [path, '--library', library, '--reference-dir', str(tmp_path)]
                          + list(flags))[:2]
    code, out = gate()
    assert code == 0, 'empty cells pass\n' + out
    pv[1]['severity'] = 'Not stated'
    pv[6]['advice'] = 'Not stated'
    d['pharmacodynamics'][pd]['severity'] = 'Not stated'
    write_json(tmp_path, 'testia-rulei.json', d)
    code, out = gate()
    errors = [line for line in out.splitlines() if line.startswith('ERROR')]
    assert code == 1 and len(errors) == 3, out
    for cell in ('pharmacovigilance[1].severity', 'pharmacovigilance[6].advice', 'pharmacodynamics[%d].severity' % pd):
        assert any(cell in e and 'leave it empty' in e and 'E15.2' in e for e in errors), (cell, out)
    code, out = gate('--validated')
    assert code == 0, 'the validator wrote them\n' + out


def blank_pv_doc():
    """Almond's two rows from the rerun: an empty Severity (Anaphylaxis) and an empty Advice (Almond allergy)."""
    d = doc()
    d['pharmacovigilance'] = [
        pv_row(0, 'Anaphylaxis', phytochemical='Whole drug', severity=''),
        pv_row(3, 'Almond allergy', phytochemical='Whole drug', severity='Severe', advice=''),
    ]
    return d


def test_e15_2_an_empty_severity_or_advice_becomes_not_stated_when_the_read_source_states_none():
    allowlist = allowlist_load(None, {'volumes': {'api-1-3': {}}})
    d = blank_pv_doc()
    validated, report = apply(d, verdicts(d, {'pharmacovigilance[0]': {'not_stated': ['severity']},
                                              'pharmacovigilance[1]': {'not_stated': ['advice']}}), allowlist)
    pv = validated['pharmacovigilance']
    assert [(r['sub_heading'], r['severity'], r.get('advice')) for r in pv] == [
        ('Anaphylaxis', 'Not stated', None), ('Almond allergy', 'Severe', 'Not stated')]
    entry = next(c for c in report['claims'] if c['path'] == 'pharmacovigilance[0]')
    assert entry['not_stated'] == ['severity'], entry


def test_e15_2_never_not_stated_without_a_read_source_that_states_none():
    allowlist = allowlist_load(None, {'volumes': {'api-1-3': {}}})
    d = blank_pv_doc()

    def cells(special):
        validated, _ = apply(d, verdicts(d, special), allowlist)
        return [(r['sub_heading'], r['severity'], r.get('advice')) for r in validated['pharmacovigilance']]
    # the verdict does not say the page states none: the cell stays empty
    assert cells({}) == [('Anaphylaxis', '', None), ('Almond allergy', 'Severe', '')]
    # the source could not be opened: the row follows E5 (its only source goes, and the row with it)
    assert cells({'pharmacovigilance[0]': {'verdict': 'unreachable', 'not_stated': ['severity']}}) == [
        ('Almond allergy', 'Severe', '')]
    # a column the row does not have (Side effects have no Advice), or a filled one, is never written
    assert cells({'pharmacovigilance[0]': {'not_stated': ['severity', 'advice']},
                  'pharmacovigilance[1]': {'not_stated': ['severity']}}) == [
        ('Anaphylaxis', 'Not stated', None), ('Almond allergy', 'Severe', '')]


def test_e15_2_every_source_of_the_row_must_state_none():
    allowlist = allowlist_load(None, {'volumes': {'api-1-3': {}}})
    d = blank_pv_doc()
    other = 'https://www.msdmanuals.com/professional/special-subjects/dietary-supplements/almond'
    d['pharmacovigilance'][0]['sources'].append({'url': other, 'label': 'MSD Manual'})
    both = verdicts(d, {'pharmacovigilance[0]': {'not_stated': ['severity']}})
    validated, _ = apply(d, both, allowlist)
    assert validated['pharmacovigilance'][0]['severity'] == 'Not stated'
    one = [dict(v, not_stated=[]) if v['source'] == other else v for v in both]
    validated, _ = apply(d, one, allowlist)
    assert validated['pharmacovigilance'][0]['severity'] == '', 'the other page may state a severity'
    # the other page could not be read: it goes (E5), and the page that was read states none
    gone = [dict(v, verdict='unreachable', not_stated=[]) if v['source'] == other else v for v in both]
    validated, _ = apply(d, gone, allowlist)
    row = validated['pharmacovigilance'][0]
    assert row['severity'] == 'Not stated' and [s['url'] for s in row['sources']] == [MSKCC['url']]


def test_e15_2_an_unsupported_severity_blanked_by_the_validator_becomes_not_stated_when_the_page_states_none():
    allowlist = allowlist_load(None, {'volumes': {'api-1-3': {}}})
    d = blank_pv_doc()
    d['pharmacovigilance'][1]['severity'] = 'Severe'
    validated, _ = apply(d, verdicts(d, {'pharmacovigilance[1]': {
        'verdict': 'partly_supported', 'unsupported_fields': ['severity'], 'not_stated': ['severity', 'advice']}}),
        allowlist)
    row = validated['pharmacovigilance'][1]
    assert (row['severity'], row['advice']) == ('Not stated', 'Not stated')
    # the same for a drug interaction's Severity (pharmacodynamics, E14.6)
    d['pharmacodynamics'] = [pd_row(6, 'Warfarin', '<p>Possible interaction, based on animal/lab study only.</p>',
                                    phytochemical='Whole drug', mechanism='Antiplatelet effect', severity='')]
    validated, _ = apply(d, verdicts(d, {'pharmacodynamics[0]': {'not_stated': ['severity']}}), allowlist)
    assert validated['pharmacodynamics'][0]['severity'] == 'Not stated'


def test_e15_2_a_table_row_claim_names_the_columns_the_validator_answers_not_stated_for():
    d = blank_pv_doc()
    d['pharmacovigilance'].append(pv_row(2, 'Acute toxicity', '<p>Whole drug: LD50 above 2 g/kg, oral, rats.</p>'))
    by_path = {c['path']: c for c in claims(d)}
    assert by_path['pharmacovigilance[0]']['not_stated_columns'] == ['severity']
    assert by_path['pharmacovigilance[1]']['not_stated_columns'] == ['severity', 'advice']
    assert 'not_stated_columns' not in by_path['pharmacovigilance[2]'], 'Toxicity stays heading + notes'


# ---- E15.3 accepted abbreviations; E14.12 on every table cell (ticket 16) ----------------------

def test_e15_3_accepted_abbreviations_pass_and_others_fail_in_a_medical_uses_cell(tmp_path):
    """"UPI" and "LDL" may stay in table cells (wording.json, abbreviations_allowed); any other abbreviation in a
    Medical uses cell still fails (E14.12)."""
    d = doc()
    d['medical_uses'][2]['diseases'] = 'LDL cholesterol lowering'      # a pharmacological action: the modern term
    d['medical_uses'][0]['dosage'] = '7-11 kernels (UPI)'
    library = api_library_fixture(tmp_path)
    path = write_json(tmp_path, 'testia-rulei.json', d)
    code, out, _ = run_script('check_research.py', [path, '--library', library, '--reference-dir', str(tmp_path)])
    assert code == 0, out
    d['medical_uses'][2]['diseases'] = 'BPH'
    write_json(tmp_path, 'testia-rulei.json', d)
    code, out, _ = run_script('check_research.py', [path, '--library', library, '--reference-dir', str(tmp_path)])
    assert code == 1
    errors = [line for line in out.splitlines() if line.startswith('ERROR')]
    assert len(errors) == 1 and 'medical_uses[2].diseases' in out and '"BPH"' in out and 'E14.12' in out, out


def test_e14_12_every_table_cell_is_checked_not_the_notes_or_names():
    """E14.12 covers every cell of every table, not only the pharmacology tables (ticket 16); notes, and names such as
    the product or the formulation, are not table cells checked for it."""
    from drugai import wording
    lists = wording.load()
    d = doc()
    d['parts_used'][0]['property_html'] = '<p>Red root, TLC positive.</p>'
    d['natural_content'][0]['range_of_value'] = '0.4 per cent (HPLC)'
    d['dosage_forms'][0]['form_used_inside'] = 'SR tablet'
    d['food_forms'][0]['food_form_used'] = 'RTS beverage'
    d['lab_values'][0]['test_name'] = 'TLC'
    d['legal_status'][0]['authority'] = 'CAMP'
    d['lab_values'][1]['notes'][0]['html'] = '<p>Thin-layer chromatography (TLC).</p>'      # a note
    d['food_forms'][0]['name_of_product'] = 'ORS drink'                                       # a name
    assert paths(wording.abbreviation_problems(d, lists)) == [
        'parts_used[0].property_html', 'natural_content[0].range_of_value', 'dosage_forms[0].form_used_inside',
        'food_forms[0].food_form_used', 'lab_values[0].test_name', 'legal_status[0].authority']

def test_e14_12_a_roman_numeral_after_a_word_is_no_abbreviation():
    """A volume, appendix or type number ("Vol. III", "Appendix II", "Type II") is no abbreviation; a word in capitals
    made of the same letters, alone or first in the cell ("IV" for intravenous), still is."""
    from drugai import wording
    lists = wording.load()
    d = doc()
    d['medical_uses'][0]['diseases'] = 'Type II diabetes'
    d['medical_uses'][0]['dosage'] = '3-6 g (Unani Pharmacopoeia of India, Part I, Vol. III)'
    d['legal_status'][0]['legal_status'] = 'Appendix II'
    assert wording.abbreviation_problems(d, lists) == []
    d['medical_uses'][1]['roa'] = 'IV'
    d['dosage_forms'][0]['dosage'] = 'XL tablet, once daily'
    assert paths(wording.abbreviation_problems(d, lists)) == ['medical_uses[1].roa', 'dosage_forms[0].dosage']


# ---- E15.4 preclinical findings apart from drug interactions (ticket 17) -------------------------------------

def finding(sub_heading, note_html='', **columns):
    """A Preclinical pharmacological findings row (pharmacodynamics index_sort 13), as the Almond rat study gives it."""
    row = pd_row(13, sub_heading, note_html, **columns)
    row['sources'] = [{'url': 'https://pmc.ncbi.nlm.nih.gov/articles/PMC2937319/',
                       'label': 'Indian J Pharmacol 2010, PMID 20871769'}]
    return row


def almond_findings():
    return [finding('Reduced brain acetylcholinesterase activity', '<p>150-600 mg/kg/day orally for 28 days.</p>',
                    phytochemical='Almond paste', model='Rats', effect='Improved memory in the elevated plus maze'),
            finding('Reversed scopolamine-induced amnesia', phytochemical='Almond paste', model='Rats')]


def test_e15_4_preclinical_findings_are_a_pharmacodynamics_table():
    d = doc()
    d['pharmacodynamics'] += almond_findings()
    assert research.pharmacodynamics_table_problems(d) == []
    assert research.pharmacology_block_problems(d) == [], 'a table row: its note is the Notes column, no "Whole drug:" start'
    assert research.preclinical_finding_problems(d) == []
    d['pharmacodynamics'][2]['model'] = ''                                  # the model is required
    d['pharmacodynamics'][3]['phytochemical'] = ''                          # so is the phytochemical or preparation
    d['pharmacodynamics'][3]['severity'] = 'Moderate'                       # a finding has no Severity
    d['pharmacodynamics'][0]['model'] = 'Rats'                              # Model is a column of heading 13 only
    assert sorted(paths(research.pharmacodynamics_table_problems(d))) == [
        'pharmacodynamics[0].model', 'pharmacodynamics[2].model', 'pharmacodynamics[3].phytochemical',
        'pharmacodynamics[3].severity']


def test_e15_4_a_finding_is_written_as_what_the_study_found_never_as_an_interaction():
    d = doc()
    d['pharmacodynamics'] += almond_findings()
    d['pharmacodynamics'][2]['sub_heading'] = 'Acetylcholinesterase inhibitors'      # a drug class, not a finding
    d['pharmacodynamics'][3]['notes'] = [note('', '<p>Possible interaction, based on animal/lab study only</p>')]
    assert sorted(paths(research.preclinical_finding_problems(d))) == [
        'pharmacodynamics[2].sub_heading', 'pharmacodynamics[3].notes[0]']
    d = doc()
    d['pharmacodynamics'] += almond_findings()
    d['pharmacodynamics'][2]['sub_heading'] = ''                                     # the finding is the first column
    d['pharmacodynamics'][3]['model'] = 'Healthy volunteers'                         # a human study is not preclinical
    assert sorted(paths(research.preclinical_finding_problems(d))) == [
        'pharmacodynamics[2].sub_heading', 'pharmacodynamics[3].model']
    for model in ('Adult male Wistar rats', 'Human platelets (in vitro)'):                # laboratory and animal models
        d['pharmacodynamics'][3]['model'] = model
        assert paths(research.preclinical_finding_problems(d)) == ['pharmacodynamics[2].sub_heading'], model


def test_e15_4_gate_on_a_file_with_preclinical_findings(tmp_path):
    d = doc()
    d['pharmacodynamics'] += almond_findings()
    library = api_library_fixture(tmp_path)
    path = write_json(tmp_path, 'testia-rulei.json', d)
    code, out, _ = run_script('check_research.py', [path, '--library', library, '--reference-dir', str(tmp_path)])
    assert code == 0, out
    d['pharmacodynamics'][-1]['sub_heading'] = 'Anticholinergic drugs'
    d['pharmacodynamics'][-2]['model'] = ''
    write_json(tmp_path, 'testia-rulei.json', d)
    code, out, _ = run_script('check_research.py', [path, '--library', library, '--reference-dir', str(tmp_path)])
    assert code == 1
    assert 'pharmacodynamics[3].sub_heading' in out and 'E15.4' in out, out
    assert 'pharmacodynamics[2].model' in out, out


def test_e15_4_an_empty_preclinical_findings_heading_needs_a_searched_line():
    d = doc()
    assert 'pharmacodynamics.13' not in research.unexplained_targets(d), 'the fixture explains every empty heading'
    d['searched'] = [s for s in d['searched'] if s['section'] != 'pharmacodynamics.13']
    assert research.unexplained_targets(d) == ['pharmacodynamics.13']
    d['pharmacodynamics'] += almond_findings()
    assert research.unexplained_targets(d) == []


def test_e15_4_a_findings_phytochemical_and_model_are_core():
    """The validator cannot blank what the finding was given as or tested in: unsupported, the row goes (E5)."""
    d = doc()
    d['pharmacodynamics'] += almond_findings()
    claim = [c for c in claims(d) if c['path'] == 'pharmacodynamics[2]'][0]
    assert {'sub_heading', 'phytochemical', 'model'} <= set(claim['core']) and 'effect' not in claim['core']
    assert 'not_stated_columns' not in claim, 'a finding has no Severity or Advice'
