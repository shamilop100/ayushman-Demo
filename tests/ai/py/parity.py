"""Side-by-side check of the PHP and Python pipelines (ticket 18, seam 2).

Runs each PHP script and its Python port on the same inputs (the review Drugs' research, verdict and
validated files under ai_research/out, and the planted test file) and compares stdout, stderr, exit
code and every file written, byte for byte. The only text allowed to differ is the interpreter in
messages (".php" vs ".py", the usage line). Prints one line per difference; exit 1 if any.

  .venv\\Scripts\\python tests\\ai\\py\\parity.py [--keep]
"""
import glob
import os
import shutil
import subprocess
import sys
import tempfile

DEMO = os.path.dirname(os.path.dirname(os.path.dirname(os.path.dirname(os.path.abspath(__file__)))))
PHP = [os.path.join(DEMO, 'tools', 'php', 'php.exe')]
PY = [os.path.join(DEMO, '.venv', 'Scripts', 'python.exe')]
OUT = os.path.join(DEMO, 'ai_research', 'out')


def run(cmd):
    p = subprocess.run(cmd, cwd=DEMO, capture_output=True)
    return p.returncode, p.stdout, p.stderr


def normalise(data, tmp_php, tmp_py):
    for tmp in (tmp_php, tmp_py):
        if tmp:
            data = data.replace(tmp.encode(), b'<TMP>')
    for a, b in ((b'check_research.php', b'check_research.py'), (b'export_drugs.php', b'export_drugs.py'),
                 (b'tools\\php\\php.exe', b'.venv\\Scripts\\python')):
        data = data.replace(a, b)
    return data


def compare(label, script, args_for, files_for=None):
    """args_for(tmp) -> argument list; files_for(tmp) -> files to compare after the run."""
    tmp_php = tempfile.mkdtemp(prefix='parity-php-')
    tmp_py = tempfile.mkdtemp(prefix='parity-py-')
    try:
        rp = run(PHP + [os.path.join('tools', 'ai', script + '.php')] + args_for(tmp_php))
        ry = run(PY + [os.path.join('tools', 'ai', script + '.py')] + args_for(tmp_py))
        diffs = []
        for name, a, b in (('exit code', str(rp[0]).encode(), str(ry[0]).encode()),
                           ('stdout', rp[1], ry[1]), ('stderr', rp[2], ry[2])):
            if normalise(a, tmp_php, tmp_py) != normalise(b, tmp_php, tmp_py):
                diffs.append('%s: %s differs\n  php: %r\n  py:  %r' % (label, name, a[:400], b[:400]))
        for rel in (files_for(tmp_php) if files_for else []):
            fp, fy = os.path.join(tmp_php, rel), os.path.join(tmp_py, rel)
            if os.path.exists(fp) != os.path.exists(fy):
                diffs.append('%s: %s written by only one side' % (label, rel))
            elif os.path.exists(fp):
                a, b = open(fp, 'rb').read(), open(fy, 'rb').read()
                if normalise(a, tmp_php, tmp_py) != normalise(b, tmp_php, tmp_py):
                    diffs.append('%s: %s differs at byte %d' % (label, rel, first_difference(a, b)))
        return diffs
    finally:
        if '--keep' not in sys.argv:
            shutil.rmtree(tmp_php, ignore_errors=True)
            shutil.rmtree(tmp_py, ignore_errors=True)


def first_difference(a, b):
    for i, (x, y) in enumerate(zip(a, b)):
        if x != y:
            return i
    return min(len(a), len(b))


def cases():
    research = sorted(glob.glob(os.path.join(OUT, 'research', '*.json')))
    planted = os.path.join(DEMO, 'ai_research', 'tests', 'planted')
    for f in research + sorted(glob.glob(os.path.join(OUT, 'validated', '*.json'))):
        if not f.endswith('.report.json'):
            yield 'check ' + os.path.relpath(f, DEMO), 'check_research', (lambda t, f=f: [f]), None
    for f in research + [os.path.join(planted, 'vitex-negundo.json')]:
        slug = os.path.basename(f)
        yield 'claims ' + slug, 'list_claims', (lambda t, f=f: [f, '--out', os.path.join(t, 'claims.json')]), \
            (lambda t: ['claims.json'])
        verdicts = sorted(glob.glob(os.path.join(OUT, 'verdicts', slug[:-5] + '*.json')))
        if f.startswith(planted):
            verdicts = [os.path.join(planted, 'vitex-negundo.verdicts.json')]
        if verdicts:
            yield 'retry ' + slug, 'list_claims', (lambda t, f=f, v=verdicts[0]: [f, '--retry', v]), None
            yield 'apply ' + slug, 'apply_validation', (lambda t, f=f, v=verdicts: [f] + v + ['--out', t]), \
                (lambda t, s=slug: [s, s[:-5] + '.report.json'])
    for f in sorted(glob.glob(os.path.join(DEMO, 'ai_research', 'drugs', '*.txt'))):
        yield 'plan ' + os.path.basename(f), 'batch_plan', (lambda t, f=f: [f]), None
    # the demo database (read only)
    yield 'export all', 'export_drugs', (lambda t: ['--out', t]), (lambda t: ['demo_drugs_state.json', 'manjista.json'])
    for drug_id in ('1', '2', '503'):
        yield 'export drug ' + drug_id, 'export_drugs', (lambda t, d=drug_id: ['--drug', d]), None
    # dry-run imports (each rolls back and restores the AUTO_INCREMENT counters) and the idempotent migration
    for folder in (os.path.join(OUT, 'validated'), os.path.join(planted, 'validated')):
        yield 'import dry run ' + os.path.relpath(folder, DEMO), 'import_drugs', (lambda t, f=folder: [f, '--dry-run']), None
    yield 'migrate', 'migrate', (lambda t: []), None


REFERS_TO_DRUG = ('single_drug_id', 'drug_id', 'id_of_table')


def import_rows(cmd, folder):
    """Really import folder (a new test Drug), dump the rows the batch wrote, then undo it with the same
    interpreter. Returns (dump, undo output). Ids become "table#n" (n = insert order) so both sides compare."""
    sys.path.insert(0, os.path.join(DEMO, 'tools', 'ai'))
    from drugai import db
    code, out, err = run(cmd + [os.path.join('tools', 'ai', 'import_drugs.' + ('php' if cmd is PHP else 'py')), folder])
    m = __import__('re').search(rb'^Batch (\d+)', out, __import__('re').M)
    if not m:
        raise RuntimeError('import failed: %r %r' % (out[:300], err[:300]))
    batch = int(m.group(1))
    con = db.connect(autocommit=True)
    try:
        with con.cursor() as cur:
            cur.execute('SELECT table_name, row_id, drug_id FROM ai_import_row WHERE batch_id = %s ORDER BY id', (batch,))
            tracked = cur.fetchall()
            ordinal = {}
            for t in tracked:
                ordinal[(t['table_name'], t['row_id'])] = '%s#%d' % (t['table_name'], len(ordinal))

            def norm(table, row):
                out_row = {}
                for k, v in row.items():
                    if k == 'id':
                        continue
                    ref = 'drug___single_drug' if k in REFERS_TO_DRUG else (
                        ('drug___single_drug' if row.get('context') == 'MEDICAL USES NOTES' else row.get('ref_tableName'))
                        if k == 'ref_id' else ('drug___part' if k == 'part_used_id' else None))
                    if ref is not None and v is not None and (ref, int(v)) in ordinal:
                        v = ordinal[(ref, int(v))]
                    elif hasattr(v, 'isoformat'):
                        v = '<time>'
                    out_row[k] = v if isinstance(v, (str, int, type(None))) else str(v)
                return out_row
            dump = []
            for t in tracked:
                cur.execute('SELECT * FROM `%s` WHERE id = %%s' % t['table_name'], (t['row_id'],))
                dump.append((ordinal[(t['table_name'], t['row_id'])], norm(t['table_name'], cur.fetchone())))
            cur.execute('SELECT file, scientific_name, drug_id, outcome, message FROM ai_import_drug WHERE batch_id = %s ORDER BY id', (batch,))
            dump.append(('ai_import_drug', [norm('ai_import_drug', r) for r in cur.fetchall()]))
    finally:
        con.close()
    undo = run(cmd + [os.path.join('tools', 'ai', 'import_drugs.' + ('php' if cmd is PHP else 'py')), '--undo', str(batch)])
    return dump, normalise(undo[1], '', '').replace(str(batch).encode(), b'<batch>')


def compare_import_rows():
    """Decision 2: the database rows a real import writes, and its undo, are the same from PHP and Python."""
    import json
    folder = tempfile.mkdtemp(prefix='parity-import-')
    try:
        with open(os.path.join(OUT, 'validated', 'vitex-negundo.json'), encoding='utf-8') as f:
            doc = json.load(f)
        doc['drug'].update({'scientific_name': 'Testia parityi', 'common_name': 'Testparity', 'synonyms': []})
        doc['names']['0'] = []
        with open(os.path.join(folder, 'testia-parityi.json'), 'w', encoding='utf-8') as f:
            json.dump(doc, f, ensure_ascii=False)
        php_dump, php_undo = import_rows(PHP, folder)
        py_dump, py_undo = import_rows(PY, folder)
    finally:
        shutil.rmtree(folder, ignore_errors=True)
    diffs = []
    if len(php_dump) != len(py_dump):
        diffs.append('import rows: PHP wrote %d rows, Python %d' % (len(php_dump), len(py_dump)))
    for a, b in zip(php_dump, py_dump):
        if a != b:
            diffs.append('import rows: first difference\n  php: %r\n  py:  %r' % (a, b))
            break
    if php_undo != py_undo:
        diffs.append('undo output differs\n  php: %r\n  py:  %r' % (php_undo, py_undo))
    print('import rows: %d rows compared' % len(php_dump))
    if len(php_dump) < 10:
        diffs.append('import rows: the test Drug was not imported (%r)' % (php_dump[-1:],))
    return diffs


def main():
    diffs = []
    n = 0
    for label, script, args_for, files_for in cases():
        n += 1
        diffs += compare(label, script, args_for, files_for)
    n += 1
    diffs += compare_import_rows()
    for d in diffs:
        print(d)
    print('%d cases, %d differences' % (n, len(diffs)))
    return 1 if diffs else 0


if __name__ == '__main__':
    sys.exit(main())
