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

**After updating (rollout):**
1. Add tests for each change.
2. Rerun Musta, Almond, Ashoka and Manjista.
3. Rerun the reference comparison and show what changed against `reference-2026-12-02.md` (commit a64ecfa).
4. Dry-run import; import only after the owner approves.
