# Decision record 0003, section 8: Natural contents (`natural_content`, with `natural_content_notes`)

**Decided by:** the owner's context document (§8, "Natural contents (Table)") and the owner's answers of 22 Dec 2026
(below). This file wins over `ai_research/briefs/research.md` for Natural contents. The general rules of
`../0003-context.md` apply too (one item per row, "Glycyrrhizin (GZ)", short references, no AYUSH terms, no vague terms).

## The table

Columns (6): SLNO | Category - Subcategory | Nutrient / Phytochemical | Parts Used | Range/Value | Notes. Two tables on
the page: **A. Major Nutrients/Chemicals** (`type` 0) and **B. Major Phyto Chemicals** (`type` 1). No new column and no
new Admin field: the columns were already these six (`category`, `sub_category`, `phyto_chemical`, `parts_used`,
`range_of_value` and the row's note), so there is no `ALTER TABLE`.

## Rules

| # | Rule | Checker |
|---|---|---|
| N1 | **Counts.** At most **10** Major Nutrients/Chemicals and at most **12** Major Phyto Chemicals (agreed; the docx says "under 10" and "under 12"). For a Drug the demo already has, the 12 phytochemicals include the Admin's (E4). | `wording.count_problems` (`NATURAL_CONTENT_LIMITS`), `check_research` (Admin's count), importer `PHYTO_CAP` = 12, `admin_rows` D5. |
| N2 | **Order: by importance to the Drug, descending, in both tables.** Phytochemicals: by how strongly each is linked to the Drug's main medicinal effects (D5). Nutrients: now by importance too, not by the amount; the amount goes in Range/Value (owner's answer 2). | Brief and validator (a judgement; nothing to check mechanically). |
| N3 | **Category - Subcategory.** `category` stays one of the Admin's list (Alkaloids, Flavonoids, Triterpenoid, Saponin, Carbohydrates, Vitamins ...); `sub_category` is the subclass a source states ("Purine alkaloid"). The docx examples ("Alkaloid (super class)") are examples (owner's answer 1). No invented category (E14.8). | Brief (unchanged). |
| N4 | **One compound per row**, full name first: "Glycyrrhizin (GZ)". | `wording.one_name_problems` (G4), `wording.abbreviation_problems` (G10) already cover the `phyto_chemical` and `parts_used` cells; nothing new. |
| N5 | **Parts Used**: the part or fraction the compound was found in (volatile oil, flower, root, seed ...). | Unchanged (E6.2: the part is in `parts_used`). |
| N6 | **Range/Value**: an amount **with its unit** ("100-200 mg/g", "2.5 %"), or empty when no source gives one (G7). | `natural_content.range_value_problem`: a number then a unit; "high" or a bare "12" fails. |
| N7 | **Notes (the row's note)**: the compound's specific indication, no vague terms, with its source. Every row has one. | `natural_content.problems`: a row with no note fails. The validator judges that the source states the indication for this compound. |
| N8 | **General note** (`natural_content_notes`), after the tables' heading: an overall summary of the Drug's natural contents (e.g. "its essential oil is used in aromatherapy"), **bullet points only, each bullet under 200 words**. Required whenever there are natural contents (E14.2, unchanged). | `natural_content.problems`: text outside `<ul><li>` fails; a bullet over 200 words fails (owner's answer 4). |

Kept: no editorial categories (E14.8), no "Not retrieved" rows (E14.13), no row cited as another row's evidence, no EDA,
nothing invented. The 23 reference sites at the end of the docx are dropped.

## Older rules replaced

| Old rule | Replaced by |
|---|---|
| Brief and ticket 21: at most 6 Major Nutrients/Chemicals and 10 Major Phyto Chemicals; the admin's included in the 10 (E4, D5) | N1: 10 and 12 |
| Brief: nutrients ordered by the amount a source reports, largest first | N2: by importance |
| Brief: the row's note "states the compound's medicinal effect" (not checked; a row without a note was allowed, the importer wrote a blank one) | N7: a sourced note on every row, checked |
| Brief: `range_of_value` any text | N6: an amount with its unit, or empty |
| E14.2: the general note "a short note"; E14.12: abbreviations never in the table's cells | N8: bullets under 200 words; G10 ("Glycyrrhizin (GZ)") |

## Word limits

| Where | Limit | Where it is enforced |
|---|---|---|
| Each bullet of the general note | 200 words | `natural_content.BULLET_LIMIT`, in `natural_content.problems`. Not in `wording.json` `word_limits`: that list counts a whole cell (a whole note), and the limit here is per bullet. |

## Database, Admin form and page

No change: no new column, no change to `db/ai_import.sql` or `db/schema.sql`, nothing in the Admin form. The public page
shows the general note's `<ul><li>` list above the two tables (the note's wrapper is a `div`, not a `p`, so the list is
valid HTML). Admin rows are unchanged.

## Owner's answers (22 Dec 2026)

1. **Category:** keep the Admin's closed list; `sub_category` is free text from the source.
2. **Order:** by importance for both tables; the nutrient amount goes in Range/Value.
3. **Row notes and Range/Value:** a cited indication on every row; Range/Value with a unit or empty.
4. **General note:** bullets only, each under 200 words.
