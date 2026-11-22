<?php
/*
 * End-to-end tests for tools/ai/import_drugs.php against the demo database.
 *
 * Fixtures are copies of ai_research/examples/manjista.json under a new scientific name, written
 * to a temp folder. Every batch the tests import is undone again, and the tests check that the
 * demo database is left with the same table contents it started with.
 * "Same contents" = CHECKSUM TABLE of every table except the ai_import_* tracking tables
 * (they keep the audit of each batch and its undo).
 *
 * Needs the migration: tools\php\php.exe tools\ai\migrate.php
 * Run from the demo folder:   tools\php\php.exe tests\ai\test_import_drugs.php
 * Exit code 0 = pass, 1 = fail.
 */
require_once __DIR__ . '/../../admin/env.php';   // dies unless DB_NAME is exactly ayushman_demo
require_once __DIR__ . '/fixtures.php';   // manjista_as(), allowlisted()

$failures = array();
$passed = 0;
function check($name, $cond, $detail = '')
{
    global $failures, $passed;
    if ($cond) { $passed++; return; }
    $failures[] = $name . ($detail !== '' ? "\n      " . $detail : '');
}
function same($name, $expected, $actual)
{
    check($name, $expected === $actual,
        'expected ' . json_encode($expected, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE)
        . "\n      actual   " . json_encode($actual, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE));
}
function finish()
{
    global $failures, $passed, $fixtureDirs;
    foreach ($fixtureDirs as $dir) {
        array_map('unlink', glob($dir . DIRECTORY_SEPARATOR . '*'));
        rmdir($dir);
    }
    if ($failures) {
        echo 'FAIL (' . count($failures) . "):\n  - " . implode("\n  - ", $failures) . "\n";
        exit(1);
    }
    echo "PASS: $passed checks\n";
    exit(0);
}

mysqli_report(MYSQLI_REPORT_OFF);
$con = @mysqli_connect(HOST, USER, PASS, DB);
if (!$con) { fwrite(STDERR, "FAIL: cannot connect to the demo database\n"); exit(1); }
$con->set_charset('utf8mb4');

function rows($sql, array $params = array())
{
    global $con;
    $stmt = $con->prepare($sql);
    if ($params) {
        $stmt->bind_param(str_repeat('s', count($params)), ...$params);
    }
    $stmt->execute();
    return $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
}

/** CHECKSUM TABLE of every table except ai_import_*. */
function snapshot()
{
    global $con;
    $sums = array();
    foreach ($con->query('SHOW TABLES')->fetch_all() as $t) {
        if (strpos($t[0], 'ai_import_') === 0) {
            continue;
        }
        $sums[$t[0]] = $con->query('CHECKSUM TABLE `' . $t[0] . '`')->fetch_row()[1];
    }
    return $sums;
}

/** AUTO_INCREMENT counter of every table (fresh, not the cached statistics). */
function counters()
{
    global $con;
    $con->query('SET SESSION information_schema_stats_expiry = 0');
    $out = array();
    foreach (rows('SELECT table_name AS t, auto_increment AS a FROM information_schema.tables WHERE table_schema = DATABASE()') as $r) {
        $out[$r['t']] = $r['a'];
    }
    ksort($out);
    return $out;
}

/** Tables whose contents differ between two snapshots. */
function changed_tables(array $before, array $after)
{
    $diff = array();
    foreach ($before + $after as $t => $_) {
        if (!isset($before[$t], $after[$t]) || $before[$t] !== $after[$t]) {
            $diff[] = $t;
        }
    }
    return $diff;
}

/** Run the importer CLI; returns [exit code, stdout + stderr]. */
function import_cli(array $args)
{
    $cmd = array_merge(array(PHP_BINARY, __DIR__ . '/../../tools/ai/import_drugs.php'), $args);
    $p = proc_open($cmd, array(1 => array('pipe', 'w'), 2 => array('pipe', 'w')), $pipes, dirname(__DIR__, 2));
    $out = stream_get_contents($pipes[1]) . stream_get_contents($pipes[2]);
    fclose($pipes[1]);
    fclose($pipes[2]);
    return array(proc_close($p), $out);
}

/** One Drug as Drug JSON, via the exporter. */
function export_drug($id)
{
    $cmd = array(PHP_BINARY, __DIR__ . '/../../tools/ai/export_drugs.php', '--drug', (string) $id);
    $p = proc_open($cmd, array(1 => array('pipe', 'w'), 2 => array('pipe', 'w')), $pipes, dirname(__DIR__, 2));
    $json = stream_get_contents($pipes[1]);
    stream_get_contents($pipes[2]);
    fclose($pipes[1]);
    fclose($pipes[2]);
    proc_close($p);
    return json_decode($json, true);
}

function batch_id_from($out)
{
    return preg_match('/^Batch (\d+)/m', $out, $m) ? (int) $m[1] : 0;
}

/** Write Drug JSON fixtures (file name => document) to a fresh temp folder. */
$fixtureDirs = array();
function fixture_dir(array $files)
{
    global $fixtureDirs;
    $dir = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'ai_import_test_' . getmypid() . '_' . mt_rand();
    mkdir($dir);
    $fixtureDirs[] = $dir;
    foreach ($files as $name => $doc) {
        file_put_contents($dir . DIRECTORY_SEPARATOR . $name, json_encode($doc, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE));
    }
    return $dir;
}

// ---- preconditions ----------------------------------------------------------
if (!rows("SELECT 1 FROM information_schema.tables WHERE table_schema = DATABASE() AND table_name = 'ai_import_row'")) {
    fwrite(STDERR, "FAIL: run tools\\php\\php.exe tools\\ai\\migrate.php first\n");
    exit(1);
}
$leftover = rows("SELECT id, drug_Name FROM drug___single_drug WHERE drug_Name LIKE '%(Testia %'");
if ($leftover) {
    fwrite(STDERR, 'FAIL: test Drugs left from an earlier run: ' . json_encode($leftover) . " - undo their batch first\n");
    exit(1);
}

$manjistaDoc = json_decode(file_get_contents(__DIR__ . '/../../ai_research/examples/manjista.json'), true);
$start = snapshot();

// ---- dry run: reports, writes nothing ---------------------------------------
$beforeCounters = counters();
$dir = fixture_dir(array('testia-dryii.json' => manjista_as('Testdry', 'Testia dryii')));
list($code, $out) = import_cli(array($dir, '--dry-run'));
same('dry run exits 0', 0, $code);
check('dry run says so and gives no batch', strpos($out, 'DRY RUN') !== false && batch_id_from($out) === 0, $out);
check('dry run reports what it would import', preg_match('/^imported \(1\)\R  Testdry \(Testia dryii\)/m', $out) === 1, $out);
same('dry run leaves every table unchanged', array(), changed_tables($start, snapshot()));
same('dry run leaves every AUTO_INCREMENT counter unchanged', $beforeCounters, counters());

// ---- import one new Drug, then undo it --------------------------------------
$doc = manjista_as('Testmadder', 'Testia importii');
$doc['drug']['synonyms'] = array('Testia oldname');
// a description note with two sources: the first becomes the note's link, the rest a References line
$doc['description'][] = array('heading' => 'Habitat', 'html' => '<p>Grows on hills.</p>', 'photo' => '', 'photo_tag' => '',
    'evidence' => 'evidence-based', 'sources' => array(
        array('url' => 'https://powo.science.kew.org/a', 'label' => 'POWO'),
        array('url' => 'https://www.ncbi.nlm.nih.gov/pmc/b', 'label' => 'PMC study'),
    ));
$dir = fixture_dir(array('testia-importii.json' => $doc));
list($code, $out) = import_cli(array($dir));
same('import exits 0', 0, $code);
$batch = batch_id_from($out);
check('import prints its batch id', $batch > 0, $out);

$drug = rows("SELECT * FROM drug___single_drug WHERE drug_Name = 'Testmadder (Testia importii)'");
same('one Drug named "Common (Scientific)"', 1, count($drug));
if ($drug) {
    $d = $drug[0];
    same('placeholder icon', '../images/No_Image.png', $d['icon_Image']);
    same('ai_generated flag', 1, (int) $d['ai_generated']);
    same('origin and family', array('Plant', 'Rubiaceae'), array($d['origin'], $d['family_Name']));

    // names: every language, in order; language 1 = scientific name + synonyms
    $expected = array();
    foreach ($doc['names']['0'] as $n) { $expected[] = array('0', $n['value']); }
    $expected[] = array('1', 'Testia importii');
    $expected[] = array('1', 'Testia oldname');
    foreach (array('2', '3', '4', '5', '6') as $lang) {
        foreach ($doc['names'][$lang] as $n) { $expected[] = array($lang, $n['value']); }
    }
    $got = array_map(function ($r) { return array((string) $r['language'], $r['name']); },
        rows('SELECT language, name FROM drug___single_drug_names WHERE drug_id = ? ORDER BY id', array($d['id'])));
    same('names in every language, Testmadder added to language 0', array_merge(array(array('0', 'Testmadder')), $expected), $got);

    // description: SINGLE DRUG NOTES on the Drug, same text as Manjista's, link from the first source
    $notes = rows("SELECT heading, notes, link, link_word, photo, photo_tag FROM notes
                   WHERE ref_tableName = 'drug___single_drug' AND context = 'SINGLE DRUG NOTES' AND ref_id = ? ORDER BY id", array($d['id']));
    same('one note per description entry', count($doc['description']), count($notes));
    $first = $doc['description'][0];
    same('first note copies the file', array($first['heading'], $first['html'], $first['sources'][0]['url'], $first['sources'][0]['label']),
        array($notes[0]['heading'], $notes[0]['notes'], $notes[0]['link'], $notes[0]['link_word']));
    $last = end($notes);
    same('blank photo -> placeholder', '../images/No_Image.png', $last['photo']);
    same('first source -> link, further sources -> References line', array(
        'https://powo.science.kew.org/a', 'POWO',
        '<p>Grows on hills.</p><p>References: <a href="https://www.ncbi.nlm.nih.gov/pmc/b" target="_blank">PMC study</a></p>',
    ), array($last['link'], $last['link_word'], $last['notes']));
}

$importOut = $out;
if ($drug) {
    $logs = rows("SELECT user_name, module, section, action, table_effected FROM logs
                  WHERE table_effected = 'drug___single_drug' AND id_of_table = ?", array($drug[0]['id']));
    same('one audit log row by ai-importer', array(array('user_name' => 'ai-importer', 'module' => 'DRUGS',
        'section' => 'GENERAL DETAILES', 'action' => 'AI import', 'table_effected' => 'drug___single_drug')), $logs);
    $line = "Testmadder (Testia importii) [Drug {$drug[0]['id']}]";
    check('report lists the Drug under imported', preg_match('/^imported \(1\)\R  ' . preg_quote($line, '/') . '/m', $importOut) === 1, $importOut);
    check('report lists the Drug under the placeholder image', preg_match('/^Using the placeholder image.*\(1\).*\R  ' . preg_quote($line, '/') . '$/m', $importOut) === 1, $importOut);
}

list($code, $out) = import_cli(array('--undo', (string) $batch));
same('undo exits 0', 0, $code);
same('undo restores every table', array(), changed_tables($start, snapshot()));

// ---- a failure mid-Drug rolls back only that Drug ---------------------------
$bad = manjista_as('Testbad', 'Testia brokenii');
$bad['names']['6'][] = array('value' => str_repeat('x', 600), 'sources' => array(array('url' => 'https://powo.science.kew.org/n', 'label' => 'POWO')));   // > VARCHAR(500): fails after the Drug row
$dir = fixture_dir(array(
    'a-testia-goodii.json' => manjista_as('Testgood', 'Testia goodii'),
    'b-testia-brokenii.json' => $bad,
    'c-manjista.json' => $manjistaDoc,               // the demo's own Manjista: nothing left to fill
));
file_put_contents($dir . '/d-not-json.json', '{ broken');   // not JSON at all
list($code, $out) = import_cli(array($dir));
same('a batch with a failed or invalid Drug exits 1', 1, $code);
$batch = batch_id_from($out);
same('good Drug imported', 1, count(rows("SELECT id FROM drug___single_drug WHERE drug_Name = 'Testgood (Testia goodii)'")));
same('failed Drug left nothing behind', array(), rows("SELECT id FROM drug___single_drug WHERE drug_Name LIKE 'Testbad%'"));
same('outcome per file', array(
    array('file' => 'a-testia-goodii.json', 'outcome' => 'imported'),
    array('file' => 'b-testia-brokenii.json', 'outcome' => 'failed'),
    array('file' => 'c-manjista.json', 'outcome' => 'skipped-complete'),
    array('file' => 'd-not-json.json', 'outcome' => 'invalid'),
), rows('SELECT file, outcome FROM ai_import_drug WHERE batch_id = ? ORDER BY id', array($batch)));
check('report names the failure', strpos($out, 'b-testia-brokenii.json') !== false && preg_match('/^failed \(1\)/m', $out) === 1, $out);
import_cli(array('--undo', (string) $batch));
same('undo after a mixed batch restores every table', array(), changed_tables($start, snapshot()));

// ---- identity: exact match, same batch, synonym and common-name matches -------
$dupA = manjista_as('Testdup', 'Testia duplicatii');
$dupA['drug']['synonyms'] = array('Testia aliasii');
$dupB = manjista_as('Testdup two', 'Testia duplicatii L.');
$syn = manjista_as('Testsyn', 'Testia synonymii');
$syn['drug']['synonyms'] = array('Rubia cordifolia');                // Manjista's scientific name
$common = manjista_as('Indian Madder', 'Testia commonii');           // one of Manjista's common names
$alias = manjista_as('Testalias', 'Testia aliasii');                 // only a synonym of Testdup
$files = array(
    'a-manjista.json' => $manjistaDoc,
    'b-dup-a.json' => $dupA,
    'c-dup-b.json' => $dupB,
    'd-synonym.json' => $syn,
    'e-common.json' => $common,
    'f-alias.json' => $alias,
);
$expectedOutcomes = array(
    'a-manjista.json' => 'skipped-complete',
    'b-dup-a.json' => 'imported',
    'c-dup-b.json' => 'skipped-existing',
    'd-synonym.json' => 'maybe-duplicate',
    'e-common.json' => 'maybe-duplicate',
    'f-alias.json' => 'maybe-duplicate',
);
$dir = fixture_dir($files);
list($code, $dryOut) = import_cli(array($dir, '--dry-run'));
same('identity dry run exits 0', 0, $code);
same('identity dry run writes nothing', array(), changed_tables($start, snapshot()));
list($code, $out) = import_cli(array($dir));
$batch = batch_id_from($out);
$outcomes = array();
foreach (rows('SELECT file, outcome FROM ai_import_drug WHERE batch_id = ? ORDER BY id', array($batch)) as $r) {
    $outcomes[$r['file']] = $r['outcome'];
}
same('outcome per file: exact match skipped, synonym/common-name matches held back', $expectedOutcomes, $outcomes);
same('only one new Drug written', 1, count(rows("SELECT id FROM drug___single_drug WHERE drug_Name LIKE '%(Testia %'")));
foreach (array('skipped-complete (1)', 'skipped-existing (1)', 'maybe-duplicate (3)', 'imported (1)') as $heading) {
    check("dry run and real run agree: $heading", strpos($dryOut, "\n$heading\n") !== false && strpos($out, "\n$heading\n") !== false, $dryOut . "\n----\n" . $out);
}
import_cli(array('--undo', (string) $batch));
same('undo after the identity batch restores every table', array(), changed_tables($start, snapshot()));

// ---- undo never removes what an admin added to an imported Drug -------------
$dir = fixture_dir(array('testia-guardii.json' => manjista_as('Testguard', 'Testia guardii')));
list($code, $out) = import_cli(array($dir));
$batch = batch_id_from($out);
$guard = rows("SELECT id FROM drug___single_drug WHERE drug_Name = 'Testguard (Testia guardii)'");
$drugId = (int) $guard[0]['id'];
$con->query("INSERT INTO drug___single_drug_names (drug_id, language, name) VALUES ($drugId, 3, 'admin added')");
$adminRow = $con->insert_id;
$beforeUndo = snapshot();
list($code, $out) = import_cli(array('--undo', (string) $batch));
same('undo refuses when an admin added rows to an imported Drug', 1, $code);
check('undo says which rows block it', strpos($out, 'drug___single_drug_names') !== false, $out);
same('refused undo changes nothing', array(), changed_tables($beforeUndo, snapshot()));
$con->query("DELETE FROM drug___single_drug_names WHERE id = $adminRow");
list($code, $out) = import_cli(array('--undo', (string) $batch));
same('undo works once the admin row is gone', 0, $code);
same('undo after the guard test restores every table', array(), changed_tables($start, snapshot()));

// ---- structured sections: a Manjista copy matches the original --------------
$structured = array('parts_used', 'natural_content', 'medical_uses', 'medical_uses_notes', 'dosage_forms',
    'food_forms', 'important_formulations', 'lab_values', 'legal_status',
    'experimental_pharmacology', 'basic_pharmacology', 'clinical_pharmacology', 'pharmacokinetics',
    'pharmacodynamics', 'pharmacovigilance');
$sectionDoc = manjista_as('Testsection', 'Testia sectionii');
$dir = fixture_dir(array('testia-sectionii.json' => $sectionDoc));
list($code, $out) = import_cli(array($dir));
same('section copy imports', 0, $code);
$batch = batch_id_from($out);
$copyId = (int) rows("SELECT id FROM drug___single_drug WHERE drug_Name = 'Testsection (Testia sectionii)'")[0]['id'];
$copy = export_drug($copyId);
foreach ($structured as $section) {
    same("copy matches its file: $section", $sectionDoc[$section], $copy[$section]);
}
foreach (array('clinical_pharmacology' => 'drug___clinical_pharmacology', 'pharmacokinetics' => 'drug___pharmacokinetics') as $key => $table) {
    same("Manjista has no $key (precondition)", array(), $manjistaDoc[$key]);
    same("blank section writes no rows: $table", array(), rows("SELECT id FROM `$table` WHERE single_drug_id = ?", array($copyId)));
}
import_cli(array('--undo', (string) $batch));
same('undo after the section copy restores every table', array(), changed_tables($start, snapshot()));

// ---- section rules: note per row, Traditional use label, sources, new part, fixed lists
$extra = manjista_as('Testextra', 'Testia extraii');
$who = array(array('url' => 'https://www.who.int/monograph', 'label' => 'WHO'));
$extra['important_formulations'] = array(array('formulation' => 'Testarishta', 'parts_used' => 'Root', 'system_of_medicine' => 'Ayurveda',
    'dosage_form_under' => '', 'dosage_form_som' => '', 'evidence' => 'evidence-based', 'notes' => array(),
    'sources' => array(array('url' => 'https://pcimh.gov.in/afi', 'label' => 'AFI'))));
$extra['natural_content'] = array(
    array('type' => 1, 'category' => 'Alkaloid', 'sub_category' => '', 'phyto_chemical' => 'Testone',
        'parts_used' => 'Root', 'range_of_value' => '', 'evidence' => 'evidence-based', 'notes' => array(),
        'sources' => array(array('url' => 'https://pubchem.ncbi.nlm.nih.gov/a', 'label' => 'PubChem'),
            array('url' => 'https://www.ncbi.nlm.nih.gov/pmc/b', 'label' => 'PMC study'))),
);
$extra['medical_uses'] = array(array('medical_use_type' => 0, 'type' => 1, 'diseases' => 'Fever', 'disease_condition' => '',
    'part' => 'Rhizome', 'roa' => 'Oral', 'dosage_form' => '', 'dosage' => '', 'efficacy' => array('Traditional use', 'Traditional use'),
    'evidence' => 'traditional-use', 'notes' => array(),
    'sources' => array(array('url' => '', 'label' => 'Charaka Samhita'), array('url' => 'https://pubmed.ncbi.nlm.nih.gov/1/', 'label' => 'PMC'))));
$noLevel = manjista_as('Testnolevel', 'Testia nolevelii');      // evidence-based but no evidence level
$noLevel['medical_uses'][0]['evidence'] = 'evidence-based';
$noLevel['medical_uses'][0]['efficacy'] = array();
$mixed = manjista_as('Testmixed', 'Testia mixedii');            // evidence-based yet labelled Traditional use
$mixed['medical_uses'][0]['evidence'] = 'evidence-based';
$mixed['medical_uses'][0]['efficacy'] = array('Traditional use', 'Clinical evidence');
$extra['pharmacovigilance'] = array(
    array('index' => 6, 'heading' => '', 'sub_heading' => '', 'evidence' => 'evidence-based', 'sources' => $who, 'notes' => array()),
    array('index' => 0, 'heading' => 'Some other text', 'sub_heading' => 'Mild', 'evidence' => 'evidence-based', 'sources' => $who, 'notes' => array()),
);
$badIndex = manjista_as('Testindex', 'Testia indexii');
$badIndex['pharmacovigilance'][0]['index'] = 10;
$extra['pharmacodynamics'] = array(
    array('heading' => '', 'sub_heading' => '', 'index_sort' => 3, 'evidence' => 'evidence-based', 'sources' => $who, 'notes' => array()),
    array('heading' => 'Kept as written', 'sub_heading' => '', 'index_sort' => 4, 'evidence' => 'evidence-based', 'sources' => $who, 'notes' => array()),
);
$extra['basic_pharmacology'] = array(array('heading' => '', 'index_sort' => 3, 'evidence' => '', 'sources' => $who, 'notes' => array()));
$extra['pharmacokinetics'] = array(array('heading' => '', 'index_sort' => 9, 'evidence' => '', 'sources' => $who, 'notes' => array()));
$badPd = manjista_as('Testpd', 'Testia pdii');
$badPd['pharmacodynamics'][0]['index_sort'] = 13;      // the page renders 0-12 only
$badBasic = manjista_as('Testbasic', 'Testia basicii');
$badBasic['basic_pharmacology'][0]['index_sort'] = 4;  // admin list is 0-3
$badLab = manjista_as('Testlab', 'Testia labii');
$badLab['lab_values'][0]['type'] = 'Smell Test';
$badLegal = manjista_as('Testlegal', 'Testia legalii');
$badLegal['legal_status'][0]['authority'] = 'WHO';
$badReliability = manjista_as('Testrel', 'Testia relii');
$badReliability['medical_uses'][0]['efficacy'] = array('Very strong');
$dir = fixture_dir(array('a-extra.json' => $extra, 'b-lab.json' => $badLab, 'c-legal.json' => $badLegal, 'd-rel.json' => $badReliability,
    'e-nolevel.json' => $noLevel, 'f-mixed.json' => $mixed, 'g-index.json' => $badIndex, 'h-pd.json' => $badPd,
    'i-basic.json' => $badBasic));
list($code, $out) = import_cli(array($dir));
$batch = batch_id_from($out);
$outcomes = array();
foreach (rows('SELECT file, outcome FROM ai_import_drug WHERE batch_id = ? ORDER BY id', array($batch)) as $r) {
    $outcomes[$r['file']] = $r['outcome'];
}
same('values outside the fixed lists, or evidence that disagrees with Reliability, make the Drug invalid',
    array('a-extra.json' => 'imported', 'b-lab.json' => 'invalid', 'c-legal.json' => 'invalid', 'd-rel.json' => 'invalid',
        'e-nolevel.json' => 'invalid', 'f-mixed.json' => 'invalid', 'g-index.json' => 'invalid', 'h-pd.json' => 'invalid',
        'i-basic.json' => 'invalid'), $outcomes);
check('report says which Reliability value is unknown', strpos($out, 'Very strong') !== false, $out);
$extraId = (int) rows("SELECT id FROM drug___single_drug WHERE drug_Name = 'Testextra (Testia extraii)'")[0]['id'];
$got = export_drug($extraId);
$blankNote = array('heading' => '', 'html' => '', 'photo' => '', 'photo_tag' => '', 'evidence' => '', 'sources' => array());
same('a row without notes gets one blank note (the pages INNER JOIN notes)', array($blankNote), $got['important_formulations'][0]['notes']);
$mu = $got['medical_uses'][0];
same('row without a reference column: first source -> its note link, further sources -> References line', array(
    array(array('url' => 'https://pubchem.ncbi.nlm.nih.gov/a', 'label' => 'PubChem')),
    '<p>References: <a href="https://www.ncbi.nlm.nih.gov/pmc/b" target="_blank">PMC study</a></p>',
), array($got['natural_content'][0]['notes'][0]['sources'], $got['natural_content'][0]['notes'][0]['html']));
same('traditional-use claim keeps one Reliability "Traditional use" (no duplicates)', array(array('Traditional use'), 'traditional-use'), array($mu['efficacy'], $mu['evidence']));
same('new part is created and used', 'Rhizome', $mu['part']);
same('pharmacovigilance heading comes from its index, whatever the file says', array(
    array(6, 'Precautions /Warning (with Other Medicines)', ''),
    array(0, 'Side Effects', 'Mild'),
), array_map(function ($r) { return array($r['index'], $r['heading'], $r['sub_heading']); }, $got['pharmacovigilance']));
same('blank pharmacology heading -> admin heading for its index; a written heading is kept', array(
    array(3, 'Dose-Response Relationship'), array(4, 'Kept as written'), array(3, 'Routes Of Administration'), array(9, 'Plasma Half Life(t 1/2)'),
), array_map(function ($r) { return array($r['index_sort'], $r['heading']); },
    array_merge($got['pharmacodynamics'], $got['basic_pharmacology'], $got['pharmacokinetics'])));
same('first source -> referene, further sources -> References line in the note', array(
    array(array('url' => '', 'label' => 'Charaka Samhita')),
    '<p>References: <a href="https://pubmed.ncbi.nlm.nih.gov/1/" target="_blank">PMC</a></p>',
), array($mu['sources'], $mu['notes'][0]['html']));

// undo refuses while an admin note hangs off an imported row
$ncId = (int) rows('SELECT id FROM drug___natural_content WHERE single_drug_id = ?', array($extraId))[0]['id'];
$con->query("INSERT INTO notes (heading, notes, ref_tableName, ref_id, context) VALUES ('admin', '<p>x</p>', 'drug___natural_content', $ncId, 'NATURAL CONTENT')");
$adminNote = $con->insert_id;
list($code, $out) = import_cli(array('--undo', (string) $batch));
same('undo refuses when an admin added a note to an imported row', 1, $code);
check('undo names the notes table', strpos($out, 'notes') !== false, $out);
$con->query("DELETE FROM notes WHERE id = $adminNote");
list($code, $out) = import_cli(array('--undo', (string) $batch));
same('undo works once the admin note is gone', 0, $code);
same('undo after the section rules batch restores every table (new part removed too)', array(), changed_tables($start, snapshot()));

// ---- per-Drug undo: --undo <batch> --drug <id> removes only that Drug's rows ----------
$pa = manjista_as('Testundoa', 'Testia undoaii');
$pb = manjista_as('Testundob', 'Testia undobii');
$pa['medical_uses'][0]['part'] = 'Testpartia';   // a new part: created while importing A, used by B too
$pb['medical_uses'][0]['part'] = 'Testpartia';
$neemFill = allowlisted(json_decode(file_get_contents(__DIR__ . '/../../ai_research/examples/manjista.json'), true));   // and a fill onto Neem (Drug 4)
$neemFill['drug']['scientific_name'] = 'Azadirachta indica';
$neemFill['drug']['common_name'] = '';
foreach ($neemFill['names'] as $lang => $names) {
    $neemFill['names'][$lang] = array();
}
foreach (DRUG_SECTIONS as $key) {
    $neemFill[$key] = array();
}
$neemFill['clinical_pharmacology'] = array(array('heading' => 'Randomised trial', 'evidence' => '', 'sources' => array(),
    'notes' => array(array('heading' => 'Trial', 'html' => '<p>Test trial.</p>', 'photo' => '', 'photo_tag' => '', 'evidence' => '',
        'sources' => array(array('url' => 'https://pubmed.ncbi.nlm.nih.gov/999/', 'label' => 'PubMed'))))));
$neemBefore = export_drug(4);
list($code, $out) = import_cli(array(fixture_dir(array('a-undo.json' => $pa, 'b-undo.json' => $pb, 'c-neem.json' => $neemFill))));
$batch = batch_id_from($out);
$idA = (int) rows("SELECT id FROM drug___single_drug WHERE drug_Name = 'Testundoa (Testia undoaii)'")[0]['id'];
$idB = (int) rows("SELECT id FROM drug___single_drug WHERE drug_Name = 'Testundob (Testia undobii)'")[0]['id'];
same('the batch imported two Drugs and filled Neem', array('imported', 'imported', 'filled'),
    array_column(rows('SELECT outcome FROM ai_import_drug WHERE batch_id = ? ORDER BY file', array($batch)), 'outcome'));
$aBefore = export_drug($idA);
list($code, $out) = import_cli(array('--undo', (string) $batch, '--drug', (string) $idA));
same('per-Drug undo refuses while another Drug of the batch uses a part this Drug added', 1, $code);
check('says the part blocks it', strpos($out, 'part') !== false, $out);

// an admin row on the Drug blocks its per-Drug undo, as it blocks a batch undo
$con->query("INSERT INTO drug___single_drug_names (drug_id, language, name) VALUES ($idB, 3, 'Admin name')");
$adminName = $con->insert_id;
list($code, $out) = import_cli(array('--undo', (string) $batch, '--drug', (string) $idB));
same('per-Drug undo refuses while an admin row hangs off the Drug', 1, $code);
check('names the table', strpos($out, 'drug___single_drug_names') !== false, $out);
$con->query("DELETE FROM drug___single_drug_names WHERE id = $adminName");

list($code, $out) = import_cli(array('--undo', (string) $batch, '--drug', (string) $idB));
same('per-Drug undo of the other Drug works', 0, $code);
same('it removes that Drug', array(), rows('SELECT id FROM drug___single_drug WHERE id = ?', array($idB)));
same('and leaves the rest of the batch as it was', $aBefore, export_drug($idA));
same('the Drug is marked undone, the batch is not', array(true, null), array(
    rows('SELECT undone_at FROM ai_import_drug WHERE batch_id = ? AND drug_id = ?', array($batch, $idB))[0]['undone_at'] !== null,
    rows('SELECT undone_at FROM ai_import_batch WHERE id = ?', array($batch))[0]['undone_at']));
list($code, $out) = import_cli(array('--undo', (string) $batch, '--drug', (string) $idB));
same('a Drug cannot be undone twice', 1, $code);
list($code, $out) = import_cli(array('--undo', (string) $batch, '--drug', '999999'));
same('a Drug the batch did not write is refused', 1, $code);
list($code, $out) = import_cli(array('--drug', (string) $idA));
same('--drug needs --undo', 1, $code);

// a filled Drug: per-Drug undo removes only what the fill added
list($code, $out) = import_cli(array('--undo', (string) $batch, '--drug', '4'));
same('per-Drug undo of a filled Drug works', 0, $code);
same('Neem is back as it was', $neemBefore, export_drug(4));

// replacing a Drug: after its per-Drug undo, its file imports again as a new Drug
list($code, $out) = import_cli(array(fixture_dir(array('b-undo.json' => $pb))));
$batch2 = batch_id_from($out);
same('the undone Drug imports again as new', array('imported'), array_column(rows('SELECT outcome FROM ai_import_drug WHERE batch_id = ?', array($batch2)), 'outcome'));
check('with a new id', (int) rows("SELECT id FROM drug___single_drug WHERE drug_Name = 'Testundob (Testia undobii)'")[0]['id'] !== $idB);
list($code, $out) = import_cli(array('--undo', (string) $batch));
same('a full undo refuses while the new import uses the part the batch added', 1, $code);
list($code, $out) = import_cli(array('--undo', (string) $batch2));
same('the new import undoes', 0, $code);

// a full undo after per-Drug undos removes what is left and marks the batch
list($code, $out) = import_cli(array('--undo', (string) $batch));
same('a full undo after per-Drug undos removes the rest', 0, $code);
same('it removes the remaining Drug', array(), rows('SELECT id FROM drug___single_drug WHERE id = ?', array($idA)));
check('and marks the batch undone', rows('SELECT undone_at FROM ai_import_batch WHERE id = ?', array($batch))[0]['undone_at'] !== null);
same('per-Drug and full undo together restore every table (new part removed too)', array(), changed_tables($start, snapshot()));

// ---- fill per heading: a fixed-heading section the Drug already has gets only its empty headings ----
$neemPd = function (array $indexes, $text) {
    $doc = allowlisted(json_decode(file_get_contents(__DIR__ . '/../../ai_research/examples/manjista.json'), true));
    $doc['drug']['scientific_name'] = 'Azadirachta indica';
    $doc['drug']['common_name'] = '';
    foreach ($doc['names'] as $lang => $names) {
        $doc['names'][$lang] = array();
    }
    foreach (DRUG_SECTIONS as $key) {
        $doc[$key] = array();
    }
    foreach ($indexes as $i) {
        $doc['pharmacovigilance'][] = array('heading' => '', 'sub_heading' => '', 'index' => $i, 'evidence' => 'evidence-based',
            'sources' => array(array('url' => "https://pubmed.ncbi.nlm.nih.gov/8{$i}/", 'label' => 'PubMed'), array('url' => 'https://www.who.int/m', 'label' => 'WHO')),
            'notes' => array(array('heading' => '', 'html' => "<p>$text PV $i</p>", 'photo' => '', 'photo_tag' => '', 'evidence' => 'evidence-based',
                'sources' => array(array('url' => "https://pubmed.ncbi.nlm.nih.gov/8{$i}/", 'label' => 'PubMed')))));
        $doc['pharmacodynamics'][] = array('heading' => '', 'sub_heading' => '', 'index_sort' => $i, 'evidence' => 'evidence-based',
            'sources' => array(array('url' => "https://pubmed.ncbi.nlm.nih.gov/7{$i}/", 'label' => 'PubMed')),
            'notes' => array(array('heading' => '', 'html' => "<p>$text $i</p>", 'photo' => '', 'photo_tag' => '', 'evidence' => 'evidence-based',
                'sources' => array(array('url' => "https://pubmed.ncbi.nlm.nih.gov/7{$i}/", 'label' => 'PubMed')))));
    }
    return $doc;
};
list($code, $out) = import_cli(array(fixture_dir(array('azadirachta-indica.json' => $neemPd(array(0), 'Mechanism')))));
$batchH1 = batch_id_from($out);
$neemH1 = export_drug(4);
same('a first fill writes Neem\'s mechanism of action', array(0), array_column($neemH1['pharmacodynamics'], 'index_sort'));
list($code, $out) = import_cli(array(fixture_dir(array('azadirachta-indica.json' => $neemPd(array(0, 6), 'Second')))));
$batchH2 = batch_id_from($out);
same('a second file onto the same section is a fill', array('filled'), array_column(rows('SELECT outcome FROM ai_import_drug WHERE batch_id = ?', array($batchH2)), 'outcome'));
$neemH2 = export_drug(4);
check('the report names the heading by its text', strpos($out, 'Drug Interactions') !== false, $out);
same('only the empty heading is written (Drug Interactions, 6); the existing mechanism row is untouched',
    array($neemH1['pharmacodynamics'][0], 6), array($neemH2['pharmacodynamics'][0], $neemH2['pharmacodynamics'][1]['index_sort']));
same('pharmacovigilance too (keyed by index): only the empty heading 6 is added',
    array($neemH1['pharmacovigilance'][0], 6), array($neemH2['pharmacovigilance'][0], $neemH2['pharmacovigilance'][1]['index']));
same('nothing else of Neem changes', array_diff_key($neemH1, array('pharmacodynamics' => 1, 'pharmacovigilance' => 1)),
    array_diff_key($neemH2, array('pharmacodynamics' => 1, 'pharmacovigilance' => 1)));
list($code, $out) = import_cli(array(fixture_dir(array('azadirachta-indica.json' => $neemPd(array(0, 6), 'Third')))));
$batchH3 = batch_id_from($out);
same('a file with only headings Neem already has fills nothing', array('skipped-complete'),
    array_column(rows('SELECT outcome FROM ai_import_drug WHERE batch_id = ?', array($batchH3)), 'outcome'));
import_cli(array('--undo', (string) $batchH3));
list($code, $out) = import_cli(array('--undo', (string) $batchH2, '--drug', '4'));
same('per-Drug undo of a heading fill works', 0, $code);
same('and leaves Neem as after the first fill', $neemH1, export_drug(4));
import_cli(array('--undo', (string) $batchH1));
same('undoing the heading fills restores every table', array(), changed_tables($start, snapshot()));

// ---- a name row left behind by a deleted Drug does not make a file "existing" ----
$con->query("INSERT INTO drug___single_drug_names (drug_id, language, name) VALUES (999999, 1, 'Testia orphanii')");
$orphanName = $con->insert_id;
$dir = fixture_dir(array('testia-orphanii.json' => manjista_as('Testorphan', 'Testia orphanii')));
list($code, $out) = import_cli(array($dir, '--dry-run'));
$con->query("DELETE FROM drug___single_drug_names WHERE id = $orphanName");
check('scientific name of a deleted Drug: imported as new, not filled', preg_match('/^imported \(1\)\R  Testorphan/m', $out) === 1, $out);
same('orphan test leaves every table unchanged', array(), changed_tables($start, snapshot()));

// ---- fill mode: a full Manjista file onto the demo's (complete) Manjista changes nothing ------
$fill = allowlisted(json_decode(file_get_contents(__DIR__ . '/../../ai_research/examples/manjista.json'), true));
$fill['medical_uses'][0]['efficacy'] = array('Very strong');   // Manjista has medical uses: never written, so never checked
$manjistaBefore = export_drug(1);
$dir = fixture_dir(array('rubia-cordifolia.json' => $fill));
list($code, $out) = import_cli(array($dir));
$batch = batch_id_from($out);
same('Manjista file onto the complete Manjista: nothing to fill', array('skipped-complete'),
    array_column(rows('SELECT outcome FROM ai_import_drug WHERE batch_id = ?', array($batch)), 'outcome'));
same('Manjista unchanged', $manjistaBefore, export_drug(1));
same('nothing written', array(), changed_tables($start, snapshot()));
import_cli(array('--undo', (string) $batch));   // close the (empty) batch

// ---- fill mode: an existing Drug gets only the section it lacks (Neem, untouched by the pilot) ----
$fill = allowlisted(json_decode(file_get_contents(__DIR__ . '/../../ai_research/examples/manjista.json'), true));
$fill['drug']['scientific_name'] = 'Azadirachta indica';
$fill['drug']['common_name'] = '';        // a common name would fill Neem's empty language 0
foreach ($fill['names'] as $lang => $names) {
    $fill['names'][$lang] = array();       // names are covered by the stub test below
}
foreach (DRUG_SECTIONS as $key) {
    if ($key !== 'natural_content') {      // Neem already has natural content: never written
        $fill[$key] = array();
    }
}
$fill['clinical_pharmacology'] = array(array('heading' => 'Randomised trial', 'evidence' => '', 'sources' => array(),   // export carries evidence for medical uses only
    'notes' => array(array('heading' => 'Trial', 'html' => '<p>Test trial.</p>', 'photo' => '', 'photo_tag' => '', 'evidence' => '',
        'sources' => array(array('url' => 'https://pubmed.ncbi.nlm.nih.gov/999/', 'label' => 'PubMed'))))));
$neemBefore = export_drug(4);
$dir = fixture_dir(array('azadirachta-indica.json' => $fill));
list($code, $out) = import_cli(array($dir));
$batch = batch_id_from($out);
same('file onto an existing Drug: filled', array('filled'), array_column(rows('SELECT outcome FROM ai_import_drug WHERE batch_id = ?', array($batch)), 'outcome'));
$neemAfter = export_drug(4);
foreach ($neemBefore as $key => $value) {
    if ($key !== 'clinical_pharmacology') {
        same("fill keeps Neem's $key as it was", $value, $neemAfter[$key]);
    }
}
same('fill adds only the section Neem lacked', $fill['clinical_pharmacology'], $neemAfter['clinical_pharmacology']);
same('fill touches only the new rows, their notes and the log', array('drug___clinical_pharmacology', 'logs', 'notes'),
    changed_tables($start, snapshot()));
$clinicalId = (int) rows('SELECT id FROM drug___clinical_pharmacology WHERE single_drug_id = 4')[0]['id'];
$ncAdminId = (int) rows('SELECT id FROM drug___natural_content WHERE single_drug_id = 4 ORDER BY id')[0]['id'];
$con->query("INSERT INTO notes (heading, notes, ref_tableName, ref_id, context) VALUES ('admin', '<p>x</p>', 'drug___natural_content', $ncAdminId, 'NATURAL CONTENT')");
$adminOnOld = $con->insert_id;
$con->query("INSERT INTO notes (heading, notes, ref_tableName, ref_id, context) VALUES ('admin', '<p>x</p>', 'drug___clinical_pharmacology', $clinicalId, 'CLINICAL PHARMACOLOGY')");
$adminOnNew = $con->insert_id;
list($code, $out) = import_cli(array('--undo', (string) $batch));
same('undo of a fill batch refuses while an admin note hangs off a filled row', 1, $code);
$con->query("DELETE FROM notes WHERE id = $adminOnNew");
list($code, $out) = import_cli(array('--undo', (string) $batch));
same('admin edits elsewhere on the Drug do not block undo of a fill batch', 0, $code);
same('undo of a fill batch leaves admin rows alone', 1, count(rows('SELECT id FROM notes WHERE id = ?', array($adminOnOld))));
$con->query("DELETE FROM notes WHERE id = $adminOnOld");
same('undo of a fill batch removes only the filled rows', array(), changed_tables($start, snapshot()));

// ---- fill mode onto a stub: Tulsi, a demo Drug the pilot does not fill (scientific name with author) ---------
$ash = manjista_as('Tulsi', 'Ocimum tenuiflorum L.');
$ash['drug']['family'] = 'Solanaceae';
$ashRowBefore = rows('SELECT drug_Name, family_Name, origin, icon_Image FROM drug___single_drug WHERE id = 3');
$ashBefore = export_drug(3);
$dir = fixture_dir(array('ocimum-tenuiflorum.json' => $ash));
list($code, $out) = import_cli(array($dir));
$batch = batch_id_from($out);
same('"Ocimum tenuiflorum L." fills the existing Tulsi', array(array('outcome' => 'filled', 'drug_id' => 3)),
    rows('SELECT outcome, drug_id FROM ai_import_drug WHERE batch_id = ?', array($batch)));
same('stub Drug row (name, family, origin, icon) unchanged', $ashRowBefore,
    rows('SELECT drug_Name, family_Name, origin, icon_Image FROM drug___single_drug WHERE id = 3'));
$ashAfter = export_drug(3);
foreach (DRUG_SECTIONS as $key) {
    if ($ashBefore[$key]) {
        same("stub: filled section $key left as it was", $ashBefore[$key], $ashAfter[$key]);
    } else {
        same("stub: empty section $key filled from the file", $ash[$key], $ashAfter[$key]);
    }
}
same('stub: scientific name unchanged', array('Ocimum tenuiflorum'), array_merge(array($ashAfter['drug']['scientific_name']), $ashAfter['drug']['synonyms']));
same('stub: empty languages filled (common name first, Sanskrit from the file)',
    array(array('Tulsi'), array_column($ash['names']['2'], 'value')),
    array(array_column($ashAfter['names']['0'], 'value'), array_column($ashAfter['names']['2'], 'value')));
check('report lists the filled stub under the placeholder image (it has no icon)',
    preg_match('/^Using the placeholder image.*\R(  .*\R)*  Tulsi \[Drug 3\]/m', $out) === 1, $out);
import_cli(array('--undo', (string) $batch));
same('undo after filling the stub restores every table', array(), changed_tables($start, snapshot()));

// ---- maybe-duplicate, not-enough-evidence, allowlist, HTML --------------------
$brahmi = manjista_as('Brahmi', 'Testia brahmii');                     // demo has a Drug named Brahmi
$noFamily = manjista_as('Testnofam', 'Testia nofamii');
$noFamily['drug']['family'] = '';
$noCore = manjista_as('Testnocore', 'Testia nocorii');
$noCore['drug']['sources'] = array(array('url' => 'https://www.planetayurveda.com/x', 'label' => 'Not allowlisted'));
$noSection = manjista_as('Testnosection', 'Testia nosectionii');
foreach (DRUG_SECTIONS as $key) {
    $noSection[$key] = array();
}
$clean = manjista_as('Testclean', 'Testia cleanii');
$clean['natural_content'][0]['sources'] = array(array('url' => 'https://www.planetayurveda.com/a', 'label' => 'Not allowlisted'));
$clean['natural_content'][0]['notes'][0]['sources'] = array();
$clean['natural_content'][1]['sources'] = array(array('url' => 'https://www.planetayurveda.com/b', 'label' => 'Not allowlisted'),
    array('url' => 'https://pubmed.ncbi.nlm.nih.gov/7/', 'label' => 'PubMed'));
$clean['natural_content'][1]['notes'][0]['sources'] = array();   // the row's own source covers its note
$clean['natural_content'][2]['sources'] = array();                 // supported only by its first note ...
$clean['natural_content'][2]['notes'][] = array('heading' => 'Uncited', 'html' => '<p>No source.</p>', 'photo' => '',
    'photo_tag' => '', 'evidence' => '', 'sources' => array());     // ... so this note has nothing behind it
$clean['lab_values'][0]['sources'] = array(array('url' => 'https://www.wikidata.org/wiki/Q1', 'label' => 'Wikidata'));
$clean['lab_values'][0]['notes'][0]['sources'] = array();          // Wikidata counts for names and taxonomy only
$clean['names']['2'][0]['sources'] = array(array('url' => 'https://www.wikidata.org/wiki/Q2', 'label' => 'Wikidata'));
$clean['description'] = array(
    array('heading' => 'Dirty', 'evidence' => 'evidence-based', 'photo' => '', 'photo_tag' => '',
        'sources' => array(array('url' => 'https://www.who.int/m', 'label' => 'WHO')),
        'html' => '<p onclick="x()">Hi<script>alert(1)</script> <strong>b</strong><img src="x"> <a href="javascript:alert(1)">j</a> '
            . '<a href="https://www.who.int/m" target="_blank" class="c">w</a> <span style="color:red">c</span> '
            . '<span style="text-decoration: underline;">u</span> <em>e</em><sup>2</sup><!-- c --></p><div>d</div>'),
    array('heading' => 'Broken', 'evidence' => 'evidence-based', 'photo' => '', 'photo_tag' => '',
        'sources' => array(array('url' => 'https://www.who.int/m', 'label' => 'WHO')),
        'html' => '<p><b><i>x</b>y</i> <span style="text-decoration: underline;">u<span class="f">v</span>w</span> <!-- open <img src=x onerror=alert(1)'),
    array('heading' => 'Plain http', 'html' => '<p>Not https.</p>', 'evidence' => 'evidence-based', 'photo' => '', 'photo_tag' => '',
        'sources' => array(array('url' => 'http://pubmed.ncbi.nlm.nih.gov/8/', 'label' => 'PubMed over http'))),
);
$dir = fixture_dir(array('a-brahmi.json' => $brahmi, 'b-nofamily.json' => $noFamily, 'c-nocore.json' => $noCore,
    'd-nosection.json' => $noSection, 'e-clean.json' => $clean));
list($code, $out) = import_cli(array($dir));
$batch = batch_id_from($out);
$outcomes = array();
foreach (rows('SELECT file, outcome FROM ai_import_drug WHERE batch_id = ? ORDER BY id', array($batch)) as $r) {
    $outcomes[$r['file']] = $r['outcome'];
}
same('maybe-duplicate and not-enough-evidence outcomes', array('a-brahmi.json' => 'maybe-duplicate', 'b-nofamily.json' => 'not-enough-evidence',
    'c-nocore.json' => 'not-enough-evidence', 'd-nosection.json' => 'not-enough-evidence', 'e-clean.json' => 'imported'), $outcomes);
same('only the clean Drug was written', array('Testclean (Testia cleanii)'),
    array_column(rows("SELECT drug_Name FROM drug___single_drug WHERE drug_Name LIKE '%(Testia %'"), 'drug_Name'));
check('report lists the not-enough-evidence Drugs', preg_match('/^not-enough-evidence \(3\)/m', $out) === 1, $out);
check('report says how many claims were blanked', preg_match('/Testclean.*4 claim\(s\) blanked/', $out) === 1, $out);
$cleanId = (int) rows("SELECT id FROM drug___single_drug WHERE drug_Name = 'Testclean (Testia cleanii)'")[0]['id'];
$got = export_drug($cleanId);
same('row with only a non-allowlisted source is blanked', count($clean['natural_content']) - 1, count($got['natural_content']));
same('non-allowlisted source dropped, allowlisted one kept (as the note link)',
    array(array('url' => 'https://pubmed.ncbi.nlm.nih.gov/7/', 'label' => 'PubMed')), $got['natural_content'][0]['notes'][0]['sources']);
same('note citing only an http source is blanked; the others are cleaned to the editor\'s tags', array(
    '<p>Hi <strong>b</strong> j <a href="https://www.who.int/m" target="_blank">w</a> c <span style="text-decoration: underline;">u</span> <em>e</em><sup>2</sup></p>d',
    '<p><b><i>x</i></b>y <span style="text-decoration: underline;">uvw</span> &lt;!-- open &lt;img src=x onerror=alert(1)</p>',
), array_column($got['description'], 'html'));
same('in a row supported by one note, a note without a source is blanked', 1, count($got['natural_content'][1]['notes']));
same('Wikidata does not count for a lab value', count($clean['lab_values']) - 1, count($got['lab_values']));
same('Wikidata counts for a name', $clean['names']['2'][0]['value'], $got['names']['2'][0]['value']);
import_cli(array('--undo', (string) $batch));
same('undo after the safety batch restores every table', array(), changed_tables($start, snapshot()));

finish();


