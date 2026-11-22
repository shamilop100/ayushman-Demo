<?php
/*
 * Drug JSON (format v1) export: raw demo DB rows for one Drug -> Drug JSON array.
 * The contract is ai_research/schema/drug.schema.json. Pure functions, no database.
 */

const DRUG_FORMAT_VERSION = 1;

/** Name languages kept under "names" (language 1, Scientific, lives in drug.scientific_name/synonyms). */
const DRUG_NAME_LANGUAGES = array(0, 2, 3, 4, 5, 6);

/** "" for NULL, otherwise the value as a string. */
function drug_export_str($v)
{
    return $v === null ? '' : (string) $v;
}

/** Stored note photo -> JSON: the No_Image.png placeholder (or nothing) is "". */
function drug_export_photo($photo)
{
    $photo = drug_export_str($photo);
    return ($photo === '' || basename(str_replace('\\', '/', $photo)) === 'No_Image.png') ? '' : $photo;
}

/** notes row -> note object; link + link_word become the first source. */
function drug_export_note(array $n)
{
    $url = drug_export_str($n['link']);
    $label = drug_export_str($n['link_word']);
    return array(
        'heading' => drug_export_str($n['heading']),
        'html' => drug_export_str($n['notes']),
        'photo' => drug_export_photo($n['photo']),
        'photo_tag' => drug_export_str($n['photo_tag']),
        'evidence' => '',
        'sources' => ($url !== '' || $label !== '') ? array(array('url' => $url, 'label' => $label)) : array(),
    );
}

/** Notes attached to (ref_tableName, ref_id) with the given context, in input order. */
function drug_export_notes_for(array $notes, $refTable, $refId, $context)
{
    $out = array();
    foreach ($notes as $n) {
        if ($n['ref_tableName'] === $refTable && (int) $n['ref_id'] === (int) $refId && $n['context'] === $context) {
            $out[] = drug_export_note($n);
        }
    }
    return $out;
}

/** NULL / "" -> null, otherwise int. */
function drug_export_int($v)
{
    return ($v === null || $v === '') ? null : (int) $v;
}

/** A referene/refrence column -> sources: "Label (url)" gives both, a bare link goes to url, anything else to label. */
function drug_export_ref_sources($ref)
{
    $ref = trim(drug_export_str($ref));
    if ($ref === '') {
        return array();
    }
    if (preg_match('#^(.*?\S)\s+\((https?://\S+)\)$#', $ref, $m)) {   // "Label (url)", as the importer writes it
        return array(array('url' => $m[2], 'label' => $m[1]));
    }
    return preg_match('#^https?://#i', $ref)
        ? array(array('url' => $ref, 'label' => ''))
        : array(array('url' => '', 'label' => $ref));
}

/** Rows of one section table for this Drug (missing table = no rows). */
function drug_export_rows(array $raw, $table)
{
    return isset($raw['rows'][$table]) ? $raw['rows'][$table] : array();
}

/** drug___part name for a part id, "" when unknown. */
function drug_export_part(array $raw, $partId)
{
    return ($partId !== null && isset($raw['parts'][(int) $partId])) ? drug_export_str($raw['parts'][(int) $partId]) : '';
}

function drug_export_parts_used(array $raw)
{
    $out = array();
    foreach (drug_export_rows($raw, 'drug___part_used') as $r) {
        $out[] = array(
            'part' => drug_export_part($raw, $r['part_used_id']),
            'name' => drug_export_str($r['name_of_partUsed']),
            'property_html' => drug_export_str($r['property_partUsed']),
            'evidence' => '',
            'sources' => array(),
            'notes' => drug_export_notes_for($raw['notes'], 'drug___part_used', $r['id'], 'PARTS USED NOTES'),
            'additional_notes' => drug_export_notes_for($raw['notes'], 'drug___part_used', $r['id'], 'PARTS USED NOTES ADDITIONAL'),
        );
    }
    return $out;
}

function drug_export_natural_content(array $raw)
{
    $out = array();
    foreach (drug_export_rows($raw, 'drug___natural_content') as $r) {
        $out[] = array(
            'type' => drug_export_int($r['type']),
            'category' => drug_export_str($r['category']),
            'sub_category' => drug_export_str($r['sub_category']),
            'phyto_chemical' => drug_export_str($r['phyto_chemical']),
            'parts_used' => drug_export_str($r['parts_used']),
            'range_of_value' => drug_export_str($r['range_of_value']),
            'evidence' => '',
            'sources' => array(),
            'notes' => drug_export_notes_for($raw['notes'], 'drug___natural_content', $r['id'], 'NATURAL CONTENT'),
        );
    }
    return $out;
}

/** Reliability (efficency_set) values that say how a medical use is supported. */
const DRUG_RELIABILITY_TRADITIONAL = 'Traditional use';
const DRUG_RELIABILITY_EVIDENCE = array('Preclinical evidence', 'Clinical evidence');

/** A medical use's evidence, read from its Reliability: Traditional use wins, then any evidence level. */
function drug_export_evidence_from_reliability(array $efficacy)
{
    if (in_array(DRUG_RELIABILITY_TRADITIONAL, $efficacy, true)) {
        return 'traditional-use';
    }
    return array_intersect(DRUG_RELIABILITY_EVIDENCE, $efficacy) ? 'evidence-based' : '';
}

function drug_export_medical_uses(array $raw)
{
    $out = array();
    foreach (drug_export_rows($raw, 'drug___medical_uses') as $r) {
        $id = (int) $r['id'];
        $efficacy = isset($raw['efficacy'][$id]) ? array_map('drug_export_str', $raw['efficacy'][$id]) : array();
        $out[] = array(
            'medical_use_type' => drug_export_int($r['medical_use_Type']),
            'type' => drug_export_int($r['type']),
            'diseases' => drug_export_str($r['diseases']),
            'disease_condition' => drug_export_str($r['disease_condition']),
            'part' => drug_export_part($raw, $r['part_used_id']),
            'roa' => drug_export_str($r['ROA']),
            'dosage_form' => drug_export_str($r['dosage_form']),
            'dosage' => drug_export_str($r['dosage']),
            'efficacy' => $efficacy,
            'evidence' => drug_export_evidence_from_reliability($efficacy),
            'sources' => drug_export_ref_sources($r['referene']),
            'notes' => drug_export_notes_for($raw['notes'], 'drug___medical_uses', $id, 'MEDICAL USERS'),
        );
    }
    return $out;
}

/**
 * Rows of a section table -> JSON rows: $fields(row) gives the section's own fields, then
 * evidence, sources ($sources(row), default none) and the row's notes in $context are appended.
 */
function drug_export_section(array $raw, $table, $context, callable $fields, callable $sources = null)
{
    $out = array();
    foreach (drug_export_rows($raw, $table) as $r) {
        $out[] = $fields($r) + array(
            'evidence' => '',
            'sources' => $sources ? $sources($r) : array(),
            'notes' => drug_export_notes_for($raw['notes'], $table, $r['id'], $context),
        );
    }
    return $out;
}

function drug_export_heading_rows(array $raw, $table, $context, $headingColumn, $sorted)
{
    return drug_export_section($raw, $table, $context, function ($r) use ($headingColumn, $sorted) {
        $row = array('heading' => drug_export_str($r[$headingColumn]));
        if ($sorted) {
            $row['index_sort'] = drug_export_int($r['index_sort']);
        }
        return $row;
    });
}

function drug_export_pharmacodynamics(array $raw)
{
    return drug_export_section($raw, 'drug___pharmacodynamics', 'PHARMACODYNAMICS', function ($r) {
        return array(
            'heading' => drug_export_str($r['main_heading']),
            'sub_heading' => drug_export_str($r['sub_heading']),
            'index_sort' => drug_export_int($r['index_sort']),
        );
    });
}

function drug_export_pharmacovigilance(array $raw)
{
    return drug_export_section($raw, 'drug___pharmacovigilance', 'PHARMACOVIGILANCE', function ($r) {
        return array(
            'index' => drug_export_int($r['index_sort']),
            'heading' => drug_export_str($r['main_heading']),
            'sub_heading' => drug_export_str($r['sub_heading']),
        );
    });
}

/** Copy columns as strings: array(json key => column). */
function drug_export_columns(array $r, array $map)
{
    $row = array();
    foreach ($map as $key => $column) {
        $row[$key] = drug_export_str($r[$column]);
    }
    return $row;
}

function drug_export_dosage_forms(array $raw)
{
    return drug_export_section($raw, 'drug___dosage_form', 'DOSAGE FORM', function ($r) {
        return drug_export_columns($r, array(
            'part_used' => 'part_used', 'brand_name' => 'brand_name', 'content_specification' => 'content_specification',
            'company' => 'company', 'dosage_form' => 'dosage_form', 'form_used_inside' => 'form_used_inside',
            'roa' => 'roa', 'dosage' => 'dosage', 'uses_html' => 'uses',
        ));
    });
}

function drug_export_food_forms(array $raw)
{
    return drug_export_section($raw, 'drug___food_form_used', 'FOOD FORM USED', function ($r) {
        return drug_export_columns($r, array(
            'food_form_used' => 'food_form_used', 'name_of_product' => 'name_of_product',
            'parts_used' => 'parts_used', 'company_name' => 'company_name',
        ));
    });
}

function drug_export_important_formulations(array $raw)
{
    return drug_export_section($raw, 'drug___important_formulations', 'IMPORTANT FORMULATION', function ($r) {
        return drug_export_columns($r, array(
            'formulation' => 'formulation', 'parts_used' => 'parts_used', 'system_of_medicine' => 'system_of_medicine',
            'dosage_form_under' => 'dosage_form_under', 'dosage_form_som' => 'dosage_form_som',
        ));
    }, function ($r) {
        return drug_export_ref_sources($r['refrence']);
    });
}

function drug_export_lab_values(array $raw)
{
    return drug_export_section($raw, 'drug___lab_values', 'LAB VALUES', function ($r) {
        return drug_export_columns($r, array(
            'type' => 'type', 'part_used' => 'part_used', 'test_for' => 'test_for',
            'test_name' => 'test_name', 'reference_value' => 'refrence_value',
        )) + array('index_sort' => drug_export_int($r['index_sort']));
    });
}

function drug_export_legal_status(array $raw)
{
    return drug_export_section($raw, 'drug___legal_status', 'LEGAL STATUS', function ($r) {
        return drug_export_columns($r, array(
            'legal_status' => 'legal_status', 'authority' => 'refrence', 'parts_used' => 'parts_used',
        ));
    });
}

/**
 * @param array $raw [
 *   'drug'     => drug___single_drug row,
 *   'names'    => drug___single_drug_names rows,
 *   'parts'    => drug___part id => part,
 *   'efficacy' => medical-use id => list of efficency_indicator,
 *   'rows'     => table name => rows of that table for this Drug,
 *   'notes'    => notes rows attached to this Drug or its rows,
 * ]
 * @return array Drug JSON, format v1
 */
function drug_export_assemble(array $raw)
{
    $drugId = (int) $raw['drug']['id'];
    $byLanguage = array();
    foreach ($raw['names'] as $n) {
        $byLanguage[(int) $n['language']][] = drug_export_str($n['name']);
    }
    $scientific = isset($byLanguage[1]) ? $byLanguage[1] : array();
    $common = isset($byLanguage[0]) ? $byLanguage[0] : array();

    $names = array();
    foreach (DRUG_NAME_LANGUAGES as $lang) {
        $names[(string) $lang] = array();
        foreach (isset($byLanguage[$lang]) ? $byLanguage[$lang] : array() as $value) {
            $names[(string) $lang][] = array('value' => $value, 'sources' => array());
        }
    }

    return array(
        'schema_version' => DRUG_FORMAT_VERSION,
        'drug' => array(
            'display_name' => drug_export_str($raw['drug']['drug_Name']),
            'common_name' => $common ? $common[0] : drug_export_str($raw['drug']['drug_Name']),
            'scientific_name' => $scientific ? $scientific[0] : '',
            'synonyms' => array_slice($scientific, 1),
            'family' => drug_export_str($raw['drug']['family_Name']),
            'origin' => drug_export_str($raw['drug']['origin']),
            'strength' => drug_export_str($raw['drug']['strength']),
            'sources' => array(),
        ),
        'names' => $names,
        'description' => drug_export_notes_for($raw['notes'], 'drug___single_drug', $drugId, 'SINGLE DRUG NOTES'),
        'parts_used' => drug_export_parts_used($raw),
        'natural_content' => drug_export_natural_content($raw),
        'medical_uses' => drug_export_medical_uses($raw),
        'medical_uses_notes' => drug_export_notes_for($raw['notes'], 'drug___medical_uses', $drugId, 'MEDICAL USES NOTES'),
        'experimental_pharmacology' => drug_export_heading_rows($raw, 'drug___experimental_pharmacology', 'EXPERIMENTAL PHARMACOLOGY', 'main_heading', false),
        'basic_pharmacology' => drug_export_heading_rows($raw, 'drug___basic_pharmacology', 'BASIC PHARMACOLOGY', 'main__heading', true),
        'clinical_pharmacology' => drug_export_heading_rows($raw, 'drug___clinical_pharmacology', 'CLINICAL PHARMACOLOGY', 'main_heading', false),
        'pharmacokinetics' => drug_export_heading_rows($raw, 'drug___pharmacokinetics', 'PHARMACOKINETICS', 'main_heading', true),
        'pharmacodynamics' => drug_export_pharmacodynamics($raw),
        'pharmacovigilance' => drug_export_pharmacovigilance($raw),
        'dosage_forms' => drug_export_dosage_forms($raw),
        'food_forms' => drug_export_food_forms($raw),
        'important_formulations' => drug_export_important_formulations($raw),
        'lab_values' => drug_export_lab_values($raw),
        'legal_status' => drug_export_legal_status($raw),
    );
}

/** Section keys of a Drug JSON document, in schema order. */
const DRUG_SECTIONS = array('description', 'parts_used', 'natural_content', 'medical_uses', 'medical_uses_notes',
    'experimental_pharmacology', 'basic_pharmacology', 'clinical_pharmacology', 'pharmacokinetics',
    'pharmacodynamics', 'pharmacovigilance', 'dosage_forms', 'food_forms', 'important_formulations',
    'lab_values', 'legal_status');

/**
 * Sections whose rows sit under the admin's fixed headings: section => the row field holding the
 * heading's index, and the number of headings (as in drug_import.php's AI_*_HEADINGS lists). An
 * existing Drug is filled per heading in these (ticket 17).
 */
const DRUG_HEADING_SECTIONS = array(
    'basic_pharmacology' => array('field' => 'index_sort', 'count' => 4),
    'pharmacokinetics' => array('field' => 'index_sort', 'count' => 10),
    'pharmacodynamics' => array('field' => 'index_sort', 'count' => 13),
    'pharmacovigilance' => array('field' => 'index', 'count' => 10),
);

/** The heading index of a row of a fixed-heading section. */
function drug_export_row_heading($key, array $row)
{
    return (int) $row[DRUG_HEADING_SECTIONS[$key]['field']];
}

/** Is this row at one of the given (already filled) headings? */
function drug_export_heading_taken($key, array $row, array $filledIndexes)
{
    return in_array(drug_export_row_heading($key, $row), array_map('intval', $filledIndexes), true);
}

/** The headings of a fixed-heading section that have no row, given the ones that do. */
function drug_export_missing_headings($key, array $filledIndexes)
{
    return array_values(array_diff(range(0, DRUG_HEADING_SECTIONS[$key]['count'] - 1), array_map('intval', $filledIndexes)));
}

/** For each fixed-heading section that has rows: the heading indexes it has rows at, ascending. */
function drug_export_filled_headings(array $doc)
{
    $filled = array();
    foreach (array_keys(DRUG_HEADING_SECTIONS) as $key) {
        $indexes = array_values(array_unique(array_map(function ($row) use ($key) {
            return drug_export_row_heading($key, $row);
        }, $doc[$key])));
        sort($indexes);
        if ($indexes) {
            $filled[$key] = $indexes;
        }
    }
    return $filled;
}

/**
 * Which languages and sections of a Drug JSON document hold anything.
 * @return array ['names' => language "0".."6" => filled|empty, 'sections' => key => filled|empty]
 */
function drug_export_section_status(array $doc)
{
    $mark = function ($filled) {
        return $filled ? 'filled' : 'empty';
    };
    $names = array();
    for ($lang = 0; $lang <= 6; $lang++) {
        $names[(string) $lang] = $mark($lang === 1 ? $doc['drug']['scientific_name'] !== '' : !empty($doc['names'][(string) $lang]));
    }
    $sections = array();
    foreach (DRUG_SECTIONS as $key) {
        $sections[$key] = $mark(!empty($doc[$key]));
    }
    return array('names' => $names, 'sections' => $sections);
}

/**
 * One Drug's entry in demo_drugs_state.json.
 * names is cast to an object so JSON keeps the language keys "0".."6" instead of writing a list.
 */
function drug_export_state_entry($id, $drugName, array $doc, array $schemaErrors)
{
    $status = drug_export_section_status($doc);
    return array(
        'id' => (int) $id,
        'drug_name' => drug_export_str($drugName),
        'scientific_name' => $doc['drug']['scientific_name'],
        'names' => (object) $status['names'],
        'sections' => $status['sections'],
        'empty_sections' => array_keys($status['sections'], 'empty', true),
        'filled_headings' => drug_export_filled_headings($doc),
        'schema_errors' => $schemaErrors,
    );
}
