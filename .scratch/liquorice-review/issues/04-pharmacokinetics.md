# 04: Pharmacokinetics (the owner's context, §13)

**Needs from:** `ai_research/decisions/context.docx` §13 (no picture), decision record 0003 (the general rules),
0002 E7 and E14.15.

**Branch:** `liq-pharmacokinetics` (from `drug-rules-liquorice`). Reference Drug: Yashtimadhu (Liquorice,
`glycyrrhiza-glabra`, Admin Drug 18).

**Status:** done (on `liq-pharmacokinetics`; nothing imported)

## What the docx asks for

> Describe the Pharmacokinetics of the "whole Drug" first in a table or for its signature phytochemicals (state which
> in each row). Ten headings: Absorption, Bioavailability, Distribution, Plasma protein binding, Biotransformation,
> Effect of first-pass metabolism, Localization / storage, Excretion, Drug clearance, Plasma half-life (t1/2).
> Provide one item per row in the table. The selection of compounds should be based on their pharmacological
> importance, systemic exposure and safety relevance, not merely their abundance in the plant. In the table - First
> show the pharmacokinetics of the Whole-drug. Then - one or two - important phytochemical pharmacokinetics of the
> drug. Never transfer a value from an isolated compound to the whole herbal drug.

So the section stops being heading + notes (E14.15) and becomes a table (which E12-E14 had put out of scope).

## What to build

1. **Decision record** `ai_research/decisions/0003-context/pharmacokinetics.md`: the rules, the older rules replaced
   and the word limit.
2. **The table**, one for the whole section, the ten fixed headings as its first column. Five columns (owner,
   21 Dec 2026): Parameter | Whole drug or phytochemical | Finding | Evidence | Reference.
3. **Search module**: two new columns on `drug___pharmacokinetics`, `subject` and `evidence_level` — guarded
   `ALTER TABLE` in `db/ai_import.sql` and the same columns in `db/schema.sql`, an Admin form field each
   (`pk_subject`, `pk_evidence_level`) and both on the public page. Admin rows keep them empty.
4. **The checker**: `subject` says "Whole drug" or names the phytochemical in full; `evidence_level` is an OCEBM
   label; whole-drug rows before phytochemical rows at each parameter; animal data only where no human study for the
   same parameter and subject; an isolated-compound study only on a phytochemical row.
5. **Brief and validator brief**: the pharmacokinetics part, split out of the shared pharmacokinetics /
   pharmacodynamics bullet.
6. **Word limit**: each Finding under 100 words, registered in `ai_research/wording.json`.

## Rules for this ticket

- Edit only this section's parts of the shared files; other chats edit the same files at the same time.
- Keep each file's line endings (`db/ai_import.sql` is CRLF).
- Never run `setup.ps1`, `migrate.py` or a test that uses the database.
- Build test-first. Commit on `liq-pharmacokinetics`. Import nothing.

## Checklist

- [x] Questions to the owner (one round)
- [x] `0003-context/pharmacokinetics.md`
- [x] Tests first (`tests/ai/py/test_decision_0003_pharmacokinetics.py`, and a page test for the table)
- [x] Checker: subject, evidence label, whole drug first, animal only without a human study, isolated compound
- [x] `wording.json`: the Finding word limit and `subject` as a one-name cell
- [x] Schema, exporter and importer: the two columns
- [x] Database: `db/ai_import.sql` (guarded) and `db/schema.sql`
- [x] Admin form: `pk_subject` and `pk_evidence_level` on the add and edit modals, saved per row
- [x] Public page: the five-column table
- [x] Research brief and validator brief
- [x] The tests that do not use the database are green

## Comments

**21 Dec 2026, owner's answers** (recorded in the decision record):

1. Five columns: Parameter | Whole drug or phytochemical | Finding | Evidence "(RCT, Level 1b)" | Reference; the new
   database columns are `subject` and `evidence_level`.
2. A phytochemical row may rest on the phytochemical measured after the crude drug or extract was given, **or** on
   the isolated compound given on its own; the Finding says which. Whole-drug rows still need the crude drug or an
   extract (E7).
3. Animal data keep E7's rule: only where no human study exists for that parameter and subject, labelled
   `(Animal, Level 5)`.
4. Word limit: each Finding under 100 words.

**21 Dec 2026, done.** Nothing was imported.

- The rerun (`/rerun-section glycyrrhiza-glabra pharmacokinetics <this worktree>`) stopped at its gate step because the
  researcher wrote `pharmacokinetics.json` into the worktree's `ai_research/out`, while the pipeline's `out` is always
  the main demo folder's (`drugai/paths.py`); the validator later wrote its verdicts there too. Both files were moved
  to the demo's `out/sections/glycyrrhiza-glabra/` and the remaining steps were run by hand. Worth a fix in the
  workflow or the agents' prompts (the other section chats' files landed in the right place).
- The section: 17 rows (was 3), subjects Whole drug, Glycyrrhizin (GZ) and Glabridin; gate OK; 35 claims, 34 kept,
  1 blanked (33 sources supported, 0 unsupported, 0 unreachable; one phrase of pharmacokinetics[0].notes[0] was not
  stated by PMC1566785 and was removed).
- Merged into `ai_research/out/validated/glycyrrhiza-glabra.json`; what the section held before is kept in
  `out/sections/glycyrrhiza-glabra/pharmacokinetics.previous-20261221-162306.json`.
- The whole-file check fails on 24 `medical_uses[i]: unexpected key "evidence_level"`: the Medical uses chat merged its
  own rerun into the same shared validated file, and its new column is in its branch's schema, not this one. No other
  problem in any section. The merge chat brings the two schemas together.
- Dry run: it would replace 9 AI rows of batch 81 (3 `drug___pharmacokinetics` rows, 3 notes, 3 `ai_note_source`) with
  the 17 new rows. The insert itself fails until the demo database has the new columns
  (`Unknown column 'subject' in 'field list'`): `db/ai_import.sql` was not run here, as this ticket runs no migration.
