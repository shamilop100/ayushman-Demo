# Decision record 0003, sections 16, 17 and 12: Dosage forms, Food forms, Basic pharmacology

Three Drug JSON keys, one file, one chat: `dosage_forms` (§16), `food_forms` (§17), `basic_pharmacology` (§12).

**Decided by:** the owner's context document (§12, §16 and §17) and the owner's answers of 22 Dec 2026 (below). This
file wins over `ai_research/briefs/research.md` for these three sections. The general rules of `../0003-context.md`
apply too (one item per row, short references, evidence labels, no AYUSH terms, "Glycyrrhizin (GZ)").

## Dosage forms (§16)

Columns (12): SLNO | Common Name | Part Used | Generic Name | Content Specification | Company | Dosage Form | Form Used
Inside | ROA (Route of Administration) | Dosage (or range) | Usage | Notes.

| Column | Drug JSON field | Database column (`drug___dosage_form`) |
|---|---|---|
| Common Name | (the Drug's name, as the page already shows it) | `single_drug_id` |
| Part Used | `part_used` | `part_used` |
| **Generic Name** (was Brand Name) | `brand_name` | `brand_name` |
| Content Specification | `content_specification` | `content_specification` |
| Company | `company` | `company` |
| Dosage Form | `dosage_form` | `dosage_form` |
| Form Used Inside | `form_used_inside` | `form_used_inside` |
| ROA | `roa` | `roa` |
| Dosage (or range) | `dosage` | `dosage` |
| Usage | `uses_html` | `uses` |
| Notes | `notes` | `notes` (context DOSAGE FORM) |

The field and column keep the name `brand_name` (a rename would touch the importer, the export and the other chats'
files); only the label changes: Generic Name, on the public page, the search page and the Admin form. No new column.

| # | Rule | Checker (`research.dosage_form_problems`) |
|---|---|---|
| DF1 | **Company** is "Generic", "OTC" (over-the-counter) or "POM" (prescription-only medicine), or empty; never a company name. Replaces E14.5's "Generic" / "Proprietary". | Any other value fails; empty passes. The cleaner empties any other value; the Admin fixes list one in an Admin row. |
| DF2 | **Generic Name** is the product's generic name ("Liquorice root powder", "Almond oil"), never a brand, a company, "Generic", "OTC", "POM" or "Generic product". Replaces "Brand name" (E14.5). | An empty name or one of those values fails. |
| DF3 | **One row per dosage form and part** (owner's answer 2). A second row of the same Dosage Form is allowed when its Part Used or its Company differs (root powder, leaf powder; "Generic" and "OTC"). Replaces D6's one row per dosage form. | The same Dosage Form, Part Used and Company twice fails. |
| DF4 | **Dosage (or range)** matches the Dosage Form and the ROA, written as in its source with the unit ("3 to 6 g a day"); the dose of an animal study never goes here. It takes over the Dosage and Route of administration that Basic pharmacology no longer gives (B2). | Brief and validator. |
| DF5 | **Forms to search for** (docx): powder, capsule, pulp, extract, resin, flakes, seed, butter, gum, granules, oil, essential oil, as the market sells them. E9 stays (owner's answer 2): a food product ("flakes", "butter", milk, flour ...) goes to Food forms. | `research.food_in_dosage_problems` (unchanged). |

## Food forms (§17)

Columns (7): SLNO | Common Name | Food Form Used | Name of Product | Part Used | Company Name | Notes.

| Column | Drug JSON field | Database column (`drug___food_form_used`) |
|---|---|---|
| Common Name | (the Drug's name) | `single_drug_id` |
| Food Form Used | `food_form_used` | `food_form_used` |
| Name of Product | `name_of_product` | `name_of_product` |
| Part Used | `parts_used` | `parts_used` |
| Company Name | `company_name` | `company_name` |
| Notes | `notes` | `notes` (context FOOD FORM USED) |

| # | Rule | Checker |
|---|---|---|
| FF1 | **Company Name** is "Generic" or empty; never a company name, never "OTC" or "POM". Replaces E14.5's "Generic" / "Proprietary" for food forms. | Any other value fails. |
| FF2 | Fill a row only where data are available (pickle, salt condiment, squash, chopped, gum, tea, resin, chutney, curry, upperi, thoran, juice, pulp, vinegar ...). Nothing is invented; an empty table gets a `searched` line. | Unchanged (E14.13). |

## Basic pharmacology (§12)

The docx names four headings. Dosage and Route of administration "are discussed under the Dosage form table: give
details there, not here" (owner's answer 1: the AI writes two headings).

| # | Rule | Checker (`research.basic_pharmacology_problems`) |
|---|---|---|
| B1 | The AI writes two headings: `index_sort` 0 General Details and 1 Therapeutic Category (e.g. "anthraquinone stimulant purgative"; one short phrase). The Admin form and the page keep Dosage (2) and Routes Of Administration (3) for the Admin's own rows, and the page hides a heading with no row. | An AI row with `index_sort` 2 or 3 fails ("give the dosage and route in Dosage forms"). |
| B2 | No dose or route of administration in the text: both are in Dosage forms (DF4). | Brief and validator. |
| B3 | Nothing repeated from Pharmacokinetics, Pharmacodynamics or Pharmacovigilance (mechanism, absorption, interactions, adverse effects ...). | Brief and validator ("repeats Pharmacokinetics / Pharmacodynamics / Pharmacovigilance" is `unsupported`). |

## Older rules replaced

| Old rule | Replaced by |
|---|---|
| E14.5: company "Generic" or "Proprietary"; the product's name in "Brand name" | DF1, DF2, FF1: "Generic", "OTC", "POM" or empty (food forms "Generic" or empty); Generic Name |
| D6 (0001): one row per dosage form | DF3: per dosage form and part used and company |
| Brief, Basic pharmacology: four headings (General Details, Therapeutic Category, Dosage, Routes Of Administration) | B1, B2: two headings, no dose or route |
| Page: columns "Part Used" (the Drug's name), "Common Name" (the part), "Brand Name", "Uses" | The docx order: Common Name, Part Used, Generic Name ... Usage |

## Word limits

None: the docx gives no limit for §12, §16 or §17, so nothing is registered in `wording.json` `word_limits`. (The
"under 250 words" line near §16 in the docx belongs to §15, Elderly / paediatric use.)

## Owner's answers (22 Dec 2026)

1. **Basic pharmacology:** the AI writes only General Details and Therapeutic Category; the Admin keeps the other two
   headings for old rows.
2. **Flakes and butter:** E9 stays: they go to Food forms.
3. **One row per form:** a second row of the same dosage form is allowed when its part used or company differs.
