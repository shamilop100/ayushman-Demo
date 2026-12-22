# 09: Important formulations (docx §18)

**Needs from:** `ai_research/decisions/context.docx` §18 (no pictures), decision record 0003 (general rules),
`ai_research/decisions/0003-context/important_formulations.md`.

**Branch:** `liq-important_formulations` (from `drug-rules-liquorice`).

**Status:** done (on `liq-important_formulations`; nothing imported, no rerun)

## What to build

1. The table of §18: SLNO | Formulation Name | Common Name | Part Used | System of Medicine | Dosage Form Under | Dosage
   Form Described in System of Medicine | Reference | Notes.
2. The order of E15.6 replaced: by system Ayurveda, Siddha, Unani, Homeopathy, Sowa-Rigpa; within a system the major
   (Main) formulations first, then by the Drug's quantity, largest first; at most 8 per system.
3. New column `quantity` on `drug___important_formulations`: guarded `ALTER TABLE` in `db/ai_import.sql` and in
   `db/schema.sql`; set by the importer, no Admin field, not on the page. Sowa-Rigpa as Admin code 8.
4. Rules F1 to F8 of `0003-context/important_formulations.md` in the research brief, validator brief, checker
   (`tools/ai/drugai/formulations.py`), schema, importer, export, Admin forms and public page.

## Rules for this ticket

- Keep each file's line endings. Edit only the formulation parts of shared files.
- No `setup.ps1`, `migrate.py`, database tests, state re-export, import or `/rerun-section` (the merge chat runs it).
- Build test-first. Commit on `liq-important_formulations`.

## Checklist

- [x] Questions to the owner (one round)
- [x] `0003-context/important_formulations.md`
- [x] Tests first (`tests/ai/py/test_important_formulations_0003.py`; database tests in
      `tests/web/test_drug_page_formulations.py` and `tests/ai/py/test_import_drugs.py`, not run), then: checker,
      schema, briefs, importer, export, database, Admin forms, public page
- [x] Commit
- [ ] Section rerun of Liquorice (the merge chat, from the demo folder)

## Comments

**22 Dec 2026, owner's answers:**

1. The public page shows exactly the 9 columns of the docx; Classification and Relationship stay stored.
2. The major ingredient is a Main classification with its source; the others go by quantity.
3. The quantity is a new hidden column filled from the AFI amount.
