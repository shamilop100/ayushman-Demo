<?php
/*
 * End-to-end tests for the validation step: tools/ai/list_claims.php (what the validator agent
 * judges) and tools/ai/apply_validation.php (applies its verdicts; can only remove).
 * No database, no web.
 *
 * Run from the demo folder:   tools\php\php.exe tests\ai\test_validation.php
 * Exit code 0 = pass, 1 = fail.
 */
require_once __DIR__ . '/fixtures.php';   // manjista_as(), allowlisted(), two_publications()
require_once __DIR__ . '/../../tools/ai/lib/drug_schema.php';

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

$dir = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'validation_test_' . getmypid() . '_' . mt_rand();
mkdir($dir);
mkdir($dir . '/validated');
function write_json($name, $value)
{
    global $dir;
    $path = $dir . DIRECTORY_SEPARATOR . $name;
    file_put_contents($path, json_encode($value, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE));
    return $path;
}
$library = api_library_fixture($dir);
function cli($script, array $args)
{
    global $library;
    $cmd = array_merge(array(PHP_BINARY, __DIR__ . '/../../tools/ai/' . $script), $args, array('--library', $library));
    $p = proc_open($cmd, array(1 => array('pipe', 'w'), 2 => array('pipe', 'w')), $pipes, dirname(__DIR__, 2));
    $out = stream_get_contents($pipes[1]);
    $err = stream_get_contents($pipes[2]);
    fclose($pipes[1]);
    fclose($pipes[2]);
    return array(proc_close($p), $out, $err);
}

$doc = two_publications(manjista_as('Testval', 'Testia validii'));
$research = write_json('testia-validii.json', $doc);

// ---- list_claims: every claim with its sources -----------------------------------------
list($code, $out, $err) = cli('list_claims.php', array($research));
same('list_claims exits 0', 0, $code);
$claims = json_decode($out, true);
check('list_claims prints JSON', is_array($claims) && isset($claims['claims']), $out . $err);
$byPath = array();
foreach ($claims['claims'] as $c) {
    $byPath[$c['path']] = $c;
}
foreach (array('drug', 'drug.family', 'names.2[0]', 'description[0]', 'natural_content[0]', 'natural_content[0].notes[0]', 'pharmacovigilance[0]',
    'medical_uses_notes[0]') as $path) {
    check("claim listed: $path", isset($byPath[$path]), implode(', ', array_keys($byPath)));
}
check('a claim carries what it says', strpos($byPath['natural_content[0]']['text'], $doc['natural_content'][0]['phyto_chemical']) !== false,
    json_encode($byPath['natural_content[0]']));
same('a claim carries its sources', $doc['natural_content'][0]['sources'], $byPath['natural_content[0]']['sources']);
same('claims needing two publications are flagged', array(true, false),
    array($byPath['pharmacovigilance[0]']['needs_two_publications'], $byPath['natural_content[0]']['needs_two_publications']));

// ---- verdicts: everything supported except the cases below -------------------------------
$verdicts = array();
foreach ($claims['claims'] as $c) {
    foreach ($c['sources'] as $s) {
        $verdicts[] = array('path' => $c['path'], 'source' => $s['url'] !== '' ? $s['url'] : $s['label'],
            'verdict' => 'supported', 'reason' => 'states it');
    }
}
function set_verdict(array &$verdicts, $path, $verdict, $reason, $sourceIndex = null)
{
    global $byPath;
    foreach ($verdicts as $i => $v) {
        if ($v['path'] !== $path) {
            continue;
        }
        if ($sourceIndex !== null) {
            $s = $byPath[$path]['sources'][$sourceIndex];
            if ($v['source'] !== ($s['url'] !== '' ? $s['url'] : $s['label'])) {
                continue;
            }
        }
        $verdicts[$i]['verdict'] = $verdict;
        $verdicts[$i]['reason'] = $reason;
    }
}
set_verdict($verdicts, 'natural_content[0]', 'unsupported', 'page does not mention the compound');
set_verdict($verdicts, 'natural_content[0].notes[0]', 'unsupported', 'page does not mention the compound');
set_verdict($verdicts, 'description[0]', 'unreachable', 'HTTP 404');
set_verdict($verdicts, 'pharmacovigilance[0]', 'unsupported', 'WHO page does not list this side effect', count($byPath['pharmacovigilance[0]']['sources']) - 1);
// the family is its own claim: the page supports the name but not the family
set_verdict($verdicts, 'drug.family', 'unsupported', 'page does not state the family');
// legal_status[0]: the validator gave no verdict at all -> treated as unsupported
$verdicts = array_values(array_filter($verdicts, function ($v) {
    return strpos($v['path'], 'legal_status[0]') !== 0;
}));
// a verdict for something the research file does not contain can never add anything
$verdicts[] = array('path' => 'natural_content[99]', 'source' => 'https://pubmed.ncbi.nlm.nih.gov/1/', 'verdict' => 'supported', 'reason' => 'x');
$verdictFile = write_json('testia-validii.verdicts.json', array('file' => 'testia-validii.json', 'verdicts' => $verdicts));

list($code, $out, $err) = cli('apply_validation.php', array($research, $verdictFile, '--out', $dir . '/validated'));
same('apply_validation exits 0', 0, $code);
$validated = json_decode((string) @file_get_contents($dir . '/validated/testia-validii.json'), true);
$report = json_decode((string) @file_get_contents($dir . '/validated/testia-validii.report.json'), true);
check('writes the validated file and the report', is_array($validated) && is_array($report), $out . $err);
if (is_array($validated) && is_array($report)) {
    same('validated file is schema-valid', array(), drug_schema_validate($validated, drug_schema_load()));
    same('unsupported claim blanked', count($doc['natural_content']) - 1, count($validated['natural_content']));
    same('unreachable claim blanked', count($doc['description']) - 1, count($validated['description']));
    same('pharmacovigilance left with one supporting site is blanked', count($doc['pharmacovigilance']) - 1, count($validated['pharmacovigilance']));
    same('a claim with no verdict is blanked', count($doc['legal_status']) - 1, count($validated['legal_status']));
    same('supported claims survive unchanged', $doc['natural_content'][1], $validated['natural_content'][0]);
    same('family without a supporting source is blanked, the rest of the Drug stays', array('', $doc['drug']['scientific_name'], $doc['drug']['sources']),
        array($validated['drug']['family'], $validated['drug']['scientific_name'], $validated['drug']['sources']));

    $reportByPath = array();
    foreach ($report['claims'] as $c) {
        $reportByPath[$c['path']] = $c;
    }
    same('report: blanked as unsupported', array('blanked', 'unsupported'),
        array($reportByPath['natural_content[0]']['outcome'], $reportByPath['natural_content[0].notes[0]']['sources'][0]['verdict']));
    same('report: blanked as unreachable, with the reason', array('blanked', 'unreachable', 'HTTP 404'),
        array($reportByPath['description[0]']['outcome'], $reportByPath['description[0]']['sources'][0]['verdict'],
            $reportByPath['description[0]']['sources'][0]['reason']));
    check('report: two-site rule named', $reportByPath['pharmacovigilance[0]']['outcome'] === 'blanked'
        && strpos($reportByPath['pharmacovigilance[0]']['reason'], 'two') !== false, json_encode($reportByPath['pharmacovigilance[0]']));
    same('report: missing verdict counts as unsupported', 'no verdict', $reportByPath['legal_status[0]']['sources'][0]['reason']);
    same('report: kept claim', 'kept', $reportByPath['natural_content[1]']['outcome']);
    check('report: verdict for a claim the file does not have is ignored and listed',
        in_array('natural_content[99] @ https://pubmed.ncbi.nlm.nih.gov/1/', $report['ignored_verdicts'], true), json_encode($report['ignored_verdicts']));
}

// ---- dosage with only one supporting site: the dosage is blanked, the use stays ---------------
$one = two_publications(manjista_as('Testdose', 'Testia dosii'));
$one['medical_uses'][0]['dosage'] = '1-3 g';
$one['medical_uses'][0]['sources'] = array(array('url' => 'https://pubmed.ncbi.nlm.nih.gov/5/', 'label' => 'PubMed'));
$one['medical_uses'][0]['notes'][0]['sources'] = array(array('url' => 'https://pubmed.ncbi.nlm.nih.gov/6/', 'label' => 'PubMed'));
$researchOne = write_json('testia-dosii.json', $one);
list(, $out) = cli('list_claims.php', array($researchOne));
$all = array();
foreach (json_decode($out, true)['claims'] as $c) {
    foreach ($c['sources'] as $s) {
        $all[] = array('path' => $c['path'], 'source' => $s['url'] !== '' ? $s['url'] : $s['label'], 'verdict' => 'supported', 'reason' => 'ok');
    }
}
$v = write_json('testia-dosii.verdicts.json', array('file' => 'testia-dosii.json', 'verdicts' => $all));
cli('apply_validation.php', array($researchOne, $v, '--out', $dir . '/validated'));
$validatedOne = json_decode((string) @file_get_contents($dir . '/validated/testia-dosii.json'), true);
same('dosage with one supporting site: dosage blanked, medical use kept',
    array('', $one['medical_uses'][0]['diseases']),
    array($validatedOne['medical_uses'][0]['dosage'], $validatedOne['medical_uses'][0]['diseases']));

// ---- review fixes ------------------------------------------------------------------------
/** All-supported verdicts for a document, with overrides: path => [source key => verdict]. */
function verdicts_for(array $doc, array $override = array())
{
    $out = array();
    foreach (drug_validation_claims($doc) as $c) {
        foreach ($c['sources'] as $s) {
            $key = drug_validation_source_key($s);
            $verdict = isset($override[$c['path']][$key]) ? $override[$c['path']][$key] : 'supported';
            $out[] = array('path' => $c['path'], 'source' => $key, 'verdict' => $verdict, 'reason' => 'test');
        }
    }
    return $out;
}
function apply_doc($name, array $doc, array $verdicts)
{
    global $dir;
    $r = write_json("$name.json", $doc);
    $v = write_json("$name.verdicts.json", array('file' => "$name.json", 'verdicts' => $verdicts));
    cli('apply_validation.php', array($r, $v, '--out', $dir . '/validated'));
    $report = json_decode((string) @file_get_contents($dir . "/validated/$name.report.json"), true);
    $byPath = array();
    foreach ($report['claims'] as $c) {
        $byPath[$c['path']] = $c;
    }
    return array(json_decode((string) @file_get_contents($dir . "/validated/$name.json"), true), $byPath, $report);
}
require_once __DIR__ . '/../../tools/ai/lib/drug_validation.php';

// a supported source that is not on the allowlist is no second site
$pv = two_publications(manjista_as('Testpv', 'Testia pvii'));
$pv['pharmacovigilance'][0]['sources'] = array(array('url' => 'https://pubmed.ncbi.nlm.nih.gov/7/', 'label' => 'PubMed'),
    array('url' => 'https://www.planetayurveda.com/x', 'label' => 'Blog'));
$pv['pharmacovigilance'][0]['notes'][0]['sources'] = array();
list($vPv, $rPv) = apply_doc('testia-pvii', $pv, verdicts_for($pv));
same('a supported but non-allowlisted source does not count as a second site', count($pv['pharmacovigilance']) - 1, count($vPv['pharmacovigilance']));

// a dose counts only sources on the medical use itself, not on its notes (they are judged on the note's text)
$dose = two_publications(manjista_as('Testdosenote', 'Testia dosenotii'));
$dose['medical_uses'][0]['dosage'] = '2 g';
$dose['medical_uses'][0]['sources'] = array(array('url' => 'https://pubmed.ncbi.nlm.nih.gov/8/', 'label' => 'PubMed'));
$dose['medical_uses'][0]['notes'][0]['sources'] = array(array('url' => 'https://www.who.int/n', 'label' => 'WHO'));
list($vDose) = apply_doc('testia-dosenotii', $dose, verdicts_for($dose));
same('a dose supported by one site on the row stays one site even if its note cites another', '', $vDose['medical_uses'][0]['dosage']);

// a dose whose only source is unsupported: the whole use goes, and the report says why
$bad = two_publications(manjista_as('Testbaddose', 'Testia baddosii'));
$bad['medical_uses'][0]['dosage'] = '3-6 g';
$bad['medical_uses'][0]['sources'] = array(array('url' => 'https://pubmed.ncbi.nlm.nih.gov/9/', 'label' => 'PubMed'));
$bad['medical_uses'][0]['notes'][0]['sources'] = array();
list($vBad, $rBad) = apply_doc('testia-baddosii', $bad, verdicts_for($bad, array('medical_uses[0]' => array('https://pubmed.ncbi.nlm.nih.gov/9/' => 'unsupported'))));
same('report gives the real reason: no supported source, not the two-site rule', array('blanked', 'no supported source'),
    array($rBad['medical_uses[0]']['outcome'], $rBad['medical_uses[0]']['reason']));

// the name unsupported but the family supported: no Drug sources, so no family either
$fam = two_publications(manjista_as('Testfam', 'Testia famii'));
$famKey = drug_validation_source_key($fam['drug']['sources'][0]);
list($vFam, $rFam) = apply_doc('testia-famii', $fam, verdicts_for($fam, array('drug' => array($famKey => 'unsupported'))));
same('without a supported source for the name, family and Drug sources are blanked', array('', array(), 'blanked', 'blanked'),
    array($vFam['drug']['family'], $vFam['drug']['sources'], $rFam['drug']['outcome'], $rFam['drug.family']['outcome']));

// ignored verdicts name what they were for
$ign = verdicts_for($fam);
$ign[] = array('path' => 'natural_content[0]', 'source' => 'https://not-cited.example/x', 'verdict' => 'supported', 'reason' => 'x');
$ign[] = array('source' => 'https://pubmed.ncbi.nlm.nih.gov/1/', 'verdict' => 'supported', 'reason' => 'x');
list(, , $rIgn) = apply_doc('testia-famii', $fam, $ign);
check('ignored verdicts list the path and the source they named', in_array('natural_content[0] @ https://not-cited.example/x', $rIgn['ignored_verdicts'], true)
    && in_array('(no path) @ https://pubmed.ncbi.nlm.nih.gov/1/', $rIgn['ignored_verdicts'], true), json_encode($rIgn['ignored_verdicts']));

// ---- retry pass: re-judge only unreachable or missing verdicts, later verdict files win ----------
$rt = two_publications(manjista_as('Testretry', 'Testia retryii'));
$rtFile = write_json('testia-retryii.json', $rt);
$first = verdicts_for($rt);
$descKey = drug_validation_source_key($rt['description'][0]['sources'][0]);
foreach ($first as $i => $v) {
    if ($v['path'] === 'description[0]') {
        $first[$i]['verdict'] = 'unreachable';                    // captcha on the first pass
    }
}
$first = array_values(array_filter($first, function ($v) {
    return $v['path'] !== 'natural_content[0].notes[0]';         // no verdict at all
}));
$firstFile = write_json('testia-retryii.verdicts.json', array('file' => 'testia-retryii.json', 'verdicts' => $first));
list($code, $out) = cli('list_claims.php', array($rtFile, '--retry', $firstFile));
$retry = json_decode($out, true);
same('retry lists only claims with an unreachable or missing verdict', array('description[0]', 'natural_content[0].notes[0]'),
    array_column($retry['claims'], 'path'));
same('retry lists only the sources to judge again', array(array($descKey)),
    array(array_map('drug_validation_source_key', $retry['claims'][0]['sources'])));
$second = array(
    array('path' => 'description[0]', 'source' => $descKey, 'verdict' => 'supported', 'reason' => 'read via Europe PMC'),
    array('path' => 'natural_content[0].notes[0]', 'source' => drug_validation_source_key($rt['natural_content'][0]['notes'][0]['sources'][0]),
        'verdict' => 'supported', 'reason' => 'ok'),
);
$secondFile = write_json('testia-retryii.retry.json', array('file' => 'testia-retryii.json', 'verdicts' => $second));
cli('apply_validation.php', array($rtFile, $firstFile, $secondFile, '--out', $dir . '/validated'));
$vRt = json_decode((string) @file_get_contents($dir . '/validated/testia-retryii.json'), true);
$rRt = json_decode((string) @file_get_contents($dir . '/validated/testia-retryii.report.json'), true);
same('a later verdict file overrides an earlier one: the description stays', count($rt['description']), count($vRt['description']));
same('nothing is blanked once every source is judged supported', 0, $rRt['summary']['blanked']);

// ---- the API library: the validator reads the local copy (ticket 12) ---------------------------
$api = two_publications(manjista_as('Testapi', 'Testia apii'));
$apiSource = api_source(122);
$api['medical_uses'][0]['dosage'] = '3-6 g (powder)';
$api['medical_uses'][0]['sources'] = array($apiSource);
$api['lab_values'][0]['sources'] = array(api_source());   // no page
$apiFile = write_json('testia-apii.json', $api);
list($code, $out) = cli('list_claims.php', array($apiFile));
$apiClaims = array();
foreach (json_decode($out, true)['claims'] as $c) {
    $apiClaims[$c['path']] = $c;
}
$local = isset($apiClaims['medical_uses[0]']['sources'][0]['local']) ? $apiClaims['medical_uses[0]']['sources'][0]['local'] : null;
check('a library source carries its local copy', is_array($local) && substr(str_replace('\\', '/', $local['file']), -strlen('/api-part1-vol3.pdf')) === '/api-part1-vol3.pdf'
    && $local['page'] === 122 && $local['monograph_pages'] === array(120, 124), json_encode($local));
check('the local file path is absolute', is_array($local) && (preg_match('~^[A-Za-z]:[/\\\\]~', $local['file']) || $local['file'][0] === '/'), json_encode($local));
same('without a page, the monograph pages are given', array(null, array(120, 124)),
    array($apiClaims['lab_values[0]']['sources'][0]['local']['page'], $apiClaims['lab_values[0]']['sources'][0]['local']['monograph_pages']));
check('a web source carries no local copy', !isset($apiClaims['natural_content[0]']['sources'][0]['local']), json_encode($apiClaims['natural_content[0]']));

// ---- a dose from the library pharmacopoeia stands on that one source (ticket 15) -----------------
list($vApi, $rApi) = apply_doc('testia-apii', $api, verdicts_for($api));
same('a supported pharmacopoeia dose stays on one site', '3-6 g (powder)', $vApi['medical_uses'][0]['dosage']);
same('the page stays on the source', 122, $vApi['medical_uses'][0]['sources'][0]['page']);
same('a lab value cited only to the library book survives when supported', array($api['lab_values'][0]['test_name'], 'api-1-3'),
    array($vApi['lab_values'][0]['test_name'], $vApi['lab_values'][0]['sources'][0]['library']));
$apiPlus = $api;
$apiPlus['medical_uses'][0]['sources'][] = array('url' => 'https://pubmed.ncbi.nlm.nih.gov/77/', 'label' => 'PubMed');
list($vApi2) = apply_doc('testia-apii', $apiPlus, verdicts_for($apiPlus, array('medical_uses[0]' => array($apiSource['label'] => 'unsupported'))));
same('a dose whose pharmacopoeia source is unsupported needs two sites again', '', $vApi2['medical_uses'][0]['dosage']);

// ---- research targets: a target emptied by validation gets a searched line (ticket 13) -----------
$tg = two_publications(manjista_as('Testtarget', 'Testia targetii'));
$override = array();
foreach ($tg['lab_values'] as $r => $row) {
    foreach ($row['sources'] as $s) {
        $override["lab_values[$r]"][drug_validation_source_key($s)] = 'unsupported';
    }
    foreach ($row['notes'] as $i => $note) {
        foreach ($note['sources'] as $s) {
            $override["lab_values[$r].notes[$i]"][drug_validation_source_key($s)] = 'unsupported';
        }
    }
}
list($vTg) = apply_doc('testia-targetii', $tg, verdicts_for($tg, $override));
same('every lab value blanked', array(), $vTg['lab_values']);
$lines = array_values(array_filter($vTg['searched'], function ($s) { return $s['section'] === 'lab_values'; }));
check('the emptied target gets a searched line saying validation blanked it', count($lines) === 1 && strpos($lines[0]['note'], 'validation') !== false, json_encode($vTg['searched']));
same('the research file\'s own searched lines are kept', count($tg['searched']) + 1, count($vTg['searched']));

// ---- ticket 17: two independent publications; the same article cited twice counts once ----------
$art = two_publications(manjista_as('Testart', 'Testia artii'));
$art['pharmacovigilance'][0]['sources'] = array(array('url' => 'https://pubmed.ncbi.nlm.nih.gov/20/', 'label' => 'PubMed abstract'));
$art['pharmacovigilance'][0]['notes'][0]['sources'] = array(array('url' => 'https://pmc.ncbi.nlm.nih.gov/articles/PMC20/', 'label' => 'PMC full text'));
$artVerdicts = function ($pmidOfPmc) use ($art) {
    $v = verdicts_for($art);
    foreach ($v as $i => $x) {
        if ($x['source'] === 'https://pubmed.ncbi.nlm.nih.gov/20/') {
            $v[$i]['pmid'] = '20';
        } elseif ($x['source'] === 'https://pmc.ncbi.nlm.nih.gov/articles/PMC20/') {
            $v[$i]['pmid'] = $pmidOfPmc;
        }
    }
    return $v;
};
list($vArt, $rArt) = apply_doc('testia-artii', $art, $artVerdicts('20'));
same('a PubMed abstract and the PMC full text of the same article are one publication', count($art['pharmacovigilance']) - 1, count($vArt['pharmacovigilance']));
check('the report says why', strpos($rArt['pharmacovigilance[0]']['reason'], 'publication') !== false, json_encode($rArt['pharmacovigilance[0]']));
list($vArt2) = apply_doc('testia-artii', $art, $artVerdicts('21'));
same('two different articles are two publications', count($art['pharmacovigilance']), count($vArt2['pharmacovigilance']));
// the pmid in a PubMed url wins over a verdict that says otherwise
$wrong = $artVerdicts('21');
foreach ($wrong as $i => $x) {
    if ($x['source'] === 'https://pubmed.ncbi.nlm.nih.gov/20/') {
        $wrong[$i]['pmid'] = '99';
    }
}
foreach ($wrong as $i => $x) {
    if ($x['source'] === 'https://pmc.ncbi.nlm.nih.gov/articles/PMC20/') {
        $wrong[$i]['pmid'] = '20';
    }
}
list($vArt3) = apply_doc('testia-artii', $art, $wrong);
same('a verdict pmid cannot turn the article a PubMed url names into another', count($art['pharmacovigilance']) - 1, count($vArt3['pharmacovigilance']));

// ---- a note whose own sources are all rejected is blanked, even when its row is supported ----------
$cn = two_publications(manjista_as('Testcontra', 'Testia contraii'));
$cn['clinical_pharmacology'] = array(array('heading' => 'Trial', 'evidence' => 'evidence-based',
    'sources' => array(array('url' => 'https://pubmed.ncbi.nlm.nih.gov/501/', 'label' => 'PubMed')),
    'notes' => array(array('heading' => 'Design', 'html' => '<p>No adverse events were reported.</p>', 'photo' => '', 'photo_tag' => '', 'evidence' => 'evidence-based',
        'sources' => array(array('url' => 'https://pubmed.ncbi.nlm.nih.gov/501/', 'label' => 'PubMed'))))));
$cn['natural_content'][0]['notes'][0]['sources'] = array(array('url' => 'https://pubmed.ncbi.nlm.nih.gov/502/', 'label' => 'PubMed'));
$cn['natural_content'][0]['sources'] = array(array('url' => 'https://pubmed.ncbi.nlm.nih.gov/503/', 'label' => 'PubMed'));   // the row's own claim is supported
$cnOverride = array(
    'clinical_pharmacology[0].notes[0]' => array('https://pubmed.ncbi.nlm.nih.gov/501/' => 'unsupported'),   // the text contradicts the paper
    'natural_content[0].notes[0]' => array('https://pubmed.ncbi.nlm.nih.gov/502/' => 'unsupported'),
);
list($vCn, $rCn) = apply_doc('testia-contraii', $cn, verdicts_for($cn, $cnOverride));
same('a trial row whose only note is contradicted is blanked (its content is the note)', array(), $vCn['clinical_pharmacology']);
same('report: the contradicted note is blanked', 'blanked', $rCn['clinical_pharmacology[0].notes[0]']['outcome']);
same('a row with its own fields keeps them, but the contradicted note text goes', array($cn['natural_content'][0]['phyto_chemical'], ''),
    array($vCn['natural_content'][0]['phyto_chemical'], strip_tags($vCn['natural_content'][0]['notes'][0]['html'])));

// ---- a verdict file for another research file is refused -------------------------------------
$wrong = write_json('wrong.verdicts.json', array('file' => 'other.json', 'verdicts' => array()));
list($code, , $err) = cli('apply_validation.php', array($research, $wrong, '--out', $dir . '/validated'));
same('verdicts for another file are refused', 1, $code);

// ---------------------------------------------------------------------------------------
foreach (array($dir . '/validated', $dir) as $d) {
    array_map('unlink', glob($d . DIRECTORY_SEPARATOR . '*.json'));
}
rmdir($dir . '/validated');
rmdir($dir);
if ($failures) {
    echo 'FAIL (' . count($failures) . "):\n  - " . implode("\n  - ", $failures) . "\n";
    exit(1);
}
echo "PASS: $passed checks\n";
exit(0);
