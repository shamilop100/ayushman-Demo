# 02: Pharmacovigilance (§15 of the owner's context)

**Needs from:** `ai_research/decisions/context.docx` §15 and pictures 2-7 (contraindicated in / with, precautions in /
with, pregnancy, breast-feeding); decision record 0003 (general rules, built in 00).

**Branch:** `liq-pharmacovigilance` (from `drug-rules-liquorice`)

**Status:** in progress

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
- [ ] Section rerun on Liquorice (dry run only)

## Comments

**21 Dec 2026, owner's answers:**

1. Severity or category: the fixed list (above).
2. Pregnancy and Breast-feeding: allow human-study rows next to the classification-system rows; never an editorial
   row.
3. A pharmacovigilance row resting on a study carries its evidence label in the reference.
