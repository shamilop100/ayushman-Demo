"""End-to-end tests for tools/ai/batch_plan.py: what each Drug of a list still needs, from the files
already written (so a stopped batch resumes). No database, no web. Port of tests/ai/test_batch_plan.php.
"""
import json
import os
import subprocess
import sys
import time

import pytest

DEMO = os.path.dirname(os.path.dirname(os.path.dirname(os.path.dirname(os.path.abspath(__file__)))))
SCRIPT = os.path.join(DEMO, 'tools', 'ai', 'batch_plan.py')

GOOD = [
    '# review Drugs',
    'Manjista | Rubia cordifolia',
    '',
    'Musta | Cyperus rotundus',
    'Nirgundi | Vitex negundo',
    'Ashwagandha | Withania somnifera (L.) Dunal',
    'Amalaki|Phyllanthus emblica',
]


@pytest.fixture
def root(tmp_path):
    root = str(tmp_path).replace('\\', '/')
    for d in ('research', 'claims', 'verdicts', 'validated'):
        os.mkdir(os.path.join(root, d))

    def put(rel, content='{}'):
        with open(os.path.join(root, rel), 'w', encoding='utf-8') as f:
            f.write(content)
    put('research/vitex-negundo.json')
    put('verdicts/vitex-negundo.retry.json')  # left over, but there are no first-pass verdicts
    put('research/cyperus-rotundus.json')
    put('verdicts/cyperus-rotundus.json')
    put('research/withania-somnifera.json')
    put('verdicts/withania-somnifera.json')
    put('validated/withania-somnifera.json')
    put('validated/withania-somnifera.report.json', json.dumps({'summary': {'claims': 84, 'kept': 64, 'blanked': 20}}))
    put('verdicts/phyllanthus-emblica.json')  # verdicts without a research file
    sections = {'description': 'empty', 'parts_used': 'empty', 'natural_content': 'filled'}
    put('state.json', json.dumps({'drugs': [
        {'id': 2, 'drug_name': 'Ashwagandha', 'scientific_name': 'Withania somnifera',
         'names': {'0': 'empty', '1': 'filled', '2': 'filled'}, 'sections': sections},
        {'id': 1, 'drug_name': 'Manjista', 'scientific_name': 'Rubia cordifolia',
         'names': {'0': 'filled', '1': 'filled', '2': 'empty'}, 'sections': dict(sections, pharmacodynamics='filled'),
         'filled_headings': {'pharmacodynamics': [0, 3]}},
    ]}))
    return root


def plan(root, lines):
    """Write the list file and run the plan: (exit code, decoded plan, stderr + stdout)."""
    with open(os.path.join(root, 'list.txt'), 'w', encoding='utf-8', newline='') as f:
        f.write('\n'.join(lines) + '\n')
    p = subprocess.run([sys.executable, SCRIPT, root + '/list.txt', '--out-root', root, '--state', root + '/state.json'],
                       cwd=DEMO, capture_output=True, text=True, encoding='utf-8')
    try:
        decoded = json.loads(p.stdout)
    except ValueError:
        decoded = None
    return p.returncode, decoded, p.stderr + p.stdout


def test_a_list_with_a_bad_line_fails_and_names_the_line(root):
    code, _, err = plan(root, GOOD + ['no separator here'])
    assert code == 1
    assert 'line 8' in err


def test_the_same_drug_twice_fails_and_names_the_duplicate(root):
    code, _, err = plan(root, GOOD + ['Amla | Phyllanthus emblica L.'])
    assert code == 1
    assert 'phyllanthus-emblica' in err


def test_a_good_list(root):
    code, p, err = plan(root, GOOD)
    assert code == 0, err
    assert isinstance(p, dict) and 'drugs' in p, err
    by = {d['slug']: d for d in p['drugs']}
    assert [d['slug'] for d in p['drugs']] == ['rubia-cordifolia', 'cyperus-rotundus', 'vitex-negundo',
                                               'withania-somnifera', 'phyllanthus-emblica']
    assert {d['slug']: d['next'] for d in p['drugs']} == {
        'rubia-cordifolia': 'research', 'cyperus-rotundus': 'apply', 'vitex-negundo': 'validate',
        'withania-somnifera': 'done', 'phyllanthus-emblica': 'research'}
    assert by['rubia-cordifolia']['task'] == 'Manjista | Rubia cordifolia'
    assert by['rubia-cordifolia']['existing'] == {
        'id': 1, 'drug_name': 'Manjista', 'empty_sections': ['description', 'parts_used'], 'empty_languages': ['2'],
        'empty_headings': {'pharmacodynamics': [1, 2, 4, 5, 6, 7, 8, 9, 10, 11, 12, 13]},
        # decision record 0002 (E2, E4): an older state entry has no admin keys
        'admin_keys': [], 'admin_names': [], 'admin_phyto_count': 0}
    # decision record 0002, E8: no reference page in ai_research/reference/ for this test list
    assert by['phyllanthus-emblica']['reference'] is None
    # a state entry without filled_headings (older export) lists no empty headings
    assert by['withania-somnifera']['existing']['empty_headings'] == []
    assert by['phyllanthus-emblica']['existing'] is None
    assert by['phyllanthus-emblica']['paths'] == {
        'research': root + '/research/phyllanthus-emblica.json',
        'claims': root + '/claims/phyllanthus-emblica.json',
        'verdicts': root + '/verdicts/phyllanthus-emblica.json',
        'validated': root + '/validated/phyllanthus-emblica.json',
        'claims_retry': root + '/claims/phyllanthus-emblica.retry.json',
        'verdicts_retry': root + '/verdicts/phyllanthus-emblica.retry.json',
        # decision record 0002: the second look (E5) and the Admin check (E11)
        'claims_recheck': root + '/claims/phyllanthus-emblica.recheck.json',
        'verdicts_recheck': root + '/verdicts/phyllanthus-emblica.recheck.json',
        'admin_claims': root + '/claims/phyllanthus-emblica.admin.json',
        'admin_verdicts': root + '/verdicts/phyllanthus-emblica.admin.json',
        'admin_actions': root + '/validated/phyllanthus-emblica.admin.json'}
    assert by['phyllanthus-emblica']['recheck_done'] is False
    assert by['phyllanthus-emblica']['admin_done'] is True, 'a new Drug has no Admin check'
    assert by['rubia-cordifolia']['admin_done'] is False, 'an existing Drug needs its Admin check'
    assert p['summary'] == {'done': 1, 'apply': 1, 'validate': 1, 'research': 2}
    # a validated Drug carries its report summary (for the batch summary)
    assert by['withania-somnifera']['report'] == {'claims': 84, 'kept': 64, 'blanked': 20}
    assert by['cyperus-rotundus']['report'] is None


def test_the_retry_pass(root):
    _, p, _ = plan(root, GOOD)
    by = {d['slug']: d for d in p['drugs']}
    assert by['cyperus-rotundus']['retry_done'] is False
    assert by['vitex-negundo']['retry_done'] is False  # a retry file without first-pass verdicts does not count
    now = time.time()
    os.utime(root + '/verdicts/cyperus-rotundus.json', (now - 100, now - 100))
    with open(root + '/verdicts/cyperus-rotundus.retry.json', 'w') as f:
        f.write('{}')
    os.utime(root + '/verdicts/cyperus-rotundus.retry.json', (now, now))
    _, p, _ = plan(root, GOOD)
    assert p['drugs'][1]['retry_done'] is True  # a retry pass newer than the verdicts counts as done
    os.utime(root + '/verdicts/cyperus-rotundus.json', (now + 100, now + 100))
    _, p, _ = plan(root, GOOD)
    assert p['drugs'][1]['retry_done'] is False  # a retry pass older than redone verdicts is stale
