"""End-to-end tests for tools/ai/research_cost.py: the Research cost of each Drug, read from Claude Code's
workflow transcripts (built here in a temporary folder, in Claude Code's real layout) and kept in a CSV.
No database, no web, no Claude calls. Spec: .scratch/cost-tracking/spec.md
"""
import csv
import json
import os
import subprocess
import sys

import pytest

DEMO = os.path.dirname(os.path.dirname(os.path.dirname(os.path.dirname(os.path.abspath(__file__)))))
SCRIPT = os.path.join(DEMO, 'tools', 'ai', 'research_cost.py')

OPUS = 'claude-opus-5-5'
SONNET = 'claude-sonnet-5-5'

# Round numbers so the expected rupees can be worked out by hand: 1 USD = Rs 80.
PRICES = {
    'checked': '2026-12-14',
    'inr_per_usd': 80,
    'usd_per_web_search': 0.01,
    'models': {
        OPUS: {'input': 4, 'cache_write_5m': 5, 'cache_write_1h': 8, 'cache_read': 0.2, 'output': 20},
        SONNET: {'input': 2, 'cache_write_5m': 2.5, 'cache_write_1h': 4, 'cache_read': 0.1, 'output': 10},
    },
}


def reply(msg_id, model=OPUS, input=0, cw5m=0, cw1h=0, read=0, output=0, tools=(), blocks=1):
    """One reply of Claude. Claude Code writes it as one line per content block, each with the same usage."""
    return {'id': msg_id, 'model': model, 'usage': {
        'input_tokens': input, 'cache_creation_input_tokens': cw5m + cw1h, 'cache_read_input_tokens': read,
        'output_tokens': output, 'server_tool_use': {'web_search_requests': 0, 'web_fetch_requests': 0},
        'cache_creation': {'ephemeral_5m_input_tokens': cw5m, 'ephemeral_1h_input_tokens': cw1h}},
        'tools': list(tools), 'blocks': blocks}


class Run:
    """One Research run in a fake Claude Code project folder: its journal, agent transcripts and metadata."""

    def __init__(self, project, session, run_id, drugs, status):
        self.run_id = run_id
        self.workflows = os.path.join(project, session, 'workflows')
        self.dir = os.path.join(project, session, 'subagents', 'workflows', run_id)
        os.makedirs(self.dir)
        self.journal = [{'type': 'launched'}]
        self.n = 0
        self.add_agent('plan', [reply('msg_plan_' + run_id, output=1000)], result={'drugs': [
            {'task': '%s | %s' % (common, scientific), 'slug': scientific.lower().replace(' ', '-'), 'next': 'research'}
            for common, scientific in drugs]})
        if status is not None:
            self.end(status)

    def end(self, status):
        """Claude Code's record of the whole run, with its status (written when the run ends)."""
        os.makedirs(self.workflows, exist_ok=True)
        with open(os.path.join(self.workflows, self.run_id + '.json'), 'w', encoding='utf-8') as f:
            json.dump({'runId': self.run_id, 'workflowName': 'research-drugs', 'status': status}, f)

    def step(self, label, *replies, **kw):
        return self.add_agent(label, list(replies), **kw)

    def add_agent(self, label, replies, agent_type='workflow-subagent', result=True, when='2026-12-13T06:30:00.000Z'):
        self.n += 1
        agent_id = 'a%016x' % (abs(hash((self.run_id, self.n))) % (16 ** 16))
        self.journal.append({'type': 'started', 'key': 'k%d' % self.n, 'agentId': agent_id, 'label': label})
        if result:
            self.journal.append({'type': 'result', 'key': 'k%d' % self.n, 'agentId': agent_id,
                                 'result': result if result is not True else {'ok': True}})
        lines = [{'type': 'user', 'timestamp': when, 'agentId': agent_id, 'message': {'role': 'user', 'content': 'go'}}]
        for r in replies:
            content = [{'type': 'text', 'text': 'x'}] * max(r['blocks'] - len(r['tools']), 0)
            content += [{'type': 'tool_use', 'id': 'toolu_%s_%d' % (r['id'], i), 'name': name, 'input': {}}
                        for i, name in enumerate(r['tools'])]
            for block in content:
                lines.append({'type': 'assistant', 'timestamp': when, 'agentId': agent_id, 'message': {
                    'id': r['id'], 'model': r['model'], 'role': 'assistant', 'type': 'message',
                    'content': [block], 'usage': r['usage']}})
        with open(os.path.join(self.dir, 'agent-%s.jsonl' % agent_id), 'w', encoding='utf-8') as f:
            f.write(''.join(json.dumps(line) + '\n' for line in lines))
        with open(os.path.join(self.dir, 'agent-%s.meta.json' % agent_id), 'w', encoding='utf-8') as f:
            json.dump({'agentType': agent_type, 'description': label, 'inWorkflowRun': True}, f)
        with open(os.path.join(self.dir, 'journal.jsonl'), 'w', encoding='utf-8') as f:
            f.write(''.join(json.dumps(e) + '\n' for e in self.journal))
        return agent_id


@pytest.fixture
def env(tmp_path):
    root = str(tmp_path)
    project = os.path.join(root, 'projects', 'demo')
    os.makedirs(project)
    os.makedirs(os.path.join(root, 'import-reports'))
    with open(os.path.join(root, 'prices.json'), 'w', encoding='utf-8') as f:
        json.dump(PRICES, f)

    class Env:
        def run(self, run_id, drugs=(('Almond', 'Prunus dulcis'),), status='completed', session='s1'):
            return Run(project, session, run_id, drugs, status)

        def import_report(self, name, text):
            with open(os.path.join(root, 'import-reports', name), 'w', encoding='utf-8') as f:
                f.write(text)

        def prices(self, prices):
            with open(os.path.join(root, 'prices.json'), 'w', encoding='utf-8') as f:
                json.dump(prices, f)

        def report(self, *extra):
            """Run the command: (exit code, stdout, stderr, CSV rows)."""
            p = subprocess.run([sys.executable, SCRIPT, '--transcripts', project,
                                '--prices', os.path.join(root, 'prices.json'),
                                '--csv', os.path.join(root, 'cost.csv'),
                                '--import-reports', os.path.join(root, 'import-reports'),
                                '--since', '2026-01-01'] + list(extra),
                               cwd=DEMO, capture_output=True, text=True, encoding='utf-8')
            rows = []
            if os.path.isfile(os.path.join(root, 'cost.csv')):
                with open(os.path.join(root, 'cost.csv'), encoding='utf-8', newline='') as f:
                    rows = list(csv.DictReader(f))
            return p.returncode, p.stdout, p.stderr, rows
    return Env()


def test_one_step_is_recorded_with_its_tokens_and_rupees(env):
    run = env.run('wf_1')
    agent = run.step('research prunus-dulcis', reply('msg_1', input=1_000_000, output=100_000),
                     agent_type='drug-researcher')
    code, out, err, rows = env.report()
    assert code == 0, err
    assert len(rows) == 1
    row = rows[0]
    assert (row['run'], row['agent_id'], row['slug'], row['drug'], row['step']) == \
        ('wf_1', agent, 'prunus-dulcis', 'Almond', 'research')
    assert (row['agent_type'], row['model'], row['date']) == ('drug-researcher', OPUS, '2026-12-13')
    assert (row['input'], row['output']) == ('1000000', '100000')
    # $4 input + $2 output = $6 = Rs 480
    assert row['inr'] == '480.00'
    assert 'Almond (prunus-dulcis): 1,100,000 tokens, Rs 480\n' in out
    assert 'not what your plan costs' in out and 'no GST' in out
    step_line = next(line for line in out.splitlines() if ' research ' in line)
    assert step_line.split() == ['2026-12-13', 'wf_1', 'research', 'drug-researcher', OPUS,
                                 '1,000,000', '0', '0', '100,000', '0', '0', '480']


def test_a_reply_written_on_several_lines_is_counted_once(env):
    run = env.run('wf_1')
    # Claude Code writes one line per content block, each with the whole reply's usage
    run.step('validate prunus-dulcis', reply('msg_1', model=SONNET, input=10, read=1000, output=300, blocks=3),
             reply('msg_2', model=SONNET, input=5, read=2000, output=100, blocks=2))
    code, out, err, rows = env.report()
    assert code == 0, err
    assert [(r['input'], r['cache_read'], r['output']) for r in rows] == [('15', '3000', '400')]


def test_cache_writes_are_priced_apart_and_web_searches_are_charged(env):
    run = env.run('wf_1')
    run.step('research prunus-dulcis',
             reply('msg_1', cw5m=1_000_000, cw1h=1_000_000, read=1_000_000,
                   tools=['WebSearch', 'WebFetch', 'WebFetch', 'Read']),
             reply('msg_2', tools=['WebSearch', 'WebFetch']))
    code, out, err, rows = env.report()
    assert code == 0, err
    row = rows[0]
    assert (row['cache_write_5m'], row['cache_write_1h'], row['cache_read']) == ('1000000', '1000000', '1000000')
    assert (row['web_searches'], row['web_fetches']) == ('2', '3')
    # $5 (5-minute writes) + $8 (1-hour writes) + $0.20 (reads) + 2 searches x $0.01 = $13.22 = Rs 1,057.60
    assert row['inr'] == '1057.60'


def test_steps_are_matched_by_label_and_the_plan_and_other_agents_are_left_out(env):
    run = env.run('wf_1', drugs=(('Almond', 'Prunus dulcis'), ('Liquorice', 'Glycyrrhiza glabra')))
    run.step('gate prunus-dulcis (after fix) (after usage limit)', reply('msg_1', output=10))
    run.step('library lookups glycyrrhiza-glabra', reply('msg_2', output=20))
    run.step('second look glycyrrhiza-glabra', reply('msg_3', output=30))
    run.step('cost', reply('msg_4', output=40))
    run.step('research withania-somnifera', reply('msg_5', output=50))  # not a Drug of this run
    run.step('summary of the run', reply('msg_6', output=60))
    code, out, err, rows = env.report()
    assert code == 0, err
    assert [(r['slug'], r['drug'], r['step'], r['label'], r['output']) for r in rows] == [
        ('prunus-dulcis', 'Almond', 'gate', 'gate prunus-dulcis (after fix) (after usage limit)', '10'),
        ('glycyrrhiza-glabra', 'Liquorice', 'library lookups', 'library lookups glycyrrhiza-glabra', '20'),
        ('glycyrrhiza-glabra', 'Liquorice', 'second look', 'second look glycyrrhiza-glabra', '30'),
    ]


def test_running_the_report_twice_adds_no_lines_and_says_what_it_read(env):
    run = env.run('wf_1')
    run.step('research prunus-dulcis', reply('msg_1', output=10))
    run.step('gate prunus-dulcis', reply('msg_2', output=10))
    code, out, err, rows = env.report()
    assert code == 0, err
    assert len(rows) == 2
    assert 'Read 1 Research run: wf_1' in out
    assert 'Added 2 lines' in out
    code, out, err, rows = env.report()
    assert code == 0, err
    assert len(rows) == 2
    assert 'Added 0 lines' in out


def test_a_drug_in_two_research_runs_adds_up_on_one_total_with_its_site_drug_id(env):
    env.run('wf_1', session='s1').step('research prunus-dulcis', reply('msg_1', input=1_000_000))  # $4
    env.run('wf_2', session='s2').step('validate prunus-dulcis',
                                       reply('msg_2', model=SONNET, output=100_000))  # $1
    env.run('wf_3', session='s2', drugs=(('Liquorice', 'Glycyrrhiza glabra'),)).step(
        'research glycyrrhiza-glabra', reply('msg_3', output=50_000))  # $1
    env.import_report('almond.txt', 'Batch 81\n\nimported (1)\n'
                      '  Almond (Prunus dulcis) [Drug 155]  prunus-dulcis.json\n\nfilled (0)\n')
    code, out, err, rows = env.report()
    assert code == 0, err
    assert len(rows) == 3
    assert 'Almond (prunus-dulcis), Drug 155: 1,100,000 tokens, Rs 400\n' in out
    assert 'Liquorice (glycyrrhiza-glabra): 50,000 tokens, Rs 80\n' in out


def test_a_model_missing_from_the_price_file_gets_tokens_no_rupees_and_a_warning(env):
    run = env.run('wf_1')
    run.step('research prunus-dulcis', reply('msg_1', model='claude-opus-6', input=500, output=500))
    run.step('gate prunus-dulcis', reply('msg_2', input=1_000_000))  # $4 = Rs 320
    code, out, err, rows = env.report()
    assert code == 0, err
    assert [(r['model'], r['input'], r['output'], r['inr']) for r in rows] == [
        ('claude-opus-6', '500', '500', ''), (OPUS, '1000000', '0', '320.00')]
    assert 'claude-opus-6' in err
    assert 'Almond (prunus-dulcis): 1,001,000 tokens, Rs 320' in out


def test_a_step_without_a_result_is_recorded_only_once_its_run_has_ended(env):
    run = env.run('wf_1', status=None)  # still running
    run.step('research prunus-dulcis', reply('msg_1', output=10))
    run.step('gate prunus-dulcis', reply('msg_2', output=20), result=None)  # still working
    code, out, err, rows = env.report()
    assert code == 0, err
    assert [r['step'] for r in rows] == ['research']
    # the run was stopped (e.g. by the usage limit): the Step's usage was spent all the same
    run.end('killed')
    code, out, err, rows = env.report()
    assert code == 0, err
    assert [(r['step'], r['output']) for r in rows] == [('research', '10'), ('gate', '20')]


def test_steps_before_the_start_date_are_left_out(env):
    env.run('wf_old', session='s1', drugs=(('Musta', 'Cyperus rotundus'),)).step(
        'research cyperus-rotundus', reply('msg_1', output=10), when='2026-11-30T10:00:00.000Z')
    env.run('wf_new', session='s2').step(
        'research prunus-dulcis', reply('msg_2', output=10), when='2026-12-13T10:00:00.000Z')
    code, out, err, rows = env.report('--since', '2026-12-07')
    assert code == 0, err
    assert [(r['run'], r['slug']) for r in rows] == [('wf_new', 'prunus-dulcis')]
    assert 'Musta' not in out


def test_the_table_shows_each_steps_suffix(env):
    env.run('wf_1').step('gate prunus-dulcis (after fix)', reply('msg_1', output=10))
    code, out, err, rows = env.report()
    assert code == 0, err
    assert rows[0]['step'] == 'gate'
    assert ' gate (after fix) ' in out
