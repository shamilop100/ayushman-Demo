<?php
/*
 * Export Drugs from the demo database as Drug JSON (format v1, ai_research/schema/drug.schema.json).
 *
 * Read-only: SELECT statements only, inside a READ ONLY transaction. Demo only: admin/env.php refuses
 * any database other than ayushman_demo. Credentials come from demo/.env and are never printed or written.
 *
 * Run from the demo folder:
 *   tools\php\php.exe tools\ai\export_drugs.php              write ai_research/examples/manjista.json
 *                                                            and ai_research/examples/demo_drugs_state.json
 *   tools\php\php.exe tools\ai\export_drugs.php --drug 2     print one Drug's JSON to stdout
 *   tools\php\php.exe tools\ai\export_drugs.php --out DIR    write the two files to DIR instead
 *
 * Exit code 0 = done and Manjista validates, 1 = error.
 */
if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit("CLI only.\n");
}

require_once __DIR__ . '/lib/drug_export.php';
require_once __DIR__ . '/lib/drug_schema.php';

const EXAMPLE_DRUG_NAME = 'Manjista';

/** Section tables of a Drug, each read with SELECT * WHERE single_drug_id = ? ORDER BY id. */
const EXPORT_SECTION_TABLES = array('drug___part_used', 'drug___natural_content', 'drug___medical_uses',
    'drug___experimental_pharmacology', 'drug___basic_pharmacology', 'drug___clinical_pharmacology',
    'drug___pharmacokinetics', 'drug___pharmacodynamics', 'drug___pharmacovigilance', 'drug___dosage_form',
    'drug___food_form_used', 'drug___important_formulations', 'drug___lab_values', 'drug___legal_status');

function export_fail($message)
{
    fwrite(STDERR, "export_drugs: $message\n");
    exit(1);
}

/**
 * Run one SELECT as a prepared statement and return all rows.
 * Anything that is not a single SELECT is refused before it reaches the server.
 */
function export_select(mysqli $con, $sql, array $params = array())
{
    if (!preg_match('/^\s*SELECT\s/i', $sql) || strpos($sql, ';') !== false) {
        throw new LogicException('export_drugs only runs single SELECT statements');
    }
    $stmt = $con->prepare($sql);
    if (!$stmt) {
        throw new RuntimeException('query failed: ' . $con->error);
    }
    if ($params) {
        $stmt->bind_param(str_repeat('s', count($params)), ...$params);
    }
    if (!$stmt->execute()) {
        throw new RuntimeException('query failed: ' . $stmt->error);
    }
    $rows = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    $stmt->close();
    return $rows;
}

function export_placeholders(array $ids)
{
    return implode(',', array_fill(0, count($ids), '?'));
}

/** Raw rows for one Drug, in the shape drug_export_assemble() takes; null when the Drug does not exist. */
function export_load_raw(mysqli $con, $drugId, array $parts)
{
    $drug = export_select($con, 'SELECT * FROM drug___single_drug WHERE id = ?', array($drugId));
    if (!$drug) {
        return null;
    }
    $raw = array(
        'drug' => $drug[0],
        'names' => export_select($con, 'SELECT * FROM drug___single_drug_names WHERE drug_id = ? ORDER BY language, id', array($drugId)),
        'parts' => $parts,
        'efficacy' => array(),
        'rows' => array(),
        'notes' => export_select($con,
            "SELECT * FROM notes WHERE ref_id = ? AND ((ref_tableName = 'drug___single_drug' AND context = 'SINGLE DRUG NOTES')
               OR (ref_tableName = 'drug___medical_uses' AND context = 'MEDICAL USES NOTES')) ORDER BY id", array($drugId)),
    );
    foreach (EXPORT_SECTION_TABLES as $table) {
        $rows = export_select($con, "SELECT * FROM `$table` WHERE single_drug_id = ? ORDER BY id", array($drugId));
        $raw['rows'][$table] = $rows;
        if (!$rows) {
            continue;
        }
        $ids = array_column($rows, 'id');
        $raw['notes'] = array_merge($raw['notes'], export_select($con,
            'SELECT * FROM notes WHERE ref_tableName = ? AND ref_id IN (' . export_placeholders($ids) . ")
               AND context <> 'MEDICAL USES NOTES' ORDER BY id",
            array_merge(array($table), $ids)));
        if ($table === 'drug___medical_uses') {
            foreach (export_select($con,
                'SELECT m.ref_id, s.efficency_indicator FROM efficency_set_map m JOIN efficency_set s ON s.id = m.efficency_id
                  WHERE m.ref_tableName = ? AND m.context = ? AND m.ref_id IN (' . export_placeholders($ids) . ') ORDER BY m.id',
                array_merge(array('drug___medical_uses', 'MEDICAL USERS'), $ids)) as $e) {
                $raw['efficacy'][(int) $e['ref_id']][] = $e['efficency_indicator'];
            }
        }
    }
    return $raw;
}

function export_json($value)
{
    return json_encode($value, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) . "\n";
}

/** Return $content unchanged, or stop if it contains the DB password. */
function export_checked($content, $secret, $where)
{
    if ($secret !== '' && strpos($content, $secret) !== false) {
        export_fail("refusing to write $where: it would contain a credential");
    }
    return $content;
}

function export_write($path, $content, $secret)
{
    if (file_put_contents($path, export_checked($content, $secret, basename($path))) === false) {
        export_fail('cannot write ' . $path);
    }
}

// ---- arguments ---------------------------------------------------------------
$opts = getopt('', array('drug:', 'out:', 'help'));
if (isset($opts['help'])) {
    echo "Usage: tools\\php\\php.exe tools\\ai\\export_drugs.php [--drug <id>] [--out <dir>]\n";
    exit(0);
}
$outDir = isset($opts['out']) ? rtrim($opts['out'], '/\\') : dirname(__DIR__, 2) . '/ai_research/examples';

// ---- connect (credentials from .env, never echoed) -----------------------------
require_once dirname(__DIR__, 2) . '/admin/env.php';   // dies unless DB_NAME is exactly ayushman_demo
mysqli_report(MYSQLI_REPORT_OFF);
$con = @mysqli_connect(HOST, USER, PASS, DB);
if (!$con) {
    export_fail('cannot connect to the demo database (mysqli error ' . mysqli_connect_errno() . '). Is MySQL running and demo/.env current?');
}
$con->set_charset('utf8mb4');
if (!$con->begin_transaction(MYSQLI_TRANS_START_READ_ONLY)) {
    export_fail('cannot start a read-only transaction');
}

try {
    $schema = drug_schema_load();
    $parts = array();
    foreach (export_select($con, 'SELECT id, part FROM drug___part') as $p) {
        $parts[(int) $p['id']] = $p['part'];
    }

    // ---- one Drug to stdout ----------------------------------------------------
    if (isset($opts['drug'])) {
        $raw = export_load_raw($con, (int) $opts['drug'], $parts);
        if (!$raw) {
            export_fail('no Drug with id ' . (int) $opts['drug']);
        }
        $doc = drug_export_assemble($raw);
        echo export_checked(export_json($doc), PASS, 'stdout');
        foreach (drug_schema_validate($doc, $schema) as $e) {
            fwrite(STDERR, "schema: $e\n");
        }
        exit(0);
    }

    // ---- example + state report --------------------------------------------------
    if (!is_dir($outDir) && !mkdir($outDir, 0755, true)) {
        export_fail("cannot create $outDir");
    }
    $state = array();
    $example = null;
    foreach (export_select($con, 'SELECT id, drug_Name FROM drug___single_drug ORDER BY id') as $d) {
        $doc = drug_export_assemble(export_load_raw($con, (int) $d['id'], $parts));
        $errors = drug_schema_validate($doc, $schema);
        $state[] = drug_export_state_entry($d['id'], $d['drug_Name'], $doc, $errors);
        if (strcasecmp($d['drug_Name'], EXAMPLE_DRUG_NAME) === 0) {
            $example = array('doc' => $doc, 'errors' => $errors);
        }
    }
    $con->commit();   // read-only transaction: nothing to commit, just ends it
} catch (Exception $e) {
    $con->rollback();
    export_fail($e->getMessage());
}

export_write($outDir . '/demo_drugs_state.json', export_json(array(
    'schema_version' => DRUG_FORMAT_VERSION,
    'description' => 'Which name languages and sections each demo Drug already has. Research agents research only "empty" sections; the importer never changes "filled" ones.',
    'drugs' => $state,
)), PASS);
if ($example !== null) {
    export_write($outDir . '/manjista.json', export_json($example['doc']), PASS);
}

// ---- report ----------------------------------------------------------------------
$short = array('description' => 'desc', 'parts_used' => 'parts', 'natural_content' => 'nat', 'medical_uses' => 'med',
    'medical_uses_notes' => 'medN', 'experimental_pharmacology' => 'exp', 'basic_pharmacology' => 'bas',
    'clinical_pharmacology' => 'cli', 'pharmacokinetics' => 'pk', 'pharmacodynamics' => 'pd', 'pharmacovigilance' => 'pv',
    'dosage_forms' => 'dose', 'food_forms' => 'food', 'important_formulations' => 'form', 'lab_values' => 'lab',
    'legal_status' => 'legal');
printf("%-4s %-14s %-7s %s\n", 'id', 'Drug', 'names', implode(' ', array_map(function ($s) { return str_pad($s, 5); }, $short)));
foreach ($state as $s) {
    $names = '';
    foreach ((array) $s['names'] as $v) {
        $names .= $v === 'filled' ? '#' : '.';
    }
    $cells = array();
    foreach ($short as $key => $label) {
        $cells[] = str_pad($s['sections'][$key] === 'filled' ? 'x' : '-', 5);
    }
    printf("%-4d %-14s %-7s %s%s\n", $s['id'], mb_strimwidth($s['drug_name'], 0, 14), $names, implode(' ', $cells),
        $s['schema_errors'] ? '  ' . count($s['schema_errors']) . ' schema error(s)' : '');
}
echo "\n" . count($state) . " Drugs. names: # = has a name in language 0..6. x = filled, - = empty.\n";
echo 'Wrote ' . $outDir . "/demo_drugs_state.json\n";

if ($example === null) {
    export_fail('no Drug named ' . EXAMPLE_DRUG_NAME . ' in the demo database; manjista.json not written');
}
if ($example['errors']) {
    fwrite(STDERR, "manjista.json does NOT validate against the schema:\n  " . implode("\n  ", $example['errors']) . "\n");
    exit(1);
}
echo 'Wrote ' . $outDir . "/manjista.json (validates against drug.schema.json)\n";
exit(0);
