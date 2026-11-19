<?php
/*
 * Regression check: every Medical Use has exactly one 'MEDICAL USERS' note.
 *
 * The Medical Uses table (section_medical_users.php) builds each Edit button from that note's
 * ref_id. A medical use without a note renders edit_note_modalwithout_form(,...), a JavaScript
 * syntax error, so Edit does nothing. The Add form always creates the note.
 *
 * Fails if:
 *  - a medical use has 0 notes, or 2 or more;
 *  - a 'MEDICAL USERS' note points at a medical use that does not exist (orphan).
 * Also runs the section's own LEFT JOIN and fails if any row would give an empty Edit id.
 *
 * Run from the demo folder:   tools\php\php.exe tests\check_medical_uses_notes.php
 * Exit code 0 = pass, 1 = fail. Read-only: SELECTs only.
 */
require_once __DIR__ . '/../admin/env.php';   // dies unless DB_NAME is exactly ayushman_demo
mysqli_report(MYSQLI_REPORT_OFF);
$con = @mysqli_connect(HOST, USER, PASS, DB);
if (!$con) { fwrite(STDERR, "FAIL: cannot connect to the demo database\n"); exit(1); }

$fail = array();
$total = 0;

$res = mysqli_query($con,
    "SELECT mu.id, mu.single_drug_id, mu.diseases, COUNT(n.id) AS notes
     FROM drug___medical_uses mu
     LEFT JOIN notes n ON n.ref_id = mu.id AND n.ref_tableName = 'drug___medical_uses' AND n.context = 'MEDICAL USERS'
     GROUP BY mu.id, mu.single_drug_id, mu.diseases ORDER BY mu.id");
while ($r = mysqli_fetch_assoc($res)) {
    $total++;
    if ((int) $r['notes'] !== 1) {
        $fail[] = "medical use {$r['id']} (drug {$r['single_drug_id']}, \"{$r['diseases']}\") has {$r['notes']} MEDICAL USERS notes, expected exactly 1";
    }
}

$res = mysqli_query($con,
    "SELECT n.id, n.ref_id FROM notes n
     WHERE n.ref_tableName = 'drug___medical_uses' AND n.context = 'MEDICAL USERS'
       AND NOT EXISTS (SELECT 1 FROM drug___medical_uses mu WHERE mu.id = n.ref_id)");
while ($r = mysqli_fetch_assoc($res)) {
    $fail[] = "orphan note {$r['id']} points at missing medical use {$r['ref_id']}";
}

// same join the Medical Uses table uses for the Edit id (NOTES_REF_ID)
$res = mysqli_query($con,
    "SELECT mu.id, n.ref_id AS NOTES_REF_ID FROM drug___medical_uses mu
     LEFT JOIN notes n ON n.ref_id = mu.id AND n.context = 'MEDICAL USERS' AND n.ref_tableName = 'drug___medical_uses'");
while ($r = mysqli_fetch_assoc($res)) {
    if ($r['NOTES_REF_ID'] === null || $r['NOTES_REF_ID'] === '') {
        $fail[] = "medical use {$r['id']}: Edit button would get an empty id";
    }
}

if ($fail) { echo "FAIL (" . count($fail) . "):\n  - " . implode("\n  - ", array_unique($fail)) . "\n"; exit(1); }
echo "PASS: all $total medical uses have exactly one MEDICAL USERS note, no orphans.\n";
exit(0);
