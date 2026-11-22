<?php
/*
 * Research rules the gate (check_research.php) and the validation step share:
 *  - research targets: sections every Drug's research must attempt (ticket 13);
 *  - names: the sites a name may come from and the script it may be written in (ticket 14).
 */
require_once __DIR__ . '/drug_clean.php';   // drug_clean_host_in, drug_clean_source_counts

/** Sections that must be researched; left empty, they need a `searched` line saying what was searched. */
const DRUG_RESEARCH_TARGETS = array('parts_used', 'basic_pharmacology', 'lab_values', 'important_formulations',
    'dosage_forms', 'pharmacovigilance', 'pharmacodynamics');

/**
 * Empty research targets with no (non-blank) `searched` line.
 * @param array|null $onlyThese for an existing Drug: the sections empty in the demo (others are not researched)
 */
function drug_research_unexplained_targets(array $doc, array $onlyThese = null)
{
    $explained = array();
    foreach (isset($doc['searched']) ? $doc['searched'] : array() as $s) {
        if (trim($s['note']) !== '') {
            $explained[$s['section']] = true;
        }
    }
    $missing = array();
    foreach (DRUG_RESEARCH_TARGETS as $key) {
        if (!$doc[$key] && !isset($explained[$key]) && ($onlyThese === null || in_array($key, $onlyThese, true))) {
            $missing[] = $key;
        }
    }
    return $missing;
}

/** Scripts a name may use, per name language. Latin is a transliteration the source labels with that language. */
const DRUG_RESEARCH_NAME_SCRIPTS = array(
    '0' => array('Latin'),
    '2' => array('Devanagari', 'Latin'),
    '3' => array('Devanagari', 'Latin'),
    '4' => array('Arabic', 'Latin'),
    '5' => array('Tamil', 'Latin'),
    '6' => array('Malayalam', 'Latin'),
);

/** Names with letters outside their language's scripts: a list of [path (names.<lang>[<i>]), lang, value]. */
function drug_research_wrong_script_names(array $names)
{
    $wrong = array();
    foreach ($names as $lang => $list) {
        if (!isset(DRUG_RESEARCH_NAME_SCRIPTS[(string) $lang])) {
            continue;
        }
        $allowed = implode('', array_map(function ($s) { return "\\p{{$s}}"; }, DRUG_RESEARCH_NAME_SCRIPTS[(string) $lang]));
        foreach ($list as $i => $n) {
            // what is left after removing the allowed scripts (letters and their vowel signs) must not be a letter
            $rest = preg_replace("/[$allowed]/u", '', $n['value']);
            if ($rest === null || preg_match('/\p{L}/u', $rest)) {
                $wrong[] = array("names.{$lang}[{$i}]", (string) $lang, $n['value']);
            }
        }
    }
    return $wrong;
}

/**
 * Name sources that are not on the allowlist's name_sources (the sites a name may come from):
 * a list of [path (names.<lang>[<i>]), url]. A source the allowlist does not count at all is
 * reported by the safety rules instead.
 */
function drug_research_off_list_name_sources(array $names, array $allowlist)
{
    $off = array();
    foreach ($names as $lang => $list) {
        foreach ($list as $i => $n) {
            foreach ($n['sources'] as $s) {
                if (trim($s['url']) === '' && isset($s['library'])) {
                    continue;   // the API monograph (a library volume) is a name source
                }
                $host = strtolower((string) parse_url($s['url'], PHP_URL_HOST));
                $listed = false;
                foreach ($allowlist['name_sources'] as $domain) {
                    $listed = $listed || ($host !== '' && drug_clean_host_in($host, $domain));
                }
                if (!$listed && drug_clean_source_counts($s, '', $allowlist, 'names')) {
                    $off[] = array("names.{$lang}[{$i}]", $s['url']);
                }
            }
        }
    }
    return $off;
}
