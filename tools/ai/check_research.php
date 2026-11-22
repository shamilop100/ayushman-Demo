<?php
/*
 * Gate for one research (or validated) Drug JSON file, before it goes further in the pipeline.
 * No database, no web: reads the file, ai_research/schema/drug.schema.json, ai_research/sources.json
 * and the demo state report (ai_research/examples/demo_drugs_state.json, written by export_drugs.php).
 *
 * Errors (exit 1):
 *  - not JSON, or not valid against the schema;
 *  - file name is not the scientific-name slug (e.g. vitex-negundo.json);
 *  - a source that does not count (not https on an allowlisted domain, ...) or a claim with none:
 *    the research brief requires every non-blank claim to cite an allowlisted source;
 *  - dosage, pharmacovigilance or legal status cited from fewer than two independent publications
 *    (ticket 17; the validator then checks that the two actually agree); a dose citing a volume of
 *    the pharmacopoeia library (ticket 15), or a legal status cited from the own page of the
 *    authority it names (IUCN, CITES), may stand on that one source; a legal status of
 *    "not listed" (an absence cannot be cited);
 *  - for a Drug the demo already has: a section or name language that is already filled there;
 *  - a research target (DRUG_RESEARCH_TARGETS) left empty without a `searched` line (ticket 13):
 *    for an existing Drug only the targets empty in the demo;
 *  - a name with letters outside its language's scripts (e.g. Tamil script as a Hindi name), or
 *    cited from a site that is not one of the allowlist's name_sources (ticket 14).
 * Warnings (exit 0): a new Drug the importer would list as not-enough-evidence. Blank is never an
 * error, as long as an empty research target says what was searched.
 * --reject: on failure, rename the file to <file>.rejected (the workflow uses it on validated files,
 * so a resumed batch never takes a failing file as done).
 *
 *   tools\php\php.exe tools\ai\check_research.php ai_research\out\research\vitex-negundo.json [--state <file>] [--library <index.json>]
 */
if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit("CLI only.\n");
}
require_once __DIR__ . '/lib/drug_validation.php';   // two-site rule; loads import, schema, clean and export libs

$usage = "Usage: tools\\php\\php.exe tools\\ai\\check_research.php <file.json> [--state <demo_drugs_state.json>] [--library <index.json>] [--reject]\n";
$args = array_slice($argv, 1);
$file = null;
$reject = false;
$statePath = dirname(__DIR__, 2) . '/ai_research/examples/demo_drugs_state.json';
$libraryPath = null;
for ($i = 0; $i < count($args); $i++) {
    if ($args[$i] === '--state' && isset($args[$i + 1]) && substr($args[$i + 1], 0, 2) !== '--') {
        $statePath = $args[++$i];
    } elseif ($args[$i] === '--library' && isset($args[$i + 1]) && substr($args[$i + 1], 0, 2) !== '--') {
        $libraryPath = $args[++$i];
    } elseif ($args[$i] === '--reject') {
        $reject = true;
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

$errors = array();
$warnings = array();
$finish = function () use (&$errors, &$warnings, $file, $reject) {
    foreach ($errors as $e) {
        echo "ERROR: $e\n";
    }
    foreach ($warnings as $w) {
        echo "WARNING: $w\n";
    }
    if ($errors) {
        echo 'FAIL: ' . basename($file) . ': ' . count($errors) . " error(s)\n";
        if ($reject && is_file($file)) {
            // moved aside, so a resumed batch does not take a failing file as done
            echo rename($file, "$file.rejected") ? "Moved to $file.rejected\n" : "Could not move $file aside\n";
        }
        exit(1);
    }
    echo 'OK: ' . basename($file) . "\n";
    exit(0);
};

$doc = json_decode((string) @file_get_contents($file), true);
if (!is_array($doc)) {
    $errors[] = 'not readable JSON';
    $finish();
}
foreach (drug_schema_validate($doc, drug_schema_load()) as $e) {
    $errors[] = "schema: $e";
}
if ($errors) {
    $finish();
}

$key = ai_import_normalise_scientific($doc['drug']['scientific_name']);
if ($key === '') {
    $warnings[] = 'no scientific name: the importer will list this as not-enough-evidence';
} else {
    $expected = str_replace(' ', '-', $key) . '.json';
    if (basename($file) !== $expected) {
        $errors[] = "file name should be $expected (the scientific-name slug)";
    }
}

try {
    $library = drug_library_load($libraryPath);
} catch (RuntimeException $e) {
    $errors[] = $e->getMessage();
    $finish();
}
$allowlist = drug_clean_allowlist_load(null, $library);
list($clean, $blanked, $coreSupported) = drug_clean_document($doc, $allowlist, $log);
foreach ($log as $line) {
    $errors[] = $line;
}
foreach (drug_research_off_list_name_sources($doc['names'], $allowlist) as list($path, $url)) {
    $errors[] = "$path: source $url is not a name source (" . implode(', ', $allowlist['name_sources']) . ')';
}

foreach (drug_research_wrong_script_names($doc['names']) as list($path, $lang, $value)) {
    $errors[] = "$path: \"$value\" is not a " . DRUG_VALIDATION_LANGUAGES[$lang] . ' name in its script ('
        . implode(' or ', DRUG_RESEARCH_NAME_SCRIPTS[$lang]) . '; Latin = a transliteration the source labels with that language)';
}

$doseLibrary = drug_library_for_drug($library, $doc['drug']['scientific_name']);
// ticket 17: dosage, pharmacovigilance and legal status need two independent publications
// (a dose counts only the medical use's or dosage form's own sources; see drug_validation_publication_sources)
foreach (DRUG_VALIDATION_TWO_PUBLICATION_SECTIONS as $section) {
    foreach ($doc[$section] as $i => $row) {
        if (!drug_validation_needs_two_publications($section, $row, $doseLibrary)
            || drug_validation_publication_count(drug_validation_publication_sources($section, $row)) >= 2) {
            continue;
        }
        $what = isset($row['dosage']) ? "{$section}[$i] gives a dosage" : "{$section}[$i]";
        $errors[] = "$what but cites fewer than two independent publications: add a second source or leave it blank";
    }
}
// ticket 17: a legal status is a positive statement of an authority; an absence cannot be cited
foreach ($doc['legal_status'] as $i => $row) {
    if (preg_match('/^\s*(not\s+(yet\s+)?(listed|evaluated|assessed|included)|unlisted)\b/i', $row['legal_status'])) {
        $errors[] = "legal_status[$i]: \"{$row['legal_status']}\" is not a status an authority states (an absence cannot be cited): leave it out";
    }
}

// a Drug the demo already has: only its empty sections and name languages may be researched
$state = json_decode((string) @file_get_contents($statePath), true);
if (!is_array($state) || !isset($state['drugs'])) {
    $errors[] = "cannot read the demo state report $statePath (run tools\\php\\php.exe tools\\ai\\export_drugs.php)";
    $finish();
}
$existing = null;
foreach ($state['drugs'] as $d) {
    if ($key !== '' && ai_import_normalise_scientific($d['scientific_name']) === $key) {
        $existing = $d;
        break;
    }
}
// ticket 13: an empty research target must say what was searched (an existing Drug: only targets empty in the demo)
$emptyInDemo = $existing === null ? null : array_keys(array_filter($existing['sections'], function ($s) { return $s === 'empty'; }));
foreach (drug_research_unexplained_targets($doc, $emptyInDemo) as $section) {
    $errors[] = "$section is empty with no `searched` line: research it (brief: Research targets), "
        . 'or add {"section": "' . $section . '", "note": "<what you searched and why nothing qualified>"} to searched';
}

if ($existing !== null) {
    $who = "Drug {$existing['id']} {$existing['drug_name']}";
    $filledHeadings = isset($existing['filled_headings']) ? $existing['filled_headings'] : array();
    foreach ($existing['sections'] as $section => $status) {
        if ($status !== 'filled' || empty($doc[$section])) {
            continue;
        }
        if (isset(DRUG_HEADING_SECTIONS[$section], $filledHeadings[$section])) {
            // a fixed-heading section is filled per heading: rows at headings the Drug has no row at are allowed
            foreach ($doc[$section] as $i => $row) {
                if (drug_export_heading_taken($section, $row, $filledHeadings[$section])) {
                    $errors[] = "{$section}[$i]: heading " . drug_export_row_heading($section, $row)
                        . " is already filled in the demo ($who): leave it out, it is not researched";
                }
            }
            continue;
        }
        $errors[] = "$section is already filled in the demo ($who): leave it empty, it is not researched";
    }
    foreach ($existing['names'] as $lang => $status) {
        // language 1 is the scientific name: it lives in drug.scientific_name, not in names
        if ((string) $lang !== '1' && $status === 'filled' && !empty($doc['names'][(string) $lang])) {
            $errors[] = "names.$lang is already filled in the demo ($who): leave it empty, it is not researched";
        }
    }
} else {
    $missing = array();
    if (!$coreSupported) {
        $missing[] = 'no allowlisted source in drug.sources';
    }
    if (trim($doc['drug']['family']) === '') {
        $missing[] = 'no family';
    }
    if (!drug_clean_has_section($clean)) {
        $missing[] = 'no researched section';
    }
    if ($missing) {
        $warnings[] = 'new Drug with ' . implode(', ', $missing) . ': the importer will list it as not-enough-evidence';
    }
}
$finish();
