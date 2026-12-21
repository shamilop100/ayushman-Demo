"""End-to-end tests for the validation step: tools/ai/list_claims.py (what the validator agent judges)
and tools/ai/apply_validation.py (applies its verdicts; can only remove). No database, no web.
Python port of tests/ai/test_validation.php (ticket 18).

  .venv\\Scripts\\python -m pytest tests/ai/py/test_validation.py -q
"""
import copy
import json
import os
import re

import pytest

from drugai import schema
from drugai.php import strip_tags
from drugai.validation import claims as drug_validation_claims
from drugai.validation import source_key as drug_validation_source_key
from fixtures import api_library_fixture, api_source, identical, manjista_as, run_script, well_sourced, write_json


def read_json(path):
    try:
        with open(path, encoding='utf-8') as f:
            return json.load(f)
    except (OSError, ValueError):
        return None


class Env:
    def __init__(self, tmp_path):
        self.dir = str(tmp_path)
        self.validated = os.path.join(self.dir, 'validated')
        os.mkdir(self.validated)
        self.library = api_library_fixture(tmp_path)

    def write(self, name, value):
        return write_json(self.dir, name, value)

    def cli(self, script, args):
        """Run a tools/ai script with --library; returns (exit code, stdout, stderr)."""
        return run_script(script, list(args) + ['--library', self.library])

    def apply_doc(self, name, doc, verdicts):
        """Write doc and its verdicts, apply them; returns (validated doc, report claims by path, report)."""
        r = self.write('%s.json' % name, doc)
        v = self.write('%s.verdicts.json' % name, {'file': '%s.json' % name, 'verdicts': verdicts})
        self.cli('apply_validation.py', [r, v, '--out', self.validated])
        report = read_json(os.path.join(self.validated, '%s.report.json' % name))
        by_path = {c['path']: c for c in report['claims']}
        return read_json(os.path.join(self.validated, '%s.json' % name)), by_path, report


@pytest.fixture
def env(tmp_path):
    return Env(tmp_path)


def verdicts_for(doc, override=None):
    """All-supported verdicts for a document, with overrides: path => {source key => verdict}."""
    override = override or {}
    out = []
    for c in drug_validation_claims(doc):
        for s in c['sources']:
            key = drug_validation_source_key(s)
            verdict = override.get(c['path'], {}).get(key, 'supported')
            out.append({'path': c['path'], 'source': key, 'verdict': verdict, 'reason': 'test'})
    return out


# ---- list_claims and apply_validation on one research file ---------------------------------

def test_list_claims_and_apply_validation(env):
    doc = well_sourced(manjista_as('Testval', 'Testia validii'))
    research = env.write('testia-validii.json', doc)

    # ---- list_claims: every claim with its sources
    code, out, err = env.cli('list_claims.py', [research])
    assert code == 0, 'list_claims exits 0\n' + out + err
    claims = json.loads(out)
    assert isinstance(claims, dict) and 'claims' in claims, 'list_claims prints JSON\n' + out + err
    by_path = {c['path']: c for c in claims['claims']}
    for path in ('drug', 'drug.family', 'names.2[0]', 'description[0]', 'natural_content[0]', 'natural_content[0].notes[0]',
                 'pharmacovigilance[0]', 'medical_uses_notes[0]'):
        assert path in by_path, 'claim listed: %s\n%s' % (path, ', '.join(by_path))
    assert doc['natural_content'][0]['phyto_chemical'] in by_path['natural_content[0]']['text'], \
        'a claim carries what it says\n' + json.dumps(by_path['natural_content[0]'])
    assert identical(doc['natural_content'][0]['sources'], by_path['natural_content[0]']['sources']), 'a claim carries its sources'
    assert 'needs_well_sourced' not in by_path['pharmacovigilance[0]'], 'ticket 19: one source is enough, no claim is flagged'

    # ---- verdicts: everything supported except the cases below
    verdicts = []
    for c in claims['claims']:
        for s in c['sources']:
            verdicts.append({'path': c['path'], 'source': s['url'] if s['url'] != '' else s['label'],
                             'verdict': 'supported', 'reason': 'states it'})

    def set_verdict(path, verdict, reason, source_index=None):
        for v in verdicts:
            if v['path'] != path:
                continue
            if source_index is not None:
                s = by_path[path]['sources'][source_index]
                if v['source'] != (s['url'] if s['url'] != '' else s['label']):
                    continue
            v['verdict'] = verdict
            v['reason'] = reason

    set_verdict('natural_content[0]', 'unsupported', 'page does not mention the compound')
    set_verdict('natural_content[0].notes[0]', 'unsupported', 'page does not mention the compound')
    set_verdict('description[0]', 'unreachable', 'HTTP 404')
    set_verdict('pharmacovigilance[0]', 'unsupported', 'WHO page does not list this side effect',
                len(by_path['pharmacovigilance[0]']['sources']) - 1)
    # the family is its own claim: the page supports the name but not the family
    set_verdict('drug.family', 'unsupported', 'page does not state the family')
    # legal_status[0]: the validator gave no verdict at all -> treated as unsupported
    verdicts = [v for v in verdicts if not v['path'].startswith('legal_status[0]')]
    # a verdict for something the research file does not contain can never add anything
    verdicts.append({'path': 'natural_content[99]', 'source': 'https://pubmed.ncbi.nlm.nih.gov/1/', 'verdict': 'supported', 'reason': 'x'})
    verdict_file = env.write('testia-validii.verdicts.json', {'file': 'testia-validii.json', 'verdicts': verdicts})

    code, out, err = env.cli('apply_validation.py', [research, verdict_file, '--out', env.validated])
    assert code == 0, 'apply_validation exits 0\n' + out + err
    validated = read_json(os.path.join(env.validated, 'testia-validii.json'))
    report = read_json(os.path.join(env.validated, 'testia-validii.report.json'))
    assert isinstance(validated, dict) and isinstance(report, dict), 'writes the validated file and the report\n' + out + err

    assert schema.validate(validated, schema.load()) == [], 'validated file is schema-valid'
    assert len(validated['natural_content']) == len(doc['natural_content']) - 1, 'unsupported claim blanked'
    assert len(validated['description']) == len(doc['description']) - 1, 'unreachable claim blanked'
    assert len(validated['pharmacovigilance']) == len(doc['pharmacovigilance']), \
        'ticket 19: pharmacovigilance left with one supporting source is kept'
    assert len(validated['legal_status']) == len(doc['legal_status']) - 1, 'a claim with no verdict is blanked'
    assert identical(doc['natural_content'][1], validated['natural_content'][0]), 'supported claims survive unchanged'
    assert identical(['', doc['drug']['scientific_name'], doc['drug']['sources']],
                     [validated['drug']['family'], validated['drug']['scientific_name'], validated['drug']['sources']]), \
        'family without a supporting source is blanked, the rest of the Drug stays'

    report_by_path = {c['path']: c for c in report['claims']}
    assert [report_by_path['natural_content[0]']['outcome'], report_by_path['natural_content[0].notes[0]']['sources'][0]['verdict']] \
        == ['blanked', 'unsupported'], 'report: blanked as unsupported'
    assert [report_by_path['description[0]']['outcome'], report_by_path['description[0]']['sources'][0]['verdict'],
            report_by_path['description[0]']['sources'][0]['reason']] == ['blanked', 'unreachable', 'HTTP 404'], \
        'report: blanked as unreachable, with the reason'
    assert [report_by_path['pharmacovigilance[0]']['outcome'], report_by_path['pharmacovigilance[0]']['sources'][-1]['verdict']] \
        == ['kept', 'unsupported'], \
        'report: kept on its one supported source, the unsupported one listed\n' + json.dumps(report_by_path['pharmacovigilance[0]'])
    assert report_by_path['legal_status[0]']['sources'][0]['reason'] == 'no verdict', 'report: missing verdict counts as unsupported'
    assert report_by_path['natural_content[1]']['outcome'] == 'kept', 'report: kept claim'
    assert 'natural_content[99] @ https://pubmed.ncbi.nlm.nih.gov/1/' in report['ignored_verdicts'], \
        'report: verdict for a claim the file does not have is ignored and listed\n' + json.dumps(report['ignored_verdicts'])

    # ---- a verdict file for another research file is refused
    wrong = env.write('wrong.verdicts.json', {'file': 'other.json', 'verdicts': []})
    code, _, err = env.cli('apply_validation.py', [research, wrong, '--out', env.validated])
    assert code == 1, 'verdicts for another file are refused\n' + err


# ---- ticket 19: a dosage on one supporting source stays ---------------

def test_dosage_with_one_supporting_source_stays(env):
    one = well_sourced(manjista_as('Testdose', 'Testia dosii'))
    one['medical_uses'][0]['dosage'] = '1-3 g'
    one['medical_uses'][0]['sources'] = [{'url': 'https://pubmed.ncbi.nlm.nih.gov/5/', 'label': 'PubMed'}]
    one['medical_uses'][0]['notes'][0]['sources'] = []
    research_one = env.write('testia-dosii.json', one)
    _, out, _ = env.cli('list_claims.py', [research_one])
    all_ = []
    for c in json.loads(out)['claims']:
        for s in c['sources']:
            all_.append({'path': c['path'], 'source': s['url'] if s['url'] != '' else s['label'], 'verdict': 'supported', 'reason': 'ok'})
    v = env.write('testia-dosii.verdicts.json', {'file': 'testia-dosii.json', 'verdicts': all_})
    env.cli('apply_validation.py', [research_one, v, '--out', env.validated])
    validated_one = read_json(os.path.join(env.validated, 'testia-dosii.json'))
    assert [validated_one['medical_uses'][0]['dosage'], validated_one['medical_uses'][0]['diseases']] \
        == ['1-3 g', one['medical_uses'][0]['diseases']], 'a dosage on one supporting source is kept'


# ---- review fixes ------------------------------------------------------------------------


def test_dose_whose_only_source_is_unsupported(env):
    """a dose whose only source is unsupported: the whole use goes, and the report says why."""
    bad = well_sourced(manjista_as('Testbaddose', 'Testia baddosii'))
    bad['medical_uses'][0]['dosage'] = '3-6 g'
    bad['medical_uses'][0]['sources'] = [{'url': 'https://pubmed.ncbi.nlm.nih.gov/9/', 'label': 'PubMed'}]
    bad['medical_uses'][0]['notes'][0]['sources'] = []
    _, r_bad, _ = env.apply_doc('testia-baddosii', bad,
                                verdicts_for(bad, {'medical_uses[0]': {'https://pubmed.ncbi.nlm.nih.gov/9/': 'unsupported'}}))
    assert [r_bad['medical_uses[0]']['outcome'], r_bad['medical_uses[0]']['reason']] == ['blanked', 'no supported source'], \
        'report gives the real reason: no supported source'


def test_name_unsupported_family_supported_and_ignored_verdicts(env):
    """the name unsupported but the family supported: no Drug sources, so no family either;
    ignored verdicts name what they were for."""
    fam = well_sourced(manjista_as('Testfam', 'Testia famii'))
    fam_key = drug_validation_source_key(fam['drug']['sources'][0])
    v_fam, r_fam, _ = env.apply_doc('testia-famii', fam, verdicts_for(fam, {'drug': {fam_key: 'unsupported'}}))
    assert identical(['', [], 'blanked', 'blanked'],
                     [v_fam['drug']['family'], v_fam['drug']['sources'], r_fam['drug']['outcome'], r_fam['drug.family']['outcome']]), \
        'without a supported source for the name, family and Drug sources are blanked'

    ign = verdicts_for(fam)
    ign.append({'path': 'natural_content[0]', 'source': 'https://not-cited.example/x', 'verdict': 'supported', 'reason': 'x'})
    ign.append({'source': 'https://pubmed.ncbi.nlm.nih.gov/1/', 'verdict': 'supported', 'reason': 'x'})
    _, _, r_ign = env.apply_doc('testia-famii', fam, ign)
    assert 'natural_content[0] @ https://not-cited.example/x' in r_ign['ignored_verdicts'] \
        and '(no path) @ https://pubmed.ncbi.nlm.nih.gov/1/' in r_ign['ignored_verdicts'], \
        'ignored verdicts list the path and the source they named\n' + json.dumps(r_ign['ignored_verdicts'])


# ---- retry pass: re-judge only unreachable or missing verdicts, later verdict files win ----------

def test_retry_pass(env):
    rt = well_sourced(manjista_as('Testretry', 'Testia retryii'))
    rt_file = env.write('testia-retryii.json', rt)
    first = verdicts_for(rt)
    desc_key = drug_validation_source_key(rt['description'][0]['sources'][0])
    for v in first:
        if v['path'] == 'description[0]':
            v['verdict'] = 'unreachable'                    # captcha on the first pass
    first = [v for v in first if v['path'] != 'natural_content[0].notes[0]']   # no verdict at all
    first_file = env.write('testia-retryii.verdicts.json', {'file': 'testia-retryii.json', 'verdicts': first})
    _, out, _ = env.cli('list_claims.py', [rt_file, '--retry', first_file])
    retry = json.loads(out)
    assert [c['path'] for c in retry['claims']] == ['description[0]', 'natural_content[0].notes[0]'], \
        'retry lists only claims with an unreachable or missing verdict'
    assert [[drug_validation_source_key(s) for s in retry['claims'][0]['sources']]] == [[desc_key]], \
        'retry lists only the sources to judge again'
    second = [
        {'path': 'description[0]', 'source': desc_key, 'verdict': 'supported', 'reason': 'read via Europe PMC'},
        {'path': 'natural_content[0].notes[0]', 'source': drug_validation_source_key(rt['natural_content'][0]['notes'][0]['sources'][0]),
         'verdict': 'supported', 'reason': 'ok'},
    ]
    second_file = env.write('testia-retryii.retry.json', {'file': 'testia-retryii.json', 'verdicts': second})
    env.cli('apply_validation.py', [rt_file, first_file, second_file, '--out', env.validated])
    v_rt = read_json(os.path.join(env.validated, 'testia-retryii.json'))
    r_rt = read_json(os.path.join(env.validated, 'testia-retryii.report.json'))
    assert len(v_rt['description']) == len(rt['description']), 'a later verdict file overrides an earlier one: the description stays'
    assert r_rt['summary']['blanked'] == 0, 'nothing is blanked once every source is judged supported'


# ---- the API library: the validator reads the local copy (ticket 12); a pharmacopoeia dose (ticket 15) ----

def api_doc():
    api = well_sourced(manjista_as('Testapi', 'Testia apii'))
    api['medical_uses'][0]['dosage'] = '3-6 g (powder)'
    api['medical_uses'][0]['sources'] = [api_source(122)]
    api['lab_values'][0]['sources'] = [api_source()]   # no page
    return api


def test_library_source_carries_its_local_copy(env):
    api = api_doc()
    api_file = env.write('testia-apii.json', api)
    _, out, _ = env.cli('list_claims.py', [api_file])
    api_claims = {c['path']: c for c in json.loads(out)['claims']}
    local = api_claims['medical_uses[0]']['sources'][0].get('local')
    assert isinstance(local, dict) and local['file'].replace('\\', '/').endswith('/api-part1-vol3.pdf') \
        and identical(local['page'], 122) and identical(local['monograph_pages'], [120, 124]), \
        'a library source carries its local copy\n' + json.dumps(local)
    assert isinstance(local, dict) and (re.match(r'^[A-Za-z]:[/\\]', local['file']) or local['file'][0] == '/'), \
        'the local file path is absolute\n' + json.dumps(local)
    assert identical([None, [120, 124]], [api_claims['lab_values[0]']['sources'][0]['local']['page'],
                                          api_claims['lab_values[0]']['sources'][0]['local']['monograph_pages']]), \
        'without a page, the monograph pages are given'
    # as PHP's !isset($x['sources'][0]['local']): also true when the row has no source
    nc_sources = api_claims['natural_content[0]']['sources']
    assert not nc_sources or 'local' not in nc_sources[0], \
        'a web source carries no local copy\n' + json.dumps(api_claims['natural_content[0]'])


def test_pharmacopoeia_dose_stands_on_one_source(env):
    api = api_doc()
    api_src = api_source(122)
    v_api, _, _ = env.apply_doc('testia-apii', api, verdicts_for(api))
    assert v_api['medical_uses'][0]['dosage'] == '3-6 g (powder)', 'a supported pharmacopoeia dose stays on one site'
    assert identical(v_api['medical_uses'][0]['sources'][0]['page'], 122), 'the page stays on the source'
    assert [v_api['lab_values'][0]['test_name'], v_api['lab_values'][0]['sources'][0]['library']] \
        == [api['lab_values'][0]['test_name'], 'api-1-3'], 'a lab value cited only to the library book survives when supported'
    api_plus = copy.deepcopy(api)
    pubmed = {'url': 'https://pubmed.ncbi.nlm.nih.gov/77/', 'label': 'J Test 2020, PMID 77'}
    api_plus['medical_uses'][0]['sources'].append(pubmed)
    v_api2, _, _ = env.apply_doc('testia-apii', api_plus,
                                 verdicts_for(api_plus, {'medical_uses[0]': {pubmed['url']: 'unsupported'}}))
    assert v_api2['medical_uses'][0]['dosage'] == '3-6 g (powder)', \
        'a dose stands on its pharmacopoeia source alone when the other source is unsupported'
    # decision record 0003, Medical uses (M6): the Evidence Level and the reference describe the first source; without
    # it the row goes, the later source never takes its place
    v_api3, r_api3, _ = env.apply_doc('testia-apii', api_plus,
                                      verdicts_for(api_plus, {'medical_uses[0]': {api_src['label']: 'unsupported'}}))
    assert len(v_api3['medical_uses']) == len(api_plus['medical_uses']) - 1, 'the use without its first source goes'
    assert 'Evidence Level' in r_api3['medical_uses[0]']['reason'], r_api3['medical_uses[0]']


# ---- research targets: a target emptied by validation gets a searched line (ticket 13) -----------

def test_target_emptied_by_validation_gets_a_searched_line(env):
    tg = well_sourced(manjista_as('Testtarget', 'Testia targetii'))
    override = {}
    for r, row in enumerate(tg['lab_values']):
        for s in row['sources']:
            override.setdefault('lab_values[%d]' % r, {})[drug_validation_source_key(s)] = 'unsupported'
        for i, note in enumerate(row['notes']):
            for s in note['sources']:
                override.setdefault('lab_values[%d].notes[%d]' % (r, i), {})[drug_validation_source_key(s)] = 'unsupported'
    v_tg, _, _ = env.apply_doc('testia-targetii', tg, verdicts_for(tg, override))
    assert v_tg['lab_values'] == [], 'every lab value blanked'
    lines = [s for s in v_tg['searched'] if s['section'] == 'lab_values']
    assert len(lines) == 1 and 'validation' in lines[0]['note'], \
        'the emptied target gets a searched line saying validation blanked it\n' + json.dumps(v_tg['searched'])
    assert len(v_tg['searched']) == len(tg['searched']) + 1, "the research file's own searched lines are kept"


# ---- ticket 19: pharmacovigilance and legal status on one supported source stay ----------

def test_medical_use_whose_first_source_is_rejected_is_blanked(env):
    """Decision record 0003, Medical uses (M6; before, ticket 20): the Evidence Level and the reference describe the
    first source; if validation drops that source, the row is blanked (a later source never takes its place), and the
    report says why."""
    doc = well_sourced(manjista_as('Testlab', 'Testia labelii'))
    labelled = {'url': 'https://pubmed.ncbi.nlm.nih.gov/81/', 'label': 'Trial 2020, PMID 81'}
    plain = {'url': 'https://pubmed.ncbi.nlm.nih.gov/82/', 'label': 'Another paper'}
    doc['medical_uses'][2]['sources'] = [labelled, plain]
    doc['medical_uses'][2]['notes'][0]['sources'] = []
    v, r, _ = env.apply_doc('testia-labelii', doc, verdicts_for(doc, {'medical_uses[2]': {labelled['url']: 'unsupported'}}))
    assert len(v['medical_uses']) == len(doc['medical_uses']) - 1, 'the row without its first source is blanked'
    assert r['medical_uses[2]']['outcome'] == 'blanked' and 'Evidence Level' in r['medical_uses[2]']['reason'], \
        'the report says the Evidence Level lost its source\n' + json.dumps(r['medical_uses[2]'])
    v2, _, _ = env.apply_doc('testia-labelii', doc, verdicts_for(doc))
    assert v2['medical_uses'][2]['sources'][0]['label'] == 'Trial 2020, PMID 81', 'a supported first source stays first'


def test_pharmacovigilance_and_legal_status_on_one_source_stay(env):
    one = well_sourced(manjista_as('Testart', 'Testia artii'))
    one['pharmacovigilance'][0]['sources'] = [{'url': 'https://pubmed.ncbi.nlm.nih.gov/20/', 'label': 'PubMed abstract'}]
    one['pharmacovigilance'][0]['notes'][0]['sources'] = []
    one['legal_status'][0]['sources'] = [{'url': 'https://www.iucnredlist.org/search?query=Testia', 'label': 'IUCN search'}]
    one['legal_status'][0]['notes'][0]['sources'] = []
    one['legal_status'][0]['legal_status'] = 'Not yet assessed'
    one['legal_status'][0]['authority'] = 'IUCN'
    v_one, r_one, _ = env.apply_doc('testia-artii', one, verdicts_for(one))
    assert len(v_one['pharmacovigilance']) == len(one['pharmacovigilance']), 'a pharmacovigilance row on one paper is kept'
    assert v_one['legal_status'][0]['legal_status'] == 'Not yet assessed', '"not yet assessed" on the IUCN search page is kept'
    assert r_one['pharmacovigilance[0]']['outcome'] == 'kept', 'and the report says kept'


# ---- a note whose own sources are all rejected is blanked, even when its row is supported ----------

def test_note_whose_own_sources_are_all_rejected_is_blanked(env):
    cn = well_sourced(manjista_as('Testcontra', 'Testia contraii'))
    cn['clinical_pharmacology'] = [{'heading': 'Trial', 'evidence': 'evidence-based',
                                    'sources': [{'url': 'https://pubmed.ncbi.nlm.nih.gov/501/', 'label': 'PubMed'}],
                                    'notes': [{'heading': 'Design', 'html': '<p>No adverse events were reported.</p>', 'photo': '',
                                               'photo_tag': '', 'evidence': 'evidence-based',
                                               'sources': [{'url': 'https://pubmed.ncbi.nlm.nih.gov/501/', 'label': 'PubMed'}]}]}]
    cn['natural_content'][0]['notes'][0]['sources'] = [{'url': 'https://pubmed.ncbi.nlm.nih.gov/502/', 'label': 'PubMed'}]
    cn['natural_content'][0]['sources'] = [{'url': 'https://pubmed.ncbi.nlm.nih.gov/503/', 'label': 'PubMed'}]   # the row's own claim is supported
    cn_override = {
        'clinical_pharmacology[0].notes[0]': {'https://pubmed.ncbi.nlm.nih.gov/501/': 'unsupported'},   # the text contradicts the paper
        'natural_content[0].notes[0]': {'https://pubmed.ncbi.nlm.nih.gov/502/': 'unsupported'},
    }
    v_cn, r_cn, _ = env.apply_doc('testia-contraii', cn, verdicts_for(cn, cn_override))
    assert v_cn['clinical_pharmacology'] == [], 'a trial row whose only note is contradicted is blanked (its content is the note)'
    assert r_cn['clinical_pharmacology[0].notes[0]']['outcome'] == 'blanked', 'report: the contradicted note is blanked'
    assert [v_cn['natural_content'][0]['phyto_chemical'], strip_tags(v_cn['natural_content'][0]['notes'][0]['html'])] \
        == [cn['natural_content'][0]['phyto_chemical'], ''], 'a row with its own fields keeps them, but the contradicted note text goes'


# ---- a name's halves may come from two sources; every one of them must hold (ticket 22) ---------------

def test_name_with_a_rejected_source_is_blanked(env):
    """ticket 22: "<Latin> - <native script>" may cite one name source per half (the API for "Musta", Wikidata for
    "मुस्ता"); a rejected source leaves a half unchecked, so the name goes (not just that source)."""
    doc = well_sourced(manjista_as('Testname', 'Testia nameii'))
    latin = {'url': '', 'label': 'Ayurvedic Pharmacopoeia of India, Part I, Vol. III, p. 120', 'page': 120, 'library': 'api-1-3'}
    script = {'url': 'https://www.wikidata.org/wiki/Q7', 'label': 'Wikidata'}
    doc['names']['2'] = [{'value': 'Musta - मुस्ता', 'sources': [latin, script]}]
    v, r, _ = env.apply_doc('testia-nameii', doc, verdicts_for(doc))
    assert len(v['names']['2'][0]['sources']) == 2, 'both halves supported: the name keeps both sources'
    v, r, _ = env.apply_doc('testia-nameii', doc, verdicts_for(doc, {'names.2[0]': {script['url']: 'unsupported'}}))
    assert v['names']['2'] == [], 'one half unsupported: the name is blanked\n' + json.dumps(v['names']['2'], ensure_ascii=False)
    assert r['names.2[0]']['outcome'] == 'blanked' and 'not every source' in r['names.2[0]']['reason'], \
        'the report says why\n' + json.dumps(r['names.2[0]'], ensure_ascii=False)


def test_apply_validation_writes_not_stated_only_where_the_read_source_states_none(env):
    """Decision record 0002, E15.2: an empty Severity or Advice cell becomes "Not stated" when the verdict says the page
    it read states none; the report and the summary line name the cells."""
    doc = well_sourced(manjista_as('Testval', 'Testia validii'))
    source = {'url': 'https://www.mskcc.org/cancer-care/integrative-medicine/herbs/testia', 'label': 'MSKCC About Herbs'}
    doc['pharmacovigilance'] = [
        {'index': 0, 'heading': '', 'sub_heading': 'Anaphylaxis', 'phytochemical': 'Whole drug', 'severity': '',
         'evidence': 'evidence-based', 'sources': [dict(source)], 'notes': []},
        {'index': 3, 'heading': '', 'sub_heading': 'Almond allergy', 'phytochemical': 'Whole drug', 'severity': 'Severe',
         'advice': '', 'evidence': 'evidence-based', 'sources': [dict(source)], 'notes': []}]
    verdicts = verdicts_for(doc)
    for v in verdicts:
        if v['path'] == 'pharmacovigilance[0]':
            v['not_stated'] = ['severity']
    r = env.write('testia-validii.json', doc)
    vf = env.write('testia-validii.verdicts.json', {'file': 'testia-validii.json', 'verdicts': verdicts})
    code, out, err = env.cli('apply_validation.py', [r, vf, '--out', env.validated])
    assert code == 0, out + err
    validated = read_json(os.path.join(env.validated, 'testia-validii.json'))
    assert [(row['severity'], row.get('advice')) for row in validated['pharmacovigilance']] == [
        ('Not stated', None), ('Severe', '')]
    report = read_json(os.path.join(env.validated, 'testia-validii.report.json'))
    assert report['summary']['not_stated'] == 1
    assert 'Not stated (the source was read and states none): pharmacovigilance[0].severity' in out, out
