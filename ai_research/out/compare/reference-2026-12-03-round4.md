# Reference comparison, round 4: Almond, Ashoka, Manjista (2026-12-03)

**Read-only.** Round 4 was researched under decision records 0001 (D1-D8) and 0002 (E1-E10), with each reference page
as leads (E8). Compared with the same reference pages and against the round 3 report
`reference-2026-12-02.md` (commit a64ecfa). Nothing is imported yet. Causes as before: a) decision · b) searched,
nothing qualifying · c) blanked by validation/gate · d) researcher missed it · e) structure · f) the reference has no
source we may use · g) admin content.

**After this comparison** the verdicts were applied again with three code fixes the comparison prompted, so the
per-Drug detail below predates them: (1) a medical use whose first source is not supported now goes (Almond's two
sourceless Pharmacological rows are gone: 9 → 7 medical uses); (2) leads follow their rows through validation, and a
lead whose row was removed becomes a searched lead saying so (fixes the "lead says row, no such row" problems);
(3) stray punctuation after a cut phrase is tidied ("oral (, almond oil)" → "oral (almond oil)"). The wording of
"Non-randomised trial" was also corrected: a randomised open-label trial is an RCT.

## Summary

| Drug | Matched | Partly | Missing | Extra | Different | Round 3 gaps (d) |
|---|---|---|---|---|---|---|
| Almond | 4 (was 4) | 1 (was 0) | 0 (was 1) | 11 | 0 | 0 fixed, 2 partly, 2 same |
| Ashoka | 5 (was 3) | 3 (was 4) | 0 (was 1) | 9 | 0 | 2 fixed, 2 partly, 1 same |
| Manjista | 5 (was 4) | 7 | 0 | 4 (was 5) | 1 | 3 fixed, 1 partly; 8 placeholders and RA-700 resolved |

**Fixed by 0002:** Ashoka natural contents (10 compounds instead of a placeholder; E1), Ashoka Flower and Seed parts
(E6.2), description morphology, Hindi name; Almond dosage form (oil kept, E5) and food forms flour/roasted/butter (E9);
Manjista placeholders recognised (E1), Mechanism of Action and the mis-indexed heading researched, no RA-700 data in
safety/PK/interaction sections (E7), 20 searched lines (was 0, E6.4), pharmacovigilance 3/4/9 and pharmacodynamics gaps.

## Still open (for the owner)

1. **Validator judges a whole note when one sentence is wrong.** Ashoka's only clinical row was blanked over one added
   sentence; Almond's oil dose was blanked. The validator should have used `partly_supported` (E5); the brief says so,
   but it is a judgement the agent did not make. Proposal: a retry pass that asks the validator to reconsider every
   `unsupported` note verdict whose reason names only part of the note.
2. **Parts used is not an E2 list section.** For Manjista the AI could not add Root or Stem. Add parts_used to E2?
3. **Pharmacokinetics from whole-extract rat studies.** Manjista PK is empty; round 1 had rat plasma data after an
   extract. Allowed under E7 (extract, not isolated compound) but it is animal data in a human-facing section. Allow it,
   labelled as animal data?
4. **Stem vs Root (Manjista).** The API monograph is of the stem; admin rows and the reference say root. The AI rows
   follow the cited monograph (correct per source), so the page will show both.
5. **Remaining searches:** Ashoka menopausal-syndrome trial (PMC3665193) and Classical dysmenorrhoea; 5 Sanskrit names
   (ENVIS/FRLHT not searched); Almond blanched/flakes, liquid extract, IUCN; Manjista Lucidin, Rubicordifolin, route of
   administration, IUCN/CITES (sources unreachable: retry).
6. **Questionable rows to check:** Ashoka "Anticoagulants" interaction inferred from a leaf-extract lab study (D1 needs
   the finding, e.g. antiplatelet effect, in the source); Manjista Hindi "Manjishtha" and the Urdu spelling;
   Almond lost "Prunus amygdalus" as a synonym (two readings of Wikidata disagree).

Nothing in any row was copied from the reference.

---

# Per-Drug detail

## Almond (Prunus dulcis)

**Status.** Almond is a new Drug (not imported). Round 4 was researched under 0001 + 0002 with `ai_research/reference/prunus-dulcis.pdf` as leads. Validated file: `ai_research/out/validated/prunus-dulcis.json`; report summary: 125 claims, 124 kept, 1 blanked, 9 trimmed; source verdicts 109 supported, 23 partly_supported, 8 unsupported, 1 unreachable (round 3: 106 claims, 20 blanked). The research file has 24 leads (17 `row`, 7 `searched`) and 27 `searched` lines. The reference (`demo picture (remove)/almond.pdf`, 5 pages, id=93) still fills only the header, the names block and the Dosage Forms table (10 of 13 rows visible). Against it, names still match, and the dosage-form gap is mostly closed: we now have 1 dosage form (Oil, external and oral) and 5 food forms, which cover reference rows 1, 3, 5, 6, 7 and 8 under the E9 split. Blanched almond, flakes, liquid extract and almond essence are accounted for by `searched` lead lines, with no rows. Two regressions: Prunus amygdalus is no longer stored, and two Pharmacological medical-use rows now have no row source (empty Reference column).

| Section | Status | Filled by | Rows ours vs reference | Cause | Detail |
|---|---|---|---|---|---|
| names (+ drug header) | Matched (one sci. name missing) | AI | 7 names + sci. name/family/origin vs 7 + 2 sci. names, family, origin | f (2 script variants); e (layout) | Almond, Sweet almond, Vatamam, Badam (hi/ur/ml), Vaadumai, all from Flowers of India. `synonyms: []`: Prunus amygdalus dropped (see New problems). |
| description | Extra in ours | AI | 2 vs 0 | e | Description, Distribution (PMC7146189). Round 3's "General introduction" is gone. |
| parts_used | Extra in ours | AI | 1 vs 0 | e | Seed ("Kernel") only; round 3's Bark and Fruit are gone. |
| natural_content | Extra in ours | AI | 13 vs 0 | e | 6 nutrients + 7 phytochemicals; 3 notes kept on the multi-source sentence rule (each source partly_supported). |
| medical_uses (+ notes) | Extra in ours | AI | 9 + 0 notes vs 0 | e | LDL reduction, Anti-inflammatory (SR/MA), T2DM (SR/MA), Prediabetes, Postprandial hyperglycaemia, Hyperlipidaemia (oil), Constipation (oil), Striae gravidarum (topical oil), UVB erythema. Rows 4 and 5 have `sources: []`. |
| experimental_pharmacology | Extra in ours | AI | 4 vs 0 | e | Memory, antihyperglycaemic, wound healing, bone fracture healing (all "Animal study"). |
| basic_pharmacology | Extra in ours | AI | 4 vs 0 | e | Dosage row (index 2) kept with row `sources: []`; ROA note has trim debris. |
| clinical_pharmacology | Extra in ours | AI | 7 vs 0 | e | Lipids, glycaemia, inflammation, oil in hyperlipidaemia, oil in constipation, topical oil in striae, UVB. No blanked rows (round 3: 2). |
| pharmacokinetics | Extra in ours | AI | 3 vs 0 | e | Absorption (bioaccessibility, oxalate 5.9%), Biotransformation, Excretion; 7 empty headings have `searched` lines (E6.4). |
| pharmacodynamics | Extra in ours | AI | 5 vs 0 | e | Includes 2 D1-labelled animal interactions (AChE inhibitors, Antidiabetic drugs); 8 empty headings have `searched` lines. |
| pharmacovigilance | Extra in ours | AI | 3 vs 0 | e; b for pregnancy/BF | Anaphylaxis, Cyanide poisoning, Tree nut allergy. Index 7/8 empty (D2) with LactMed/WHO lines. |
| dosage_forms | Partly matched | AI | 1 vs 13 (10 visible) | e (food rows), f (essence, doses, Q.S), d (blanched, extract) | Oil: "Generic product", company "", ROA "Oral; External application" (ref "External and Internal"). Dose and uses blanked by validation. |
| food_forms | Extra in ours (covers ref dosage rows) | AI | 5 vs 0 | e | Whole almonds (natural or roasted), Chopped almonds, Almond butter, Almond flour, Almond milk. Cover ref rows 1, 3, 5, 7, 8 (E9). |
| important_formulations | Matched (both empty) | empty | 0 vs 0 | b | Searched: Roghan Badam, Badam Shirin, Khamira Badam, Vatada, Badam pak; "PMC13543008 could not be opened". |
| lab_values | Matched (both empty) | empty | 0 vs 0 | b | No library monograph for Prunus dulcis. |
| legal_status | Matched (both empty) | empty | 0 vs 0 (research 1) | c | CITES "Not listed" blanked again: "unreachable ... loads its results with JavaScript". No IUCN row. |

Section status counts: 4 Matched (names, important_formulations, lab_values, legal_status; 3 of them both empty), 1 Partly matched (dosage_forms), 11 Extra in ours (food_forms included; it holds 5 of the reference's dosage rows), 0 Missing.

### What changed since round 3

| Round 3 item | Now | Evidence |
|---|---|---|
| Diff 1: Hindi script (f) | Same | Still "Badam - बादाम" vs ref "बदाम", Flowers of India. Not copied from the reference. |
| Diff 2: Malayalam script (f) | Same | Still "Badam - ബദാമ്" vs ref "ബദാം". |
| Diff 3: Name layout, Prunus amygdalus (e) | Worse | `drug.synonyms: []`. Lead "Prunus amygdalus" → searched: "POWO returned HTTP 403; Wikidata Q39918 lists no taxon synonym". Round 3's validator had it supported on the same Wikidata page ("Prunus amygdalus listed as synonym"). |
| Diff 4: Family source | Same | Rosaceae kept on PMC7146189; Wikidata again unsupported ("gives only parent taxon Prunus"). |
| Diff 5: Oil dosage form blanked (c) | Partly fixed | `dosage_forms[0]` Oil kept (E5), ROA adds External application. `dosage` and `uses_html` blanked: "partly supported: dosage, uses_html blanked"; each of the 3 sources supports one clause only. |
| Diff 6: Seed / Juice as food forms (e) | Fixed (by rule) | E9 confirms food forms; leads "Seed (dosage form)" → `food_forms[0]`, "Almond milk (Juice)" → `food_forms[4]`. |
| Diff 7: Blanched, flour, flakes, roasted, butter (d) | Partly fixed | Rows: flour `food_forms[3]`, roasted inside `food_forms[0]` "Whole almonds (natural or roasted)", butter `food_forms[2]`. Searched: blanched ("only a blanched-water extract tested in rats"), flakes ("chopped almonds recorded instead"). |
| Diff 8: Liquid extract (d) | Partly fixed (accounted, no row) | Lead searched: "No pharmacopoeia, WHO monograph or human study describing an almond liquid extract". D6 shop-page route not tried. |
| Diff 9: Almond essence (f) | Fixed (accounted) | Lead searched: "An artificial flavouring, not a preparation of this species". |
| Diff 10: Ref doses "up to 23", "Q.S" (f) | Fixed (accounted) | Leads searched per E10 ("Serving advice with no pharmacopoeia or human-study source"); not copied. But see New problem 4. |
| Diff 11: Company/Brand (a, D6) | Fixed | Oil row: `brand_name` "Generic product", no company (E9). |
| Diff 12: Pregnancy / BF (b) | Same (better note) | Empty; searched lines now name the striae RCT and LactMed's NCBI Bookshelf search. |
| Diff 13: important_formulations (b) | Same | Empty; wider search (Khamira Badam, Badam pak, Vatada). |
| Diff 14: lab_values (b) | Same | Empty; same monograph search. |
| Diff 15: legal_status (c) | Same | CITES row again blanked ("unreachable"); no IUCN attempt. |
| Diff 16: Extra sections, blanked rows (e, c) | Fixed for c | Round 3 blanked 20 claims (experimental, 2 clinical, PK absorption). Round 4 blanked 1 (legal) and trimmed 9 under E5. |
| Side note: `medical_uses[0]` with `sources: []` | Fixed for row 0, Worse overall | Row 0 now has 3 "SR/MA ·" sources. Rows 4 and 5 now have `sources: []` (see New problem 1). |
| Gap 1: Food forms (d) | Partly fixed | 3 of 5 (flour, roasted, butter) as rows; blanched and flakes searched. PMC7146189 (already cited, mentions blanching) was not used for blanched. |
| Gap 2: Oil incl. external use (d) | Partly fixed | Oil row with "External application" (J Matern Fetal Neonatal Med 2018, PMID 28521546). Dose blanked in the row; dose shows only in `medical_uses[5]` and `basic_pharmacology[2]`. |
| Gap 3: Liquid extract (d) | Same (accounted) | Searched line, no row. |
| Gap 4: Legal status via IUCN (d) | Same | Only CITES tried; IUCN Red List search not cited. |

Baseline real gaps: 0 fully fixed, 2 partly fixed (food forms, oil), 2 same (liquid extract accounted by a searched line; IUCN).

### Remaining real gaps (d)

1. **Blanched almonds and almond flakes** (medium). Searched, no row. PMC7146189, already cited, states blanching removes skin polyphenols "into the blanch water"; a food-form row for blanched almonds may rest on it. Flakes: no source found.
2. **Oil dose and uses in the dosage-form row** (medium). Each dose clause is supported by its own trial (10 mL twice daily, PMID 30670262; 18 mL every other day, PMID 35774276), but the cell was blanked as a whole. Needs E5's per-sentence rule applied to cells (or one dose per row).
3. **Liquid extract** (low). No row; the D6 shop-page route (existence only) was not tried.
4. **Legal status** (low, not on the reference). CITES unreachable again; IUCN Red List search page not tried.

### New problems

1. **Pharmacological rows kept with no source.** `medical_uses[4]` Postprandial hyperglycemia and `[5]` Hyperlipidemia (oil) have `sources: []` because their only row source was "unsupported": "level does not match". The Reference column is empty and the evidence level label is lost. Under E5 the source is part of a medical use's core, so the row should be dropped or relabelled, not kept bare. It also breaks E6.1 after validation: `clinical_pharmacology` "Almond oil in hyperlipidaemia" (PMID 30670262) has no Pharmacological row citing it. The `[5]` verdict is doubtful: the title says "a randomized open-label controlled clinical trial", which is randomised; E10's "Non-randomised trial (open-label or single-arm)" wording lets the validator treat open-label RCTs as non-randomised. E10 needs clarifying.
2. **Trim debris from E5 phrase removal.** `basic_pharmacology[3]`: "oral (, almond oil)"; `pharmacokinetics[0]` note 2: "4.6 kcal/g, (crossover"; `food_forms[3]`: "(9.3%);."; leading space in `basic_pharmacology[2]` ("<p> Almond oil"), trailing space in `medical_uses[0]` and `clinical_pharmacology[0]` notes. The trimmer leaves punctuation behind.
3. **`basic_pharmacology[2]` (Dosage) kept with row `sources: []`.** Its row source (Adv Nutr 2019, PMID 31243439) was unsupported; only the note cites PMID 30670262.
4. **Lead notes point at content that validation removed.** Lead "Dose: up to 23 almonds a day" says "trial doses (25-100 g/day) used instead in basic_pharmacology[2]", but "25-100 g/day" was trimmed as unsupported. Lead "Dose: Q.S (flour, oil)" says "oil dose taken from human trials instead", but `dosage_forms[0].dosage` is blanked. The gate checks leads on the research file, not after validation.
5. **Prunus amygdalus lost on a contradicting verdict.** Round 3: Wikidata Q39918 supported it as a synonym; round 4 lead: "Wikidata Q39918 lists no taxon synonym". One of the two readings is wrong; check Wikidata P1420 (taxon synonym) by hand.
6. **Shrunk sections not explained.** `parts_used` lost Bark and Fruit; `pharmacovigilance` lost "Oxalate nephropathy" and "Peach allergy"; `description` lost "General introduction". No searched line or verdict explains these (they are fresh research, not blanks). Oxalate now appears only as PK absorption (5.9%).
7. **Nothing copied from the reference found.** Native scripts differ from the reference; no reference dose, "Q.S" or company/brand text appears; "Chopped almonds" (ref row 4 content "Chopped") rests on PMID 29373513, which the report marks supported. Lead paths checked: all 17 `row` paths hold the named item (`food_forms[0]` holds both Seed and Roasted, allowed by E9's one-form rule).
## Ashoka (Saraca asoca), Drug 24

**Status.** Drug 24 is admin-entered. Its only admin row is still the `natural_content` placeholder ("Demo lectin compound" / "Demo value", note "Demo note for natural content: Lectin."). Under E1 it counts as empty, so the importer will replace it. The page below is therefore admin header fields (family "Fabaceae", origin "Plant") plus AI rows only. Round 4 was researched under 0001 + 0002 with 56 reference leads. `ai_research/out/validated/saraca-asoca.json` was built from 133 claims: 123 kept (4 of them trimmed under E5 as `partly_supported`) and 10 blanked (5 unsupported, 2 unreachable, plus the dependent drug and heading claims). It has 27 `searched` lines; round 3 had 4. Natural contents is now researched (10 rows, the E4 cap), two Pharmacological medical-use rows exist, parts used and description are complete, and pharmacokinetics has a `searched` line. Regressions: clinical pharmacology is now **empty** (round 3 had 2 rows), legal status lost its 2 CAMP rows, and English lost "Sita Ashok" and "Sorrowless tree". Nothing has been imported yet. Reference: `ashoka.pdf` (drugs.php?id=101, 8 pages): names, description, Natural Contents (1 nutrient + 25 phytochemicals, only 10 visible on page 1 of 3) and Medical Uses (3 classical + 2 pharmacological).

### Section table

| Section | Status | Filled by | Rows ours vs reference | Cause | Detail |
|---|---|---|---|---|---|
| names | Partly matched | AI (lang 1 Admin) | 16 vs 22 (EN 2/4, SA 6/11, HI 2/2, UR 1/2, TA 3/2, ML 2/1) | d, c (with a) | Matched: Ashoka tree; SA Ashoka, Hemapuspa, Kankeli, Pindipushpa, Raktapallava, Nata; HI "Ashoka - अशोक"; UR Ashok; TA Asogam, Asokam; ML Ashokam. Blanked (c): EN "Ashoka", "Sita Ashok", "Sorrowless tree" (source gives no language). Searched (b): Asoka tree, Vanjula, Gandhapushpa, Madhupushpa, Shokanashana, Smaradhivasa, Anganpriya (HI), Asok (UR). |
| description | Matched | AI | 4 rows vs 7 items | — | Habit/height, bark, leaves, flowers, fruit (pod, 2-8 seeds), distribution all present (PMC5125291, API). Adulterant is in parts_used. Not given: pod length, "sacred and ornamental" planting. |
| parts_used | Matched | AI | 4 (Bark, Flower, Leaf, Seed) vs "Bark, flowers" in columns | — | Adulterant note now kept: 3 "Adulterants and substitutes" notes (Polyalthia longifolia, market samples, Kingiodendron substitute). |
| natural_content | Partly matched | AI (admin placeholder replaced, E1) | 10 vs 26 (11 visible) | b, e | Matched 5 of 11 visible: nudiposide, catechin, epicatechin, epigallocatechin, epicatechin gallate. The other 6 visible are `searched` leads (gallocatechin, EGCG "Not detected", dimer, 11'-deoxyprocyanidin B4, leucocyanidin, leucopelargonidin). Extra in ours: procyanidin B2, beta-sitosterol, quercetin, gallic acid, lyoniside. Reference puts nudiposide under "Major Nutrients"; ours lists it as a phytochemical (e). The 14 compounds on reference pages 2-3 are not visible, so no leads exist for them. |
| medical_uses | Partly matched | AI | 9 classical + 2 pharmacological vs 3 + 2 | b, f, e | Matched: Menorrhagia (classical) and "Heavy menstrual bleeding" (Pharmacological, Menohelp, "Non-randomised trial"); Dysmenorrhoea (ours Pharmacological, reference Classical). Missing: PMOS (f, searched), DUB (searched: no human study), Leucorrhoea (only mentioned in medical_uses_notes). Extra: 7 API classical rows. |
| medical_uses_notes | Extra in ours | AI | 1 vs 0 | e | "Ayurveda" note (kept: each sentence supported by one of its 2 sources, E5). |
| experimental_pharmacology | Extra in ours | AI | 13 vs 0 | e | Animal and in vitro rows (seed anti-arthritic, PCOS rats, endometrial thickening, estrogenic, cardioprotective, antidepressant, cytotoxic, thrombolytic, PGH2 ...). |
| basic_pharmacology | Extra in ours | AI | 1 vs 0 | e | Dosage (API 20-30 g for decoction). Headings 0, 1, 3 have `searched` lines. |
| clinical_pharmacology | Matched (both empty) | empty | 0 vs 0 | (new problem) | The researched Menohelp row was blanked by validation; the round 3 Ashokarishta menopausal row was not researched again. See New problems 1-2. |
| pharmacokinetics | Matched (both empty) | empty | 0 vs 0 | b | `searched`: "all 108 records screened: no absorption, distribution, metabolism or excretion study". |
| pharmacodynamics | Extra in ours | AI | 1 vs 0 | e | "Anticoagulants" possible interaction from an in vitro leaf-extract clot-lysis study; the other 11 headings have `searched` lines. See New problem 4. |
| pharmacovigilance | Extra in ours | AI | 2 vs 0 | e | Repeated-dose bark extract toxicity (rats); oral safety of flower extract. Seed acute-toxicity row blanked again (c). Pregnancy and breast-feeding empty with `searched` lines (a, b). |
| dosage_forms | Extra in ours | AI | 3 vs 0 (reference shows Decoction, Capsule only as medical-use columns) | e, c | Decoction (API dose), Powder, Capsule ("Generic product", product page "form exists only"). Tablet blanked (c: product page HTTP 429). |
| food_forms | Matched (both empty) | empty | 0 vs 0 | b | `searched`: "PubMed (Saraca AND edible/food/vegetable/ethnobotany: 13 records), FSSAI: no food use". |
| important_formulations | Extra in ours | AI | 2 vs 0 | e | Asokarishta, Asokaghrta (API p. 18). |
| lab_values | Extra in ours | AI | 7 vs 0 | e | API p. 17-18: foreign matter, ash, acid-insoluble ash, 2 extractives, taste, transverse section. |
| legal_status | Extra in ours | AI | 1 vs 0 | e, c | IUCN Vulnerable only. CITES "Not listed" blanked again (c, unreachable). The 2 CAMP rows of round 3 are gone with no `searched` line (New problem 5). |

Counts: Matched 5 (description, parts_used, and three both-empty: clinical_pharmacology, pharmacokinetics, food_forms), Partly matched 3, Missing 0, Extra in ours 9, Different 0. Round 3: Matched 3, Partly 4, Missing 1, Extra 9.

### What changed since round 3

| Round 3 item | Now | Evidence |
|---|---|---|
| Diff 1-2: natural_content placeholder instead of 26 compounds (g) | Fixed (Partly matched) | E1 empties the placeholder; 10 AI rows (E4 cap), incl. `natural_content[9]` Nudiposide; all 11 visible reference compounds are leads, 5 rows + 6 `searched`. |
| Diff 3: EN "Ashoka" blanked (c) | Same | `names.0[0]` blanked again: "Ashoka is listed under Assamese, Bengali, Hindi ... not English". Admin `common_name` "Ashoka" stays. |
| Diff 4: Tamil "Asokam" blanked (c) | Fixed | `names.5[1]` "Asokam - அசோகம்" (API p. 17 + Flowers of India). |
| Diff 5: Hindi "Ashok अशोक", EN "Asoka tree" missing (d) | Partly fixed | `names.3[0]` "Ashoka - अशोक" (API + hi.wikipedia). "Asoka tree" searched: "no name source gives the spelling 'Asoka tree'". |
| Diff 6: 8 Sanskrit names missing (d) | Partly fixed | 3 added (`names.2[3-5]` Raktapallava, Pindipushpa, Nata); 5 searched ("Not in the API monograph, Flowers of India, Wikidata or sa.wikipedia"). Round 3's Vishoka and Tamrapallava are no longer in the file. |
| Diff 7: description habit, leaves, fruit missing (d) | Fixed | `description[1]` Habit ("7-10 m", leaflets, bark), `description[2]` Flowering and fruiting (pods, 2-8 seeds). |
| Diff 8: adulterant note blanked (c) | Fixed | `parts_used[0].additional_notes` 3 notes kept (PMC3330942, PMC3336306, PMC5756021). |
| Diff 9: Flower and Seed parts missing (d) | Fixed | `parts_used[1-3]` Flower, Leaf, Seed (PMC5125291). |
| Diff 10: Dysmenorrhoea missing (d) | Partly fixed | `medical_uses[10]` Pharmacological, Menohelp: "68.06% reported no dysmenorrhoea at day 90". No classical row and no `searched` line for a classical source. |
| Diff 11: no Pharmacological rows (d) | Partly fixed | `medical_uses[9]` HMB and `[10]` Dysmenorrhoea, label "Non-randomised trial" (E10). Menopausal syndrome (PMC3665193) not added and not searched. |
| Diff 12: DUB, Leucorrhoea blanked as wrong-level classical (c) | Partly fixed | No wrong-level rows now (E6.3). DUB `searched`: "ClinicalTrials.gov, CTRI and PubMed: no published human study". Leucorrhoea lead claims "row" at `medical_uses_notes[0]` (a note, not a row). |
| Diff 13: PMOS classical, capsule "APP" (f) | Same (correctly not copied) | Lead searched: "no human study; only a letrozole-induced PCOS rat study"; "APP" dose searched as "Unsourced placeholder dose". |
| Diff 14: dose 90 ml vs API 20-30 g (f) | Same (correct, E10) | Lead "Dose 90 ml" searched: "No pharmacopoeia or human study gives this dose". |
| Diff 15: Cardiotonic, Anti-inflammatory notes lost (c) | Same (by design) | Notes are now only "Classical term: Hrdya" / "Sothahara"; the rat findings sit in experimental_pharmacology[0], [4]. Nothing blanked. |
| Diff 16: pharmacodynamics empty (b) | Changed: now 1 row | `pharmacodynamics[0]` Anticoagulants from in vitro leaf clot lysis; round 3 searched line said no lab finding "names an interacting drug class (D1)". See New problem 4. |
| Diff 17: food_forms empty (b) | Same | New `searched` line (13 PubMed records, FSSAI). |
| Diff 18: pharmacokinetics, no `searched` line | Fixed | `searched` pharmacokinetics: "all 108 records screened". |
| Diff 19: pregnancy and breast-feeding empty (a, b) | Same | `searched` lines kept; pregnancy line labels PMID 5473266 "isolated compound" (E7). |
| Diff 20: acute toxicity row blanked (c) | Same | `pharmacovigilance[0]` blanked again: "the paper reports no LD50" (phrase "LD50 > 1000 mg/kg"). A new flower-extract safety row was added. |
| Diff 21: CITES "Not listed" blanked (c) | Same | `legal_status[1]` unreachable: "rendered by JavaScript". |
| Diff 22: 9 extra sections (e) | Same | Still 9 extra sections (pharmacodynamics now extra; clinical_pharmacology now empty). |
| Gap 1 (High): Pharmacological rows from human studies, D4 trial search | Partly fixed | HMB and dysmenorrhoea rows added; DUB searched in CTRI/ClinicalTrials.gov. Menopausal syndrome (PMC3665193) missing, no lead or `searched` line. |
| Gap 2 (Medium): Dysmenorrhoea as classical | Same | No classical row, no `searched` line naming a classical source. |
| Gap 3 (Medium): Flower and Seed parts | Fixed | `parts_used[1]`, `[3]` (plus Leaf `[2]`). |
| Gap 4 (Low): description morphology | Fixed | `description[1-2]`. |
| Gap 5 (Low): names (Hindi Ashok, Asoka tree, Sanskrit) | Partly fixed | Hindi fixed; Asoka tree searched; 3 of 8 Sanskrit added. ENVIS/FRLHT names page (suggested) is not named in any `searched` note. |
| (Round 3 rows not on the reference) | Worse | clinical_pharmacology 2 -> 0; legal_status CAMP Endangered (Maharashtra, Andhra Pradesh) 2 -> 0; EN Sita Ashok, Sorrowless tree now blanked; basic_pharmacology General Details 1 -> 0 (`searched` basic_pharmacology.0 explains). |

### Remaining real gaps (d)

1. **Medium: Pharmacological medical use and clinical row for menopausal syndrome.** Round 3 cited PMC3665193 (Ashokarishta with Ashwagandha and Praval Pishti, open trial, 51 women). Round 4 has no row, lead or `searched` line for it.
2. **Medium: Dysmenorrhoea as a classical indication.** Only the Pharmacological row exists; no classical source searched (E6.3 needs API or a classical text).
3. **Low: Sanskrit names Vanjula, Gandhapushpa, Madhupushpa, Shokanashana, Smaradhivasa.** Searched in API, Flowers of India, Wikidata and sa.wikipedia only; ENVIS/FRLHT not tried. Also Hindi "Anganpriya" and Urdu "Asok".
4. **Low: Leucorrhoea as a Pharmacological row.** Only a mention in the Ayurveda note; no `searched` line says whether a human study exists.

### New problems

1. **Clinical pharmacology empty: why.** The research file has one row (Menohelp, PMC13574237). The validator marked its heading "supported" but the note "unsupported" because the researcher's own conclusion "so the effect cannot be attributed to *Saraca asoca* alone" is not in the article; it refused `partly_supported` with a garbled reason ("partly_supported not applicable: the phrase ... is not in the note as written"). With its only note blanked, `apply_validation` blanked the whole row ("no supported source") although its heading was supported. Under E5 the core of a pharmacology row is the heading text, so only that phrase should have gone. The same pattern blanked the acute-toxicity row (one phrase, "LD50 > 1000 mg/kg"). The auto `searched` line ("all rows were blanked by validation") hides this. Result: the human study used by `medical_uses[9-10]` has no clinical_pharmacology row (the reverse of E6.1).
2. **Round 3's second clinical row was not researched again.** PMC3665193 (Ashokarishta, menopausal syndrome) appears nowhere in the round 4 research file: no row, no lead, no `searched` line.
3. **Lead paths that do not hold the claimed row.** Lead paths use research-file indices, but validation removed `names.0[0]`, `[3]`, `[4]`. "Sita Ashok" (`names.0[3]`) and "Sorrowless tree" (`names.0[4]`) are claimed as "row" but were blanked; their paths and `names.0[2]` ("Ashoka tree", now at `names.0[1]`) are out of range in the validated file. "Leucorrhoea (non-infectional)" is claimed as a row at `medical_uses_notes[0]`, which is a note, not a medical-use row.
4. **Wrong-looking pharmacodynamics row.** `pharmacodynamics[0]` "Anticoagulants" rests on an in vitro **leaf** ethanol extract that "lysed 49.70% of blood clots (streptokinase 79.32%)". The source names no interacting drug class; the class is the researcher's inference, and it is labelled "Whole drug" although the drug is stem bark. Round 3's searched line ruled this out under D1. pharmacovigilance.4 and .6 `searched` lines now point to it.
5. **Legal status lost CAMP rows silently.** Round 3 had "Endangered (Maharashtra)" and "Endangered (Andhra Pradesh)" from ENVIS FRLHT; round 4 has neither, and there is no `searched` line for legal_status.
6. **Minor.** Tamil "Asogam - அசோகம்" and "Asokam - அசோகம்" share the same native-script half. Round 3 Sanskrit "Vishoka" and "Tamrapallava" are gone without a note (not on the reference, so not counted). Nudiposide's part is "Stem bark" while the other 9 compounds say "Bark".
7. **Copied from the reference: none found in rows.** The 90 ml and "APP" doses were rejected; description wording comes from PMC5125291 and API (e.g. "7-10 m" against the reference's "6-9 m"). Reference wording appears only in lead item names (e.g. "Bark: grey-brown to almost black, warty"), which E8 allows; make sure the `leads` block is never exported to the page.
## Manjista (Rubia cordifolia), Drug 1

**Status.** Round 4 was researched under 0001 + 0002, with the reference page as leads. Files: `ai_research/out/validated/rubia-cordifolia.json` and its `.report.json` (77 claims: 74 kept, 3 blanked, 3 trimmed; source verdicts 77 supported, 6 partly_supported, 1 unsupported, 2 unreachable). The round-4 file has **20 `searched` lines and 95 `leads`**. Round 3 had none. The page here is the admin rows minus the 8 placeholders (E1), plus the AI rows. The admin export no longer holds the AI round-1 rows (formulations, AUB clinical row, 2 PK rows), so clinical_pharmacology, pharmacokinetics, pharmacodynamics and important_formulations are empty in the state file. The other 12 sections are admin-filled. Under E2 the AI added rows to names, natural contents, medical uses and lab values. Its 2 legal-status rows (IUCN, CITES) were blanked because both sources were unreachable. Under E7, no isolated-compound or RA-700 data is left in PK, PD or PV. The only isolated-compound text is in natural contents, with the label. The 3 blanked claims are the drug header (no effect, the admin header stays) and the 2 legal-status rows. Nothing has been imported yet.

Causes: a) decision D1-D8/E1-E10 · b) searched, nothing qualifying · c) blanked by validation/gate · d) researcher missed it · e) structure · f) the reference has no source we may use · g) admin content (not researched).

### Section table

| Section | Status | Filled by | Rows ours vs reference | Cause | Detail |
|---|---|---|---|---|---|
| names | Extra in ours | Admin+AI | 15 admin + 6 AI = 21 vs 15 | g, a (E2) | All 15 reference names are admin rows. The AI added Sanskrit "Rakta - रक्त", "Aruna", "Jingi" and "Bhandiri", Hindi "Manjishtha - मञ्जिष्ठा" and Urdu "Manjishtha - منجشٿها" (Flowers of India). Each of the 15 reference names has a lead line marked "not duplicated" |
| description | Matched | Admin | 3 vs 3 | g | Same as round 3. The lead "Perennial climber" is routed to basic_pharmacology[0] |
| parts_used | Extra in ours | Admin | 1 (empty `part`) vs 0 | g, e | Unchanged. Not an E2 list section, so the AI cannot add Stem or Root (see New problems) |
| natural_content | Partly matched | Admin+AI | 3 admin + 4 AI = 7 vs 16 (2 + 14) | a (E2), b, e | AI rows: Mollugin, Rubiadin, Purpurin, 1-Hydroxytectoquinone, each labelled "Isolated compound, not the crude drug". 6 of the 10 visible reference compounds now match. Rubicordifolin, Ruberythric acid, Lucidin and 6-methoxygeniposidic acid have searched leads. Rows 11-14 are not shown on the reference (e). Placeholder note on row 2 removed (E1). Phyto total is 5, within the E4 cap |
| medical_uses | Partly matched | Admin+AI | 1 admin + 13 AI = 14 vs 30 (27 + 3) | a (E1/E2), b, f | Placeholders "Demo disease B" and "Pharmacological action (demo) C" removed. The AI added 12 Classical rows from API Vol. III pp. 113-114 (e.g. Haemostatic / "Sonitasthapana", Erysipelas / "Visarpa") and 1 Pharmacological row (gut microbiota, RCT PMID 32955913). Each visible reference row (anti-cancer, hepatoprotective, anti-HIV ...) has a searched lead saying there is no human study (b). Rows 11-27 are not shown (e). Only Varnya overlaps |
| medical_uses_notes | Matched | Admin | 3 vs ≥1 visible | e, g | Unchanged. The Unani leads were searched one by one. "emmenagogue" became medical_uses[2] |
| experimental_pharmacology | Matched | Admin | 2 vs ~2 | e, g | Unchanged. Not researched (admin-filled). Leads searched |
| basic_pharmacology | Partly matched | Admin+AI | 2 admin + 1 AI vs General Details + Dosage | e, b (RoA) | AI General Details (heading 0) from API p. 112. Placeholder link "example.invalid/demo-link-3" removed. Routes Of Administration has `searched`: "The API monograph ... gives no route" |
| clinical_pharmacology | Extra in ours | AI | 1 vs 0 | e | New: "Manjistha alone: gut microbiota in healthy adults (RCT)", PMID 32955913. The round-1 AUB row (PMC9500525) is gone |
| pharmacokinetics | Matched (both empty) | none | 0 vs 0 | b | One section-level `searched` line: only animal PK exists (rat plasma study, "Gao et al. 2016, oral 0.82 g/kg"), so every heading stays empty |
| pharmacodynamics | Different | AI | 4 vs 2 blank rows | a (D1, E1) | Drug Interactions: Antiplatelet drugs (PMID 8406601), Anticoagulants (zebrafish, PMID 29126989), Antidiabetic drugs and Baclofen (PMID 17176672), each ending "Possible interaction, based on animal/lab study only". Placeholders at 0 and 4 removed. Headings 0-5 and 7-12 each have a `searched` line |
| pharmacovigilance | Matched | Admin | 5 vs 5 | g, b | AI rows went from 7 to 0. Headings 1, 3, 4, 6 and 9 each have a `searched` line (e.g. 1: "no human adverse drug reaction reported") |
| dosage_forms | Partly matched | Admin | 1 vs 8 | b, f (E10) | Every reference form (Capsule/Tab, Decoction, Cold infusion, Oil, Extract, Glycerite, Ark) has a searched lead: no pharmacopoeia or human-study dose |
| food_forms | Partly matched | Admin | 1 vs 2 | b | "Drink (seed)": "No FSSAI or PMC source seen" |
| important_formulations | Extra in ours | AI | 7 vs 0 | e | API p. 114 list: Manjishthadi Taila, Brihanmanjishthadi Kvatha, Khadiradi Gutika, Arvindasava, Asvagandharishta, Usirasava, Candanasava |
| lab_values | Partly matched | Admin+AI | 2 admin + 7 AI = 9 vs 19 (16 + 3) | a (E2), b, e | AI rows from API p. 113 (stem): foreign matter, total ash, acid-insoluble ash, alcohol- and water-soluble extractives, TLC, powder colour. The 2 extractives match the reference (the reference's part is Root, ours is Stem). Solubility, moisture, ether/acetone/chloroform/benzene extractives, hot water, stomatal index and vein-islet number have searched leads: "Not in the API monograph" |
| legal_status | Partly matched | Admin | 1 vs 5 | c | AI IUCN and CITES rows were blanked: IUCN "HTTP 403 Forbidden", CITES "only the JavaScript app shell" |

Counts: Matched 5, Partly matched 7, Extra in ours 4, Different 1, Missing 0. In round 3: Matched 4, Partly matched 7, Extra in ours 5, Different 1, Missing 0.

### What changed since round 3

| # | Round-3 item | Now | Evidence |
|---|---|---|---|
| D1 | Admin list sections smaller than the reference (g) | Partly fixed | E2 additions: natural_content +4, medical_uses +13, lab_values +7, names +6. dosage_forms, food_forms and legal_status got 0 additions (b / c) |
| D2 | medical_uses placeholders "Demo disease B", "Pharmacological action (demo) C" | Fixed | State `placeholders` lists both. `admin_keys.medical_uses` holds only "0\|improve skin colour varnya". 13 AI rows added. The replacement happens at import |
| D3 | PD 0 / 4 placeholders block research | Fixed | Both headings were researched. `searched` pharmacodynamics.0: mechanisms only "animal, in vitro or isolated-compound"; .4: "reported only in animals or in vitro" |
| D4 | basic Routes Of Administration blanked (c) | Partly fixed | Now cause b, with `searched` basic_pharmacology.3: "gives no route ... left empty". Still empty, and the API decoction/oral route that round 3 suggested was not used |
| D5 | basic General Details extra (e) | Same | basic_pharmacology[0], API p. 112, verdict supported |
| D6 | Drug Interactions: 3 rows vs 2 blank (a) | Same (changed rows) | Now 4 rows. The CYP1A2 row was dropped under E7. `searched` pharmacovigilance.4 says mollugin is "isolated compound ... not used here". Anticoagulants and Baclofen are new |
| D7 | PK extra, built on RA-700 (e) | Fixed | 0 PK rows. "RA-700" appears in no row, only in the leukaemia lead ("isolated compound (E7)") |
| D8 | PV Other ADR: 6 rows from RA-700 (e) | Fixed | 0 AI PV rows. `searched` pharmacovigilance.1: "39 results: no human adverse drug reaction reported" |
| D9 | Pregnancy / Breast Feeding "Caution" kept (D2) | Same | Admin rows 7 and 8 untouched (E3). The leads say "filled by the admins and not researched". The E3 "Admin fixes" list comes from the importer and is not yet produced |
| D10 | Dosage form "Majishta Powder" / "Consumer product" (D6) | Same | Admin row untouched (E3) |
| D11 | parts_used, clinical, formulations, PK rows extra (g/e) | Same (different content) | The clinical, formulations and PK rows were AI round-1 rows and have been undone. Clinical and formulations are extra again, now with sourced round-4 rows (RCT and API p. 114). PK is now empty. parts_used is unchanged |
| D12 | AI drug header blanked (c) | Same | Report: "a new Drug will be not-enough-evidence". No effect |
| G1 | PV 3, 4, 9: no rows, no searched line | Fixed | `searched` pharmacovigilance.3, .4 and .9 (API, PMC9500525, PubMed) |
| G2 | PD 3, 1, 7 | Fixed | `searched` pharmacodynamics.3 ("one dose (2,000 mg daily)"), .1 and .7. The PMC10674165 lead from round 3 is not named |
| G3 | PK 1, 2, 8 (check PMC6273328) | Partly fixed | One section-level line. The rat study (Gao 2016, munjistin/purpurin/mollugin) was seen and rejected as animal-only. There are no per-heading lines, and the whole-extract rat data that round 3 suggested is not used |
| G4 | PD 2, 5, 8, 9, 11 (low) | Fixed | One `searched` line for each |
| F1 | RA-700 quality flag (isolated compound in PK/PV/PD) | Fixed | No isolated-compound data in PK, PV, PD or medical uses. Natural-content notes carry "Isolated compound, not the crude drug" (4×) |
| F2 | No `searched` lines | Fixed | 20 `searched` lines and 95 leads. Every lead ends as "row" or "searched" |
| Q-D4 | Pilot RCT used only in PD | Fixed | clinical_pharmacology[0] plus the Pharmacological row medical_uses[12] (E6.1) |
| P | 8 placeholders | Fixed (pending import) | All 8 are in the state `placeholders`. Rows/cells: medical_uses 1-2, PD 0/4, the NC row-2 note, the lab-value note, the Palisade value, and the Link 3 URL |

### Remaining real gaps (d)

1. **Natural contents Lucidin, Rubicordifolin, Ruberythric acid (medium).** The leads say "Not named in the parts of PMC9500525 read". The review was read only in part, so this does not show the compounds are absent. Next: read the full chemistry section of PMC9500525 and search PubMed `"Rubia cordifolia" lucidin`. The E4 cap leaves room for 5 more compounds.
2. **Routes Of Administration (low-medium).** The `searched` line says the API "gives no route". The API dose and the RCT (2,000 mg daily) imply oral use, and the round-3 suggestion (API decoction/oral) was not followed. Next: check API p. 114 for the route wording, and the RCT full text for capsules taken by mouth.
3. **Pharmacokinetics on whole-extract animal data (low; policy).** E7 allows an extract of this species, but the brief's human-only reading leaves all PK headings empty. The owner should decide whether rat data on the whole extract (Gao 2016) may fill Absorption and t1/2, as it did in round 1.
4. **Palisade ratio value (low).** E1 empties the placeholder "Demo reference value". The lead says "Admin's row; not duplicated", so the cell is not refilled, while 1.78 stays in the note heading. The page will show a blank value.
5. **Legal status IUCN / CITES (cause c, retry).** Not a researcher miss. Both sources were unreachable. Next: use a readable IUCN species page or an API route, and the CITES species+ page.

### New problems

1. **Leads claimed as rows whose path does not hold them.** "Legal status: IUCN no mention" → `legal_status[0]` and "CITES no mention" → `legal_status[1]` are marked `"outcome": "row"`, but validated `legal_status` is `[]`. The `searched` line only says "see the report". The same applies to "Naphtho hydroquinone (no compound named)" → `natural_content[0]`: that cell was blanked, so the row (Mollugin) no longer holds the lead's item.
2. **Reference text copied into a cell (caught).** Mollugin got category "Naphtho hydroquinone", the reference's row-4 wording. The validator blanked it: "the review never calls it a naphthohydroquinone". The legal-status rows also mirror the reference ("Whole plant", no-mention status) and are blanked. Nothing copied survives in the validated file.
3. **Parts used vs E6.2.** The cited studies name Stem (API), Root (PMID 17176672) and whole plant (PMID 8406601). The admin parts_used row has an empty `part`, and parts_used is not an E2 list section, so the AI cannot add them. This is a rule conflict.
4. **Part mismatch.** All 12 Classical rows, the 7 lab values and the 7 formulations say "Stem", with dose "2-4 g (API)", because API Vol. III is a stem monograph. The admin rows and the reference use "Root"/"Roots, stem". This is correct to the source, but the page will mix parts.
5. **Wrong-looking names (check).** Hindi "Manjishtha - मञ्जिष्ठा" is the same word as the admin's Sanskrit name. The Urdu spelling "منجشٿها" contains the Sindhi letter ٿ. Both have supported verdicts from Flowers of India.
6. **Section empty that round 1 filled:** pharmacokinetics (round 1: Absorption and t1/2 from the rat study, now 0 rows). The round-1 AUB clinical row and the 3 round-1 formulations (Manjisthadi Churna, Kalyanaka Ghrita, Manjisthadi Kwath) were replaced by different sourced rows, so those sections are not empty.
7. **Minor cell gaps.** Mollugin and 1-Hydroxytectoquinone have a blank `category` (trimmed). Purpurin has an empty `parts_used`. The pharmacodynamics[0] note lost its PMC9500525 source ("no whole plant, no 3H-PAF binding") but is kept on PMID 8406601.
8. **Isolated-compound check: clean.** PK, PV, PD and medical uses contain no RA-700 or other isolated-compound data. Mollugin's CYP1A2 data appears only in a labelled natural-content note.
