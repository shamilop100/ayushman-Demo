# 06: Description, Part used and Adulterants (docx §6 and §7)

**Needs from:** `ai_research/decisions/context.docx` §6 and §7 (no pictures), decision record 0003 (general rules),
`ai_research/decisions/0003-context/description.md` and `parts_used.md`.

**Branch:** `liq-description` (from `drug-rules-liquorice`).

**Status:** done on branch `liq-description` (merge chat: rerun `parts_used` and `description` for Liquorice)

## What to build

1. **Description (§6):** one text block under 400 words, no part used in it (replaces E14.1's element notes).
2. **Part used (§7):** the table SL No | Part used | Description (under 300 words), the colloquial name in the Part used
   cell ("Oil (seed) - Castor oil").
3. **Adulterants (§7):** a new table SL No | Adulterant drug name | Scientific name | Common name | Part used |
   Description (under 200 words): Drug JSON key `adulterants`, database table `drug___adulterants` (guarded
   `CREATE TABLE IF NOT EXISTS` in `db/ai_import.sql`, and in `db/schema.sql`), Admin add / edit / delete, the public
   page, the search page. Admin rows: none.
4. Rules D1 to D5 and P1 to P5, A1 to A5 of the two files in `0003-context/` in the research brief, validator brief,
   checker (`tools/ai/drugai/description_parts.py`), `wording.json` (`word_limits`), schema, exporter and importer.
5. The section rerun of Liquorice is **not** run here (the merge chat runs it from the demo folder).

## Rules for this ticket

- Keep each file's line endings. Edit only this section's parts of shared files.
- No `setup.ps1`, `migrate.py`, database tests, state re-export or import; no `/rerun-section`.
- Build test-first. Commit on `liq-description`.

## Checklist

- [x] Questions to the owner (one round)
- [x] `0003-context/description.md` and `parts_used.md`
- [x] Tests first (`tests/ai/py/test_description_parts_0003.py`, `tests/web/test_parts_used_page.py`), then: checker,
      `wording.json`, schema, briefs, exporter, importer, database, Admin form, public page, search page
- [x] Commit

## Comments

**22 Dec 2026, owner's answers:**

1. The part's colloquial name goes in the Part used cell, "Part - name"; the table keeps 3 columns.
2. The Description is one text block under 400 words (not the E14.1 element notes).
3. Adulterants only: a new table and Admin sub-form; the old "Adulterants and substitutes" note is dropped, and
   substitutes that are not adulterants are left out.
