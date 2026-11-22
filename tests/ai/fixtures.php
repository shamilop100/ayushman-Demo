<?php
/*
 * Shared fixtures for tests/ai: Drug JSON documents built from the real Manjista example.
 */
require_once __DIR__ . '/../../tools/ai/lib/drug_export.php';     // DRUG_SECTIONS
require_once __DIR__ . '/../../tools/ai/lib/drug_research.php';   // DRUG_RESEARCH_TARGETS

/**
 * Every claim of a Drug JSON cited from the allowlist (ai_research/sources.json), so the importer
 * keeps it: urls moved to an allowlisted host (labels kept), and a source added to the Drug, every
 * name and every note that has none. Manjista's own sources are admin-entered and mostly not on the
 * allowlist, so a plain copy would rightly be blanked.
 */
function allowlisted(array $doc)
{
    $n = 0;
    $cite = function (array $sources) use (&$n) {
        $out = array();
        foreach ($sources as $s) {
            $out[] = array('url' => 'https://pubmed.ncbi.nlm.nih.gov/' . (++$n) . '/', 'label' => $s['label']);
        }
        return $out ? $out : array(array('url' => 'https://pubmed.ncbi.nlm.nih.gov/' . (++$n) . '/', 'label' => 'PubMed'));
    };
    $doc['drug']['sources'] = $cite($doc['drug']['sources']);
    foreach ($doc['names'] as $lang => $names) {
        foreach ($names as $i => $name) {
            $doc['names'][$lang][$i]['sources'] = array(array('url' => 'https://www.wikidata.org/wiki/Q1', 'label' => 'Wikidata'));
        }
    }
    foreach (array('description', 'medical_uses_notes') as $key) {
        foreach ($doc[$key] as $i => $note) {
            $doc[$key][$i]['sources'] = $cite($note['sources']);
        }
    }
    foreach (DRUG_SECTIONS as $key) {
        if (in_array($key, array('description', 'medical_uses_notes'), true)) {
            continue;
        }
        foreach ($doc[$key] as $i => $row) {
            if ($row['sources']) {
                $doc[$key][$i]['sources'] = $cite($row['sources']);
            }
            foreach (array('notes', 'additional_notes') as $notesKey) {
                foreach (isset($row[$notesKey]) ? $row[$notesKey] : array() as $j => $note) {
                    $doc[$key][$i][$notesKey][$j]['sources'] = $cite($note['sources']);
                }
            }
        }
    }
    return $doc;
}

/** Manjista's real record as a new Drug (blank display name, new names), every claim allowlisted. */
function manjista_as($common, $scientific)
{
    $doc = json_decode(file_get_contents(__DIR__ . '/../../ai_research/examples/manjista.json'), true);
    $doc['drug']['display_name'] = '';
    $doc['drug']['common_name'] = $common;
    $doc['drug']['scientific_name'] = $scientific;
    $doc['drug']['synonyms'] = array();
    $doc['names']['0'] = array();   // Manjista's common names would make every copy a Maybe-duplicate
    return searched_for_empty(allowlisted($doc));
}

/** A citation of the test library volume (ticket 12): the book, no url. */
function api_source($page = null)
{
    $s = array('url' => '', 'label' => 'Ayurvedic Pharmacopoeia of India, Part I, Vol. III' . ($page !== null ? ", p. $page" : ''));
    if ($page !== null) {
        $s['page'] = $page;
    }
    $s['library'] = 'api-1-3';
    return $s;
}

/** Write a library index with one volume holding one monograph (Testia apii, pages 120-124) to $dir; returns its path. */
function api_library_fixture($dir)
{
    $path = $dir . DIRECTORY_SEPARATOR . 'library.json';
    file_put_contents($path, json_encode(array(
        'volumes' => array(array('id' => 'api-1-3', 'label' => 'Ayurvedic Pharmacopoeia of India, Part I, Vol. III',
            'file' => 'api-part1-vol3.pdf', 'downloaded_from' => 'https://example.org/API-Vol-3.pdf')),
        'monographs' => array(array('scientific_name' => 'Testia apii', 'synonyms' => array('Testia oldnamii'), 'name' => 'Testapi',
            'volume' => 'api-1-3', 'pages' => array(120, 124))),
    ), JSON_UNESCAPED_SLASHES));
    return $path;
}

/** A `searched` line for every research target left empty, as the research brief requires. */
function searched_for_empty(array $doc)
{
    $doc['searched'] = array();
    foreach (DRUG_RESEARCH_TARGETS as $key) {
        if (!$doc[$key]) {
            $doc['searched'][] = array('section' => $key, 'note' => 'Searched PMC and the library; nothing qualified.');
        }
    }
    return $doc;
}

/**
 * Give every claim that needs two publications (dosage, pharmacovigilance, legal status) a second
 * source from another publication, as the research brief requires.
 */
function two_publications(array $doc)
{
    $who = array('url' => 'https://www.who.int/monograph', 'label' => 'WHO monograph');
    foreach ($doc['pharmacovigilance'] as $i => $r) {
        $doc['pharmacovigilance'][$i]['sources'][] = $who;
    }
    foreach ($doc['legal_status'] as $i => $r) {
        $doc['legal_status'][$i]['sources'][] = $who;
    }
    foreach (array('medical_uses', 'dosage_forms') as $key) {
        foreach ($doc[$key] as $i => $r) {
            if (trim($r['dosage']) !== '') {
                // a dose counts only the row's own sources, so the row itself cites both sites
                $doc[$key][$i]['sources'][] = array('url' => 'https://pubmed.ncbi.nlm.nih.gov/dose/', 'label' => 'PubMed');
                $doc[$key][$i]['sources'][] = $who;
            }
        }
    }
    return $doc;
}
