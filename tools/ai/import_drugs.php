<?php
/*
 * Import researched Drugs (Drug JSON, format v1) into the demo database.
 *
 * Run from the demo folder:
 *   tools\php\php.exe tools\ai\import_drugs.php <folder> --dry-run   show what would be imported; changes nothing
 *   tools\php\php.exe tools\ai\import_drugs.php <folder>             import every <slug>.json in the folder as one batch
 *   tools\php\php.exe tools\ai\import_drugs.php --undo <batch_id>    remove exactly the rows that batch added
 *   tools\php\php.exe tools\ai\import_drugs.php --undo <batch_id> --drug <drug_id>
 *                                                                   only the rows that batch added for one Drug
 *
 * Demo only (admin/env.php refuses any database but ayushman_demo), CLI only, prepared statements only.
 * Needs the migration ai_import.sql (setup.ps1, or tools\php\php.exe tools\ai\migrate.php).
 * Exit code 0 = done, 1 = error or at least one Drug failed / was invalid.
 */
if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit("CLI only.\n");
}

require_once __DIR__ . '/lib/drug_import.php';

function import_fail($message)
{
    fwrite(STDERR, "import_drugs: $message\n");
    exit(1);
}

$usage = "Usage: tools\\php\\php.exe tools\\ai\\import_drugs.php <folder> [--dry-run]\n"
    . "       tools\\php\\php.exe tools\\ai\\import_drugs.php --undo <batch_id> [--drug <drug_id>]\n";
$args = array_slice($argv, 1);
$undo = null;
$undoDrug = null;
$dir = null;
$dryRun = false;
for ($i = 0; $i < count($args); $i++) {
    if ($args[$i] === '--undo' && isset($args[$i + 1]) && ctype_digit($args[$i + 1])) {
        $undo = (int) $args[++$i];
    } elseif ($args[$i] === '--drug' && isset($args[$i + 1]) && ctype_digit($args[$i + 1])) {
        $undoDrug = (int) $args[++$i];
    } elseif ($args[$i] === '--dry-run') {
        $dryRun = true;
    } elseif ($args[$i] === '--help') {
        echo $usage;
        exit(0);
    } elseif ($dir === null && substr($args[$i], 0, 2) !== '--') {
        $dir = $args[$i];
    } else {
        import_fail("unexpected argument {$args[$i]}\n$usage");
    }
}
if (($undo === null) === ($dir === null)) {
    import_fail("give a folder or --undo <batch_id>\n$usage");
}
if ($undoDrug !== null && $undo === null) {
    import_fail("--drug works only with --undo <batch_id>\n$usage");
}
if ($dryRun && $undo !== null) {
    import_fail('--dry-run cannot be combined with --undo');
}
if ($dir !== null && !is_dir($dir)) {
    import_fail("not a folder: $dir");
}

require_once dirname(__DIR__, 2) . '/admin/env.php';   // dies unless DB_NAME is exactly ayushman_demo
mysqli_report(MYSQLI_REPORT_OFF);
$con = @mysqli_connect(HOST, USER, PASS, DB);
if (!$con) {
    import_fail('cannot connect to the demo database (mysqli error ' . mysqli_connect_errno() . ')');
}
$con->set_charset('utf8mb4');
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

try {
    if (!$con->query("SHOW TABLES LIKE 'ai_import_row'")->num_rows) {
        import_fail('the AI import tables are missing: run tools\\php\\php.exe tools\\ai\\migrate.php');
    }

    if ($undo !== null) {
        $deleted = ai_import_undo($con, $undo, $undoDrug);
        echo ($undoDrug === null ? "Batch $undo" : "Drug $undoDrug of batch $undo") . " undone: $deleted rows removed.\n";
        exit(0);
    }

    $report = ai_import_run($con, $dir, $dryRun);
} catch (Exception $e) {
    import_fail($e->getMessage());
}

// ---- report ------------------------------------------------------------------
echo $dryRun ? "DRY RUN - nothing was written. Drug ids below were rolled back.\n" : "Batch {$report['batch_id']}\n";
$byOutcome = array();
foreach ($report['drugs'] as $d) {
    $byOutcome[$d['outcome']][] = $d;
}
foreach (array('imported', 'filled', 'skipped-complete', 'skipped-existing', 'maybe-duplicate', 'not-enough-evidence', 'invalid', 'failed') as $outcome) {
    $list = isset($byOutcome[$outcome]) ? $byOutcome[$outcome] : array();
    echo "\n$outcome (" . count($list) . ")\n";
    foreach ($list as $d) {
        echo '  ' . ($d['display_name'] !== '' ? $d['display_name'] : '?')
            . ($d['drug_id'] ? " [Drug {$d['drug_id']}]" : '')
            . "  {$d['file']}" . ($d['message'] !== '' ? "  - {$d['message']}" : '') . "\n";
    }
}
$placeholder = array_values(array_filter($report['drugs'], function ($d) { return $d['placeholder']; }));
echo "\nUsing the placeholder image No_Image.png (" . count($placeholder) . "): upload a real image in the admin\n";
foreach ($placeholder as $d) {
    echo "  {$d['display_name']} [Drug {$d['drug_id']}]\n";
}
if (!$dryRun) {
    echo "\nUndo this batch: tools\\php\\php.exe tools\\ai\\import_drugs.php --undo {$report['batch_id']}\n";
}

exit((isset($byOutcome['failed']) || isset($byOutcome['invalid'])) ? 1 : 0);
