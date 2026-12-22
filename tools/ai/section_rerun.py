"""The section rerun (decision record 0003, ai_research/README.md "Section rerun"): the deterministic steps around one
section of one Drug researched again. The workflow .claude/workflows/rerun-section.js runs them with the researcher
and the validator in between.

  plan  <drug> <section>   what the rerun needs, as JSON: the researcher's task line ("Common | Scientific", from the
                           Drug's validated file), the Drug's id in the demo, its demo state entry (an existing Drug:
                           the admin's sections and keys), the files, and the AI rows of the section now in the demo
                           (the batches a --replace-section import takes the place of). Reads the database, and writes
                           the section pack (drugai/section_pack.py): <section>.brief.md, .schema.json, .example.json and
                           .library.json, what the researcher reads in place of the whole brief, schema, example and
                           library indexes.
  merge <drug> <section>   put the validated section into the Drug's validated file (out/validated/<drug>.json); what
                           the section held there before is kept beside the rerun's files as
                           <section>.previous-<date-time>.json.

<drug> is the Drug's slug (glycyrrhiza-glabra), <section> one of drugai/sections.py (medical_uses, pharmacokinetics ...).
The files are in <out-root>/sections/<drug>/: <section>.json (the research), <section>.claims.json and
<section>.verdicts.json (and their .retry and .recheck passes), validated/<section>.json (apply_validation's output).
<out-root> is the main checkout's ai_research/out, also from a worktree (drugai/paths.py), unless --out-root is given.

  .venv\\Scripts\\python tools\\ai\\section_rerun.py plan glycyrrhiza-glabra medical_uses [--out-root <folder>] [--state <file>]
  .venv\\Scripts\\python tools\\ai\\section_rerun.py merge glycyrrhiza-glabra medical_uses [--out-root <folder>]
"""
import datetime
import os
import sys

from drugai import cli
from drugai import db
from drugai import export
from drugai import importer
from drugai import library as lib
from drugai import php
from drugai import section_pack
from drugai import sections
from drugai.importer_names import normalise_scientific
from drugai.paths import DEMO_DIR, OUT_DIR

USAGE = ('Usage: .venv\\Scripts\\python tools\\ai\\section_rerun.py plan|merge <drug> <section> [--out-root <folder>] '
         '[--state <demo_drugs_state.json>]\n')


class Fail(Exception):
    pass


def files(root, drug, section):
    """The files of one section rerun (forward slashes, so the workflow's commands work in any shell)."""
    root = root.replace('\\', '/').rstrip('/')
    folder = '%s/sections/%s' % (root, drug)
    return {
        'folder': folder,
        'research': '%s/%s.json' % (folder, section),
        'claims': '%s/%s.claims.json' % (folder, section),
        'verdicts': '%s/%s.verdicts.json' % (folder, section),
        'claims_retry': '%s/%s.claims.retry.json' % (folder, section),
        'verdicts_retry': '%s/%s.verdicts.retry.json' % (folder, section),
        'claims_recheck': '%s/%s.claims.recheck.json' % (folder, section),
        'verdicts_recheck': '%s/%s.verdicts.recheck.json' % (folder, section),
        'validated_dir': '%s/validated' % folder,
        'validated_section': '%s/validated/%s.json' % (folder, section),
        'validated': '%s/validated/%s.json' % (root, drug),
        'validated_folder': '%s/validated' % root,
        'afi': '%s/afi/%s.json' % (root, drug),
        'flora': '%s/flora/%s.json' % (root, drug),
        'brief': '%s/%s.brief.md' % (folder, section),
        'schema': '%s/%s.schema.json' % (folder, section),
        'example': '%s/%s.example.json' % (folder, section),
        'library': '%s/%s.library.json' % (folder, section),
    }


def write_pack(paths, section, scientific_name):
    """The section pack (token saving): the brief, schema and example cut to the section, the library to the Drug."""
    keys = sections.keys(section)
    os.makedirs(paths['folder'], exist_ok=True)
    with open(os.path.join(DEMO_DIR, 'ai_research', 'briefs', 'research.md'), encoding='utf-8', newline='') as f:
        text = f.read()
    with open(paths['brief'], 'w', encoding='utf-8', newline='') as f:
        f.write(section_pack.brief(text, keys))
    full = cli.read_json(os.path.join(DEMO_DIR, 'ai_research', 'schema', 'drug.schema.json'))
    example = cli.read_json(os.path.join(DEMO_DIR, 'ai_research', 'examples', 'manjista.json'))
    entries = []
    for index_path in (lib.default_path(), lib.upi_path()):
        if os.path.isfile(index_path):
            folder = os.path.relpath(os.path.dirname(index_path), DEMO_DIR).replace('\\', '/')
            entries.append(section_pack.library_entries(cli.read_json(index_path), folder, scientific_name))
    for key, value in (('schema', section_pack.schema(full, keys)), ('example', section_pack.example(example, keys)),
                       ('library', entries)):
        with open(paths[key], 'w', encoding='utf-8', newline='\n') as f:
            f.write(cli.pretty(value) + '\n')


def _validated(paths, drug):
    doc = export.with_defaults(cli.read_json(paths['validated']))
    if not isinstance(doc, dict) or not isinstance(doc.get('drug'), dict):
        raise Fail('no validated file for %s at %s: a section rerun starts from a Drug researched in full' % (drug, paths['validated']))
    return doc


def _existing(state_path, scientific):
    """The Drug's demo state entry, as batch_plan gives it to the researcher (None for a Drug the AI made)."""
    import batch_plan
    state = cli.read_json(state_path)
    if not isinstance(state, dict) or state.get('drugs') is None:
        raise Fail('cannot read the demo state report %s' % state_path)
    key = normalise_scientific(scientific)
    for e in php.values(state['drugs']):
        if normalise_scientific(e['scientific_name']) == key:
            return {
                'id': php.intval(e['id']), 'drug_name': e['drug_name'],
                'empty_sections': [k for k, v in php.items(e['sections']) if php.same(v, 'empty')],
                'empty_languages': [str(k) for k, v in php.items(e['names']) if php.same(v, 'empty') and str(k) != '1'],
                'empty_headings': batch_plan.empty_headings(e),
                'admin_keys': e.get('admin_keys') or {}, 'admin_names': e.get('admin_names') or {},
                'admin_phyto_count': php.intval(e.get('admin_phyto_count')),
            }
    return None


def plan(drug, section, root, state_path):
    paths = files(root, drug, section)
    doc = _validated(paths, drug)
    d = doc['drug']
    common = php.trim(php.strval(d.get('common_name'))) or php.trim(php.strval(d.get('scientific_name')))
    try:
        con = db.connect(db.env_load(), autocommit=True)
    except Exception as e:
        raise Fail('cannot read the demo database: %s' % e)
    try:
        ident, drug_id, message = importer.identity(importer.name_index(con), doc)
        if ident != 'existing' or drug_id is None:
            raise Fail('%s is not a Drug of the demo (%s): a section rerun replaces rows an import wrote; import the '
                       'Drug first' % (d['scientific_name'], message or ident))
        rows = importer.section_ai_rows(con, php.intval(drug_id), section)
    finally:
        con.close()
    batches = {}
    for r in rows:
        batches.setdefault(str(r['batch_id']), {}).setdefault(r['table_name'], 0)
        batches[str(r['batch_id'])][r['table_name']] += 1
    write_pack(paths, section, d['scientific_name'])
    return {
        'drug': drug, 'section': section, 'keys': list(sections.keys(section)),
        'task': '%s | %s' % (common, d['scientific_name']), 'scientific_name': d['scientific_name'],
        'drug_id': php.intval(drug_id), 'existing': _existing(state_path, d['scientific_name']),
        'ai_rows': batches, 'paths': paths,
    }


def merge(drug, section, root):
    paths = files(root, drug, section)
    base = _validated(paths, drug)
    part = export.with_defaults(cli.read_json(paths['validated_section']))
    if not isinstance(part, dict) or not isinstance(part.get('drug'), dict):
        raise Fail('no validated section at %s: run apply_validation.py on the section first' % paths['validated_section'])
    if normalise_scientific(part['drug']['scientific_name']) != normalise_scientific(base['drug']['scientific_name']):
        raise Fail('%s is for %s, not %s' % (paths['validated_section'], part['drug']['scientific_name'],
                                            base['drug']['scientific_name']))
    merged, previous = sections.merge(base, part, section)
    stamp = datetime.datetime.now().strftime('%Y%m%d-%H%M%S')
    kept = '%s/%s.previous-%s.json' % (paths['folder'], section, stamp)
    if not cli.makedirs(paths['folder']) or not cli.write(kept, cli.pretty(previous) + '\n'):
        raise Fail('cannot write %s' % kept)
    if not cli.write(paths['validated'], cli.pretty(merged) + '\n'):
        raise Fail('cannot write %s' % paths['validated'])
    counts = ', '.join('%s %d' % (k, len(php.values(merged[k])) if k != sections.NAMES else
                                  sum(len(php.values(v)) for v in php.values(merged[k]))) for k in sections.keys(section))
    return 'Merged %s into %s (%s); what it held before: %s\n' % (section, paths['validated'], counts, kept)


def main(argv):
    cli.setup()
    args = argv[1:]
    root = OUT_DIR
    state_path = DEMO_DIR + '/ai_research/examples/demo_drugs_state.json'
    words = []
    i = 0
    while i < len(args):
        a = args[i]
        if a == '--out-root' and i + 1 < len(args):
            i += 1
            root = args[i]
        elif a == '--state' and i + 1 < len(args):
            i += 1
            state_path = args[i]
        elif a[:2] != '--':
            words.append(a)
        else:
            cli.err(USAGE)
            return 1
        i += 1
    if len(words) != 3 or words[0] not in ('plan', 'merge'):
        cli.err(USAGE)
        return 1
    command, drug, section = words
    try:
        sections.keys(section)
        if command == 'plan':
            cli.out(cli.pretty(plan(drug, section, root, state_path)) + '\n')
        else:
            cli.out(merge(drug, section, root))
    except (Fail, ValueError) as e:
        cli.err('section_rerun: %s\n' % e)
        return 1
    return 0


if __name__ == '__main__':
    sys.exit(main(sys.argv))
