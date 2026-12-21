# Decision record 0003, section 7: Part used and Adulterants (`parts_used`, `adulterants`)

**Decided by:** the owner's context document (§7, "Part used") and the owner's answers of 22 Dec 2026 (below). This file
wins over `ai_research/briefs/research.md` for Part used and Adulterants. The general rules of `../0003-context.md` apply
too (one item per row, no AYUSH terms, no vague terms, "Glycyrrhizin (GZ)", short references).

The section rerun of this section (`sections.py`, group `parts_used`) takes both Drug JSON keys: `parts_used` and the new
`adulterants`.

## The Part used table

Columns (3): SL No | Part used | Description (under 300 words)

| Column | Drug JSON field | Database column (`drug___part_used`) |
|---|---|---|
| SL No | (the page numbers the rows) | none |
| Part used | `part` and `name`, shown "Part – name": "Oil (seed) – Castor oil" (owner's answer 1) | `part_used_id` (drug___part.part) and `name_of_partUsed` |
| Description | `property_html`, under 300 words | `property_partUsed` |

No new column: Part used already has all three. `name` is the part's colloquial name (the oil of the seed of *Ricinus
communis* is called Castor oil); it stays a field of its own in the JSON, the database and the Admin form, and the page
joins it to the part in the Part used cell.

| # | Rule | Checker (`tools/ai/drugai/description_parts.py`) |
|---|---|---|
| P1 | **One part per row** (G4): `part` is one of Root, Rhizome, Stem, Leaf, Fruit, Seed, Flower, Bark, Whole plant, or another part a source names (an oil, a latex, a resin: "Oil (seed)"). | `wording.one_name_problems` (the first column), unchanged. |
| P2 | **Colloquial name.** `name` is the name the part is known by when a source gives one (Castor oil, Mulethi for the root of Liquorice); otherwise empty. Never invented. | Brief and validator. |
| P3 | **Description under 300 words**, in `property_html`, cited on the row's own `sources` (the row is the claim). | `word_limits` (below). |
| P4 | **No more notes.** The part's market names, substitutes and adulterants are no longer written as notes: the colloquial name is `name`, the adulterants are the Adulterants table. `notes` and `additional_notes` stay empty in a research file (Admin rows keep theirs, and the page shows them under the description). | A research row with a note in `additional_notes` fails ("write the adulterants in the Adulterants table"). |
| P5 | Every part another row or cited study names has its own row (E6.2, kept). | `research.part_problems`, unchanged. |

## The Adulterants table

Under the Part used table. Columns (6): SL No | Adulterant drug name | Scientific name | Common name | Part used | Description
(under 200 words). A new Drug JSON key `adulterants`, a list of rows, and a new table `drug___adulterants`.

| Column | Drug JSON field | Database column (`drug___adulterants`) |
|---|---|---|
| SL No | (the page numbers the rows) | none |
| Adulterant drug name | `name` | `adulterant_name` |
| Scientific name | `scientific_name` | `scientific_name` |
| Common name | `common_name` | `common_name` |
| Part used | `part_used` (the part of the *adulterant* that is mixed in) | `part_used` |
| Description | `description_html`, under 200 words: how it is told from the genuine Drug | `adulterant_description` |

Also on each row (the pipeline's usual): `evidence`, `sources`, `notes`.

| # | Rule | Checker |
|---|---|---|
| A1 | **One adulterant per row** (G4), named in `name`, from a source that states it is an adulterant (a pharmacopoeia, a flora, a pharmacognosy paper), cited on the row's `sources`. Substitutes that no source calls an adulterant are not listed (owner's answer 3). | `wording.one_name_problems` (`name`); every row needs a counting source (the existing rule). |
| A2 | **Scientific name and common name** as the source gives them; empty when it gives none (G7). | None. |
| A3 | **Description under 200 words.** | `word_limits` (below). |
| A4 | **None found.** No source names an adulterant: one `searched` line named `adulterants` (never a "Not retrieved" row, E14.13). | As any empty section (`unexplained_targets`). |
| A5 | The cells follow the general rules: no AYUSH terms, no vague terms, abbreviations after their full name. | `wording` (the table's cells are checked as every list table's). |

## Database, Admin form and page

- New table `drug___adulterants` (`id`, `single_drug_id`, `adulterant_name`, `scientific_name`, `common_name`,
  `part_used`, `adulterant_description`): `CREATE TABLE IF NOT EXISTS` in `db/ai_import.sql` (guarded, as the merged
  sections' columns are) and the table in `db/schema.sql`. Admin rows: none exist; the Admin adds them.
- Admin form: an Adulterants section under Parts Used with Add, Edit and Delete (`backend_adulterants.php`), the five
  fields above.
- Public page: the Part used table (SL No | Part used | Description; the part's Admin notes follow its description in the
  same cell), then the Adulterants table; a section with no rows is left out (E14.7). The search page gets an Adulterants
  search with the six columns.
- The importer replaces and undoes `drug___adulterants` rows like every section table (section rerun group `parts_used`).

## Older rules replaced

| Old rule | Replaced by |
|---|---|
| E14.11 / ticket 21: each part carries market names, substitutes and adulterants in its `additional_notes`, one note headed "Adulterants and substitutes", each citing its source; a `searched` line when no source gives one | P2, P4, A1, A4: the colloquial name in `name`, the adulterants in their own table, a `searched` line `adulterants` |
| Brief, `parts_used`: `property_html` = a description of the part, no limit | P3: under 300 words |
| `site-team-columns.md` gap 7 (`adulterants_substitutes TEXT` on `drug___part_used`) | The Adulterants table (A1 to A5); the proposal is not built |

## Word limits

| Where | Limit | `wording.json` `word_limits` |
|---|---|---|
| Each Part used description | 300 words | `"where": "parts_used\\[\\d+\\]\\.property_html", "max": 300, "per": "cell"` |
| Each adulterant's description | 200 words | `"where": "adulterants\\[\\d+\\]\\.description_html", "max": 200, "per": "cell"` |

## Owner's answers (22 Dec 2026)

1. **Colloquial name:** in the Part used cell ("Oil (seed) – Castor oil"); the table keeps the document's 3 columns.
2. **Description:** see `description.md` (one text block).
3. **Adulterants:** adulterants only; the old "Adulterants and substitutes" note is dropped, substitutes that are not
   adulterants are left out; a new table `drug___adulterants` and an Admin sub-form.
