<?php
/*
 * Safety rules applied to a Drug JSON document before the importer writes anything:
 *  - sources: only those on the allowlist (ai_research/sources.json) count; others are dropped,
 *    and a claim left without a counting source is blanked (GLOSSARY: Blank field);
 *  - HTML: reduced to what the admin's editor (TinyMCE: bold, italic, underline, sup, sub) produces.
 */
require_once __DIR__ . '/drug_export.php';   // DRUG_SECTIONS
require_once __DIR__ . '/drug_library.php';  // the pharmacopoeia library: its volumes count as sources

/** Sections that are lists of standalone notes rather than table rows. */
const DRUG_NOTE_SECTIONS = array('description', 'medical_uses_notes');

function drug_clean_allowlist_path()
{
    return dirname(__DIR__, 3) . DIRECTORY_SEPARATOR . 'ai_research' . DIRECTORY_SEPARATOR . 'sources.json';
}

/**
 * @param array|null $library the pharmacopoeia library whose volumes count (default: ai_research/library/api/index.json)
 * @return array ['domains' => domain => tier, 'names_only' => domains that count for names and taxonomy only,
 *                'vernacular_only' => domains that count for names only, 'name_sources' => the sites a name may come from,
 *                'library_volumes' => ids of the library volumes a book citation may name]
 */
function drug_clean_allowlist_load($path = null, array $library = null)
{
    $path = $path ?: drug_clean_allowlist_path();
    $json = json_decode((string) @file_get_contents($path), true);
    if (!is_array($json) || !isset($json['domains']) || !is_array($json['domains'])) {
        throw new RuntimeException("cannot read the source allowlist $path");
    }
    $list = function ($key) use ($json) {
        return isset($json[$key]) && is_array($json[$key]) ? $json[$key] : array();
    };
    return array(
        'domains' => $json['domains'],
        'names_only' => $list('names_only'),
        'vernacular_only' => $list('vernacular_only'),
        'name_sources' => $list('name_sources'),
        'library_volumes' => array_keys(($library ?: drug_library_load())['volumes']),
    );
}

/** Is $host $domain or a subdomain of it? */
function drug_clean_host_in($host, $domain)
{
    $domain = strtolower($domain);
    return $host === $domain || substr($host, -strlen($domain) - 1) === '.' . $domain;
}

/**
 * Does this source count? A url must be https on an allowlisted domain (or a subdomain of one);
 * names-only domains (Wikidata) count only for a name or the Drug's taxonomy ($forNames 'names' or
 * 'taxonomy'), vernacular-only domains only for a name ('names').
 * A source without a url (a book, e.g. a Classical text) counts only for a traditional-use claim,
 * unless it names a volume of the pharmacopoeia library (`library`): that book counts for any claim.
 * @param string|false $forNames 'names' (names.*), 'taxonomy' (the Drug: drug.sources), or false (any other claim)
 */
function drug_clean_source_counts(array $source, $evidence, array $allowlist, $forNames)
{
    $url = trim($source['url']);
    if ($url === '' && isset($source['library'])) {
        return in_array((string) $source['library'], isset($allowlist['library_volumes']) ? $allowlist['library_volumes'] : array(), true);
    }
    if ($url === '') {
        return trim($source['label']) !== '' && $evidence === 'traditional-use';
    }
    $parts = parse_url($url);
    if (!$parts || !isset($parts['scheme'], $parts['host']) || strtolower($parts['scheme']) !== 'https') {
        return false;
    }
    $host = strtolower($parts['host']);
    foreach (isset($allowlist['vernacular_only']) ? $allowlist['vernacular_only'] : array() as $domain) {
        if (drug_clean_host_in($host, $domain)) {
            return $forNames === 'names';
        }
    }
    foreach ($allowlist['names_only'] as $domain) {
        if (drug_clean_host_in($host, $domain)) {
            return $forNames === 'names' || $forNames === 'taxonomy';
        }
    }
    foreach (array_keys($allowlist['domains']) as $domain) {
        if (drug_clean_host_in($host, $domain)) {
            return true;
        }
    }
    return false;
}

/**
 * The site a source comes from: its host without "www.", "library: <volume id>" for a library book
 * (every page of a volume is one site), or "book: <label>" for another source without a url.
 */
function drug_clean_site(array $source)
{
    if (trim($source['url']) === '' && isset($source['library'])) {
        return 'library: ' . $source['library'];
    }
    $host = strtolower((string) parse_url($source['url'], PHP_URL_HOST));
    return $host !== '' ? preg_replace('/^www\./', '', $host) : 'book: ' . strtolower(trim($source['label']));
}

/** Keep only the sources that count; each dropped one is logged as "$path: source ... does not count". */
function drug_clean_sources(array $sources, $evidence, array $allowlist, $forNames, $path, array &$log)
{
    $kept = array();
    foreach ($sources as $s) {
        if (drug_clean_source_counts($s, $evidence, $allowlist, $forNames)) {
            $kept[] = $s;
        } else {
            $what = $s['url'] !== '' ? $s['url'] : '"' . $s['label'] . '" (no url; only counts for traditional-use, or as a volume of the library index)';
            $log[] = "$path: source $what does not count";
        }
    }
    return $kept;
}

/** Elements the editor produces. Anything else is unwrapped (its text kept). */
const DRUG_CLEAN_TAGS = array('p', 'strong', 'b', 'em', 'i', 'u', 'sup', 'sub', 'br', 'span', 'a');

/**
 * Reduce HTML to the editor's tags. Text between tags is kept byte for byte (so admin content
 * that is already clean comes out unchanged), except that a "<" that does not start a complete
 * tag is escaped, so a broken tag can never become markup on the page. Dropped: script/style
 * (with their content), comments, every attribute except a[href] (http/https only) +
 * target="_blank", and spans other than the editor's underline span. Tags are re-nested: a
 * closing tag closes everything opened inside it, and whatever is still open at the end is closed.
 */
function drug_clean_html($html)
{
    $html = preg_replace('~<(script|style|iframe|object|embed|noscript|template)\b[^>]*>.*?</\1\s*>~is', '', $html);
    $html = preg_replace('~<(script|style|iframe|object|embed|noscript|template)\b[^>]*/?>~i', '', $html);
    $html = preg_replace('~<!--.*?-->~s', '', $html);

    $out = '';
    $open = array();   // stack of [tag, emitted?]: unwrapped elements are tracked too, so their closing tag is dropped
    $text = function ($s) {
        return str_replace('<', '&lt;', $s);
    };
    $offset = 0;
    while (preg_match('~<(/?)([a-zA-Z][a-zA-Z0-9]*)((?:[^<>"\']|"[^"<>]*"|\'[^\'<>]*\')*)>~', $html, $m, PREG_OFFSET_CAPTURE, $offset)) {
        $out .= $text(substr($html, $offset, $m[0][1] - $offset));
        $offset = $m[0][1] + strlen($m[0][0]);
        $tag = strtolower($m[2][0]);
        $attrs = $m[3][0];

        if ($m[1][0] === '/') {
            for ($i = count($open) - 1; $i >= 0 && $open[$i][0] !== $tag; $i--) {
            }
            if ($i < 0) {
                continue;   // closes nothing that is open: drop it
            }
            while (count($open) > $i) {
                list($t, $emitted) = array_pop($open);
                if ($emitted) {
                    $out .= "</$t>";
                }
            }
            continue;
        }
        if ($tag === 'br') {
            $out .= '<br />';
            continue;
        }
        $emit = null;
        if ($tag === 'span') {
            if (preg_match('~style\s*=\s*["\'][^"\']*text-decoration\s*:\s*underline~i', $attrs)) {
                $emit = '<span style="text-decoration: underline;">';
            }
        } elseif ($tag === 'a') {
            if (preg_match('~href\s*=\s*(["\'])(https?://[^"\'<>\s]+)\1~i', $attrs, $h)) {
                $emit = '<a href="' . htmlspecialchars(html_entity_decode($h[2], ENT_QUOTES, 'UTF-8'), ENT_QUOTES, 'UTF-8') . '" target="_blank">';
            }
        } elseif (in_array($tag, DRUG_CLEAN_TAGS, true)) {
            $emit = "<$tag>";
        }
        if ($emit !== null) {
            $out .= $emit;
        }
        if (substr(rtrim($attrs), -1) !== '/') {   // <x/> opens nothing
            $open[] = array($tag, $emit !== null);
        }
    }
    $out .= $text(substr($html, $offset));
    while ($open) {
        list($t, $emitted) = array_pop($open);
        if ($emitted) {
            $out .= "</$t>";
        }
    }
    return $out;
}

/**
 * Apply the safety rules to a (schema-valid) Drug JSON document.
 *  - names and standalone notes (description, medical-use notes) need their own source;
 *  - a section row needs a source of its own or on one of its notes; inside a kept row, a note
 *    keeps its text if it has its own source or the row has one (the row's citation covers it),
 *    otherwise it is blanked;
 *  - drug.sources supports the core fields (family, origin) of a new Drug.
 * $log collects one line per dropped source and per blanked claim, with its JSON path.
 * @return array [cleaned document, number of claims blanked, core supported?]
 */
function drug_clean_document(array $doc, array $allowlist, array &$log = null)
{
    $log = array();
    $blanked = 0;
    $blank = function ($path) use (&$blanked, &$log) {
        $blanked++;
        $log[] = "$path: blanked (no allowlisted source)";
    };
    $doc['drug']['sources'] = drug_clean_sources($doc['drug']['sources'], '', $allowlist, 'taxonomy', 'drug', $log);
    $coreSupported = (bool) $doc['drug']['sources'];

    foreach ($doc['names'] as $lang => $names) {
        $kept = array();
        foreach ($names as $i => $n) {
            $n['sources'] = drug_clean_sources($n['sources'], '', $allowlist, 'names', "names.{$lang}[{$i}]", $log);
            if ($n['sources']) {
                $kept[] = $n;
            } else {
                $blank("names.{$lang}[{$i}]");
            }
        }
        $doc['names'][$lang] = $kept;
    }

    foreach (DRUG_SECTIONS as $key) {
        $kept = array();
        foreach ($doc[$key] as $r => $row) {
            $path = "{$key}[$r]";
            if (in_array($key, DRUG_NOTE_SECTIONS, true)) {
                $row['sources'] = drug_clean_sources($row['sources'], $row['evidence'], $allowlist, false, $path, $log);
                $row['html'] = drug_clean_html($row['html']);
                if ($row['sources']) {
                    $kept[] = $row;
                } else {
                    $blank($path);
                }
                continue;
            }
            $row['sources'] = drug_clean_sources($row['sources'], $row['evidence'], $allowlist, false, $path, $log);
            $rowCited = (bool) $row['sources'];
            $notesCited = false;
            foreach (array('notes', 'additional_notes') as $notesKey) {
                if (!isset($row[$notesKey])) {
                    continue;
                }
                foreach ($row[$notesKey] as $i => $note) {
                    $row[$notesKey][$i]['sources'] = drug_clean_sources($note['sources'],
                        $note['evidence'] !== '' ? $note['evidence'] : $row['evidence'], $allowlist, false, "$path.{$notesKey}[$i]", $log);
                    $row[$notesKey][$i]['html'] = drug_clean_html($note['html']);
                    $notesCited = $notesCited || (bool) $row[$notesKey][$i]['sources'];
                }
            }
            if (!$rowCited && !$notesCited) {
                $blank($path);
                continue;
            }
            if (!$rowCited) {
                foreach (array('notes', 'additional_notes') as $notesKey) {
                    if (!isset($row[$notesKey])) {
                        continue;
                    }
                    $cited = array();
                    foreach ($row[$notesKey] as $i => $note) {
                        if ($note['sources']) {
                            $cited[] = $note;
                        } else {
                            $blank("$path.{$notesKey}[$i]");
                        }
                    }
                    $row[$notesKey] = $cited;
                }
            }
            foreach (array('property_html', 'uses_html') as $htmlKey) {
                if (isset($row[$htmlKey])) {
                    $row[$htmlKey] = drug_clean_html($row[$htmlKey]);
                }
            }
            $kept[] = $row;
        }
        $doc[$key] = $kept;
    }
    return array($doc, $blanked, $coreSupported);
}

/** Does a (cleaned) document have at least one non-blank section? */
function drug_clean_has_section(array $doc)
{
    foreach (DRUG_SECTIONS as $key) {
        if ($doc[$key]) {
            return true;
        }
    }
    return false;
}
