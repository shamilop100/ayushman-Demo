"""Decision record 0002, E11: the Admin check of an existing Drug (its admin rows judged like AI rows).

  .venv\\Scripts\\python tools\\ai\\admin_check.py claims <slug> --out ai_research\\out\\claims\\<slug>.admin.json
      the Drug's admin rows (read-only, from the demo database) as claims for the checking agent; each claim keeps
      the database row it came from. Exit 0 with no file when the demo has no Drug with this scientific name.
  .venv\\Scripts\\python tools\\ai\\admin_check.py apply <claims.admin.json> <verdicts.admin.json> [...] --out <actions.json>
      what the importer will do: remove unsupported rows, notes and names, blank unsupported cells, cut unsupported
      phrases; and the rows kept with no source found. The importer reads <actions.json> next to the Drug's file.
"""
import sys

from drugai import admin_check
from drugai import cli
from drugai import db
from drugai import demo_read
from drugai import php
from drugai.importer_names import normalise_scientific

USAGE = ('Usage: .venv\\Scripts\\python tools\\ai\\admin_check.py claims <slug> --out <claims.admin.json>\n'
         '       .venv\\Scripts\\python tools\\ai\\admin_check.py apply <claims.admin.json> <verdicts.json> [...] --out <actions.json>\n')


def find_drug(con, slug):
    """The id of the existing Drug whose primary scientific name has this slug, or None."""
    wanted = slug.replace('-', ' ')
    for r in db.select(con, 'SELECT n.drug_id, n.name FROM drug___single_drug_names n JOIN drug___single_drug d ON d.id = n.drug_id'
                            ' WHERE n.language = 1 ORDER BY n.id'):
        if normalise_scientific(r['name']) == wanted:
            return php.intval(r['drug_id'])
    return None


def main(argv):
    cli.setup()
    args = argv[1:]
    out = None
    if '--out' in args:
        i = args.index('--out')
        if i + 1 >= len(args):
            cli.err(USAGE)
            return 1
        out = args[i + 1]
        args = args[:i] + args[i + 2:]
    if len(args) < 2 or out is None or args[0] not in ('claims', 'apply'):
        cli.err(USAGE)
        return 1
    if args[0] == 'claims':
        con = db.connect()
        try:
            with con.cursor() as cur:
                cur.execute('START TRANSACTION READ ONLY')
            drug_id = find_drug(con, args[1])
            if drug_id is None:
                cli.out('%s: not in the demo database (a new Drug): no Admin check\n' % args[1])
                return 0
            raw = demo_read.load_raw(con, drug_id, demo_read.parts(con))
            con.rollback()
        finally:
            con.close()
        claims, doc = admin_check.claims(raw)
        if not cli.write(out, cli.pretty({'file': args[1] + '.json', 'drug_id': drug_id, 'claims': claims, 'doc': doc}) + '\n'):
            cli.err('admin_check: cannot write %s\n' % out)
            return 1
        cli.out('Wrote %d admin claims of Drug %d (%d sources to judge, %d with none) to %s\n' % (
            len(claims), drug_id, sum(len(c['sources']) for c in claims), sum(1 for c in claims if not c['sources']), out))
        return 0
    data = cli.read_json(args[1])
    if not isinstance(data, dict) or not isinstance(data.get('claims'), list):
        cli.err('admin_check: %s is not an admin claims file\n' % args[1])
        return 1
    verdicts = []
    for vf in args[2:]:
        v = cli.read_json(vf)
        if not isinstance(v, dict) or not isinstance(v.get('verdicts'), (list, dict)):
            cli.err('admin_check: %s is not a verdicts file\n' % vf)
            return 1
        verdicts += v['verdicts'] if isinstance(v['verdicts'], list) else list(v['verdicts'].values())
    acts, no_source = admin_check.actions(data['claims'], verdicts, data['doc'])
    if not cli.write(out, cli.pretty({'file': data['file'], 'drug_id': data['drug_id'], 'actions': acts,
                                      'no_source': no_source}) + '\n'):
        cli.err('admin_check: cannot write %s\n' % out)
        return 1
    counts = {}
    for a in acts:
        counts[a['do']] = counts.get(a['do'], 0) + 1
    cli.out('%s: Admin check of Drug %d: %d to remove, %d cells to blank, %d notes to cut, %d with no source found\n' % (
        data['file'], data['drug_id'], counts.get('delete', 0), counts.get('blank', 0), counts.get('cut', 0), len(no_source)))
    return 0


if __name__ == '__main__':
    sys.exit(main(sys.argv))
