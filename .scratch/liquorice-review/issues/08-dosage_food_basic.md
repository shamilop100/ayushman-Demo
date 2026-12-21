# 08: Dosage forms, Food forms, Basic pharmacology (docx §16, §17, §12)

**Needs from:** `ai_research/decisions/context.docx` §12, §16, §17 (no pictures), decision record 0003 (general rules),
`ai_research/decisions/0003-context/dosage_food_basic.md`.

**Branch:** `liq-dosage_food_basic` (from `drug-rules-liquorice`).

**Status:** done (on `liq-dosage_food_basic`; nothing imported)

## What to build

1. Dosage forms table of §16 with the docx's columns and order; "Brand name" becomes "Generic name" (label only; the
   field and column stay `brand_name`); Company is "Generic", "OTC", "POM" or empty.
2. Food forms table of §17; Company Name "Generic" or empty.
3. Basic pharmacology: the AI writes General Details and Therapeutic Category only; no dose or route (they are in
   Dosage forms); nothing repeated from Pharmacokinetics, Pharmacodynamics, Pharmacovigilance.
4. Rules DF1 to DF5, FF1, FF2, B1 to B3 in the research brief, validator brief, checker, importer/cleaner, Admin fixes,
   Admin form, public page and search page.
5. No new database column (the docx adds no search-module field to these sections).

## Rules for this ticket

- Keep each file's line endings. Edit only these sections' parts of shared files.
- No `setup.ps1`, `migrate.py`, database tests, state re-export, import or `/rerun-section` (the merge chat runs it).
- Build test-first. Commit on `liq-dosage_food_basic`.

## Checklist

- [x] Questions to the owner (one round)
- [x] `0003-context/dosage_food_basic.md`
- [x] Tests first (`tests/ai/py/test_dosage_food_basic_0003.py`, `tests/web/test_dosage_food_basic_page.py`)
- [x] Checker, cleaner, Admin fixes, schema, briefs, importer, Admin form, public and search pages
- [x] Commit

## Comments

**22 Dec 2026, owner's answers:**

1. Basic pharmacology: the AI writes only General Details and Therapeutic Category; the Admin keeps Dosage and Routes
   Of Administration for old rows.
2. Flakes and butter: E9 stays, they go to Food forms.
3. One row per dosage form and part used and company: a second row of a form is allowed when its part or company differs.
