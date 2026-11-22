<?php
/*
 * End-to-end tests for tools/ai/batch_plan.php: what each Drug of a list still needs, from the
 * files already written (so a stopped batch resumes). No database, no web.
 *
 * Run from the demo folder:   tools\php\php.exe tests\ai\test_batch_plan.php
 * Exit code 0 = pass, 1 = fail.
 */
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
        'expected ' . json_encode($expected, JSON_UNESCAPED_SLASHES) . "\n      actual   " . json_encode($actual, JSON_UNESCAPED_SLASHES));
}

$root = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'batch_plan_test_' . getmypid() . '_' . mt_rand();
foreach (array('', '/research', '/claims', '/verdicts', '/validated') as $d) {
    mkdir($root . $d);
}
file_put_contents("$root/research/vitex-negundo.json", '{}');
file_put_contents("$root/verdicts/vitex-negundo.retry.json", '{}');   // left over, but there are no first-pass verdicts
file_put_contents("$root/research/cyperus-rotundus.json", '{}');
file_put_contents("$root/verdicts/cyperus-rotundus.json", '{}');
file_put_contents("$root/research/withania-somnifera.json", '{}');
file_put_contents("$root/verdicts/withania-somnifera.json", '{}');
file_put_contents("$root/validated/withania-somnifera.json", '{}');
file_put_contents("$root/validated/withania-somnifera.report.json", json_encode(array('summary' => array('claims' => 84, 'kept' => 64, 'blanked' => 20))));
file_put_contents("$root/verdicts/phyllanthus-emblica.json", '{}');   // verdicts without a research file

$sections = array('description' => 'empty', 'parts_used' => 'empty', 'natural_content' => 'filled');
file_put_contents("$root/state.json", json_encode(array('drugs' => array(
    array('id' => 2, 'drug_name' => 'Ashwagandha', 'scientific_name' => 'Withania somnifera',
        'names' => array('0' => 'empty', '1' => 'filled', '2' => 'filled'), 'sections' => $sections),
    array('id' => 1, 'drug_name' => 'Manjista', 'scientific_name' => 'Rubia cordifolia',
        'names' => array('0' => 'filled', '1' => 'filled', '2' => 'empty'), 'sections' => $sections + array('pharmacodynamics' => 'filled'),
        'filled_headings' => array('pharmacodynamics' => array(0, 3))),
))));

$cmd = array(PHP_BINARY, __DIR__ . '/../../tools/ai/batch_plan.php', "$root/list.txt", '--out-root', $root, '--state', "$root/state.json");
/** Write the list file and run the plan: [exit code, decoded plan, stderr]. */
function plan(array $lines)
{
    global $root, $cmd;
    file_put_contents("$root/list.txt", implode("\n", $lines) . "\n");
    $p = proc_open($cmd, array(1 => array('pipe', 'w'), 2 => array('pipe', 'w')), $pipes, dirname(__DIR__, 2));
    $out = stream_get_contents($pipes[1]);
    $err = stream_get_contents($pipes[2]);
    fclose($pipes[1]);
    fclose($pipes[2]);
    return array(proc_close($p), json_decode($out, true), $err . $out);
}
$good = array(
    '# review Drugs',
    'Manjista | Rubia cordifolia',
    '',
    'Musta | Cyperus rotundus',
    'Nirgundi | Vitex negundo',
    'Ashwagandha | Withania somnifera (L.) Dunal',
    'Amalaki|Phyllanthus emblica',
);

// ---- bad lists ------------------------------------------------------------------------------
list($code, , $err) = plan(array_merge($good, array('no separator here')));
same('a list with a bad line fails', 1, $code);
check('names the bad line', strpos($err, 'line 8') !== false, $err);
list($code, , $err) = plan(array_merge($good, array('Amla | Phyllanthus emblica L.')));
same('the same Drug twice in a list fails', 1, $code);
check('names the duplicate', strpos($err, 'phyllanthus-emblica') !== false, $err);

// ---- a good list ---------------------------------------------------------------------------------
list($code, $plan, $err) = plan($good);
same('plan exits 0', 0, $code);
check('plan is JSON', is_array($plan) && isset($plan['drugs']), $err);
$by = array();
foreach ($plan['drugs'] as $d) {
    $by[$d['slug']] = $d;
}
same('slugs from the scientific name, author dropped', array('rubia-cordifolia', 'cyperus-rotundus', 'vitex-negundo', 'withania-somnifera', 'phyllanthus-emblica'),
    array_column($plan['drugs'], 'slug'));
same('next step from the files already written', array(
    'rubia-cordifolia' => 'research', 'cyperus-rotundus' => 'apply', 'vitex-negundo' => 'validate',
    'withania-somnifera' => 'done', 'phyllanthus-emblica' => 'research',
), array_combine(array_column($plan['drugs'], 'slug'), array_column($plan['drugs'], 'next')));
same('task line for the researcher', 'Manjista | Rubia cordifolia', $by['rubia-cordifolia']['task']);
same('existing Drug: its id and what is still empty', array('id' => 1, 'drug_name' => 'Manjista', 'empty_sections' => array('description', 'parts_used'),
    'empty_languages' => array('2'), 'empty_headings' => array('pharmacodynamics' => array(1, 2, 4, 5, 6, 7, 8, 9, 10, 11, 12))),
    $by['rubia-cordifolia']['existing']);
same('a state entry without filled_headings (older export) lists no empty headings', array(), $by['withania-somnifera']['existing']['empty_headings'] ?? null);
same('new Drug: no existing entry', null, $by['phyllanthus-emblica']['existing']);
same('paths for every step', array(
    'research' => "$root/research/phyllanthus-emblica.json",
    'claims' => "$root/claims/phyllanthus-emblica.json",
    'verdicts' => "$root/verdicts/phyllanthus-emblica.json",
    'validated' => "$root/validated/phyllanthus-emblica.json",
    'claims_retry' => "$root/claims/phyllanthus-emblica.retry.json",
    'verdicts_retry' => "$root/verdicts/phyllanthus-emblica.retry.json",
), $by['phyllanthus-emblica']['paths']);
same('summary counts', array('done' => 1, 'apply' => 1, 'validate' => 1, 'research' => 2), $plan['summary']);
same('a validated Drug carries its report summary (for the batch summary)', array('claims' => 84, 'kept' => 64, 'blanked' => 20),
    $by['withania-somnifera']['report']);
same('a Drug not validated yet has no report', null, $by['cyperus-rotundus']['report']);

// ---- the retry pass ------------------------------------------------------------------------------
same('retry pass not done yet', false, $by['cyperus-rotundus']['retry_done']);
same('a retry file without first-pass verdicts does not count', false, $by['vitex-negundo']['retry_done']);
touch("$root/verdicts/cyperus-rotundus.json", time() - 100);
file_put_contents("$root/verdicts/cyperus-rotundus.retry.json", '{}');
touch("$root/verdicts/cyperus-rotundus.retry.json", time());
clearstatcache();
list(, $plan) = plan($good);
same('a retry pass newer than the verdicts counts as done', true, $plan['drugs'][1]['retry_done']);
touch("$root/verdicts/cyperus-rotundus.json", time() + 100);
clearstatcache();
list(, $plan) = plan($good);
same('a retry pass older than redone verdicts is stale', false, $plan['drugs'][1]['retry_done']);

// ---------------------------------------------------------------------------------------
foreach (array('/research', '/claims', '/verdicts', '/validated', '') as $d) {
    array_map('unlink', glob($root . $d . '/*.*'));
}
foreach (array('/research', '/claims', '/verdicts', '/validated', '') as $d) {
    @rmdir($root . $d);
}
if ($failures) {
    echo 'FAIL (' . count($failures) . "):\n  - " . implode("\n  - ", $failures) . "\n";
    exit(1);
}
echo "PASS: $passed checks\n";
exit(0);
