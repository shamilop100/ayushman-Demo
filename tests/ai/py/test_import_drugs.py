"""End-to-end tests for tools/ai/import_drugs.py against the demo database.
Python port of tests/ai/test_import_drugs.php (ticket 18).

Fixtures are copies of ai_research/examples/manjista.json under a new scientific name, written to a temp
folder. Every batch the tests import is undone again (also when a check fails: each test's `cleanup`
undoes whatever batch it left open), and the tests check that the demo database is left with the same
table contents it started with. "Same contents" = CHECKSUM TABLE of every table except the ai_import_*
tracking tables (they keep the audit of each batch and its undo).

Needs the migration: .venv\\Scripts\\python tools\\ai\\migrate.py
  .venv\\Scripts\\python -m pytest tests/ai/py/test_import_drugs.py -q
"""
import copy
import json
import os
import re
import sys
import tempfile

import pytest

from drugai import admin_rows
from drugai import db
from drugai.export import SECTIONS as DRUG_SECTIONS
from fixtures import DEMO, allowlisted, manjista_as, run_script

MANJISTA = os.path.join(DEMO, 'ai_research', 'examples', 'manjista.json')
NL = r'(?:\r\n|\n|\r)'   # PCRE \R

TOTAL = {'checks': 0}


def load_manjista():
    with open(MANJISTA, encoding='utf-8') as f:
        return json.load(f)


# ---- PHP-like comparison -------------------------------------------------------------------

def php_value(v):
    """A decoded value as PHP holds it: a dict with keys 0..n-1 (or none) is a list."""
    if isinstance(v, dict):
        keys = list(v.keys())
        if [str(k) for k in keys] == [str(i) for i in range(len(keys))]:
            return [php_value(x) for x in v.values()]
        return {str(k): php_value(x) for k, x in v.items()}
    if isinstance(v, (list, tuple)):
        return [php_value(x) for x in v]
    return v


def enc(v):
    return json.dumps(php_value(v), ensure_ascii=False, default=str)


class Checks:
    """check() / same() as in the PHP test: every check runs, failures are collected and asserted at the end."""

    def __init__(self):
        self.failures = []
        self.passed = 0

    def check(self, name, cond, detail=''):
        TOTAL['checks'] += 1
        if cond:
            self.passed += 1
            return
        self.failures.append(name + ('\n      ' + detail if detail != '' else ''))

    def same(self, name, expected, actual):
        """PHP ===: same values, types and key order."""
        self.check(name, enc(expected) == enc(actual),
                   'expected ' + enc(expected) + '\n      actual   ' + enc(actual))

    def done(self):
        assert not self.failures, 'FAIL (%d):\n  - %s' % (len(self.failures), '\n  - '.join(self.failures))


# ---- database and CLI helpers --------------------------------------------------------------

class Ctx:
    def __init__(self):
        self.con = db.connect(autocommit=True)

    def rows(self, sql, params=()):
        with self.con.cursor() as cur:
            cur.execute(sql, tuple(params) if params else None)
            return [db.text_row(r) for r in cur.fetchall()]

    def execute(self, sql, params=()):
        """One parameterised write; returns the insert id."""
        with self.con.cursor() as cur:
            cur.execute(sql, tuple(params) if params else None)
            return int(cur.lastrowid)

    def snapshot(self):
        """CHECKSUM TABLE of every table except ai_import_*."""
        sums = {}
        with self.con.cursor() as cur:
            cur.execute('SHOW TABLES')
            tables = [list(r.values())[0] for r in cur.fetchall()]
            for t in tables:
                if t.startswith('ai_import_'):
                    continue
                cur.execute('CHECKSUM TABLE `%s`' % t.replace('`', '``'))
                sums[t] = list(cur.fetchone().values())[1]
        return sums

    def counters(self):
        """AUTO_INCREMENT counter of every table (fresh, not the cached statistics)."""
        with self.con.cursor() as cur:
            cur.execute('SET SESSION information_schema_stats_expiry = 0')
        out = {}
        for r in self.rows('SELECT table_name AS t, auto_increment AS a FROM information_schema.tables WHERE table_schema = DATABASE()'):
            out[r['t']] = r['a']
        return dict(sorted(out.items()))


def changed_tables(before, after):
    """Tables whose contents differ between two snapshots."""
    diff = []
    for t in list(before) + [t for t in after if t not in before]:
        if t not in before or t not in after or before[t] != after[t]:
            diff.append(t)
    return diff


def import_cli(args):
    """Run the importer CLI; returns (exit code, stdout + stderr)."""
    code, out, err = run_script('import_drugs.py', [str(a) for a in args])
    return code, out + err


def export_drug(drug_id):
    """One Drug as Drug JSON, via the exporter."""
    code, out, err = run_script('export_drugs.py', ['--drug', str(drug_id)])
    try:
        return json.loads(out)
    except ValueError:
        return None


def batch_id_from(out):
    m = re.search(r'^Batch (\d+)', out, re.M)
    return int(m.group(1)) if m else 0


def col(rows, key):
    return [r[key] for r in rows]


@pytest.fixture(scope='module')
def ctx():
    c = Ctx()
    if not c.rows("SELECT 1 FROM information_schema.tables WHERE table_schema = DATABASE() AND table_name = %s", ['ai_import_row']):
        pytest.fail('run .venv\\Scripts\\python tools\\ai\\migrate.py first')
    leftover = c.rows('SELECT id, drug_Name FROM drug___single_drug WHERE drug_Name LIKE %s', ['%(Testia %'])
    if leftover:
        pytest.fail('test Drugs left from an earlier run: %s - undo their batch first' % json.dumps(leftover))
    c.start = c.snapshot()
    c.manjista = load_manjista()
    yield c
    c.con.close()


class Cleanup:
    """What a test created: fixture folders, admin rows it inserted, batches it imported."""

    def __init__(self, ctx):
        self.ctx = ctx
        self.dirs = []
        self.batches = []
        self.admin = []   # (table, id)

    def fixture_dir(self, files):
        """Write Drug JSON fixtures (file name => document, or raw text) to a fresh temp folder."""
        d = tempfile.mkdtemp(prefix='ai_import_test_')
        self.dirs.append(d)
        for name, doc in files.items():
            text = doc if isinstance(doc, str) else json.dumps(doc, indent=4, ensure_ascii=False)
            with open(os.path.join(d, name), 'w', encoding='utf-8', newline='') as f:
                f.write(text)
        return d

    def batch(self, out):
        b = batch_id_from(out)
        if b:
            self.batches.append(b)
        return b

    def run(self, args):
        """import_cli that remembers the batch it opens; returns (exit code, output, batch id)."""
        code, out = import_cli(args)
        return code, out, self.batch(out)

    def admin_row(self, table, row_id):
        self.admin.append((table, row_id))
        return row_id

    def delete_admin(self, table, row_id):
        self.ctx.execute('DELETE FROM `%s` WHERE id = %%s' % table, [row_id])
        if (table, row_id) in self.admin:
            self.admin.remove((table, row_id))

    def close(self):
        problems = []
        for table, row_id in reversed(self.admin):
            self.ctx.execute('DELETE FROM `%s` WHERE id = %%s' % table, [row_id])
        for b in reversed(self.batches):
            open_ = self.ctx.rows('SELECT id FROM ai_import_batch WHERE id = %s AND undone_at IS NULL', [b])
            if open_:
                code, out = import_cli(['--undo', b])
                if code != 0:
                    problems.append('batch %d: %s' % (b, out))
        for d in self.dirs:
            for name in os.listdir(d):
                os.unlink(os.path.join(d, name))
            os.rmdir(d)
        assert not problems, 'cleanup could not undo: ' + '\n'.join(problems)


@pytest.fixture
def cleanup(ctx):
    c = Cleanup(ctx)
    try:
        yield c
    finally:
        c.close()


@pytest.fixture
def ck():
    return Checks()


@pytest.fixture
def manjista_placeholder(ctx):
    """One demo placeholder row on the demo Manjista (Drug 1), as seed.sql has it ("Demo disease B"), so a Manjista file
    is 'filled' (decision record 0002, E1) whether the database is fresh from setup.ps1 or its Manjista was already
    researched (batch 1346 replaced the seed's placeholders on 2026-12-03). The tests compare tables with the database
    as it is with this row. Request it before `cleanup`: cleanup undoes the test's batches first (the row comes back),
    then the row is removed here."""
    part = ctx.rows('SELECT part_used_id FROM drug___medical_uses WHERE single_drug_id = 1 ORDER BY id LIMIT 1')
    row_id = ctx.execute(
        'INSERT INTO drug___medical_uses (single_drug_id, medical_use_Type, type, diseases, disease_condition, part_used_id,'
        ' ROA, dosage_form, dosage, referene) VALUES (1, 0, 1, %s, %s, %s, %s, %s, %s, %s)',
        ['Demo disease B', 'Demo condition two', part[0]['part_used_id'] if part else 0, 'Oral', 'Decoction',
         '30 ml (demo)', 'Demo reference 2'])
    start = ctx.start
    ctx.start = ctx.snapshot()
    try:
        yield row_id
    finally:
        ctx.start = start
        ctx.execute('DELETE FROM drug___medical_uses WHERE id = %s', [row_id])


@pytest.fixture
def manjista_researched(ctx):
    """The demo Manjista (Drug 1) with real rows, as a researched Drug has them: the example file
    (`ai_research/examples/manjista.json`) imported onto it. seed.sql's Manjista holds only demo placeholders, which
    this fill replaces (E1); on a database whose Manjista was already researched (batch 1346, 2026-12-03) the file adds
    nothing. A later import counts this batch's rows as admin rows, so the tests see a Manjista whose admin rows match
    the file, whether the database is fresh from setup.ps1 or not. Request it before `manjista_placeholder` and
    `cleanup`: its batch is undone last."""
    d = tempfile.mkdtemp(prefix='ai_import_test_')
    path = os.path.join(d, 'rubia-cordifolia.json')
    try:
        with open(path, 'w', encoding='utf-8', newline='') as f:
            json.dump(allowlisted(load_manjista()), f, indent=4, ensure_ascii=False)
        code, out = import_cli([d])
    finally:
        if os.path.exists(path):
            os.unlink(path)
        os.rmdir(d)
    assert code == 0, out
    batch = batch_id_from(out)
    start = ctx.start
    ctx.start = ctx.snapshot()
    try:
        yield batch
    finally:
        ctx.start = start
        if batch and ctx.rows('SELECT id FROM ai_import_batch WHERE id = %s AND undone_at IS NULL', [batch]):
            code, out = import_cli(['--undo', batch])
            assert code == 0, 'could not undo the researched Manjista (batch %d): %s' % (batch, out)


# ---- dry run: reports, writes nothing ------------------------------------------------------

def test_dry_run(ctx, cleanup, ck):
    before_counters = ctx.counters()
    d = cleanup.fixture_dir({'testia-dryii.json': manjista_as('Testdry', 'Testia dryii')})
    code, out, _ = cleanup.run([d, '--dry-run'])
    ck.same('dry run exits 0', 0, code)
    ck.check('dry run says so and gives no batch', 'DRY RUN' in out and batch_id_from(out) == 0, out)
    ck.check('dry run reports what it would import', re.search(r'^imported \(1\)' + NL + r'  Testdry \(Testia dryii\)', out, re.M) is not None, out)
    ck.same('dry run leaves every table unchanged', [], changed_tables(ctx.start, ctx.snapshot()))
    ck.same('dry run leaves every AUTO_INCREMENT counter unchanged', before_counters, ctx.counters())
    ck.done()


# ---- import one new Drug, then undo it -----------------------------------------------------

def test_import_one_and_undo(ctx, cleanup, ck):
    doc = manjista_as('Testmadder', 'Testia importii')
    doc['drug']['synonyms'] = ['Testia oldname']
    # a description note with two sources: the first becomes the note's link, the rest go to ai_note_source (ticket 13)
    doc['description'].append({'heading': 'Habitat', 'html': '<p>Grows on hills.</p>', 'photo': '', 'photo_tag': '',
                               'evidence': 'evidence-based', 'sources': [
                                   {'url': 'https://powo.science.kew.org/a', 'label': 'POWO'},
                                   {'url': 'https://www.ncbi.nlm.nih.gov/pmc/b', 'label': 'PMC study'},
                               ]})
    d = cleanup.fixture_dir({'testia-importii.json': doc})
    code, out, batch = cleanup.run([d])
    ck.same('import exits 0', 0, code)
    ck.check('import prints its batch id', batch > 0, out)

    drug = ctx.rows('SELECT * FROM drug___single_drug WHERE drug_Name = %s', ['Testmadder (Testia importii)'])
    ck.same('one Drug named "Common (Scientific)"', 1, len(drug))
    if drug:
        dr = drug[0]
        ck.same('placeholder icon', '../images/No_Image.png', dr['icon_Image'])
        ck.same('ai_generated flag', 1, int(dr['ai_generated']))
        ck.same('origin and family', ['Plant', 'Rubiaceae'], [dr['origin'], dr['family_Name']])

        # names: every language, in order; language 1 = scientific name + synonyms
        expected = [['0', n['value']] for n in doc['names']['0']]
        expected.append(['1', 'Testia importii'])
        expected.append(['1', 'Testia oldname'])
        for lang in ('2', '3', '4', '5', '6'):
            for n in doc['names'][lang]:
                expected.append([lang, n['value']])
        got = [[str(r['language']), r['name']]
               for r in ctx.rows('SELECT language, name FROM drug___single_drug_names WHERE drug_id = %s ORDER BY id', [dr['id']])]
        ck.same('names in every language, Testmadder added to language 0', [['0', 'Testmadder']] + expected, got)

        # description: SINGLE DRUG NOTES on the Drug, same text as Manjista's, link from the first source
        notes = ctx.rows("SELECT id, heading, notes, link, link_word, photo, photo_tag FROM notes"
                         " WHERE ref_tableName = 'drug___single_drug' AND context = 'SINGLE DRUG NOTES' AND ref_id = %s ORDER BY id",
                         [dr['id']])
        ck.same('one note per description entry', len(doc['description']), len(notes))
        first = doc['description'][0]
        ck.same('first note copies the file', [first['heading'], first['html'], first['sources'][0]['url'], first['sources'][0]['label']],
                [notes[0]['heading'], notes[0]['notes'], notes[0]['link'], notes[0]['link_word']])
        last = notes[-1]
        ck.same('blank photo -> placeholder', '../images/No_Image.png', last['photo'])
        ck.same('first source -> link; the note text is the file\'s, with no References line', [
            'https://powo.science.kew.org/a', 'POWO', '<p>Grows on hills.</p>',
        ], [last['link'], last['link_word'], last['notes']])
        ck.same('further sources -> ai_note_source, in order from position 2', [
            {'position': 2, 'url': 'https://www.ncbi.nlm.nih.gov/pmc/b', 'label': 'PMC study'},
        ], ctx.rows('SELECT position, url, label FROM ai_note_source WHERE note_id = %s ORDER BY position', [last['id']]))

    import_out = out
    if drug:
        logs = ctx.rows("SELECT user_name, module, section, action, table_effected FROM logs"
                        " WHERE table_effected = 'drug___single_drug' AND id_of_table = %s", [drug[0]['id']])
        ck.same('one audit log row by ai-importer', [{'user_name': 'ai-importer', 'module': 'DRUGS',
                                                      'section': 'GENERAL DETAILES', 'action': 'AI import',
                                                      'table_effected': 'drug___single_drug'}], logs)
        line = 'Testmadder (Testia importii) [Drug %s]' % drug[0]['id']
        ck.check('report lists the Drug under imported',
                 re.search(r'^imported \(1\)' + NL + '  ' + re.escape(line), import_out, re.M) is not None, import_out)
        ck.check('report lists the Drug under the placeholder image',
                 re.search(r'^Using the placeholder image.*\(1\).*' + NL + '  ' + re.escape(line) + '$', import_out, re.M) is not None, import_out)

    code, out = import_cli(['--undo', batch])
    ck.same('undo exits 0', 0, code)
    ck.same('undo restores every table', [], changed_tables(ctx.start, ctx.snapshot()))
    ck.done()


# ---- a failure mid-Drug rolls back only that Drug ------------------------------------------

def test_failure_mid_drug(ctx, manjista_placeholder, cleanup, ck):
    bad = manjista_as('Testbad', 'Testia brokenii')
    bad['names']['6'].append({'value': 'x' * 600, 'sources': [{'url': 'https://powo.science.kew.org/n', 'label': 'POWO'}]})   # > VARCHAR(500): fails after the Drug row
    d = cleanup.fixture_dir({
        'a-testia-goodii.json': manjista_as('Testgood', 'Testia goodii'),
        'b-testia-brokenii.json': bad,
        'c-manjista.json': ctx.manjista,                # the demo's own Manjista: only its demo placeholders go (0002, E1)
        'd-not-json.json': '{ broken',                  # not JSON at all
    })
    code, out, batch = cleanup.run([d])
    ck.same('a batch with a failed or invalid Drug exits 1', 1, code)
    ck.same('good Drug imported', 1, len(ctx.rows('SELECT id FROM drug___single_drug WHERE drug_Name = %s', ['Testgood (Testia goodii)'])))
    ck.same('failed Drug left nothing behind', [], ctx.rows('SELECT id FROM drug___single_drug WHERE drug_Name LIKE %s', ['Testbad%']))
    ck.same('outcome per file', [
        {'file': 'a-testia-goodii.json', 'outcome': 'imported'},
        {'file': 'b-testia-brokenii.json', 'outcome': 'failed'},
        {'file': 'c-manjista.json', 'outcome': 'filled'},
        {'file': 'd-not-json.json', 'outcome': 'invalid'},
    ], ctx.rows('SELECT file, outcome FROM ai_import_drug WHERE batch_id = %s ORDER BY id', [batch]))
    ck.check('report names the failure', 'b-testia-brokenii.json' in out and re.search(r'^failed \(1\)', out, re.M) is not None, out)
    import_cli(['--undo', batch])
    ck.same('undo after a mixed batch restores every table', [], changed_tables(ctx.start, ctx.snapshot()))
    ck.done()


# ---- identity: exact match, same batch, synonym and common-name matches --------------------

def test_identity(ctx, manjista_placeholder, cleanup, ck):
    dup_a = manjista_as('Testdup', 'Testia duplicatii')
    dup_a['drug']['synonyms'] = ['Testia aliasii']
    dup_b = manjista_as('Testdup two', 'Testia duplicatii L.')
    syn = manjista_as('Testsyn', 'Testia synonymii')
    syn['drug']['synonyms'] = ['Rubia cordifolia']                 # Manjista's scientific name
    common = manjista_as('Indian Madder', 'Testia commonii')       # one of Manjista's common names
    alias = manjista_as('Testalias', 'Testia aliasii')             # only a synonym of Testdup
    files = {
        'a-manjista.json': ctx.manjista,
        'b-dup-a.json': dup_a,
        'c-dup-b.json': dup_b,
        'd-synonym.json': syn,
        'e-common.json': common,
        'f-alias.json': alias,
    }
    expected_outcomes = {
        'a-manjista.json': 'filled',   # decision record 0002, E1: its demo placeholders are replaced
        'b-dup-a.json': 'imported',
        'c-dup-b.json': 'skipped-existing',
        'd-synonym.json': 'maybe-duplicate',
        'e-common.json': 'maybe-duplicate',
        'f-alias.json': 'maybe-duplicate',
    }
    d = cleanup.fixture_dir(files)
    code, dry_out, _ = cleanup.run([d, '--dry-run'])
    ck.same('identity dry run exits 0', 0, code)
    ck.same('identity dry run writes nothing', [], changed_tables(ctx.start, ctx.snapshot()))
    code, out, batch = cleanup.run([d])
    outcomes = {r['file']: r['outcome'] for r in ctx.rows('SELECT file, outcome FROM ai_import_drug WHERE batch_id = %s ORDER BY id', [batch])}
    ck.same('outcome per file: exact match skipped, synonym/common-name matches held back', expected_outcomes, outcomes)
    ck.same('only one new Drug written', 1, len(ctx.rows('SELECT id FROM drug___single_drug WHERE drug_Name LIKE %s', ['%(Testia %'])))
    for heading in ('filled (1)', 'skipped-existing (1)', 'maybe-duplicate (3)', 'imported (1)'):
        ck.check('dry run and real run agree: %s' % heading,
                 '\n%s\n' % heading in dry_out and '\n%s\n' % heading in out, dry_out + '\n----\n' + out)
    import_cli(['--undo', batch])
    ck.same('undo after the identity batch restores every table', [], changed_tables(ctx.start, ctx.snapshot()))
    ck.done()


# ---- undo never removes what an admin added to an imported Drug ----------------------------

def test_undo_guard(ctx, cleanup, ck):
    d = cleanup.fixture_dir({'testia-guardii.json': manjista_as('Testguard', 'Testia guardii')})
    code, out, batch = cleanup.run([d])
    guard = ctx.rows('SELECT id FROM drug___single_drug WHERE drug_Name = %s', ['Testguard (Testia guardii)'])
    drug_id = int(guard[0]['id'])
    admin_row = cleanup.admin_row('drug___single_drug_names', ctx.execute(
        'INSERT INTO drug___single_drug_names (drug_id, language, name) VALUES (%s, 3, %s)', [drug_id, 'admin added']))
    before_undo = ctx.snapshot()
    code, out = import_cli(['--undo', batch])
    ck.same('undo refuses when an admin added rows to an imported Drug', 1, code)
    ck.check('undo says which rows block it', 'drug___single_drug_names' in out, out)
    ck.same('refused undo changes nothing', [], changed_tables(before_undo, ctx.snapshot()))
    cleanup.delete_admin('drug___single_drug_names', admin_row)
    code, out = import_cli(['--undo', batch])
    ck.same('undo works once the admin row is gone', 0, code)
    ck.same('undo after the guard test restores every table', [], changed_tables(ctx.start, ctx.snapshot()))
    ck.done()


# ---- structured sections: a Manjista copy matches the original -----------------------------

def test_structured_sections(ctx, cleanup, ck):
    structured = ('parts_used', 'natural_content', 'medical_uses', 'medical_uses_notes', 'dosage_forms',
                  'food_forms', 'important_formulations', 'lab_values', 'legal_status',
                  'experimental_pharmacology', 'basic_pharmacology', 'clinical_pharmacology', 'pharmacokinetics',
                  'pharmacodynamics', 'pharmacovigilance')
    section_doc = manjista_as('Testsection', 'Testia sectionii')
    d = cleanup.fixture_dir({'testia-sectionii.json': section_doc})
    code, out, batch = cleanup.run([d])
    ck.same('section copy imports', 0, code)
    copy_id = int(ctx.rows('SELECT id FROM drug___single_drug WHERE drug_Name = %s', ['Testsection (Testia sectionii)'])[0]['id'])
    cp = export_drug(copy_id)
    for section in structured:
        ck.same('copy matches its file: %s' % section, section_doc[section], cp[section])
    for key, table in (('clinical_pharmacology', 'drug___clinical_pharmacology'), ('pharmacokinetics', 'drug___pharmacokinetics')):
        ck.same('Manjista has no %s (precondition)' % key, [], ctx.manjista[key])
        ck.same('blank section writes no rows: %s' % table, [], ctx.rows('SELECT id FROM `%s` WHERE single_drug_id = %%s' % table, [copy_id]))
    import_cli(['--undo', batch])
    ck.same('undo after the section copy restores every table', [], changed_tables(ctx.start, ctx.snapshot()))
    ck.done()


# ---- section rules: note per row, Traditional use label, sources, new part, fixed lists ----

def test_section_rules(ctx, cleanup, ck):
    extra = manjista_as('Testextra', 'Testia extraii')
    who = [{'url': 'https://www.who.int/monograph', 'label': 'WHO'}]
    extra['important_formulations'] = [{'formulation': 'Testarishta', 'parts_used': 'Root', 'system_of_medicine': 'Ayurveda',
                                        'dosage_form_under': '', 'dosage_form_som': '', 'evidence': 'evidence-based', 'notes': [],
                                        'sources': [{'url': 'https://pcimh.gov.in/afi', 'label': 'AFI'}]}]
    extra['natural_content'] = [
        {'type': 1, 'category': 'Alkaloid', 'sub_category': '', 'phyto_chemical': 'Testone',
         'parts_used': 'Root', 'range_of_value': '', 'evidence': 'evidence-based', 'notes': [],
         'sources': [{'url': 'https://pubchem.ncbi.nlm.nih.gov/a', 'label': 'PubChem'},
                     {'url': 'https://www.ncbi.nlm.nih.gov/pmc/b', 'label': 'PMC study'}]},
    ]
    extra['medical_uses'] = [{'medical_use_type': 0, 'type': 1, 'diseases': 'Jwara-Fever', 'disease_condition': '',
                              'part': 'Rhizome', 'roa': 'Oral', 'dosage_form': '', 'dosage': '', 'efficacy': ['Traditional use', 'Traditional use'],
                              'evidence': 'traditional-use', 'evidence_level': 'Classical', 'notes': [],
                              'sources': [{'url': '', 'label': 'Ayu · Charaka Samhita'}, {'url': 'https://pubmed.ncbi.nlm.nih.gov/1/', 'label': 'PMC'}]}]
    no_level = manjista_as('Testnolevel', 'Testia nolevelii')      # evidence-based but no evidence level
    no_level['medical_uses'][0]['evidence'] = 'evidence-based'
    no_level['medical_uses'][0]['efficacy'] = []
    mixed = manjista_as('Testmixed', 'Testia mixedii')              # evidence-based yet labelled Traditional use
    mixed['medical_uses'][0]['evidence'] = 'evidence-based'
    mixed['medical_uses'][0]['efficacy'] = ['Traditional use', 'Clinical evidence']
    extra['pharmacovigilance'] = [
        {'index': 6, 'heading': '', 'sub_heading': '', 'evidence': 'evidence-based', 'sources': copy.deepcopy(who), 'notes': []},
        {'index': 0, 'heading': 'Some other text', 'sub_heading': 'Mild', 'evidence': 'evidence-based', 'sources': copy.deepcopy(who), 'notes': []},
    ]
    bad_index = manjista_as('Testindex', 'Testia indexii')
    bad_index['pharmacovigilance'][0]['index'] = 10
    extra['pharmacodynamics'] = [
        {'heading': '', 'sub_heading': '', 'index_sort': 3, 'evidence': 'evidence-based', 'sources': copy.deepcopy(who), 'notes': []},
        {'heading': 'Kept as written', 'sub_heading': '', 'index_sort': 4, 'evidence': 'evidence-based', 'sources': copy.deepcopy(who), 'notes': []},
    ]
    extra['basic_pharmacology'] = [{'heading': '', 'index_sort': 3, 'evidence': '', 'sources': copy.deepcopy(who), 'notes': []}]
    # decision record 0003, section 13: every pharmacokinetics row carries the section's own columns
    extra['pharmacokinetics'] = [{'heading': '', 'index_sort': 9, 'subject': 'Whole drug',
                                  'evidence_level': '(RCT, Level 1b)', 'evidence': '',
                                  'sources': copy.deepcopy(who), 'notes': []}]
    bad_pd = manjista_as('Testpd', 'Testia pdii')
    bad_pd['pharmacodynamics'][0]['index_sort'] = 14      # the page renders 0-13 only
    bad_basic = manjista_as('Testbasic', 'Testia basicii')
    bad_basic['basic_pharmacology'][0]['index_sort'] = 4  # admin list is 0-3
    bad_lab = manjista_as('Testlab', 'Testia labii')
    bad_lab['lab_values'][0]['type'] = 'Smell Test'
    bad_legal = manjista_as('Testlegal', 'Testia legalii')
    bad_legal['legal_status'][0]['authority'] = 'WHO'
    bad_reliability = manjista_as('Testrel', 'Testia relii')
    bad_reliability['medical_uses'][0]['efficacy'] = ['Very strong']
    d = cleanup.fixture_dir({'a-extra.json': extra, 'b-lab.json': bad_lab, 'c-legal.json': bad_legal, 'd-rel.json': bad_reliability,
                             'e-nolevel.json': no_level, 'f-mixed.json': mixed, 'g-index.json': bad_index, 'h-pd.json': bad_pd,
                             'i-basic.json': bad_basic})
    code, out, batch = cleanup.run([d])
    outcomes = {r['file']: r['outcome'] for r in ctx.rows('SELECT file, outcome FROM ai_import_drug WHERE batch_id = %s ORDER BY id', [batch])}
    # ticket 19: a legal status may name any official list (authority is free text), so c-legal imports
    ck.same('values outside the fixed lists, or evidence that disagrees with Reliability, make the Drug invalid',
            {'a-extra.json': 'imported', 'b-lab.json': 'invalid', 'c-legal.json': 'imported', 'd-rel.json': 'invalid',
             'e-nolevel.json': 'invalid', 'f-mixed.json': 'invalid', 'g-index.json': 'invalid', 'h-pd.json': 'invalid',
             'i-basic.json': 'invalid'}, outcomes)
    ck.check('report says which Reliability value is unknown', 'Very strong' in out, out)
    extra_id = int(ctx.rows('SELECT id FROM drug___single_drug WHERE drug_Name = %s', ['Testextra (Testia extraii)'])[0]['id'])
    got = export_drug(extra_id)
    blank_note = {'heading': '', 'html': '', 'photo': '', 'photo_tag': '', 'evidence': '', 'sources': []}
    ck.same('a row without notes gets one blank note (the pages INNER JOIN notes)', [blank_note], got['important_formulations'][0]['notes'])
    mu = got['medical_uses'][0]
    ck.same('row without a reference column: first source -> its note link, further sources -> ai_note_source', [
        [{'url': 'https://pubchem.ncbi.nlm.nih.gov/a', 'label': 'PubChem'},
         {'url': 'https://www.ncbi.nlm.nih.gov/pmc/b', 'label': 'PMC study'}], '',
    ], [got['natural_content'][0]['notes'][0]['sources'], got['natural_content'][0]['notes'][0]['html']])
    ck.same('traditional-use claim keeps one Reliability "Traditional use" (no duplicates)', [['Traditional use'], 'traditional-use'], [mu['efficacy'], mu['evidence']])
    ck.same('new part is created and used', 'Rhizome', mu['part'])
    ck.same('pharmacovigilance heading comes from its index, whatever the file says', [
        [6, 'Precautions /Warning (with Other Medicines)', ''],
        [0, 'Side Effects', 'Mild'],
    ], [[r['index'], r['heading'], r['sub_heading']] for r in got['pharmacovigilance']])
    ck.same('blank pharmacology heading -> admin heading for its index; a written heading is kept', [
        [3, 'Dose-Response Relationship'], [4, 'Kept as written'], [3, 'Routes Of Administration'], [9, 'Plasma Half Life(t 1/2)'],
    ], [[r['index_sort'], r['heading']] for r in got['pharmacodynamics'] + got['basic_pharmacology'] + got['pharmacokinetics']])
    ck.same('first source -> referene, further sources -> the note\'s sources (ai_note_source)', [
        [{'url': '', 'label': 'Ayu · Charaka Samhita'}],
        [{'url': 'https://pubmed.ncbi.nlm.nih.gov/1/', 'label': 'PMC'}], '',
    ], [mu['sources'], mu['notes'][0]['sources'], mu['notes'][0]['html']])
    ck.same('decision record 0003, Medical uses: the SOM-Reference reaches the admin Reference column as written, the '
            'Evidence Level its own column', [['Ayu · Charaka Samhita', 'Classical']],
            [[r['referene'], r['evidence_level']] for r in ctx.rows('SELECT referene, evidence_level FROM drug___medical_uses'
                                                                     ' WHERE single_drug_id = %s', [extra_id])])
    ck.same('and the export reads it back', 'Classical', mu['evidence_level'])

    # undo refuses while an admin note hangs off an imported row
    nc_id = int(ctx.rows('SELECT id FROM drug___natural_content WHERE single_drug_id = %s', [extra_id])[0]['id'])
    admin_note = cleanup.admin_row('notes', ctx.execute(
        'INSERT INTO notes (heading, notes, ref_tableName, ref_id, context) VALUES (%s, %s, %s, %s, %s)',
        ['admin', '<p>x</p>', 'drug___natural_content', nc_id, 'NATURAL CONTENT']))
    code, out = import_cli(['--undo', batch])
    ck.same('undo refuses when an admin added a note to an imported row', 1, code)
    ck.check('undo names the notes table', 'notes' in out, out)
    cleanup.delete_admin('notes', admin_note)
    code, out = import_cli(['--undo', batch])
    ck.same('undo works once the admin note is gone', 0, code)
    ck.same('undo after the section rules batch restores every table (new part removed too)', [], changed_tables(ctx.start, ctx.snapshot()))
    ck.done()


# ---- per-Drug undo: --undo <batch> --drug <id> removes only that Drug's rows ----------------

def neem_clinical_fill():
    """A Manjista copy that, as Azadirachta indica, fills Neem (Drug 4) with one clinical pharmacology row."""
    fill = allowlisted(load_manjista())
    fill['drug']['scientific_name'] = 'Azadirachta indica'
    fill['drug']['common_name'] = ''
    for lang in list(fill['names']):
        fill['names'][lang] = []
    for key in DRUG_SECTIONS:
        fill[key] = []
    fill['clinical_pharmacology'] = [{'heading': 'Randomised trial', 'subject': '', 'preparation': '', 'route': '', 'evidence_base': '', 'evidence_level': '', 'grade_basis': '', 'conclusion': '', 'evidence': '', 'sources': [],
                                      'notes': [{'heading': 'Trial', 'html': '<p>Test trial.</p>', 'photo': '', 'photo_tag': '', 'evidence': '',
                                                 'sources': [{'url': 'https://pubmed.ncbi.nlm.nih.gov/999/', 'label': 'PubMed'}]}]}]
    return fill


def test_per_drug_undo(ctx, cleanup, ck):
    pa = manjista_as('Testundoa', 'Testia undoaii')
    pb = manjista_as('Testundob', 'Testia undobii')
    pa['medical_uses'][0]['part'] = 'Testpartia'   # a new part: created while importing A, used by B too
    pb['medical_uses'][0]['part'] = 'Testpartia'
    neem_fill = neem_clinical_fill()               # and a fill onto Neem (Drug 4)
    neem_before = export_drug(4)
    code, out, batch = cleanup.run([cleanup.fixture_dir({'a-undo.json': pa, 'b-undo.json': pb, 'c-neem.json': neem_fill})])
    id_a = int(ctx.rows('SELECT id FROM drug___single_drug WHERE drug_Name = %s', ['Testundoa (Testia undoaii)'])[0]['id'])
    id_b = int(ctx.rows('SELECT id FROM drug___single_drug WHERE drug_Name = %s', ['Testundob (Testia undobii)'])[0]['id'])
    ck.same('the batch imported two Drugs and filled Neem', ['imported', 'imported', 'filled'],
            col(ctx.rows('SELECT outcome FROM ai_import_drug WHERE batch_id = %s ORDER BY file', [batch]), 'outcome'))
    a_before = export_drug(id_a)
    code, out = import_cli(['--undo', batch, '--drug', id_a])
    ck.same('per-Drug undo refuses while another Drug of the batch uses a part this Drug added', 1, code)
    ck.check('says the part blocks it', 'part' in out, out)

    # an admin row on the Drug blocks its per-Drug undo, as it blocks a batch undo
    admin_name = cleanup.admin_row('drug___single_drug_names', ctx.execute(
        'INSERT INTO drug___single_drug_names (drug_id, language, name) VALUES (%s, 3, %s)', [id_b, 'Admin name']))
    code, out = import_cli(['--undo', batch, '--drug', id_b])
    ck.same('per-Drug undo refuses while an admin row hangs off the Drug', 1, code)
    ck.check('names the table', 'drug___single_drug_names' in out, out)
    cleanup.delete_admin('drug___single_drug_names', admin_name)

    code, out = import_cli(['--undo', batch, '--drug', id_b])
    ck.same('per-Drug undo of the other Drug works', 0, code)
    ck.same('it removes that Drug', [], ctx.rows('SELECT id FROM drug___single_drug WHERE id = %s', [id_b]))
    ck.same('and leaves the rest of the batch as it was', a_before, export_drug(id_a))
    ck.same('the Drug is marked undone, the batch is not', [True, None], [
        ctx.rows('SELECT undone_at FROM ai_import_drug WHERE batch_id = %s AND drug_id = %s', [batch, id_b])[0]['undone_at'] is not None,
        ctx.rows('SELECT undone_at FROM ai_import_batch WHERE id = %s', [batch])[0]['undone_at']])
    code, out = import_cli(['--undo', batch, '--drug', id_b])
    ck.same('a Drug cannot be undone twice', 1, code)
    code, out = import_cli(['--undo', batch, '--drug', '999999'])
    ck.same('a Drug the batch did not write is refused', 1, code)
    code, out = import_cli(['--drug', id_a])
    ck.same('--drug needs --undo', 1, code)

    # a filled Drug: per-Drug undo removes only what the fill added
    code, out = import_cli(['--undo', batch, '--drug', '4'])
    ck.same('per-Drug undo of a filled Drug works', 0, code)
    ck.same('Neem is back as it was', neem_before, export_drug(4))

    # replacing a Drug: after its per-Drug undo, its file imports again as a new Drug
    code, out, batch2 = cleanup.run([cleanup.fixture_dir({'b-undo.json': pb})])
    ck.same('the undone Drug imports again as new', ['imported'],
            col(ctx.rows('SELECT outcome FROM ai_import_drug WHERE batch_id = %s', [batch2]), 'outcome'))
    ck.check('with a new id', int(ctx.rows('SELECT id FROM drug___single_drug WHERE drug_Name = %s', ['Testundob (Testia undobii)'])[0]['id']) != id_b)
    code, out = import_cli(['--undo', batch])
    ck.same('a full undo refuses while the new import uses the part the batch added', 1, code)
    code, out = import_cli(['--undo', batch2])
    ck.same('the new import undoes', 0, code)

    # a full undo after per-Drug undos removes what is left and marks the batch
    code, out = import_cli(['--undo', batch])
    ck.same('a full undo after per-Drug undos removes the rest', 0, code)
    ck.same('it removes the remaining Drug', [], ctx.rows('SELECT id FROM drug___single_drug WHERE id = %s', [id_a]))
    ck.check('and marks the batch undone', ctx.rows('SELECT undone_at FROM ai_import_batch WHERE id = %s', [batch])[0]['undone_at'] is not None)
    ck.same('per-Drug and full undo together restore every table (new part removed too)', [], changed_tables(ctx.start, ctx.snapshot()))
    ck.done()


# ---- fill per heading: a fixed-heading section the Drug already has gets only its empty headings ----

def neem_pd(indexes, text):
    doc = allowlisted(load_manjista())
    doc['drug']['scientific_name'] = 'Azadirachta indica'
    doc['drug']['common_name'] = ''
    for lang in list(doc['names']):
        doc['names'][lang] = []
    for key in DRUG_SECTIONS:
        doc[key] = []
    for i in indexes:
        doc['pharmacovigilance'].append({'heading': '', 'sub_heading': '', 'index': i, 'evidence': 'evidence-based',
                                         'sources': [{'url': 'https://pubmed.ncbi.nlm.nih.gov/8%d/' % i, 'label': 'PubMed'}, {'url': 'https://www.who.int/m', 'label': 'WHO'}],
                                         'notes': [{'heading': '', 'html': '<p>%s PV %d</p>' % (text, i), 'photo': '', 'photo_tag': '', 'evidence': 'evidence-based',
                                                    'sources': [{'url': 'https://pubmed.ncbi.nlm.nih.gov/8%d/' % i, 'label': 'PubMed'}]}]})
        doc['pharmacodynamics'].append({'heading': '', 'sub_heading': '', 'index_sort': i, 'evidence': 'evidence-based',
                                        'sources': [{'url': 'https://pubmed.ncbi.nlm.nih.gov/7%d/' % i, 'label': 'PubMed'}],
                                        'notes': [{'heading': '', 'html': '<p>%s %d</p>' % (text, i), 'photo': '', 'photo_tag': '', 'evidence': 'evidence-based',
                                                   'sources': [{'url': 'https://pubmed.ncbi.nlm.nih.gov/7%d/' % i, 'label': 'PubMed'}]}]})
    return doc


def test_fill_per_heading(ctx, cleanup, ck):
    code, out, batch_h1 = cleanup.run([cleanup.fixture_dir({'azadirachta-indica.json': neem_pd([0], 'Mechanism')})])
    neem_h1 = export_drug(4)
    ck.same("a first fill writes Neem's mechanism of action", [0], col(neem_h1['pharmacodynamics'], 'index_sort'))
    code, out, batch_h2 = cleanup.run([cleanup.fixture_dir({'azadirachta-indica.json': neem_pd([0, 6], 'Second')})])
    ck.same('a second file onto the same section is a fill', ['filled'],
            col(ctx.rows('SELECT outcome FROM ai_import_drug WHERE batch_id = %s', [batch_h2]), 'outcome'))
    neem_h2 = export_drug(4)
    ck.check('the report names the heading by its text', 'Drug Interactions' in out, out)
    ck.same('only the empty heading is written (Drug Interactions, 6); the existing mechanism row is untouched',
            [neem_h1['pharmacodynamics'][0], 6], [neem_h2['pharmacodynamics'][0], neem_h2['pharmacodynamics'][1]['index_sort']])
    ck.same('pharmacovigilance too (keyed by index): only the empty heading 6 is added',
            [neem_h1['pharmacovigilance'][0], 6], [neem_h2['pharmacovigilance'][0], neem_h2['pharmacovigilance'][1]['index']])
    skip = ('pharmacodynamics', 'pharmacovigilance')
    ck.same('nothing else of Neem changes', {k: v for k, v in neem_h1.items() if k not in skip},
            {k: v for k, v in neem_h2.items() if k not in skip})
    code, out, batch_h3 = cleanup.run([cleanup.fixture_dir({'azadirachta-indica.json': neem_pd([0, 6], 'Third')})])
    ck.same('a file with only headings Neem already has fills nothing', ['skipped-complete'],
            col(ctx.rows('SELECT outcome FROM ai_import_drug WHERE batch_id = %s', [batch_h3]), 'outcome'))
    import_cli(['--undo', batch_h3])
    code, out = import_cli(['--undo', batch_h2, '--drug', '4'])
    ck.same('per-Drug undo of a heading fill works', 0, code)
    ck.same('and leaves Neem as after the first fill', neem_h1, export_drug(4))
    import_cli(['--undo', batch_h1])
    ck.same('undoing the heading fills restores every table', [], changed_tables(ctx.start, ctx.snapshot()))
    ck.done()


# ---- a name row left behind by a deleted Drug does not make a file "existing" --------------

def test_orphan_name(ctx, cleanup, ck):
    orphan_name = cleanup.admin_row('drug___single_drug_names', ctx.execute(
        'INSERT INTO drug___single_drug_names (drug_id, language, name) VALUES (999999, 1, %s)', ['Testia orphanii']))
    d = cleanup.fixture_dir({'testia-orphanii.json': manjista_as('Testorphan', 'Testia orphanii')})
    code, out, _ = cleanup.run([d, '--dry-run'])
    cleanup.delete_admin('drug___single_drug_names', orphan_name)
    ck.check('scientific name of a deleted Drug: imported as new, not filled', re.search(r'^imported \(1\)' + NL + '  Testorphan', out, re.M) is not None, out)
    ck.same('orphan test leaves every table unchanged', [], changed_tables(ctx.start, ctx.snapshot()))
    ck.done()


# ---- fill mode: a full Manjista file onto the demo's Manjista: only its demo placeholders go ----

def test_fill_complete_manjista(ctx, manjista_researched, manjista_placeholder, cleanup, ck):
    """Decision record 0002: the demo Manjista's placeholders ("Demo disease B", "Placeholder mechanism of action
    (demo).", an example.invalid link ...) are removed (E1); every row of the file is a duplicate of an admin row, so
    nothing is added (E2); undo puts the placeholders back exactly."""
    fill = allowlisted(load_manjista())
    fill['medical_uses'][0]['efficacy'] = ['Very strong']   # a duplicate of an admin row: never written, so never checked
    manjista_before = export_drug(1)
    assert admin_rows.placeholders(manjista_before), 'the demo Manjista has its placeholders'
    d = cleanup.fixture_dir({'rubia-cordifolia.json': fill})
    code, out, batch = cleanup.run([d])
    ck.same('Manjista file onto Manjista: its placeholders are replaced', ['filled'],
            col(ctx.rows('SELECT outcome FROM ai_import_drug WHERE batch_id = %s', [batch]), 'outcome'))
    ck.check('the report lists the placeholders and the admin fixes',
             'Demo placeholders replaced' in out and 'Admin fixes' in out and 'Demo disease B' in out, out)
    ck.same('Manjista without its placeholders, nothing else changed', admin_rows.without_placeholders(manjista_before),
            export_drug(1))
    import_cli(['--undo', batch])
    ck.same('undo puts every placeholder back', manjista_before, export_drug(1))
    ck.same('undo restores every table', [], changed_tables(ctx.start, ctx.snapshot()))
    ck.done()


# ---- fill mode: an existing Drug gets only the section it lacks (Neem, untouched by the pilot) ----

def test_fill_missing_section(ctx, cleanup, ck):
    fill = allowlisted(load_manjista())
    fill['drug']['scientific_name'] = 'Azadirachta indica'
    fill['drug']['common_name'] = ''        # a common name would fill Neem's empty language 0
    for lang in list(fill['names']):
        fill['names'][lang] = []            # names are covered by the stub test below
    for key in DRUG_SECTIONS:
        if key != 'natural_content':        # Neem already has natural content: only rows it lacks are added (0002, E2)
            fill[key] = []
    fill['clinical_pharmacology'] = [{'heading': 'Randomised trial', 'subject': '', 'preparation': '', 'route': '', 'evidence_base': '', 'evidence_level': '', 'grade_basis': '', 'conclusion': '', 'evidence': '', 'sources': [],   # export carries evidence for medical uses only
                                      'notes': [{'heading': 'Trial', 'html': '<p>Test trial.</p>', 'photo': '', 'photo_tag': '', 'evidence': '',
                                                 'sources': [{'url': 'https://pubmed.ncbi.nlm.nih.gov/999/', 'label': 'PubMed'}]}]}]
    neem_before = export_drug(4)
    d = cleanup.fixture_dir({'azadirachta-indica.json': fill})
    code, out, batch = cleanup.run([d])
    ck.same('file onto an existing Drug: filled', ['filled'], col(ctx.rows('SELECT outcome FROM ai_import_drug WHERE batch_id = %s', [batch]), 'outcome'))
    neem_after = export_drug(4)
    for key, value in neem_before.items():
        if key not in ('clinical_pharmacology', 'natural_content'):
            ck.same("fill keeps Neem's %s as it was" % key, value, neem_after[key])
    # Neem's natural content is two demo placeholders ("Demo alkaloid compound"): replaced by the file's rows (0002, E1)
    admin_nc = admin_rows.without_placeholders(neem_before)['natural_content']
    ck.same("Neem's real natural content rows (none: only placeholders) stay first and unchanged (0002, E2)", admin_nc,
            neem_after['natural_content'][:len(admin_nc)])
    ck.same('no placeholder is left', [], admin_rows.placeholders(neem_after))
    added = [r['phyto_chemical'] for r in neem_after['natural_content'][len(admin_nc):]]
    ck.same("the file's natural content rows are added", [r['phyto_chemical'] for r in admin_rows.without_placeholders(fill)['natural_content']],
            added)
    ck.same('fill adds the section Neem lacked', fill['clinical_pharmacology'], neem_after['clinical_pharmacology'])
    ck.same('fill touches only the new rows, the replaced placeholders, their notes and the log',
            ['drug___clinical_pharmacology', 'drug___natural_content', 'logs', 'notes'],
            changed_tables(ctx.start, ctx.snapshot()))
    clinical_id = int(ctx.rows('SELECT id FROM drug___clinical_pharmacology WHERE single_drug_id = %s', [4])[0]['id'])
    # an admin edit elsewhere on the Drug: a description note
    admin_on_old = cleanup.admin_row('notes', ctx.execute(
        'INSERT INTO notes (heading, notes, ref_tableName, ref_id, context) VALUES (%s, %s, %s, %s, %s)',
        ['admin', '<p>x</p>', 'drug___single_drug', 4, 'SINGLE DRUG NOTES']))
    admin_on_new = cleanup.admin_row('notes', ctx.execute(
        'INSERT INTO notes (heading, notes, ref_tableName, ref_id, context) VALUES (%s, %s, %s, %s, %s)',
        ['admin', '<p>x</p>', 'drug___clinical_pharmacology', clinical_id, 'CLINICAL PHARMACOLOGY']))
    code, out = import_cli(['--undo', batch])
    ck.same('undo of a fill batch refuses while an admin note hangs off a filled row', 1, code)
    cleanup.delete_admin('notes', admin_on_new)
    code, out = import_cli(['--undo', batch])
    ck.same('admin edits elsewhere on the Drug do not block undo of a fill batch', 0, code)
    ck.same('undo of a fill batch leaves admin rows alone', 1, len(ctx.rows('SELECT id FROM notes WHERE id = %s', [admin_on_old])))
    cleanup.delete_admin('notes', admin_on_old)
    ck.same('undo of a fill batch removes only the filled rows', [], changed_tables(ctx.start, ctx.snapshot()))
    ck.done()


# ---- fill mode onto a stub: Tulsi, a demo Drug the pilot does not fill (scientific name with author) ----

def test_fill_stub(ctx, cleanup, ck):
    ash = manjista_as('Tulsi', 'Ocimum tenuiflorum L.')
    ash['drug']['family'] = 'Solanaceae'
    stub_sql = 'SELECT drug_Name, family_Name, origin, icon_Image FROM drug___single_drug WHERE id = %s'
    ash_row_before = ctx.rows(stub_sql, [3])
    ash_before = export_drug(3)
    d = cleanup.fixture_dir({'ocimum-tenuiflorum.json': ash})
    code, out, batch = cleanup.run([d])
    ck.same('"Ocimum tenuiflorum L." fills the existing Tulsi', [{'outcome': 'filled', 'drug_id': 3}],
            ctx.rows('SELECT outcome, drug_id FROM ai_import_drug WHERE batch_id = %s', [batch]))
    ck.same('stub Drug row (name, family, origin, icon) unchanged', ash_row_before, ctx.rows(stub_sql, [3]))
    ash_after = export_drug(3)
    real_before = admin_rows.without_placeholders(ash_before)   # Tulsi's demo placeholders count as empty (0002, E1)
    for key in DRUG_SECTIONS:
        if real_before[key]:
            ck.same('stub: filled section %s left as it was' % key, real_before[key], ash_after[key][:len(real_before[key])])
        else:
            ck.same('stub: empty (or placeholder-only) section %s filled from the file' % key, ash[key], ash_after[key])
    ck.same('stub: scientific name unchanged', ['Ocimum tenuiflorum'], [ash_after['drug']['scientific_name']] + list(ash_after['drug']['synonyms']))
    ck.same('stub: empty languages filled (common name first, Sanskrit from the file)',
            [['Tulsi'], col(ash['names']['2'], 'value')],
            [col(ash_after['names']['0'], 'value'), col(ash_after['names']['2'], 'value')])
    ck.check('report lists the filled stub under the placeholder image (it has no icon)',
             re.search(r'^Using the placeholder image.*' + NL + '(  .*' + NL + ')*  Tulsi \\[Drug 3\\]', out, re.M) is not None, out)
    import_cli(['--undo', batch])
    ck.same('undo after filling the stub restores every table', [], changed_tables(ctx.start, ctx.snapshot()))
    ck.done()


# ---- maybe-duplicate, not-enough-evidence, allowlist, HTML ---------------------------------

def test_safety(ctx, cleanup, ck):
    brahmi = manjista_as('Brahmi', 'Testia brahmii')                     # demo has a Drug named Brahmi
    no_family = manjista_as('Testnofam', 'Testia nofamii')
    no_family['drug']['family'] = ''
    no_core = manjista_as('Testnocore', 'Testia nocorii')
    no_core['drug']['sources'] = [{'url': 'https://www.planetayurveda.com/x', 'label': 'Not allowlisted'}]
    no_section = manjista_as('Testnosection', 'Testia nosectionii')
    for key in DRUG_SECTIONS:
        no_section[key] = []
    clean = manjista_as('Testclean', 'Testia cleanii')
    clean['natural_content'][0]['sources'] = [{'url': 'https://www.planetayurveda.com/a', 'label': 'Not allowlisted'}]
    clean['natural_content'][0]['notes'][0]['sources'] = []
    clean['natural_content'][1]['sources'] = [{'url': 'https://www.planetayurveda.com/b', 'label': 'Not allowlisted'},
                                              {'url': 'https://pubmed.ncbi.nlm.nih.gov/7/', 'label': 'PubMed'}]
    clean['natural_content'][1]['notes'][0]['sources'] = []   # the row's own source covers its note
    clean['natural_content'][2]['sources'] = []               # supported only by its first note ...
    clean['natural_content'][2]['notes'].append({'heading': 'Uncited', 'html': '<p>No source.</p>', 'photo': '',
                                                 'photo_tag': '', 'evidence': '', 'sources': []})   # ... so this note has nothing behind it
    clean['lab_values'][0]['sources'] = [{'url': 'https://www.wikidata.org/wiki/Q1', 'label': 'Wikidata'}]
    for nt in clean['lab_values'][0]['notes']:
        nt['sources'] = []                                       # Wikidata counts for names and taxonomy only
    clean['names']['2'][0]['sources'] = [{'url': 'https://www.wikidata.org/wiki/Q2', 'label': 'Wikidata'}]
    clean['description'] = [
        {'heading': 'Dirty', 'evidence': 'evidence-based', 'photo': '', 'photo_tag': '',
         'sources': [{'url': 'https://www.who.int/m', 'label': 'WHO'}],
         'html': '<p onclick="x()">Hi<script>alert(1)</script> <strong>b</strong><img src="x"> <a href="javascript:alert(1)">j</a> '
                 '<a href="https://www.who.int/m" target="_blank" class="c">w</a> <span style="color:red">c</span> '
                 '<span style="text-decoration: underline;">u</span> <em>e</em><sup>2</sup><!-- c --></p><div>d</div>'},
        {'heading': 'Broken', 'evidence': 'evidence-based', 'photo': '', 'photo_tag': '',
         'sources': [{'url': 'https://www.who.int/m', 'label': 'WHO'}],
         'html': '<p><b><i>x</b>y</i> <span style="text-decoration: underline;">u<span class="f">v</span>w</span> <!-- open <img src=x onerror=alert(1)'},
        {'heading': 'Plain http', 'html': '<p>Not https.</p>', 'evidence': 'evidence-based', 'photo': '', 'photo_tag': '',
         'sources': [{'url': 'http://pubmed.ncbi.nlm.nih.gov/8/', 'label': 'PubMed over http'}]},
    ]
    d = cleanup.fixture_dir({'a-brahmi.json': brahmi, 'b-nofamily.json': no_family, 'c-nocore.json': no_core,
                             'd-nosection.json': no_section, 'e-clean.json': clean})
    code, out, batch = cleanup.run([d])
    outcomes = {r['file']: r['outcome'] for r in ctx.rows('SELECT file, outcome FROM ai_import_drug WHERE batch_id = %s ORDER BY id', [batch])}
    ck.same('maybe-duplicate and not-enough-evidence outcomes', {'a-brahmi.json': 'maybe-duplicate', 'b-nofamily.json': 'not-enough-evidence',
                                                                  'c-nocore.json': 'not-enough-evidence', 'd-nosection.json': 'not-enough-evidence',
                                                                  'e-clean.json': 'imported'}, outcomes)
    ck.same('only the clean Drug was written', ['Testclean (Testia cleanii)'],
            col(ctx.rows('SELECT drug_Name FROM drug___single_drug WHERE drug_Name LIKE %s', ['%(Testia %']), 'drug_Name'))
    ck.check('report lists the not-enough-evidence Drugs', re.search(r'^not-enough-evidence \(3\)', out, re.M) is not None, out)
    ck.check('report says how many claims were blanked', re.search(r'Testclean.*4 claim\(s\) blanked', out) is not None, out)
    clean_id = int(ctx.rows('SELECT id FROM drug___single_drug WHERE drug_Name = %s', ['Testclean (Testia cleanii)'])[0]['id'])
    got = export_drug(clean_id)
    ck.same('row with only a non-allowlisted source is blanked', len(clean['natural_content']) - 1, len(got['natural_content']))
    ck.same('non-allowlisted source dropped, allowlisted one kept (as the note link)',
            [{'url': 'https://pubmed.ncbi.nlm.nih.gov/7/', 'label': 'PubMed'}], got['natural_content'][0]['notes'][0]['sources'])
    ck.same("note citing only an http source is blanked; the others are cleaned to the editor's tags", [
        '<p>Hi <strong>b</strong> j <a href="https://www.who.int/m" target="_blank">w</a> c <span style="text-decoration: underline;">u</span> <em>e</em><sup>2</sup></p>d',
        '<p><b><i>x</i></b>y <span style="text-decoration: underline;">uvw</span> &lt;!-- open &lt;img src=x onerror=alert(1)</p>',
    ], col(got['description'], 'html'))
    ck.same('in a row supported by one note, a note without a source is blanked', 1, len(got['natural_content'][1]['notes']))
    ck.same('Wikidata does not count for a lab value', len(clean['lab_values']) - 1, len(got['lab_values']))
    ck.same('Wikidata counts for a name', clean['names']['2'][0]['value'], got['names']['2'][0]['value'])
    import_cli(['--undo', batch])
    ck.same('undo after the safety batch restores every table', [], changed_tables(ctx.start, ctx.snapshot()))
    ck.done()

# ---- decision record 0002, E11: the Admin check's actions, applied and undone -------------------

def test_admin_check_actions(ctx, manjista_researched, cleanup, ck):
    fill = allowlisted(load_manjista())
    fill['lab_values'] = []   # else the AI copy of the removed lab row would take its place (E11: no longer a duplicate)
    before = export_drug(1)
    lab = ctx.rows('SELECT id FROM drug___lab_values WHERE single_drug_id = 1 ORDER BY id')[0]['id']
    dose = ctx.rows('SELECT id FROM drug___dosage_form WHERE single_drug_id = 1 ORDER BY id')[0]['id']
    other = ctx.rows('SELECT id FROM drug___natural_content WHERE single_drug_id <> 1 ORDER BY id LIMIT 1')[0]['id']
    actions = {'file': 'rubia-cordifolia.json', 'drug_id': 1, 'actions': [
        {'path': 'lab_values[0]', 'table': 'drug___lab_values', 'id': lab, 'do': 'delete', 'reason': 'test: unsupported'},
        {'path': 'dosage_forms[0]', 'table': 'drug___dosage_form', 'id': dose, 'do': 'blank', 'columns': ['dosage'],
         'reason': 'test: dose unsupported'},
        {'path': 'natural_content[9]', 'table': 'drug___natural_content', 'id': other, 'do': 'delete', 'reason': 'another Drug'}],
        'no_source': [{'path': 'medical_uses[0]', 'text': 'Improve skin colour', 'reason': 'nothing found'}]}
    d = cleanup.fixture_dir({'rubia-cordifolia.json': fill, 'rubia-cordifolia.admin.json': actions})
    code, out, batch = cleanup.run([d])
    after = export_drug(1)
    ck.check('report lists the removed rows and the rows with no source found',
             'Admin check: admin rows removed' in out and 'no source found' in out and 'Improve skin colour' in out, out)
    ck.same('the unsupported lab row is removed', len(before['lab_values']) - 1, len(after['lab_values']))
    ck.same('the unsupported dose is blanked, the row stays', '', after['dosage_forms'][0]['dosage'])
    ck.same("an action on another Drug's row is ignored", 1, len(ctx.rows('SELECT id FROM drug___natural_content WHERE id = %s', [other])))
    import_cli(['--undo', batch])
    ck.same('undo restores the admin rows exactly', before, export_drug(1))
    ck.same('undo restores every table', [], changed_tables(ctx.start, ctx.snapshot()))
    ck.done()


# ---- decision record 0002, E1 (7 Dec): stored as the Admin stores it --------------------------

def django_ready():
    """The public site (web/) importable, as tests/web sets it up."""
    web = os.path.join(DEMO, 'web')
    if web not in sys.path:
        sys.path.insert(0, web)
    os.environ.setdefault('DJANGO_SETTINGS_MODULE', 'ayushman.settings')
    import django
    django.setup()


def page_lab_tables(drug_id, ctx):
    """The lab value rows the public Drug page shows, table by table (drugs.views, on the page's own query)."""
    django_ready()
    from drugs import sql
    from drugs.views import _lab_value_groups
    found = ctx.rows(sql.SECTION_LAB_VALUES__QUERY_SELECT_DRUG___LAB_VALUES.replace('?', '%s'), [drug_id])
    return [[r['test_name'] for r in table] for table in _lab_value_groups(found)]


def lab_row(lab_type, test, index_sort):
    who = [{'url': 'https://www.who.int/monograph', 'label': 'WHO'}]
    return {'type': lab_type, 'part_used': 'Root', 'test_for': test, 'test_name': test, 'reference_value': 'NMT 5%',
            'index_sort': index_sort, 'evidence': 'evidence-based', 'sources': copy.deepcopy(who), 'notes': []}


def test_lab_values_stored_as_admin(ctx, cleanup, ck):
    doc = manjista_as('Teststore', 'Testia storeii')
    # a running number, as round 4 wrote it: the page showed only the last row of each type
    doc['lab_values'] = [lab_row('Physical Test', 'Total ash', 0), lab_row('Physical Test', 'Acid-insoluble ash', 1),
                         lab_row('Physical Test', 'Foreign matter', 2), lab_row('Chemical Test', 'Tannins', 3),
                         lab_row('Quantitative Microscopy', 'Palisade ratio', 4)]
    d = cleanup.fixture_dir({'testia-storeii.json': doc})
    code, out, batch = cleanup.run([d])
    ck.same('lab copy imports', 0, code)
    drug_id = int(ctx.rows('SELECT id FROM drug___single_drug WHERE drug_Name = %s', ['Teststore (Testia storeii)'])[0]['id'])
    ck.same('index_sort comes from the test type, as the Admin form sets it', [0, 0, 0, 1, 7],
            [int(r['index_sort']) for r in ctx.rows('SELECT index_sort FROM drug___lab_values WHERE single_drug_id = %s ORDER BY id', [drug_id])])
    ck.same('the public page shows every lab value',
            [['Total ash', 'Acid-insoluble ash', 'Foreign matter'], ['Tannins'], ['Palisade ratio']], page_lab_tables(drug_id, ctx))
    import_cli(['--undo', batch])
    ck.same('undo restores every table', [], changed_tables(ctx.start, ctx.snapshot()))
    ck.done()


def formulation(name, system):
    who = [{'url': 'https://www.who.int/monograph', 'label': 'WHO'}]
    return {'formulation': name, 'parts_used': 'Root', 'system_of_medicine': system, 'dosage_form_under': '',
            'dosage_form_som': '', 'evidence': 'evidence-based', 'sources': copy.deepcopy(who), 'notes': []}


def page_systems(drug_id, ctx):
    """The system of medicine the public Drug page shows for each formulation (its section template, on the page's
    own query), in page order."""
    django_ready()
    from django.template.loader import get_template
    from drugs import sql
    found = ctx.rows(sql.SQL_QUERYS_DRUGS__QUERY_SELECT_IMPORTANT_FORMULATIONS.replace('?', '%s'), [drug_id])
    html = get_template('drugs/sections/important_formulations.html').render({'formulations': found})
    return re.findall(r'<td><font color="[^"]*">([^<]+)</font></td>', html)


def test_system_of_medicine_stored_as_code(ctx, cleanup, ck):
    doc = manjista_as('Testsystem', 'Testia systemii')
    doc['important_formulations'] = [formulation('Testarishta', 'Ayurveda'), formulation('Test chooranam', 'Siddha'),
                                     formulation('Test majoon', 'Unani'), formulation('Test tincture', 'Homeopathy')]
    d = cleanup.fixture_dir({'testia-systemii.json': doc})
    code, out, batch = cleanup.run([d])
    ck.same('formulation copy imports', 0, code)
    drug_id = int(ctx.rows('SELECT id FROM drug___single_drug WHERE drug_Name = %s', ['Testsystem (Testia systemii)'])[0]['id'])
    ck.same("system_of_medicine is the Admin's code", ['0', '2', '3', '1'],
            col(ctx.rows('SELECT system_of_medicine FROM drug___important_formulations WHERE single_drug_id = %s ORDER BY id', [drug_id]),
                'system_of_medicine'))
    ck.same('the public page shows each real system, in the owner\'s order (decision record 0003)',
            ['Ayurveda', 'Siddha', 'Unani', 'Homeopathy'], page_systems(drug_id, ctx))
    ck.same('the export gives the names back', ['Ayurveda', 'Siddha', 'Unani', 'Homeopathy'],
            col(export_drug(drug_id)['important_formulations'], 'system_of_medicine'))
    import_cli(['--undo', batch])
    ck.same('undo restores every table', [], changed_tables(ctx.start, ctx.snapshot()))
    ck.done()


def test_repair_stored_values(ctx, cleanup, ck):
    doc = manjista_as('Testrepair', 'Testia repairii')
    doc['lab_values'] = [lab_row('Physical Test', 'Total ash', 0), lab_row('Physical Test', 'Foreign matter', 0)]
    doc['important_formulations'] = [formulation('Test majoon', 'Unani')]
    d = cleanup.fixture_dir({'testia-repairii.json': doc})
    code, out, batch = cleanup.run([d])
    drug_id = int(ctx.rows('SELECT id FROM drug___single_drug WHERE drug_Name = %s', ['Testrepair (Testia repairii)'])[0]['id'])
    # the rows as round 4 stored them: a running index_sort, the system's name
    labs = col(ctx.rows('SELECT id FROM drug___lab_values WHERE single_drug_id = %s ORDER BY id', [drug_id]), 'id')
    ctx.execute('UPDATE drug___lab_values SET index_sort = 1 WHERE id = %s', [labs[1]])
    ctx.execute("UPDATE drug___important_formulations SET system_of_medicine = 'Unani' WHERE single_drug_id = %s", [drug_id])
    # an Admin row stored the same wrong way is never changed
    admin = cleanup.admin_row('drug___lab_values', ctx.execute(
        "INSERT INTO drug___lab_values (single_drug_id, type, part_used, test_for, test_name, refrence_value, index_sort)"
        " VALUES (%s, 'Physical Test', 'Root', 'Admin test', 'Admin test', '1%%', 5)", [drug_id]))
    before = ctx.snapshot()

    code, out = import_cli(['--repair', '--drug', drug_id, '--dry-run'])
    ck.same('repair dry run succeeds', 0, code)
    ck.check('the dry run lists the changes', 'index_sort: 1 -> 0' in out and 'system_of_medicine: Unani -> 3' in out, out)
    ck.same('the dry run changes nothing', [], changed_tables(before, ctx.snapshot()))

    code, out, repair = cleanup.run(['--repair', '--drug', drug_id])
    ck.same('repair succeeds', 0, code)
    ck.same('the AI lab row gets its index_sort from its type; the Admin row keeps its own', [0, 0, 5],
            col(ctx.rows('SELECT index_sort FROM drug___lab_values WHERE single_drug_id = %s ORDER BY id', [drug_id]), 'index_sort'))
    ck.same('the AI formulation gets its code', ['3'],
            col(ctx.rows('SELECT system_of_medicine FROM drug___important_formulations WHERE single_drug_id = %s', [drug_id]),
                'system_of_medicine'))
    code, out = import_cli(['--repair', '--drug', drug_id])
    ck.check('a second repair has nothing to change', code == 0 and 'Nothing to repair' in out and not batch_id_from(out), out)

    code, out = import_cli(['--undo', repair])
    ck.same('undo of the repair succeeds', 0, code)
    ck.same('undo of the repair restores the old values', [], changed_tables(before, ctx.snapshot()))
    cleanup.delete_admin('drug___lab_values', admin)
    import_cli(['--undo', batch])
    ck.same('undo restores every table', [], changed_tables(ctx.start, ctx.snapshot()))
    ck.done()


# ---- decision record 0002, E15.6: Main, Minor or Unclassified formulations (ticket 19) ---------------------------

NAMED_AFTER = 'Named after the Drug'
INGREDIENT = 'Contains it as an ingredient'
STATES_MAIN = [{'url': 'https://pmc.ncbi.nlm.nih.gov/articles/PMC9/', 'label': 'Review of Manjishtha formulations, 2020'}]
STATES_MAIN_STORED = 'Review of Manjishtha formulations, 2020 (https://pmc.ncbi.nlm.nih.gov/articles/PMC9/)'
CLASSIFICATION_SQL = ('SELECT formulation, classification, classification_source, relationship'
                      ' FROM drug___important_formulations WHERE single_drug_id = %s ORDER BY id')


def classified(name, classification, relationship, source=()):
    row = formulation(name, 'Ayurveda')
    row.update(classification=classification, classification_source=copy.deepcopy(list(source)),
               relationship=relationship)
    return row


def test_formulation_classification(ctx, cleanup, ck):
    doc = manjista_as('Testclass', 'Testia classii')
    doc['important_formulations'] = [classified('Test kwatha', 'Main', NAMED_AFTER, STATES_MAIN),
                                     classified('Test taila', 'Unclassified', INGREDIENT),
                                     classified('Test ghrita', 'Minor', INGREDIENT, STATES_MAIN),
                                     formulation('Test churna', 'Ayurveda')]   # a file written before E15.6
    d = cleanup.fixture_dir({'testia-classii.json': doc})
    code, out, _ = cleanup.run([d, '--dry-run'])
    ck.check('the dry run would import it and writes nothing', code == 0 and re.search(r'^imported \(1\)', out, re.M)
             is not None and changed_tables(ctx.start, ctx.snapshot()) == [], out)
    code, out, batch = cleanup.run([d])
    ck.same('the classified copy imports', 0, code)
    drug_id = int(ctx.rows('SELECT id FROM drug___single_drug WHERE drug_Name = %s', ['Testclass (Testia classii)'])[0]['id'])
    ck.same('classification, its source and the relationship are stored; a file without them gives Unclassified', [
        {'formulation': 'Test kwatha', 'classification': 'Main', 'classification_source': STATES_MAIN_STORED,
         'relationship': NAMED_AFTER},
        {'formulation': 'Test taila', 'classification': 'Unclassified', 'classification_source': None,
         'relationship': INGREDIENT},
        {'formulation': 'Test ghrita', 'classification': 'Minor', 'classification_source': STATES_MAIN_STORED,
         'relationship': INGREDIENT},
        {'formulation': 'Test churna', 'classification': 'Unclassified', 'classification_source': None,
         'relationship': None}], ctx.rows(CLASSIFICATION_SQL, [drug_id]))
    exported = export_drug(drug_id)['important_formulations']
    ck.same('the export gives them back', [
        ['Main', STATES_MAIN[0]['url'], NAMED_AFTER], ['Unclassified', None, INGREDIENT],
        ['Minor', STATES_MAIN[0]['url'], INGREDIENT], ['Unclassified', None, '']],
        [[r['classification'], r['classification_source'][0]['url'] if r['classification_source'] else None,
          r['relationship']] for r in exported])
    import_cli(['--undo', batch])
    ck.same('undo restores every table', [], changed_tables(ctx.start, ctx.snapshot()))
    ck.done()


def test_formulation_quantity_and_sowa_rigpa(ctx, cleanup, ck):
    """Decision record 0003, Important formulations: the AFI quantity is stored (not shown) and Sowa-Rigpa is system
    code 8; a file without a quantity stores NULL. Needs db/ai_import.sql's quantity column (migrate.py)."""
    doc = manjista_as('Testquant', 'Testia quantii')
    big, small, sowa = (formulation('Test arishta', 'Ayurveda'), formulation('Test churna', 'Ayurveda'),
                        formulation('Test pill', 'Sowa-Rigpa'))
    big['quantity'], small['quantity'] = '4.800 kg', '2.400 kg'
    doc['important_formulations'] = [big, small, sowa]
    d = cleanup.fixture_dir({'testia-quantii.json': doc})
    code, out, batch = cleanup.run([d])
    ck.same('the file imports', 0, code)
    drug_id = int(ctx.rows('SELECT id FROM drug___single_drug WHERE drug_Name = %s', ['Testquant (Testia quantii)'])[0]['id'])
    ck.same('the quantity is stored in the order imported, a file without one gives NULL; Sowa-Rigpa is code 8', [
        ('Test arishta', '0', '4.800 kg'), ('Test churna', '0', '2.400 kg'), ('Test pill', '8', None)],
        [(r['formulation'], r['system_of_medicine'], r['quantity']) for r in ctx.rows(
            'SELECT formulation, system_of_medicine, quantity FROM drug___important_formulations'
            ' WHERE single_drug_id = %s ORDER BY id', [drug_id])])
    exported = export_drug(drug_id)['important_formulations']
    ck.same('the export gives them back', [('Ayurveda', '4.800 kg'), ('Ayurveda', '2.400 kg'), ('Sowa-Rigpa', '')],
            [(r['system_of_medicine'], r['quantity']) for r in exported])
    import_cli(['--undo', batch])
    ck.same('undo restores every table', [], changed_tables(ctx.start, ctx.snapshot()))
    ck.done()


def test_repair_formulation_classification(ctx, cleanup, ck):
    doc = manjista_as('Testreclass', 'Testia reclassii')   # its Sanskrit name: Manjishtha
    doc['important_formulations'] = [formulation('Manjishthadi kwatha', 'Ayurveda'),
                                     formulation('Chandanadi taila', 'Ayurveda')]
    doc['important_formulations'][1]['notes'] = [{'heading': '', 'html': '<p>Minor ingredient; role not described</p>',
                                                  'photo': '', 'photo_tag': '', 'evidence': 'evidence-based',
                                                  'sources': []}]
    d = cleanup.fixture_dir({'testia-reclassii.json': doc})
    code, out, batch = cleanup.run([d])
    ck.same('the copy imports', 0, code)
    drug_id = int(ctx.rows('SELECT id FROM drug___single_drug WHERE drug_Name = %s', ['Testreclass (Testia reclassii)'])[0]['id'])
    # the rows as an import before E15.6 stored them: no classification, no relationship
    ctx.execute('UPDATE drug___important_formulations SET classification = NULL, relationship = NULL'
                ' WHERE single_drug_id = %s', [drug_id])
    minor_note = "SELECT n.notes FROM notes n JOIN drug___important_formulations f ON f.id = n.ref_id" \
                 " WHERE n.ref_tableName = 'drug___important_formulations' AND f.formulation = 'Chandanadi taila'" \
                 " AND f.single_drug_id = %s"
    ck.same('E14.9\'s note as it was imported', ['<p>Minor ingredient; role not described</p>'],
            col(ctx.rows(minor_note, [drug_id]), 'notes'))
    # an Admin formulation with neither is never changed: it is listed for the admins
    admin = cleanup.admin_row('drug___important_formulations', ctx.execute(
        "INSERT INTO drug___important_formulations (single_drug_id, formulation, parts_used, system_of_medicine,"
        " dosage_form_under, dosage_form_som, refrence) VALUES (%s, 'Admin arishta', 'Root', '0', '', '', '')", [drug_id]))
    before = ctx.snapshot()

    code, out = import_cli(['--repair', '--drug', drug_id, '--dry-run'])
    ck.same('repair dry run succeeds', 0, code)
    ck.check('the dry run lists the changes', 'classification: NULL -> Unclassified' in out
             and 'relationship: NULL -> %s' % NAMED_AFTER in out and 'relationship: NULL -> %s' % INGREDIENT in out
             and 'note' in out and 'Minor ingredient; role not described' in out, out)
    ck.check('and the Admin formulation for the admins to classify', 'Admin fixes' in out and 'Admin arishta' in out
             and 'E15.6' in out, out)
    ck.same('the dry run changes nothing', [], changed_tables(before, ctx.snapshot()))

    code, out, repair = cleanup.run(['--repair', '--drug', drug_id])
    ck.same('repair succeeds', 0, code)
    ck.same('the AI formulations are Unclassified, each with its relationship; the Admin row keeps its NULLs', [
        {'formulation': 'Manjishthadi kwatha', 'classification': 'Unclassified', 'classification_source': None,
         'relationship': NAMED_AFTER},
        {'formulation': 'Chandanadi taila', 'classification': 'Unclassified', 'classification_source': None,
         'relationship': INGREDIENT},
        {'formulation': 'Admin arishta', 'classification': None, 'classification_source': None, 'relationship': None}],
        ctx.rows(CLASSIFICATION_SQL, [drug_id]))
    ck.same('E14.9\'s minor-ingredient note is emptied', [''], col(ctx.rows(minor_note, [drug_id]), 'notes'))
    code, out = import_cli(['--repair', '--drug', drug_id])
    ck.check('a second repair has nothing to change', code == 0 and 'Nothing to repair' in out and not batch_id_from(out), out)

    code, out = import_cli(['--undo', repair])
    ck.same('undo of the repair succeeds', 0, code)
    ck.same('undo of the repair restores the old values', [], changed_tables(before, ctx.snapshot()))
    cleanup.delete_admin('drug___important_formulations', admin)
    import_cli(['--undo', batch])
    ck.same('undo restores every table', [], changed_tables(ctx.start, ctx.snapshot()))
    ck.done()


# ---- decision record 0002, E14.6: pharmacodynamics tables (ticket 04) -------------------------

def pd_table_row(index_sort, sub_heading, **columns):
    who = [{'url': 'https://www.who.int/monograph', 'label': 'WHO monograph'}]
    return dict({'heading': '', 'sub_heading': sub_heading, 'index_sort': index_sort, 'evidence': 'evidence-based',
                 'sources': copy.deepcopy(who),
                 'notes': [{'heading': '', 'html': '<p>Two case reports.</p>', 'photo': '', 'photo_tag': '',
                            'evidence': 'evidence-based', 'sources': []}]}, **columns)


def test_pharmacodynamics_table_columns(ctx, cleanup, ck):
    doc = manjista_as('Testtable', 'Testia tablii')
    doc['pharmacodynamics'] = [
        pd_table_row(0, ''),
        pd_table_row(1, 'Liver', phytochemical='Purpurin', effect='Lowers serum transaminases'),
        pd_table_row(6, 'Warfarin', phytochemical='Whole drug', mechanism='Inhibits platelet aggregation',
                     severity='Moderate'),
        pd_table_row(7, 'Grapefruit juice', phytochemical='Whole drug', mechanism='Inhibits intestinal metabolism',
                     severity='Not stated'),
    ]
    d = cleanup.fixture_dir({'testia-tablii.json': doc})
    code, out, batch = cleanup.run([d])
    ck.same('table copy imports', 0, code)
    drug_id = int(ctx.rows('SELECT id FROM drug___single_drug WHERE drug_Name = %s', ['Testtable (Testia tablii)'])[0]['id'])
    ck.same('each table row stores its own columns; the other headings have none', [
        {'index_sort': 0, 'sub_heading': '', 'phytochemical': None, 'effect': None, 'mechanism': None, 'severity': None},
        {'index_sort': 1, 'sub_heading': 'Liver', 'phytochemical': 'Purpurin', 'effect': 'Lowers serum transaminases',
         'mechanism': None, 'severity': None},
        {'index_sort': 6, 'sub_heading': 'Warfarin', 'phytochemical': 'Whole drug', 'effect': None,
         'mechanism': 'Inhibits platelet aggregation', 'severity': 'Moderate'},
        {'index_sort': 7, 'sub_heading': 'Grapefruit juice', 'phytochemical': 'Whole drug', 'effect': None,
         'mechanism': 'Inhibits intestinal metabolism', 'severity': 'Not stated'}],
        ctx.rows('SELECT index_sort, sub_heading, phytochemical, effect, mechanism, severity FROM drug___pharmacodynamics'
                 ' WHERE single_drug_id = %s ORDER BY id', [drug_id]))
    ck.same('the source becomes the note link (the Evidence column)', ['https://www.who.int/monograph'] * 4,
            col(ctx.rows("SELECT n.link FROM notes n JOIN drug___pharmacodynamics p ON p.id = n.ref_id"
                         " WHERE n.ref_tableName = 'drug___pharmacodynamics' AND p.single_drug_id = %s ORDER BY n.id",
                         [drug_id]), 'link'))
    exported = export_drug(drug_id)['pharmacodynamics']
    ck.same('the export gives the columns back on the table rows only', [
        {}, {'phytochemical': 'Purpurin', 'effect': 'Lowers serum transaminases'},
        {'phytochemical': 'Whole drug', 'mechanism': 'Inhibits platelet aggregation', 'severity': 'Moderate'},
        {'phytochemical': 'Whole drug', 'mechanism': 'Inhibits intestinal metabolism', 'severity': 'Not stated'}],
        [{k: r[k] for k in ('phytochemical', 'effect', 'mechanism', 'severity') if k in r} for r in exported])
    import_cli(['--undo', batch])
    ck.same('undo restores every table', [], changed_tables(ctx.start, ctx.snapshot()))
    ck.done()


# ---- decision record 0002, E15.4: preclinical findings apart from drug interactions (ticket 17) ----------------

def test_preclinical_findings(ctx, cleanup, ck):
    doc = manjista_as('Testfinding', 'Testia findii')
    doc['pharmacodynamics'] = [
        pd_table_row(6, 'Warfarin', phytochemical='Whole drug', mechanism='Inhibits platelet aggregation',
                     severity='Moderate'),
        pd_table_row(13, 'Reduced brain acetylcholinesterase activity', phytochemical='Almond paste', model='Rats',
                     effect='Improved memory in the elevated plus maze'),
    ]
    d = cleanup.fixture_dir({'testia-findii.json': doc})
    code, out, _ = cleanup.run([d, '--dry-run'])
    ck.check('the dry run would import it and writes nothing', code == 0 and re.search(r'^imported \(1\)', out, re.M)
             is not None and changed_tables(ctx.start, ctx.snapshot()) == [], out)
    code, out, batch = cleanup.run([d])
    ck.same('the copy with a preclinical finding imports', 0, code)
    drug_id = int(ctx.rows('SELECT id FROM drug___single_drug WHERE drug_Name = %s',
                           ['Testfinding (Testia findii)'])[0]['id'])
    ck.same('the finding is its own heading with its own columns, apart from the interaction', [
        {'index_sort': 6, 'main_heading': 'Drug Interactions', 'sub_heading': 'Warfarin', 'phytochemical': 'Whole drug',
         'model': None, 'effect': None, 'mechanism': 'Inhibits platelet aggregation', 'severity': 'Moderate'},
        {'index_sort': 13, 'main_heading': 'Preclinical Pharmacological Findings',
         'sub_heading': 'Reduced brain acetylcholinesterase activity', 'phytochemical': 'Almond paste', 'model': 'Rats',
         'effect': 'Improved memory in the elevated plus maze', 'mechanism': None, 'severity': None}],
        ctx.rows('SELECT index_sort, main_heading, sub_heading, phytochemical, model, effect, mechanism, severity'
                 ' FROM drug___pharmacodynamics WHERE single_drug_id = %s ORDER BY id', [drug_id]))
    exported = export_drug(drug_id)['pharmacodynamics']
    ck.same('the export gives the finding back with its columns', {
        'sub_heading': 'Reduced brain acetylcholinesterase activity', 'index_sort': 13, 'phytochemical': 'Almond paste',
        'model': 'Rats', 'effect': 'Improved memory in the elevated plus maze'},
        {k: exported[1][k] for k in ('sub_heading', 'index_sort', 'phytochemical', 'model', 'effect')})
    ck.check('and no Model on the interaction', 'model' not in exported[0], exported[0])
    import_cli(['--undo', batch])
    ck.same('undo restores every table', [], changed_tables(ctx.start, ctx.snapshot()))
    ck.done()


NATURAL_NOTES_SQL = ("SELECT heading, notes FROM notes WHERE ref_tableName = 'drug___natural_content'"
                     " AND context = 'NATURAL CONTENT NOTES' AND ref_id = %s ORDER BY id")


def test_natural_content_general_note(ctx, cleanup, ck):
    """Decision record 0002, E14.2: the importer writes the Natural contents general note against the Drug (as Medical
    uses notes), undo removes it, and an existing Drug's Admin note is never replaced."""
    doc = manjista_as('Testnatural', 'Testia naturalii')
    doc['natural_content_notes'] = [{'heading': 'General note', 'html': '<p>Anthraquinones; content varies with origin.</p>',
                                     'photo': '', 'photo_tag': '', 'evidence': '',
                                     'sources': [{'url': 'https://pubmed.ncbi.nlm.nih.gov/77/', 'label': 'PubMed'}]}]
    d = cleanup.fixture_dir({'testia-naturalii.json': doc})
    code, out, batch = cleanup.run([d])
    ck.same('copy with a general note imports', 0, code)
    drug_id = int(ctx.rows('SELECT id FROM drug___single_drug WHERE drug_Name = %s', ['Testnatural (Testia naturalii)'])[0]['id'])
    ck.same('the note is stored against the Drug, context NATURAL CONTENT NOTES',
            [{'heading': 'General note', 'notes': '<p>Anthraquinones; content varies with origin.</p>'}],
            ctx.rows(NATURAL_NOTES_SQL, [drug_id]))
    ck.same('the export reads it back', doc['natural_content_notes'][0]['html'],
            export_drug(drug_id)['natural_content_notes'][0]['html'])
    import_cli(['--undo', batch])
    ck.same('undo removes it', [], ctx.rows(NATURAL_NOTES_SQL, [drug_id]))

    # an existing Drug (the Tulsi stub, Drug 3) whose Admin wrote a general note: the file's note is not written
    admin_note = cleanup.admin_row('notes', ctx.execute(
        'INSERT INTO notes (heading, notes, link, link_word, photo, photo_tag, ref_tableName, ref_id, context)'
        " VALUES ('Admin note', '<p>Written by the Admin.</p>', '', '', '../images/No_Image.png', '',"
        " 'drug___natural_content', 3, 'NATURAL CONTENT NOTES')"))
    tulsi = manjista_as('Tulsi', 'Ocimum tenuiflorum L.')
    tulsi['natural_content_notes'] = doc['natural_content_notes']
    d = cleanup.fixture_dir({'ocimum-tenuiflorum.json': tulsi})
    code, out, batch = cleanup.run([d])
    ck.same('the Admin note stays the only one', [{'heading': 'Admin note', 'notes': '<p>Written by the Admin.</p>'}],
            ctx.rows(NATURAL_NOTES_SQL, [3]))
    import_cli(['--undo', batch])
    cleanup.delete_admin('notes', admin_note)
    ck.done()


def test_company_values(ctx, cleanup, ck):
    '''Decision record 0003, Dosage forms and Food forms: the company column is stored as "Generic", "OTC" or "POM"; any other value (a
    company name) never reaches the site. The product's name stays in its own column.'''
    doc = manjista_as('Testcompany', 'Testia companii')
    proprietary = copy.deepcopy(doc['dosage_forms'][0])
    proprietary.update(dosage_form='Capsule', brand_name='Root capsule', company='POM')
    named = copy.deepcopy(doc['dosage_forms'][0])
    named.update(dosage_form='Tablet', brand_name='Root tablet', company='Testco Ltd')
    doc['dosage_forms'] += [proprietary, named]
    d = cleanup.fixture_dir({'testia-companii.json': doc})
    code, out, batch = cleanup.run([d])
    ck.same('the copy imports', 0, code)
    drug_id = int(ctx.rows('SELECT id FROM drug___single_drug WHERE drug_Name = %s', ['Testcompany (Testia companii)'])[0]['id'])
    ck.same('dosage forms keep Generic and POM and their generic names; a company name is not written', [
        {'brand_name': 'Powder of the root', 'company': 'Generic'}, {'brand_name': 'Root capsule', 'company': 'POM'},
        {'brand_name': 'Root tablet', 'company': ''}],
        ctx.rows('SELECT brand_name, company FROM drug___dosage_form WHERE single_drug_id = %s ORDER BY id', [drug_id]))
    ck.same('food forms keep Generic', ['Generic'],
            col(ctx.rows('SELECT company_name FROM drug___food_form_used WHERE single_drug_id = %s ORDER BY id', [drug_id]),
                'company_name'))
    import_cli(['--undo', batch])
    ck.same('undo restores every table', [], changed_tables(ctx.start, ctx.snapshot()))
    # an admin dosage form on the demo Manjista that names a company: reported, never changed
    cleanup.admin_row('drug___dosage_form', ctx.execute(
        'INSERT INTO drug___dosage_form (single_drug_id, part_used, brand_name, company, dosage_form, roa, dosage)'
        ' VALUES (1, %s, %s, %s, %s, %s, %s)', ['Root', 'Root powder', 'Consumer product', 'Powder', 'Oral', '3gm']))
    manjista_before = export_drug(1)
    d = cleanup.fixture_dir({'rubia-cordifolia.json': allowlisted(load_manjista())})
    code, out, _ = cleanup.run([d, '--dry-run'])
    ck.check('an admin company that is not Generic, OTC or POM is listed in Admin fixes',
             re.search(r'dosage_forms\[\d+\]\.company \[E14\.5\]: company "Consumer product"', out), out)
    ck.same('and the admin row is left as it is', manjista_before['dosage_forms'], export_drug(1)['dosage_forms'])
    ck.done()


# ---- decision record 0002, E14.6: pharmacovigilance tables (ticket 05) ------------------------

def pv_table_row(index, sub_heading, **columns):
    who = [{'url': 'https://www.who.int/monograph', 'label': 'WHO monograph'}]
    return dict({'index': index, 'heading': '', 'sub_heading': sub_heading, 'evidence': 'evidence-based',
                 'sources': copy.deepcopy(who),
                 'notes': [{'heading': '', 'html': '<p>Two case reports.</p>', 'photo': '', 'photo_tag': '',
                            'evidence': 'evidence-based', 'sources': []}]}, **columns)


PV_COLUMNS = ('phytochemical', 'severity', 'advice', 'category', 'trimester', 'exposure')


def test_pharmacovigilance_table_columns(ctx, cleanup, ck):
    doc = manjista_as('Testvigil', 'Testia vigilii')
    doc['pharmacovigilance'] = [
        pv_table_row(0, 'Nausea', phytochemical='Whole drug', severity='Mild'),
        pv_table_row(2, 'Acute toxicity'),
        pv_table_row(4, 'Warfarin', phytochemical='Coumarin', severity='Severe', advice='Monitor'),
        pv_table_row(7, 'Therapeutic Goods Administration (Australia)', category='B2', trimester='All trimesters',
                     advice='Caution', exposure='Medicinal doses of the root'),
        pv_table_row(8, 'LactMed', category='No data', advice='Caution', exposure='Dietary amounts'),
    ]
    d = cleanup.fixture_dir({'testia-vigilii.json': doc})
    code, out, batch = cleanup.run([d])
    ck.same('table copy imports', 0, code)
    drug_id = int(ctx.rows('SELECT id FROM drug___single_drug WHERE drug_Name = %s', ['Testvigil (Testia vigilii)'])[0]['id'])
    def stored(index_sort, sub_heading, **columns):
        return dict({'index_sort': index_sort, 'sub_heading': sub_heading}, **{c: columns.get(c) for c in PV_COLUMNS})
    ck.same('each table row stores its own columns; Toxicity has none', [
        stored(0, 'Nausea', phytochemical='Whole drug', severity='Mild'),
        stored(2, 'Acute toxicity'),
        stored(4, 'Warfarin', phytochemical='Coumarin', severity='Severe', advice='Monitor'),
        stored(7, 'Therapeutic Goods Administration (Australia)', category='B2', trimester='All trimesters',
               advice='Caution', exposure='Medicinal doses of the root'),
        stored(8, 'LactMed', category='No data', advice='Caution', exposure='Dietary amounts')],
        ctx.rows('SELECT index_sort, sub_heading, %s FROM drug___pharmacovigilance WHERE single_drug_id = %%s ORDER BY id'
                 % ', '.join(PV_COLUMNS), [drug_id]))
    ck.same('the source becomes the note link (the Evidence column)', ['https://www.who.int/monograph'] * 5,
            col(ctx.rows("SELECT n.link FROM notes n JOIN drug___pharmacovigilance p ON p.id = n.ref_id"
                         " WHERE n.ref_tableName = 'drug___pharmacovigilance' AND p.single_drug_id = %s ORDER BY n.id",
                         [drug_id]), 'link'))
    exported = export_drug(drug_id)['pharmacovigilance']
    ck.same('the export gives the columns back on the table rows only', [
        {'phytochemical': 'Whole drug', 'severity': 'Mild'}, {},
        {'phytochemical': 'Coumarin', 'severity': 'Severe', 'advice': 'Monitor'},
        {'advice': 'Caution', 'category': 'B2', 'trimester': 'All trimesters', 'exposure': 'Medicinal doses of the root'},
        {'advice': 'Caution', 'category': 'No data', 'exposure': 'Dietary amounts'}],
        [{k: r[k] for k in PV_COLUMNS if k in r} for r in exported])
    import_cli(['--undo', batch])
    ck.same('undo restores every table', [], changed_tables(ctx.start, ctx.snapshot()))
    ck.done()


# ---- --replace <drug_id>: a rerun takes the place of the Drug's AI import and keeps its id -----

def description_texts(drug_id):
    return col(export_drug(drug_id)['description'], 'html')


def test_replace_imported_drug(ctx, cleanup, ck):
    old = manjista_as('Testreplace', 'Testia replaceii')
    code, out, batch1 = cleanup.run([cleanup.fixture_dir({'testia-replaceii.json': old})])
    drug_id = int(ctx.rows('SELECT id FROM drug___single_drug WHERE drug_Name = %s', ['Testreplace (Testia replaceii)'])[0]['id'])
    ctx.execute('UPDATE drug___single_drug SET icon_Image = %s, image_tag = %s, demo_hidden = 1 WHERE id = %s',
                ['../images/testreplace.png', 'Test tag', drug_id])   # an admin uploads the Drug's image and hides it

    new = copy.deepcopy(old)
    new['description'][0]['html'] = '<p>Rerun description.</p>'
    other = manjista_as('Testother', 'Testia otherii')   # another Drug's file in the same folder is left out,
    old_format = {'drug': {'scientific_name': 'Testia oldii'}}   # an invalid one too (the exit code stays 0)
    folder = cleanup.fixture_dir({'testia-replaceii.json': new, 'testia-otherii.json': other, 'testia-oldii.json': old_format})

    before = ctx.snapshot()
    before_counters = ctx.counters()
    code, out, _ = cleanup.run([folder, '--replace', drug_id, '--dry-run'])
    ck.same('a dry-run replace exits 0', 0, code)
    ck.check('it reports the Drug under its own id',
             re.search(r'^imported \(1\)' + NL + r'  Testreplace \(Testia replaceii\) \[Drug %d\]' % drug_id, out, re.M) is not None, out)
    ck.same('a dry-run replace changes nothing', [], changed_tables(before, ctx.snapshot()))
    ck.same('and leaves every AUTO_INCREMENT counter as it was', before_counters, ctx.counters())

    code, out, batch2 = cleanup.run([folder, '--replace', drug_id])
    ck.same('replace exits 0', 0, code)
    ck.check('the report says which import it replaced', 'replaces batch %d' % batch1 in out, out)
    ck.same('the Drug keeps its id: one Drug of that name, the same id', [drug_id],
            [int(r['id']) for r in ctx.rows('SELECT id FROM drug___single_drug WHERE drug_Name = %s', ['Testreplace (Testia replaceii)'])])
    ck.same('the rerun content is on the Drug, the old content is gone', '<p>Rerun description.</p>', description_texts(drug_id)[0])
    ck.same('the image the admin uploaded is kept, and the Drug stays hidden', ['../images/testreplace.png', 'Test tag', 1],
            [v if k != 'demo_hidden' else int(v) for k, v in ctx.rows(
                'SELECT icon_Image, image_tag, demo_hidden FROM drug___single_drug WHERE id = %s', [drug_id])[0].items()])
    ck.same('the other file in the folder is not imported', [],
            ctx.rows('SELECT id FROM drug___single_drug WHERE drug_Name = %s', ['Testother (Testia otherii)']))
    ck.same('the new batch imported the Drug under its id; the old import is marked undone', [
        [{'drug_id': drug_id, 'outcome': 'imported'}], True], [
        [{'drug_id': int(r['drug_id']), 'outcome': r['outcome']} for r in ctx.rows('SELECT drug_id, outcome FROM ai_import_drug WHERE batch_id = %s', [batch2])],
        ctx.rows('SELECT undone_at FROM ai_import_batch WHERE id = %s', [batch1])[0]['undone_at'] is not None])
    ck.same('one audit log row, by ai-importer', ['AI replace'], col(ctx.rows(
        "SELECT action FROM logs WHERE table_effected = 'drug___single_drug' AND id_of_table = %s", [drug_id]), 'action'))

    code, out = import_cli(['--undo', batch2])
    ck.same('undoing the replace exits 0', 0, code)
    ck.same('undoing the replace removes the Drug, as undoing an import does', [],
            ctx.rows('SELECT id FROM drug___single_drug WHERE id = %s', [drug_id]))
    ck.same('import, replace and undo together restore every table', [], changed_tables(ctx.start, ctx.snapshot()))
    ck.done()


def test_replace_filled_drug(ctx, cleanup, ck):
    neem_before = export_drug(4)
    code, out, batch1 = cleanup.run([cleanup.fixture_dir({'c-neem.json': neem_clinical_fill()})])
    rerun = neem_clinical_fill()
    rerun['clinical_pharmacology'][0]['notes'][0]['html'] = '<p>Rerun trial.</p>'
    code, out, batch2 = cleanup.run([cleanup.fixture_dir({'c-neem.json': rerun}), '--replace', '4'])
    ck.same('replacing a fill exits 0', 0, code)
    ck.same('the new batch fills Neem again', ['filled'],
            col(ctx.rows('SELECT outcome FROM ai_import_drug WHERE batch_id = %s', [batch2]), 'outcome'))
    clinical = export_drug(4)['clinical_pharmacology']
    ck.same('Neem has the rerun row only, not the old one beside it', [['<p>Rerun trial.</p>']],
            [col(r['notes'], 'html') for r in clinical])
    code, out = import_cli(['--undo', batch2])
    ck.same('undoing the replace exits 0', 0, code)
    ck.same('Neem is back as it was before either fill', neem_before, export_drug(4))
    ck.same('fill, replace and undo together restore every table', [], changed_tables(ctx.start, ctx.snapshot()))
    ck.done()


def test_replace_refusals(ctx, cleanup, ck):
    doc = manjista_as('Testrefuse', 'Testia refuseii')
    folder = cleanup.fixture_dir({'testia-refuseii.json': doc})
    batches = int(ctx.rows('SELECT COUNT(*) AS n FROM ai_import_batch')[0]['n'])
    code, out = import_cli([folder, '--replace', '4'])
    ck.same('a Drug with no AI import cannot be replaced', 1, code)
    ck.check('says so', 'no AI import' in out, out)
    ck.same('--replace needs a folder', 1, import_cli(['--replace', '4'])[0])
    ck.same('--replace and --undo do not combine', 1, import_cli([folder, '--replace', '4', '--undo', '1'])[0])

    code, out, batch1 = cleanup.run([folder])
    drug_id = int(ctx.rows('SELECT id FROM drug___single_drug WHERE drug_Name = %s', ['Testrefuse (Testia refuseii)'])[0]['id'])
    code, out = import_cli([cleanup.fixture_dir({'testia-otherii.json': manjista_as('Testother', 'Testia otherii')}),
                            '--replace', drug_id])
    ck.same('a folder with no file for the Drug is refused', 1, code)
    ck.check('says so', 'no file' in out, out)
    ck.same('and leaves no batch behind', batches + 1, int(ctx.rows('SELECT COUNT(*) AS n FROM ai_import_batch')[0]['n']))

    # an admin row on the AI Drug blocks the replace, as it blocks an undo
    admin_name = cleanup.admin_row('drug___single_drug_names', ctx.execute(
        'INSERT INTO drug___single_drug_names (drug_id, language, name) VALUES (%s, 3, %s)', [drug_id, 'Admin name']))
    before = ctx.snapshot()
    code, out, _ = cleanup.run([folder, '--replace', drug_id])
    ck.same('replace refuses while an admin row hangs off the Drug', 1, code)
    ck.check('names the table', 'drug___single_drug_names' in out, out)
    ck.same('the refused replace changes nothing', [], changed_tables(before, ctx.snapshot()))
    ck.same('the old import is still live', None,
            ctx.rows('SELECT undone_at FROM ai_import_drug WHERE batch_id = %s AND drug_id = %s', [batch1, drug_id])[0]['undone_at'])
    ck.same('the refused replace is recorded under the Drug', [str(drug_id)], [str(r['drug_id']) for r in ctx.rows(
        "SELECT drug_id FROM ai_import_drug WHERE batch_id = (SELECT MAX(id) FROM ai_import_batch) AND outcome = 'failed'")])
    cleanup.delete_admin('drug___single_drug_names', admin_name)

    # a rerun that writes nothing (here: no family left) is no replace: it exits 1 and the old import stays
    thin = copy.deepcopy(doc)
    thin['drug']['family'] = ''
    code, out, _ = cleanup.run([cleanup.fixture_dir({'testia-refuseii.json': thin}), '--replace', drug_id])
    ck.same('a replace that writes nothing exits 1', 1, code)
    ck.check('says the Drug was not replaced', 'not replaced' in out, out)
    ck.same('and the old import is still live', None,
            ctx.rows('SELECT undone_at FROM ai_import_drug WHERE batch_id = %s AND drug_id = %s', [batch1, drug_id])[0]['undone_at'])
    import_cli(['--undo', batch1])
    ck.same('undo restores every table', [], changed_tables(ctx.start, ctx.snapshot()))
    ck.done()


def test_zz_check_count(ctx):
    """The PHP test ran 170 checks; this port runs the same ones (loops over sections included) plus 1 for ticket 20."""
    print('\nimport_drugs checks run: %d' % TOTAL['checks'])
    # 170 checks ported from PHP plus those added since (ticket 20, decision record 0002 E1, E11, E14). Counted
    # 2026-12-12 with every test running to its end: 223 (the earlier 221 was counted while
    # test_fill_complete_manjista stopped before its 5 checks), plus 37 for --replace (ticket 12, 2026-12-12): 260,
    # plus 1 for ai_note_source (ticket 13, 2026-12-13): 261, plus 6 for preclinical findings (ticket 17, 2026-12-13): 267,
    # plus 18 for formulation classification and its repair (ticket 19, 2026-12-13): 285,
        # plus 1 for the Evidence Level read back by the export (decision record 0003, Medical uses, 2026-12-21): 286.
    # plus 4 for formulation quantity and Sowa-Rigpa (decision record 0003, Important formulations, 2026-12-22): 290,
    # plus 2 for the adulterants section in the per-section loops (decision record 0003, section 7, 2026-12-22): 292.
    # A change here means a check was added or skipped.
    assert TOTAL['checks'] == 292, 'expected 292 checks; this run made %d' % TOTAL['checks']
