# 03: Pharmacodynamics (owner's context §14, decision record 0003)

**Needs from:** `ai_research/decisions/context.docx` §14 and its picture `context-image-1.png` (Site of therapeutic
action: SLNO | Site | Compound | Effect | Evidence), decision record 0003 (general rules), decision record 0002 (E14.6
tables, E15.2 "Not stated", E15.4 preclinical findings).

**Branch:** `liq-pharmacodynamics` (from `drug-rules-liquorice`).

**Status:** built on `liq-pharmacodynamics`; nothing imported

## What §14 asks, and what was already built

Already built by 0002 E14.6 and kept: Site of therapeutic action, Drug interactions and Food interactions are tables;
the database columns `phytochemical` (Compound / Phytochemical involved), `effect`, `mechanism` and `severity` of
`drug___pharmacodynamics`, their Admin form fields and their page columns ("search module"). Every row says whole drug
or names its phytochemical (0003 G5). **No new database column is needed.**

New in §14:

1. **Interaction Severity** (Drug and Food interactions, 6 and 7) takes the docx's wording: `Avoid`, `Caution`,
   `Monitor` or `Not stated` (one value; "Avoid or monitor" takes `Avoid` and the rest goes in Notes). Mild, Moderate
   and Severe stay for pharmacovigilance only.
2. **Thirteen headings.** Preclinical Pharmacological Findings (heading 13, 0002 E15.4) is not one of them: research no
   longer writes it; an animal or laboratory finding goes to Experimental pharmacology (§10). The checker refuses a
   research row at 13 and no `searched` line is asked for it. Admin rows and rows already imported stay and are shown.
3. **Exact columns on the public page** (0003 G9):
   - Site of therapeutic action: SLNO | Site | Compound | Effect | Evidence (no Notes column);
   - Drug interactions: SLNO | Interacting drug | Phytochemical involved | Mechanism | Severity | Notes;
   - Food interactions: SLNO | Food | Phytochemical involved | Mechanism | Severity | Notes;
   - the interaction Notes cell shows the note's text, then the row's short reference in brackets (no Evidence column).
4. **Heading 5** is shown as "Relative Efficacy and Potency" on the page and in the Admin dropdowns; the stored
   `main_heading` ("Relative Efficiency and Potency") does not change.

No word limits in §14.

## Owner's answers (21 Dec 2026)

1. Severity: Avoid / Caution / Monitor / Not stated, as the docx examples.
2. Heading 13: dropped for new research; findings go to Experimental pharmacology.
3. Columns: exactly the docx.
4. Heading 5: renamed on the page and in the Admin dropdowns only.

## Checklist

- [x] `ai_research/decisions/0003-context/pharmacodynamics.md`
- [x] Checker: interaction Severity values; heading 13 refused and not a target
- [x] Admin fixes list: an interaction Severity outside the new values
- [x] Research brief, validator brief, schema descriptions, research-drugs fix prompt
- [x] Admin form: Severity options, heading 5 label; save keeps an older value on edit
- [x] Public page: the docx columns, heading 5
- [x] Tests that do not use the database green
- [ ] Commit on `liq-pharmacodynamics`
- [ ] `/rerun-section glycyrrhiza-glabra pharmacodynamics <worktree>` (dry run only)
