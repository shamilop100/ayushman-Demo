# Decision record 0003: §15 Pharmacovigilance

**Decided by:** the owner's context document (§15 and pictures 2-7) and the owner's answers of 21 Dec 2026
**Key:** `pharmacovigilance` (`drug___pharmacovigilance`, notes context `PHARMACOVIGILANCE`)
**Wins over:** `ai_research/briefs/research.md` and decision record 0002 (E14.6) for this section. The general rules
of `../0003-context.md` hold too (G5 whole drug or phytochemical, G6 evidence labels, G10 "Glycyrrhizin (GZ)").

The pictures give the columns only. Their rows are not rules: the "working equivalent (editorial)" rows, the "Not
retrieved / Left empty" rows, the "rows 5-7" evidence and the Egyptian Drug Authority (EDA) sources stay refused.

## Rules

| # | Rule | How the pipeline applies it |
|---|---|---|
| P1 | **Ten headings**, as before: 0 Side effects, 1 Other ADRs, 2 Toxicity / overdose, 3 Contraindicated in (diseases or symptoms), 4 Contraindicated with (other medicines), 5 Precautions / warnings in diseases, 6 Precautions / warnings with other medicines, 7 Pregnancy, 8 Breast-feeding, 9 Elderly / paediatric use. Each block says whether it describes the whole drug or a named phytochemical (G5). | Unchanged `index` 0-9. |
| P2 | **Side effects (0) and Other ADRs (1)** are tables: SLNO, Item, Phytochemical or whole drug, Severity or category, Evidence / reference, Notes. No Advice column. | `sub_heading`, `phytochemical`, `severity`. |
| P3 | **Contraindicated in / with (3, 4) and Precautions in diseases / with other medicines (5, 6)** are the same tables plus Advice: SLNO, Item, Phytochemical or whole drug, Severity or category, Advice, Evidence / reference, Notes. | `advice`: Avoid, Caution, Monitor or Not stated (unchanged). |
| P4 | **Severity or category** takes one of a fixed list (owner's answer 1): Mild, Mild to moderate, Moderate, Moderate to severe, Severe, Contraindicated, Not recommended, Precaution, Not stated. It is written only as the source states it. The source's own wording takes the value that matches it without making it stronger ("Concomitant use not recommended" and "Advised against" are Not recommended; "Use with caution" is Precaution). The exact words go in the Notes. If the source gives no value, leave it empty: the validation writes Not stated (E15.2, kept). | `research.PV_SEVERITIES` (`export.PV_SEVERITIES`); checker, Admin form select, Admin fixes list. Pharmacodynamics keeps its own list (Mild, Moderate, Severe, Not stated). |
| P5 | **Phytochemical or whole drug:** "Whole drug" or the compound, its full name first ("Glycyrrhizin (GZ)", G10). | Unchanged. |
| P6 | **Evidence / reference** is shown from the row's sources. A journal article (a PubMed, PMC or DOI source) on a table row (0, 1, 3-8) starts with its evidence label (owner's answer 3): "(SR/MA, Level 1a) J Hypertens 2017, PMID 28660884". The level must be the one for that study type (G6). Monographs and safety databases keep their short names ("EMA/HMPC/571119/2010", "MSKCC", "LactMed"). | `research.pharmacovigilance_evidence_problems`; `general_rules.reference_label_problem` accepts the label before "Journal year, PMID". The validator judges the study type. |
| P7 | **Pregnancy (7):** SLNO, Classification system, Category, Trimester, Advice, Exposure / preparation, Evidence / reference, Notes. **Breast-feeding (8):** the same without Trimester. | `sub_heading`, `category`, `trimester` (7 only), `advice`, `exposure`. |
| P8 | **Two kinds of Pregnancy and Breast-feeding rows** (owner's answer 2). (a) **A classification system** in full (Food and Drug Administration (United States), Therapeutic Goods Administration (Australia), European Medicines Agency (Committee on Herbal Medicinal Products), LactMed, Hale's Medications and Mothers' Milk, National Formulary of India ...) and the category that system's source gives this Drug. (b) **A human study**, its type in full ("Cohort study", "Case-control study", "Case report"), and in Category the finding the study reports ("Shorter gestation", "Glycyrrhizin detected in breast milk"). Its article source carries the evidence label (P6). Animal reproductive findings still go under Toxicity (2) (D2, kept for animal data). | Checker: a row whose classification system or category names an animal or laboratory study fails. Validator: a study row is supported only if the source reports that finding in humans. |
| P9 | **Letter categories:** a pregnancy letter (US FDA legacy A, B, C, D, X; TGA A, B1, B2, B3, C, D, X) is written "Category C", and a Hale's level is written "L1" to "L5". Use them only when that system's source gives one to this Drug. Other systems' categories are written in their source's words ("Safety not established; use not recommended"). | Checker: a bare letter ("C", "B2") fails ("write Category C"); "l3", "L 3" or "Lactation risk category L3" fails ("write L3"). The validator checks that the system's source gives it. |
| P10 | **Toxicity / overdose (2)** is written as bullet points, one row for each point, under 250 words in all. Give the species, route and LD50 where available, worded as animal data. Safety content is conservative and sourced. | `word_limits` (heading 2: `sub_heading` and notes, `per` "all"). The public page shows the rows as a bulleted list. |
| P11 | **Elderly / paediatric use (9)** is written as bullet points (dosage and so on), one row for each point, under 250 words in all. A dose comes only from a pharmacopoeia or a human study (E10). | `word_limits` (heading 9). Bulleted list on the public page. |
| P12 | **No row cites another row** ("rows 5-7", "row 3", "Part 2, Section 14"): each row has its own source. | Checker: such a reference in a pharmacovigilance cell or note fails. |
| P13 | **Search module** (a database column, an Admin form field and a column on the public page): Phytochemical and Severity or category at 0, 1 and 3-6; Advice at 3-6; Trimester, Exposure / preparation and Advice at 7; Exposure / preparation and Advice at 8. | All of them already exist (decision record 0002, E14.6). No new columns: `severity` VARCHAR(20) holds the longest value, "Moderate to severe" (18). The headers are renamed "Severity or category" and "Evidence / reference". |

## Older rules replaced

| Old rule | Replaced by |
|---|---|
| E14.6: Severity is Mild, Moderate, Severe or Not stated; regulatory wording ("Contraindicated", "Not recommended") goes in the note | P4: the Severity or category list, regulatory wording included; the exact words in the Notes |
| 0001 D2 and E14.6: a Pregnancy or Breast-feeding row is only a classification system with a category its source states; with none, the heading stays empty | P8: human-study rows too. With neither kind of row, the heading is still empty with a `searched` line naming LactMed and WHO (unchanged) |
| E14.6: a pregnancy or breast-feeding category in the source's words, e.g. "B2" | P9: letters written "Category B2", Hale's levels "L3" |
| Brief: Toxicity and Elderly / paediatric use as heading + notes, no length | P10, P11: bullet points (one row for each), under 250 words each heading |
| Brief: Evidence is the source's short label only | P6: a journal article starts with its evidence label |

Kept: E14.8 (no editorial or invented category, no "working equivalent"), E14.13 (no "Not retrieved" or "Left empty"
rows), E15.2 (Not stated only from the validation), D1 / E7 (this herb, not an isolated compound), no EDA source.

## Word limits

Registered in `ai_research/wording.json` `word_limits` (the checker fails a heading over its limit):

| Heading | Limit | Entry |
|---|---|---|
| 2 Toxicity / overdose | 250 words in all (its rows' `sub_heading` and notes) | `"where": "pharmacovigilance\\[\\d+\\]\\.(?:sub_heading\|notes\\[\\d+\\]\\.html)", "heading": 2, "max": 250, "per": "all"` |
| 9 Elderly / paediatric use | 250 words in all | the same with `"heading": 9` |

`"heading"` is a new, optional key of a `word_limits` entry: only the rows at that fixed heading (`index` or
`index_sort`) count.
