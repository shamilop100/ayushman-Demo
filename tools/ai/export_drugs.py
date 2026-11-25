"""Export Drugs from the demo database as Drug JSON (format v1). Python port of export_drugs.php (ticket 18).

Read-only: SELECT statements only, inside a READ ONLY transaction. Demo only: refuses any database
other than ayushman_demo. Credentials come from demo/.env and are never printed or written.

  .venv\\Scripts\\python tools\\ai\\export_drugs.py              write ai_research/examples/manjista.json
                                                             and ai_research/examples/demo_drugs_state.json
  .venv\\Scripts\\python tools\\ai\\export_drugs.py --drug 2     print one Drug's JSON to stdout
  .venv\\Scripts\\python tools\\ai\\export_drugs.py --out DIR    write the two files to DIR instead

Exit code 0 = done and Manjista validates, 1 = error.
"""
import sys

from drugai import cli
from drugai import db
from drugai import export
from drugai import php
from drugai import schema
from drugai.paths import DEMO_DIR

EXAMPLE_DRUG_NAME = 'Manjista'

# Section tables of a Drug, each read with SELECT * WHERE single_drug_id = ? ORDER BY id.
SECTION_TABLES = ('drug___part_used', 'drug___natural_content', 'drug___medical_uses',
                  'drug___experimental_pharmacology', 'drug___basic_pharmacology', 'drug___clinical_pharmacology',
                  'drug___pharmacokinetics', 'drug___pharmacodynamics', 'drug___pharmacovigilance', 'drug___dosage_form',
                  'drug___food_form_used', 'drug___important_formulations', 'drug___lab_values', 'drug___legal_status')

SHORT = {'description': 'desc', 'parts_used': 'parts', 'natural_content': 'nat', 'medical_uses': 'med',
         'medical_uses_notes': 'medN', 'experimental_pharmacology': 'exp', 'basic_pharmacology': 'bas',
         'clinical_pharmacology': 'cli', 'pharmacokinetics': 'pk', 'pharmacodynamics': 'pd', 'pharmacovigilance': 'pv',
         'dosage_forms': 'dose', 'food_forms': 'food', 'important_formulations': 'form', 'lab_values': 'lab',
         'legal_status': 'legal'}


class Fail(Exception):
    pass


def marks(ids):
    return ','.join(['%s'] * len(ids))


def load_raw(con, drug_id, parts):
    """Raw rows for one Drug, in the shape export.assemble() takes; None when the Drug does not exist."""
    drug = db.select(con, 'SELECT * FROM drug___single_drug WHERE id = %s', [drug_id])
    if not drug:
        return None
    raw = {
        'drug': drug[0],
        'names': db.select(con, 'SELECT * FROM drug___single_drug_names WHERE drug_id = %s ORDER BY language, id', [drug_id]),
        'parts': parts,
        'efficacy': {},
        'rows': {},
        'notes': db.select(con,
                           "SELECT * FROM notes WHERE ref_id = %s AND ((ref_tableName = 'drug___single_drug' AND context = 'SINGLE DRUG NOTES')"
                           " OR (ref_tableName = 'drug___medical_uses' AND context = 'MEDICAL USES NOTES')) ORDER BY id", [drug_id]),
    }
    for table in SECTION_TABLES:
        rows = db.select(con, 'SELECT * FROM `%s` WHERE single_drug_id = %%s ORDER BY id' % table, [drug_id])
        raw['rows'][table] = rows
        if not rows:
            continue
        ids = [r['id'] for r in rows]
        raw['notes'] += db.select(con, 'SELECT * FROM notes WHERE ref_tableName = %%s AND ref_id IN (%s)'
                                       " AND context <> 'MEDICAL USES NOTES' ORDER BY id" % marks(ids), [table] + ids)
        if table == 'drug___medical_uses':
            for e in db.select(con, 'SELECT m.ref_id, s.efficency_indicator FROM efficency_set_map m JOIN efficency_set s ON s.id = m.efficency_id'
                                    ' WHERE m.ref_tableName = %%s AND m.context = %%s AND m.ref_id IN (%s) ORDER BY m.id' % marks(ids),
                               ['drug___medical_uses', 'MEDICAL USERS'] + ids):
                raw['efficacy'].setdefault(php.intval(e['ref_id']), []).append(e['efficency_indicator'])
    return raw


def checked(content, secret, where):
    """content unchanged, or stop if it contains the DB password."""
    if secret != '' and secret in content:
        raise Fail('refusing to write %s: it would contain a credential' % where)
    return content


def write(path, content, secret):
    if not cli.write(path, checked(content, secret, cli.basename(path))):
        raise Fail('cannot write ' + path)


def pad(text, width):
    """printf("%-Ns"): pads by bytes, as PHP does."""
    return text + ' ' * max(0, width - len(text.encode('utf-8')))


def main(argv):
    cli.setup()
    args = argv[1:]
    opts = {}
    i = 0
    while i < len(args):
        a = args[i]
        if a == '--help':
            opts['help'] = True
        elif a in ('--drug', '--out') and i + 1 < len(args):
            i += 1
            opts[a[2:]] = args[i]
        elif a.startswith('--drug=') or a.startswith('--out='):
            k, v = a[2:].split('=', 1)
            opts[k] = v
        i += 1
    if opts.get('help'):
        cli.out('Usage: .venv\\Scripts\\python tools\\ai\\export_drugs.py [--drug <id>] [--out <dir>]\n')
        return 0
    out_dir = opts['out'].rstrip('/\\') if 'out' in opts else DEMO_DIR + '/ai_research/examples'
    try:
        return run(opts, out_dir)
    except (Fail, db.EnvError) as e:
        cli.err('export_drugs: %s\n' % e)
        return 1


def run(opts, out_dir):
    env = db.env_load()
    secret = db.password(env)
    try:
        con = db.connect(env)
    except Exception as e:
        code = e.args[0] if getattr(e, 'args', None) else '?'
        raise Fail('cannot connect to the demo database (mysql error %s). Is MySQL running and demo/.env current?' % code)
    try:
        with con.cursor() as cur:
            cur.execute('START TRANSACTION READ ONLY')
        sch = schema.load()
        parts = {php.intval(p['id']): p['part'] for p in db.select(con, 'SELECT id, part FROM drug___part')}

        if 'drug' in opts:
            drug_id = php.intval(opts['drug'])
            raw = load_raw(con, drug_id, parts)
            if not raw:
                raise Fail('no Drug with id %d' % drug_id)
            doc = export.assemble(raw)
            cli.out(checked(cli.pretty(doc) + '\n', secret, 'stdout'))
            for e in schema.validate(doc, sch):
                cli.err('schema: %s\n' % e)
            con.rollback()
            return 0

        if not cli.makedirs(out_dir):
            raise Fail('cannot create %s' % out_dir)
        state = []
        example = None
        for d in db.select(con, 'SELECT id, drug_Name FROM drug___single_drug ORDER BY id'):
            doc = export.assemble(load_raw(con, php.intval(d['id']), parts))
            errors = schema.validate(doc, sch)
            state.append(export.state_entry(d['id'], d['drug_Name'], doc, errors))
            if php.strval(d['drug_Name']).lower() == EXAMPLE_DRUG_NAME.lower():
                example = {'doc': doc, 'errors': errors}
        con.commit()  # read-only transaction: nothing to commit, just ends it
    except Fail:
        con.rollback()
        raise
    except Exception as e:
        con.rollback()
        raise Fail(str(e))
    finally:
        con.close()

    write(out_dir + '/demo_drugs_state.json', cli.pretty({
        'schema_version': export.FORMAT_VERSION,
        'description': 'Which name languages and sections each demo Drug already has. Research agents research only "empty" sections; the importer never changes "filled" ones.',
        'drugs': state,
    }) + '\n', secret)
    if example is not None:
        write(out_dir + '/manjista.json', cli.pretty(example['doc']) + '\n', secret)

    cli.out('%s %s %s %s\n' % (pad('id', 4), pad('Drug', 14), pad('names', 7), ' '.join(pad(v, 5) for v in SHORT.values())))
    for s in state:
        names = ''.join('#' if v == 'filled' else '.' for v in s['names'].values())
        cells = [pad('x' if s['sections'][key] == 'filled' else '-', 5) for key in SHORT]
        cli.out('%s %s %s %s%s\n' % (pad(str(s['id']), 4), pad(s['drug_name'][:14], 14), pad(names, 7), ' '.join(cells),
                                     '  %d schema error(s)' % len(s['schema_errors']) if s['schema_errors'] else ''))
    cli.out('\n%d Drugs. names: # = has a name in language 0..6. x = filled, - = empty.\n' % len(state))
    cli.out('Wrote %s/demo_drugs_state.json\n' % out_dir)
    if example is None:
        raise Fail('no Drug named %s in the demo database; manjista.json not written' % EXAMPLE_DRUG_NAME)
    if example['errors']:
        cli.err('manjista.json does NOT validate against the schema:\n  %s\n' % '\n  '.join(example['errors']))
        return 1
    cli.out('Wrote %s/manjista.json (validates against drug.schema.json)\n' % out_dir)
    return 0


if __name__ == '__main__':
    sys.exit(main(sys.argv))
