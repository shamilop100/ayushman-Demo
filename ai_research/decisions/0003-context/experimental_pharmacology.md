# Decision record 0003, section 10: Experimental pharmacology (`experimental_pharmacology`)

**Database:** `drug___experimental_pharmacology` · **Source:** the owner's context document, §10, and the owner's answers of 22 Dec 2026 (below). Built in ticket 10 with the other two of Legal status / Experimental / Clinical pharmacology (`legal_experimental_clinical`: this section is the group `experimental_pharmacology`).

This file wins over `ai_research/briefs/research.md` for this section. The general rules (G1-G11) of `../0003-context.md` apply too. Kept: no editorial categories (E14.8), no "Not retrieved" rows (E14.13), no row cited as another row's evidence, no EDA source, nothing invented (G7). The docx's reference site list at its end is dropped.

The fields below are the section's **search module**: a database column, an Admin form field and a column on the public page. Admin rows keep the new columns empty.

## Experimental pharmacology (§10)

The docx: preclinical screening, animal studies, isolated tissue and behavioural assays, organ- or disease-specific
research; bullet points under 250 words; research relevant to Ayurveda, Siddha and Homeopathy; state model,
preparation, dose and result; mark animal and in vitro findings as such; evidence grade, conclusion and a reference in
each point. Owner: the fields are columns, the 250 words are for the whole section.

| Column | Drug JSON field | Database column |
|---|---|---|
| Activity (the finding's subject) | `heading` | `main_heading` |
| Model | `model` (new) | `model` (new) |
| Preparation | `preparation` (new) | `preparation` (new) |
| Dose | `dose` (new) | `dose` (new) |
| Result | the row's note | the note (`notes`) |
| Evidence level | `evidence_level` (new) | `evidence_level` (new) |
| Conclusion | `conclusion` (new) | `conclusion` (new) |
| Reference | the note's source | the note's link (G8 short form) |

| # | Rule | Checker (`tools/ai/drugai/pharmacology_tables.py`) |
|---|---|---|
| X1 | One finding per row (G4): one activity, one model. | `heading` and `model` required; one name in `heading`. |
| X2 | **Model**: in vitro (the cells or tissue) or the animal and species. **Preparation**: the extract or compound tested ("Aqueous root extract", "Glabridin"). **Dose**: with its unit; an animal dose in mg/kg stays apart from any human dose (G6); empty when the source gives none (G7). | `model`, `preparation` required; `dose` optional. |
| X3 | **Evidence level** is the OCEBM label of an animal or in vitro study: `(Animal, Level 5)` or `(In vitro, Level 5)` (G6, answer 1 of 0003). Never a human study type here. | `general_rules.evidence_label_problem`; the type must be Animal or In vitro. |
| X4 | **Conclusion**: one sentence the source supports; no claim beyond the model. | Required. |
| X5 | **Result** (the note) states what was found, with its source (the reference). A finding on how the Drug acts (an enzyme, receptor, transporter) is here, not under Pharmacodynamics 13 (pharmacodynamics P2). Relevance: prefer findings on the Drug's traditional indications, stated in modern terms (G1). | A row with no note, or a note with no source, fails. |
| X6 | **Under 250 words** in the whole section (activity, model, preparation, dose, result, conclusion of all rows together). | `word_limits`, `per: all`. |

## Older rules replaced

| Old rule | Replaced by |
|---|---|
| Brief, `experimental_pharmacology`: one row per finding, heading and note only | X1-X6: model, preparation, dose, evidence level and conclusion are columns; the note is the Result |
| E14.12 / G10 for the new cells | Unchanged: the full name first, "Glycyrrhizin (GZ)" |

## Word limits

| Where | Limit | `wording.json` `word_limits` |
|---|---|---|
| Experimental pharmacology, whole section | 250 words | `experimental_pharmacology\[\d+\]\.(?:heading|model|preparation|dose|conclusion|notes\[\d+\]\.html)`, `per: all` |

## Owner's answers (22 Dec 2026)

1. **Fields:** columns (not labelled text), for the Experimental and Clinical items.
2. **250 words:** for the whole section, not each bullet.
3. **Legal columns:** the Classification Status (column 3) is the 2-3 word searchable one; Common Name shows the Drug's
   common name.
4. **"Not listed":** no row; a `searched` line (E14.13 kept).
