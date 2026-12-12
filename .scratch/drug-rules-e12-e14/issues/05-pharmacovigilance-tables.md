# 05: Pharmacovigilance as tables

**Needs from 0002:** E14.6 (the PV rows of the column table, Severity and Advice values), E14.8, E14.12, E3.

**What to build:** Side effects, Other ADRs, Contraindicated in / with, Precautions in diseases / with other
medicines, Pregnancy and Breast-feeding become tables with their agreed columns, reusing ticket 04's pattern. Advice
takes the fixed values. Toxicity and Elderly/paediatric use stay heading + notes.

**Blocked by:** 04

**Status:** done

- [x] Columns added; Admin form, public page, schema, brief, gate and importer as in 04
- [x] Pregnancy and Breast-feeding: Classification system, Category, Trimester (pregnancy only), Advice, Exposure
- [x] Gate rejects categories not stated by a source (no "working equivalent")
- [x] Tests at the gate, importer and public-page seams

## Comments

**7 Dec 2026, Claude:** Done. `drug___pharmacovigilance` gains `phytochemical`, `severity`, `advice`, `category`,
`trimester`, `exposure` (nullable; `ai_import.sql`, applied with `tools/ai/migrate.py`; `schema.sql`); existing rows keep
NULL. Public page, Admin list, add and edit forms, both save handlers (PHP and Python) and the importer/export follow
ticket 04's pattern. Choices the owner may want to revisit:
- **First column headers:** "Item" (0, 1, 3-6) and "Classification system" (7, 8), as in E14.6; each table keeps its
  green heading above it.
- **Category at the gate (E14.8):** required on a Pregnancy / Breast-feeding row; refused without a source on the row
  or its note, and refused when it is Advice or Severity wording ("Caution", "Not stated"). Whether the source really
  states it is the validator's call (`category` is core: unsupported, the row goes). Invented categories ("working
  equivalent") were already refused by `wording.json`, now also in this cell.
- **Trimester** is free text; Severity and Advice may be blank (the brief asks for "Not stated" for Severity).
- **Admin fixes (E3):** an Admin row at headings 0, 1, 3-8 with an empty column (Trimester and Exposure / preparation
  may stay blank), or a Severity / Advice outside the fixed values, is listed. Every existing Admin pharmacovigilance row at those headings will be listed until the team
  fills its columns; Manjista's "Caution" pregnancy rows also keep their D2 fix.
- **One name per row** no longer applies to the classification system (7, 8), whose full name may contain "and"
  ("Food and Drug Administration (United States)"); found in review.
- **The Admin list** computes its columns inline (the PHP-to-Jinja converter cannot return values from functions).
- The test fixture (`tests/ai/py/fixtures.py::tabled`) fills Manjista's pharmacovigilance rows with columns; the
  example file `ai_research/examples/manjista.json` is unchanged (an export of the Admin rows, which have none yet).
