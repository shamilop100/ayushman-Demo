<?php
/*
 * Validation step of the AI research pipeline (spec decision 3, ticket 07).
 *  - drug_validation_claims(): every claim of a research file with its sources: what the
 *    validator agent judges, one verdict per (claim, source).
 *  - drug_validation_apply(): applies those verdicts. It can only remove: a source counts only
 *    if it is supported AND on the allowlist; a claim left without one is blanked; dosage,
 *    pharmacovigilance and legal status need two different counting sites. A source without a
 *    verdict counts as unsupported.
 */
require_once __DIR__ . '/drug_clean.php';
require_once __DIR__ . '/drug_import.php';   // AI_PHARMACOVIGILANCE_HEADINGS
require_once __DIR__ . '/drug_research.php';  // research targets
require_once __DIR__ . '/drug_library.php';   // pharmacopoeia library

const DRUG_VALIDATION_VERDICTS = array('supported', 'unsupported', 'unreachable');

const DRUG_VALIDATION_LANGUAGES = array('0' => 'Common (English)', '2' => 'Sanskrit', '3' => 'Hindi', '4' => 'Urdu', '5' => 'Tamil', '6' => 'Malayalam');

/** How a verdict names a source: its url, or for a source without one (a book), its label. */
function drug_validation_source_key(array $source)
{
    return $source['url'] !== '' ? $source['url'] : $source['label'];
}

/** Legal-status authorities whose own page states the status (ticket 17): authority => its site. */
const DRUG_VALIDATION_LEGAL_AUTHORITIES = array('IUCN' => 'iucnredlist.org', 'CITES' => 'cites.org');

/** Sections whose rows are a heading only: their content is in the notes, so a row goes when all its notes do. */
const DRUG_VALIDATION_NOTE_CONTENT_SECTIONS = array('experimental_pharmacology', 'basic_pharmacology', 'clinical_pharmacology',
    'pharmacokinetics', 'pharmacodynamics', 'pharmacovigilance');

/** Sections whose claims need two independent publications (spec decision 3, ticket 17). */
const DRUG_VALIDATION_TWO_PUBLICATION_SECTIONS = array('pharmacovigilance', 'legal_status', 'medical_uses', 'dosage_forms');

/**
 * Does this row's claim need two independent publications (dosage, pharmacovigilance, legal status)?
 * Pharmacovigilance always does. A legal status cited from the own page of the authority it names
 * (IUCN Red List, CITES) may stand on it, and so may a dose whose own sources include a library
 * volume holding this Drug's monograph (ticket 15).
 * @param array $doseLibrary the volumes that hold this Drug's monograph (drug_library_for_drug)
 */
function drug_validation_needs_two_publications($key, array $row, array $doseLibrary = null)
{
    if ($key === 'pharmacovigilance') {
        return true;
    }
    if ($key === 'legal_status') {
        $site = isset(DRUG_VALIDATION_LEGAL_AUTHORITIES[$row['authority']]) ? DRUG_VALIDATION_LEGAL_AUTHORITIES[$row['authority']] : null;
        foreach ($site !== null ? drug_validation_publication_sources($key, $row) : array() as $s) {
            if (drug_clean_url_on($s['url'], $site)) {
                return false;
            }
        }
        return true;
    }
    if (($key !== 'medical_uses' && $key !== 'dosage_forms') || trim($row['dosage']) === '') {
        return false;
    }
    foreach ($doseLibrary ? $row['sources'] : array() as $s) {
        if (drug_library_volume_of($s, $doseLibrary) !== null) {
            return false;
        }
    }
    return true;
}

/**
 * The sources that count towards a row's two publications. A dose is a field of the row, so only
 * the row's own sources count (its notes are judged on their own text). Pharmacovigilance and legal
 * status are stated in the row and its notes, so both count.
 */
function drug_validation_publication_sources($key, array $row)
{
    $sources = $row['sources'];
    if ($key === 'pharmacovigilance' || $key === 'legal_status') {
        foreach ($row['notes'] as $note) {
            $sources = array_merge($sources, $note['sources']);
        }
    }
    return $sources;
}

/**
 * Number of different publications among sources (drug_clean_publication).
 * @param array $pmids url => PubMed id, as the validator recorded it
 */
function drug_validation_publication_count(array $sources, array $pmids = array())
{
    $keys = array_unique(array_map(function ($s) use ($pmids) {
        return drug_clean_publication($s, $pmids);
    }, $sources));
    $articles = array('pmid' => 0, 'pmc' => 0);
    $other = 0;
    foreach ($keys as $k) {
        if (strpos($k, 'pmid: ') === 0) {
            $articles['pmid']++;
        } elseif (strpos($k, 'pmc: ') === 0) {
            $articles['pmc']++;
        } else {
            $other++;
        }
    }
    // a PMC article with an unknown PubMed id may be any of the PubMed articles: count the fewest possible
    return $other + max($articles['pmid'], $articles['pmc']);
}

/** A section row's own fields as "field: value" text (not notes, sources or evidence). */
function drug_validation_row_text($key, array $row)
{
    $parts = array();
    if ($key === 'pharmacovigilance') {
        $parts[] = 'heading: ' . AI_PHARMACOVIGILANCE_HEADINGS[$row['index']];
    }
    foreach ($row as $field => $value) {
        if (in_array($field, array('evidence', 'sources', 'notes', 'additional_notes', 'index'), true)) {
            continue;
        }
        if (is_array($value)) {
            $value = implode(', ', $value);
        }
        if ($value !== '' && $value !== null) {
            $parts[] = "$field: " . trim(strip_tags((string) $value));
        }
    }
    return "$key: " . implode('; ', $parts);
}

/** A note as plain text: "Heading: text". */
function drug_validation_note_text(array $note)
{
    return trim(($note['heading'] !== '' ? $note['heading'] . ': ' : '') . html_entity_decode(strip_tags($note['html']), ENT_QUOTES, 'UTF-8'));
}

/**
 * Every claim of a Drug JSON document, in document order:
 * [path, text (what it says), evidence, needs_two_publications, sources].
 * Paths: drug, drug.family, names.2[0], description[1], natural_content[3], natural_content[3].notes[0], ...
 */
function drug_validation_claims(array $doc, array $library = null)
{
    $doseLibrary = drug_library_for_drug($library ?: drug_library_empty(), $doc['drug']['scientific_name']);
    $claims = array();
    $add = function ($path, $text, $evidence, $twoSources, array $sources) use (&$claims) {
        $claims[] = array('path' => $path, 'text' => $text, 'evidence' => $evidence,
            'needs_two_publications' => $twoSources, 'sources' => $sources);
    };
    $d = $doc['drug'];
    // the Drug's own fields are two claims on the same sources: a page often states the name but not the family
    $add('drug', "scientific name: {$d['scientific_name']}; common name: {$d['common_name']}; synonyms: "
        . implode(', ', $d['synonyms']) . "; origin: {$d['origin']}", '', false, $d['sources']);
    if (trim($d['family']) !== '') {
        $genus = strtok($d['scientific_name'], ' ');
        $add('drug.family', "family of {$d['scientific_name']} (the family of its genus $genus): {$d['family']}", '', false, $d['sources']);
    }
    foreach ($doc['names'] as $lang => $names) {
        foreach ($names as $i => $n) {
            $add("names.{$lang}[{$i}]", DRUG_VALIDATION_LANGUAGES[(string) $lang] . " name of {$d['scientific_name']}: {$n['value']}", '', false, $n['sources']);
        }
    }
    foreach (DRUG_SECTIONS as $key) {
        foreach ($doc[$key] as $r => $row) {
            if (in_array($key, DRUG_NOTE_SECTIONS, true)) {
                $add("{$key}[$r]", "$key: " . drug_validation_note_text($row), $row['evidence'], false, $row['sources']);
                continue;
            }
            $twoPublications = drug_validation_needs_two_publications($key, $row, $doseLibrary);
            $add("{$key}[$r]", drug_validation_row_text($key, $row), $row['evidence'], $twoPublications, $row['sources']);
            foreach (array('notes', 'additional_notes') as $notesKey) {
                foreach (isset($row[$notesKey]) ? $row[$notesKey] : array() as $i => $note) {
                    $add("{$key}[$r].{$notesKey}[$i]", drug_validation_note_text($note),
                        $note['evidence'] !== '' ? $note['evidence'] : $row['evidence'], $twoPublications, $note['sources']);
                }
            }
        }
    }
    return $claims;
}

/**
 * Apply verdicts to a research document.
 * @param array $verdicts list of ['path', 'source' (url, or label for a book), 'verdict', 'reason']
 * @param array $library the pharmacopoeia library (drug_library_load); its volumes make a one-source dose count
 * @return array [validated document, report]
 */
function drug_validation_apply(array $doc, array $verdicts, array $allowlist, array $library = null)
{
    $library = $library ?: drug_library_empty();
    $doseLibrary = drug_library_for_drug($library, $doc['drug']['scientific_name']);
    $researchedTargets = array_filter(DRUG_RESEARCH_TARGETS, function ($key) use ($doc) {
        return (bool) $doc[$key];
    });
    $claims = drug_validation_claims($doc, $library);
    $cited = array();
    foreach ($claims as $c) {
        foreach ($c['sources'] as $s) {
            $cited[$c['path']][drug_validation_source_key($s)] = true;
        }
    }
    $judged = array();
    $ignored = array();
    $pmids = array();
    foreach ($verdicts as $v) {
        $path = isset($v['path']) ? (string) $v['path'] : '';
        $source = isset($v['source']) ? (string) $v['source'] : '';
        if (!isset($cited[$path][$source])) {
            // a verdict can only judge a source the research file cites for that claim
            $ignored[($path !== '' ? $path : '(no path)') . " @ $source"] = true;
            continue;
        }
        $valid = isset($v['verdict']) && in_array($v['verdict'], DRUG_VALIDATION_VERDICTS, true);
        $pmid = isset($v['pmid']) ? drug_clean_pmid($v['pmid']) : null;
        if ($pmid !== null) {
            // the article this url is, as the validator found it; a url given two different ids is unknown
            $pmids[$source] = isset($pmids[$source]) && $pmids[$source] !== $pmid ? '' : $pmid;
        }
        $judged[$path][$source] = array(
            'verdict' => $valid ? $v['verdict'] : 'unsupported',
            'reason' => $valid ? (isset($v['reason']) ? (string) $v['reason'] : '')
                : 'invalid verdict ' . json_encode(isset($v['verdict']) ? $v['verdict'] : null),
        );
    }

    // per claim: each source's verdict; a source counts only if supported and on the allowlist
    $report = array();
    $counts = array();
    foreach ($claims as $c) {
        $entry = array('path' => $c['path'], 'text' => $c['text'], 'outcome' => 'kept', 'reason' => '', 'sources' => array());
        $forNames = $c['path'] === 'drug' || $c['path'] === 'drug.family' ? 'taxonomy' : (strpos($c['path'], 'names.') === 0 ? 'names' : false);
        foreach ($c['sources'] as $s) {
            $k = drug_validation_source_key($s);
            $j = isset($judged[$c['path']][$k]) ? $judged[$c['path']][$k] : array('verdict' => 'unsupported', 'reason' => 'no verdict');
            $entry['sources'][] = array('source' => $k, 'verdict' => $j['verdict'], 'reason' => $j['reason']);
            $counts[$c['path']][$k] = $j['verdict'] === 'supported' && drug_clean_source_counts($s, $c['evidence'], $allowlist, $forNames);
        }
        $report[$c['path']] = $entry;
    }
    $filter = function (array $sources, $path) use ($counts) {
        return array_values(array_filter($sources, function ($s) use ($counts, $path) {
            return !empty($counts[$path][drug_validation_source_key($s)]);
        }));
    };

    // the Drug: its sources must support the name; the family additionally needs one of its own
    $nameSources = $filter($doc['drug']['sources'], 'drug');
    $familySources = isset($report['drug.family']) ? $filter($doc['drug']['sources'], 'drug.family') : array();
    if (isset($report['drug.family']) && (!$nameSources || !$familySources)) {
        $doc['drug']['family'] = '';
        $report['drug.family']['outcome'] = 'blanked';
        $report['drug.family']['reason'] = $nameSources ? 'no supported source: family left blank'
            : 'no supported source for the Drug itself: family left blank';
    }
    $doc['drug']['sources'] = $nameSources ? array_values(array_filter($doc['drug']['sources'], function ($s) use ($counts) {
        $k = drug_validation_source_key($s);
        return !empty($counts['drug'][$k]) || !empty($counts['drug.family'][$k]);
    })) : array();

    foreach ($doc['names'] as $lang => $names) {
        foreach ($names as $i => $n) {
            $doc['names'][$lang][$i]['sources'] = $filter($n['sources'], "names.{$lang}[{$i}]");
        }
    }
    foreach (DRUG_SECTIONS as $key) {
        foreach ($doc[$key] as $r => $row) {
            $doc[$key][$r]['sources'] = $filter($row['sources'], "{$key}[$r]");
            $notes = 0;
            $rejected = 0;
            foreach (array('notes', 'additional_notes') as $notesKey) {
                foreach (isset($row[$notesKey]) ? $row[$notesKey] : array() as $i => $note) {
                    $path = "{$key}[$r].{$notesKey}[$i]";
                    $doc[$key][$r][$notesKey][$i]['sources'] = $filter($note['sources'], $path);
                    $notes++;
                    if ($note['sources'] && !$doc[$key][$r][$notesKey][$i]['sources']) {
                        // the note cited sources and none supports it (e.g. its text contradicts the paper):
                        // its text goes, even if the row's own source would otherwise cover it
                        $doc[$key][$r][$notesKey][$i]['heading'] = '';
                        $doc[$key][$r][$notesKey][$i]['html'] = '';
                        $report[$path]['outcome'] = 'blanked';
                        $report[$path]['reason'] = 'no supported source: its own sources were judged unsupported or unreachable';
                        $rejected++;
                    }
                }
            }
            if ($notes > 0 && $rejected === $notes && in_array($key, DRUG_VALIDATION_NOTE_CONTENT_SECTIONS, true)) {
                $doc[$key][$r]['sources'] = array();   // a row whose content is its notes goes with them
            }
        }
    }

    // two independent counting publications for dosage, pharmacovigilance and legal status (the same
    // article cited twice is one: the validator records its PubMed id); a claim with no counting
    // source at all is left to the blanking below, which gives the real reason
    $onePublicationReason = 'only one publication supports it; two independent publications are needed';
    foreach (DRUG_VALIDATION_TWO_PUBLICATION_SECTIONS as $key) {
        foreach ($doc[$key] as $r => $row) {
            if (!drug_validation_needs_two_publications($key, $row, $doseLibrary)
                || drug_validation_publication_count(drug_validation_publication_sources($key, $row), $pmids) !== 1) {
                continue;
            }
            if ($key === 'medical_uses' || $key === 'dosage_forms') {
                $doc[$key][$r]['dosage'] = '';
                $report["{$key}[$r]"]['reason'] = "dosage blanked: $onePublicationReason";
            } else {
                $doc[$key][$r]['sources'] = array();
                foreach ($row['notes'] as $i => $note) {
                    $doc[$key][$r]['notes'][$i]['sources'] = array();
                }
                $report["{$key}[$r]"]['reason'] = $onePublicationReason;
            }
        }
    }

    // blank what is left without a counting source (same rules as the importer)
    list($validated, , $coreSupported) = drug_clean_document($doc, $allowlist, $log);
    foreach ($log as $line) {
        if (!preg_match('/^(\S+): blanked/', $line, $m)) {
            continue;
        }
        foreach ($report as $path => $entry) {
            if ($path === $m[1] || strpos($path, $m[1] . '.') === 0) {
                $report[$path]['outcome'] = 'blanked';
                if ($report[$path]['reason'] === '' || strpos($report[$path]['reason'], 'dosage blanked') === 0) {
                    $report[$path]['reason'] = 'no supported source';
                }
            }
        }
    }
    if (!$coreSupported) {
        $report['drug']['outcome'] = 'blanked';
        $report['drug']['reason'] = 'no supported source: a new Drug will be not-enough-evidence';
    }
    // a research target the validation emptied: say so, so the file still explains every empty target
    foreach ($researchedTargets as $key) {
        if (!$validated[$key]) {
            $validated['searched'] = isset($validated['searched']) ? $validated['searched'] : array();
            $validated['searched'][] = array('section' => $key,
                'note' => 'Researched, but all rows were blanked by validation (no supported source); see the report.');
        }
    }

    $summary = array('claims' => count($report), 'kept' => 0, 'blanked' => 0, 'supported' => 0, 'unsupported' => 0, 'unreachable' => 0);
    foreach ($report as $entry) {
        $summary[$entry['outcome']]++;
        foreach ($entry['sources'] as $s) {
            $summary[$s['verdict']]++;
        }
    }
    return array($validated, array(
        'summary' => $summary,
        'claims' => array_values($report),
        'ignored_verdicts' => array_keys($ignored),
    ));
}
