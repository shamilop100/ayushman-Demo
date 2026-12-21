# Decision record 0003, section 20: Legal status (`legal_status`)

**Database:** `drug___legal_status` · **Source:** the owner's context document, §20, and the owner's answers of 22 Dec 2026 (below). Built in ticket 10 with the other two of Legal status / Experimental / Clinical pharmacology (`legal_experimental_clinical`: this section is the group `legal_status`).

This file wins over `ai_research/briefs/research.md` for this section. The general rules (G1-G11) of `../0003-context.md` apply too. Kept: no editorial categories (E14.8), no "Not retrieved" rows (E14.13), no row cited as another row's evidence, no EDA source, nothing invented (G7). The docx's reference site list at its end is dropped.

The fields below are the section's **search module**: a database column, an Admin form field and a column on the public page. Admin rows keep the new columns empty.

## Legal status (§20)

Columns: SLNO | Classification Name | Classification Status (Reference) | Common Name | Part Used | Notes.

| Column | Drug JSON field | Database column |
|---|---|---|
| Classification Name | `classification_name` (new) | `classification_name` (new) |
| Classification Status (Reference) | `legal_status` (the status) and `authority` (its reference) | `legal_status`, `refrence` |
| Common Name | the Drug's common name (page) | none (as Lab values) |
| Part Used (or phytochemical) | `parts_used` | `parts_used` |
| Notes | the note | the note |

| # | Rule | Checker |
|---|---|---|
| S1 | **Classification Name** names the classification: IUCN Conservation Status, CITES Trade Regulation (if available), CAMP, Drugs and Cosmetics Rules Schedule E(1), and so on. An open list (the owner extends the examples). | Required, one name per row. |
| S2 | **Classification Status** is two or three words and is the searchable column ("Least Concern", "Appendix II", "Schedule E1"): endangered, a Red List category, poisonous, narcotic ... The docx says "column 4"; the owner answered that it is the Classification Status column (3). | `word_limits`: `legal_status` at most 3 words per cell. |
| S3 | **Reference** is the official list or body and the document, in the short form (G8), in the same cell as the status. `authority` keeps E12's source rules: IUCN from GBIF, CITES and Schedule E(1) from their official sites. | `research.legal_status_problems`, now also reading `classification_name`. |
| S4 | **Part used**: whole plant, the part, or a phytochemical's full name. **One row per classification status.** | Unchanged. |
| S5 | **Current official status**; where a species is not listed there is no row, and a `searched` line says which lists were searched and found nothing (owner's answer: E14.13 stays). | "Not listed" and its kin still fail. |

## Older rules replaced

| Old rule | Replaced by |
|---|---|
| E12: a legal status row has `authority`, `legal_status` and `parts_used` only; the page's columns Legal Status, Reference, Common Name, Part Used | S1-S4: Classification Name added; status limited to 3 words; the page's columns of §20 |
| E14.12 / G10 for the new cells | Unchanged: the full name first, "Glycyrrhizin (GZ)" |

## Word limits

| Where | Limit | `wording.json` `word_limits` |
|---|---|---|
| Classification Status | 3 words a cell | `legal_status\[\d+\]\.legal_status`, `per: cell` |

## Owner's answers (22 Dec 2026)

1. **Fields:** columns (not labelled text), for the Experimental and Clinical items.
2. **250 words:** for the whole section, not each bullet.
3. **Legal columns:** the Classification Status (column 3) is the 2-3 word searchable one; Common Name shows the Drug's
   common name.
4. **"Not listed":** no row; a `searched` line (E14.13 kept).
