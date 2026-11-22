<?php
/*
 * Tests for drug_export_assemble(): raw demo DB rows for one Drug -> Drug JSON (format v1).
 * Pure: no database. Fixture rows mirror seed.sql (Manjista).
 *
 * Run from the demo folder:   tools\php\php.exe tests\ai\test_drug_export_assemble.php
 * Exit code 0 = pass, 1 = fail.
 */
require_once __DIR__ . '/../../tools/ai/lib/drug_export.php';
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
        'expected ' . json_encode($expected, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE)
        . "\n      actual   " . json_encode($actual, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE));
}

function note_row($ref_table, $ref_id, $context, $heading, $html, $extra = array())
{
    return array_merge(array(
        'id' => null, 'heading' => $heading, 'notes' => $html, 'link' => null, 'link_word' => null,
        'photo' => null, 'photo_tag' => null, 'ref_tableName' => $ref_table, 'ref_id' => $ref_id, 'context' => $context,
    ), $extra);
}

function minimal_raw()
{
    return array(
        'drug' => array('id' => 1, 'drug_Name' => 'Manjista', 'icon_Image' => 'images/x.png', 'origin' => 'Plant',
            'family_Name' => 'Rubiaceae', 'image_tag' => 'tag', 'strength' => null),
        'names' => array(
            array('drug_id' => 1, 'language' => 0, 'name' => 'Indian Madder'),
            array('drug_id' => 1, 'language' => 0, 'name' => 'Madder'),
            array('drug_id' => 1, 'language' => 1, 'name' => 'Rubia cordifolia'),
            array('drug_id' => 1, 'language' => 1, 'name' => 'Rubia manjith'),
            array('drug_id' => 1, 'language' => 2, 'name' => 'Manjishtha'),
            array('drug_id' => 1, 'language' => 6, 'name' => 'Manjetti'),
        ),
        'parts' => array(),
        'efficacy' => array(),
        'rows' => array(),
        'notes' => array(),
    );
}

// ---- core + names --------------------------------------------------------
$doc = drug_export_assemble(minimal_raw());
same('schema_version is 1', 1, $doc['schema_version']);
same('drug core', array(
    'display_name' => 'Manjista',
    'common_name' => 'Indian Madder',
    'scientific_name' => 'Rubia cordifolia',
    'synonyms' => array('Rubia manjith'),
    'family' => 'Rubiaceae',
    'origin' => 'Plant',
    'strength' => '',
    'sources' => array(),
), $doc['drug']);
same('names per language, language 1 excluded, empty languages blank', array(
    '0' => array(array('value' => 'Indian Madder', 'sources' => array()), array('value' => 'Madder', 'sources' => array())),
    '2' => array(array('value' => 'Manjishtha', 'sources' => array())),
    '3' => array(), '4' => array(), '5' => array(),
    '6' => array(array('value' => 'Manjetti', 'sources' => array())),
), $doc['names']);

$raw = minimal_raw();
$raw['names'] = array();
$doc = drug_export_assemble($raw);
same('no names: common_name falls back to drug_Name', 'Manjista', $doc['drug']['common_name']);
same('no names: scientific_name blank', '', $doc['drug']['scientific_name']);

// ---- drug-level notes: description + medical uses notes -------------------
$raw = minimal_raw();
$raw['notes'] = array(
    note_row('drug___single_drug', 1, 'SINGLE DRUG NOTES', 'Description', '<p>About Manjista.</p>',
        array('link' => 'https://example.invalid/1', 'link_word' => 'Link 1', 'photo' => '../images/No_Image.png')),
    note_row('drug___single_drug', 1, 'SINGLE DRUG NOTES', 'Habitat', '<p>Hills.</p>',
        array('photo' => '../images/General/a.png', 'photo_tag' => 'plant')),
    note_row('drug___medical_uses', 1, 'MEDICAL USES NOTES', 'Unani', '<p>Unani note.</p>'),
    // other Drug / other context: must not leak in
    note_row('drug___single_drug', 2, 'SINGLE DRUG NOTES', 'Other', '<p>Other drug.</p>'),
    note_row('drug___medical_uses', 1, 'MEDICAL USERS', 'Note', '<p>row note</p>'),
);
$doc = drug_export_assemble($raw);
same('description = SINGLE DRUG NOTES of this Drug, link -> source, No_Image photo -> blank', array(
    array('heading' => 'Description', 'html' => '<p>About Manjista.</p>', 'photo' => '', 'photo_tag' => '', 'evidence' => '',
        'sources' => array(array('url' => 'https://example.invalid/1', 'label' => 'Link 1'))),
    array('heading' => 'Habitat', 'html' => '<p>Hills.</p>', 'photo' => '../images/General/a.png', 'photo_tag' => 'plant', 'evidence' => '',
        'sources' => array()),
), $doc['description']);
same('medical_uses_notes = MEDICAL USES NOTES with ref_id = drug id', array(
    array('heading' => 'Unani', 'html' => '<p>Unani note.</p>', 'photo' => '', 'photo_tag' => '', 'evidence' => '', 'sources' => array()),
), $doc['medical_uses_notes']);

// ---- structured rows: parts used, natural content, medical uses -----------
$raw = minimal_raw();
$raw['parts'] = array(1 => 'Root', 2 => 'Stem');
$raw['efficacy'] = array(10 => array('High', 'Moderate'));
$raw['rows'] = array(
    'drug___part_used' => array(
        array('id' => 5, 'single_drug_id' => 1, 'part_used_id' => 1, 'name_of_partUsed' => 'Root', 'property_partUsed' => '<p>Bitter.</p>'),
    ),
    'drug___natural_content' => array(
        array('id' => 7, 'single_drug_id' => 1, 'type' => '1', 'category' => 'Anthraquinone', 'sub_category' => null,
            'phyto_chemical' => 'Purpurin', 'parts_used' => 'Root', 'range_of_value' => '0.5 %'),
    ),
    'drug___medical_uses' => array(
        array('id' => 10, 'single_drug_id' => 1, 'medical_use_Type' => '0', 'type' => '2', 'diseases' => 'Skin disease',
            'disease_condition' => 'Eczema', 'part_used_id' => '2', 'ROA' => 'Oral', 'dosage_form' => 'Powder',
            'dosage' => '1-3 g', 'referene' => 'Charaka Samhita'),
        array('id' => 11, 'single_drug_id' => 1, 'medical_use_Type' => null, 'type' => null, 'diseases' => 'X',
            'disease_condition' => null, 'part_used_id' => null, 'ROA' => null, 'dosage_form' => null,
            'dosage' => null, 'referene' => 'https://pubmed.ncbi.nlm.nih.gov/1/'),
    ),
);
$raw['notes'] = array(
    note_row('drug___part_used', 5, 'PARTS USED NOTES', 'Parts used', '<p>Main.</p>'),
    note_row('drug___part_used', 5, 'PARTS USED NOTES ADDITIONAL', 'More', '<p>Extra.</p>'),
    note_row('drug___natural_content', 7, 'NATURAL CONTENT', 'Note', '<p>NC.</p>'),
    note_row('drug___medical_uses', 10, 'MEDICAL USERS', 'Note', '<p>MU.</p>'),
    // MEDICAL USES NOTES with ref_id 10 is a drug-level note of Drug 10, not of medical use 10
    note_row('drug___medical_uses', 10, 'MEDICAL USES NOTES', 'Unani', '<p>not mine</p>'),
);
$doc = drug_export_assemble($raw);
same('parts_used row: part name via lookup, notes and additional notes split', array(array(
    'part' => 'Root', 'name' => 'Root', 'property_html' => '<p>Bitter.</p>', 'evidence' => '', 'sources' => array(),
    'notes' => array(array('heading' => 'Parts used', 'html' => '<p>Main.</p>', 'photo' => '', 'photo_tag' => '', 'evidence' => '', 'sources' => array())),
    'additional_notes' => array(array('heading' => 'More', 'html' => '<p>Extra.</p>', 'photo' => '', 'photo_tag' => '', 'evidence' => '', 'sources' => array())),
)), $doc['parts_used']);
same('natural_content row: type as int, NULL -> ""', array(array(
    'type' => 1, 'category' => 'Anthraquinone', 'sub_category' => '', 'phyto_chemical' => 'Purpurin',
    'parts_used' => 'Root', 'range_of_value' => '0.5 %', 'evidence' => '', 'sources' => array(),
    'notes' => array(array('heading' => 'Note', 'html' => '<p>NC.</p>', 'photo' => '', 'photo_tag' => '', 'evidence' => '', 'sources' => array())),
)), $doc['natural_content']);
same('medical_uses: ints, part via lookup, efficacy, referene -> label or url', array(
    array('medical_use_type' => 0, 'type' => 2, 'diseases' => 'Skin disease', 'disease_condition' => 'Eczema',
        'part' => 'Stem', 'roa' => 'Oral', 'dosage_form' => 'Powder', 'dosage' => '1-3 g',
        'efficacy' => array('High', 'Moderate'), 'evidence' => '',
        'sources' => array(array('url' => '', 'label' => 'Charaka Samhita')),
        'notes' => array(array('heading' => 'Note', 'html' => '<p>MU.</p>', 'photo' => '', 'photo_tag' => '', 'evidence' => '', 'sources' => array()))),
    array('medical_use_type' => null, 'type' => null, 'diseases' => 'X', 'disease_condition' => '',
        'part' => '', 'roa' => '', 'dosage_form' => '', 'dosage' => '',
        'efficacy' => array(), 'evidence' => '',
        'sources' => array(array('url' => 'https://pubmed.ncbi.nlm.nih.gov/1/', 'label' => '')),
        'notes' => array()),
), $doc['medical_uses']);

// the importer writes a labelled link into referene as "Label (url)"; export reads both back
$raw['rows']['drug___medical_uses'][0]['referene'] = 'PubMed (https://pubmed.ncbi.nlm.nih.gov/5/)';
same('referene "Label (url)" -> label and url', array(array('url' => 'https://pubmed.ncbi.nlm.nih.gov/5/', 'label' => 'PubMed')),
    drug_export_assemble($raw)['medical_uses'][0]['sources']);
$raw['rows']['drug___medical_uses'][0]['referene'] = 'WHO (https://www.who.int/a_(b))';
same('referene url may contain parentheses', array(array('url' => 'https://www.who.int/a_(b)', 'label' => 'WHO')),
    drug_export_assemble($raw)['medical_uses'][0]['sources']);
$raw['rows']['drug___medical_uses'][0]['referene'] = 'Charaka Samhita';

// medical-use evidence comes from its Reliability (efficency_set): Traditional use wins, then evidence
$raw['efficacy'] = array(10 => array('Clinical evidence', 'Traditional use'), 11 => array('Preclinical evidence'));
$doc = drug_export_assemble($raw);
same('Reliability "Traditional use" -> evidence traditional-use, Pre/Clinical evidence -> evidence-based',
    array('traditional-use', 'evidence-based'), array_column($doc['medical_uses'], 'evidence'));

// ---- pharmacology sections ------------------------------------------------
$raw = minimal_raw();
$raw['rows'] = array(
    'drug___experimental_pharmacology' => array(array('id' => 1, 'single_drug_id' => 1, 'main_heading' => 'Antioxidant')),
    'drug___basic_pharmacology' => array(array('id' => 2, 'single_drug_id' => 1, 'main__heading' => 'General Details', 'index_sort' => '1')),
    'drug___clinical_pharmacology' => array(array('id' => 3, 'single_drug_id' => 1, 'main_heading' => 'Trial')),
    'drug___pharmacokinetics' => array(array('id' => 4, 'single_drug_id' => 1, 'main_heading' => 'Absorption', 'index_sort' => null)),
    'drug___pharmacodynamics' => array(array('id' => 5, 'single_drug_id' => 1, 'main_heading' => 'Mechanism of Action', 'index_sort' => '0', 'sub_heading' => null)),
    'drug___pharmacovigilance' => array(array('id' => 6, 'single_drug_id' => 1, 'main_heading' => 'Toxicity / Over dose', 'index_sort' => '2', 'sub_heading' => 'Acute')),
);
$raw['notes'] = array(
    note_row('drug___experimental_pharmacology', 1, 'EXPERIMENTAL PHARMACOLOGY', 'Rats', '<p>E</p>', array('photo' => '../images/Experimental_Pharmacology/1.png', 'photo_tag' => 'fig')),
    note_row('drug___basic_pharmacology', 2, 'BASIC PHARMACOLOGY', 'GD', '<p>B</p>', array('link' => 'https://x.invalid/2', 'link_word' => 'Link 2')),
    note_row('drug___clinical_pharmacology', 3, 'CLINICAL PHARMACOLOGY', 'C', '<p>C</p>'),
    note_row('drug___pharmacokinetics', 4, 'PHARMACOKINETICS', 'K', '<p>K</p>'),
    note_row('drug___pharmacodynamics', 5, 'PHARMACODYNAMICS', 'D', '<p>D</p>'),
    note_row('drug___pharmacovigilance', 6, 'PHARMACOVIGILANCE', 'V', '<p>V</p>'),
);
$doc = drug_export_assemble($raw);
function n($heading, $html, $photo = '', $tag = '', $sources = array())
{
    return array('heading' => $heading, 'html' => $html, 'photo' => $photo, 'photo_tag' => $tag, 'evidence' => '', 'sources' => $sources);
}
same('experimental_pharmacology', array(array('heading' => 'Antioxidant', 'evidence' => '', 'sources' => array(),
    'notes' => array(n('Rats', '<p>E</p>', '../images/Experimental_Pharmacology/1.png', 'fig')))), $doc['experimental_pharmacology']);
same('basic_pharmacology reads main__heading', array(array('heading' => 'General Details', 'index_sort' => 1, 'evidence' => '', 'sources' => array(),
    'notes' => array(n('GD', '<p>B</p>', '', '', array(array('url' => 'https://x.invalid/2', 'label' => 'Link 2')))))), $doc['basic_pharmacology']);
same('clinical_pharmacology', array(array('heading' => 'Trial', 'evidence' => '', 'sources' => array(),
    'notes' => array(n('C', '<p>C</p>')))), $doc['clinical_pharmacology']);
same('pharmacokinetics: NULL index_sort -> null', array(array('heading' => 'Absorption', 'index_sort' => null, 'evidence' => '', 'sources' => array(),
    'notes' => array(n('K', '<p>K</p>')))), $doc['pharmacokinetics']);
same('pharmacodynamics', array(array('heading' => 'Mechanism of Action', 'sub_heading' => '', 'index_sort' => 0, 'evidence' => '', 'sources' => array(),
    'notes' => array(n('D', '<p>D</p>')))), $doc['pharmacodynamics']);
same('pharmacovigilance: index from index_sort', array(array('index' => 2, 'heading' => 'Toxicity / Over dose', 'sub_heading' => 'Acute', 'evidence' => '', 'sources' => array(),
    'notes' => array(n('V', '<p>V</p>')))), $doc['pharmacovigilance']);

// ---- product / lab / legal sections ---------------------------------------
$raw = minimal_raw();
$raw['rows'] = array(
    'drug___dosage_form' => array(array('id' => 1, 'single_drug_id' => 1, 'part_used' => 'Root', 'brand_name' => 'B',
        'content_specification' => 'CS', 'company' => 'Co', 'dosage_form' => 'Capsule', 'form_used_inside' => 'Gel',
        'roa' => 'Oral', 'dosage' => '1 cap', 'uses' => '<p>U</p>')),
    'drug___food_form_used' => array(array('id' => 2, 'single_drug_id' => 1, 'food_form_used' => 'Tea',
        'name_of_product' => 'T', 'parts_used' => 'Root', 'company_name' => null)),
    'drug___important_formulations' => array(array('id' => 3, 'single_drug_id' => 1, 'formulation' => 'Manjishthadi Kwath',
        'parts_used' => 'Root', 'system_of_medicine' => 'Ayurveda', 'dosage_form_under' => 'Kwath', 'dosage_form_som' => 'Decoction',
        'refrence' => 'AFI Part I')),
    'drug___lab_values' => array(array('id' => 4, 'single_drug_id' => 1, 'type' => 'Microscopic Test', 'part_used' => 'Root',
        'test_for' => 'Identity', 'test_name' => 'Quantitative Microscopy', 'refrence_value' => 'NMT 10 %', 'index_sort' => '3')),
    'drug___legal_status' => array(array('id' => 5, 'single_drug_id' => 1, 'legal_status' => 'Least Concern',
        'refrence' => 'IUCN', 'parts_used' => 'Whole plant')),
);
$raw['notes'] = array(
    note_row('drug___dosage_form', 1, 'DOSAGE FORM', 'Note', '<p>DF</p>'),
    note_row('drug___food_form_used', 2, 'FOOD FORM USED', 'Note', '<p>FF</p>'),
    note_row('drug___important_formulations', 3, 'IMPORTANT FORMULATION', 'Note', '<p>IF</p>'),
    note_row('drug___lab_values', 4, 'LAB VALUES', 'Note', '<p>LV</p>'),
    note_row('drug___legal_status', 5, 'LEGAL STATUS', 'Note', '<p>LS</p>'),
);
$doc = drug_export_assemble($raw);
same('dosage_forms', array(array('part_used' => 'Root', 'brand_name' => 'B', 'content_specification' => 'CS', 'company' => 'Co',
    'dosage_form' => 'Capsule', 'form_used_inside' => 'Gel', 'roa' => 'Oral', 'dosage' => '1 cap', 'uses_html' => '<p>U</p>',
    'evidence' => '', 'sources' => array(), 'notes' => array(n('Note', '<p>DF</p>')))), $doc['dosage_forms']);
same('food_forms', array(array('food_form_used' => 'Tea', 'name_of_product' => 'T', 'parts_used' => 'Root', 'company_name' => '',
    'evidence' => '', 'sources' => array(), 'notes' => array(n('Note', '<p>FF</p>')))), $doc['food_forms']);
same('important_formulations: refrence -> source', array(array('formulation' => 'Manjishthadi Kwath', 'parts_used' => 'Root',
    'system_of_medicine' => 'Ayurveda', 'dosage_form_under' => 'Kwath', 'dosage_form_som' => 'Decoction',
    'evidence' => '', 'sources' => array(array('url' => '', 'label' => 'AFI Part I')), 'notes' => array(n('Note', '<p>IF</p>')))), $doc['important_formulations']);
same('lab_values: refrence_value -> reference_value', array(array('type' => 'Microscopic Test', 'part_used' => 'Root',
    'test_for' => 'Identity', 'test_name' => 'Quantitative Microscopy', 'reference_value' => 'NMT 10 %', 'index_sort' => 3,
    'evidence' => '', 'sources' => array(), 'notes' => array(n('Note', '<p>LV</p>')))), $doc['lab_values']);
same('legal_status: refrence column is the authority, not a source', array(array('legal_status' => 'Least Concern',
    'authority' => 'IUCN', 'parts_used' => 'Whole plant',
    'evidence' => '', 'sources' => array(), 'notes' => array(n('Note', '<p>LS</p>')))), $doc['legal_status']);

// ---- the assembled document conforms to ai_research/schema/drug.schema.json -
$schema = drug_schema_load();
$full = $raw;   // product/lab/legal fixture from above
$full['rows'] += array(
    'drug___pharmacovigilance' => array(array('id' => 6, 'single_drug_id' => 1, 'main_heading' => 'Side Effects', 'index_sort' => '0', 'sub_heading' => null)),
    'drug___medical_uses' => array(array('id' => 10, 'single_drug_id' => 1, 'medical_use_Type' => '1', 'type' => '0', 'diseases' => 'D',
        'disease_condition' => null, 'part_used_id' => null, 'ROA' => null, 'dosage_form' => null, 'dosage' => null, 'referene' => null)),
);
$full['notes'][] = note_row('drug___single_drug', 1, 'SINGLE DRUG NOTES', 'Description', '<p>D</p>', array('link' => 'https://x.invalid', 'link_word' => 'Link 1'));
$errors = drug_schema_validate(drug_export_assemble($full), $schema);
same('full document validates', array(), $errors);
same('Drug with every section blank validates', array(), drug_schema_validate(drug_export_assemble(minimal_raw()), $schema));
// the document must also survive a JSON round trip (names keys stay "0".."6", empty lists stay lists)
$roundTrip = json_decode(json_encode(drug_export_assemble(minimal_raw())), true);
same('JSON round trip validates', array(), drug_schema_validate($roundTrip, $schema));

$bad = minimal_raw();
$bad['rows']['drug___pharmacovigilance'] = array(array('id' => 6, 'single_drug_id' => 1, 'main_heading' => '?', 'index_sort' => '12', 'sub_heading' => null));
$bad['rows']['drug___lab_values'] = array(array('id' => 4, 'single_drug_id' => 1, 'type' => 'Smell Test', 'part_used' => null,
    'test_for' => null, 'test_name' => null, 'refrence_value' => null, 'index_sort' => null));
$errors = drug_schema_validate(drug_export_assemble($bad), $schema);
same('out-of-list stored values are reported with their path', array(
    '$.pharmacovigilance[0].index: 12 is not one of [0,1,2,3,4,5,6,7,8,9]',
    '$.lab_values[0].type: "Smell Test" is not one of ["","Physical Test","Chemical Test","Heavy Metal Test","Microscopic Test","Bacteriological Test","Test for Pesticides","Chromatographic Fingerprinting Test","Quantitative Microscopy"]',
), $errors);

// ---- filled / empty report ------------------------------------------------
$status = drug_export_section_status(drug_export_assemble($full));
same('names: language filled when it has a name (1 = scientific name)', array(
    '0' => 'filled', '1' => 'filled', '2' => 'filled', '3' => 'empty', '4' => 'empty', '5' => 'empty', '6' => 'filled',
), $status['names']);
same('sections: filled when they have at least one row or note, in schema order', array(
    'description' => 'filled', 'parts_used' => 'empty', 'natural_content' => 'empty', 'medical_uses' => 'filled',
    'medical_uses_notes' => 'empty', 'experimental_pharmacology' => 'empty', 'basic_pharmacology' => 'empty',
    'clinical_pharmacology' => 'empty', 'pharmacokinetics' => 'empty', 'pharmacodynamics' => 'empty',
    'pharmacovigilance' => 'filled', 'dosage_forms' => 'filled', 'food_forms' => 'filled',
    'important_formulations' => 'filled', 'lab_values' => 'filled', 'legal_status' => 'filled',
), $status['sections']);
$raw = minimal_raw();
$raw['names'] = array();
$status = drug_export_section_status(drug_export_assemble($raw));
$entry = json_decode(json_encode(drug_export_state_entry(1, 'Manjista', drug_export_assemble($full), array())), true);
same('state entry: names encode as a JSON object keyed by language, empty sections listed',
    array('id' => 1, 'drug_name' => 'Manjista', 'scientific_name' => 'Rubia cordifolia',
        'names' => array('0' => 'filled', '1' => 'filled', '2' => 'filled', '3' => 'empty', '4' => 'empty', '5' => 'empty', '6' => 'filled'),
        'empty_sections' => array('parts_used', 'natural_content', 'medical_uses_notes', 'experimental_pharmacology',
            'basic_pharmacology', 'clinical_pharmacology', 'pharmacokinetics', 'pharmacodynamics'),
        'filled_headings' => array('pharmacovigilance' => array(0)),   // only Side Effects (index 0) has a row
        'schema_errors' => array()),
    array_diff_key($entry, array('sections' => 1)));
check('state entry: names is a JSON object', strpos(json_encode(drug_export_state_entry(1, 'M', drug_export_assemble($full), array())), '"names":{') !== false);
same('no scientific name: language 1 empty', 'empty', $status['names']['1']);

// ---------------------------------------------------------------------------
if ($failures) {
    echo 'FAIL (' . count($failures) . "):\n  - " . implode("\n  - ", $failures) . "\n";
    exit(1);
}
echo "PASS: $passed checks\n";
exit(0);
