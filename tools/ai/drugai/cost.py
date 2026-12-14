"""Research cost of each Drug: the Claude usage of the labelled Steps of /research-drugs runs, read from
Claude Code's workflow transcripts and kept in a CSV (spec: .scratch/cost-tracking/spec.md, terms: GLOSSARY.md).

Claude Code keeps, per Research run, under <project folder>/<session>/subagents/workflows/<run id>/:
  journal.jsonl              a "started" line per agent (agentId, label), a "result" line when it ends;
                             the "plan" agent's result lists the run's Drugs ({"task": "Almond | Prunus dulcis", "slug"})
  agent-<id>.jsonl           the agent's transcript: one line per content block of each reply, usage on each
  agent-<id>.meta.json       its agentType
"""
import csv
import glob
import json
import os
import re

COLUMNS = ['date', 'run', 'agent_id', 'slug', 'drug', 'step', 'label', 'agent_type', 'model',
           'input', 'cache_write_5m', 'cache_write_1h', 'cache_read', 'output', 'web_searches', 'web_fetches',
           'inr', 'inr_per_usd', 'prices_checked']
TOKENS = ['input', 'cache_write_5m', 'cache_write_1h', 'cache_read', 'output']


def _jsonl(path):
    out = []
    with open(path, encoding='utf-8') as f:
        for line in f:
            line = line.strip()
            if line:
                try:
                    out.append(json.loads(line))
                except ValueError:
                    pass
    return out


def _read_json(path):
    try:
        with open(path, encoding='utf-8') as f:
            return json.load(f)
    except (OSError, ValueError):
        return None


def _run_drugs(journal):
    """{slug: common name} from the plan agent's result."""
    plan_ids = {e.get('agentId') for e in journal if e.get('type') == 'started' and e.get('label') == 'plan'}
    for e in journal:
        if e.get('type') == 'result' and e.get('agentId') in plan_ids and isinstance(e.get('result'), dict):
            drugs = {}
            for d in e['result'].get('drugs') or []:
                if isinstance(d, dict) and d.get('slug'):
                    drugs[d['slug']] = (d.get('task') or '').split('|')[0].strip()
            return drugs
    return {}


def _match(label, drugs):
    """(step, slug) when the label is "<step> <slug>" with optional " (...)" suffixes, else None."""
    for slug in drugs:
        m = re.match(r'^(.+) %s((?: \([^)]*\))*)$' % re.escape(slug), label)
        if m:
            return m.group(1), slug
    return None


def _usage(transcript):
    """Tokens per model, searches, fetches and the first date of one agent transcript."""
    by_model = {}
    date = ''
    replies = {}  # message id -> message: Claude Code repeats a reply's usage on each of its lines
    tool_calls = {}  # tool_use id -> tool name
    for line in _jsonl(transcript):
        if not date and line.get('timestamp'):
            date = line['timestamp'][:10]
        msg = line.get('message') or {}
        if line.get('type') == 'assistant' and msg.get('id'):
            replies[msg['id']] = msg
            for block in msg.get('content') or []:
                if isinstance(block, dict) and block.get('type') == 'tool_use':
                    tool_calls[block.get('id')] = block.get('name')
    # Claude Code's WebSearch and WebFetch are tool calls; the API's own web tools show in server_tool_use
    searches = sum(1 for name in tool_calls.values() if name == 'WebSearch')
    fetches = sum(1 for name in tool_calls.values() if name == 'WebFetch')
    for msg in replies.values():
        model = msg.get('model') or ''
        if model == '<synthetic>':  # Claude Code's own notices (e.g. a usage limit): no API call
            continue
        u = msg.get('usage') or {}
        server = u.get('server_tool_use') or {}
        searches += server.get('web_search_requests') or 0
        fetches += server.get('web_fetch_requests') or 0
        split = u.get('cache_creation')
        t = by_model.setdefault(model, dict.fromkeys(TOKENS, 0))
        t['input'] += u.get('input_tokens') or 0
        if isinstance(split, dict):
            t['cache_write_5m'] += split.get('ephemeral_5m_input_tokens') or 0
            t['cache_write_1h'] += split.get('ephemeral_1h_input_tokens') or 0
        else:  # no split given: priced as 5-minute writes, the default
            t['cache_write_5m'] += u.get('cache_creation_input_tokens') or 0
        t['cache_read'] += u.get('cache_read_input_tokens') or 0
        t['output'] += u.get('output_tokens') or 0
    return by_model, searches, fetches, date


def steps(transcripts):
    """Every Step of every Research run under the project folder, as CSV rows without the rupee columns
    (plus "by_model", the tokens per model, for pricing)."""
    rows = []
    for journal_path in sorted(glob.glob(os.path.join(transcripts, '*', 'subagents', 'workflows', '*', 'journal.jsonl'))):
        run_dir = os.path.dirname(journal_path)
        run_id = os.path.basename(run_dir)
        journal = _jsonl(journal_path)
        drugs = _run_drugs(journal)
        if not drugs:  # not a Research run, or stopped before its plan
            continue
        # Claude Code writes <session>/workflows/<run id>.json with the run's status when the run ends
        record = _read_json(os.path.join(os.path.dirname(os.path.dirname(os.path.dirname(run_dir))),
                                         'workflows', run_id + '.json')) or {}
        ended = record.get('status') not in (None, 'running')
        finished = {e.get('agentId') for e in journal if e.get('type') == 'result'}
        for e in journal:
            if e.get('type') != 'started':
                continue
            matched = _match(e.get('label') or '', drugs)
            if not matched:
                continue
            step, slug = matched
            agent_id = e['agentId']
            if agent_id not in finished and not ended:  # still working: recorded on a later report
                continue
            transcript = os.path.join(run_dir, 'agent-%s.jsonl' % agent_id)
            if not os.path.isfile(transcript):
                continue
            by_model, searches, fetches, date = _usage(transcript)
            meta = _read_json(os.path.join(run_dir, 'agent-%s.meta.json' % agent_id)) or {}
            row = {'date': date, 'run': run_id, 'agent_id': agent_id, 'slug': slug, 'drug': drugs[slug],
                   'step': step, 'label': e['label'], 'agent_type': meta.get('agentType') or '',
                   'model': '+'.join(by_model), 'web_searches': searches, 'web_fetches': fetches,
                   'by_model': by_model}
            for k in TOKENS:
                row[k] = sum(t[k] for t in by_model.values())
            rows.append(row)
    return rows


def new_rows(rows, recorded):
    """The rows not in the CSV yet: one per Step per Research run, keyed by run id + agent id."""
    seen = {(r['run'], r['agent_id']) for r in recorded}
    return [r for r in rows if (r['run'], r['agent_id']) not in seen]


def price(row, prices):
    """The row with its rupees and the rate it used, and the models that have no price (rupees left blank)."""
    row = dict(row)
    missing = [m for m in row['by_model'] if m not in prices['models']]
    if missing:
        row['inr'] = ''
    else:
        usd = row['web_searches'] * prices['usd_per_web_search']
        for model, t in row['by_model'].items():
            usd += sum(t[k] * prices['models'][model][k] for k in TOKENS) / 1e6
        row['inr'] = '%.2f' % (usd * prices['inr_per_usd'])
    row['inr_per_usd'] = prices['inr_per_usd']
    row['prices_checked'] = prices['checked']
    return row, missing


def read_csv(path):
    if not os.path.isfile(path):
        return []
    with open(path, encoding='utf-8', newline='') as f:
        return list(csv.DictReader(f))


def append_csv(path, rows):
    new = not os.path.isfile(path)
    with open(path, 'a', encoding='utf-8', newline='') as f:
        w = csv.DictWriter(f, fieldnames=COLUMNS, lineterminator='\n')
        if new:
            w.writeheader()
        for row in rows:
            w.writerow({k: row.get(k, '') for k in COLUMNS})


def drug_ids(folder):
    """{slug: site Drug id} from the import reports ("  Almond (Prunus dulcis) [Drug 155]  prunus-dulcis.json");
    when a slug is in several reports, the highest batch number wins."""
    found = {}
    for path in glob.glob(os.path.join(folder, '*.txt')):
        try:
            with open(path, encoding='utf-8') as f:
                text = f.read()
        except (OSError, UnicodeDecodeError):
            continue
        batch = re.match(r'\s*Batch (\d+)', text)
        batch = int(batch.group(1)) if batch else -1
        for drug_id, slug in re.findall(r'\[Drug (\d+)\]\s+([a-z0-9-]+)\.json', text):
            if slug not in found or batch >= found[slug][0]:
                found[slug] = (batch, int(drug_id))
    return {slug: drug_id for slug, (_, drug_id) in found.items()}


def table(rows, ids, prices):
    """The printed report: per Drug a total, then one line per Step (cache write = 5-minute + 1-hour)."""
    def n(v):
        return '{:,}'.format(int(v))

    def rs(v):
        return '{:,.0f}'.format(float(v)) if v != '' else '-'

    out = ['Research cost per Drug. Tokens are your real usage (what your plan\'s limit counts). '
           'Rs = what the API would charge for them, not what your plan costs '
           '(prices checked %s, 1 USD = Rs %s, no GST)' % (prices['checked'], prices['inr_per_usd'])]
    by_slug = {}
    for row in sorted(rows, key=lambda r: r['date']):  # stable: a run's Steps keep their order
        by_slug.setdefault(row['slug'], []).append(row)
    head = ['date', 'run', 'step', 'agent', 'model', 'input', 'cache write', 'cache read', 'output',
            'searches', 'fetches', 'Rs']
    right = set(range(5, len(head)))
    for slug, steps_ in by_slug.items():
        tokens = sum(int(r[k]) for r in steps_ for k in TOKENS)
        inr = sum(float(r['inr']) for r in steps_ if r['inr'] != '')
        name = '%s (%s)' % (steps_[0]['drug'], slug) + (', Drug %d' % ids[slug] if slug in ids else '')
        unpriced = sum(1 for r in steps_ if r['inr'] == '')
        out.append('')
        out.append('%s: %s tokens, Rs %s%s' % (name, n(tokens), rs(inr),
                                               ' (%d Step%s not priced)' % (unpriced, '' if unpriced == 1 else 's')
                                               if unpriced else ''))
        # the Step with its suffix, e.g. "gate (after fix)"
        lines = [head] + [[r['date'], r['run'], r['label'].replace(' ' + slug, '', 1), r['agent_type'], r['model'], n(r['input']),
                           n(int(r['cache_write_5m']) + int(r['cache_write_1h'])), n(r['cache_read']), n(r['output']),
                           n(r['web_searches']), n(r['web_fetches']), rs(r['inr'])] for r in steps_]
        widths = [max(len(line[i]) for line in lines) for i in range(len(head))]
        for line in lines:
            out.append('  ' + '  '.join(c.rjust(widths[i]) if i in right else c.ljust(widths[i])
                                        for i, c in enumerate(line)).rstrip())
    return '\n'.join(out) + '\n'
