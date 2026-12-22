# 10: Legal status, Experimental pharmacology, Clinical pharmacology (docx §20, §10, §11)

**Needs from:** `ai_research/decisions/context.docx` §10, §11, §20 (no pictures; the reference site list at the end is
dropped), decision record 0003 (general rules), `ai_research/decisions/0003-context/{legal_status,experimental_pharmacology,clinical_pharmacology}.md`.

**Branch:** `liq-legal_experimental_clinical` (from `drug-rules-liquorice`).

**Status:** ready-for-human (built on the branch; nothing imported; database tests not run)

## What to build

1. §20 table: SLNO | Classification Name | Classification Status (Reference) | Common Name | Part Used | Notes; new
   column `classification_name`; status of at most 3 words.
2. §10 and §11 as tables: new columns on `drug___experimental_pharmacology` (model, preparation, dose, evidence_level,
   conclusion) and `drug___clinical_pharmacology` (subject, preparation, route, evidence_base, evidence_level,
   grade_basis, conclusion); the note is the Result / Summary of findings, its link the Reference; 250 words a section.
3. Rules of the three `0003-context/<key>.md` files in the research brief, validator brief, checker
   (`tools/ai/drugai/pharmacology_tables.py`, `research.legal_status_problems`), `wording.json`, schema, importer,
   export, Admin forms, public page and search page. Guarded `ALTER TABLE` in `db/ai_import.sql` and the same in
   `db/schema.sql`; Admin rows keep the columns empty.

## Rules for this ticket

- Keep each file's line endings. Edit only these sections' parts of shared files.
- No `setup.ps1`, `migrate.py`, database tests, state re-export, import, or `/rerun-section` (the merge chat runs it).
- Build test-first. Commit on `liq-legal_experimental_clinical`.

## Checklist

- [x] Questions to the owner (one round)
- [x] the three `0003-context/<key>.md` files
- [x] Tests first (`tests/ai/py/test_legal_experimental_clinical_0003.py`, `tests/web/test_legal_experimental_clinical_pages.py`)
- [x] Checker, `wording.json`, schema, briefs, export, importer, database, Admin forms, public and search pages
- [x] Commit

## Comments

**22 Dec 2026, owner's answers:** (1) the Experimental and Clinical items are columns; (2) 250 words for the whole
section; (3) the Classification Status (column 3) is the 2-3 word searchable column, Common Name shows the Drug's name;
(4) no "Not listed" rows, a `searched` line.
