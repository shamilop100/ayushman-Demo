<?php
/*
 * End-to-end tests for tools/ai/check_research.php, the gate every research file must pass
 * before validation and import. No database, no web: fixture files and a small state file.
 *
 * Run from the demo folder:   tools\php\php.exe tests\ai\test_check_research.php
 * Exit code 0 = pass, 1 = fail.
 */
require_once __DIR__ . '/fixtures.php';   // manjista_as(), allowlisted(), DRUG_SECTIONS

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

$dir = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'check_research_test_' . getmypid() . '_' . mt_rand();
mkdir($dir);
function write_json($name, $value)
{
    global $dir;
    $path = $dir . DIRECTORY_SEPARATOR . $name;
    file_put_contents($path, is_string($value) ? $value : json_encode($value, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE));
    return $path;
}
/** Run the checker; returns [exit code, output]. */
function check_cli($file, $state)
{
    $cmd = array(PHP_BINARY, __DIR__ . '/../../tools/ai/check_research.php', $file, '--state', $state);
    $p = proc_open($cmd, array(1 => array('pipe', 'w'), 2 => array('pipe', 'w')), $pipes, dirname(__DIR__, 2));
    $out = stream_get_contents($pipes[1]) . stream_get_contents($pipes[2]);
    fclose($pipes[1]);
    fclose($pipes[2]);
    return array(proc_close($p), $out);
}

// demo state: one existing Drug with only its scientific name and natural content
$sections = array_fill_keys(DRUG_SECTIONS, 'empty');
$sections['natural_content'] = 'filled';
$state = write_json('state.json', array('schema_version' => 1, 'drugs' => array(array(
    'id' => 2, 'drug_name' => 'Ashwagandha', 'scientific_name' => 'Withania somnifera',
    'names' => array('0' => 'empty', '1' => 'filled', '2' => 'empty', '3' => 'empty', '4' => 'empty', '5' => 'empty', '6' => 'filled'),
    'sections' => $sections,
))));

// ---- a good new Drug passes -------------------------------------------------------
list($code, $out) = check_cli(write_json('testia-goodii.json', two_sites(manjista_as('Testgood', 'Testia goodii'))), $state);
same('good research file passes', 0, $code);
check('says OK', strpos($out, 'OK') !== false, $out);

// ---- broken files fail with a reason ---------------------------------------------------
list($code, $out) = check_cli(write_json('testia-brokenii.json', '{ not json'), $state);
same('unreadable JSON fails', 1, $code);
$bad = manjista_as('Testbad', 'Testia badii');
$bad['pharmacovigilance'][0]['index'] = 10;
list($code, $out) = check_cli(write_json('testia-badii.json', $bad), $state);
same('schema error fails', 1, $code);
check('schema error names the field', strpos($out, '$.pharmacovigilance[0].index') !== false, $out);

// ---- every claim needs an allowlisted source ------------------------------------------
$uncited = manjista_as('Testuncited', 'Testia uncitedii');
$uncited['natural_content'][0]['sources'] = array(array('url' => 'https://www.planetayurveda.com/x', 'label' => 'Blog'));
$uncited['natural_content'][0]['notes'][0]['sources'] = array();
$uncited['names']['2'][0]['sources'] = array();
list($code, $out) = check_cli(write_json('testia-uncitedii.json', $uncited), $state);
same('claim without an allowlisted source fails', 1, $code);
check('names the uncited row and name', strpos($out, 'natural_content[0]') !== false && strpos($out, 'names.2[0]') !== false, $out);
check('names the dropped source', strpos($out, 'https://www.planetayurveda.com/x') !== false, $out);

// ---- an existing Drug: filled sections and languages are not researched -------------------
$ash = two_sites(manjista_as('Ashwagandha', 'Withania somnifera (L.) Dunal'));
list($code, $out) = check_cli(write_json('withania-somnifera.json', $ash), $state);
same('researching a filled section of an existing Drug fails', 1, $code);
check('names the filled section and language', strpos($out, 'natural_content') !== false && strpos($out, 'names.6') !== false
    && strpos($out, 'Drug 2') !== false, $out);
$ash['natural_content'] = array();
$ash['names']['6'] = array();
list($code, $out) = check_cli(write_json('withania-somnifera.json', $ash), $state);
same('existing Drug with only empty sections researched passes', 0, $code);

// ---- file name must be the scientific-name slug -----------------------------------------
list($code, $out) = check_cli(write_json('ashwagandha.json', $ash), $state);
same('wrong file name fails', 1, $code);
check('says the expected name', strpos($out, 'withania-somnifera.json') !== false, $out);

// ---- dosage, pharmacovigilance and legal status need two sources from different sites ------
$one = two_sites(manjista_as('Testone', 'Testia oneii'));
$one['pharmacovigilance'][0]['sources'] = array(array('url' => 'https://pubmed.ncbi.nlm.nih.gov/1/', 'label' => 'PubMed'));
$one['pharmacovigilance'][0]['notes'][0]['sources'] = array(array('url' => 'https://pubmed.ncbi.nlm.nih.gov/2/', 'label' => 'PubMed'));
$one['legal_status'][0]['sources'] = array(array('url' => 'https://www.iucnredlist.org/a', 'label' => 'IUCN'),
    array('url' => 'https://cites.org/b', 'label' => 'CITES'));
$one['legal_status'][0]['notes'][0]['sources'] = array();
$one['medical_uses'][0]['dosage'] = '1-3 g';
$one['medical_uses'][0]['sources'] = array(array('url' => 'https://pubmed.ncbi.nlm.nih.gov/3/', 'label' => 'PubMed'));
$one['medical_uses'][1]['dosage'] = '';
$one['medical_uses'][2]['dosage'] = '';
list($code, $out) = check_cli(write_json('testia-oneii.json', $one), $state);
same('dosage / pharmacovigilance with one site fails', 1, $code);
check('names the rows with one site only', strpos($out, 'pharmacovigilance[0]') !== false && strpos($out, 'medical_uses[0]') !== false, $out);
check('two different sites are enough', strpos($out, 'legal_status[0]') === false, $out);

// ---- bad arguments print the usage --------------------------------------------------------
list($code, $out) = check_cli('--state', '--help');
same('unknown flag is not taken as the file', 1, $code);
check('prints the usage', strpos($out, 'Usage:') !== false, $out);

// ---- --reject: a file that fails is moved aside, so a resumed batch does not take it as done ----
$rejectFile = write_json('testia-rejectii.json', $one);
$p = proc_open(array(PHP_BINARY, __DIR__ . '/../../tools/ai/check_research.php', $rejectFile, '--state', $state, '--reject'),
    array(1 => array('pipe', 'w'), 2 => array('pipe', 'w')), $pipes, dirname(__DIR__, 2));
$out = stream_get_contents($pipes[1]);
fclose($pipes[1]);
fclose($pipes[2]);
same('--reject still fails', 1, proc_close($p));
check('--reject moves the failing file aside', !is_file($rejectFile) && is_file($rejectFile . '.rejected'), $out);
@unlink($rejectFile . '.rejected');

// ---- nothing found is allowed, but reported -------------------------------------------------
$empty = manjista_as('Testempty', 'Testia emptii');
$empty['drug']['family'] = '';
foreach (DRUG_SECTIONS as $key) {
    $empty[$key] = array();
}
list($code, $out) = check_cli(write_json('testia-emptii.json', $empty), $state);
same('a file with no evidence found still passes (blank is never an error)', 0, $code);
check('warns it will be not-enough-evidence', strpos($out, 'not-enough-evidence') !== false, $out);

// ---------------------------------------------------------------------------------------
array_map('unlink', glob($dir . DIRECTORY_SEPARATOR . '*'));
rmdir($dir);
if ($failures) {
    echo 'FAIL (' . count($failures) . "):\n  - " . implode("\n  - ", $failures) . "\n";
    exit(1);
}
echo "PASS: $passed checks\n";
exit(0);
