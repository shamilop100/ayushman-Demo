<?php
/*
 * List every claim of a research file with its sources: the validator agent's worklist.
 * Prints JSON: {"file": "<name>.json", "claims": [{"path", "text", "evidence", "needs_two_sites", "sources"}]}
 *
 *   tools\php\php.exe tools\ai\list_claims.php ai_research\out\research\vitex-negundo.json [--out <file>]
 */
if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit("CLI only.\n");
}
require_once __DIR__ . '/lib/drug_validation.php';

$usage = "Usage: tools\\php\\php.exe tools\\ai\\list_claims.php <research.json> [--out <claims.json>]\n";
$args = array_slice($argv, 1);
$file = null;
$out = null;
for ($i = 0; $i < count($args); $i++) {
    if ($args[$i] === '--out' && isset($args[$i + 1])) {
        $out = $args[++$i];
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
$json = json_encode(array('file' => basename($file), 'claims' => drug_validation_claims($doc)),
    JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) . "\n";
if ($out !== null) {
    if (file_put_contents($out, $json) === false) {
        fwrite(STDERR, "list_claims: cannot write $out\n");
        exit(1);
    }
} else {
    echo $json;
}
exit(0);
