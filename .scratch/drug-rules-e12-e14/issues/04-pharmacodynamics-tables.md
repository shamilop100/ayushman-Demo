# 04: Pharmacodynamics as tables

**Needs from 0002:** E14.6 (the PD rows of the column table, Evidence, Severity values), E14.12, E3.

**What to build:** Site of therapeutic action, Drug interactions and Food interactions are stored in real columns
and shown as searchable tables on the public page, editable in the Admin. New nullable columns on the
pharmacodynamics table; the first column stays `sub_heading`, Notes stays the note, Evidence comes from the row's
sources. Severity takes the fixed values. The other PD headings stay heading + notes.

**Blocked by:** None (can start immediately)

**Status:** done

- [x] Schema migration adds the columns (demo database and schema file); existing rows unaffected
- [x] Admin form fills the new columns for these three headings
- [x] Public page shows the three headings as tables with the agreed columns
- [x] Drug file schema, research brief and gate: the columns, Severity values, no abbreviations
- [x] Importer writes the columns; Admin rows are never split, only listed as Admin fixes
- [x] Tests at the gate, importer and public-page seams

## Comments

**7 Dec 2026, Claude:** Done. `drug___pharmacodynamics` gains `phytochemical` (Compound / Phytochemical), `effect`,
`mechanism`, `severity` (`ai_import.sql`, applied to the demo database with `tools/ai/migrate.py`; `schema.sql`); the
24 existing rows are unchanged, with NULL in the new columns. Choices the owner may want to revisit:
- **Evidence is not a stored column.** The page shows the row's source from its note's link (the importer writes the
  first source there; further sources stay in the note's "References" line), so nothing is typed into it. For an
  Admin row it is the note's Link / Link Word.
- **Site of therapeutic action keeps a Notes column** (not in E14.6's list), so Admin rows whose content is still in
  the note stay readable.
- **Severity may be blank** at the gate (the brief says to write "Not stated"); a value outside the four is refused.
  Effect and Mechanism may be blank too. A table row's `phytochemical` is required, and it is core for the validator
  (unsupported: the row goes, as the "Whole drug:" note start did).
- **E14.12 is checked only in these table cells** (sub_heading and the new columns): a word with two or more capitals
  and no small letter; `abbreviations_allowed` in `ai_research/wording.json` (empty) lists accepted ones.
- **Admin fixes (E3):** an Admin row at headings 1, 6 or 7 with any empty column, or a Severity outside the four.
  Today all Admin interaction rows (Drugs 1, 2, 24, 1181, 1182) will be listed.
- The PHP pages were changed too (public and Admin), so the comparison tests still compare like with like.
