# Decision record 0003, section 14: Pharmacodynamics

**Decided by:** project owner (context document §14 and its picture `context-image-1.png`; answers 21 Dec 2026)
**JSON key:** `pharmacodynamics` (table `drug___pharmacodynamics`)
**Wins over:** `ai_research/briefs/research.md` for this section, and the older rules listed below.

## Rules

| # | Rule (context document §14) | How the pipeline applies it |
|---|---|---|
| P1 | For the drug as a whole or a signature phytochemical, stated in every block. | General rule G5, unchanged: a table row's `phytochemical` column ("Whole drug" or the full name, "Glycyrrhizin (GZ)"), every other row's note starts "Whole drug:" or "<phytochemical>:". |
| P2 | **Thirteen headings:** 0 Mechanism of action (with the target receptor or enzyme), 1 Site of therapeutic action, 2 Onset of action, 3 Dose-response relationship, 4 Physiological effects, 5 Relative efficacy and potency, 6 Drug interactions, 7 Food interactions, 8 Duration of action, 9 Time of peak action, 10 Frequency of administration, 11 Factors modifying drug action, 12 Duration of use. | `index_sort` 0-12. **Heading 13, Preclinical Pharmacological Findings, is no longer researched:** the checker refuses a research row at 13 (`research.preclinical_finding_problems`) and asks no `searched` line for it. An animal or laboratory finding goes to `experimental_pharmacology` (§10). Admin rows and rows already imported at 13 stay and are still shown. |
| P3 | **Site of therapeutic action** is a table: SLNO, Site, Compound, Effect, Evidence. "Add a compound column in the search module." | One site per row: `sub_heading` the site, `phytochemical` the compound, `effect` the effect there; Evidence is the row's short reference (G8). No Notes column on the page, so the row's content is in its cells. |
| P4 | **Drug interactions** and **Food interactions** are tables: SLNO, Interacting drug (or Food), Phytochemical involved, Mechanism, Severity, Notes. "Include Phytochemical and severity columns in search module." | `sub_heading` the drug, class or food; `phytochemical`; `mechanism` as the source gives it; `severity`; the note is the Notes column. The page shows the note's text followed by the row's short reference in brackets, as the docx's "Hypokalaemia risk [MSKCC; Merck]"; there is no Evidence column. |
| P5 | **Interaction Severity** takes the docx's wording ("Avoid or monitor", "Caution"). | `severity` at 6 and 7 is exactly one of `Avoid`, `Caution`, `Monitor`, `Not stated` (`export.INTERACTION_SEVERITIES`). Wording like "Avoid or monitor" takes the stricter value (`Avoid`) and the rest goes in the note; regulatory wording ("Contraindicated") goes in the note. Empty when the source gives none: the validation writes `Not stated` (0002, E15.2, unchanged). Mild, Moderate and Severe stay for pharmacovigilance. |
| P6 | Heading 5 is "Relative efficacy and potency". | The page and the Admin dropdowns show "Relative Efficacy and Potency" for `index_sort` 5. The stored `main_heading` and `export.PHARMACODYNAMICS_HEADINGS` keep the Admin's "Relative Efficiency and Potency", so no row changes. |

"Search module" (the start message): a database column, an Admin form field and a column on the public page. Every
column §14 asks for already exists (0002, E14.6: `phytochemical`, `effect`, `mechanism`, `severity`); **no new column**.

Kept: an interaction needs a source that states it (0002, E15.4); D1's label "Possible interaction, based on
animal/lab study only"; never a drug class inferred from a mechanism; no abbreviation in a cell unless its full name
comes first (G10); no "Not retrieved" rows (E14.13); no row cites another row (the picture's "Section 9B" is not
followed); nothing invented.

## Older rules replaced

| Old rule | Replaced by |
|---|---|
| 0002 E14.6: interaction Severity is Mild, Moderate, Severe or Not stated | P5: Avoid, Caution, Monitor or Not stated |
| 0002 E15.4: animal and laboratory findings go to Preclinical Pharmacological Findings (heading 13), and it is a research target | P2: they go to Experimental pharmacology; heading 13 is not researched |
| 0002 E14.6: every pharmacodynamics table shows Evidence and a Notes icon | P3, P4: the docx's exact columns |

## Word limits

None: §14 gives no word limit. Nothing is registered in `ai_research/wording.json` `word_limits`.

## Owner's answers (21 Dec 2026)

1. Interaction Severity: Avoid, Caution, Monitor or Not stated, as the docx examples.
2. Heading 13: dropped for new research; the findings go to Experimental pharmacology.
3. The public page shows exactly the docx's columns.
4. Heading 5: renamed on the page and in the Admin dropdowns only.
