<?php
/*
 * Drug JSON (format v1) importer: writes new Drugs into the demo database.
 * Every inserted row is recorded in ai_import_row so ai_import_undo() removes exactly one batch.
 * mysqli must be in exception mode (MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT).
 */
require_once __DIR__ . '/drug_schema.php';

const AI_IMPORT_PLACEHOLDER = '../images/No_Image.png';

/** Tables the importer may insert into, and so the only tables undo may delete from. */
const AI_IMPORT_TABLES = array('drug___single_drug', 'drug___single_drug_names', 'notes', 'logs');

/** Tables whose AUTO_INCREMENT counter a dry run uses up and then restores. */
const AI_IMPORT_COUNTED_TABLES = array('drug___single_drug', 'drug___single_drug_names', 'notes', 'logs', 'ai_import_row');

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
 *   'any'        => normalised name in any language => drug id
 */
function ai_import_name_index(mysqli $con)
{
    $index = array('scientific' => array(), 'synonym' => array(), 'any' => array());
    $primarySeen = array();
    foreach ($con->query('SELECT drug_id, language, name FROM drug___single_drug_names ORDER BY id')->fetch_all(MYSQLI_ASSOC) as $n) {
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
 *   same scientific name as a Drug's scientific name (case and author ignored) -> skipped-existing
 *   scientific name, synonym or common name matching another Drug's name  -> maybe-duplicate
 *   otherwise                                                               -> new
 * @return array [outcome, drug id or null, message]
 */
function ai_import_identity(array $index, array $doc)
{
    $key = ai_import_normalise_scientific($doc['drug']['scientific_name']);
    if (isset($index['scientific'][$key])) {
        // filling an existing Drug's empty sections comes with ticket 05; until then nothing is written
        return array('skipped-existing', $index['scientific'][$key], "same scientific name as Drug {$index['scientific'][$key]}");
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

/**
 * notes columns for one note object: first source -> link / link_word, further sources appended
 * to the HTML as a "References" line, blank photo -> the placeholder.
 */
function ai_import_note_columns(array $note, $refTable, $refId, $context)
{
    $sources = $note['sources'];
    $first = $sources ? array_shift($sources) : array('url' => '', 'label' => '');
    $html = $note['html'];
    if ($sources) {
        $links = array();
        foreach ($sources as $s) {
            $label = $s['label'] !== '' ? $s['label'] : $s['url'];
            $links[] = $s['url'] !== ''
                ? '<a href="' . ai_import_html_escape($s['url']) . '" target="_blank">' . ai_import_html_escape($label) . '</a>'
                : ai_import_html_escape($label);
        }
        $html .= '<p>References: ' . implode(', ', $links) . '</p>';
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

/** Write one new Drug with its names, description and audit log row. @return int new drug id */
function ai_import_write_new_drug(AiImportRecorder $w, array $doc)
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
    // audit: same shape as admin/Admin/function_logs.php writes, user ai-importer instead of a login
    $w->insert('logs', array(
        'user_name' => 'ai-importer', 'module' => 'DRUGS', 'section' => 'GENERAL DETAILES', 'action' => 'AI import',
        'table_effected' => 'drug___single_drug', 'id_of_table' => $drugId,
    ));
    return $drugId;
}

/**
 * Import one Drug JSON file in its own transaction. A dry run takes the same path and always rolls back.
 * $index is the name index; an imported Drug's names are added to it, so later files in the same
 * run (dry or real) see it.
 * @return array ['file', 'scientific_name', 'display_name', 'drug_id', 'outcome', 'message']
 */
function ai_import_file(mysqli $con, $batchId, $path, array $schema, array &$index, $dryRun)
{
    $result = array('file' => basename($path), 'scientific_name' => '', 'display_name' => '',
        'drug_id' => null, 'outcome' => 'invalid', 'message' => '');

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

    if (trim($doc['drug']['scientific_name']) === '') {
        $result['outcome'] = 'not-enough-evidence';
        $result['message'] = 'no scientific name';
        return $result;
    }
    list($identity, $matchId, $message) = ai_import_identity($index, $doc);
    if ($identity !== 'new') {
        $result['outcome'] = $identity;
        $result['drug_id'] = $matchId;
        $result['message'] = $message;
        return $result;
    }

    $w = new AiImportRecorder($con);
    $con->begin_transaction();
    try {
        $drugId = ai_import_write_new_drug($w, $doc);
        $w->track($batchId, $drugId);
        if ($dryRun) {
            $con->rollback();
        } else {
            $con->commit();
        }
        $result['drug_id'] = $drugId;
        $result['outcome'] = 'imported';
        $primary = true;
        foreach (ai_import_names($doc) as $n) {
            ai_import_index_add($index, $drugId, $n[0], $n[1], $primary && $n[0] === 1);
            $primary = $primary && $n[0] !== 1;
        }
    } catch (Throwable $e) {
        $con->rollback();
        $result['outcome'] = 'failed';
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
    $drugs = array();
    try {
        foreach (ai_import_files($dir) as $path) {
            $r = ai_import_file($con, $batchId, $path, $schema, $index, $dryRun);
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
 * Rows that reference the batch's Drugs but are not this batch's own rows: added by an admin,
 * or by another batch. Undo would orphan them, so it refuses.
 * @return string[] "Drug 26: 1 row(s) in drug___single_drug_names"
 */
function ai_import_foreign_rows(mysqli $con, $batchId)
{
    $stmt = $con->prepare("SELECT row_id FROM ai_import_row WHERE batch_id = ? AND table_name = 'drug___single_drug'");
    $stmt->bind_param('i', $batchId);
    $stmt->execute();
    $drugIds = array_column($stmt->get_result()->fetch_all(MYSQLI_ASSOC), 'row_id');
    $stmt->close();

    $checks = array(
        'drug___single_drug_names' => 'SELECT id FROM drug___single_drug_names WHERE drug_id = ?',
        'notes' => "SELECT id FROM notes WHERE ref_tableName = 'drug___single_drug' AND ref_id = ?",
        'logs' => "SELECT id FROM logs WHERE table_effected = 'drug___single_drug' AND id_of_table = ?",
    );
    foreach (AI_DRUG_SECTION_TABLES as $table) {
        $checks[$table] = "SELECT id FROM `$table` WHERE single_drug_id = ?";
    }

    $found = array();
    foreach ($drugIds as $drugId) {
        foreach ($checks as $table => $sql) {
            $stmt = $con->prepare("SELECT COUNT(*) FROM ($sql) t
                WHERE NOT EXISTS (SELECT 1 FROM ai_import_row r WHERE r.batch_id = ? AND r.table_name = ? AND r.row_id = t.id)");
            $stmt->bind_param('iis', $drugId, $batchId, $table);
            $stmt->execute();
            $count = (int) $stmt->get_result()->fetch_row()[0];
            $stmt->close();
            if ($count > 0) {
                $found[] = "Drug $drugId: $count row(s) in $table";
            }
        }
    }
    return $found;
}

/**
 * Delete every row a batch inserted (newest first) in one transaction, then mark the batch undone.
 * Refuses if anyone else has added rows to the batch's Drugs.
 * @return int rows deleted
 */
function ai_import_undo(mysqli $con, $batchId)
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

    $con->begin_transaction();
    try {
        $foreign = ai_import_foreign_rows($con, $batchId);
        if ($foreign) {
            throw new RuntimeException("not undoing batch $batchId: its Drugs have rows it did not add (an admin or another batch did). "
                . 'Remove or keep them deliberately first:' . "\n  " . implode("\n  ", $foreign));
        }
        $stmt = $con->prepare('SELECT table_name, row_id FROM ai_import_row WHERE batch_id = ? ORDER BY id DESC');
        $stmt->bind_param('i', $batchId);
        $stmt->execute();
        $rows = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
        $stmt->close();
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
        $stmt = $con->prepare('UPDATE ai_import_batch SET undone_at = NOW() WHERE id = ?');
        $stmt->bind_param('i', $batchId);
        $stmt->execute();
        $stmt->close();
        $con->commit();
        return $deleted;
    } catch (Throwable $e) {
        $con->rollback();
        throw $e;
    }
}
