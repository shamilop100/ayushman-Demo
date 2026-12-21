# 07: Natural contents (`natural_content`, `natural_content_notes`), owner's context §8

**Status:** ready-for-human (built on `liq-natural_content`; waits for the merge chat's rerun)

Rules: `ai_research/decisions/0003-context/natural_content.md` (N1-N8). Reference Drug: Yashtimadhu (Liquorice, Admin
Drug 18).

- [x] At most 10 Major Nutrients/Chemicals and 12 Major Phyto Chemicals (checker, importer cap, Admin count)
- [x] Both tables ordered by importance (brief, validator brief)
- [x] Range/Value an amount with its unit, or empty (checker)
- [x] Every row has a sourced note (checker, validator brief)
- [x] General note: bullet points only, each under 200 words (checker, brief, page wrapper is a `div`)
- [x] "Glycyrrhizin (GZ)" in the cells (already the general rule G10; test added)
- [x] Tests: `tests/ai/py/test_natural_content_0003.py`, `test_check_research.py` (no database)
- [ ] Not done here (the merge chat): the section rerun of Liquorice `natural_content`, importing it

## Comments

**22 Dec 2026, Claude:** No new column (the six columns existed), so no `ALTER TABLE`. The 200-word limit is per bullet
and lives in `natural_content.py`, not in `wording.json` `word_limits` (that list counts a whole cell). Existing Drugs
with a `<p>` general note fail the gate on the next section rerun until the note is written as bullets.
