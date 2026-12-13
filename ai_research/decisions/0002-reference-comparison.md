# Decision Record 0002: rules from the Almond, Ashoka and Manjista reference comparison

**Project:** AYUSHMAN AI drug research pipeline
**Decided by:** project owner (approved 2 Dec 2026)
**Date:** 2 Dec 2026
**Status:** ✅ Decided. Apply to every Drug from now on.
**Based on:** `ai_research/out/compare/reference-2026-12-02.md` (round 3 results compared with the client's pages)
**Applies to:** `ai_research/briefs/research.md`, `sources.json`, `tools/ai/check_research.py` (the gate), the
validator and `apply_validation.py`, `export_drugs.py` and the importer

> These decisions **override** the brief, the spec and earlier tickets where they conflict. Decision Record 0001
> (D1-D8) still applies; where this record changes how D5 or D6 is applied, this record wins.

---

## Why: the five root causes

| # | Root cause | Example |
|---|---|---|
| R1 | Admin rows block research: a section with any row is never researched, and the demo database is a trimmed copy | Ashoka: "Demo lectin compound" stands where the reference has 26 compounds |
| R2 | The validator drops a whole row over one unsupported phrase | Almond's only dosage form (oil, 10 mL twice daily) dropped over "from ripe kernels" |
| R3 | The researcher does not follow through on its own sources, and nothing checks it | Ashoka: human studies cited but no Pharmacological medical-use row; Manjista: no search notes |
| R4 | Evidence about the wrong thing | Manjista: all 6 side-effect rows come from RA-700, an injected isolated compound |
| R5 | Layout differences and unclear rules | Almond milk is a dosage form on the reference and a food form in ours |

---

## E1. Placeholder rows count as empty (R1)

**Rule:**
- A cell matching a placeholder pattern counts as **empty**. Patterns: text starting `Demo ` or containing `(demo)`,
  `Placeholder`, `Demo value`, `Demo reference`, or a link to `example.invalid`.
- Placeholders are detected **cell by cell**:
  - a row whose main cell (name, disease, compound, form, parameter) is a placeholder counts as an empty row;
  - a placeholder note or value empties only that cell;
  - a placeholder stored under the wrong heading frees the heading it actually sits in.
- The importer replaces placeholder rows and cells. Each replacement is logged in the batch, and `--undo`
  restores the placeholder.

**Storage as the Admin stores it (added 7 Dec 2026):** the importer stores every value the way the Admin form does,
because the public page depends on it:
- **Lab values:** `index_sort` comes from the test type, as `backend_lab_values.php` sets it (Physical Test 0,
  Chemical Test 1, Heavy Metal Test 2, Microscopic Test 3, Bacteriological Test 4, Test for Pesticides 5,
  Chromatographic Fingerprinting Test 6, anything else 7). A running number hides rows: the page shows only rows whose
  `index_sort` equals the group's last one.
- **Important formulations:** `system_of_medicine` is stored as the Admin's code (0 Ayurveda, 1 Homeopathy, 2 Siddha,
  3 Unani, 4 Allopathic, 5 Traditional Chinese Medicine, 6 Western Herbal Medicine), never the name. A name shows
  as "Ayurveda" whatever it says.
- Rows already imported are repaired in place, each change recorded in `ai_import_replaced` so undo restores it.

## E2. Admin-filled list sections: additions only (R1)

**Rule:**
- In **list sections**, the AI may **add** missing rows to a section the admins have filled. List sections: names,
  natural contents, medical uses, dosage forms, food forms, lab values, legal status, important formulations, and
  (added 3 Dec) parts used.
- An admin row is **never edited or deleted** by these additions (the Admin check, E11, is the only exception).
- **Fixed-heading sections** (the pharmacology sections and pharmacovigilance) stay as they are: only empty headings
  are researched.
- **Duplicate check:** a new row is skipped when it matches an admin row on its key:

  | Section | Key |
  |---|---|
  | Names | Same language and same Latin half (case and accents ignored) |
  | Natural contents | Same compound, including known synonyms |
  | Medical uses | Same disease and same level (Classical / Pharmacological) |
  | Dosage forms, food forms | Same form |
  | Lab values | Same parameter |
  | Legal status | Same authority |
  | Important formulations | Same formulation name |

- When a match is uncertain, the importer skips the row and lists it as **maybe-duplicate** for review.

## E3. Admin rows that break D1-D8 are reported, never changed (R1)

**Rule:** for an existing Drug, the pipeline writes an **Admin fixes** list: every admin row that breaks a rule in
0001 or 0002. Examples from Manjista:
- the pregnancy category "Caution-consult your physician" with no source (D2);
- brand "Majishta Powder" and company "Consumer product" (D6);
- "Improve skin colour -Varnya" in column 3 (D8);
- the name "मजीठ majith" (D3 format).

The admins decide; the pipeline changes nothing about these rule breaks.

## E11. Admin check: admin content is checked like AI content (added 3 Dec 2026, after round 4)

**Why:** the admin content was itself copied from a free Claude chat without checking, so it may hold made-up facts.

**Rule:** every existing Drug the pipeline researches also gets an **Admin check**: its admin rows go through the
validator. A row that cites a source has that source opened and judged; a row that cites none gets a search of the
allowed sources (`sources.json`) for one.
- **Unsupported** (the cited or found source was opened and does not say it): the importer **removes the row
  automatically**, records it so `--undo` restores it, and lists it in the import report with the source and reason.
- **Partly supported**: only the unsupported detail is removed (a cell, or phrases of a note, as E5); the row stays.
- **No source found, or the source could not be opened**: the row stays and is listed separately ("no source
  found"). It is removed only if the owner chooses it.
- When an admin row is removed, an AI row on the same thing (E2 key) is no longer a duplicate and is added.
- Rule breaks (E3: brand names, a category without a source ...) stay report-only.

## E4. D5's cap counts admin rows (R1)

**Rule:** Natural contents section B shows **at most 10 phytochemicals in total**, admin rows included. The AI
adds its best-ranked compounds (D5) only up to 10, and never removes an admin row.

## E5. The validator blanks only what is unsupported (R2)

**Rule:**
- When a source supports a row's **core** but not one detail, only that cell or phrase is blanked and the row is
  kept.
- A row is dropped only when its core is unsupported.

  | Section | Core |
  |---|---|
  | Dosage forms | Form, and dose or route |
  | Medical uses | Disease, level, source |
  | Natural contents | Compound, part |
  | Names | Both halves |
  | Lab values | Parameter, value |
  | Legal status | Authority, status |
  | Pharmacology and pharmacovigilance rows | Heading text |

- In a note citing several sources, each sentence is kept if one of its sources supports the whole sentence.
- **Second look (added 3 Dec):** a note of more than one sentence that the validator judged `unsupported` as a whole
  is judged once more, sentence by sentence; only the unsupported sentences are removed. (Round 4 lost Ashoka's only
  clinical row over one sentence.)

## E6. The researcher follows through on its own sources (R3)

The gate checks all four, for every Drug:
1. Every human study cited in clinical pharmacology also has a **Pharmacological** medical-use row.
2. Every plant part named in a cited study appears in **Parts used**.
3. A **Classical** row cites a classical source: the Ayurvedic Pharmacopoeia of India (API) monographs in the
   library, or a text `sources.json` marks as classical or traditional. A modern review that only mentions a
   traditional use does not count: such a use goes in Notes or under Pharmacological.
4. Every empty section **and every empty fixed heading** has a `searched` line naming what was searched. This
   includes pharmacokinetics, description details, and Drugs that already exist.

## E7. Evidence must be about this herb (R4)

**Rule:**
- Rows rest on the crude drug or an extract of **this species**.
- A study of an isolated compound or of another species may be used only in Natural contents and Experimental
  pharmacology, and only with the label **"isolated compound, not the crude drug"**.
- Such studies are never used in medical uses, pharmacokinetics, pharmacovigilance or interactions.
- **Animal pharmacokinetics (added 3 Dec):** a pharmacokinetics heading with no human study may be filled from an
  animal study in which the animals were given the crude drug or its extract (never an isolated compound); the note
  says what was measured and "Animal data".
- **The source's part wins (added 3 Dec):** a row names the part its source names (e.g. Stem, from a stem monograph),
  even when admin rows say another part; a conflicting admin row goes through the Admin check (E11).

## E8. The reference page as leads, never content (R3, R5)

**Rule:**
- When a reference page exists at `ai_research/reference/<slug>.pdf`, its items become **leads**: compound names,
  uses, dosage forms, names.
  - The folder is kept out of git.
  - Pages come from the owner. The pipeline does not fetch the client's live site without the client's permission.
- Each lead must end as a sourced row or a `searched` line saying why not.
- Nothing is copied from the reference: no text, doses or values.
- A Drug without a reference page simply has no leads.

## E9. Food products and the dosage-form table (R5; clarifies D6)

**Rule:**
- Food products go in **Food forms**: milk, flour, butter, flakes, roasted or blanched nuts.
- **Dosage forms** hold medicinal preparations: oil, powder, capsule, tablet, decoction, extract, syrup.
- In Dosage forms:
  - Brand: **"Generic product"**;
  - Company: empty;
  - the form column carries the type (Oil, Powder, Extract).
- Raw and roasted count as **one** form unless a source gives them different doses.

## E10. Names, doses, evidence levels and terms (R5)

- **Names:** a name is shown only when a name source gives both halves (`Latin - native script`). A name with no
  sourced native script stays out; its lead makes the researcher search for the script (D3).
- **Doses:** only from a pharmacopoeia or a human study. Never from unsourced serving advice (e.g. "up to 23
  almonds a day", "90 ml"). With no such source, Dosage stays empty with a `searched` line.
- **Evidence level:** add **"Non-randomised trial"** (human studies without randomisation, e.g. single-arm; a randomised open-label trial stays "RCT") to SR/MA, RCT,
  Cohort and Case report.
- **Column 3 wording:** use the modern term the cited source uses (e.g. "Heavy menstrual bleeding" or
  "Menorrhagia"). There is no fixed term list for now (D8 still applies).

---

> **E12-E14 added 7 Dec 2026** (grilling with the owner, after the four Drugs showed no legal status, hidden lab
> values and Almond's empty lab values and formulations; and the owner's Almond review, `Almond_review.md`, with the
> owner's licorice monograph made by their own prompt, both kept out of git in `demo picture (remove)/`).

## E12. Legal status sources that can be read (R3)

**Why:** the validator cannot read the IUCN Red List (HTTP 403) or the CITES checklist (a JavaScript app), so every
IUCN and CITES row was dropped as unreachable. Only Ashoka kept one, through a PubMed paper.

**Rule:**
- **IUCN:** the category is taken from **GBIF** (gbif.org species page or API), cited as "IUCN Red List category via
  GBIF". GBIF is used for the IUCN category only.
- **CITES:** a CITES row appears only when a readable source (a paper, the CITES appendices PDF) states a listing.
  No "Not listed" rows. (Species+ with an owner-registered token may come later if the client wants CITES on every
  Drug.)
- **Further classifications**, each only when an official, readable source states it: US FDA GRAS (eCFR, 21 CFR
  184), EMA/HMPC monograph status, FSSAI, Drugs and Cosmetics Rules Schedule E(1).
- A classification with no readable source is a `searched` line, never a "Not retrieved" row.

## E13. The pharmacopoeia library: API, UPI and AFI (R3)

**Why:** the library holds only the Ayurvedic Pharmacopoeia of India (API) Part I. Almond has no API monograph, so it
got no lab values and no formulations.

**Rule:**
- The library adds the **Unani Pharmacopoeia of India (UPI) Part I, all volumes** and the **Ayurvedic Formulary of
  India (AFI) Part I**. pcimh.gov.in cannot be fetched automatically, so the owner downloads the PDFs into
  `ai_research/library/upi/` and `ai_research/library/afi/` (git-ignored, like the API).
- The UPI is indexed like the API: one monograph per herb, by scientific name and synonyms, with page ranges. Lab
  values and doses then come from whichever pharmacopoeia has the Drug, API first.
- The AFI is indexed **by ingredient**: each formulation with the herbs in it (Sanskrit and Latin names) and its
  pages. The researcher gets "formulations containing this Drug" and picks them as E14.9 says, citing the AFI page.
- Citation is unchanged: a volume is cited as the book, without a url, with the printed page.

## E14. The owner's Almond review (R5)

**Why:** the owner compared Almond with a licorice monograph their own prompt produced and listed what the site needs.
Each point applies to every Drug from now on.

**Rule:**
1. **Description covers the whole plant:** habit and size, stem or bark, leaves, flowers, fruit, seed, distribution
   and cultivation, then the part used, from flora or pharmacopoeia sources. An element with no source gets a
   `searched` line. The gate checks each element is present or searched.
2. **Natural contents general note:** a short general note above the natural contents table (what the signature
   compounds are, how content varies with species, origin and processing). The site gets a place for it, built like
   the Medical uses notes: notes stored against the Drug with their own context, shown above the table, editable in
   the Admin.
3. **Medical uses general note is required** whenever the Drug has medical uses: a short summary of the evidence and
   the traditional view. The gate fails when it is empty and the table has rows.
4. **AYUSH terms only in notes:** the Medical uses and Dosage forms table cells use modern medical terms only.
   Ayurveda, Siddha, Unani and other AYUSH terms (e.g. *Vata*, *Kapha*, *Rasayana*, *Jwara*) go only in the Medical
   uses notes and the Dosage form notes. The gate flags them in cells using a term list the owner can extend.
5. **Company is "Generic" or "Proprietary"**, in the Dosage forms and Food forms company columns. The brand or
   product name stays in its own column. Admin rows that break this go on the Admin fixes report (E3). This replaces
   E9's "Generic product".
6. **Pharmacodynamics and pharmacovigilance as tables with real columns.** These headings become tables whose
   columns are stored in their own database columns, shown as tables on the public page, searchable, and editable in
   the Admin:

   | Heading | Columns |
   |---|---|
   | PD Site of therapeutic action | Site · Compound · Effect · Evidence |
   | PD Drug interactions | Interacting drug · Phytochemical · Mechanism · Severity · Notes |
   | PD Food interactions | Food · Phytochemical · Mechanism · Severity · Notes |
   | PV Side effects; Other ADRs | Item · Phytochemical or whole drug · Severity · Evidence · Notes |
   | PV Contraindicated in / with; Precautions in diseases / with other medicines | as above, plus Advice |
   | PV Pregnancy category | Classification system · Category · Trimester · Advice · Exposure / preparation · Evidence · Notes |
   | PV Breast-feeding category | as Pregnancy, without Trimester |

   - The first column (Site, Interacting drug, Food, Item, Classification system) is the existing `sub_heading`;
     Notes is the existing note. The rest are new nullable columns on the two tables.
   - **Evidence** is filled from the row's sources, never typed.
   - **Severity:** Mild, Moderate, Severe, Not stated. **Advice:** Avoid, Caution, Monitor. Wording like "Avoid or
     monitor" becomes the stricter value with the rest in Notes; regulatory wording ("Contraindicated", "Not
     recommended") goes in Notes.
   - The other headings (mechanism, onset, dose-response, physiological effects, potency, duration, timing,
     frequency, modifying factors, duration of use, toxicity, elderly and paediatric use) stay heading + notes.
   - Admin rows are never split into the new columns; they go on the Admin fixes report (E3).
7. **Empty tables are hidden:** the public page hides any heading or table with no rows, in every section.
8. **No invented categories:** only a category a source states. No "working equivalent" or editorial categories.
9. **Formulations:** main-ingredient formulations first. Minor-ingredient ones only while under the limit, noted
   "Minor ingredient; role not described" unless a source states the role.
10. **Measured lab values:** when no pharmacopoeia covers the Drug, a published analysis may give a lab value, noted
    "Measured in one sample, <study>", never presented as a limit. Pharmacopoeia limits come first.
11. **Part used details:** each part used carries market names, substitutes and adulterants in its notes, sourced.
12. **No abbreviations in table cells:** full names ("glycyrrhizin", not "GZ"). Abbreviations only in notes, after
    the full name once.
13. **"Not retrieved" is never a row:** it stays a `searched` line, reported to the owner, never shown.
14. **New allowed sources:** MSKCC "About Herbs" and the MSD/Merck Manual (clinical: interactions and safety); US
    eCFR (FDA GRAS); GBIF (IUCN category, E12); the *Journal of Primary Health Care* "Potion or Poison?" column, cited
    by DOI as a secondary safety source ranked below official monographs and MSKCC. **Not allowed:** Scribd, product
    or shop listings, title-only citations, and the Egyptian Drug Authority monographs (their PDF text cannot be
    read automatically; may return as a local library like E13).
15. Pharmacokinetics stays heading + notes for now.

### E12-E14: how they are tested

Tests check behaviour at the seams the pipeline already has, no new ones:
- **The gate** (`check_research.py` on a Drug file, as `test_check_research.py` and `test_decision_0002.py` do):
  E12 legal-status rules, E14.1, 3, 4, 8, 12, 13 and the fixed Severity/Advice values.
- **The importer against the demo database** (dry run, import, undo, as `test_import_drugs.py` does): the E1 storage
  fixes and repair with undo, the new pharmacology columns, the Natural contents note, E14.5 company values and the
  Admin fixes report.
- **The public Drug page** through the Django test client (as `tests/web` does): the new tables, the Natural contents
  note, and empty tables hidden.
- **The library loader and index builder** (as the API index is tested): UPI monographs found by name; AFI
  formulations found by ingredient.

### E12-E14: out of scope

- Pharmacokinetics as a table; CITES through Species+; Egyptian Drug Authority monographs.
- Moving existing Admin pharmacology rows into the new columns (the owner's team does this in the Admin).
- Reruns of Drugs other than Almond until the owner approves Almond.

## E15. The owner's answers on the Almond rerun (added 13 Dec 2026)

**Why:** the Almond rerun under E12-E14 (ticket 11, report `ai_research/out/compare/almond-2026-12-07-e12-e14.md`)
left six points for the owner. These are the answers. Each applies to every Drug from now on.

**Rule:**
1. **Sources: discover anywhere, cite only credible, publish only verified.** The researcher may find a page on any
   website. A source counts only when it is credible enough to be on the allowed list. A claim is published only
   after the validator has checked it against its own source. **Floras join the sources** for the description
   (E14.1). They count for the description and the part used, not for uses, doses or safety. No online flora can be
   read automatically (13 Dec 2026: eFlora / Flora of China, POWO and its API, Flora of Israel refuse with 403;
   Jepson shows a bot check; iPlant and Tropicos load their text by script), so the floras are a **local library**
   like E13 (`ai_research/library/flora/`, git-ignored PDFs), cited as the book with the printed page: Hooker's
   *Flora of British India* (7 volumes, 1872-1897, public domain, downloaded from archive.org) and the *Flora of
   China* volumes the owner downloads for the Drugs' families. A lookup gives the researcher the pages that name
   the Drug.
2. **"Not stated" only after the source was read.** An empty Severity or Advice cell becomes "Not stated" only when
   the validator opened the row's source and read it, and the source gives no severity or advice. When the source
   could not be opened, the row follows E5 (unreachable), never "Not stated". Advice gets "Not stated" as a fourth
   value (Avoid, Caution, Monitor, Not stated); E14.6 listed only three.
3. **Accepted abbreviations:** "UPI" and "LDL" may stay in table cells. They join `abbreviations_allowed` in
   `ai_research/wording.json`. The owner adds others the same way. E14.12 still holds for every other abbreviation.
   Added 13 Dec 2026 after ticket 16: "API", "IUCN", "CFR" (the official short names of a source or authority) and
   "CYP3A4" (an enzyme's name). BMI, RCT, UV and LC-MS are written in full; a compound such as "RA-VII" gets its
   full name.
4. **Preclinical findings are kept apart from drug interactions.** A drug-interactions row needs a source that
   states the interaction with that drug or drug class. A finding from an animal or laboratory study is kept, never
   thrown away, but goes in a new **Preclinical pharmacological findings** table, written as what the study found
   (e.g. "Almond paste reduced acetylcholinesterase activity in rats"), never as an interaction. A drug class
   inferred from such a mechanism is never put in the drug-interactions table.
5. **Material and regulatory scope.** The researcher and the validator check each claim against the source on:
   the exact plant species; the plant part (kernel, leaf, bark ...); the material type (sweet almond, bitter
   almond); the preparation (oil, extract, powder ...); the intended use and the scope of a regulation. A row whose
   source is about another part, material or preparation may stay as context, with its note naming what the source
   covers, and is never presented as evidence for the Drug's own part. Example: the US FDA GRAS row for bitter
   almond essential oil (21 CFR 182.20) stays, noted as covering bitter almond oil, not the sweet almond kernel.
6. **Main, Minor or Unclassified formulations** (replaces E14.9's "main = named after the Drug"):
   - **Main** only when an authoritative source states that the formulation is a principal or main one for this
     Drug; **Minor** only when such a source states it is minor; otherwise **Unclassified**. Never from the name or
     popularity.
   - Whether the formulation is **named after the Drug** or **contains it as an ingredient** is recorded separately
     from the classification (the AFI index's `named_after: true`, called `main` until 13 Dec 2026).
   - Every Main or Minor classification stores its source and citation.
   - A formulation is never dropped because its classification is unknown. Order: Main, then Unclassified, then
     Minor. E14.9's limit of 8 per system stays. It applies to research files only: the public page shows every formulation, so no Admin row is hidden
     (owner, 13 Dec 2026).
   - Applies to existing and future formulations: rows the AI imported are reclassified (undoable); Admin rows are
     never changed and go on the Admin fixes report (E3).
7. **Rollout:** ticket 11 now runs **Almond and Liquorice** (*Glycyrrhiza glabra*, Yashtimadhu, Malayalam
   ഇരട്ടി മധുരം; Admin Drug 18 in the demo), both from scratch, after the tickets for points 1-6. Both are
   dry-run imported and shown to the owner; imported only on approval. The other Drugs still wait for that approval.
   The demo database was rebuilt by `setup.ps1` on 13 Dec 2026 and the owner kept it: Almond is imported as a new
   Drug, and Musta and the Ashoka, Manjista, Amalaki and Nirgundi fills are no longer in the demo.

---

## Changes to apply (for Claude Code)

| # | File / part | Change |
|---|---|---|
| E1 | `export_drugs.py` (state), importer | Placeholder patterns; placeholder cells count as empty; replacements logged and undoable |
| E2 | Brief, `export_drugs.py`, gate, importer | Additions to admin list sections; duplicate keys; maybe-duplicate list |
| E3 | Importer report | "Admin fixes" list per existing Drug |
| E4 | Brief (Section 8), gate | Cap 10 including admin rows |
| E5 | Validator brief, `apply_validation.py` | Blank cells and phrases; drop a row only when its core is unsupported |
| E6 | Gate (`check_research.py`), brief | The four follow-through checks |
| E7 | Brief, validator brief | Species and crude-drug rule; isolated-compound label |
| E8 | Workflow, researcher brief, `.gitignore` | `ai_research/reference/`; leads in; every lead accounted for |
| E9 | Brief (Section 16), importer | Food vs dosage forms; Brand "Generic product"; one form for raw and roasted |
| E10 | Brief, schema (evidence levels), gate | Names, doses, "Non-randomised trial", column 3 wording |
| E1 (7 Dec) | Importer; repair of imported rows | Lab `index_sort` from type; `system_of_medicine` codes; repair undoable |
| E12 | Brief, `sources.json`, validator brief, gate | GBIF for IUCN; CITES only when stated; further classifications |
| E13 | Library loader and index builders, brief | UPI index by herb; AFI index by ingredient |
| E14 | Site (database, Admin form, public page), schema, brief, validator brief, gate, importer, `sources.json` | Points 1-15 |
| E15 (13 Dec) | `sources.json`, briefs, validator brief, `apply_validation.py`, `wording.json`, gate, site (new table, formulation columns), schema, importer | Points 1-7 (tickets 14-19, then 11) |

**Rollout for E12-E14 (7 Dec 2026):** storage repair → site change → pipeline change → UPI/AFI library (after the
owner's downloads) → full rerun of **Almond only** → dry run → owner review. The other Drugs follow only after the
owner approves Almond.

**After updating (rollout):**
1. Add tests for each change.
2. Rerun Musta, Almond, Ashoka and Manjista.
3. Rerun the reference comparison and show what changed against `reference-2026-12-02.md` (commit a64ecfa).
4. Dry-run import; import only after the owner approves.
