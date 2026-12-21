# Decision Record 0003: the owner's context document (Yashtimadhu review)

**Project:** AYUSHMAN AI drug research pipeline
**Decided by:** project owner (the context document; answers to the open questions 21 Dec 2026)
**Date:** 21 Dec 2026
**Status:** ✅ Decided. Apply to every Drug from now on; existing Drugs are brought up to it section by section with the
section rerun (`ai_research/README.md`, "Section rerun").
**Based on:** `ai_research/decisions/context.docx` (the "Rules" part and the numbered sections; its reference site list
at the end is dropped) and its pictures in `ai_research/decisions/context-images/`
**Applies to:** `ai_research/briefs/research.md`, `ai_research/briefs/validator.md`, `ai_research/wording.json`,
`tools/ai/check_research.py` (the gate) and the importer

> **The context document wins over older rules.** Where it conflicts with Decision Records 0001 or 0002, the brief,
> the spec or a ticket, this record wins. The rules it replaces are listed below; everything else in 0001 and 0002
> still applies.

This record holds the general rules (the document's "Rules" part) and sections 1, 4 and 5. Each other section
(6 Description to 20) is decided by its own section chat in `ai_research/decisions/0003-context/<section>.md`, named
after the section's Drug JSON key (`medical_uses.md`, `pharmacokinetics.md` ...). A section file wins over the brief for
that section and lists the older rules it replaces.

## General rules

| # | Rule (context document) | How the pipeline applies it |
|---|---|---|
| G1 | **Language.** Professional level, evidence-based. No explanation through Ayurveda, Siddha or Homeopathy theory. | Brief, "Professional language". The validator marks classical theory outside Medical uses `unsupported` ("classical theory"). |
| G2 | **No vague terms:** not "blood purifier", "stomach problems", "liver problems", "eye diseases", "throat diseases" or "cancer". Use specific terms. | `wording.json` `banned` (anywhere, whole words) and `banned_alone` ("cancer" only as the whole cell, so "Breast cancer" passes; answer 4). Checker. |
| G3 | **AYUSH terms only in Medical uses,** each followed by a hyphen and its English ("Jwaram-Fever", "Pandu-Anemia"): in the medical uses tables, the notes under them and the Medical uses notes. | `wording.ayush_term_problems`: a term of `ayush_terms` outside Medical uses fails; inside, it fails unless "-English" follows. The only exception is a formulation's own name and `dosage_form_som` (answer 3). Replaces E14.4. |
| G4 | **One item per row,** so each row can be pasted into the back end. | The first column of every table: parts used, natural contents, medical uses, dosage forms, food forms, formulations, lab values, and every pharmacodynamics and pharmacovigilance table row (`wording.one_name_problems`). |
| G5 | **Whole drug vs phytochemical.** In sections 13, 14 and 15 (pharmacokinetics, pharmacodynamics, pharmacovigilance) every block says whether it describes the whole drug or a named phytochemical. | `research.pharmacology_block_problems`: the row's `phytochemical` column, or its note starts "Whole drug:" / "<phytochemical>:". This now includes the pregnancy and breast-feeding rows (pharmacovigilance 7 and 8). A subject that is only an abbreviation fails. A row with no such note fails ("the row says nothing"). |
| G6 | **Evidence labels:** SR/MA, RCT, cohort, case report, animal, in vitro, with the OCEBM levels. Keep animal doses apart from human doses. | Written "(RCT, Level 1b)". `general_rules.EVIDENCE_LABEL` and `STUDY_TYPES` hold the fixed OCEBM 2009 table, and the checker refuses a level that does not belong to the type (answer 1). The validator judges that the study is of that type. |
| G7 | **Missing data:** leave the cell empty; never invent values, references or doses. | Already the rule (E14.13 and the `searched` lines); unchanged. |
| G8 | **Short references:** Journal, year, PMID or DOI. Classical texts as [A.H, C-12, S-56]. | `general_rules.reference_problems`: a PubMed, PMC or DOI url needs a label "J Ethnopharmacol 2020, PMID 31883475" (or DOI). A source with no url and no library volume needs the bracket form "[text, sthana-chapter, S-shloka]" (answer 2). Texts and sthanas come from `wording.json` `classical_texts` and `classical_sections`, which the owner extends. |
| G9 | **Table sections** are delivered as tables with the exact column headings given. | Per section, by the section chats. |
| G10 | **Compounds** written with the full name first: "Glycyrrhizin (GZ)". | `wording.undefined_abbreviations`: an abbreviation in a cell passes after its full name in brackets, if the name's words spell it. After that it may stand alone in the same text. Evidence labels and `abbreviations_allowed` also pass. Changes E14.12, which allowed no abbreviation in a cell. |
| G11 | **Word limits** ("under 400 words", "under 300 words", "each point under 200 words" ...). | `wording.word_limit_problems` fails a cell or a section over its limit. Each section chat registers its limits in `wording.json` `word_limits`: `{"where": "<regex matching the whole cell path>", "max": 400, "per": "cell" or "all", "rule": "0003, Description"}`, e.g. `"where": "description\\[\\d+\\]\\.html", "per": "all"` for the whole Description, or `"where": "parts_used\\[\\d+\\]\\.property_html"` for each Part used description. |

## Section 1: Drug title and names

- Title: the English common name used in India or internationally (the brief's `drug.common_name` rule, unchanged).
- Then the scientific name, and the Sanskrit, Hindi, Urdu, Tamil and Malayalam names, by language (`names` 0, 2-6; unchanged).
- A mineral or animal product gets its equivalent names (chemical or zoological) (brief, "Names").

## Section 4: Origin

Plant, mineral or animal: `drug.origin` is `Plant`, `Mineral` or `Animal`; the checker refuses anything else
(`general_rules.origin_problems`). A blank origin passes, because an existing Drug keeps the admin's.

## Section 5: Family / classification

- Plant: botanical family (e.g. Fabaceae; the current name, as the brief already says).
- Mineral: "Metal" or "Non-metal".
- Animal: zoological family.

## Rules this record replaces

| Old rule | Replaced by | Built by |
|---|---|---|
| E14.4: AYUSH terms only in medical-use and dosage-form notes; cells in modern terms ("Classical term: Jwara") | G3: AYUSH terms only in Medical uses, cells included, written "Jwaram-Fever"; dosage-form notes lose their exception | this chat (checker, brief, validator brief) |
| E14.12 / E10: no abbreviations in cells; evidence written as the "RCT · " prefix of a medical use's reference | G6, G10: "(RCT, Level 1b)" with OCEBM levels; "Glycyrrhizin (GZ)" | this chat for the label, the level check and the abbreviation rule. The Medical uses chat replaces the "RCT · " reference prefix and the Reliability → Evidence Level column. |
| E14.1: no part used in the Description; under 400 words | Section 6 | the Description chat |
| E14.5: dosage and food form company "Generic" / OTC / POM / empty; Brand name becomes Generic name | Section 17 | the Dosage forms chat |
| E14.11: adulterants get their own table | Section 7 | the Part used chat |
| E15.6 order: by system, then major ingredient first, then quantity (Main / Minor still recorded) | Section 18 | the Important formulations chat |

## Rules kept

- E14.8: no editorial or invented categories.
- E14.13: no "Not retrieved", "Left empty" or "Left blank" rows; a `searched` line instead.
- No row cites another row as its evidence.
- No EDA (Egyptian Drug Authority) source.

## Owner's answers (21 Dec 2026)

1. **OCEBM levels:** the fixed OCEBM 2009 table, and the checker refuses a level that does not match the study type:

   | Study type | Levels |
   |---|---|
   | SR/MA | 1a, 2a, 3a |
   | RCT | 1b, or 2b for a poor-quality trial |
   | NRCT | 2b |
   | Cohort | 2b (also 4 for a poor study) |
   | Case-control | 3b (also 4) |
   | Case series, case report | 4 |
   | Expert opinion, animal, in vitro | 5 |

2. **Classical short form:** "[A.H, C-12, S-56]" is text, sthana-chapter, shloka: Ashtanga Hridaya, Chikitsa sthana
   chapter 12, shloka 56. Charaka Samhita Sutrasthana 4.18 is [C.S, Su-4, S-18]. The text abbreviations are in
   `wording.json`, which the owner extends.
3. **AYUSH terms:** built here as a shared piece. Allowed only in Medical uses (rows, notes and general notes), each
   followed by "-English"; refused everywhere else except a formulation's own name. Dosage form notes lose their
   exception.
4. **"Cancer":** refused only when it is the whole cell, so "Breast cancer" passes.

## Shared pieces for the section chats

- `tools/ai/drugai/general_rules.py`: evidence labels (`evidence_label`, `evidence_label_problem`, `STUDY_TYPES`),
  short references (`reference_label_problem`, `classical_ref_problem`), origin.
- `tools/ai/drugai/wording.py`: `ayush_term_problems`, `undefined_abbreviations`, `one_name_problems`,
  `word_limit_problems`; their lists in `ai_research/wording.json`.
- `tools/ai/drugai/research.py`: `pharmacology_block_problems` (whole drug or phytochemical).
- `tools/ai/drugai/sections.py` and the section rerun (`ai_research/README.md`, "Section rerun"): research one section of
  one Drug again and import it in place of only that section's AI rows (Liquorice: the fill of Admin Drug 18, batch
  81), undoable per section; admin rows never change.

Tests: `tests/ai/py/test_decision_0003.py`, `tests/ai/py/test_section_rerun.py`.
