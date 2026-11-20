<?php
/*
 * List every claim of a research file with its sources: the validator agent's worklist.
 * Prints JSON: {"file": "<name>.json", "claims": [{"path", "text", "evidence", "needs_two_sites", "sources"}]}
 * --retry <verdicts.json>: only the sources that verdict file judged unreachable or gave no verdict
 * (e.g. a page that showed a captcha), for a second validator pass.
 *
 *   tools\php\php.exe tools\ai\list_claims.php ai_research\out\research\vitex-negundo.json [--out <file>] [--retry <verdicts.json>]
 */
if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit("CLI only.\n");
}
require_once __DIR__ . '/lib/drug_validation.php';

$usage = "Usage: tools\\php\\php.exe tools\\ai\\list_claims.php <research.json> [--out <claims.json>] [--retry <verdicts.json>]\n";
$args = array_slice($argv, 1);
$file = null;
$out = null;
$retry = null;
for ($i = 0; $i < count($args); $i++) {
    if ($args[$i] === '--out' && isset($args[$i + 1])) {
        $out = $args[++$i];
    } elseif ($args[$i] === '--retry' && isset($args[$i + 1])) {
        $retry = $args[++$i];
    } elseif ($file === null && substr($args[$i], 0, 2) !== '--') {
        $file = $args[$i];
    } else {
        fwrite(STDERR, $usage);
        exit(1);
    }
}
if ($file === null) {
    fwrite(STDERR, $usage);
    exit(1);
}
$doc = json_decode((string) @file_get_contents($file), true);
if (!is_array($doc) || drug_schema_validate($doc, drug_schema_load())) {
    fwrite(STDERR, "list_claims: $file is not a valid Drug JSON file (run check_research.php)\n");
    exit(1);
}
$claims = drug_validation_claims($doc);
if ($retry !== null) {
    $earlier = json_decode((string) @file_get_contents($retry), true);
    if (!is_array($earlier) || !isset($earlier['verdicts']) || !is_array($earlier['verdicts'])) {
        fwrite(STDERR, "list_claims: $retry is not a verdicts file\n");
        exit(1);
    }
    if (!isset($earlier['file']) || $earlier['file'] !== basename($file)) {
        fwrite(STDERR, "list_claims: $retry is for " . json_encode(isset($earlier['file']) ? $earlier['file'] : null) . ', not ' . basename($file) . "\n");
        exit(1);
    }
    $verdictOf = array();
    foreach ($earlier['verdicts'] as $v) {
        $verdictOf[(isset($v['path']) ? $v['path'] : '') . "\n" . (isset($v['source']) ? $v['source'] : '')] = isset($v['verdict']) ? $v['verdict'] : '';
    }
    $again = array();
    foreach ($claims as $c) {
        $c['sources'] = array_values(array_filter($c['sources'], function ($s) use ($verdictOf, $c) {
            $k = $c['path'] . "\n" . drug_validation_source_key($s);
            return !isset($verdictOf[$k]) || $verdictOf[$k] === 'unreachable';
        }));
        if ($c['sources']) {
            $again[] = $c;
        }
    }
    $claims = $again;
}
$json = json_encode(array('file' => basename($file), 'claims' => $claims),
    JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) . "\n";
if ($out !== null) {
    if (!is_dir(dirname($out)) && !mkdir(dirname($out), 0755, true)) {
        fwrite(STDERR, 'list_claims: cannot create ' . dirname($out) . "\n");
        exit(1);
    }
    if (file_put_contents($out, $json) === false) {
        fwrite(STDERR, "list_claims: cannot write $out\n");
        exit(1);
    }
    $sources = array_sum(array_map(function ($c) { return count($c['sources']); }, $claims));
    echo 'Wrote ' . count($claims) . " claims ($sources sources to judge) to $out\n";
} else {
    echo $json;
}
exit(0);
