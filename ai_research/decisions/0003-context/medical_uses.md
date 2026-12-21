# Decision record 0003: Medical uses (§9 of the context document)

**Section key:** `medical_uses` (with `medical_uses_notes`), `tools/ai/drugai/sections.py`
**Decided by:** project owner (context document, "Rules" and §9; answers of 21 Dec 2026 below)
**Ticket:** `.scratch/liquorice-review/issues/01-medical_uses.md`

This file wins over `ai_research/briefs/research.md` for Medical uses. The general rules (G1-G11) of
`../0003-context.md` still apply.

## Rules

| # | Rule (context document, §9) | How the pipeline applies it |
|---|---|---|
| M1 | **Columns (11), exact headings:** SLNO, Type, Diseases/Action, Disease Condition, Part Used, Route of Administration, Dosage Form, Dosage, SOM-Reference, Evidence Level, Notes. Two tables: Classical Indications and Pharmacological Action. | The public Drug page and the Medical uses search page use these headings. The table is chosen by `medical_use_type` (0 Classical Indications, 1 Pharmacological Action), the Admin's "Type" combo box. |
| M2 | **Type** (column 2): Therapeutic action, In signs & symptoms or In diseases, whichever fits the row. **Diseases/Action** (column 3): one specific name matching the Type (Anti-inflammatory; Cough; Dengue). | The existing `type` column (0 Therapeutic action, 1 In diseases, 2 In signs & symptoms); the page, the search page and the Admin form now print the docx's labels. One name per row is G4. |
| M3 | **Classical Indications use classical terms,** each followed by a hyphen and its English, in column 3, in the row notes and in the Medical uses general notes: "Jwaram-Fever", "Pandu-Anemia". | Column 3 of a Classical row is "<classical term>-<English>", the term as the cited classical source gives it: "Kasa-Cough", "Sual-Cough", "Deepana-Appetite stimulant". **One row per system** (owner, answer 2): an indication that the Ayurvedic and the Unani pharmacopoeia both give is two rows, each with its own term and source. A row whose classical source gives no classical term is left out. The checker refuses a Classical row whose column 3 is not written with a hyphen (`research.medical_use_problems`); the validator judges that the term is the source's. G3 checks the listed AYUSH terms everywhere in Medical uses. |
| M4 | **SOM-Reference** (column 9, renamed from Reference): on a Classical row, the system of medicine first, then the short reference. SOM: Ayu (Ayurveda), Siddha, Homeo (Homeopathy), Unani, So-Ri (Sowa-Rigpa). | The first source's label of a Classical row is "<SOM> · <short reference>" (owner, answer 3): "Ayu · Ayurvedic Pharmacopoeia of India, Part I, Vol. I, p. 169", "Ayu · [A.H, C-12, S-56]", "Unani · Unani Pharmacopoeia of India, Part I, Vol. I, p. 10". A Pharmacological row's label is the short reference alone (G8): "J Ethnopharmacol 2020, PMID 31883475". **No evidence level in the reference** ("RCT · " is refused). Stored as before in `referene`, "Label (url)". |
| M5 | **Reference display** (Pharmacological Action): show only the first letters, the whole reference on hover, clickable, opening in a new tab. | The page shows the label without its url, cut at 25 characters with "…" when longer; the whole reference is the hover text; the label links to the url in a new tab (owner, answer 4). The same for Classical rows; a reference without a url is not a link. |
| M6 | **Evidence Level** (column 10, renamed from Reliability): the study type in short form and its OCEBM level, "(RCT, Level 1b)"; "Classical" for a classical indication with no study. | A new column `drug___medical_uses.evidence_level` and JSON field `evidence_level`. A Classical row: "Classical". A Pharmacological row: "(<type>, Level <level>)" with a human study type (SR/MA, SR, MA, RCT, NRCT, Coh, CC, CS, CR) and its OCEBM level (G6's table): the checker refuses anything else, and an Animal, In vitro or Expert opinion level (not a medical use; animal and in vitro findings belong to Experimental pharmacology). The validator judges that the first source is a study of that type. The level describes the first source: when the validator drops that source, the row goes. |
| M7 | **Admin rows** keep the new column empty. | The page shows `evidence_level` when it is set, otherwise the row's Reliability (Traditional use, Clinical evidence ...), so nothing disappears (owner, answer 1). The Admin form gets an Evidence Level field and keeps the Reliability picker. The importer still writes Reliability (`efficacy`) for the export's `evidence`. |
| M8 | Part Used, Route, Dosage Form, Dosage (matching the dosage form), Disease Condition (optional: "Prolapsed piles - stage 2"), Notes (detailed), and the general notes after the table. | Unchanged (brief, `medical_uses`; E10 doses; E14.3 general note). |

## Older rules this replaces

| Old rule | Replaced by |
|---|---|
| Ticket 20, E10: a medical use's reference starts with its evidence level, "RCT · J Ethnopharmacol 2020 ...", a classical one with "Classical · Ayurveda · " (`research.medical_use_reference_problems`) | M4, M6: the level in `evidence_level`, "(RCT, Level 1b)" or "Classical"; the reference is "<SOM> · <short reference>" (Classical) or the short reference alone. `research.medical_use_problems` |
| Brief: column 3 is always the modern term ("Fever", never "Jwara"); the note may give the classical term | M3: column 3 of a Classical row is "<classical term>-<English>" |
| A classical row may cite several systems ("Cough": API and UPI) | M3: one row per system |
| Brief: `efficacy` "shown as Reliability" | M6, M7: the page's Evidence Level column; Reliability stays in the database and the Admin form |
| E10's level names "Non-randomised trial", "Cohort", "Case report" | G6's short forms: NRCT, Coh, CR (and CC, CS) |

Kept: no editorial categories (E14.8), no "Not retrieved" rows (E14.13), no row cites another row as its evidence,
no EDA source, nothing invented; human evidence only under Pharmacological Action; a Classical row's first source is a
classical source (E6.3); every human study in Clinical pharmacology has a Pharmacological row (E6.1).

## Word limits

None: §9 sets no limit ("Notes: detailed"). Nothing is registered in `ai_research/wording.json` `word_limits`.

## Owner's answers (21 Dec 2026)

1. **Admin rows' Evidence Level:** fall back to Reliability. The page shows `evidence_level` when set, otherwise the
   old Reliability text; the Admin form gets an Evidence Level field and keeps the Reliability picker.
2. **Classical rows:** one row per system ("Kasa-Cough" Ayu, "Sual-Cough" Unani); column 3 must be "<classical
   term>-<English>" (checked); a row whose source gives no classical term is left out.
3. **SOM-Reference:** "<SOM> · <short reference>", e.g. "Ayu · Ayurvedic Pharmacopoeia of India, Part I, Vol. I,
   p. 169", "Ayu · [A.H, C-12, S-56]".
4. **Reference display:** the label without the url, cut at 25 characters with "…", the whole on hover, linked in a
   new tab; the same on Classical rows (no link without a url).
