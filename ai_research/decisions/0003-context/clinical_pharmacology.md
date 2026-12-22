# Decision record 0003, section 11: Clinical pharmacology (`clinical_pharmacology`)

**Database:** `drug___clinical_pharmacology` · **Source:** the owner's context document, §11, and the owner's answers of 22 Dec 2026 (below). Built in ticket 10 with the other two of Legal status / Experimental / Clinical pharmacology (`legal_experimental_clinical`: this section is the group `clinical_pharmacology`).

This file wins over `ai_research/briefs/research.md` for this section. The general rules (G1-G11) of `../0003-context.md` apply too. Kept: no editorial categories (E14.8), no "Not retrieved" rows (E14.13), no row cited as another row's evidence, no EDA source, nothing invented (G7). The docx's reference site list at its end is dropped.

The fields below are the section's **search module**: a database column, an Admin form field and a column on the public page. Admin rows keep the new columns empty.

## Clinical pharmacology (§11)

The docx: a short evidence-based note on how the drug behaves in the human body and how to use it safely and
effectively; bullet points under 250 words; condition / outcome, subject, preparation, route, evidence base, summary of
findings, evidence grade, basis for grade, conclusion, reference.

| Column | Drug JSON field | Database column |
|---|---|---|
| Condition / outcome | `heading` | `main_heading` |
| Subject | `subject` (new) | `subject` (new) |
| Preparation | `preparation` (new) | `preparation` (new) |
| Route | `route` (new) | `route` (new) |
| Evidence base | `evidence_base` (new) | `evidence_base` (new) |
| Summary of findings | the row's note | the note (`notes`) |
| Evidence grade | `evidence_level` (new) | `evidence_level` (new) |
| Basis for grade | `grade_basis` (new) | `grade_basis` (new) |
| Conclusion | `conclusion` (new) | `conclusion` (new) |
| Reference | the note's source | the note's link |

| # | Rule | Checker |
|---|---|---|
| C1 | Human evidence only; a trial with published results (E6.1, D4 unchanged: every human study also gives a Pharmacological medical use; the three registries are searched every time). | Unchanged. |
| C2 | **Subject**: who was studied ("Adults with functional dyspepsia, 100 subjects"). **Preparation** and **Route** ("Oral"). **Evidence base**: the study design and size ("Randomised, double-blind, placebo-controlled trial, 30 days"). | All four required. |
| C3 | **Evidence grade** (`evidence_level`): the OCEBM label of a human study type, `(RCT, Level 1b)`; never Animal, In vitro or EO. | Type must be one of SR/MA, SR, MA, RCT, NRCT, Coh, CC, CS, CR. |
| C4 | **Basis for grade**: why that level (design, blinding, size, risk of bias), in one sentence. **Conclusion**: one sentence. | Required. |
| C5 | **Summary of findings** (the note) with its source (the reference). | A row with no note, or a note with no source, fails. |
| C6 | **Under 250 words** in the whole section (condition, subject, preparation, route, evidence base, summary, basis for grade, conclusion of all rows). | `word_limits`, `per: all`. |

## Older rules replaced

| Old rule | Replaced by |
|---|---|
| Brief, `clinical_pharmacology`: heading and note only | C1-C6: the §11 columns |
| E14.12 / G10 for the new cells | Unchanged: the full name first, "Glycyrrhizin (GZ)" |

## Word limits

| Where | Limit | `wording.json` `word_limits` |
|---|---|---|
| Clinical pharmacology, whole section | 250 words | `clinical_pharmacology\[\d+\]\.(?:heading|subject|preparation|route|evidence_base|grade_basis|conclusion|notes\[\d+\]\.html)`, `per: all` |

## Owner's answers (22 Dec 2026)

1. **Fields:** columns (not labelled text), for the Experimental and Clinical items.
2. **250 words:** for the whole section, not each bullet.
3. **Legal columns:** the Classification Status (column 3) is the 2-3 word searchable one; Common Name shows the Drug's
   common name.
4. **"Not listed":** no row; a `searched` line (E14.13 kept).
