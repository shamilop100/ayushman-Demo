"""Apply the validator agent's verdicts to a research file. ticket 18: ported from PHP.
Can only remove: unsupported or unreachable sources are dropped, a claim left without a supporting
source is blanked; one supporting source is enough for every claim (ticket 19). The one thing it writes: an
empty Severity or Advice cell becomes "Not stated" when the validator read the row's source and it states none
(decision record 0002, E15.2).
A source without a verdict counts as unsupported. Several verdict files may be given (e.g. a retry
pass): for the same claim and source, a later file's verdict wins.
Writes <out>/<name>.json and <out>/<name>.report.json.

  .venv\\Scripts\\python tools\\ai\\apply_validation.py ai_research\\out\\research\\vitex-negundo.json
      ai_research\\out\\verdicts\\vitex-negundo.json [more verdicts.json ...] [--out ai_research\\out\\validated]
      [--library ai_research\\library\\api\\index.json]
"""
import os
import sys

from drugai import cli
from drugai import export
from drugai import library as lib
from drugai import schema
from drugai import validation
from drugai.clean import allowlist_load
from drugai.paths import DEMO_DIR


class Fail(Exception):
    pass


def main(argv):
    cli.setup()
    usage = ('Usage: .venv\\Scripts\\python tools\\ai\\apply_validation.py <research.json> <verdicts.json> '
             '[<more-verdicts.json> ...] [--out <folder>] [--library <index.json>]\n')
    args = argv[1:]
    files = []
    out_dir = DEMO_DIR + '/ai_research/out/validated'
    library_path = None
    i = 0
    while i < len(args):
        a = args[i]
        if a == '--out' and i + 1 < len(args):
            i += 1
            out_dir = args[i].rstrip('/\\')
        elif a == '--library' and i + 1 < len(args):
            i += 1
            library_path = args[i]
        elif a[:2] != '--':
            files.append(a)
        else:
            cli.err(usage)
            return 1
        i += 1
    if len(files) < 2:
        cli.err(usage)
        return 1
    try:
        return run(files[0], files[1:], out_dir, library_path)
    except Fail as e:
        cli.err('apply_validation: %s\n' % e)
        return 1


def run(research_file, verdict_files, out_dir, library_path):
    doc = export.with_defaults(cli.read_json(research_file))
    if not isinstance(doc, (dict, list)) or schema.validate(doc, schema.load()):
        raise Fail('%s is not a valid Drug JSON file (run check_research.py)' % research_file)
    name = cli.basename(research_file)
    verdicts = []
    for vf in verdict_files:
        data = cli.read_json(vf)
        if not isinstance(data, dict) or not isinstance(data.get('verdicts'), (list, dict)):
            raise Fail('%s is not a verdicts file ({"file": ..., "verdicts": [...]})' % vf)
        if data.get('file') is None or data['file'] != name:
            raise Fail('%s is for %s, not %s' % (vf, cli.plain(data.get('file')), name))
        verdicts += data['verdicts'] if isinstance(data['verdicts'], list) else list(data['verdicts'].values())
    try:
        library = lib.load(library_path)
    except RuntimeError as e:
        raise Fail(str(e))
    validated, report = validation.apply(doc, verdicts, allowlist_load(None, library))
    if not cli.makedirs(out_dir):
        raise Fail('cannot create %s' % out_dir)
    base = out_dir + os.sep + name[:-len('.json')]
    full_report = {'file': name}
    full_report.update(report)
    if not cli.write(base + '.json', cli.pretty(validated) + '\n') \
            or not cli.write(base + '.report.json', cli.pretty(full_report) + '\n'):
        raise Fail('cannot write to %s' % out_dir)
    s = report['summary']
    cli.out('%s: %d claims, %d kept, %d blanked (sources: %d supported, %d unsupported, %d unreachable)\n' % (
        name, s['claims'], s['kept'], s['blanked'], s['supported'], s['unsupported'], s['unreachable']))
    filled = ['%s.%s' % (c['path'], col) for c in report['claims'] if c['outcome'] == 'kept' for col in c.get('not_stated', [])]
    if filled:
        # decision record 0002, E15.2
        cli.out('Not stated (the source was read and states none): %s\n' % ', '.join(filled))
    if report['ignored_verdicts']:
        cli.out('ignored verdicts (for sources the research file does not cite there): %s\n' % ', '.join(report['ignored_verdicts']))
    cli.out('Wrote %s.json and %s.report.json\n' % (base, base))
    return 0


if __name__ == '__main__':
    sys.exit(main(sys.argv))
