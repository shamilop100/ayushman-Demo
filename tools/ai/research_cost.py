"""Research cost of each Drug: the Claude usage of the labelled Steps of /research-drugs runs, read from
Claude Code's workflow transcripts and added to a CSV kept in git (Claude Code deletes transcripts after 30
days, the CSV is the lasting record). Prints a total per Drug, then one line per Step.

The tokens are the real usage (what the Claude plan's usage limit counts). The rupees are what the API would
charge for them, without GST: a number for comparing Drugs and settings, not what the plan costs (a flat fee). Prices and the rupee rate are in ai_research/cost/prices.json, edited by hand; a line is priced
when it is recorded and keeps that price. A model missing from the price file gets its tokens but no rupees.

Counted: each Step (agent labelled "<step> <slug>", e.g. "gate prunus-dulcis (after fix)") of each Research
run, repeats included, each reply once. Not counted: the run-wide "plan", the cost step itself, any other
agent, hand work and the main chat. A Step still working is recorded once its run has ended.
Running it again adds only what is new. /research-drugs runs it as its last step.

  .venv\\Scripts\\python tools\\ai\\research_cost.py [options]
    --since YYYY-MM-DD      leave out Steps before this date (default %s: the E15 runs of Almond and Liquorice
                            onwards; earlier runs are not part of the report)
    --transcripts <folder>  Claude Code's folder for this project (default: the one for this demo folder;
                            a run started from another folder, e.g. a worktree, is stored under that one's)
    --prices <file>         default ai_research/cost/prices.json
    --csv <file>            default ai_research/cost/research_cost.csv
    --import-reports <dir>  where the site Drug ids are read from, default ai_research/out/import-reports
"""
import json
import os
import re
import sys

from drugai import cli
from drugai import cost
from drugai.paths import DEMO_DIR

START_DATE = '2026-12-13'


def claude_project_folder(folder):
    """Claude Code keeps a project's transcripts in ~/.claude/projects/<the folder's path, every character
    other than a letter or digit replaced by "-">."""
    config = os.environ.get('CLAUDE_CONFIG_DIR') or os.path.join(os.path.expanduser('~'), '.claude')
    return os.path.join(config, 'projects', re.sub(r'[^A-Za-z0-9]', '-', os.path.abspath(folder)))


def main(argv):
    cli.setup()
    opts = {'--transcripts': claude_project_folder(DEMO_DIR),
            '--prices': DEMO_DIR + '/ai_research/cost/prices.json',
            '--csv': DEMO_DIR + '/ai_research/cost/research_cost.csv',
            '--import-reports': DEMO_DIR + '/ai_research/out/import-reports',
            '--since': START_DATE}
    args = argv[1:]
    i = 0
    while i < len(args):
        if args[i] in opts and i + 1 < len(args):
            opts[args[i]] = args[i + 1]
            i += 2
        else:
            cli.err(__doc__ % START_DATE)
            return 0 if args[i] in ('-h', '--help') else 1
    if not re.match(r'^\d{4}-\d{2}-\d{2}$', opts['--since']):
        cli.err('research_cost: --since takes a date as YYYY-MM-DD, got "%s"\n' % opts['--since'])
        return 1
    prices = cli.read_json(opts['--prices'])
    if not isinstance(prices, dict) or not all(k in prices for k in ('checked', 'inr_per_usd', 'usd_per_web_search', 'models')):
        cli.err('research_cost: cannot read the price file %s (needs checked, inr_per_usd, usd_per_web_search, models)\n'
                % opts['--prices'])
        return 1
    if not os.path.isdir(opts['--transcripts']):
        cli.err('research_cost: no Claude Code transcripts folder %s (pass --transcripts)\n' % opts['--transcripts'])
        return 1

    found = [r for r in cost.steps(opts['--transcripts']) if r['date'] >= opts['--since']]
    runs = sorted({r['run'] for r in found})
    added = []
    unpriced = {}
    for row in cost.new_rows(found, cost.read_csv(opts['--csv'])):
        row, missing = cost.price(row, prices)
        added.append(row)
        for model in missing:
            unpriced[model] = unpriced.get(model, 0) + 1
    os.makedirs(os.path.dirname(os.path.abspath(opts['--csv'])), exist_ok=True)
    cost.append_csv(opts['--csv'], added)

    cli.out(cost.table(cost.read_csv(opts['--csv']), cost.drug_ids(opts['--import-reports']), prices))
    cli.out('\nRead %d Research run%s: %s\n' % (len(runs), '' if len(runs) == 1 else 's', ', '.join(runs) or '-'))
    cli.out('Added %d lines to %s\n' % (len(added), opts['--csv']))
    for model, n in sorted(unpriced.items()):
        cli.err('research_cost: no price for model %s in %s: rupees left blank on %d line%s\n'
                % (model, opts['--prices'], n, '' if n == 1 else 's'))
    return 0


if __name__ == '__main__':
    sys.exit(main(sys.argv))
