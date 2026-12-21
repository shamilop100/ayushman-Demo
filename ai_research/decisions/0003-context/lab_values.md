# Decision record 0003, section 19: Lab values (`lab_values`)

**Decided by:** the owner's context document (§19, "Lab test table") and the owner's answers of 21 Dec 2026 (below).
This file wins over `ai_research/briefs/research.md` for Lab values. The general rules of `../0003-context.md` apply
too (one item per row, "Glycyrrhizin (GZ)", evidence labels, short references, no AYUSH terms).

## The table

Columns (7): SLNO | Name of Drug / Signature Phytochemical | Parts Used | Test For | Test Name | Reference Value | Notes

| Column | Drug JSON field | Database column (`drug___lab_values`) |
|---|---|---|
| Heading (the group title) | `type` | `type` |
| Subheading (the group's sub-title) | `sub_heading` (new) | `sub_heading` (new) |
| Name of Drug / Signature Phytochemical | `phytochemical` (new): empty for the whole drug, the page shows the Drug's name | `phytochemical` (new) |
| Parts Used | `part_used` | `part_used` |
| Test For | `test_for` | `test_for` |
| Test Name | `test_name` | `test_name` |
| Reference Value | `reference_value` | `refrence_value` |
| Notes | `notes` | `notes` (context LAB VALUES) |

## Rules

| # | Rule | Checker (`tools/ai/drugai/lab_values.py`) |
|---|---|---|
| L1 | **Five Headings.** The row's `type` is one of, in this order: Identity and authentication; Physical constants; Chemical and phytochemical profiling; Chromatographic and spectroscopic fingerprinting; Contaminants and safety. They replace the old types (Physical Test, Chemical Test, Heavy Metal Test, Microscopic Test, Bacteriological Test, Test for Pesticides, Chromatographic Fingerprinting Test, Quantitative Microscopy). Admin rows keep their old type. | Any other `type` fails. |
| L2 | **Subheadings, a closed list** (owner's answer 2): each Heading has its own Subheadings, as in the docx, in `ai_research/wording.json` `lab_subheadings` (the owner extends it). | A `sub_heading` that is not on its Heading's list fails. |
| L3 | **Order.** Rows grouped by Heading in the order of L1, and within a Heading by Subheading in the list's order. Within a Subheading, pharmacopoeia limits first, then measured values (E14.10). | A row before one of an earlier Heading or Subheading fails. |
| L4 | **Name of Drug / Signature Phytochemical.** Empty when the test is on the drug itself (the page shows the Drug's name). When the test measures or identifies one compound (an assay of a marker compound, a TLC, HPTLC or HPLC of a marker), its full name first: "Glycyrrhizin (GZ)". One name. | Under "Assay of Marker Compounds" it is required. One name per cell (G4), the full name first (G10). |
| L5 | **Test For and Test Name.** For a class test, Test For = the class ("Alkaloid"), Test Name = the test ("Mayer's test"). For a parameter both may be the same ("Acid value", "Acid value"). The tests a Subheading lists (docx) go in Test Name, what they are used for in Test For. | One name in Test Name (G4, unchanged). |
| L6 | **Parts Used** names the plant part the test is done on. | Unchanged (E6.2: the part is in `parts_used`). |
| L7 | **Notes: the relevance of the test, with its source** (owner's answer 3). Every row has a note saying what the test shows for this Drug (identity, purity, a marker's content, a contaminant's risk), and the note cites its own source that states what the test shows. A monograph gives the value, not the purpose: for a pharmacopoeial test cite WHO, "Quality control methods for herbal materials", or a paper that says it (the validator blanks a note whose source only gives the value; Liquorice's first rerun lost 12 notes this way). Under 60 words a note. | A row with no note, or a note with no source, fails. The 60-word limit is in `word_limits`. |
| L8 | **General limits** (owner's answer 4). Under Contaminants and safety, a limit a pharmacopoeia or regulation gives for all herbal drugs (the API appendix: lead not more than 10 ppm) may be listed when the Drug's own monograph gives none. Its note starts "General limit for all herbal drugs" and names where the limit is set. Only under Contaminants and safety. | A "General limit" note under another Heading fails. Such a row is a limit, not a measured value (E14.10 does not apply). |
| L9 | **Measured values** (E14.10, kept). A value with no pharmacopoeia source is one a published analysis measured: its note starts "Measured in one sample, <study>", it is never written as a limit, and it follows the pharmacopoeia limits of the same Heading and Subheading. | `research.lab_value_problems`, now per Heading and Subheading. |
| L10 | Pharmacopoeia first: the API monograph (or the UPI's when only the UPI has the Drug) gives the limits. Optional tests (Antioxidant Capacity: DPPH, ABTS, FRAP) only from a study of this Drug, as measured values. | Brief and validator. |

Kept: no editorial categories (E14.8), no "Not retrieved" rows (E14.13: an empty section gets a `searched` line), no
row cited as another row's evidence, no EDA, nothing invented. An empty Heading is left out (no row says it is empty).

## The Subheadings

1. **Identity and authentication:** Macroscopic / Organoleptic Evaluation; Qualitative Microscopy; Quantitative
   Microscopy; DNA Barcoding / Molecular Authentication; Adulterant and Foreign Matter Check.
2. **Physical constants:** Moisture Content / Loss on Drying; Ash Values; Extractive Values; Volatile Oil Content;
   Swelling Index, Foaming Index and Haemolytic Activity; Bitterness Value; Fibre Content; Particle Size / Sieve
   Analysis, Bulk Density and Tapped Density; Physicochemical Constants of Extracts and Oils.
3. **Chemical and phytochemical profiling:** Preliminary Phytochemical Screening; Total Phenolic, Flavonoid, Tannin,
   Alkaloid and Saponin Content; Assay of Marker Compounds; Antioxidant Capacity.
4. **Chromatographic and spectroscopic fingerprinting:** TLC Profile; HPTLC Fingerprint; HPLC / UPLC Fingerprint;
   GC-MS Profile; LC-MS / LC-QTOF Profile; FTIR, UV-Vis and NMR Fingerprint; Chemometric Analysis.
5. **Contaminants and safety:** Heavy Metals / Toxic Elements; Pesticide Residues; Aflatoxins and Ochratoxin A;
   Microbial Limit Tests; Residual Solvents; Radioactivity / Radionuclide Contamination; Fumigant Residues and Sulphur
   Dioxide; Adulteration with Synthetic Drugs / Steroids.

What each Subheading covers is in the docx (§19) and in the research brief. A Subheading is a fixed name, so the
abbreviation and one-name checks do not apply to it.

## Database, Admin form and page

- `drug___lab_values` gets `sub_heading VARCHAR(255) NULL` and `phytochemical VARCHAR(255) NULL` (guarded `ALTER TABLE`
  in `db/ai_import.sql`, and in `db/schema.sql`). Admin rows keep them empty.
- `index_sort` of the five Headings: 8 to 12, after the old types (0 to 6, any other 7), so the Admin form and the
  importer store the same value and older rows keep theirs.
- Admin form: the Type list offers the five Headings first; new fields Subheading (with the list) and Name of Drug /
  Signature Phytochemical.
- Public page: one block per Heading, one table per Subheading (its name above the table); column 2 shows the
  phytochemical, or the Drug's name when it is empty. Admin rows without a Subheading stay one table under their type.

## Older rules replaced

| Old rule | Replaced by |
|---|---|
| Brief, `lab_values`: `type` is the category (Physical Test, Chemical Test, Heavy Metal Test, Microscopic Test, Bacteriological Test, Test for Pesticides, Chromatographic Fingerprinting Test, Quantitative Microscopy) | L1, L2: five Headings and their Subheadings |
| Schema / 0002, E1: `index_sort` 0 to 6 by type, any other 7 | The Headings 8 to 12 (the old values stay for the old types) |
| Page: the Drug's name in column 2 of every row ("Common Name") | L4: Name of Drug / Signature Phytochemical |
| Notes optional on a lab row | L7: a sourced note on every row |
| E14.10: measured values after the pharmacopoeia limits "of the same type" | L9: of the same Heading and Subheading |
| Contaminant limits only when the Drug's monograph gives them | L8: general limits, labelled, under Contaminants and safety |

## Word limits

| Where | Limit | `wording.json` `word_limits` |
|---|---|---|
| Each lab value note | 60 words | `"where": "lab_values\\[\\d+\\]\\.notes\\[\\d+\\]\\.html", "max": 60, "per": "cell"` |

## Owner's answers (21 Dec 2026)

1. **Headings:** the five Headings are the `type` (the Admin form's Type), replacing the old list; the Subheading is a
   new column. Admin rows keep their old type.
2. **Subheadings:** a closed list, each under its own Heading; the owner extends it in `wording.json`.
3. **Notes:** every row has a note on the test's relevance, with a source, under 60 words.
4. **General limits:** allowed under Contaminants and safety, with a note starting "General limit for all herbal drugs".
