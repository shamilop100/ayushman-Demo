# 16: Accepted abbreviations "UPI" and "LDL"

**Needs from 0002:** E15.3 (and E14.12).

**What to build:** "UPI" and "LDL" may stay in table cells ("7-11 kernels (UPI)", "LDL cholesterol lowering").
They go in `abbreviations_allowed` in `ai_research/wording.json`, which the owner extends. The gate's abbreviation
check, today on the pharmacology tables only, covers every table cell as E14.12 says, minus the accepted list.

**Blocked by:** None (can start immediately)

**Status:** done

- [x] `wording.json`: `abbreviations_allowed` holds "UPI", "LDL"
- [x] Gate: abbreviation check on every table cell (medical uses, dosage forms, lab values ... ), accepted ones pass
- [x] Research brief: names the list
- [x] Gate tests: "LDL cholesterol lowering" passes, an unlisted abbreviation in a medical-uses cell fails

## Comments

13 Dec 2026 (Claude Code): done. `abbreviations_allowed` in `ai_research/wording.json` holds "UPI" and "LDL". The
gate's abbreviation check (`wording.abbreviation_problems`, `table_cells` in `tools/ai/drugai/wording.py`) now covers
every content cell of the list tables (parts used, natural contents, medical uses, dosage forms, food forms, important
formulations, lab values, legal status) as well as the pharmacology tables it covered before. Not checked: notes,
names (product, brand, company, formulation name, as for the other wording rules) and the heading + notes rows. A Roman
numeral after a word ("Type II", "Vol. III", "Appendix II") is no abbreviation; alone or first in a cell ("IV") it
still is. The research brief has a writing rule naming the list, and its examples are now written in full: the
classical dose "3-6 g (Ayurvedic Pharmacopoeia of India)" (was "3-6 g (API)"), the IUCN authority "International Union
for Conservation of Nature Red List (category via the Global Biodiversity Information Facility)". So that E12 keeps
working on authorities written in full, its official-source check (`OFFICIAL_SOURCES` in `research.py`) now knows each
authority by its full name as well as its abbreviation. Tests: `test_decision_0002.py` (gate on "LDL cholesterol
lowering" and "BPH", every table cell, Roman numerals), `test_check_research.py` (E12 rows written in full).

For the owner:
- **"API"** is not on the list (E15.3 names only UPI and LDL), so a dose written "3-6 g (API)" now fails. The earlier
  runs wrote it in 36 cells (Musta 16, Manjista 14, Ashoka 6). If "(API)" should stand like "(UPI)", add "API" to the
  list.
- Other abbreviations the current outputs have in cells, all refused today: Almond "US Food and Drug Administration,
  21 CFR 182.20" (US, CFR); Ashoka IUCN; Musta BMI, RCT, UV, CYP3A4; Manjista RA-VII and RA-V (compound names with
  no longer form), UV; Amalaki LC-MS. Add any you accept; the rest are written in full on a rerun.
- The Manjista example (`ai_research/examples/manjista.json`, the Admin's record) has the authority "CAMP"; the test
  fixtures write it in full ("Conservation Assessment and Management Prioritisation"). The Admin's row is unchanged.

13 Dec 2026 (owner's answer): accept "API", "IUCN", "CFR" and "CYP3A4" (added to `abbreviations_allowed`); write BMI,
RCT, UV and LC-MS in full; "RA-V" / "RA-VII" get the compound's full name (0002 E15.3).
