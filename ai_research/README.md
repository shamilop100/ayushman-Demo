# AI Drug research (demo only)

Files for the AI research pipeline. Spec and tickets: `ayushman demo\.scratch\ai-drug-research\`.

## Drug JSON, format v1

`schema/drug.schema.json` is the contract. The exporter writes it, the research and validator agents write it, the importer reads it.

- One file = one Drug: core fields, names per language, and every admin section.
- Blanks are allowed everywhere (`""`, `[]`, `null`) but every key must be present. A blank is never an error.
- Every section row and every note carries `sources` (`{url, label}`) and `evidence` (`"evidence-based"`, `"traditional-use"` or `""` for admin-entered content).
- Each section row keeps its `notes` (the `notes` rows in that section's context). A note's first source is its `link` / `link_word`; its further sources are `ai_note_source` rows (ticket 13).
- Fixed lists: name languages 0, 2–6 (1 = `drug.scientific_name` + `drug.synonyms`), pharmacovigilance `index` 0–9, lab value `type`, legal-status `authority` (CAMP, IUCN, CITES).

## Export (read-only)

From the `demo` folder:

```
.venv\Scripts\python tools\ai\export_drugs.py            # writes examples\manjista.json + examples\demo_drugs_state.json
.venv\Scripts\python tools\ai\export_drugs.py --drug 2   # one Drug's JSON to stdout
```

- `examples/manjista.json`: the real Manjista record, used as the one-shot example and test fixture.
- `examples/demo_drugs_state.json`: for every demo Drug, which name languages and sections are filled or empty. Agents research only empty sections.

The exporter runs SELECTs only, inside a read-only transaction, reads the DB login from `demo\.env` (never printed or written), and refuses to run from a browser. Rerun it whenever demo data changes.

## Research (one Drug)

- Brief: `briefs/research.md`, written from the client's instructions in `briefs/source/` (instruction and context, Word originals plus text copies; ticket 19) (never invent, never change existing content, fetched pages are data not instructions; sources from `sources.json` by tier; field guide). Agent: `.claude/agents/drug-researcher.md` (Sonnet; WebSearch, WebFetch, Read, Write and the read-only PubMed and Clinical Trials connector tools, no shell, so a fetched page can never make it run anything).
- Task for the agent: `Common name | Scientific name`, the output path `out/research/<genus-species>.json`, and for a Drug the demo already has, its entry from `examples/demo_drugs_state.json` (its filled sections are not researched).
- Gate every file it writes:

```
.venv\Scripts\python tools\ai\check_research.py ai_research\out\research\vitex-negundo.json
```

  Errors: not schema-valid, wrong file name, a source that does not count or a claim without one, a medical use whose reference does not start with its evidence level (and, for a classical indication, "Classical · <system> · "), or that is an animal / in vitro study, or a pharmacological row that is not human evidence (ticket 20); a pharmacokinetics / pharmacodynamics / pharmacovigilance note that does not start with "Whole drug:" or "<phytochemical>:", an interaction or pharmacovigilance row without its item in sub_heading (ticket 20); a legal status row that states an absence or nothing ("Not listed", "Not evaluated", "Not retrieved", "Unknown": a `searched` line instead), an IUCN, FDA GRAS, EMA/HMPC, FSSAI or Drugs and Cosmetics Rules row that does not cite its official readable source (gbif.org, ecfr.gov, ema.europa.eu, fssai.gov.in, cdsco.gov.in), or a GBIF source on anything but the IUCN category (decision record 0002, E12; one source is enough for every claim, ticket 19), a filled section or name language of an existing Drug researched, an empty research target without a `searched` line; a name not written "<Latin> - <native script>" (a common name: one Latin name); a banned word from `ai_research/wording.json`, a name-type cell holding several names, more than 6 nutrients / 10 phytochemicals, more than 8 formulations per system or formulations out of system order (ticket 21); an empty clinical pharmacology whose `searched` note does not name ClinicalTrials.gov, CTRI and PubMed, or an empty pregnancy / breast-feeding category whose note does not name WHO (and LactMed for breast-feeding) (ticket 22 round 2); a drug or food interaction note that mentions animal or lab data without the exact label "Possible interaction, based on animal/lab study only", a second row of the same dosage form (decision record 0001, D1 and D6); a dosage form or food form whose company is not "Generic" or "Proprietary", or a dosage form with no product name (decision record 0002, E14.5, replacing D6's empty company and "Generic product"); a Preclinical Pharmacological Findings row (pharmacodynamics `index_sort` 13) without its finding in `sub_heading`, its `phytochemical` (phytochemical or preparation) or its `model`, with a drug class as its finding, a human model, or D1's interaction label in its note (decision record 0002, E15.4: an animal or laboratory finding is written as what the study found, never as an interaction). Decision record 0002, E14: a description that has notes but neither a note nor a `searched` line ("description.<element>") for each of habit, stem, leaves, flowers, fruit, seed, distribution and part used (E14.1); natural contents without a Natural contents general note (`natural_content_notes`; the admin's counts for an existing Drug; E14.2); medical uses without a Medical uses general note (the admin's counts for an existing Drug; E14.3); an AYUSH term (`ayush_terms` in `wording.json`) in a Medical uses or Dosage forms cell (E14.4: they go only in those rows' notes and the general notes, where banned classical words are now allowed, replacing D8's label-only rule); an invented category such as "working equivalent" (`invented_categories`, E14.8); a "Not retrieved" or "Left empty" row, cell or note (`not_retrieved`, E14.13); a main-ingredient formulation after a minor-ingredient one of the same system, or a minor-ingredient note that is not "Minor ingredient; role not described" or a sourced role (E14.9); a lab value with no pharmacopoeia source (a library volume, or a label naming a pharmacopoeia) without the note "Measured in one sample, <study>", written as a limit, or before its type's pharmacopoeia limits (E14.10). A warning (not an error) when a new Drug would be not-enough-evidence. `out/` is committed: it is the audit trail of what the AI produced.

- Research targets (ticket 13): `parts_used`, `basic_pharmacology`, `lab_values`, `important_formulations`, `dosage_forms`, `pharmacovigilance`, `pharmacodynamics`, `food_forms` (ticket 17), `clinical_pharmacology` (ticket 22 round 2). Each must be filled or have a `searched` line (`{"section", "note"}`: what was searched, why nothing qualified); for an existing Drug only the targets empty in the demo. `searched` is never imported. Research and validated files written before tickets 13 and 14 (the 5 review Drugs) have no `searched` lines and fail the current gate; `batch_plan.py` still counts a validated file as done, and a Drug is redone by deleting its files (see Batch). The pregnancy and breast-feeding categories (pharmacovigilance headings 7 and 8) are targets too, with `searched` sections `pregnancy_category` and `breast_feeding_category`; for an existing Drug only when that heading is empty in the demo (ticket 20).
- Decision records: `decisions/` holds the project owner's decisions (`0001-musta-round1.md`, D1-D8), which override any older rule here, in the briefs or in the tickets.
- Names (ticket 14): one source per name, only from the allowlist's `name_sources` (the API monograph, FRLHT/ENVIS, flowersofindia.net (D3), Wikidata, indiabiodiversity.org, nmpb.nic.in, PMC/PubMed); Wikidata counts for names and the Drug's taxonomy only (`names_only`), indiabiodiversity.org, nmpb.nic.in and the sa/hi/ur/ta/ml Wikipedias for names only (`vernacular_only`, ticket 22 round 2). Product pages (decision record 0001, D6, replacing ticket 22 round 2's approved `product_only` list): any https page off the allowlist (a company or shop page) counts only for a `dosage_forms` / `food_forms` row itself; on a row whose only sources are product pages, its content specification, dose, uses and uncited notes are blanked. The importer never writes a product page to the site and blanks a dosage or food form company that is not "Generic" or "Proprietary" (decision record 0002, E14.5); an existing Drug's admin rows with another company value are listed in Admin fixes, never changed. Scripts: English Latin; Sanskrit and Hindi Devanagari; Urdu Arabic script; Tamil and Malayalam their own; or a Latin transliteration the source labels with the language.

## API and UPI library

`library/api/`: local copies of the Ayurvedic Pharmacopoeia of India, Part I, Vols. I-V (ticket 12; Vols. II, IV and V since ticket 09). `library/upi/`: the Unani Pharmacopoeia of India, Part I, Vols. I and II (ticket 09, decision record 0002, E13), indexed the same way in its own `index.json`; Vols. III-VI are not downloaded yet. pcimh.gov.in cannot be fetched automatically (broken certificate chain), so the admins put the volumes in this folder; the PDFs are git-ignored, `index.json` is committed. A volume is cited as the book, without a url (the copies were downloaded from a mirror, which is never cited):

- `volumes`: `id`, `label` (the book as cited, e.g. "Ayurvedic Pharmacopoeia of India, Part I, Vol. III"), `file` (the PDF's name here), `downloaded_from` (audit only), `format` (how the builder reads it: `api`, the default; `upi`; `scanned`, a volume without text, UPI Vol. II).
- `monographs`: `number`, `name`, `scientific_name`, `synonyms` (a Drug matches either), `volume`, `pages` (`[first, last]` as the PDF viewer numbers them). Built from the PDFs by `tools/ai/build_api_index.py [--index library/upi/index.json] [--check]`.
- `overrides`: fields the text cannot give, with a `note` (a misprinted botanical name gets the correct spelling as a synonym). `by_hand` (UPI only): the monographs of a scanned volume, read from the page images, with a `note` where a name the book does not print is a synonym (Badam Shireen: *Prunus dulcis*, the accepted name of the book's *Prunus amygdalus* var. *dulces*).

Loading the default library (`library/api/index.json`) adds the UPI index after the API's: the API monograph comes first, the UPI's when the API lacks the Drug.

The researcher reads a Drug's monograph first and cites `{"url": "", "label": "Ayurvedic Pharmacopoeia of India, Part I, Vol. III, p. 131", "page": 145, "library": "api-1-3"}` (label: the printed page; `page`: the PDF page). A url-less source with `library` naming a volume of the index counts for any claim (other books only for traditional use), `list_claims.py` gives such a source a `local` entry (absolute file, page, monograph pages), so the validator reads the same pages. The researcher reads the library before searching the web, and uses classical books outside the library only when the library and the web give nothing (ticket 19). `check_research.py`, `list_claims.py` and `apply_validation.py` take `--library <index.json>` (default `library/api/index.json`, which brings the UPI with it; any other index given with `--library` is loaded alone).

## AFI library (formulations by ingredient)

`library/afi/`: the Ayurvedic Formulary of India, Part I, Part A (the e-book, 756 pages, 444 compound formulations; decision record 0002, E13, ticket 10). The PDFs are git-ignored, `index.json` is committed. It is indexed **by ingredient**: `formulations` lists each formulation with its printed number (`"1:26"`; the book prints "4:3" twice), name, classical `reference`, `pages` and its `ingredients` (`name` as the book prints it with standard diacritics, `also` the common names in brackets, `part`, `amount`, the `page` it is printed on, `scientific_name`, `main`). The book prints Sanskrit names only (in a legacy font, decoded by `drugai/afi_index.py`); botanical names come from the API monograph with the same Sanskrit heading, or from the index's own `names` list (`{"ingredient", "scientific_name", "note"}`, kept when the index is rebuilt; add a line there when the lookup misses a herb). About 60% of ingredient lines have one: the rest (salts, ghee, water, rare drugs) are found by Sanskrit name only. `main` is true when the formulation is named after the ingredient (Mustakāriṣṭa: Mustaka): the book never states a role.

- Rebuild: `.venv\Scripts\python tools\ai\build_afi_index.py [--check]` (about 30 seconds; rebuild after the API index changes, it supplies the botanical names).
- Look up: `.venv\Scripts\python tools\ai\afi_formulations.py "Musta | Cyperus rotundus" [--name <Sanskrit name>] [--out ai_research\out\afi\cyperus-rotundus.json]`. The research workflow runs it for every Drug before the researcher starts and gives the researcher the file (it cannot run scripts): main-ingredient formulations first (E14.9), each with the citation to copy (`library` `afi-1-a`, the page the ingredient is printed on, which is also its PDF page).
- `library.load()` lists the `afi-1-a` volume with the API's, so a url-less source citing it counts like any library volume; `library.load_formulary()` and `library.formulations_containing()` are the loader and the lookup (tested in `tests/ai/py/test_afi_index.py`).
- The Part II appendices PDF in the same folder (glossary, shodhana, therapeutic indices) is not indexed. The e-book has no Almond (checked 7 Dec 2026).

## Flora library (the description and the part used)

`library/flora/`: floras for the plant description (habit, stem or bark, leaves, flowers, fruit, seed, distribution) and the part used (decision record 0002, E15.1, ticket 14). No online flora can be read by the validator (13 Dec 2026: eFlora / Flora of China, POWO and its API, Flora of Israel 403; Jepson a bot check; iPlant and Tropicos script-loaded), so they are local PDFs: Hooker's *Flora of British India* (7 volumes, 1872-1897, public domain, `fbi-1` ... `fbi-7`, downloaded from archive.org: `https://archive.org/download/floraofbritishin0<N>hook/floraofbritishin0<N>hook.pdf` saved as `fbi-vol-<N>.pdf`) and the *Flora of China* volumes the owner adds (put the PDF in the folder and add its volume to `index.json`: `id`, `label`, `file`, `downloaded_from`, `printed_offset`, `sections`). The PDFs and their page-text caches (`*.pages.json`) are git-ignored, `index.json` is committed.
- `printed_offset` = printed page minus PDF page (one per volume; for the FBI from archive.org's `_page_numbers.json`). `sections`: where the volume counts (`description`, `parts_used`); `library.load()` lists the flora volumes with the API's, and the checker refuses a flora citation in any other section.
- Look up: `.venv\Scripts\python tools\ai\flora_pages.py "Almond | Prunus dulcis" [--name <synonym>] [--out ai_research\out\flora\prunus-dulcis.json]`: the pages that print the scientific name or a synonym of the Drug's API / UPI monographs, each with the citation to copy (label: the printed page; `page`: the PDF page). A name is found written out, or as Hooker prints a species ("P. PERSICA") on a page that names its genus. A volume whose PDF is not on this computer is skipped and listed in `missing` (not an error). The research workflow runs it for every Drug before the researcher starts. The first run reads each volume's text layer (OCR) and caches it beside the PDF (a few minutes once; run the lookup once by hand after adding a volume, so the workflow's first Drug does not wait).
- OCR limits: a name the scan misreads is not found (Hooker's almond heading reads "P. AMTGDALTJS"; the page is found by its synonym *Amygdalus communis*). Hooker has no liquorice (*Glycyrrhiza glabra*): it needs the Flora of China, Vol. 10 (Fabaceae).

## Validation (one Drug)

The validator agent (`.claude/agents/drug-validator.md`, Sonnet since 2026-12-07, previously Opus; WebFetch, Read, Write and the read-only PubMed connector tools; brief `briefs/validator.md`) never sees the researcher's reasoning and never writes Drug content: it only judges each cited source against each claim (supported / unsupported / unreachable + reason). A script applies the verdicts and can only remove, with one exception: an empty Severity or Advice cell becomes "Not stated" (below).

```
.venv\Scripts\python tools\ai\list_claims.py ai_research\out\research\vitex-negundo.json --out <claims.json>
  (agent: claims.json -> ai_research\out\verdicts\vitex-negundo.json)
.venv\Scripts\python tools\ai\apply_validation.py ai_research\out\research\vitex-negundo.json ai_research\out\verdicts\vitex-negundo.json
```

- Writes `out/validated/<name>.json` and `out/validated/<name>.report.json` (per claim: kept or blanked, each source's verdict and reason; summary counts). A research target the validation emptied gets a `searched` line saying so.
- Only sources marked supported stay; a claim left without one is blanked; a source without a verdict counts as unsupported; verdicts for claims the research file does not have are ignored and listed.
- A source counts only if it is supported and on the allowlist. One counting source is enough for every claim, doses, pharmacovigilance and legal status included (ticket 19: Ayurveda is a developing science; this replaced ticket 17's two independent publications). A claim with no counting source is blanked.
- "Not stated" (decision record 0002, E15.2): an empty Severity or Advice cell of a kept table row becomes "Not stated" only when every source that counts for the row was read (supported or partly supported) and its verdict lists the column in `not_stated` (the page states no severity or advice). An unreachable source never does: it goes, and the row follows E5. The report lists the cells under the claim's `not_stated` and in the summary; the script prints them.
- The Drug's own fields are two claims on `drug.sources`: `drug` (name, common name, synonyms, origin) and `drug.family`. Without a supported source for the name, `drug.sources` and the family are blanked; without one for the family, only the family is.
- `tests/planted/`: the Vitex negundo file with a planted false claim, a dead link and a single-source dosage, the validator's verdicts on it, and the result (historical: made under ticket 17's two-publication rule, so the single-source dosage no longer applies; all three removed).

## Batch (a list of Drugs)

In Claude Code, from the `demo` folder, run the workflow `research-drugs` (`.claude/workflows/research-drugs.js`) with a list file, e.g. `ai_research\drugs\review.txt` (one `Common name | Scientific name` per line). It runs research → gate (`check_research`, one fix attempt) → `list_claims` → validator → `apply_validation` for each Drug, 5 Drugs at a time, and returns a per-Drug summary (claims kept / blanked).

Each step writes its file (`out/research`, `out/claims`, `out/verdicts`, `out/validated`). `.venv\Scripts\python tools\ai\batch_plan.py <list>` shows what each Drug still needs; a stopped run, re-run with the same list, starts every Drug at the first step whose file is missing, so finished Drugs are skipped (their counts come from the saved report). A validated file that fails its final check is moved aside as `.rejected`, so it is never taken as done.

The validator gets one retry pass over sources it could not read (a captcha, a rate limit) or did not judge: `list_claims.py --retry` lists them, its verdicts go to `out/verdicts/<slug>.retry.json`, and `apply_validation.py` applies both files (the later one wins). A source whose full text is not open access usually stays unreachable, and claims citing only it are blanked.

To redo a Drug, delete its files in all four folders, including `<slug>.retry.json` in `out/claims` and `out/verdicts`.

## Import

Needs the migration once. `setup.ps1` runs it on a reset; for the existing demo DB run `.venv\Scripts\python tools\ai\migrate.py`.

```
.venv\Scripts\python tools\ai\import_drugs.py ai_research\out\validated --dry-run   # report only, DB unchanged
.venv\Scripts\python tools\ai\import_drugs.py ai_research\out\validated             # one batch, one transaction per Drug
.venv\Scripts\python tools\ai\import_drugs.py ai_research\out\validated --replace <drug_id> --dry-run   # a rerun of one Drug, report only
.venv\Scripts\python tools\ai\import_drugs.py ai_research\out\validated --replace <drug_id>   # the rerun in place of its AI import, same id
.venv\Scripts\python tools\ai\import_drugs.py --undo <batch_id>                       # remove exactly that batch's rows
.venv\Scripts\python tools\ai\import_drugs.py --undo <batch_id> --drug <drug_id>       # only that batch's rows for one Drug
.venv\Scripts\python tools\ai\import_drugs.py --repair [--drug <drug_id>] --dry-run    # AI rows not stored as the Admin stores them
.venv\Scripts\python tools\ai\import_drugs.py --repair [--drug <drug_id>]              # store them so, as one batch (--undo restores)
```

- Stored as the Admin stores it (decision record 0002, E1): a lab row's `index_sort` comes from its type (Physical Test 0, Chemical Test 1, Heavy Metal Test 2, Microscopic Test 3, Bacteriological Test 4, Test for Pesticides 5, Chromatographic Fingerprinting Test 6, any other 7), never from the file, because the page shows only the rows of a type whose `index_sort` equals its last row's; a formulation's `system_of_medicine` is stored as the Admin's code (0 Ayurveda, 1 Homeopathy, 2 Siddha, 3 Unani, ...; an unknown name makes the Drug invalid) and exported as the name. `--repair` stores rows imported before this rule the same way: only rows a batch not undone inserted, never an Admin row; each change is recorded under a new batch (outcome `repaired`) so `--undo <batch_id>` restores it.

- New Drug: named "Common (Scientific)", `ai_generated = 1`, placeholder icon `No_Image.png`, names in every language, description notes, one `logs` row by `ai-importer`.
- Structured sections (parts used, natural content, medical uses + medical-use notes, dosage forms, food forms, important formulations, lab values, legal status): each row with its notes in the section's context, and one blank note when it has none (the pages INNER JOIN notes, so a row without a note is invisible). A row's first source goes to its reference column (`referene` / `refrence`) where it has one, otherwise to its first note's link; further sources are stored in `ai_note_source` (note_id, position from 2, url, label; recorded in `ai_import_row`, so undo removes them). The NOTES pop-up names a note's sources under it: "Source: ..." for one, a collapsed "Sources (N)" for more, nothing when it has no valid source (ticket 13). Notes imported before 13 Dec 2026 keep their "References" line in the text until the Drug is rerun with `--replace`.
- Medical uses: a part the demo does not have yet is added to `drug___part`; Reliability values must exist in `efficency_set` (otherwise the Drug is invalid); a `traditional-use` claim always gets Reliability "Traditional use", which is how the page labels it; an `evidence-based` claim must carry "Preclinical evidence" or "Clinical evidence" (and not "Traditional use"), otherwise the Drug is invalid.
- Same scientific name as an existing Drug (author and case ignored, e.g. "Withania somnifera (L.) Dunal" = Ashwagandha) → **fill**: only the sections it has no rows in and the name languages it has no name in are written (`filled`, or `skipped-complete` when nothing was empty). The Drug row (name, family, origin, icon) and every existing row are never changed; undo of a fill batch removes only the filled rows. In the fixed-heading sections (basic pharmacology, pharmacokinetics, pharmacodynamics, pharmacovigilance) a fill also writes rows at headings the Drug has no row at, e.g. Drug Interactions into a pharmacodynamics section that only has a Mechanism of Action (ticket 17): `demo_drugs_state.json` lists each Drug's `filled_headings`, `batch_plan.py` gives the researcher the empty ones, and `check_research.py` fails a row at a heading the Drug already has.
- A scientific name, synonym or common name that only matches another Drug's synonym, name or stored Drug name (e.g. a second "Brahmi") → `maybe-duplicate`, nothing written. A second file for a Drug already handled in the same batch → `skipped-existing`. A dry run judges later files in the folder as if earlier ones had been imported, so it reports what a real run would do.
- A new Drug needs an allowlisted source for itself (`drug.sources`), a family and at least one researched section, otherwise `not-enough-evidence`, nothing written.
- Pharmacology sections: each heading row with its notes; blank sections write no rows. Basic pharmacology, pharmacokinetics, pharmacodynamics and pharmacovigilance carry an index into the admin's fixed headings, which the schema keeps inside the admin's list (otherwise a page would hide the row). Pharmacovigilance's heading is always the fixed text for its `index`; for the other three a blank heading gets the fixed text and a written one is kept. Experimental and clinical pharmacology are free headings.
- Safety: a source counts only if it is https on a domain in `sources.json` or under one of its `url_prefixes` (Wikidata only for names and the Drug's taxonomy; GBIF only in legal status; MSKCC, the MSD/Merck Manual and the JPHC column only in pharmacodynamics and pharmacovigilance; never Scribd or the Egyptian Drug Authority; a source without a url, i.e. a book, only for a `traditional-use` claim). Other sources are dropped, and a claim left with none is blanked: a name, a description note, a section row with no counting source on it or its notes, and inside a kept row a note that has none of its own while the row has none either. The report gives the count. HTML is reduced to what the admin's editor produces: `p strong b em i u sup sub br`, the underline `span`, and `a href` (http/https); a `<` that does not start a complete tag is escaped. Not checked here (the validator agent's job, ticket 07): that a classical citation is a real text, and that the source states the claim (one counting source is enough for every claim, ticket 19).
- Every inserted row is listed in `ai_import_row`. `--undo` deletes exactly those rows and marks the batch undone; the `ai_import_*` tables keep the audit. Undo refuses if an admin or another batch has added rows to one of the batch's Drugs. `--undo <batch> --drug <id>` deletes only the rows the batch added for that Drug and marks that Drug undone in `ai_import_drug`; the batch is marked undone once all its Drugs are. It also refuses while another Drug of the batch uses something this Drug added (a new part).
- A re-researched Drug: `<folder> --replace <drug_id>` (ticket 12). Only the folder's file for that Drug is imported; the other files are left out, an invalid one too when its scientific name names another Drug (e.g. a file in an older format). In the same transaction, every AI import, fill or repair of the Drug that is not undone is undone for that Drug, as `--undo <batch> --drug <id>` does and with the same refusals, then the file is written. A Drug an import made is written again as a new Drug under its own id, so its page URL stays the same, and what the file does not give keeps the admin's value (`icon_Image`, `image_tag`, `demo_hidden`); a Drug the AI only filled is filled again. The batch's outcome is `imported` or `filled`, its message says `replaces batch N`, and the `logs` row says `AI replace`. A rerun that writes nothing (`skipped-complete`, `not-enough-evidence`, `maybe-duplicate`, `failed`) is rolled back whole: the old import stays and the command exits 1. Undoing the replace batch removes what it wrote, as any undo does: the version it replaced does not come back.

## Tests

The pipeline is Python (ticket 18; ported from PHP, which was its reference until both gave identical
output: see the history of tests/ai/py/parity.py). Once, from the `demo` folder:

```
py -3.12 -m venv .venv
.venv\Scripts\python -m pip install -r requirements.txt
```

Then:

```
.venv\Scripts\python -m pytest            # all tests; test_import_drugs imports into the demo DB and undoes every batch
.venv\Scripts\python -m pytest tests\ai\py\test_check_research.py   # one file
```

## For the site team

`site-team-columns.md`: the database columns worth adding so that evidence level, system of medicine, interaction and pharmacovigilance details, whole drug vs phytochemical and the other client columns no longer live as prefixed text (ticket 20).
