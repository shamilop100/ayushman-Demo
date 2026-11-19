-- DEMO fix for `ayushman_demo`: give every Medical Use exactly one 'MEDICAL USERS' note.
--
-- Why: the app creates one note per medical use (backend_medical_users.php, "add notes"),
-- and the Medical Uses table builds its Edit button from that note's ref_id
-- (section_medical_users.php). The demo seed only created a note for medical use 1, so the
-- Edit buttons of the other rows rendered as edit_note_modalwithout_form(,...) - a JavaScript
-- syntax error, so clicking Edit did nothing.
--
-- Safe to run more than once, and on a database with user edits:
--   * INSERT only - no UPDATE, no DELETE;
--   * a note is added only to a medical use that has no 'MEDICAL USERS' note yet
--     (WHERE NOT EXISTS), so existing notes, headings and photos are never touched.
-- The added note matches what the Add form stores when nothing is entered:
-- empty heading and text, photo ../images/No_Image.png.
--
-- Run by setup.ps1 after seed.sql. To patch an existing demo database without resetting it,
-- stream this file into mysql connected to ayushman_demo.
-- Checked by tests/check_medical_uses_notes.php.

SELECT IF(DATABASE() <=> 'ayushman_demo', 1, (SELECT 1 UNION ALL SELECT 2)) AS guard_database_is_ayushman_demo;

SET NAMES utf8mb4;

INSERT INTO notes (heading, notes, link, link_word, photo, photo_tag, ref_tableName, ref_id, context)
SELECT '', '', NULL, NULL, '../images/No_Image.png', '', 'drug___medical_uses', mu.id, 'MEDICAL USERS'
FROM drug___medical_uses mu
WHERE NOT EXISTS (
  SELECT 1 FROM notes n
  WHERE n.ref_tableName = 'drug___medical_uses' AND n.context = 'MEDICAL USERS' AND n.ref_id = mu.id
);
