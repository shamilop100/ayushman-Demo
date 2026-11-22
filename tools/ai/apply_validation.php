<?php
/*
 * Apply the validator agent's verdicts to a research file. Can only remove: unsupported or
 * unreachable sources are dropped, a claim left without a supporting source is blanked, and
 * dosage / pharmacovigilance / legal status need two different supporting sites. A source
 * without a verdict counts as unsupported. Several verdict files may be given (e.g. a retry pass):
 * for the same claim and source, a later file's verdict wins.
 * Writes <out>/<name>.json and <out>/<name>.report.json.
 *
 *   tools\php\php.exe tools\ai\apply_validation.php ai_research\out\research\vitex-negundo.json \
 *       ai_research\out\verdicts\vitex-negundo.json [ai_research\out\verdicts\vitex-negundo.retry.json] [--out ai_research\out\validated]
 *       [--library ai_research\library\api\index.json]
 * The library's pharmacopoeia volumes let a dose stand on that one official source (ticket 15).
 */
if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit("CLI only.\n");
}
require_once __DIR__ . '/lib/drug_validation.php';

$usage = "Usage: tools\\php\\php.exe tools\\ai\\apply_validation.php <research.json> <verdicts.json> [<more-verdicts.json> ...] [--out <folder>] [--library <index.json>]\n";
$args = array_slice($argv, 1);
$files = array();
$outDir = dirname(__DIR__, 2) . '/ai_research/out/validated';
$libraryPath = null;
for ($i = 0; $i < count($args); $i++) {
    if ($args[$i] === '--out' && isset($args[$i + 1])) {
        $outDir = rtrim($args[++$i], '/\\');
    } elseif ($args[$i] === '--library' && isset($args[$i + 1])) {
        $libraryPath = $args[++$i];
    } elseif (substr($args[$i], 0, 2) !== '--') {
        $files[] = $args[$i];
    } else {
        fwrite(STDERR, $usage);
        exit(1);
    }
}
if (count($files) < 2) {
    fwrite(STDERR, $usage);
    exit(1);
}
$researchFile = array_shift($files);

function apply_fail($message)
{
    fwrite(STDERR, "apply_validation: $message\n");
    exit(1);
}
$doc = json_decode((string) @file_get_contents($researchFile), true);
if (!is_array($doc) || drug_schema_validate($doc, drug_schema_load())) {
    apply_fail("$researchFile is not a valid Drug JSON file (run check_research.php)");
}
$name = basename($researchFile);
$all = array();
foreach ($files as $verdictFile) {
    $verdicts = json_decode((string) @file_get_contents($verdictFile), true);
    if (!is_array($verdicts) || !isset($verdicts['verdicts']) || !is_array($verdicts['verdicts'])) {
        apply_fail("$verdictFile is not a verdicts file ({\"file\": ..., \"verdicts\": [...]})");
    }
    if (!isset($verdicts['file']) || $verdicts['file'] !== $name) {
        apply_fail("$verdictFile is for " . json_encode(isset($verdicts['file']) ? $verdicts['file'] : null) . ", not $name");
    }
    $all = array_merge($all, $verdicts['verdicts']);   // in order: a later file's verdict overrides
}

try {
    $library = drug_library_load($libraryPath);
} catch (RuntimeException $e) {
    apply_fail($e->getMessage());
}
list($validated, $report) = drug_validation_apply($doc, $all, drug_clean_allowlist_load(null, $library), $library);
if (!is_dir($outDir) && !mkdir($outDir, 0755, true)) {
    apply_fail("cannot create $outDir");
}
$flags = JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE;
$base = $outDir . DIRECTORY_SEPARATOR . substr($name, 0, -strlen('.json'));
if (file_put_contents("$base.json", json_encode($validated, $flags) . "\n") === false
    || file_put_contents("$base.report.json", json_encode(array('file' => $name) + $report, $flags) . "\n") === false) {
    apply_fail("cannot write to $outDir");
}
$s = $report['summary'];
echo "$name: {$s['claims']} claims, {$s['kept']} kept, {$s['blanked']} blanked "
    . "(sources: {$s['supported']} supported, {$s['unsupported']} unsupported, {$s['unreachable']} unreachable)\n";
if ($report['ignored_verdicts']) {
    echo 'ignored verdicts (for sources the research file does not cite there): ' . implode(', ', $report['ignored_verdicts']) . "\n";
}
echo "Wrote $base.json and $base.report.json\n";
exit(0);
