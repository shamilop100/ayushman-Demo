# 02: Pharmacovigilance (§15 of the owner's context)

**Needs from:** `ai_research/decisions/context.docx` §15 and pictures 2-7 (contraindicated in / with, precautions in /
with, pregnancy, breast-feeding); decision record 0003 (general rules, built in 00).

**Branch:** `liq-pharmacovigilance` (from `drug-rules-liquorice`)

**Status:** done (on `liq-pharmacovigilance`; nothing imported)

## What to build

The rules are in `ai_research/decisions/0003-context/pharmacovigilance.md` (P1-P13).

1. Severity or category: the fixed list Mild, Mild to moderate, Moderate, Moderate to severe, Severe,
   Contraindicated, Not recommended, Precaution, Not stated. It is used at headings 0, 1 and 3-6, in the checker, the
   Admin form and the Admin fixes. Pharmacodynamics keeps its own list.
2. Evidence / reference: a journal article on a table row starts with its evidence label, e.g.
   "(SR/MA, Level 1a) J Hypertens 2017, PMID 28660884".
3. Pregnancy and Breast-feeding: classification-system rows and human-study rows; letters written "Category C",
   Hale's levels "L3"; no animal study rows.
4. Toxicity and Elderly / paediatric use: one row for each bullet point, under 250 words each. They are registered in
   `wording.json` (new optional `heading` key) and shown as bulleted lists.
5. No row cites another row.
6. Public page and Admin: "Severity or category" and "Evidence / reference" headers.
7. No new columns: all the columns are reused (`severity` VARCHAR(20) fits).

## Rules for this ticket

- Keep each file's line endings.
- Never run `setup.ps1`, `migrate.py` or a test that uses the database.
- Build test-first.
- Commit on `liq-pharmacovigilance`.
- Import nothing.

## Checklist

- [x] Questions to the owner (one round)
- [x] `0003-context/pharmacovigilance.md`
- [x] Checker and `wording.json`
- [x] Research brief and validator brief
- [x] Admin form, Admin fixes, public page
- [x] Tests that don't use the database green
- [x] Section rerun on Liquorice (dry run only)

## Comments

**21 Dec 2026, owner's answers:**

1. Severity or category: the fixed list (above).
2. Pregnancy and Breast-feeding: allow human-study rows next to the classification-system rows; never an editorial
   row.
3. A pharmacovigilance row resting on a study carries its evidence label in the reference.

**21 Dec 2026, section rerun (nothing imported):**

- **Researched and validated:** 34 rows. 33 kept. The LactMed breast-feeding row was blanked because the validator
  could not open the LactMed page (NCBI browser check).
- **Merged** into `ai_research/out/validated/glycyrrhiza-glabra.json`. The section's earlier version is in
  `out/sections/glycyrrhiza-glabra/pharmacovigilance.previous-20261221-164900.json`.
- **Pharmacovigilance passes the checker** on the whole file. The file fails only on other chats' work: `medical_uses`
  rows with `evidence_level`, and `pharmacokinetics` rows with `subject` and `evidence_level`. Those are keys this
  branch's schema does not know yet, plus their own rules.
- **Dry run:** with this branch's schema the importer refuses the file for those keys. On a copy without them, the dry
  run would replace 79 AI rows of batch 81: `drug___pharmacovigilance` 21, `notes` 23, `ai_note_source` 35.
  The import command, after the merge:
  `import_drugs.py ai_research\out\validated --replace-section pharmacovigilance --drug 18`.
- **Rerun from a worktree session:** agents may not write to the main demo folder with their file tools. The
  researcher wrote its file in the worktree and it was moved by hand. For this run only, the workflow copy had the
  validator write in the worktree and a command move each verdicts file. `.claude/workflows/rerun-section.js` itself
  is unchanged.
- **Left open:**
  - Hale's L1-L5 is a commercial book and is not in `sources.json`, so L-levels will be rare.
  - Strandberg 2001 and Räikkönen 2009 were left out, because their abstracts name no study design for the evidence
    label.
  - LactMed is unreachable to the validator.

