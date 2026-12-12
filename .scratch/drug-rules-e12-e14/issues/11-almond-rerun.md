# 11: Almond full rerun, dry run, owner review

**Needs from 0002:** all of E1-E14; the E12-E14 rollout line.

**What to build:** Almond is researched again from scratch under E12-E14 (workflow task text updated for the new
rules), validated, dry-run imported and shown to the owner. Import only after the owner approves. The other Drugs
follow only after that approval (a new ticket).

**Blocked by:** 01, 02, 03, 04, 05, 06, 07, 08, 09, 10

**Status:** ready-for-human (waiting for the owner's approval to import)

- [x] Almond rerun completes the whole pipeline (gate, validator, second look, Admin check)
- [x] Dry-run report shown to the owner, compared with the owner's Almond review points
- [ ] Imported only on approval (undo one Drug with `--undo <batch> --drug <id>` if needed)
- [ ] Public page checked: description, notes, pharmacology tables, lab values, formulations, legal status

## Comments

7 Dec 2026 (Claude Code): workflow fix prompt updated for E12 and E14; Almond rerun from scratch (list
`ai_research/drugs/almond-e12-e14.txt`): 178 claims, 176 kept, 2 blanked. Report for the owner, with the dry run and
the comparison with `Almond_review.md`: `ai_research/out/compare/almond-2026-12-07-e12-e14.md`. Import replaces round
4's Drug 1182: `--undo 1346 --drug 1182`, then import the file. Open point for the owner: description stem and leaves
are `searched` (POWO 403). Unrelated: 4 tests in `test_import_drugs.py` fail because the demo DB's Manjista no longer
has placeholder rows (round 4 replaced them), so it is `skipped-complete` instead of `filled`.

12 Dec 2026 (Claude Code): ticket 12 adds `--replace`: on approval, import the Almond file with
`import_drugs.py <folder> --replace 1182 --dry-run`, then without `--dry-run`. Almond keeps id 1182 (and its URL).
