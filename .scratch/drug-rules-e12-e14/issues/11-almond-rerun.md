# 11: Almond and Liquorice full run, dry run, owner review

**Needs from 0002:** all of E1-E15; the E12-E14 rollout line and E15.7.

**What to build:** Almond (*Prunus dulcis*, not in the demo since the 13 Dec reset) and Liquorice (*Glycyrrhiza glabra*, the demo's Admin Drug 18
"Yashtimadhu", Malayalam ഇരട്ടി മധുരം) are researched from scratch under E12-E15 (workflow task text updated for the
new rules), validated, dry-run imported and shown to the owner. List: `ai_research/drugs/almond-liquorice-e15.txt`.
Import only after the owner approves: Almond as a new Drug, Liquorice as a fill of Drug 18 (Admin rows untouched,
E2). The other Drugs follow only after that approval (a new ticket).

**Blocked by:** 14, 15, 16, 17, 18, 19 (01-10 done)

**Status:** ready-for-human (imported 14 Dec, batch 81; the owner checks the public pages)

- [x] Almond E12-E14 run (7 Dec) completed and reviewed by the owner: answers in 0002 E15
- [x] Workflow task text updated for E15
- [x] Almond and Liquorice each complete the whole pipeline (gate, validator, second look, Admin check); Liquorice run
  twice (the first without its API monograph, see the 13 Dec comments)
- [x] Dry-run report for both shown to the owner; Almond compared with the 7 Dec run and the owner's review points
- [x] Imported only on approval (Almond new Drug; Liquorice fill of Drug 18; undo with `--undo <batch> --drug <id>`)
- [ ] Public pages checked: description, notes, pharmacology tables, preclinical findings, lab values, formulations,
  legal status

## Comments

7 Dec 2026 (Claude Code): workflow fix prompt updated for E12 and E14; Almond rerun from scratch (list
`ai_research/drugs/almond-e12-e14.txt`): 178 claims, 176 kept, 2 blanked. Report for the owner, with the dry run and
the comparison with `Almond_review.md`: `ai_research/out/compare/almond-2026-12-07-e12-e14.md`. Import replaces round
4's Drug 1182: `--undo 1346 --drug 1182`, then import the file. Open point for the owner: description stem and leaves
are `searched` (POWO 403). Unrelated: 4 tests in `test_import_drugs.py` fail because the demo DB's Manjista no longer
has placeholder rows (round 4 replaced them), so it is `skipped-complete` instead of `filled`.

12 Dec 2026 (Claude Code): ticket 12 adds `--replace`: on approval, import the Almond file with
`import_drugs.py <folder> --replace 1182 --dry-run`, then without `--dry-run`. Almond keeps id 1182 (and its URL).

13 Dec 2026 (Claude Code): the owner answered the 7 Dec report's points (0002 E15): flora sources allowed (14),
"Not stated" only after the source was read (15), "UPI" and "LDL" accepted (16), preclinical findings apart from
drug interactions (17), material and regulatory scope (18), Main / Minor / Unclassified formulations (19). Liquorice
added to this run. The 7 Dec Almond file is not imported: Almond is run again after 14-19.

13 Dec 2026 (Claude Code): the owner ran `setup.ps1`, which rebuilt `ayushman_demo` from `db/` (25 seed Drugs, empty
import tables). Earlier imports are gone: Almond 1182, Musta 1181 and the AI rows of Ashoka, Manjista, Amalaki and
Nirgundi. The owner chose to keep the fresh database (the 12 Dec backup in `..\demo-db-backups\` was not restored).
Almond is therefore imported as a new Drug, not with `--replace 1182`; Musta and the four fills stay out until they
are run again (a later ticket).

13 Dec 2026 (Claude Code): the gate's fix prompt in the workflow now names E15.1-E15.5. `demo_drugs_state.json`
exported again from the rebuilt database (Drug 18 unchanged). The 7 Dec Almond files were removed from `out/` (kept in
git at b11cc57), and both Drugs were run from scratch. Almond: 173 claims, 173 kept. Liquorice: 267 claims, 264 kept,
3 blanked. Pipeline fix: `note_text` joins paragraphs with a space, so the E5 second look sees a note of two paragraphs
as two sentences (Almond's flowers, fruit and distribution notes had been blanked). Dry run: Almond imported, Drug 18
filled, nothing invalid. Report for the owner: `ai_research/out/compare/almond-liquorice-2026-12-13-e15.md`. Open
points there: the API PDFs no longer match the API index's file names, so Liquorice was researched without its API
monograph (proposed: fix the names, rerun Liquorice before import); empty Advice / Severity cells where the source
states "not recommended" or "serious". Not imported.

13 Dec 2026 (Claude Code), later: on the owner's instruction the five API PDFs in `ai_research/library/api/` were
renamed from `API-PART1-Vol-N.pdf` to the index's `API-Vol-N.pdf`, and Liquorice was researched again from scratch
(first run kept in git at 639fbf2). Liquorice now: 236 claims, 222 kept, 14 blanked; 47 API citations (7 Ayurvedic
uses with the API dose 2-4 g, powder dosage form, 8 lab values, Sanskrit name). Dry run: Almond imported, Drug 18
filled (names 0, 2, 4, 5, 6 and every section), nothing invalid. Report updated:
`ai_research/out/compare/almond-liquorice-2026-12-13-e15.md`. Open for the owner: empty Advice / Severity cells where
the EMA monograph says "not recommended" or "serious"; no Hindi name (its Devanagari source gives no language).
Not imported.

14 Dec 2026 (Claude Code): imported on the owner's approval, batch 81: Almond as Drug 155, Liquorice as a fill of
Drug 18 (2 demo placeholders replaced). Report: `ai_research/out/import-reports/almond-liquorice-e15.txt`. Undo:
`--undo 81` (both) or `--undo 81 --drug 155` / `--drug 18`. Left: the owner's check of the public pages.
