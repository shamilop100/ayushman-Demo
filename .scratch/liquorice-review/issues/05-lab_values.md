# 05: Lab values (docx §19, "Lab test table")

**Needs from:** `ai_research/decisions/context.docx` §19 (no pictures), decision record 0003 (general rules),
`ai_research/decisions/0003-context/lab_values.md`.

**Branch:** `liq-lab_values` (from `drug-rules-liquorice`).

**Status:** in progress

## What to build

1. The table of §19: SLNO | Name of Drug / Signature Phytochemical | Parts Used | Test For | Test Name | Reference
   Value | Notes, grouped under five Headings and their Subheadings.
2. New columns `sub_heading` and `phytochemical` on `drug___lab_values`: guarded `ALTER TABLE` in `db/ai_import.sql`
   and in `db/schema.sql`; Admin form fields; on the public page (Subheading as the table's title, phytochemical in
   column 2). Admin rows keep them empty.
3. Rules L1 to L10 of `0003-context/lab_values.md` in the research brief, validator brief, checker
   (`tools/ai/drugai/lab_values.py`), `wording.json` (`lab_subheadings`, the 60-word note limit), schema and importer.
4. Rerun Liquorice's lab values (`/rerun-section glycyrrhiza-glabra lab_values <worktree>`), dry run only.

## Rules for this ticket

- Keep each file's line endings. Edit only the Lab values parts of shared files.
- No `setup.ps1`, `migrate.py`, database tests, state re-export or import.
- Build test-first. Commit on `liq-lab_values`.

## Checklist

- [x] Questions to the owner (one round)
- [x] `0003-context/lab_values.md`
- [x] Tests first (`tests/ai/py/test_lab_values_0003.py`, `tests/web/test_lab_values_page.py`), then: checker and
      `wording.json`, schema, research and validator briefs, importer, database, Admin form, public page and search page
- [x] Commit
- [ ] Section rerun of Liquorice (dry run)

## Comments

**21 Dec 2026, owner's answers:**

1. The five Headings are the `type` (the Admin form's Type), replacing the old list; Subheading is a new column. Admin
   rows keep their old type.
2. Subheadings are a closed list, each under its own Heading (`wording.json` `lab_subheadings`, the owner extends it).
3. Every row has a sourced note on the test's relevance, under 60 words.
4. General limits for all herbal drugs may be listed under Contaminants and safety, noted "General limit for all
   herbal drugs".
