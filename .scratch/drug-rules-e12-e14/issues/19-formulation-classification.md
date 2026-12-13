# 19: Main, Minor or Unclassified formulations

**Needs from 0002:** E15.6 (replaces E14.9's "main = named after the Drug"; E3 for Admin rows).

**What to build:** each formulation carries a **classification** (Main, Minor, Unclassified) and, separately, its
**relationship** to the Drug (named after it, or contains it as an ingredient). Main or Minor only when an
authoritative source states it, with that source stored; otherwise Unclassified. Never from the name or popularity.
No formulation is dropped for an unknown classification. Order on the page: Main, Unclassified, Minor; limit 8 per
system. The AFI index's `main: true` becomes "named after" only.

Today the research brief (AFI section) and the importer call a formulation named after the Drug "main" and note the
others "Minor ingredient; role not described". Both change.

**Blocked by:** None (can start immediately)

**Status:** done

- [x] Storage: two nullable columns on the formulations table (classification, relationship), Admin form, public page
- [x] Schema, research brief (AFI section), validator brief, gate (a Main / Minor without a stating source fails)
- [x] Repair of AI-imported formulations of the Drugs already imported: Unclassified + relationship, recorded so undo
  restores them; Admin rows untouched, listed on the Admin fixes report (E3)
- [x] Tests: gate, importer (import, repair, undo), public page order

## Comments

**13 Dec 2026, Claude Code:** Done. Each formulation has `classification` (Main, Minor, Unclassified),
`classification_source` and `relationship` (Named after the Drug, Contains it as an ingredient): new nullable columns
on `drug___important_formulations` (`db/ai_import.sql`, `db/schema.sql`), applied to the shared demo database with
`tools\ai\migrate.py`. The decision record asks that every Main or Minor stores its source and citation, so there is a
third column, `classification_source` ("Label (url)", like `refrence`); a note was not used because the page joins
each note into its own row, so a second note would show the formulation twice.

- Gate: Main or Minor only with a `classification_source`, never one on an Unclassified row; a relationship; Main,
  then Unclassified, then Minor in each system; no "Minor ingredient" note (E14.9's order and note are gone). The
  validator judges the classification as its own claim (`important_formulations[i].classification`); unsupported or
  not counting, the formulation stays, Unclassified.
- AFI lookup: `relationship` and `"classification": "Unclassified"` instead of `main` (the committed index keeps its
  `main` key, documented as "named after" only). It still lists the formulations named after the Drug first; the brief
  uses that order, then the amount, to pick 8 of more.
- Importer: a missing or unsourced classification is stored as Unclassified. `import_drugs.py --repair` makes the AI
  formulations imported before this Unclassified, gives each its relationship (by the AFI index's name rule against
  the Drug's names) and empties E14.9's "Minor ingredient; role not described" note, undoably; it lists the Admin
  formulations of those Drugs that lack a classification or relationship (Admin fixes, E3), as an import of an
  existing Drug now does. Today's demo database has no AI formulations, so the repair finds nothing.
- Public page and Admin list: Main, then Unclassified (an unclassified Admin row too), then Minor in each system, with
  Classification (and its source) and Relationship columns; the Admin add and edit forms set them.

For the owner: the page shows every formulation; the limit of 8 per system is checked on research files only (Admin
rows are never hidden). Say if the page should also stop at 8.

**13 Dec 2026, review (Claude Code):** The Admin add and edit forms now refuse a Main or Minor without a
classification source (E15.6 requires one): the page says so and nothing is saved. The public page shows an Admin Main
or Minor that has no source as Unclassified, and lists it with the Unclassified ones; display only, the row is never
changed and stays on the Admin fixes report (E3). The AFI index's key is now `named_after` (was `main`).

**13 Dec 2026, owner's answer (Claude Code):** the public page keeps showing every formulation; the limit of 8 per
system applies to research files only (recorded in E15.6).
