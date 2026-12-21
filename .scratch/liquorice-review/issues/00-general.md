# 00: General rules of the owner's context (decision record 0003) and the section rerun

**Needs from:** `ai_research/decisions/context.docx` (the "Rules" part, §1 Names, §4 Origin, §5 Family; the reference
site list at the end is dropped), decision record 0002 (E14, E15).

**Branch:** `liq-general` (from `drug-rules-liquorice`). The section chats (one per docx section) branch from it.

**Status:** done (on `liq-general`; nothing imported)

## What to build

1. **Decision record 0003** (`ai_research/decisions/0003-context.md`): the docx wins over older rules. It holds the
   general rules, §1 Names, §4 Origin, §5 Family, and the list of the older rules it replaces:
   - E14.1 (Description: no part used, under 400 words);
   - E14.4 (classical indications written "Jwaram-Fever");
   - E14.5 (company: Generic, OTC, POM or empty; Brand name becomes Generic name);
   - E14.11 (Adulterants get their own table);
   - E14.12 and E10 (evidence level written "(RCT, Level 1b)", with the OCEBM levels);
   - E15.6's order (by system, then formulations where the Drug is the major ingredient first, then by quantity;
     Main / Minor still recorded).

   Kept: E14.8 (no editorial categories), E14.13 (no "Not retrieved" rows), no row-to-row references as evidence, no
   EDA. The folder `ai_research/decisions/0003-context/` is for the section chats' own parts (`<section>.md`).
2. **The general rules as shared pieces** in the research brief, the validator brief, the checker and `wording.json`:
   - professional language;
   - banned vague terms: "blood purifier", "stomach problems", "liver problems", "eye diseases", "throat diseases",
     "cancer";
   - OCEBM evidence labels;
   - short references: Journal, year, PMID or DOI; classical texts as [A.H, C-12, S-56];
   - every Pharmacokinetics, Pharmacodynamics and Pharmacovigilance row says "whole drug" or names its phytochemical;
   - compounds written "Glycyrrhizin (GZ)", full name first;
   - one item per row;
   - a word-limit check that fails, where the section chats register their own limits.
3. **The section rerun.** For one Drug and one section:
   1. research the section (drug-researcher, Sonnet) with the current rules;
   2. validate only that section's claims;
   3. put the section into the Drug's validated file;
   4. run the checker on the whole file (problems in other sections are reported but do not block);
   5. dry-run the import;
   6. import, replacing only that section's AI rows from its earlier batch (Liquorice is the fill of Admin Drug 18,
      batch 81), undoable per section.

   Admin rows never change. Output goes to `ai_research/out/sections/<drug>/<section>.json`. No Research cost is
   recorded. How to run it is in `ai_research/README.md`; the section chats follow that.

## Rules for this ticket

- Keep each file's line endings.
- Never run `setup.ps1`, because it wipes the imports.
- Build test-first.
- Commit on `liq-general`.
- Import nothing.

## Checklist

- [x] Questions to the owner (one round) where the docx is unclear
- [x] `0003-context.md` and the `0003-context/` folder
- [x] Checker and `wording.json`: OCEBM labels, short references, whole drug or phytochemical, "Name (ABBR)", one item
      per row, word limits, vague terms
- [x] Research brief and validator brief: the general rules
- [x] Section rerun: claims of one section, merge, whole-file check with other sections reported, importer
      `--replace-section`, undo per section, workflow, README
- [x] Full test suite green

## Comments

**21 Dec 2026, owner's answers** (recorded in decision record 0003):

1. OCEBM levels: use the fixed OCEBM 2009 table, and the checker refuses a level that does not match the study type.
   - SR/MA: 1a, 2a or 3a.
   - RCT: 1b, or 2b for a poor-quality trial.
   - NRCT: 2b.
   - Cohort: 2b, or 4 for a poor study.
   - Case-control: 3b, or 4.
   - Case series and case report: 4.
   - Expert opinion, animal and in vitro: 5.
2. Classical short form: [A.H, C-12, S-56] means text, sthana-chapter, shloka. The text abbreviations go in
   `wording.json`, and the owner extends them.
3. AYUSH terms: built here as a shared piece.
   - They are allowed only in Medical uses, each followed by "-English".
   - They are refused everywhere else, except in a formulation's own name.
   - Dosage form notes lose their exception.
4. "Cancer" is refused only when it is the whole cell, so "Breast cancer" passes.

**21 Dec 2026, done.**

- Rerun: `/rerun-section <drug slug> <section> [code folder]` (ai_research/README.md, "Section rerun"). Then
  `import_drugs.py ai_research\out\validated --replace-section <section> --drug <id>`, after its dry run.
- A dry run on Liquorice medical_uses (Drug 18) would replace 70 AI rows of batch 81. Nothing was imported.
- Left to the section chats:
  - Medical uses: the "RCT · " reference prefix, and Reliability → Evidence Level.
  - E14.1 (Description), E14.5 (Dosage forms), E14.11 (Part used), and the order of E15.6 (Formulations).
  - Their word limits.
