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

Tests: `tools\php\php.exe tests\ai\test_drug_export_assemble.php`
