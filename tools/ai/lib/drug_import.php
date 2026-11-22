<?php
/*
 * Drug JSON (format v1) importer: writes new Drugs into the demo database.
 * Every inserted row is recorded in ai_import_row so ai_import_undo() removes exactly one batch.
 * mysqli must be in exception mode (MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT).
 */
require_once __DIR__ . '/drug_schema.php';
require_once __DIR__ . '/drug_export.php';   // DRUG_RELIABILITY_*, DRUG_SECTIONS
require_once __DIR__ . '/drug_clean.php';

const AI_IMPORT_PLACEHOLDER = '../images/No_Image.png';

/** Outcomes of a Drug file that wrote rows, and so can be undone. */
const AI_IMPORT_WRITTEN_OUTCOMES = "'imported', 'filled'";   // SQL list, constants only

/** Tables the importer may insert into, and so the only tables undo may delete from. */
const AI_IMPORT_TABLES = array('drug___single_drug', 'drug___single_drug_names', 'notes', 'logs', 'drug___part',
    'efficency_set_map', 'drug___part_used', 'drug___natural_content', 'drug___medical_uses', 'drug___dosage_form',
    'drug___food_form_used', 'drug___important_formulations', 'drug___lab_values', 'drug___legal_status',
    'drug___experimental_pharmacology', 'drug___basic_pharmacology', 'drug___clinical_pharmacology',
    'drug___pharmacokinetics', 'drug___pharmacodynamics', 'drug___pharmacovigilance');

/** Tables whose AUTO_INCREMENT counter a dry run uses up and then restores. */
const AI_IMPORT_COUNTED_TABLES = array(...AI_IMPORT_TABLES, 'ai_import_row');

/** Section tables that hang off a Drug by single_drug_id (undo checks nobody else added rows to them). */
const AI_DRUG_SECTION_TABLES = array('drug___part_used', 'drug___natural_content', 'drug___medical_uses',
    'drug___experimental_pharmacology', 'drug___basic_pharmacology', 'drug___clinical_pharmacology',
    'drug___pharmacokinetics', 'drug___pharmacodynamics', 'drug___pharmacovigilance', 'drug___dosage_form',
    'drug___food_form_used', 'drug___important_formulations', 'drug___lab_values', 'drug___legal_status');

/** Inserts the rows of one Drug and remembers each one, so they can be tracked for undo. */
class AiImportRecorder
{
    /** @var mysqli */
    private $con;
    /** @var array list of [table, id] in insert order */
    private $inserted = array();

    public function __construct(mysqli $con)
    {
        $this->con = $con;
    }

    /** INSERT one row (prepared, every value bound) and remember it. @return int new id */
    public function insert($table, array $cols)
    {
        if (!in_array($table, AI_IMPORT_TABLES, true)) {
            throw new LogicException("importer may not write to $table");
        }
        $names = '`' . implode('`, `', array_keys($cols)) . '`';
        $marks = implode(', ', array_fill(0, count($cols), '?'));
        $stmt = $this->con->prepare("INSERT INTO `$table` ($names) VALUES ($marks)");
        $values = array_values($cols);
        $stmt->bind_param(str_repeat('s', count($values)), ...$values);
        $stmt->execute();
        $id = (int) $stmt->insert_id;
        $stmt->close();
        $this->inserted[] = array($table, $id);
        return $id;
    }

    /** Record every remembered row in ai_import_row for this batch and Drug. */
    public function track($batchId, $drugId)
    {
        $stmt = $this->con->prepare('INSERT INTO ai_import_row (batch_id, drug_id, table_name, row_id) VALUES (?, ?, ?, ?)');
        foreach ($this->inserted as $row) {
            list($table, $rowId) = $row;
            $stmt->bind_param('iisi', $batchId, $drugId, $table, $rowId);
            $stmt->execute();
        }
        $stmt->close();
    }
}

/** "Rubia cordifolia L." -> "rubia cordifolia": genus + species epithet, lowercase, no author or punctuation. */
function ai_import_normalise_scientific($name)
{
    $words = preg_split('/\s+/', trim(preg_replace('/[^\p{L}\s-]+/u', ' ', mb_strtolower($name, 'UTF-8'))));
    return implode(' ', array_slice($words, 0, 2));
}

/** Common names and other names compare trimmed and case-insensitive. */
function ai_import_normalise_name($name)
{
    return trim(preg_replace('/\s+/u', ' ', mb_strtolower($name, 'UTF-8')));
}

/**
 * Names of every Drug, for identity checks:
 *   'scientific' => normalised first language-1 name (the Drug's scientific name) => drug id
 *   'synonym'    => normalised further language-1 names => drug id
 *   'any'        => normalised name in any language, and each Drug's stored name (drug_Name,
 *                   and its "Common" part when it reads "Common (Scientific)") => drug id
 *   'this_batch' => normalised scientific names an earlier file in this run imported, filled or
 *                   found complete => that file's name
 */
function ai_import_name_index(mysqli $con)
{
    $index = array('scientific' => array(), 'synonym' => array(), 'any' => array(), 'this_batch' => array());
    foreach ($con->query('SELECT id, drug_Name FROM drug___single_drug ORDER BY id')->fetch_all(MYSQLI_ASSOC) as $d) {
        foreach (array($d['drug_Name'], preg_replace('/\s*\([^()]*\)\s*$/u', '', $d['drug_Name'])) as $name) {
            $key = ai_import_normalise_name($name);
            if ($key !== '') {
                $index['any'] += array($key => (int) $d['id']);
            }
        }
    }
    $primarySeen = array();
    // only names of Drugs that exist: a name row left behind by a deleted Drug must not make a file "existing"
    foreach ($con->query('SELECT n.drug_id, n.language, n.name FROM drug___single_drug_names n
                          JOIN drug___single_drug d ON d.id = n.drug_id ORDER BY n.id')->fetch_all(MYSQLI_ASSOC) as $n) {
        ai_import_index_add($index, (int) $n['drug_id'], (int) $n['language'], $n['name'], !isset($primarySeen[$n['drug_id']]) && (int) $n['language'] === 1);
        if ((int) $n['language'] === 1) {
            $primarySeen[$n['drug_id']] = true;
        }
    }
    return $index;
}

function ai_import_index_add(array &$index, $drugId, $language, $name, $isPrimaryScientific)
{
    if (trim($name) === '') {
        return;
    }
    $index['any'] += array(ai_import_normalise_name($name) => $drugId);
    if ($language === 1) {
        $key = ai_import_normalise_scientific($name);
        if ($isPrimaryScientific) {
            $index['scientific'] += array($key => $drugId);
        } else {
            $index['synonym'] += array($key => $drugId);
        }
    }
}

/**
 * Who is this Drug? (spec decision 6)
 *   scientific name already handled by an earlier file in this run       -> skipped-existing
 *   same scientific name as a Drug's scientific name (case and author ignored) -> existing (fill)
 *   scientific name, synonym or common name matching another Drug's name  -> maybe-duplicate
 *   otherwise                                                               -> new
 * @return array [identity, drug id or null, message]
 */
function ai_import_identity(array $index, array $doc)
{
    $key = ai_import_normalise_scientific($doc['drug']['scientific_name']);
    if (isset($index['this_batch'][$key])) {
        return array('skipped-existing', isset($index['scientific'][$key]) ? $index['scientific'][$key] : null,
            "same scientific name as {$index['this_batch'][$key]}, earlier in this batch");
    }
    if (isset($index['scientific'][$key])) {
        return array('existing', $index['scientific'][$key], '');
    }
    if (isset($index['synonym'][$key])) {
        return array('maybe-duplicate', $index['synonym'][$key], "scientific name is a synonym of Drug {$index['synonym'][$key]}");
    }
    foreach ($doc['drug']['synonyms'] as $synonym) {
        $k = ai_import_normalise_scientific($synonym);
        foreach (array('scientific', 'synonym') as $kind) {
            if ($k !== '' && isset($index[$kind][$k])) {
                return array('maybe-duplicate', $index[$kind][$k], "synonym \"$synonym\" matches Drug {$index[$kind][$k]}");
            }
        }
    }
    $common = array_merge(array($doc['drug']['common_name']), array_map(function ($n) { return $n['value']; }, $doc['names']['0']));
    foreach ($common as $name) {
        $k = ai_import_normalise_name($name);
        if ($k !== '' && isset($index['any'][$k])) {
            return array('maybe-duplicate', $index['any'][$k], "common name \"$name\" matches a name of Drug {$index['any'][$k]}");
        }
    }
    return array('new', null, '');
}

/** "Common (Scientific)", or just the scientific name when there is no common name. */
function ai_import_display_name(array $drug)
{
    $common = trim($drug['common_name']);
    $scientific = trim($drug['scientific_name']);
    return $common === '' ? $scientific : "$common ($scientific)";
}

/** Names to write as [language, name]: language 0 starts with common_name, language 1 is scientific_name + synonyms. */
function ai_import_names(array $doc)
{
    $drug = $doc['drug'];
    $out = array();
    $common = array_map(function ($n) { return $n['value']; }, $doc['names']['0']);
    if (trim($drug['common_name']) !== '' && !in_array($drug['common_name'], $common, true)) {
        array_unshift($common, $drug['common_name']);
    }
    $byLanguage = array(0 => $common, 1 => array_merge(array($drug['scientific_name']), $drug['synonyms']));
    foreach (array(2, 3, 4, 5, 6) as $lang) {
        $byLanguage[$lang] = array_map(function ($n) { return $n['value']; }, $doc['names'][(string) $lang]);
    }
    foreach ($byLanguage as $lang => $names) {
        foreach ($names as $name) {
            if (trim($name) !== '') {
                $out[] = array($lang, $name);
            }
        }
    }
    return $out;
}

function ai_import_html_escape($s)
{
    return htmlspecialchars($s, ENT_QUOTES, 'UTF-8');
}

/** A source as one line item: a link when it has a url, else its label. */
function ai_import_source_html(array $s)
{
    $label = $s['label'] !== '' ? $s['label'] : $s['url'];
    return $s['url'] !== ''
        ? '<a href="' . ai_import_html_escape($s['url']) . '" target="_blank">' . ai_import_html_escape($label) . '</a>'
        : ai_import_html_escape($label);
}

/**
 * notes columns for one note object: the note's first source -> link / link_word; its further
 * sources and $extraSources (a row's sources that have no column of their own) are appended to
 * the HTML as a "References" line; blank photo -> the placeholder.
 */
function ai_import_note_columns(array $note, $refTable, $refId, $context, array $extraSources = array())
{
    $sources = $note['sources'];
    $first = $sources ? array_shift($sources) : array('url' => '', 'label' => '');
    $references = array_merge($sources, $extraSources);
    $html = $note['html'];
    if ($references) {
        $html .= '<p>References: ' . implode(', ', array_map('ai_import_source_html', $references)) . '</p>';
    }
    return array(
        'heading' => $note['heading'],
        'notes' => $html,
        'link' => $first['url'],
        'link_word' => $first['label'],
        'photo' => $note['photo'] !== '' ? $note['photo'] : AI_IMPORT_PLACEHOLDER,
        'photo_tag' => $note['photo_tag'],
        'ref_tableName' => $refTable,
        'ref_id' => $refId,
        'context' => $context,
    );
}

/** The note the admin's Add forms store when nothing is entered; every section row needs one. */
function ai_import_blank_note()
{
    return array('heading' => '', 'html' => '', 'photo' => '', 'photo_tag' => '', 'evidence' => '', 'sources' => array());
}

/**
 * A reference column value from a row's first source: "Label (https://...)", or whichever of the
 * two it has. drug_export_ref_sources() reads it back.
 */
function ai_import_ref_value(array $sources)
{
    if (!$sources) {
        return '';
    }
    list($url, $label) = array(trim($sources[0]['url']), trim($sources[0]['label']));
    if ($url !== '' && $label !== '') {
        return "$label ($url)";
    }
    return $url !== '' ? $url : $label;
}

/**
 * The structured sections: JSON key => [table, notes context, function(row, partId) => columns,
 * reference column that takes the row's first source, or null].
 * The pages INNER JOIN notes, so every row is written with at least one note.
 */
function ai_import_structured_sections()
{
    return array(
        'parts_used' => array('drug___part_used', 'PARTS USED NOTES', function ($r, $partId) {
            return array('part_used_id' => $partId($r['part']), 'name_of_partUsed' => $r['name'], 'property_partUsed' => $r['property_html']);
        }, null),
        'natural_content' => array('drug___natural_content', 'NATURAL CONTENT', function ($r) {
            return array('type' => $r['type'], 'category' => $r['category'], 'sub_category' => $r['sub_category'],
                'phyto_chemical' => $r['phyto_chemical'], 'parts_used' => $r['parts_used'], 'range_of_value' => $r['range_of_value']);
        }, null),
        'medical_uses' => array('drug___medical_uses', 'MEDICAL USERS', function ($r, $partId) {
            return array('medical_use_Type' => $r['medical_use_type'], 'type' => $r['type'], 'diseases' => $r['diseases'],
                'disease_condition' => $r['disease_condition'], 'part_used_id' => $partId($r['part']), 'ROA' => $r['roa'],
                'dosage_form' => $r['dosage_form'], 'dosage' => $r['dosage']);
        }, 'referene'),
        'dosage_forms' => array('drug___dosage_form', 'DOSAGE FORM', function ($r) {
            return array('part_used' => $r['part_used'], 'brand_name' => $r['brand_name'], 'content_specification' => $r['content_specification'],
                'company' => $r['company'], 'dosage_form' => $r['dosage_form'], 'form_used_inside' => $r['form_used_inside'],
                'roa' => $r['roa'], 'dosage' => $r['dosage'], 'uses' => $r['uses_html']);
        }, null),
        'food_forms' => array('drug___food_form_used', 'FOOD FORM USED', function ($r) {
            return array('food_form_used' => $r['food_form_used'], 'name_of_product' => $r['name_of_product'],
                'parts_used' => $r['parts_used'], 'company_name' => $r['company_name']);
        }, null),
        'important_formulations' => array('drug___important_formulations', 'IMPORTANT FORMULATION', function ($r) {
            return array('formulation' => $r['formulation'], 'parts_used' => $r['parts_used'], 'system_of_medicine' => $r['system_of_medicine'],
                'dosage_form_under' => $r['dosage_form_under'], 'dosage_form_som' => $r['dosage_form_som']);
        }, 'refrence'),
        'lab_values' => array('drug___lab_values', 'LAB VALUES', function ($r) {
            return array('type' => $r['type'], 'part_used' => $r['part_used'], 'test_for' => $r['test_for'],
                'test_name' => $r['test_name'], 'refrence_value' => $r['reference_value'], 'index_sort' => $r['index_sort']);
        }, null),
        'legal_status' => array('drug___legal_status', 'LEGAL STATUS', function ($r) {
            return array('legal_status' => $r['legal_status'], 'refrence' => $r['authority'], 'parts_used' => $r['parts_used']);
        }, null),
        'experimental_pharmacology' => array('drug___experimental_pharmacology', 'EXPERIMENTAL PHARMACOLOGY', function ($r) {
            return array('main_heading' => $r['heading']);
        }, null),
        'basic_pharmacology' => array('drug___basic_pharmacology', 'BASIC PHARMACOLOGY', function ($r) {
            return array('main__heading' => ai_import_fixed_heading($r['heading'], AI_BASIC_PHARMACOLOGY_HEADINGS, $r['index_sort']),
                'index_sort' => $r['index_sort']);
        }, null),
        'clinical_pharmacology' => array('drug___clinical_pharmacology', 'CLINICAL PHARMACOLOGY', function ($r) {
            return array('main_heading' => $r['heading']);
        }, null),
        'pharmacokinetics' => array('drug___pharmacokinetics', 'PHARMACOKINETICS', function ($r) {
            return array('main_heading' => ai_import_fixed_heading($r['heading'], AI_PHARMACOKINETICS_HEADINGS, $r['index_sort']),
                'index_sort' => $r['index_sort']);
        }, null),
        'pharmacodynamics' => array('drug___pharmacodynamics', 'PHARMACODYNAMICS', function ($r) {
            return array('main_heading' => ai_import_fixed_heading($r['heading'], AI_PHARMACODYNAMICS_HEADINGS, $r['index_sort']),
                'index_sort' => $r['index_sort'], 'sub_heading' => $r['sub_heading']);
        }, null),
        'pharmacovigilance' => array('drug___pharmacovigilance', 'PHARMACOVIGILANCE', function ($r) {
            // the heading is fixed by the index, exactly as backend_Pharmacovigilance.php stores it
            return array('main_heading' => AI_PHARMACOVIGILANCE_HEADINGS[$r['index']], 'index_sort' => $r['index'], 'sub_heading' => $r['sub_heading']);
        }, null),
    );
}

/**
 * Basic pharmacology, pharmacokinetics and pharmacodynamics: the heading as written, or, when blank,
 * the admin's fixed text for the index (the schema keeps the index inside the admin's list, so the
 * pages always show the row).
 */
function ai_import_fixed_heading($heading, array $fixed, $index)
{
    return trim($heading) !== '' ? $heading : $fixed[$index];
}

/** Fixed headings by index, text as the admin back ends (admin/Admin/Drugs/back_end/backend_*.php) store them. */
const AI_BASIC_PHARMACOLOGY_HEADINGS = array('General Details', 'Therapeutic Category', 'Dosage', 'Routes Of Administration');
const AI_PHARMACOKINETICS_HEADINGS = array('Absorption', 'Bio Availability', 'Distribution', 'Plasma Protien Binding',
    'Biotransformation', 'Effect of First Pass Metabolism', 'Localization/Storage', 'Excertion', 'Drug Clearence',
    'Plasma Half Life(t 1/2)');
const AI_PHARMACODYNAMICS_HEADINGS = array('Mechanism of Action', 'Site Therapeutic Action', 'Onset of Action',
    'Dose-Response Relationship', 'Physiological Effects', 'Relative Efficiency and Potency', 'Drug Interactions',
    'Food Interaction', 'Duration of Action', 'Time of Peak Action', 'Frequency of Administration',
    'Factors Modifying the Drug Action', 'Duration of Use');

/** Pharmacovigilance's 10 fixed headings by index (text as admin/Admin/Drugs/back_end/backend_Pharmacovigilance.php stores it). */
const AI_PHARMACOVIGILANCE_HEADINGS = array(
    0 => 'Side Effects',
    1 => 'Other Adverse Drug Reaction(ADR)',
    2 => 'Toxicity / Over dose',
    3 => 'Contraindicated in (Diseases or Symptoms)',
    4 => 'Contraindicated with (Other Medicine)',
    5 => 'Precautions /Warning (in Diseases)',
    6 => 'Precautions /Warning (with Other Medicines)',
    7 => 'Pregnancy Category',
    8 => 'Breast Feeding Category',
    9 => 'Elderly/Pediatric Use',
);

/** Notes contexts that hang off each section table's rows (undo checks nobody else added any). */
function ai_import_section_note_contexts()
{
    $out = array();
    foreach (ai_import_structured_sections() as $section) {
        $out[$section[0]] = array($section[1]);
    }
    $out['drug___part_used'][] = 'PARTS USED NOTES ADDITIONAL';
    return $out;
}

/** Reliability values (efficency_set): indicator => id. */
function ai_import_reliability(mysqli $con)
{
    $out = array();
    foreach ($con->query('SELECT id, efficency_indicator FROM efficency_set')->fetch_all(MYSQLI_ASSOC) as $r) {
        $out[$r['efficency_indicator']] = (int) $r['id'];
    }
    return $out;
}

/** A medical use's Reliability values, without repeats; a traditional-use claim always carries "Traditional use". */
function ai_import_medical_use_reliability(array $mu)
{
    $values = $mu['efficacy'];
    if ($mu['evidence'] === 'traditional-use') {
        $values[] = DRUG_RELIABILITY_TRADITIONAL;
    }
    return array_values(array_unique($values));
}

/**
 * Why a Drug's medical uses cannot be written, if at all: Reliability values the demo does not know,
 * or evidence that disagrees with Reliability (the page shows Reliability, and export reads evidence
 * back from it). An evidence-based claim must say its level (Preclinical / Clinical evidence); which
 * level is not guessed.
 * @return string[] problems; the Drug is invalid when there are any
 */
function ai_import_reliability_problems(array $doc, array $reliability)
{
    $problems = array();
    foreach ($doc['medical_uses'] as $i => $mu) {
        $values = ai_import_medical_use_reliability($mu);
        foreach ($values as $v) {
            if (!isset($reliability[$v])) {
                $problems[] = "medical_uses[$i]: unknown Reliability value \"$v\" (known: " . implode(', ', array_keys($reliability)) . ')';
            }
        }
        if ($mu['evidence'] === 'evidence-based') {
            if (in_array(DRUG_RELIABILITY_TRADITIONAL, $values, true)) {
                $problems[] = "medical_uses[$i]: evidence-based but Reliability says " . DRUG_RELIABILITY_TRADITIONAL;
            } elseif (!array_intersect(DRUG_RELIABILITY_EVIDENCE, $values)) {
                $problems[] = "medical_uses[$i]: evidence-based needs Reliability " . implode(' or ', DRUG_RELIABILITY_EVIDENCE);
            }
        }
    }
    return $problems;
}

/** drug___part id for a part name; a part the demo does not have yet is added (and tracked). */
function ai_import_part_id(mysqli $con, AiImportRecorder $w, $part)
{
    $stmt = $con->prepare('SELECT id FROM drug___part WHERE part = ? LIMIT 1');
    $stmt->bind_param('s', $part);
    $stmt->execute();
    $row = $stmt->get_result()->fetch_row();
    $stmt->close();
    return $row ? (int) $row[0] : $w->insert('drug___part', array('part' => $part));
}

/** Write the structured sections of a new Drug. */
function ai_import_write_structured(mysqli $con, AiImportRecorder $w, $drugId, array $doc, array $reliability)
{
    $partId = function ($part) use ($con, $w) {
        return ai_import_part_id($con, $w, $part);
    };
    foreach (ai_import_structured_sections() as $key => $section) {
        list($table, $context, $columns, $refColumn) = $section;
        foreach ($doc[$key] as $r) {
            $cols = array('single_drug_id' => $drugId) + $columns($r, $partId);
            $extra = $r['sources'];
            if ($refColumn !== null) {
                $cols[$refColumn] = ai_import_ref_value($extra);
                $extra = array_slice($extra, 1);
            }
            $rowId = $w->insert($table, $cols);
            $notes = $r['notes'] ? $r['notes'] : array(ai_import_blank_note());
            if ($refColumn === null && $extra && !$notes[0]['sources']) {
                // no reference column: the row's first source becomes its first note's link (architecture §3)
                $notes[0]['sources'] = array(array_shift($extra));
            }
            foreach ($notes as $i => $note) {
                $w->insert('notes', ai_import_note_columns($note, $table, $rowId, $context, $i === 0 ? $extra : array()));
            }
            if ($key === 'parts_used') {
                foreach ($r['additional_notes'] as $note) {
                    $w->insert('notes', ai_import_note_columns($note, $table, $rowId, 'PARTS USED NOTES ADDITIONAL'));
                }
            }
            if ($key === 'medical_uses') {
                foreach (ai_import_medical_use_reliability($r) as $value) {
                    $w->insert('efficency_set_map', array('ref_id' => $rowId, 'efficency_id' => $reliability[$value],
                        'ref_tableName' => 'drug___medical_uses', 'context' => 'MEDICAL USERS'));
                }
            }
        }
    }
    foreach ($doc['medical_uses_notes'] as $note) {
        // drug-level medical-use narrative: ref_id is the Drug id (section_medical_users.php)
        $w->insert('notes', ai_import_note_columns($note, 'drug___medical_uses', $drugId, 'MEDICAL USES NOTES'));
    }
}

/** Write one new Drug: core row, names, description, structured sections, audit log row. @return int new drug id */
function ai_import_write_new_drug(mysqli $con, AiImportRecorder $w, array $doc, array $reliability)
{
    $drug = $doc['drug'];
    $drugId = $w->insert('drug___single_drug', array(
        'drug_Name' => ai_import_display_name($drug),
        'icon_Image' => AI_IMPORT_PLACEHOLDER,
        'origin' => $drug['origin'],
        'family_Name' => $drug['family'],
        'image_tag' => '',
        'strength' => $drug['strength'],
        'ai_generated' => 1,
    ));
    foreach (ai_import_names($doc) as $n) {
        $w->insert('drug___single_drug_names', array('drug_id' => $drugId, 'language' => $n[0], 'name' => $n[1]));
    }
    foreach ($doc['description'] as $note) {
        $w->insert('notes', ai_import_note_columns($note, 'drug___single_drug', $drugId, 'SINGLE DRUG NOTES'));
    }
    ai_import_write_structured($con, $w, $drugId, $doc, $reliability);
    // audit: same shape as admin/Admin/function_logs.php writes, user ai-importer instead of a login
    $w->insert('logs', array(
        'user_name' => 'ai-importer', 'module' => 'DRUGS', 'section' => 'GENERAL DETAILES', 'action' => 'AI import',
        'table_effected' => 'drug___single_drug', 'id_of_table' => $drugId,
    ));
    return $drugId;
}

/** Which sections and name languages an existing Drug already has (filled ones are never touched). */
function ai_import_existing_content(mysqli $con, $drugId)
{
    $has = array();
    $count = function ($sql) use ($con, $drugId) {
        $stmt = $con->prepare($sql);
        $stmt->bind_param('i', $drugId);
        $stmt->execute();
        $n = (int) $stmt->get_result()->fetch_row()[0];
        $stmt->close();
        return $n > 0;
    };
    $has['description'] = $count("SELECT COUNT(*) FROM notes WHERE ref_tableName = 'drug___single_drug' AND context = 'SINGLE DRUG NOTES' AND ref_id = ?");
    $has['medical_uses_notes'] = $count("SELECT COUNT(*) FROM notes WHERE ref_tableName = 'drug___medical_uses' AND context = 'MEDICAL USES NOTES' AND ref_id = ?");
    foreach (ai_import_structured_sections() as $key => $section) {
        $has[$key] = $count("SELECT COUNT(*) FROM `{$section[0]}` WHERE single_drug_id = ?");
    }
    $languages = array();
    $stmt = $con->prepare('SELECT DISTINCT language FROM drug___single_drug_names WHERE drug_id = ?');
    $stmt->bind_param('i', $drugId);
    $stmt->execute();
    foreach ($stmt->get_result()->fetch_all() as $r) {
        $languages[(int) $r[0]] = true;
    }
    $stmt->close();
    return array($has, $languages);
}

/** The admin's fixed heading texts of each fixed-heading section, by index. */
function ai_import_heading_names()
{
    return array('basic_pharmacology' => AI_BASIC_PHARMACOLOGY_HEADINGS, 'pharmacokinetics' => AI_PHARMACOKINETICS_HEADINGS,
        'pharmacodynamics' => AI_PHARMACODYNAMICS_HEADINGS, 'pharmacovigilance' => AI_PHARMACOVIGILANCE_HEADINGS);
}

/** The heading indexes an existing Drug has rows at in a fixed-heading section (all four tables keep them in index_sort). */
function ai_import_existing_headings(mysqli $con, $drugId, $key)
{
    $table = ai_import_structured_sections()[$key][0];
    $stmt = $con->prepare("SELECT DISTINCT index_sort FROM `$table` WHERE single_drug_id = ?");
    $stmt->bind_param('i', $drugId);
    $stmt->execute();
    $indexes = array_map('intval', array_column($stmt->get_result()->fetch_all(), 0));
    $stmt->close();
    return $indexes;
}

/**
 * What filling an existing Drug would write: only sections it has no rows in, name languages it has
 * no name in, and, in a fixed-heading section it has rows in, rows at headings it has no row at
 * (ticket 17). The Drug row itself (name, family, origin, icon) is never written.
 * @return array [document with every other section emptied, names to write as [language, name], what is filled]
 */
function ai_import_fill_plan(mysqli $con, $drugId, array $doc)
{
    list($has, $languages) = ai_import_existing_content($con, $drugId);
    $filled = array();
    $names = array();
    foreach (ai_import_names($doc) as $n) {
        if ($n[0] !== 1 && !isset($languages[$n[0]])) {
            $names[] = $n;
            $filled["names {$n[0]}"] = true;
        }
    }
    foreach (DRUG_SECTIONS as $key) {
        if ($has[$key] && $doc[$key] && isset(DRUG_HEADING_SECTIONS[$key])) {
            $taken = ai_import_existing_headings($con, $drugId, $key);
            $doc[$key] = array_values(array_filter($doc[$key], function ($row) use ($key, $taken) {
                return !drug_export_heading_taken($key, $row, $taken);
            }));
            if ($doc[$key]) {
                $headingNames = ai_import_heading_names()[$key];
                $headings = array_unique(array_map(function ($row) use ($key, $headingNames) {
                    return $headingNames[drug_export_row_heading($key, $row)];
                }, $doc[$key]));
                $filled["$key: " . implode(', ', $headings)] = true;
            }
        } elseif ($has[$key] || !$doc[$key]) {
            $doc[$key] = array();
        } else {
            $filled[$key] = true;
        }
    }
    return array($doc, $names, array_keys($filled));
}

/** Write a fill plan (ai_import_fill_plan) onto an existing Drug, with one audit log row. */
function ai_import_write_fill(mysqli $con, AiImportRecorder $w, $drugId, array $doc, array $names, array $reliability)
{
    foreach ($names as $n) {
        $w->insert('drug___single_drug_names', array('drug_id' => $drugId, 'language' => $n[0], 'name' => $n[1]));
    }
    foreach ($doc['description'] as $note) {
        $w->insert('notes', ai_import_note_columns($note, 'drug___single_drug', $drugId, 'SINGLE DRUG NOTES'));
    }
    ai_import_write_structured($con, $w, $drugId, $doc, $reliability);
    $w->insert('logs', array(
        'user_name' => 'ai-importer', 'module' => 'DRUGS', 'section' => 'GENERAL DETAILES', 'action' => 'AI fill',
        'table_effected' => 'drug___single_drug', 'id_of_table' => $drugId,
    ));
}

/** An existing Drug's stored name and whether it shows the placeholder image (no icon, or No_Image.png). */
function ai_import_existing_drug(mysqli $con, $drugId)
{
    $stmt = $con->prepare('SELECT drug_Name, icon_Image FROM drug___single_drug WHERE id = ?');
    $stmt->bind_param('i', $drugId);
    $stmt->execute();
    $row = $stmt->get_result()->fetch_assoc();
    $stmt->close();
    $icon = $row ? trim((string) $row['icon_Image']) : '';
    return array(
        'name' => $row ? (string) $row['drug_Name'] : '',
        'placeholder' => $icon === '' || basename(str_replace('\\', '/', $icon)) === 'No_Image.png',
    );
}

/**
 * Import one Drug JSON file in its own transaction. A dry run takes the same path and always rolls back.
 * The document is first cleaned (allowlisted sources only, editor HTML only). A new Drug is
 * written whole; an existing one (same scientific name) is only filled where it is empty.
 * $index is the name index; what this file imported or filled is added to it, so later files in
 * the same run (dry or real) see it.
 * @return array ['file', 'scientific_name', 'display_name', 'drug_id', 'outcome', 'message', 'placeholder']
 */
function ai_import_file(mysqli $con, $batchId, $path, array $schema, array &$index, array $reliability, array $allowlist, $dryRun)
{
    $result = array('file' => basename($path), 'scientific_name' => '', 'display_name' => '',
        'drug_id' => null, 'outcome' => 'invalid', 'message' => '', 'placeholder' => false);

    $doc = json_decode((string) @file_get_contents($path), true);
    if (!is_array($doc)) {
        $result['message'] = 'not readable JSON';
        return $result;
    }
    $errors = drug_schema_validate($doc, $schema);
    if ($errors) {
        $result['message'] = implode('; ', array_slice($errors, 0, 5)) . (count($errors) > 5 ? ' ...' : '');
        return $result;
    }
    $result['scientific_name'] = $doc['drug']['scientific_name'];
    $result['display_name'] = ai_import_display_name($doc['drug']);

    list($doc, $blanked, $coreSupported) = drug_clean_document($doc, $allowlist);
    $messages = $blanked ? array("$blanked claim(s) blanked (no allowlisted source)") : array();

    if (trim($doc['drug']['scientific_name']) === '') {
        $result['outcome'] = 'not-enough-evidence';
        $result['message'] = implode('; ', array_merge(array('no scientific name'), $messages));
        return $result;
    }
    list($identity, $matchId, $message) = ai_import_identity($index, $doc);
    if ($identity !== 'new' && $identity !== 'existing') {
        $result['outcome'] = $identity;
        $result['drug_id'] = $matchId;
        $result['message'] = $message;
        return $result;
    }
    if ($identity === 'new') {
        // spec decision 11: a new Drug needs a scientific name, a family and one researched section
        $missing = array();
        if (!$coreSupported) {
            $missing[] = 'no allowlisted source for the Drug itself (drug.sources)';
        }
        if (trim($doc['drug']['family']) === '') {
            $missing[] = 'no family';
        }
        if (!drug_clean_has_section($doc)) {
            $missing[] = 'no researched section left';
        }
        if ($missing) {
            $result['outcome'] = 'not-enough-evidence';
            $result['message'] = implode('; ', array_merge($missing, $messages));
            return $result;
        }
    }

    $scientificKey = ai_import_normalise_scientific($doc['drug']['scientific_name']);
    if ($identity === 'existing') {
        $existing = ai_import_existing_drug($con, $matchId);
        $result['drug_id'] = $matchId;
        $result['display_name'] = $existing['name'];   // an existing Drug keeps its name
        list($doc, $fillNames, $filled) = ai_import_fill_plan($con, $matchId, $doc);
        if (!$filled) {
            $result['outcome'] = 'skipped-complete';
            $result['message'] = implode('; ', array_merge(array('nothing empty to fill'), $messages));
            $index['this_batch'][$scientificKey] = $result['file'];
            return $result;
        }
        array_unshift($messages, 'filled: ' . implode(', ', $filled));
    }

    // only what will be written is checked: a bad value in a section the Drug already has does not matter
    $problems = ai_import_reliability_problems($doc, $reliability);
    if ($problems) {
        $result['message'] = implode('; ', $problems);
        return $result;
    }

    $w = new AiImportRecorder($con);
    $con->begin_transaction();
    try {
        if ($identity === 'new') {
            $drugId = ai_import_write_new_drug($con, $w, $doc, $reliability);
            $result['outcome'] = 'imported';
            $result['placeholder'] = true;
        } else {
            $drugId = $matchId;
            ai_import_write_fill($con, $w, $drugId, $doc, $fillNames, $reliability);
            $result['outcome'] = 'filled';
            $result['placeholder'] = $existing['placeholder'];
        }
        $w->track($batchId, $drugId);
        if ($dryRun) {
            $con->rollback();
        } else {
            $con->commit();
        }
        $result['drug_id'] = $drugId;
        $result['message'] = implode('; ', $messages);
        $index['this_batch'][$scientificKey] = $result['file'];
        if ($identity === 'new') {
            $primary = true;
            foreach (ai_import_names($doc) as $n) {
                ai_import_index_add($index, $drugId, $n[0], $n[1], $primary && $n[0] === 1);
                $primary = $primary && $n[0] !== 1;
            }
        }
    } catch (Throwable $e) {
        $con->rollback();
        $result['outcome'] = 'failed';
        $result['placeholder'] = false;
        $result['message'] = $e->getMessage();
    }
    return $result;
}

/** Drug JSON files in a folder (not the validator's *.report.json), sorted by name. */
function ai_import_files($dir)
{
    $files = array();
    foreach (glob(rtrim($dir, '/\\') . DIRECTORY_SEPARATOR . '*.json') ?: array() as $f) {
        if (substr($f, -12) !== '.report.json') {
            $files[] = $f;
        }
    }
    sort($files);
    return $files;
}

/** Current AUTO_INCREMENT counters of AI_IMPORT_COUNTED_TABLES. */
function ai_import_counters(mysqli $con)
{
    $con->query('SET SESSION information_schema_stats_expiry = 0');   // MySQL 8 caches these otherwise
    $tables = AI_IMPORT_COUNTED_TABLES;
    $stmt = $con->prepare('SELECT table_name, auto_increment FROM information_schema.tables
                           WHERE table_schema = DATABASE() AND table_name IN (' . implode(',', array_fill(0, count($tables), '?')) . ')');
    $stmt->bind_param(str_repeat('s', count($tables)), ...$tables);
    $stmt->execute();
    $out = array();
    foreach ($stmt->get_result()->fetch_all() as $r) {
        $out[$r[0]] = (int) $r[1];
    }
    $stmt->close();
    return $out;
}

/**
 * Rolled-back inserts still use up AUTO_INCREMENT values; put the counters back so a dry run
 * leaves the database exactly as it was. (InnoDB never sets a counter below MAX(id) + 1.)
 * ALTER TABLE commits implicitly, so this must only run with no transaction open.
 */
function ai_import_restore_counters(mysqli $con, array $counters)
{
    foreach ($counters as $table => $next) {
        if (in_array($table, AI_IMPORT_COUNTED_TABLES, true)) {
            $con->query("ALTER TABLE `$table` AUTO_INCREMENT = " . (int) $next);
        }
    }
}

/**
 * Import every Drug JSON file in $dir as one batch.
 * A dry run writes no batch, rolls every Drug back and restores the AUTO_INCREMENT counters.
 * @return array ['batch_id' => int (0 for a dry run), 'drugs' => list of ai_import_file() results]
 */
function ai_import_run(mysqli $con, $dir, $dryRun)
{
    $schema = drug_schema_load();
    $batchId = 0;
    $counters = $dryRun ? ai_import_counters($con) : array();
    if (!$dryRun) {
        $stmt = $con->prepare('INSERT INTO ai_import_batch (started_at, source_dir) VALUES (NOW(), ?)');
        $stmt->bind_param('s', $dir);
        $stmt->execute();
        $batchId = (int) $stmt->insert_id;
        $stmt->close();
    }

    $index = ai_import_name_index($con);
    $reliability = ai_import_reliability($con);
    $allowlist = drug_clean_allowlist_load();
    $drugs = array();
    try {
        foreach (ai_import_files($dir) as $path) {
            $r = ai_import_file($con, $batchId, $path, $schema, $index, $reliability, $allowlist, $dryRun);
            if (!$dryRun) {
                $log = $con->prepare('INSERT INTO ai_import_drug (batch_id, file, scientific_name, drug_id, outcome, message) VALUES (?, ?, ?, ?, ?, ?)');
                $log->bind_param('ississ', $batchId, $r['file'], $r['scientific_name'], $r['drug_id'], $r['outcome'], $r['message']);
                $log->execute();
                $log->close();
            }
            $drugs[] = $r;
        }
    } finally {
        if ($dryRun) {
            ai_import_restore_counters($con, $counters);
        }
    }
    return array('batch_id' => $batchId, 'drugs' => $drugs);
}

/**
 * The rows a batch inserted that an undo removes: all of them, or one Drug's ($drugId), leaving
 * out Drugs a per-Drug undo already removed. Newest first.
 * @return array list of ['table_name', 'row_id']
 */
function ai_import_rows_to_undo(mysqli $con, $batchId, $drugId = null)
{
    $stmt = $con->prepare('SELECT r.table_name, r.row_id FROM ai_import_row r
        WHERE r.batch_id = ? AND (? = 0 OR r.drug_id = ?)
          AND NOT EXISTS (SELECT 1 FROM ai_import_drug d WHERE d.batch_id = r.batch_id AND d.drug_id = r.drug_id AND d.undone_at IS NOT NULL)
        ORDER BY r.id DESC');
    $only = (int) $drugId;
    $stmt->bind_param('iii', $batchId, $only, $only);
    $stmt->execute();
    $rows = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    $stmt->close();
    return $rows;
}

/**
 * Rows that hang off what an undo removes (the Drugs, their section rows, new parts) but are not
 * removed by it: added by an admin, another batch or, for a per-Drug undo ($drugId), another Drug
 * of the same batch (e.g. a part this Drug added that another Drug uses). Undo would orphan them,
 * so it refuses.
 * @return string[] "Drug 26: 1 row(s) in drug___single_drug_names"
 */
function ai_import_foreign_rows(mysqli $con, $batchId, $drugId = null)
{
    $tracked = array();
    foreach (ai_import_rows_to_undo($con, $batchId, $drugId) as $r) {
        $tracked[$r['table_name']][] = (int) $r['row_id'];
    }
    $only = (int) $drugId;
    $ids = function ($table) use ($tracked) {
        return isset($tracked[$table]) ? $tracked[$table] : array();
    };

    // [what owns the rows, table to count in, SELECT id ... with one ? for the owner's id, owner id]
    $checks = array();
    foreach ($ids('drug___single_drug') as $ownedDrugId) {
        $owner = "Drug $ownedDrugId";
        $checks[] = array($owner, 'drug___single_drug_names', 'SELECT id FROM drug___single_drug_names WHERE drug_id = ?', $ownedDrugId);
        $checks[] = array($owner, 'notes', "SELECT id FROM notes WHERE ref_tableName = 'drug___single_drug' AND ref_id = ?", $ownedDrugId);
        $checks[] = array($owner, 'notes', "SELECT id FROM notes WHERE ref_tableName = 'drug___medical_uses' AND context = 'MEDICAL USES NOTES' AND ref_id = ?", $ownedDrugId);
        $checks[] = array($owner, 'logs', "SELECT id FROM logs WHERE table_effected = 'drug___single_drug' AND id_of_table = ?", $ownedDrugId);
        foreach (AI_DRUG_SECTION_TABLES as $table) {
            $checks[] = array($owner, $table, "SELECT id FROM `$table` WHERE single_drug_id = ?", $ownedDrugId);
        }
    }
    foreach (ai_import_section_note_contexts() as $table => $contexts) {
        $in = "'" . implode("', '", $contexts) . "'";   // constants, no user input
        foreach ($ids($table) as $rowId) {
            $checks[] = array("$table row $rowId", 'notes', "SELECT id FROM notes WHERE ref_tableName = '$table' AND context IN ($in) AND ref_id = ?", $rowId);
        }
    }
    foreach ($ids('drug___medical_uses') as $rowId) {
        $checks[] = array("drug___medical_uses row $rowId", 'efficency_set_map',
            "SELECT id FROM efficency_set_map WHERE ref_tableName = 'drug___medical_uses' AND ref_id = ?", $rowId);
    }
    foreach ($ids('drug___part') as $partId) {
        foreach (array('drug___part_used', 'drug___medical_uses') as $table) {
            $checks[] = array("part $partId", $table, "SELECT id FROM `$table` WHERE part_used_id = ?", $partId);
        }
    }

    $found = array();
    foreach ($checks as $c) {
        list($owner, $table, $sql, $ownerId) = $c;
        $stmt = $con->prepare("SELECT COUNT(*) FROM ($sql) t
            WHERE NOT EXISTS (SELECT 1 FROM ai_import_row r WHERE r.batch_id = ? AND r.table_name = ? AND r.row_id = t.id
                              AND (? = 0 OR r.drug_id = ?))");
        $stmt->bind_param('iisii', $ownerId, $batchId, $table, $only, $only);
        $stmt->execute();
        $count = (int) $stmt->get_result()->fetch_row()[0];
        $stmt->close();
        if ($count > 0) {
            $found[] = "$owner: $count row(s) in $table";
        }
    }
    return $found;
}

/**
 * Delete every row a batch inserted (newest first) in one transaction, then mark the batch undone.
 * With $drugId, only the rows that batch inserted for that Drug, then mark that Drug undone (the
 * batch too once all its written Drugs are). Refuses if anyone else has added rows to what it removes.
 * @return int rows deleted
 */
function ai_import_undo(mysqli $con, $batchId, $drugId = null)
{
    $stmt = $con->prepare('SELECT undone_at FROM ai_import_batch WHERE id = ?');
    $stmt->bind_param('i', $batchId);
    $stmt->execute();
    $batch = $stmt->get_result()->fetch_assoc();
    $stmt->close();
    if (!$batch) {
        throw new RuntimeException("no batch $batchId");
    }
    if ($batch['undone_at'] !== null) {
        throw new RuntimeException("batch $batchId was already undone at {$batch['undone_at']}");
    }
    $what = $drugId === null ? "batch $batchId" : "Drug $drugId of batch $batchId";
    if ($drugId !== null) {
        $stmt = $con->prepare('SELECT undone_at FROM ai_import_drug WHERE batch_id = ? AND drug_id = ? AND outcome IN (' . AI_IMPORT_WRITTEN_OUTCOMES . ')');
        $stmt->bind_param('ii', $batchId, $drugId);
        $stmt->execute();
        $drug = $stmt->get_result()->fetch_assoc();
        $stmt->close();
        if (!$drug) {
            throw new RuntimeException("batch $batchId did not import or fill Drug $drugId");
        }
        if ($drug['undone_at'] !== null) {
            throw new RuntimeException("$what was already undone at {$drug['undone_at']}");
        }
    }

    $con->begin_transaction();
    try {
        $foreign = ai_import_foreign_rows($con, $batchId, $drugId);
        if ($foreign) {
            throw new RuntimeException("not undoing $what: rows it did not add hang off what it would remove (an admin, another batch"
                . ($drugId === null ? '' : ' or another Drug of this batch') . ' added them). Remove or keep them deliberately first:'
                . "\n  " . implode("\n  ", $foreign));
        }
        $rows = ai_import_rows_to_undo($con, $batchId, $drugId);
        $deleted = 0;
        foreach ($rows as $r) {
            if (!in_array($r['table_name'], AI_IMPORT_TABLES, true)) {
                throw new RuntimeException("batch $batchId lists unexpected table {$r['table_name']}");
            }
            $del = $con->prepare("DELETE FROM `{$r['table_name']}` WHERE id = ?");
            $del->bind_param('i', $r['row_id']);
            $del->execute();
            $deleted += $del->affected_rows;
            $del->close();
        }
        $only = (int) $drugId;
        $stmt = $con->prepare('UPDATE ai_import_drug SET undone_at = NOW() WHERE batch_id = ? AND undone_at IS NULL AND (? = 0 OR drug_id = ?)');
        $stmt->bind_param('iii', $batchId, $only, $only);
        $stmt->execute();
        $stmt->close();
        // the batch is undone once none of the Drugs it wrote is left
        $stmt = $con->prepare('UPDATE ai_import_batch SET undone_at = NOW() WHERE id = ? AND NOT EXISTS (SELECT 1 FROM ai_import_drug
            WHERE batch_id = ? AND outcome IN (' . AI_IMPORT_WRITTEN_OUTCOMES . ') AND undone_at IS NULL)');
        $stmt->bind_param('ii', $batchId, $batchId);
        $stmt->execute();
        $stmt->close();
        $con->commit();
        return $deleted;
    } catch (Throwable $e) {
        $con->rollback();
        throw $e;
    }
}
