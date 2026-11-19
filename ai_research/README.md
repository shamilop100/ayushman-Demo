# AI Drug research (demo only)

Files for the AI research pipeline. Spec and tickets: `ayushman demo\.scratch\ai-drug-research\`.

## Drug JSON, format v1

`schema/drug.schema.json` is the contract. The exporter writes it, the research and validator agents write it, the importer reads it.

- One file = one Drug: core fields, names per language, and every admin section.
- Blanks are allowed everywhere (`""`, `[]`, `null`) but every key must be present. A blank is never an error.
- Every section row and every note carries `sources` (`{url, label}`) and `evidence` (`"evidence-based"`, `"traditional-use"` or `""` for admin-entered content).
- Each section row keeps its `notes` (the `notes` rows in that section's context). A note's first source is its `link` / `link_word`.
- Fixed lists: name languages 0, 2–6 (1 = `drug.scientific_name` + `drug.synonyms`), pharmacovigilance `index` 0–9, lab value `type`, legal-status `authority` (CAMP, IUCN, CITES).

## Export (read-only)

From the `demo` folder:

```
tools\php\php.exe tools\ai\export_drugs.php            # writes examples\manjista.json + examples\demo_drugs_state.json
tools\php\php.exe tools\ai\export_drugs.php --drug 2   # one Drug's JSON to stdout
```

- `examples/manjista.json`: the real Manjista record, used as the one-shot example and test fixture.
- `examples/demo_drugs_state.json`: for every demo Drug, which name languages and sections are filled or empty. Agents research only empty sections.

The exporter runs SELECTs only, inside a read-only transaction, reads the DB login from `demo\.env` (never printed or written), and refuses to run from a browser. Rerun it whenever demo data changes.

## Import

Needs the migration once. `setup.ps1` runs it on a reset; for the existing demo DB run `tools\php\php.exe tools\ai\migrate.php`.

```
tools\php\php.exe tools\ai\import_drugs.php ai_research\out\validated --dry-run   # report only, DB unchanged
tools\php\php.exe tools\ai\import_drugs.php ai_research\out\validated             # one batch, one transaction per Drug
tools\php\php.exe tools\ai\import_drugs.php --undo <batch_id>                       # remove exactly that batch's rows
```

- New Drug: named "Common (Scientific)", `ai_generated = 1`, placeholder icon `No_Image.png`, names in every language, description notes, one `logs` row by `ai-importer`.
- Structured sections (parts used, natural content, medical uses + medical-use notes, dosage forms, food forms, important formulations, lab values, legal status): each row with its notes in the section's context, and one blank note when it has none (the pages INNER JOIN notes, so a row without a note is invisible). A row's first source goes to its reference column (`referene` / `refrence`) where it has one, otherwise to its first note's link; further sources are added to that note as a "References" line.
- Medical uses: a part the demo does not have yet is added to `drug___part`; Reliability values must exist in `efficency_set` (otherwise the Drug is invalid); a `traditional-use` claim always gets Reliability "Traditional use", which is how the page labels it; an `evidence-based` claim must carry "Preclinical evidence" or "Clinical evidence" (and not "Traditional use"), otherwise the Drug is invalid.
- Same scientific name as an existing Drug (author and case ignored) → `skipped-existing`, nothing written (filling existing Drugs comes with ticket 05). A scientific name, synonym or common name that only matches another Drug's synonym or name → `maybe-duplicate`, nothing written. A dry run judges later files in the folder as if earlier ones had been imported, so it reports what a real run would do.
- Pharmacology sections: each heading row with its notes; blank sections write no rows. Basic pharmacology, pharmacokinetics, pharmacodynamics and pharmacovigilance carry an index into the admin's fixed headings, which the schema keeps inside the admin's list (otherwise a page would hide the row). Pharmacovigilance's heading is always the fixed text for its `index`; for the other three a blank heading gets the fixed text and a written one is kept. Experimental and clinical pharmacology are free headings.
- Note HTML is not sanitised yet (ticket 05): do not import unvalidated research output before then.
- Every inserted row is listed in `ai_import_row`. `--undo` deletes exactly those rows and marks the batch undone; the `ai_import_*` tables keep the audit. Undo refuses if an admin or another batch has added rows to one of the batch's Drugs.

## Tests

```
tools\php\php.exe tests\ai\test_drug_export_assemble.php   # no DB
tools\php\php.exe tests\ai\test_import_drugs.php           # imports into the demo DB and undoes every batch
```
