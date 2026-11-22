<?php
/*
 * Plan a research batch: for each Drug of a list, the next step it needs, judged from the files
 * already written, so a stopped batch picks up where it left off.
 *   done      out/validated/<slug>.json exists
 *   apply     out/research/ and out/verdicts/<slug>.json exist   (retry pass, apply_validation.php)
 *   validate  out/research/<slug>.json exists      (check_research gate, list_claims, validator agent)
 *   research  nothing usable yet                    (research agent)
 * retry_done: a second validator pass (verdicts/<slug>.retry.json) was written after the first-pass
 * verdicts. report: the validation summary of a Drug that is done (claims, kept, blanked, ...).
 * The same Drug twice in a list is an error.
 * For a Drug the demo already has: its id and the sections / name languages still empty (only
 * those are researched). No database, no web.
 *
 * List file: one Drug per line, "Common name | Scientific name"; blank lines and # comments ignored.
 *
 *   tools\php\php.exe tools\ai\batch_plan.php ai_research\drugs\review.txt [--out-root ai_research\out] [--state <file>]
 * Prints JSON: {"drugs": [{task, common, scientific, slug, next, retry_done, report, existing, paths}], "summary": {...}}
 */
if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit("CLI only.\n");
}
require_once __DIR__ . '/lib/drug_import.php';   // ai_import_normalise_scientific, DRUG_HEADING_SECTIONS

/**
 * For each fixed-heading section the Drug has rows in: the headings it has no row at, which a fill
 * may still research (ticket 17). An entry without filled_headings (an older export) lists none.
 */
function batch_plan_empty_headings(array $entry)
{
    $empty = array();
    foreach (isset($entry['filled_headings']) ? $entry['filled_headings'] : array() as $key => $indexes) {
        if (isset(DRUG_HEADING_SECTIONS[$key])) {
            $missing = drug_export_missing_headings($key, $indexes);
            if ($missing) {
                $empty[$key] = $missing;
            }
        }
    }
    return $empty;
}

$usage = "Usage: tools\\php\\php.exe tools\\ai\\batch_plan.php <list.txt> [--out-root <folder>] [--state <demo_drugs_state.json>]\n";
$demo = dirname(__DIR__, 2);
$args = array_slice($argv, 1);
$list = null;
$root = $demo . '/ai_research/out';
$statePath = $demo . '/ai_research/examples/demo_drugs_state.json';
for ($i = 0; $i < count($args); $i++) {
    if ($args[$i] === '--out-root' && isset($args[$i + 1])) {
        $root = rtrim($args[++$i], '/\\');
    } elseif ($args[$i] === '--state' && isset($args[$i + 1])) {
        $statePath = $args[++$i];
    } elseif ($list === null && substr($args[$i], 0, 2) !== '--') {
        $list = $args[$i];
    } else {
        fwrite(STDERR, $usage);
        exit(1);
    }
}
function plan_fail($message)
{
    fwrite(STDERR, "batch_plan: $message\n");
    exit(1);
}
if ($list === null) {
    fwrite(STDERR, $usage);
    exit(1);
}
$lines = @file($list, FILE_IGNORE_NEW_LINES);
if ($lines === false) {
    plan_fail("cannot read $list");
}
$state = json_decode((string) @file_get_contents($statePath), true);
if (!is_array($state) || !isset($state['drugs'])) {
    plan_fail("cannot read the demo state report $statePath (run tools\\php\\php.exe tools\\ai\\export_drugs.php)");
}
$existingByKey = array();
foreach ($state['drugs'] as $d) {
    $existingByKey[ai_import_normalise_scientific($d['scientific_name'])] = $d;
}

$drugs = array();
$seen = array();
$summary = array('done' => 0, 'apply' => 0, 'validate' => 0, 'research' => 0);
foreach ($lines as $n => $line) {
    $line = trim(preg_replace('/^\xEF\xBB\xBF/', '', $line));
    if ($line === '' || $line[0] === '#') {
        continue;
    }
    $parts = array_map('trim', explode('|', $line));
    if (count($parts) !== 2 || $parts[0] === '' || $parts[1] === '') {
        plan_fail("$list line " . ($n + 1) . ": expected \"Common name | Scientific name\", got \"$line\"");
    }
    list($common, $scientific) = $parts;
    $key = ai_import_normalise_scientific($scientific);
    $slug = str_replace(' ', '-', $key);
    $paths = array();
    foreach (array('research', 'claims', 'verdicts', 'validated') as $step) {
        $paths[$step] = "$root/$step/$slug.json";
    }
    // second validator pass over sources the first one could not read (written by the workflow)
    $paths['claims_retry'] = "$root/claims/$slug.retry.json";
    $paths['verdicts_retry'] = "$root/verdicts/$slug.retry.json";
    if (isset($seen[$slug])) {
        plan_fail("$list line " . ($n + 1) . ": $slug is already on line {$seen[$slug]}");
    }
    $seen[$slug] = $n + 1;
    if (is_file($paths['validated'])) {
        $next = 'done';
    } elseif (is_file($paths['verdicts']) && is_file($paths['research'])) {
        $next = 'apply';
    } elseif (is_file($paths['research'])) {
        $next = 'validate';
    } else {
        $next = 'research';
    }
    $summary[$next]++;

    $existing = null;
    if (isset($existingByKey[$key])) {
        $e = $existingByKey[$key];
        $existing = array(
            'id' => (int) $e['id'],
            'drug_name' => $e['drug_name'],
            'empty_sections' => array_keys($e['sections'], 'empty', true),
            // language 1 is the scientific name, never researched
            'empty_languages' => array_values(array_diff(array_map('strval', array_keys($e['names'], 'empty', true)), array('1'))),
            'empty_headings' => batch_plan_empty_headings($e),
        );
    }
    // the retry pass counts only if it was written after the first-pass verdicts it retries
    $retryDone = is_file($paths['verdicts']) && is_file($paths['verdicts_retry'])
        && filemtime($paths['verdicts_retry']) >= filemtime($paths['verdicts']);
    $report = null;
    $reportFile = substr($paths['validated'], 0, -strlen('.json')) . '.report.json';
    if ($next === 'done' && is_file($reportFile)) {
        $r = json_decode((string) file_get_contents($reportFile), true);
        $report = isset($r['summary']) ? $r['summary'] : null;
    }
    $drugs[] = array('task' => "$common | $scientific", 'common' => $common, 'scientific' => $scientific,
        'slug' => $slug, 'next' => $next, 'retry_done' => $retryDone, 'report' => $report, 'existing' => $existing, 'paths' => $paths);
}
echo json_encode(array('drugs' => $drugs, 'summary' => $summary), JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) . "\n";
exit(0);
