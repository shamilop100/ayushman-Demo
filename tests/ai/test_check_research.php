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
$library = api_library_fixture($dir);

/** Run the checker; returns [exit code, output]. */
function check_cli($file, $state)
{
    global $library;
    $cmd = array(PHP_BINARY, __DIR__ . '/../../tools/ai/check_research.php', $file, '--state', $state, '--library', $library);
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
list($code, $out) = check_cli(write_json('testia-goodii.json', two_publications(manjista_as('Testgood', 'Testia goodii'))), $state);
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
$ash = two_publications(manjista_as('Ashwagandha', 'Withania somnifera (L.) Dunal'));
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
$one = two_publications(manjista_as('Testone', 'Testia oneii'));
$one['pharmacovigilance'][0]['sources'] = array(array('url' => 'https://pubmed.ncbi.nlm.nih.gov/1/', 'label' => 'PubMed'));
$one['pharmacovigilance'][0]['notes'][0]['sources'] = array(array('url' => 'https://pubmed.ncbi.nlm.nih.gov/1/', 'label' => 'PubMed, same paper'));
$one['legal_status'][0]['sources'] = array(array('url' => 'https://www.iucnredlist.org/a', 'label' => 'IUCN'),
    array('url' => 'https://cites.org/b', 'label' => 'CITES'));
$one['legal_status'][0]['notes'][0]['sources'] = array();
$one['medical_uses'][0]['dosage'] = '1-3 g';
$one['medical_uses'][0]['sources'] = array(array('url' => 'https://pubmed.ncbi.nlm.nih.gov/3/', 'label' => 'PubMed'));
$one['medical_uses'][1]['dosage'] = '';
$one['medical_uses'][2]['dosage'] = '';
list($code, $out) = check_cli(write_json('testia-oneii.json', $one), $state);
same('dosage / pharmacovigilance from one publication fails', 1, $code);
check('names the rows with one publication only', strpos($out, 'pharmacovigilance[0]') !== false && strpos($out, 'medical_uses[0]') !== false, $out);
check('two different authorities are enough', strpos($out, 'legal_status[0]') === false, $out);

// ticket 17: two independent publications, not two sites: two PubMed papers are enough
$pubs = two_publications(manjista_as('Testpubs', 'Testia pubsii'));
$pubs['pharmacovigilance'][0]['sources'] = array(array('url' => 'https://pubmed.ncbi.nlm.nih.gov/11/', 'label' => 'PubMed'));
$pubs['pharmacovigilance'][0]['notes'][0]['sources'] = array(array('url' => 'https://pmc.ncbi.nlm.nih.gov/articles/PMC22/', 'label' => 'PMC', 'pmid' => '2222'));
$pubs['medical_uses'][0]['dosage'] = '1-3 g';
$pubs['medical_uses'][0]['sources'] = array(array('url' => 'https://pubmed.ncbi.nlm.nih.gov/33/', 'label' => 'PubMed'),
    array('url' => 'https://pubmed.ncbi.nlm.nih.gov/44/', 'label' => 'PubMed'));
list($code, $out) = check_cli(write_json('testia-pubsii.json', $pubs), $state);
same('two different papers on the same site are two publications', 0, $code);

// the same article cited as PubMed abstract and PMC full text is one publication; an unknown PMC id may be either
$same = $pubs;
$same['pharmacovigilance'][0]['notes'][0]['sources'][0]['pmid'] = '11';
list($code, $out) = check_cli(write_json('testia-pubsii.json', $same), $state);
check('PubMed and PMC pages of one article (same pmid) are one publication', $code === 1 && strpos($out, 'pharmacovigilance[0]') !== false, $out);
unset($same['pharmacovigilance'][0]['notes'][0]['sources'][0]['pmid']);
list($code, $out) = check_cli(write_json('testia-pubsii.json', $same), $state);
check('a PMC page whose PubMed id is unknown may be the same article: one publication', $code === 1 && strpos($out, 'pharmacovigilance[0]') !== false, $out);
$old = $pubs;
$old['pharmacovigilance'][0]['sources'] = array(array('url' => 'https://www.ncbi.nlm.nih.gov/pubmed/2222', 'label' => 'PubMed (old link)'));
list($code, $out) = check_cli(write_json('testia-pubsii.json', $old), $state);
check('an old-style PubMed link is read as that article', $code === 1 && strpos($out, 'pharmacovigilance[0]') !== false, $out);
$site = $pubs;
$site['pharmacovigilance'][0]['sources'] = array(array('url' => 'https://www.who.int/a', 'label' => 'WHO a'));
$site['pharmacovigilance'][0]['notes'][0]['sources'] = array(array('url' => 'https://www.who.int/b', 'label' => 'WHO b'));
list($code, $out) = check_cli(write_json('testia-pubsii.json', $site), $state);
check('two pages of one non-article site are one publication', $code === 1 && strpos($out, 'pharmacovigilance[0]') !== false, $out);

// ticket 17: legal status may stand on the page of the authority it names; never "not listed"
$legal = two_publications(manjista_as('Testlegal', 'Testia legalii'));
$legal['legal_status'] = array(
    array('legal_status' => 'Least Concern', 'authority' => 'IUCN', 'parts_used' => '', 'evidence' => 'evidence-based',
        'sources' => array(array('url' => 'https://www.iucnredlist.org/species/1/1', 'label' => 'IUCN Red List')), 'notes' => array()),
    array('legal_status' => 'Appendix II', 'authority' => 'CITES', 'parts_used' => '', 'evidence' => 'evidence-based',
        'sources' => array(array('url' => 'https://www.iucnredlist.org/species/1/1', 'label' => 'IUCN Red List')), 'notes' => array()),
    array('legal_status' => 'Not listed', 'authority' => 'CITES', 'parts_used' => '', 'evidence' => 'evidence-based',
        'sources' => array(array('url' => 'https://cites.org/a', 'label' => 'CITES'), array('url' => 'https://www.iucnredlist.org/b', 'label' => 'IUCN')), 'notes' => array()),
    array('legal_status' => 'Appendix II; not listed in Appendix I', 'authority' => 'CITES', 'parts_used' => '', 'evidence' => 'evidence-based',
        'sources' => array(array('url' => 'https://checklist.cites.org/x', 'label' => 'CITES checklist')), 'notes' => array()),
    array('legal_status' => 'Least Concern', 'authority' => 'IUCN', 'parts_used' => '', 'evidence' => 'evidence-based', 'sources' => array(),
        'notes' => array(array('heading' => '', 'html' => '<p>Assessed 2020.</p>', 'photo' => '', 'photo_tag' => '', 'evidence' => 'evidence-based',
            'sources' => array(array('url' => 'https://www.iucnredlist.org/species/2/2', 'label' => 'IUCN Red List'))))),
    array('legal_status' => 'Not yet assessed', 'authority' => 'IUCN', 'parts_used' => '', 'evidence' => 'evidence-based',
        'sources' => array(array('url' => 'https://www.iucnredlist.org/c', 'label' => 'IUCN')), 'notes' => array()),
);
list($code, $out) = check_cli(write_json('testia-legalii.json', $legal), $state);
same('legal status: wrong authority page and "not listed" fail', 1, $code);
check('the IUCN category on the IUCN page alone passes', strpos($out, 'legal_status[0]') === false, $out);
check('a CITES status from the IUCN page alone needs a second publication', strpos($out, 'legal_status[1]') !== false, $out);
check('"not listed" is refused (an absence cannot be cited)', strpos($out, 'legal_status[2]') !== false && stripos($out, 'not listed') !== false, $out);
check('a positive status that mentions an absence is kept', strpos($out, 'legal_status[3]') === false, $out);
check('the authority page cited on the row\'s note counts too', strpos($out, 'legal_status[4]') === false, $out);
check('"not yet assessed" is refused too', strpos($out, 'legal_status[5]') !== false, $out);

// ticket 17: food forms is a research target
$food = two_publications(manjista_as('Testfood', 'Testia foodii'));
$food['food_forms'] = array();
$food['searched'] = array();
list($code, $out) = check_cli(write_json('testia-foodii.json', $food), $state);
check('an empty food forms section needs a searched line', $code === 1 && strpos($out, 'food_forms') !== false, $out);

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
$empty = searched_for_empty($empty);
list($code, $out) = check_cli(write_json('testia-emptii.json', $empty), $state);
same('a file with no evidence found still passes when it says what was searched', 0, $code);
check('warns it will be not-enough-evidence', strpos($out, 'not-enough-evidence') !== false, $out);

// ---- research targets: an empty target needs a `searched` line (ticket 13) ----------------
$t = two_publications(manjista_as('Testtarget', 'Testia targetii'));
$t['lab_values'] = array();
$t['searched'] = array();
list($code, $out) = check_cli(write_json('testia-targetii.json', $t), $state);
same('an empty research target without a searched line fails', 1, $code);
check('names every empty target', strpos($out, 'lab_values') !== false && strpos($out, 'important_formulations') !== false, $out);
check('does not ask about a section that is no target', strpos($out, 'clinical_pharmacology') === false, $out);
$t['searched'] = array(array('section' => 'lab_values', 'note' => 'No API monograph in the library; no PMC paper gives limits.'),
    array('section' => 'important_formulations', 'note' => ''));
list($code, $out) = check_cli(write_json('testia-targetii.json', $t), $state);
same('a blank searched note does not count', 1, $code);
check('only the target with the blank note is named', strpos($out, 'important_formulations') !== false && strpos($out, 'lab_values') === false, $out);
$t['searched'][1]['note'] = 'Searched the Ayurvedic Formulary references on PMC; none names this Drug.';
list($code, $out) = check_cli(write_json('testia-targetii.json', $t), $state);
same('every empty target with a searched line passes', 0, $code);

// an existing Drug: a target the demo already has is not researched, so needs no searched line
$ashT = $ash;
$ashT['searched'] = array();
list($code, $out) = check_cli(write_json('withania-somnifera.json', $ashT), $state);
same('an existing Drug: an empty target the demo lacks needs a searched line', 1, $code);
$sections2 = $sections;
$sections2['important_formulations'] = 'filled';
$state2 = write_json('state2.json', array('schema_version' => 1, 'drugs' => array(array(
    'id' => 2, 'drug_name' => 'Ashwagandha', 'scientific_name' => 'Withania somnifera',
    'names' => array('0' => 'empty', '1' => 'filled', '2' => 'empty', '3' => 'empty', '4' => 'empty', '5' => 'empty', '6' => 'filled'),
    'sections' => $sections2,
))));
list($code, $out) = check_cli(write_json('withania-somnifera.json', $ashT), $state2);
same('an existing Drug: a target the demo already has needs none', 0, $code);

// an existing Drug with a fixed-heading section partly filled: only its empty headings are researched
$sections3 = $sections;
$sections3['important_formulations'] = 'filled';
$sections3['pharmacodynamics'] = 'filled';
$state3 = write_json('state3.json', array('schema_version' => 1, 'drugs' => array(array(
    'id' => 2, 'drug_name' => 'Ashwagandha', 'scientific_name' => 'Withania somnifera',
    'names' => array('0' => 'empty', '1' => 'filled', '2' => 'empty', '3' => 'empty', '4' => 'empty', '5' => 'empty', '6' => 'filled'),
    'sections' => array_merge($sections3, array('pharmacovigilance' => 'filled')), 'filled_headings' => array('pharmacodynamics' => array(0), 'pharmacovigilance' => array(2)),
))));
$ashH = $ashT;
$ashH['searched'] = array();
$ashH['pharmacovigilance'] = array();   // pharmacovigilance is partly filled in state3 too: tested below
$pdRow = $ashH['pharmacodynamics'][0];
$ashH['pharmacodynamics'] = array(array_merge($pdRow, array('index_sort' => 6)), array_merge($pdRow, array('index_sort' => 0)));
list($code, $out) = check_cli(write_json('withania-somnifera.json', $ashH), $state3);
same('a row at a heading the demo already has fails', 1, $code);
check('names only that row', strpos($out, 'pharmacodynamics[1]') !== false && strpos($out, 'pharmacodynamics[0]') === false, $out);
$ashH['pharmacodynamics'] = array(array_merge($pdRow, array('index_sort' => 6)));
list($code, $out) = check_cli(write_json('withania-somnifera.json', $ashH), $state3);
same('a row at an empty heading of a filled section passes (Drug Interactions into a pharmacodynamics with only a mechanism)', 0, $code);
$pvRow = two_publications(manjista_as('X', 'Testia xii'))['pharmacovigilance'][0];
$ashH['pharmacovigilance'] = array(array_merge($pvRow, array('index' => 0)), array_merge($pvRow, array('index' => 2)));
list($code, $out) = check_cli(write_json('withania-somnifera.json', $ashH), $state3);
check('pharmacovigilance is filled per heading too (its heading is `index`)', $code === 1 && strpos($out, 'pharmacovigilance[1]') !== false
    && strpos($out, 'pharmacovigilance[0]') === false, $out);

// ---- names: the script must fit the language (ticket 14) ------------------------------------
$sc = two_publications(manjista_as('Testscript', 'Testia scriptii'));
$powo = array(array('url' => 'https://www.wikidata.org/wiki/Q2', 'label' => 'Wikidata'));
$sc['names']['3'][] = array('value' => 'மஞ்சிட்டி', 'sources' => $powo);      // Tamil script as a Hindi name
$sc['names']['0'][] = array('value' => 'मजीठ', 'sources' => $powo);           // Devanagari as an English name
$sc['names']['5'][] = array('value' => 'Manjitti', 'sources' => $powo);       // a transliteration is fine
list($code, $out) = check_cli(write_json('testia-scriptii.json', $sc), $state);
same('a name in the wrong script fails', 1, $code);
check('names both wrong-script names', strpos($out, 'names.3[' . (count($sc['names']['3']) - 1) . ']') !== false
    && strpos($out, 'names.0[0]') !== false, $out);
check('a transliteration is accepted', strpos($out, 'names.5[') === false, $out);

// the India Biodiversity Portal and the NMPB count for names only
$nm = two_publications(manjista_as('Testnames', 'Testia namesii'));
$nm['names']['3'][] = array('value' => 'मजीठ', 'sources' => array(array('url' => 'https://indiabiodiversity.org/species/show/1', 'label' => 'IBP')));
$nm['names']['5'][] = array('value' => 'Manjitti', 'sources' => array(array('url' => 'https://www.nmpb.nic.in/medicinal_list', 'label' => 'NMPB')));
$nm['natural_content'][0]['sources'] = array(array('url' => 'https://indiabiodiversity.org/species/show/1', 'label' => 'IBP'));
$nm['natural_content'][0]['notes'][0]['sources'] = array();
list($code, $out) = check_cli(write_json('testia-namesii.json', $nm), $state);
check('a name from the India Biodiversity Portal or the NMPB counts', strpos($out, 'names.3[') === false && strpos($out, 'names.5[') === false, $out);
check('but not a section claim', $code === 1 && strpos($out, 'natural_content[0]') !== false, $out);
$tx = two_publications(manjista_as('Testtaxon', 'Testia taxonii'));
$tx['drug']['sources'] = array(array('url' => 'https://indiabiodiversity.org/species/show/1', 'label' => 'IBP'));
list($code, $out) = check_cli(write_json('testia-taxonii.json', $tx), $state);
check('nor the Drug taxonomy (names only)', strpos($out, 'drug: source https://indiabiodiversity.org') !== false, $out);

// a name only from the name sources: POWO and the other allowlisted sites do not give names
$ns = two_publications(manjista_as('Testnamesrc', 'Testia namesrcii'));
$ns['names']['3'][] = array('value' => 'Majith', 'sources' => array(array('url' => 'https://powo.science.kew.org/taxon/1', 'label' => 'POWO')));
$ns['names']['5'][] = array('value' => 'Manjitti', 'sources' => array(array('url' => 'https://pmc.ncbi.nlm.nih.gov/articles/PMC1/', 'label' => 'PMC')));
list($code, $out) = check_cli(write_json('testia-namesrcii.json', $ns), $state);
same('a name from a site that is no name source fails', 1, $code);
check('names it', strpos($out, 'names.3[' . (count($ns['names']['3']) - 1) . ']: source https://powo.science.kew.org/taxon/1 is not a name source') !== false, $out);
check('a PMC paper is a name source', strpos($out, 'names.5[') === false, $out);

// ---- a dose from the library's pharmacopoeia may stand on that one source (ticket 15) --------
$api = two_publications(manjista_as('Testapi', 'Testia apii'));
$api['medical_uses'][0]['dosage'] = '3-6 g (powder)';
$api['medical_uses'][0]['sources'] = array(api_source(122));
$api['lab_values'][0]['sources'] = array(api_source(123));      // the book counts for an evidence-based claim too
$api['lab_values'][0]['notes'][0]['sources'] = array();
$api['names']['2'][] = array('value' => 'Testamusta', 'sources' => array(api_source(121)));   // and for a name
list($code, $out) = check_cli(write_json('testia-apii.json', $api), $state);
same('a dose cited from the library pharmacopoeia alone passes', 0, $code);
check('the library book counts for an evidence-based claim and a name', strpos($out, 'lab_values[0]') === false && strpos($out, 'names.2[') === false, $out);
$unknown = $api;
$unknown['lab_values'][0]['sources'][0]['library'] = 'api-9-9';
list($code, $out) = check_cli(write_json('testia-apii.json', $unknown), $state);
check('a book citing a volume the library does not have does not count', $code === 1 && strpos($out, 'lab_values[0]') !== false, $out);
$book = $api;
unset($book['lab_values'][0]['sources'][0]['library']);
list($code, $out) = check_cli(write_json('testia-apii.json', $book), $state);
check('the same book without the library field counts only for traditional use', $code === 1 && strpos($out, 'lab_values[0]') !== false, $out);
$api['medical_uses'][0]['sources'] = array(array('url' => 'https://pcimh.gov.in/other.pdf', 'label' => 'pcimh page'));
list($code, $out) = check_cli(write_json('testia-apii.json', $api), $state);
same('a dose from a pcimh page that is not a library volume still needs two sites', 1, $code);
$other = two_publications(manjista_as('Testother', 'Testia otherii'));   // no monograph for it in the volume
$other['medical_uses'][0]['dosage'] = '3-6 g (powder)';
$other['medical_uses'][0]['sources'] = array(api_source(122));
list($code, $out) = check_cli(write_json('testia-otherii.json', $other), $state);
same('a dose from a library volume without a monograph of this Drug still needs two sites', 1, $code);
$syn = two_publications(manjista_as('Testsyn', 'Testia oldnamii'));    // the book's name for it is a synonym
$syn['medical_uses'][0]['dosage'] = '3-6 g (powder)';
$syn['medical_uses'][0]['sources'] = array(api_source(122));
list($code, $out) = check_cli(write_json('testia-oldnamii.json', $syn), $state);
same('a Drug matching a monograph by a synonym the book gives gets the one-source dose', 0, $code);
$api['medical_uses'][0]['sources'] = array(api_source(122));
$api['pharmacovigilance'][0]['sources'] = array(api_source(123), api_source(124));   // two pages of one book: one site
$api['pharmacovigilance'][0]['notes'][0]['sources'] = array();
list($code, $out) = check_cli(write_json('testia-apii.json', $api), $state);
same('pharmacovigilance from the pharmacopoeia alone still needs two sites', 1, $code);
check('only the pharmacovigilance row is named', strpos($out, 'pharmacovigilance[0]') !== false && strpos($out, 'medical_uses[0]') === false, $out);

// ---- a broken library index is an error, never silently ignored ------------------------------
$badLib = write_json('badlib.json', array('volumes' => array(array('id' => 'v', 'label' => 'x', 'file' => '../../secret.pdf')),
    'monographs' => array()));
$p = proc_open(array(PHP_BINARY, __DIR__ . '/../../tools/ai/check_research.php', write_json('testia-goodii.json', two_publications(manjista_as('Testgood', 'Testia goodii'))),
    '--state', $state, '--library', $badLib), array(1 => array('pipe', 'w'), 2 => array('pipe', 'w')), $pipes, dirname(__DIR__, 2));
$out = stream_get_contents($pipes[1]);
fclose($pipes[1]);
fclose($pipes[2]);
same('a volume file that is a path fails', 1, proc_close($p));
check('says why', strpos($out, 'file must be a file name') !== false, $out);

// ---------------------------------------------------------------------------------------
array_map('unlink', glob($dir . DIRECTORY_SEPARATOR . '*'));
rmdir($dir);
if ($failures) {
    echo 'FAIL (' . count($failures) . "):\n  - " . implode("\n  - ", $failures) . "\n";
    exit(1);
}
echo "PASS: $passed checks\n";
exit(0);
