<?php
/*
 * The pharmacopoeia library (ticket 12): local copies of the Ayurvedic Pharmacopoeia of India,
 * which pcimh.gov.in does not serve to automated readers. ai_research/library/api/index.json:
 *   {"volumes": [{id, label, file, downloaded_from}], "monographs": [{scientific_name, name, volume, pages: [first, last]}]}
 * A volume is cited as the book, without a url: {"url": "", "label": "<volume label>, p. N", "page": N,
 * "library": "<volume id>"}. file is the PDF's name in the index's folder; downloaded_from records where
 * the copy came from (audit only, never cited). A library is the loaded index (drug_library_load).
 */

function drug_library_default_path()
{
    return dirname(__DIR__, 3) . DIRECTORY_SEPARATOR . 'ai_research' . DIRECTORY_SEPARATOR . 'library'
        . DIRECTORY_SEPARATOR . 'api' . DIRECTORY_SEPARATOR . 'index.json';
}

/** An empty library (no volumes): every rule then behaves as without a library. */
function drug_library_empty()
{
    return array('volumes' => array(), 'monographs' => array());
}

/** Load and check the index; each volume gets 'path', the absolute path of its PDF. */
function drug_library_load($path = null)
{
    $path = $path ?: drug_library_default_path();
    $json = json_decode((string) @file_get_contents($path), true);
    if (!is_array($json) || !isset($json['volumes'], $json['monographs']) || !is_array($json['volumes']) || !is_array($json['monographs'])) {
        throw new RuntimeException("cannot read the library index $path ({\"volumes\": [...], \"monographs\": [...]})");
    }
    $dir = str_replace('\\', '/', realpath(dirname($path)));
    $volumes = array();
    foreach ($json['volumes'] as $v) {
        if (!is_array($v) || !isset($v['id'], $v['file'], $v['label'])) {
            throw new RuntimeException("$path: every volume needs id, label and file");
        }
        if ($v['file'] !== basename(str_replace('\\', '/', $v['file']))) {
            throw new RuntimeException("$path: volume {$v['id']}: file must be a file name in the index's folder, not a path");
        }
        $v['path'] = $dir . '/' . $v['file'];
        $volumes[$v['id']] = $v;
    }
    foreach ($json['monographs'] as $m) {
        if (!is_array($m) || !isset($m['scientific_name'], $m['volume'], $m['pages']) || !isset($volumes[$m['volume']])
            || !is_array($m['pages']) || count($m['pages']) !== 2 || !is_int($m['pages'][0]) || !is_int($m['pages'][1])) {
            throw new RuntimeException("$path: every monograph needs scientific_name, a volume listed in volumes, and pages [first, last]");
        }
    }
    return array('volumes' => $volumes, 'monographs' => $json['monographs']);
}

function drug_library_name_key($scientificName)
{
    return strtolower(trim(preg_replace('/\s+/', ' ', $scientificName)));
}

/** Is this monograph about the Drug? Its scientific name or one of the synonyms the book gives (e.g. Emblica officinalis = Phyllanthus emblica). */
function drug_library_monograph_is_for(array $monograph, $scientificName)
{
    $names = array_merge(array($monograph['scientific_name']), isset($monograph['synonyms']) ? (array) $monograph['synonyms'] : array());
    return in_array(drug_library_name_key($scientificName), array_map('drug_library_name_key', $names), true);
}

/** The library cut down to the volumes that hold this Drug's monograph: the ones its dose may stand on (ticket 15). */
function drug_library_for_drug(array $library, $scientificName)
{
    $volumes = array();
    foreach ($library['monographs'] as $m) {
        if (drug_library_monograph_is_for($m, $scientificName)) {
            $volumes[$m['volume']] = $library['volumes'][$m['volume']];
        }
    }
    return array('volumes' => $volumes, 'monographs' => $library['monographs']);
}

/** The library volume a source cites (its `library` field), or null. */
function drug_library_volume_of(array $source, array $library)
{
    $id = isset($source['library']) ? (string) $source['library'] : '';
    return $id !== '' && isset($library['volumes'][$id]) ? $library['volumes'][$id] : null;
}

/** The monograph pages [first, last] of a Drug in a volume, or null. */
function drug_library_monograph_pages($scientificName, $volumeId, array $library)
{
    foreach ($library['monographs'] as $m) {
        if ($m['volume'] === $volumeId && drug_library_monograph_is_for($m, $scientificName)) {
            return $m['pages'];
        }
    }
    return null;
}

/** The source with `local` added when it is a library volume: what the validator reads instead of the web. */
function drug_library_annotate(array $source, $scientificName, array $library)
{
    $v = drug_library_volume_of($source, $library);
    if ($v === null) {
        return $source;
    }
    $source['local'] = array(
        'file' => $v['path'],
        'page' => isset($source['page']) ? $source['page'] : null,
        'monograph_pages' => drug_library_monograph_pages($scientificName, $v['id'], $library),
    );
    return $source;
}
