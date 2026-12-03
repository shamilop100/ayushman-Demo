"""Plan a research batch: for each Drug of a list, the next step it needs, judged from the files
already written, so a stopped batch picks up where it left off. ticket 18: ported from PHP.
  done      out/validated/<slug>.json exists
  apply     out/research/ and out/verdicts/<slug>.json exist   (retry pass, apply_validation)
  validate  out/research/<slug>.json exists      (check_research gate, list_claims, validator agent)
  research  nothing usable yet                    (research agent)
retry_done: a second validator pass (verdicts/<slug>.retry.json) was written after the first-pass
verdicts. report: the validation summary of a Drug that is done. The same Drug twice is an error.
For a Drug the demo already has: its id and the sections / name languages / headings still empty.

List file: one Drug per line, "Common name | Scientific name"; blank lines and # comments ignored.

  .venv\\Scripts\\python tools\\ai\\batch_plan.py ai_research\\drugs\\review.txt [--out-root ai_research\\out] [--state <file>]
"""
import os
import sys

from drugai import cli
from drugai import export
from drugai import php
from drugai.importer_names import normalise_scientific
from drugai.paths import DEMO_DIR


class Fail(Exception):
    pass


def empty_headings(entry):
    """For each fixed-heading section the Drug has rows in: the headings it has no row at (ticket 17)."""
    empty = {}
    filled = entry.get('filled_headings') or {}
    for key, indexes in (filled.items() if isinstance(filled, dict) else []):
        if key in export.HEADING_SECTIONS:
            missing = export.missing_headings(key, php.values(indexes))
            if missing:
                empty[key] = missing
    return empty


def main(argv):
    cli.setup()
    usage = ('Usage: .venv\\Scripts\\python tools\\ai\\batch_plan.py <list.txt> [--out-root <folder>] '
             '[--state <demo_drugs_state.json>]\n')
    args = argv[1:]
    lst = None
    root = DEMO_DIR + '/ai_research/out'
    state_path = DEMO_DIR + '/ai_research/examples/demo_drugs_state.json'
    i = 0
    while i < len(args):
        a = args[i]
        if a == '--out-root' and i + 1 < len(args):
            i += 1
            root = args[i].rstrip('/\\')
        elif a == '--state' and i + 1 < len(args):
            i += 1
            state_path = args[i]
        elif lst is None and a[:2] != '--':
            lst = a
        else:
            cli.err(usage)
            return 1
        i += 1
    if lst is None:
        cli.err(usage)
        return 1
    try:
        cli.out(cli.pretty(plan(lst, root, state_path)) + '\n')
    except Fail as e:
        cli.err('batch_plan: %s\n' % e)
        return 1
    return 0


def _mtime(path):
    return int(os.stat(path).st_mtime)


def plan(lst, root, state_path):
    try:
        with open(lst, 'rb') as f:
            text = f.read().decode('utf-8', 'surrogateescape')
    except OSError:
        raise Fail('cannot read %s' % lst)
    lines = text.split('\n')
    if lines and lines[-1] == '':
        lines.pop()
    state = cli.read_json(state_path)
    if not isinstance(state, dict) or state.get('drugs') is None:
        raise Fail('cannot read the demo state report %s (run .venv\\Scripts\\python tools\\ai\\export_drugs.py)' % state_path)
    existing_by_key = {}
    for d in php.values(state['drugs']):
        existing_by_key[normalise_scientific(d['scientific_name'])] = d

    drugs = []
    seen = {}
    summary = {'done': 0, 'apply': 0, 'validate': 0, 'research': 0}
    for n, line in enumerate(lines):
        line = php.trim(line[1:] if line.startswith('﻿') else line)
        if line == '' or line[0] == '#':
            continue
        parts = [php.trim(p) for p in line.split('|')]
        if len(parts) != 2 or parts[0] == '' or parts[1] == '':
            raise Fail('%s line %d: expected "Common name | Scientific name", got "%s"' % (lst, n + 1, line))
        common, scientific = parts
        key = normalise_scientific(scientific)
        slug = key.replace(' ', '-')
        paths = {}
        for step in ('research', 'claims', 'verdicts', 'validated'):
            paths[step] = '%s/%s/%s.json' % (root, step, slug)
        # second validator pass over sources the first one could not read (written by the workflow)
        paths['claims_retry'] = '%s/claims/%s.retry.json' % (root, slug)
        paths['verdicts_retry'] = '%s/verdicts/%s.retry.json' % (root, slug)
        # decision record 0002: the second look at notes rejected whole (E5) and the Admin check (E11)
        paths['claims_recheck'] = '%s/claims/%s.recheck.json' % (root, slug)
        paths['verdicts_recheck'] = '%s/verdicts/%s.recheck.json' % (root, slug)
        paths['admin_claims'] = '%s/claims/%s.admin.json' % (root, slug)
        paths['admin_verdicts'] = '%s/verdicts/%s.admin.json' % (root, slug)
        paths['admin_actions'] = '%s/validated/%s.admin.json' % (root, slug)
        if slug in seen:
            raise Fail('%s line %d: %s is already on line %d' % (lst, n + 1, slug, seen[slug]))
        seen[slug] = n + 1
        if os.path.isfile(paths['validated']):
            nxt = 'done'
        elif os.path.isfile(paths['verdicts']) and os.path.isfile(paths['research']):
            nxt = 'apply'
        elif os.path.isfile(paths['research']):
            nxt = 'validate'
        else:
            nxt = 'research'
        summary[nxt] += 1

        existing = None
        if key in existing_by_key:
            e = existing_by_key[key]
            existing = {
                'id': php.intval(e['id']),
                'drug_name': e['drug_name'],
                'empty_sections': [k for k, v in php.items(e['sections']) if php.same(v, 'empty')],
                # language 1 is the scientific name, never researched
                'empty_languages': [str(k) for k, v in php.items(e['names']) if php.same(v, 'empty') and str(k) != '1'],
                'empty_headings': empty_headings(e),
                # decision record 0002: the admin's rows the AI may add to (E2), their phytochemical count (E4)
                'admin_keys': e.get('admin_keys') or {},
                'admin_names': e.get('admin_names') or {},
                'admin_phyto_count': php.intval(e.get('admin_phyto_count')),
            }
        # decision record 0002, E8: the client's page for this Drug, if the owner supplied it
        reference = '%s/ai_research/reference/%s.pdf' % (DEMO_DIR, slug)
        # the retry pass counts only if it was written after the first-pass verdicts it retries
        retry_done = os.path.isfile(paths['verdicts']) and os.path.isfile(paths['verdicts_retry']) \
            and _mtime(paths['verdicts_retry']) >= _mtime(paths['verdicts'])
        report = None
        report_file = paths['validated'][:-len('.json')] + '.report.json'
        if nxt == 'done' and os.path.isfile(report_file):
            r = cli.read_json(report_file)
            report = r.get('summary') if isinstance(r, dict) else None
        drugs.append({'task': '%s | %s' % (common, scientific), 'common': common, 'scientific': scientific,
                      'slug': slug, 'next': nxt, 'retry_done': retry_done, 'report': report, 'existing': existing,
                      'reference': ('ai_research/reference/%s.pdf' % slug) if os.path.isfile(reference) else None,
                      'recheck_done': os.path.isfile(paths['claims_recheck']),
                      'admin_done': existing is None or os.path.isfile(paths['admin_actions']),
                      'paths': paths})
    return {'drugs': drugs, 'summary': summary}


if __name__ == '__main__':
    sys.exit(main(sys.argv))
