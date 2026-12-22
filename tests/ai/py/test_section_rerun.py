"""The section rerun (decision record 0003, ticket .scratch/liquorice-review/issues/00-general.md): one section of one
Drug researched again, validated alone, merged into the Drug's validated file, checked with the other sections
reported but not blocking, and imported in place of only that section's AI rows, undoable per section.

Pure tests first (drugai/sections.py, the --section options of the checker and list_claims, section_rerun.py), then
the importer's --replace-section against the demo database, cleaned up as test_import_drugs.py does.

  .venv\\Scripts\\python -m pytest tests/ai/py/test_section_rerun.py -q
"""
import copy
import glob
import json
import os

import pytest

from drugai import sections
from drugai.export import SECTIONS

from fixtures import api_library_fixture, manjista_as, run_script, well_sourced, write_json
from test_import_drugs import (Checks, Cleanup, Ctx, changed_tables, export_drug, import_cli,  # noqa: F401 (fixtures)
                               ck, cleanup, ctx, neem_clinical_fill)


def doc():
    return well_sourced(manjista_as('Testsection', 'Testia sectionii'))


# ---- the sections -----------------------------------------------------------------------------

def test_every_section_belongs_to_one_group():
    keys = [k for g in sections.GROUPS for k in sections.keys(g) if k != 'names']
    assert sorted(keys) == sorted(SECTIONS)
    assert sections.keys('medical_uses') == ('medical_uses', 'medical_uses_notes')
    assert sections.keys('natural_content') == ('natural_content', 'natural_content_notes')
    with pytest.raises(ValueError):
        sections.keys('medical uses')


def test_what_a_group_owns():
    for text in ('medical_uses[3].diseases: banned', 'medical_uses_notes[0].html: x', 'medical_uses is empty with no x',
                 'medical_uses: 3 rows'):
        assert sections.owns('medical_uses', text), text
    for text in ('medical_uses_x[0]', 'natural_content[0].notes[0]', 'names.2[0]: x', 'drug.sources: x', 'schema: x'):
        assert not sections.owns('medical_uses', text), text
    assert sections.owns('pharmacovigilance', 'pregnancy_category is empty with no searched line')
    assert sections.owns('pharmacovigilance', 'breast_feeding_category: the searched note must name WHO')
    assert sections.owns('pharmacokinetics', 'pharmacokinetics.3 is empty with no searched line')
    assert sections.owns('description', 'description.leaves is empty')
    assert sections.owns('names', 'names.2[0]: not "<Latin> - <native script>"')
    assert not sections.owns('names', 'natural_content[0]')


def test_restrict_keeps_only_the_group():
    d = doc()
    d['searched'] = [{'section': 'medical_uses', 'note': 'a'}, {'section': 'lab_values', 'note': 'b'}]
    d['leads'] = [{'item': 'Fever', 'section': 'medical_uses', 'outcome': 'searched', 'note': 'x'},
                  {'item': 'Ash', 'section': 'lab_values', 'outcome': 'searched', 'note': 'y'}]
    part = sections.restrict(d, 'medical_uses')
    assert part['medical_uses'] == d['medical_uses'] and part['medical_uses_notes'] == d['medical_uses_notes']
    assert all(part[k] == [] for k in SECTIONS if k not in ('medical_uses', 'medical_uses_notes'))
    assert all(v == [] for v in part['names'].values())
    assert part['searched'] == [{'section': 'medical_uses', 'note': 'a'}]
    assert [l['item'] for l in part['leads']] == ['Fever']
    assert part['drug'] == d['drug'] and d['lab_values'], 'the input is not changed'


def test_merge_replaces_only_the_group():
    base = doc()
    base['searched'] = [{'section': 'pharmacokinetics.3', 'note': 'old'}, {'section': 'lab_values', 'note': 'kept'}]
    new = copy.deepcopy(base)
    new['pharmacokinetics'] = new['pharmacokinetics'][:1]
    new['lab_values'] = []
    new['searched'] = [{'section': 'pharmacokinetics.5', 'note': 'new'}]
    merged, previous = sections.merge(base, new, 'pharmacokinetics')
    assert merged['pharmacokinetics'] == new['pharmacokinetics']
    assert merged['lab_values'] == base['lab_values'], 'another section is never taken from the rerun'
    assert merged['searched'] == [{'section': 'lab_values', 'note': 'kept'}, {'section': 'pharmacokinetics.5', 'note': 'new'}]
    assert previous['pharmacokinetics'] == base['pharmacokinetics']
    assert previous['searched'] == [{'section': 'pharmacokinetics.3', 'note': 'old'}]
    assert list(merged) == list(base), 'the keys keep their order'


# ---- the checker and the claims, one section ---------------------------------------------------

def test_checker_on_one_section_blocks_only_that_section(tmp_path):
    library = api_library_fixture(tmp_path)
    d = doc()
    d['lab_values'][0]['test_name'] = 'Lead / cadmium'            # a problem in another section
    path = write_json(tmp_path, 'testia-sectionii.json', d)
    code, out, _ = run_script('check_research.py', [path, '--library', library, '--validated', '--section', 'medical_uses'])
    assert code == 0, out
    assert 'not blocking' in out and 'lab_values[0].test_name' in out, out
    d['medical_uses'][0]['diseases'] = 'Fever, cough'
    write_json(tmp_path, 'testia-sectionii.json', d)
    code, out, _ = run_script('check_research.py', [path, '--library', library, '--validated', '--section', 'medical_uses'])
    assert code == 1 and 'ERROR: medical_uses[0].diseases' in out, out
    # a section file is named after its section, not the Drug
    part = write_json(tmp_path, 'lab_values.json', sections.restrict(doc(), 'lab_values'))
    code, out, _ = run_script('check_research.py', [part, '--library', library, '--validated', '--section', 'lab_values'])
    assert code == 0 and 'file name' not in out, out
    code, out, _ = run_script('check_research.py', [path, '--section', 'no_such_section'])
    assert code == 1


def test_a_section_rerun_finds_parts_and_medical_uses_in_the_drugs_validated_file(tmp_path):
    """E6.1 and E6.2 look across sections: in a section rerun the other sections are in the Drug's validated file
    (--context, by default ai_research/out/validated/<slug>.json), not in the one-section research file."""
    library = api_library_fixture(tmp_path)
    full = doc()
    part = sections.restrict(full, 'dosage_forms')
    assert part['dosage_forms'] and not part['parts_used']
    path = write_json(tmp_path, 'dosage_forms.json', part)
    context = write_json(tmp_path, 'testia-sectionii.json', full)
    args = [path, '--library', library, '--section', 'dosage_forms']
    code, out, _ = run_script('check_research.py', args + ['--context', os.path.join(tmp_path, 'nothing.json')])
    assert code == 1 and 'which has no parts_used row' in out, out
    code, out, _ = run_script('check_research.py', args + ['--context', context])
    assert 'which has no parts_used row' not in out, out
    # a human study with no medical use: a clinical rerun cannot add one, so it is a warning there
    clinical = sections.restrict(full, 'clinical_pharmacology')
    clinical['clinical_pharmacology'] = copy.deepcopy(neem_clinical_fill()['clinical_pharmacology'])
    path = write_json(tmp_path, 'clinical_pharmacology.json', clinical)
    code, out, _ = run_script('check_research.py', [path, '--library', library, '--section', 'clinical_pharmacology',
                                                    '--context', context])
    assert 'WARNING: clinical_pharmacology[0]' in out and 'medical_uses rerun' in out, out
    assert 'ERROR: clinical_pharmacology[0]: the human study' not in out, out


def test_claims_of_one_section(tmp_path):
    path = write_json(tmp_path, 'medical_uses.json', doc())
    out_file = os.path.join(str(tmp_path), 'claims.json')
    code, out, err = run_script('list_claims.py', [path, '--section', 'medical_uses', '--out', out_file])
    assert code == 0, out + err
    with open(out_file, encoding='utf-8') as f:
        found = {c['path'].split('[')[0] for c in json.load(f)['claims']}
    assert found == {'medical_uses', 'medical_uses_notes'}


# ---- section_rerun.py: plan and merge ----------------------------------------------------------

def neem_validated():
    d = neem_clinical_fill()
    d['drug']['common_name'] = 'Neem'
    return d


def test_plan_names_the_files_and_the_drug(tmp_path):
    root = str(tmp_path)
    os.makedirs(os.path.join(root, 'validated'))
    write_json(os.path.join(root, 'validated'), 'azadirachta-indica.json', neem_validated())
    code, out, err = run_script('section_rerun.py', ['plan', 'azadirachta-indica', 'clinical_pharmacology', '--out-root', root])
    assert code == 0, out + err
    plan = json.loads(out)
    assert plan['task'] == 'Neem | Azadirachta indica'
    assert plan['drug_id'] == 4 and plan['keys'] == ['clinical_pharmacology']
    folder = os.path.join(root, 'sections', 'azadirachta-indica').replace('\\', '/')
    assert plan['paths']['research'] == folder + '/clinical_pharmacology.json'
    assert plan['paths']['validated_section'] == folder + '/validated/clinical_pharmacology.json'
    assert plan['paths']['validated'] == os.path.join(root, 'validated', 'azadirachta-indica.json').replace('\\', '/')
    code, out, err = run_script('section_rerun.py', ['plan', 'no-such-drug', 'clinical_pharmacology', '--out-root', root])
    assert code == 1 and 'no validated file' in out + err


def test_merge_writes_the_section_into_the_validated_file_and_keeps_the_old_one(tmp_path):
    root = str(tmp_path)
    os.makedirs(os.path.join(root, 'validated'))
    base = neem_validated()
    whole = write_json(os.path.join(root, 'validated'), 'azadirachta-indica.json', base)
    rerun = copy.deepcopy(base)
    rerun['clinical_pharmacology'][0]['notes'][0]['html'] = '<p>Rerun trial.</p>'
    rerun['experimental_pharmacology'] = [{'heading': 'Never merged', 'model': '', 'preparation': '', 'dose': '', 'evidence_level': '', 'conclusion': '', 'evidence': '', 'sources': [], 'notes': []}]
    os.makedirs(os.path.join(root, 'sections', 'azadirachta-indica', 'validated'))
    write_json(os.path.join(root, 'sections', 'azadirachta-indica', 'validated'), 'clinical_pharmacology.json', rerun)
    code, out, err = run_script('section_rerun.py', ['merge', 'azadirachta-indica', 'clinical_pharmacology', '--out-root', root])
    assert code == 0, out + err
    with open(whole, encoding='utf-8') as f:
        merged = json.load(f)
    assert merged['clinical_pharmacology'][0]['notes'][0]['html'] == '<p>Rerun trial.</p>'
    assert merged['experimental_pharmacology'] == []
    previous = glob.glob(os.path.join(root, 'sections', 'azadirachta-indica', 'clinical_pharmacology.previous-*.json'))
    assert len(previous) == 1
    with open(previous[0], encoding='utf-8') as f:
        assert json.load(f)['clinical_pharmacology'] == base['clinical_pharmacology']


# ---- the importer: --replace-section <section> --drug <id> -------------------------------------

def neem_fill():
    """Neem (Drug 4) filled with a clinical pharmacology row, an experimental pharmacology row and a medical use with
    its general note (the note citing two sources, so one goes to ai_note_source)."""
    fill = neem_clinical_fill()
    fill['experimental_pharmacology'] = [{'heading': 'Anti-inflammatory activity', 'model': '', 'preparation': '', 'dose': '', 'evidence_level': '', 'conclusion': '', 'evidence': '', 'sources': [], 'notes': [
        {'heading': '', 'html': '<p>Reduced oedema in rats.</p>', 'photo': '', 'photo_tag': '', 'evidence': 'evidence-based',
         'sources': [{'url': 'https://pubmed.ncbi.nlm.nih.gov/997/', 'label': 'J Test 2019, PMID 997'}]}]}]
    fill['medical_uses'] = [medical_use('Gingivitis', 998)]
    fill['medical_uses_notes'] = [{'heading': 'General note', 'html': '<p>One trial.</p>', 'photo': '', 'photo_tag': '',
                                   'evidence': 'evidence-based',
                                   'sources': [{'url': 'https://pubmed.ncbi.nlm.nih.gov/998/', 'label': 'J Test 2020, PMID 998'}]}]
    return fill


def medical_use(disease, pmid):
    return {'medical_use_type': 1, 'type': 1, 'diseases': disease, 'disease_condition': '', 'part': '', 'roa': '',
            'dosage_form': '', 'dosage': '', 'efficacy': ['Clinical evidence'], 'evidence': 'evidence-based',
            'evidence_level': '(RCT, Level 1b)',   # decision record 0003, Medical uses
            'sources': [{'url': 'https://pubmed.ncbi.nlm.nih.gov/%d/' % pmid, 'label': 'J Test 2020, PMID %d' % pmid}],
            'notes': [{'heading': '', 'html': '<p>%s trial.</p>' % disease, 'photo': '', 'photo_tag': '',
                       'evidence': 'evidence-based',
                       'sources': [{'url': 'https://pubmed.ncbi.nlm.nih.gov/%d/' % pmid, 'label': 'J Test 2020, PMID %d' % pmid},
                                   {'url': 'https://pubmed.ncbi.nlm.nih.gov/%d/' % (pmid + 1000),
                                    'label': 'J Test 2021, PMID %d' % (pmid + 1000)}]}]}


def neem_rerun():
    rerun = neem_fill()
    rerun['medical_uses'] = [medical_use('Dental plaque', 996)]
    rerun['medical_uses_notes'][0]['html'] = '<p>Rerun note.</p>'
    rerun['experimental_pharmacology'][0]['notes'][0]['html'] = '<p>Another section: never written by a section rerun.</p>'
    return rerun


def diseases(drug):
    return [r['diseases'] for r in drug['medical_uses']]


def test_replace_section(ctx, cleanup, ck):
    neem_before = export_drug(4)
    part = ctx.rows('SELECT part_used_id FROM drug___medical_uses ORDER BY id LIMIT 1')
    cleanup.admin_row('drug___medical_uses', ctx.execute(
        'INSERT INTO drug___medical_uses (single_drug_id, medical_use_Type, type, diseases, disease_condition, part_used_id,'
        ' ROA, dosage_form, dosage, referene) VALUES (4, 0, 1, %s, %s, %s, %s, %s, %s, %s)',
        ['Admin fever', '', part[0]['part_used_id'] if part else 0, '', '', '', 'Admin reference']))
    admin_start = ctx.snapshot()
    code, out, batch1 = cleanup.run([cleanup.fixture_dir({'c-neem.json': neem_fill()})])
    ck.same('the fill exits 0', 0, code)
    after_fill = export_drug(4)
    ck.same('the fill adds its medical use beside the admin\'s', ['Admin fever', 'Gingivitis'], diseases(after_fill))

    folder = cleanup.fixture_dir({'c-neem.json': neem_rerun(), 'testia-otherii.json': manjista_as('Testother', 'Testia otherii')})
    before = ctx.snapshot()
    code, out, _ = cleanup.run([folder, '--replace-section', 'medical_uses', '--drug', '4', '--dry-run'])
    ck.same('a dry-run section replace exits 0', 0, code)
    ck.check('it says which batch\'s rows of the section it replaces', 'batch %d' % batch1 in out and 'medical_uses' in out, out)
    ck.same('a dry run changes nothing', [], changed_tables(before, ctx.snapshot()))

    code, out, batch2 = cleanup.run([folder, '--replace-section', 'medical_uses', '--drug', '4'])
    ck.same('the section replace exits 0', 0, code)
    ck.check('only the Drug named is imported', 'Testother' not in out, out)
    rerun = export_drug(4)
    ck.same('the medical uses: the admin\'s row stays, the AI row is the rerun\'s', ['Admin fever', 'Dental plaque'],
            diseases(rerun))
    ck.same('the general note is the rerun\'s', ['<p>Rerun note.</p>'], [n['html'] for n in rerun['medical_uses_notes']])
    ck.same('other sections are untouched', [after_fill[k] for k in SECTIONS if k not in ('medical_uses', 'medical_uses_notes')],
            [rerun[k] for k in SECTIONS if k not in ('medical_uses', 'medical_uses_notes')])
    ck.same('one audit log row', ['AI replace section'], [r['action'] for r in ctx.rows(
        "SELECT action FROM logs WHERE id IN (SELECT row_id FROM ai_import_row WHERE batch_id = %s AND table_name = 'logs')",
        [batch2])])

    code, out = import_cli(['--undo', batch1])
    ck.same('the earlier batch cannot be undone while the section rerun stands', 1, code)
    ck.check('says which batch to undo first', 'batch %d' % batch2 in out, out)

    code, out = import_cli(['--undo', batch2])
    ck.same('undoing the section rerun exits 0', 0, code)
    ck.same('undo puts the earlier rows of the section back', after_fill, export_drug(4))

    # a whole-Drug replace after a section rerun undoes both, newest first
    code, out, batch3 = cleanup.run([folder, '--replace-section', 'medical_uses', '--drug', '4'])
    code, out, batch4 = cleanup.run([cleanup.fixture_dir({'c-neem.json': neem_rerun()}), '--replace', '4'])
    ck.same('a whole replace after a section rerun exits 0', 0, code)
    ck.check('it replaces both batches', 'batch %d' % batch3 in out and 'batch %d' % batch1 in out, out)
    code, out = import_cli(['--undo', batch4])
    ck.same('and undoes', 0, code)
    ck.same('Neem is as it was, with the admin row', admin_start, ctx.snapshot())
    ck.same('the admin row is the only change from the start', [r['diseases'] for r in export_drug(4)['medical_uses']],
            ['Admin fever'] + diseases(neem_before))
    ck.done()


def test_replace_section_refusals(ctx, cleanup, ck):
    folder = cleanup.fixture_dir({'c-neem.json': neem_rerun()})
    ck.same('a section name the pipeline does not know', 1, import_cli([folder, '--replace-section', 'uses', '--drug', '4'])[0])
    ck.same('--replace-section needs --drug', 1, import_cli([folder, '--replace-section', 'medical_uses'])[0])
    ck.same('--replace-section and --replace do not combine', 1,
            import_cli([folder, '--replace-section', 'medical_uses', '--drug', '4', '--replace', '4'])[0])
    code, out, batch1 = cleanup.run([cleanup.fixture_dir({'c-neem.json': neem_fill()})])
    before = ctx.snapshot()
    # the rerun file has no legal status, and Neem has none: nothing to write, nothing replaced
    code, out, _ = cleanup.run([folder, '--replace-section', 'legal_status', '--drug', '4'])
    ck.same('a section rerun that writes nothing exits 1', 1, code)
    ck.check('says the section was not replaced', 'not replaced' in out, out)
    ck.same('and changes nothing', [], changed_tables(before, ctx.snapshot()))
    ck.done()
