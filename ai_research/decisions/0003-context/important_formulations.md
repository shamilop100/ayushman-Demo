# Decision record 0003, section 18: Important formulations (`important_formulations`)

**Decided by:** the owner's context document (§18, "Important formulations") and the owner's answers of 22 Dec 2026
(below). This file wins over `ai_research/briefs/research.md` for Important formulations, and replaces Decision Record
0002's E15.6 **order** (Main, Unclassified, Minor). The general rules of `../0003-context.md` apply too (one item per
row, no AYUSH terms outside Medical uses except a formulation's own name and its dosage form in its system, evidence
labels, short references).

## The table

Columns (9): SLNO | Formulation Name | Common Name | Part Used | System of Medicine | Dosage Form Under | Dosage Form
Described in System of Medicine | Reference | Notes

| Column | Drug JSON field | Database column (`drug___important_formulations`) |
|---|---|---|
| Formulation Name | `formulation` | `formulation` |
| Common Name | (the Drug's name, as before) | (the Drug's name) |
| Part Used | `parts_used` | `parts_used` |
| System of Medicine | `system_of_medicine` | `system_of_medicine` (the Admin's code; Sowa-Rigpa is 8) |
| Dosage Form Under | `dosage_form_under` | `dosage_form_under` |
| Dosage Form Described in System of Medicine | `dosage_form_som` | `dosage_form_som` |
| Reference | `sources[0]` | `refrence` |
| Notes | `notes` | `notes` (context IMPORTANT FORMULATION) |
| (not shown) | `quantity` (new) | `quantity` (new) |
| (recorded, not shown) | `classification`, `classification_source`, `relationship` | unchanged (E15.6) |

## Rules

| # | Rule | Checker |
|---|---|---|
| F1 | **Name** as written in its own system of medicine, in English (unchanged: a formulation's own name is the one place an AYUSH term may stand outside Medical uses). | One name per cell (G4, unchanged). |
| F2 | **At most 8 per system**, none compulsory: only those available and relevant. Rare or unimportant formulations are skipped. | `wording.count_problems` (unchanged count). |
| F3 | **Systems and their order:** Ayurveda, Siddha, Unani, Homeopathy, Sowa-Rigpa (new). | `research.SYSTEMS`; a row of an earlier system after a later one, or any other system, fails. |
| F4 | **Order within a system** (owner's answers 2 and 3): the formulations where the Drug is the major ingredient first, then by the Drug's quantity in the formulation, largest first. "Major" is `classification` Main with the source that states it. Minor and Unclassified no longer set the order. | `formulations.order_problems`: a Main row after a row that is not Main fails; within the Main rows and within the others, a row larger than the one before it (same kind of unit: mass in g, volume in ml, or parts) fails. A row with no measurable quantity is skipped. |
| F5 | **Quantity** (owner's answer 3): the AFI ingredient list's amount ("4.800 kg"), copied into `quantity`; empty when no source gives an amount (the other systems). Stored in a new column, not shown on the page. | Schema: a string. Not judged by the validator, not a content cell for the wording checks. |
| F6 | **Main / Minor / Unclassified** is still recorded with its source (E15.6, unchanged: Main or Minor only with a source that states it, never from the name or popularity), and so is the relationship. They are not shown on the public page (owner's answer 1). | `research.formulation_problems` (unchanged apart from the order). |
| F7 | **Notes:** the role of the Drug in the formulation, with a source that states the role (unchanged). No note says "Minor ingredient" (E14.9, still replaced). | Unchanged. |
| F8 | **Search module** (a column, an Admin field and a public column) does not apply to `quantity`: it is a database column the importer fills, with no Admin field and no page column. Admin rows keep it empty. | |

Kept: no editorial categories (E14.8), no "Not retrieved" rows (E14.13: an empty section gets a `searched` line), no
row cited as another row's evidence, no EDA, nothing invented. The 23 reference sites at the end of the docx are dropped.

## Database, Admin form and page

- `drug___important_formulations` gets `quantity VARCHAR(100) NULL` (guarded `ALTER TABLE` in `db/ai_import.sql`, and in
  `db/schema.sql`). Admin rows keep it empty. The importer stores it; `export_drugs.py` reads it back.
- Sowa-Rigpa is Admin code 8 (7 stays "Other"): the Admin add and edit forms offer it, the Admin list names it, the
  importer and the export map it.
- Public page: the nine columns above; the systems in the order of F3 (the others, Allopathic ... Other, after them);
  in each system the Main ones first, then the rows in the order imported (the importer inserts them in the quantity
  order; Admin rows go by id). The Classification and Relationship columns are gone from the page; the Admin list keeps
  them. "Dosage Form SOM" is now "Dosage Form Described in System of Medicine" on the page and in the Admin forms.

## Older rules replaced

| Old rule | Replaced by |
|---|---|
| E15.6 order: in each system Main, then Unclassified, then Minor | F4: Main first, then the larger quantity |
| E15.6 / ticket 19: the page shows Classification (with its source) and Relationship | F6: recorded, not shown |
| Systems Ayurveda, Siddha, Unani, Homeopathy only | F3: Sowa-Rigpa added |
| The page's order by system code (Ayurveda 0, Homeopathy 1, Siddha 2, Unani 3) | F3's order |
| Brief: with more than 8 per system take those named after the Drug first | F4: Main first, then the largest quantity |

## Word limits

None: the docx sets no word limit for this section, so nothing is registered in `ai_research/wording.json`
`word_limits`.

## Owner's answers (22 Dec 2026)

1. **Page columns:** exactly the 9 of the docx; Classification and Relationship are no longer shown (still stored).
2. **Major ingredient:** a source states the formulation is Main (the existing classification). The AFI never states
   it, so AFI rows are ordered by quantity unless another source says Main.
3. **Quantity:** a new hidden `quantity` field and column (the AFI amount), used for the order and not shown.
