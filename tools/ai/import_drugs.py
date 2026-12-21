"""Import researched Drugs (Drug JSON, format v1) into the demo database. ticket 18: ported from PHP.

  .venv\\Scripts\\python tools\\ai\\import_drugs.py <folder> --dry-run   show what would be imported; changes nothing
  .venv\\Scripts\\python tools\\ai\\import_drugs.py <folder>             import every <slug>.json in the folder as one batch
  .venv\\Scripts\\python tools\\ai\\import_drugs.py <folder> --replace <drug_id> [--dry-run]
                                                                    import only that Drug's file in place of its
                                                                    earlier AI imports, in one transaction: they are
                                                                    undone for the Drug, which keeps its id (and the
                                                                    image and hiding an admin gave it). Refused, as --undo is,
                                                                    when an admin added rows to what they wrote.
                                                                    Undoing the replace batch removes what it wrote;
                                                                    it does not bring the earlier version back
  .venv\\Scripts\\python tools\\ai\\import_drugs.py <folder> --replace-section <section> --drug <drug_id> [--dry-run]
                                                                    a section rerun (decision record 0003): import only
                                                                    that section of that Drug's file, in place of the
                                                                    section's AI rows (from any batch); admin rows never
                                                                    change. Undoing the batch puts the earlier rows back;
                                                                    an earlier batch is not undone while it stands
  .venv\\Scripts\\python tools\\ai\\import_drugs.py --undo <batch_id>    remove exactly the rows that batch added
  .venv\\Scripts\\python tools\\ai\\import_drugs.py --undo <batch_id> --drug <drug_id>
                                                                    only the rows that batch added for one Drug
  .venv\\Scripts\\python tools\\ai\\import_drugs.py --repair [--drug <drug_id>] [--dry-run]
                                                                    store the AI rows already imported as the Admin
                                                                    stores them (decision record 0002, E1): lab
                                                                    index_sort from the type, system_of_medicine as
                                                                    its code; formulations without a classification
                                                                    Unclassified, with their relationship (E15.6);
                                                                    one batch, undone with --undo. Lists the Admin
                                                                    formulations the admins classify (E3)

Demo only (refuses any database but ayushman_demo), parameterised queries only.
Needs the migration db\\ai_import.sql (setup.ps1, or .venv\\Scripts\\python tools\\ai\\migrate.py).
Exit code 0 = done, 1 = error or at least one Drug failed / was invalid.
"""
import os
import re
import sys

from drugai import cli
from drugai import db
from drugai import importer

OUTCOMES = ('imported', 'filled', 'skipped-complete', 'skipped-existing', 'maybe-duplicate', 'not-enough-evidence',
            'invalid', 'failed')

USAGE = ('Usage: .venv\\Scripts\\python tools\\ai\\import_drugs.py <folder> [--replace <drug_id>] [--dry-run]\n'
         '       .venv\\Scripts\\python tools\\ai\\import_drugs.py <folder> --replace-section <section> --drug <drug_id> [--dry-run]\n'
         '       .venv\\Scripts\\python tools\\ai\\import_drugs.py --undo <batch_id> [--drug <drug_id>]\n'
         '       .venv\\Scripts\\python tools\\ai\\import_drugs.py --repair [--drug <drug_id>] [--dry-run]\n')


class Fail(Exception):
    pass


def digits(s):
    return s is not None and re.fullmatch(r'[0-9]+', s) is not None


def main(argv):
    cli.setup()
    try:
        return run(argv[1:])
    except Fail as e:
        cli.err('import_drugs: %s\n' % e)
        return 1


def run(args):
    undo = drug = folder = replace = section = None
    dry_run = repair = False
    i = 0
    while i < len(args):
        a = args[i]
        nxt = args[i + 1] if i + 1 < len(args) else None
        if a == '--undo' and digits(nxt):
            undo = int(nxt)
            i += 1
        elif a == '--replace' and digits(nxt):
            replace = int(nxt)
            i += 1
        elif a == '--replace-section' and nxt is not None and nxt[:2] != '--':
            section = nxt
            i += 1
        elif a == '--drug' and digits(nxt):
            drug = int(nxt)
            i += 1
        elif a == '--dry-run':
            dry_run = True
        elif a == '--repair':
            repair = True
        elif a == '--help':
            cli.out(USAGE)
            return 0
        elif folder is None and a[:2] != '--':
            folder = a
        else:
            raise Fail('unexpected argument %s\n%s' % (a, USAGE))
        i += 1
    if [undo is not None, folder is not None, repair].count(True) != 1:
        raise Fail('give a folder, --undo <batch_id> or --repair\n' + USAGE)
    if drug is not None and undo is None and not repair and section is None:
        raise Fail('--drug works only with --undo <batch_id>, --repair or --replace-section\n' + USAGE)
    if section is not None and (folder is None or drug is None or replace is not None):
        raise Fail('--replace-section <section> needs the folder that holds the Drug\'s file and --drug <drug_id>, '
                   'and no --replace\n' + USAGE)
    if replace is not None and folder is None:
        raise Fail('--replace <drug_id> needs the folder that holds its file\n' + USAGE)
    if dry_run and undo is not None:
        raise Fail('--dry-run cannot be combined with --undo')
    if folder is not None and not os.path.isdir(folder):
        raise Fail('not a folder: %s' % folder)

    try:
        env = db.env_load()
        con = db.connect(env, autocommit=True)
    except db.EnvError as e:
        raise Fail(str(e))
    except Exception as e:
        raise Fail('cannot connect to the demo database (mysql error %s)' % (e.args[0] if getattr(e, 'args', None) else '?'))
    try:
        if not importer.query(con, "SHOW TABLES LIKE 'ai_import_row'"):
            raise Fail('the AI import tables are missing: run .venv\\Scripts\\python tools\\ai\\migrate.py')
        if undo is not None:
            deleted = importer.undo(con, undo, drug)
            cli.out('%s undone: %d rows removed.\n' % ('Batch %d' % undo if drug is None else 'Drug %d of batch %d' % (drug, undo), deleted))
            return 0
        if repair:
            return print_repair(importer.repair_storage(con, dry_run, drug), dry_run)
        report = importer.run(con, folder, dry_run, replace, section, drug)
    except Fail:
        raise
    except Exception as e:
        raise Fail(str(e))
    finally:
        con.close()

    cli.out('DRY RUN - nothing was written. Drug ids below were rolled back.\n' if dry_run else 'Batch %d\n' % report['batch_id'])
    by_outcome = {}
    for d in report['drugs']:
        by_outcome.setdefault(d['outcome'], []).append(d)
    for outcome in OUTCOMES:
        lst = by_outcome.get(outcome, [])
        cli.out('\n%s (%d)\n' % (outcome, len(lst)))
        for d in lst:
            cli.out('  %s%s  %s%s\n' % (d['display_name'] if d['display_name'] != '' else '?',
                                        ' [Drug %d]' % d['drug_id'] if d['drug_id'] else '',
                                        d['file'], '  - ' + d['message'] if d['message'] != '' else ''))
    # decision record 0002: what an existing Drug's import replaced (E1), left out (E2) and what the admins should fix (E3)
    for title, field in (('Earlier AI rows of the section replaced (undoing this batch puts them back)', 'section_replaced'),
                         ('Demo placeholders replaced (undo restores them)', 'replaced'),
                         ('Admin check: admin rows removed or trimmed as unsupported (undo restores them)', 'admin_removed'),
                         ('Admin check: admin rows kept with no source found (remove only if you choose)', 'no_source'),
                         ('Rows left out as maybe-duplicates of an admin row (check by hand)', 'maybe_rows'),
                         ('Admin fixes (admin rows that break a decision rule; the pipeline never changes them)', 'admin_fixes')):
        drugs = [d for d in report['drugs'] if d.get(field)]
        if not drugs:
            continue
        cli.out('\n%s\n' % title)
        for d in drugs:
            cli.out('  %s [Drug %s]\n' % (d['display_name'], d['drug_id']))
            for line in d[field]:
                cli.out('    %s\n' % line)
    placeholder = [d for d in report['drugs'] if d['placeholder']]
    cli.out('\nUsing the placeholder image No_Image.png (%d): upload a real image in the admin\n' % len(placeholder))
    for d in placeholder:
        cli.out('  %s [Drug %d]\n' % (d['display_name'], d['drug_id']))
    replaced = 'imported' in by_outcome or 'filled' in by_outcome
    if replace is not None and not replaced:
        cli.out('\nDrug %d was not replaced: its earlier AI import stays as it is.\n' % replace)
        return 1
    if section is not None and not replaced:
        cli.out('\n%s of Drug %d was not replaced: its earlier AI rows stay as they are.\n' % (section, drug))
        return 1
    if not dry_run:
        cli.out('\nUndo this batch: .venv\\Scripts\\python tools\\ai\\import_drugs.py --undo %d\n' % report['batch_id'])
        if replace is not None:
            cli.out('(it removes what this batch wrote; the version it replaced does not come back)\n')
        if section is not None:
            cli.out('(it removes what this batch wrote and puts the earlier rows of %s back)\n' % section)
    return 1 if ('failed' in by_outcome or 'invalid' in by_outcome) else 0


def print_repair(report, dry_run):
    """The --repair report: each Drug's changed AI rows, how to undo them, and the Admin formulations the admins
    classify (decision record 0002, E3, E15.6)."""
    if not report['drugs']:
        cli.out('Nothing to repair: every AI row is stored as the Admin stores it.\n')
    else:
        cli.out('DRY RUN - nothing was written.\n' if dry_run else 'Batch %d (repair)\n' % report['batch_id'])
        cli.out('\nAI rows stored again as the Admin stores them (decision record 0002, E1, E15.6)\n')
        for d in report['drugs']:
            cli.out('  %s [Drug %d]\n' % (d['display_name'], d['drug_id']))
            for line in d['changes']:
                cli.out('    %s\n' % line)
    if report.get('admin_fixes'):
        cli.out('\nAdmin fixes (admin rows that break a decision rule; the pipeline never changes them)\n')
        for d in report['admin_fixes']:
            cli.out('  %s [Drug %d]\n' % (d['display_name'], d['drug_id']))
            for line in d['lines']:
                cli.out('    %s\n' % line)
    if report['drugs'] and not dry_run:
        cli.out('\nUndo this repair: .venv\\Scripts\\python tools\\ai\\import_drugs.py --undo %d\n' % report['batch_id'])
    return 0


if __name__ == '__main__':
    sys.exit(main(sys.argv))
