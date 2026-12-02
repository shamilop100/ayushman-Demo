# Reference comparison: Almond, Ashoka, Manjista (2026-12-02)

**Read-only.** Compares the round 3 research (decision record 0001, D1-D8) with the client's website pages in
`demo picture (remove)/` (almond.pdf, ashoka.pdf, Manjista.pdf). The reference is a benchmark for coverage and
structure, not scientific truth. Nothing has been imported: Almond would be a new Drug, while Ashoka (Drug 24) and
Manjista (Drug 1) are admin Drugs that the AI only fills where they are empty. Admin rows come from a read-only
export (`tools/ai/export_drugs.py --drug`).

Causes: a) decision D1-D8 · b) searched, nothing qualifying · c) blanked by validation/gate · d) researcher missed it ·
e) structure · f) the reference has no source we may use · g) admin content (not researched)

## Summary

| Drug | Reference shows | Matched | Partly | Missing | Extra in ours | Different | Main causes |
|---|---|---|---|---|---|---|---|
| Almond (new) | 5 pages: header, names, Dosage forms (10 of 13 rows) | 4 | 0 | 1 (dosage forms) | 11 | 0 | c (only oil row blanked), d, e, f |
| Ashoka (Drug 24) | Names to Medical uses | 3 (all empty both sides) | 4 | 1 (natural contents) | 9 | 0 | g (demo placeholder), c, d, a (D3, D8) |
| Manjista (Drug 1) | Full page | 4 | 7 | 0 | 5 | 1 | g (8 demo placeholders), c, d |

**Empty or blocked sections:**
- **Almond:**
  - Dosage forms has 0 rows. The only row, oil, was blanked by validation (c). The other forms were missed (d).
  - Important formulations and lab values are empty, and so are they on the reference.
- **Ashoka:**
  - Natural contents shows only the admin row "Demo lectin compound" (g, a placeholder).
  - Pharmacokinetics, pharmacodynamics and food forms are empty. Pharmacokinetics has no search note because it isn't a required research target.
- **Manjista:**
  - 8 demo placeholder rows stop the AI from researching what they hold (g), e.g. "Demo disease B" in Medical uses, and "Placeholder mechanism of action (demo)" in Pharmacodynamics.
  - One placeholder is stored under the wrong heading: it is at index 4 (Physiological Effects) instead of Dose-Response (index 3).
  - The Manjista research file has **no `searched` notes at all**, so cause b can't be shown.

## Top 10 real gaps (cause d)

| # | Drug | Gap | Next search |
|---|---|---|---|
| 1 | Ashoka | No Pharmacological medical-use rows, although human studies are cited (PMC13574237 heavy menstrual bleeding/dysmenorrhoea, PMC3665193 menopause) | Add a row per human study, as the brief requires |
| 2 | Manjista | Pharmacovigilance: contraindications, elderly, paediatric | API Part I Vol. III; PMC9500525 |
| 3 | Almond | Oil row lost (validation took the "ripe kernels" phrase); 10 mL twice daily is supported by PMC7146189 | Redo the row; PubMed/PMC topical almond oil trials |
| 4 | Manjista | Pharmacodynamics: Dose-Response, plus headings 1 and 7 | PMC10674165, PMC9500525 |
| 5 | Ashoka | Dysmenorrhoea missing as a Classical indication | API monograph (library) |
| 6 | Almond | Food forms: blanched, roasted, flour, butter, flakes (no search note) | PMC7146189 and almond processing papers; fssai.gov.in |
| 7 | Ashoka | Parts used: no Flower or Seed row, though flower and seed studies are cited | Same cited studies; API |
| 8 | Manjista | Pharmacokinetics headings 1, 2, 3, 5, 8 | PMC6273328 (clearance, volume) |
| 9 | Ashoka | Names: Hindi "Ashok", "Asoka tree", 8 Sanskrit names lacking Devanagari | flowersofindia.net, FRLHT/ENVIS (D3) |
| 10 | Almond | Liquid extract form; IUCN status (CITES row blanked, page not machine-readable) | Allowed source for content/dose (D6); IUCN Red List |

## Why our pages don't look like the reference

- **The demo database is a trimmed copy, and a section that has any rows is never researched.** Manjista's Medical uses has 1 real row against the reference's 30. Ashoka's 26 compounds are replaced by one placeholder.
- **Food products go in a separate table.** The reference lists "Almond milk" as a dosage form; ours puts it under food forms (e).
- **Our pages follow D3 and D8.** Names carry their native script: "Kangkeli - कङ्केलि" against "Kankeli". Classical uses appear as modern terms, with the classical word as a label in Notes: "Complexion enhancer", note "Classical term: Varnya".
- **Our doses come from trials, not serving advice.** Ours: "20 g before each meal". The reference: "up to 23 Almonds / day", with no source we may use (f).
- **The validator removes classical rows that cite a modern review.** Ashoka's DUB, leucorrhoea and haemorrhoids were blanked for this reason (c).

## Quality flags (not differences)

- **Manjista:** all 6 side-effect rows and 3 pharmacokinetics rows come from **RA-700**. It is an injected compound isolated from Rubia, studied in cancer patients, not the crude herb. These rows should be questioned before import.
- **Almond:** the Lipid-lowering medical use was kept with no row sources, so its Reference column lacks the "SR/MA" label.

---

# Per-Drug detail

## Almond (Prunus dulcis)

**Status.** Almond is a new Drug. Its only AI version is `ai_research/out/validated/prunus-dulcis.json` (106 claims: 86 kept, 20 blanked; 92 supported, 28 unsupported, 3 unreachable source verdicts). The reference (`demo picture (remove)/almond.pdf`, 5 pages, website id=93) fills only the header (Origin "Plant", Family "Rosaceae (Rose family)"), the names block, and the Dosage Forms table ("Showing 1 to 10 of 13 entries"; rows 11-13 are on a second table page that the PDF does not include). It has no other section. So the reference measures only names and dosage forms. Names match. Dosage forms are the one real shortfall: we have 0 rows against the reference's 13. The one oil row the researcher wrote was blanked by validation, and the food-type rows on the reference (milk, seed, flour, flakes, butter, roasted) belong in our `food_forms` table under the brief, where we have 2. Every other filled section in ours is extra to the reference. Side observation, not a reference difference: `medical_uses[0]` (Lipid-lowering) was kept with `sources: []` because both its row sources were judged unsupported. That leaves its Reference column without the "SR/MA ·" label, and only its note (Adv Nutr 2019, PMID 31243439) carries a source.

| Section | Status | Filled by | Rows ours vs reference | Cause | Detail |
|---|---|---|---|---|---|
| names (+ drug header) | Matched | AI | 7 names + sci. name/synonym/family/origin vs the same 7 + 2 sci. names, family, origin | f (2 script variants) | Sweet almond, Almond, Vatamam, Badam (hi/ur/ml) and Vaadumai are all present. Prunus amygdalus is our synonym. Hindi and Malayalam native script differ (see Differences). |
| description | Extra in ours | AI | 3 vs 0 | e | Description, Distribution, General introduction (PMC11077151, PMC7146189). |
| parts_used | Extra in ours | AI | 3 vs 0 | e | Seed, Bark, Fruit. The reference has parts only inside the dosage table ("Seed", "Oil" in the Common Name column). |
| natural_content | Extra in ours | AI | 14 vs 0 | e | 6 nutrients + 8 phytochemicals. 6 notes blanked (c), e.g. plasma vs urinary peaks. |
| medical_uses (+ notes) | Extra in ours | AI | 4 + 1 note vs 0 | e | Lipid-lowering (SR/MA), Prediabetes, Acne, ADHD (RCTs). One "Traditional use" note. |
| experimental_pharmacology | Extra in ours | AI | 2 vs 0 (research 3) | e; c for the blanked row | Antidiabetic activity row blanked. |
| basic_pharmacology | Extra in ours | AI | 4 vs 0 | e | General, Therapeutic category, Dosage (oil 10 mL twice daily), ROA. |
| clinical_pharmacology | Extra in ours | AI | 2 vs 0 (research 4) | e; c for 2 blanked | Serum lipids and Glycaemia rows blanked. |
| pharmacokinetics | Extra in ours | AI | 2 vs 0 (research 3) | e; c for 1 blanked | Absorption row blanked. |
| pharmacodynamics | Extra in ours | AI | 5 vs 0 | e | Includes D1-labelled "Antidiabetic drugs" interaction. |
| pharmacovigilance | Extra in ours | AI | 4 vs 0 | e; b for pregnancy/BF | Allergy, oxalate nephropathy, cyanide poisoning, peach cross-allergy. Index 7 and 8 empty (D2). |
| dosage_forms | Missing | empty | 0 vs 13 (10 visible) | c (oil), e (food rows), d (blanched, flour, flakes, butter, extract), f (essence, dose) | Research had 1 row (Oil), blanked. |
| food_forms | Extra in ours | AI | 2 vs 0 | e | Almond milk, Whole almonds. These overlap the reference's dosage rows 5 (Juice) and 1 (Seed). |
| important_formulations | Matched (both empty) | empty | 0 vs 0 | b | Our `searched` line explains the empty section. |
| lab_values | Matched (both empty) | empty | 0 vs 0 | b | Our `searched` line explains the empty section. |
| legal_status | Matched (both empty) | empty | 0 vs 0 (research 1) | c | CITES "Not listed" row blanked. |

### Differences

1. **Hindi name script** (f). Reference "Badam बदाम"; ours "Badam - बादाम". The validator marked ours supported against Flowers of India: "Hindi: बादाम Badam (both halves)". The reference spelling has no name source we may use.
2. **Malayalam name script** (f). Reference "ബദാം Badam"; ours "Badam - ബദാമ്". Validator: "Malayalam: ബദാമ് Badam (both halves)" (Flowers of India). The reference form has no source we may use.
3. **Name layout** (e). The reference shows Prunus amygdalus and Prunus dulcis as two "Scientific Names". We store Prunus dulcis as `scientific_name` and Prunus amygdalus in `synonyms` (Wikidata Q39918: "Prunus amygdalus listed as synonym"). The reference writes "वातामम Vatamam" (script first); ours uses the brief's `Latin - native` format.
4. **Family source** (none, matched). Rosaceae is kept on PMC7146189 ("almonds are from the Rosaceae family"). POWO was unreachable ("HTTP 403 Forbidden") and Wikidata unsupported ("does not state the family").
5. **Dosage form: Oil** (c). The research row was `Oil`, `Generic product`, company "", ROA Oral, "10 mL twice daily for 4 weeks (trial, hyperlipidaemia)". It was blanked. PMC11077151: "The review has no almond oil trial ... it only lists a commercial oil from ripe kernels (Table 7)". PMC7146189: "gives the 10 mL twice daily oil trial but does not state the oil is from ripe kernels (content specification)". The same dose survives in `basic_pharmacology` Dosage ("Almond oil: 10 mL twice daily for 4 weeks", supported). The reference also has ROA "External and Internal". Ours has Oral only, and the external use was never researched (see gaps).
6. **Dosage form rows 1 "Seed" and 5 "Juice" (almond milk)** (e). In ours these are `food_forms`: "Whole almonds" (Snack, RCT PMID 41754142) and "Almond milk" (Plant-based milk, BMJ Case Rep 2019). The brief: "A medicinal preparation is a dosage form, not a food form". The reference puts food products in the Dosage Forms table.
7. **Dosage form rows 2 Blanched almond, 3 Powder (Almond Flour), 4 Flakes, 7 Roasted almonds, 8 Butter (paste)** (d). The researcher wrote no row for any of these, in `dosage_forms` or in `food_forms`. The only `dosage_forms` searched line is the automatic "Researched, but all rows were blanked by validation (no supported source); see the report." No search note covers these forms. Ours already cites blanching (description: "blanching removes much of them into the blanch water", PMC7146189), so blanched almonds are documented in a source we use.
8. **Dosage form row 9 Liquid Extract** (d, low). There is no row and no search note. Under D6 a shop page may confirm that a form exists (row only, no content).
9. **Dosage form row 10 "Almond essence" (Common Name "Artificial ingredients ± Seed", "clear liquid")** (f). The reference itself marks it as artificial, and no allowlisted source would make it a form of the Drug.
10. **Reference dose "up to 23 Almonds / day" (rows 1-2) and "Q.S" (rows 3, 6)** (f). No source is shown and none on our allowlist was cited for it. Ours gives trial doses instead ("20 g 30 minutes before each major meal for 3 months (trial)", "60 g/day ... for 20 weeks (trial)").
11. **Reference Company/Brand columns** (a, D6). The reference fills Company with product names ("Almond Flour", "Almond milk", "Almond Oil", "9. Almond butter") and Brand Name with product names. Under D6, ours must have `company` "" and `brand_name` "Generic product" (the blanked oil row followed this rule).
12. **Pregnancy / breast-feeding category** (b, D2). Both are empty in ours and absent on the reference. Searched: "LactMed, WHO monographs and PubMed: no WHO monograph on almond and no source stating a pregnancy category for almond." and "LactMed has no almond record and no WHO monograph or other source states a breast-feeding category."
13. **important_formulations** (b). Empty in both. Searched: "No API monograph in the library; PubMed/PMC searches (Badam, Maghz-e-Badam, Roghan Badam Shirin, Vatama) found only a product table (PMC11077151) that does not name the system of medicine and Unani formulary or shop pages that do not count; nothing qualified."
14. **lab_values** (b). Empty in both. Searched: "No monograph for Prunus dulcis/Prunus amygdalus in the library (API Part I Vols I and III); no pharmacopoeial identity or purity limits found on PubMed/PMC or WHO." `library/api/index.json` has no Prunus dulcis entry (only Prunus cerasoides, Padmaka).
15. **legal_status** (c). Empty in both. The research row CITES "Not listed" was blanked: "The CITES Checklist is a JavaScript app; the fetch shows only the title, with no results or no-result message." No IUCN row was attempted.
16. **Extra sections in ours: description through pharmacovigilance and food_forms** (e). The reference page has no such sections, so these rows have no reference to match against. Blanked rows inside them (c): experimental "Antidiabetic activity" (the note's "dose-dependence is stated for biochemical ... not for blood glucose"), clinical "Serum lipids" and "Glycaemia" (each note combined two sources, and neither source stated the whole note), and PK Absorption ("Garrido 884 mg study measured urinary excretion peaks ... not plasma peaks").

### Real gaps (d)

1. **Food forms: blanched, roasted, almond flour/powder, almond butter, flakes** (importance: medium). These are the bulk of the reference table and are common real forms. Next search: PMC/PubMed for almond processing and consumption studies that name each product (e.g. "blanched almonds", "roasted almonds", "almond butter", "almond flour" with Prunus dulcis), then cite the PMC article per row in `food_forms`. Also check fssai.gov.in for almond standards. Start with PMC7146189, which we already cite for blanching.
2. **Almond oil dosage form, including external use** (importance: medium). The row was lost to the "ripe kernels" content-specification wording (cause c). The oil itself and the oral dose are supported in PMC7146189. Next: re-research the Oil row with `content_specification` limited to what PMC7146189 states. Search PubMed/PMC for topical sweet almond oil trials (emollient, skin) to support an "External" ROA.
3. **Liquid extract** (importance: low). Next: a shop page (D6, existence only, no content) or a PMC paper naming almond extract as a product. The row carries no dose or uses unless an allowlisted source gives them.
4. **Legal status via IUCN** (importance: low; adjacent, not on the reference). Next: the iucnredlist.org species search for Prunus dulcis, whose page is citable for a "Not listed"/category row. The CITES checklist is not fetchable.

### Why it looks different

- **The reference shows only two blocks; ours fills eleven more.** Example: ours has 14 `natural_content` rows (e.g. Vitamin E "25.63 mg/100 g") and 4 `pharmacovigilance` rows (e.g. "Cyanide poisoning" from bitter almonds). The reference page jumps straight from names to Dosage Forms.
- **Food products live in a different table.** The reference's "Almond milk" is Dosage Form "Juice". Ours has the same product as `food_forms` "Plant-based milk / Almond milk", because the brief keeps foods out of `dosage_forms`.
- **Validation removed the one dosage form we had.** The Oil row (10 mL twice daily) was blanked over the unsupported phrase "Oil from ripe kernels". The same dose still shows under `basic_pharmacology` Dosage.
- **Doses come from trials, not serving advice.** The reference shows "up to 23 Almonds / day". Ours shows "20 g 30 minutes before each major meal for 3 months (trial)" and "About 20-113 g/day (trials pooled in SR/MA)".
- **Company and brand columns follow D6 in ours.** The reference's Company column reads "Almond Flour", "Almond milk", "Almond Oil". Ours would be `""` with Brand "Generic product".

### Questions about D1-D8 the reference raises

- D6 names the Almond page as its reference example, but that page's Company column holds product names ("Almond Flour", "Almond milk") and its Brand Name column holds product names ("Blanched almond", "Almond Oil"), not "Generic product". Should the product type be shown in place of "Generic product" (e.g. "Almond butter"), or should "Generic product" appear literally?
- The reference has two rows with Dosage Form "Seed" (raw seed and roasted almonds). Under D6's "one row per dosage form", are raw and roasted one form or two?
- For a food-drug like Almond, should food products (milk, flour, flakes, butter, roasted) go in the Dosage Forms table as on the reference, or in Food forms as the brief says?
- Should an artificial flavouring such as "Almond essence" ("Artificial ingredients ± Seed") count as a dosage form of the Drug at all?
- D6 allows shop pages to confirm that a form exists, but the reference dose "up to 23 Almonds / day" is consumer serving advice. May such a dose appear without a pharmacopoeia or trial source, or should Dosage stay empty, as the brief requires?
## Ashoka (Saraca asoca), Drug 24

**Status note.** Drug 24 is admin-entered. Its only content row is one `natural_content` row, "Demo lectin compound" / "Demo value" (category Lectin, part Root, note "Demo note for natural content: Lectin."). This is a demo placeholder. It still made `natural_content` count as "filled" in `ai_research/examples/demo_drugs_state.json`, so the AI did not research natural content. If nothing changes, the future page will show that placeholder where the reference shows 26 compounds. Language 1 (scientific name) is also marked filled. The admin header fields (family "Fabaceae", origin "Plant") stay as they are. The AI researched the other 15 sections. `ai_research/out/validated/saraca-asoca.json` has 102 claims, 84 kept and 18 blanked, with 4 `searched` lines (pharmacodynamics, food_forms, pregnancy_category, breast_feeding_category). The reference (`ashoka.pdf`, ayushmanonline.com drugs.php?id=101, 8 pages) shows only names, description, Natural Contents (1 nutrient + 25 phytochemicals) and Medical Uses (3 classical + 2 pharmacological). It has no pharmacology, safety, dosage-form, formulation, lab or legal sections. Nothing has been imported yet.

### Section table

| Section | Status | Filled by | Rows ours vs reference | Cause | Detail |
|---|---|---|---|---|---|
| names | Partly matched | AI (lang 1 Admin) | 14 vs 22 (EN 4/4, SA 5/11, HI 1/2, UR 1/2, TA 1/2, ML 2/1) | d (with a, c) | Matched: Ashoka tree, Sita Ashok, Sorrowless tree, Ashok, Ashokam. Missing: "Asoka tree", Hindi "Ashok अशोक", 8 Sanskrit names. "Ashoka" (EN) and Tamil "Asokam" were blanked. |
| description | Partly matched | AI | 6 vs 7 | d | Matched: distribution, flowering, bark features. Missing: habit/height, leaves, fruit (pod). The adulterant note was blanked (see parts_used). Extra in ours: API identity, habitat, conservation. |
| parts_used | Partly matched | AI | 1 (Bark) vs parts shown only in columns ("Bark, flowers") | d | No Flower or Seed row, although ours cites flower and seed studies. Adulterant note blanked (c). |
| natural_content | Missing | Admin (placeholder) | 1 placeholder vs 26 (1 nutrient + 25 phyto, page 1 of 3 shown) | g | The section counts as filled only because of the demo row, so it was not researched. Not an AI gap. |
| medical_uses | Partly matched | AI | 9 classical + 0 pharmacological vs 3 + 2 | d (with c, f) | Matched: Menorrhagia ≈ "Heavy menstrual bleeding". Missing: Dysmenorrhoea, PMOS, DUB, Leucorrhoea. Extra: 8 API rows. |
| medical_uses_notes | Extra in ours | AI | 1 vs 0 | e | "Ayurveda" note. The "Practical use" note was blanked (c). |
| experimental_pharmacology | Extra in ours | AI | 8 vs 0 | e | Animal and in vitro rows (arthritis, antipyretic, cardioprotective, PCOS rats, ...). The AML row was blanked (c). |
| basic_pharmacology | Extra in ours | AI | 2 vs 0 | e | General Details (API), Dosage. The Routes row was blanked (c). |
| clinical_pharmacology | Extra in ours | AI | 2 vs 0 | e | Menohelp-type syrup (HMB, open-label); Ashokarishta combination (menopausal syndrome, open trial). |
| pharmacokinetics | Matched (both empty) | empty | 0 vs 0 | — | There is no `searched` line. Pharmacokinetics is not on the brief's "Research targets" list, so the checker does not require one. The pharmacodynamics line says the search used "pharmacokinetic" terms. |
| pharmacodynamics | Matched (both empty) | empty | 0 vs 0 | — | The `searched` line explains why it is empty (quoted under Differences). |
| pharmacovigilance | Extra in ours | AI | 1 vs 0 | e | Repeated-dose toxicity row. The acute-toxicity row was blanked (c). Pregnancy and breast-feeding are empty, as D2 requires (there are `searched` lines). |
| dosage_forms | Extra in ours | AI | 2 vs 0 | e | Decoction (API dose) and Tablet; both "Generic product" (D6). |
| food_forms | Matched (both empty) | empty | 0 vs 0 | — | The `searched` line explains why it is empty (quoted under Differences). |
| important_formulations | Extra in ours | AI | 2 vs 0 | e | Ashokarishta and Ashokaghrita (API p. 18). |
| lab_values | Extra in ours | AI | 6 vs 0 | e | API p. 17-18: foreign matter, total ash, acid-insoluble ash, extractives, transverse section. |
| legal_status | Extra in ours | AI | 3 vs 0 | e | IUCN Vulnerable; CAMP Endangered (Maharashtra, Andhra Pradesh). The CITES "Not listed" row was blanked (c). |

Counts: Matched 3 (all three empty in both), Partly matched 4, Missing 1, Extra in ours 9, Different 0.

### Differences

1. **natural_content: placeholder instead of 26 compounds**: cause **g**. The admin export has `"phyto_chemical": "Demo lectin compound"` and `"range_of_value": "Demo value"`, and the state file has `"natural_content": "filled"`. The pipeline never researches a filled section. The page will show demo text. This needs an admin decision (delete the placeholder, then research the section); it is not an AI miss.
2. **Reference has "Major Nutrients: nudiposide (Lignan glycosides)" and 25 flavan-3-ols**: cause **g**. The section was not researched, as in item 1. D5 would also cap the phytochemical list at 10 rows.
3. **English "Ashoka" not in names.0**: cause **c**. Verdict: "API p. 17 gives English: Asok Tree; 'Ashoka' is listed only under Assamese, Bengali, Gujrati, Hindi and Oriya, not English." The admin `common_name` "Ashoka" stays, so the display name does not change.
4. **Tamil "Asokam" missing**: cause **c**. Verdict: "அசோகம் appears only as an alternative name in the lead ... without a language given".
5. **Hindi "Ashok अशोक" and English "Asoka tree" missing**: cause **d**. Ours has only "Sita Ashok - सीता अशोक" for Hindi.
6. **8 Sanskrit names missing (Vanjula, Pindapushpa, Raktapallava, Gandhapushpa, Madhupushpa, Shokanashana, Smaradhivasa, Nata)**: cause **d**. The reference gives them in Latin letters only. The brief requires "Latin - native script" with both halves from a name source, so they cannot be copied. A name source with Devanagari has not been searched for them. Ours has 5 Sanskrit names that the reference does not (e.g. "Vishoka - विशोक", "Tamrapallava - ताम्रपल्लव").
7. **Description: habit/height (6-9 m), leaves (paripinnate), fruit (flat pod) missing**: cause **d**. No `searched` line covers these, and description is not a research target, so the checker did not flag it.
8. **Adulterant (Polyalthia longifolia) missing**: cause **c**. The `parts_used[0].additional_notes[0]` claim was blanked because each of its 3 sources supported only part of it (PMC3330942: "states only the Polyalthia longifolia adulterant ..."). A shorter claim citing only PMC3330942 would pass.
9. **Parts: Flower (and Seed) missing**: cause **d**. Ours cites flower extracts (PMC9360865, PubMed 21771821) and seed extracts (PMC3960775) in experimental pharmacology, but parts_used has only Bark.
10. **Medical uses: Dysmenorrhoea (reference classical row 2) missing**: cause **d**. The study ours already cites (PMC13574237, Menohelp syrup) reports "68.06% of participants reporting complete resolution of dysmenorrhoea". There is no row for it, and no classical source for it was searched.
11. **Medical uses: no Pharmacological rows at all**: cause **d**. The brief says "A published human trial also gives a Pharmacological `medical_uses` row". The HMB syrup study and the Ashokarishta menopausal study appear only in clinical_pharmacology and in a classical row's note.
12. **Pharmacological "Dysfunctional uterine bleeding" and "Leucorrhoea" missing**: cause **c**. Ours wrote both as classical rows, and both were blanked. Verdict for both: "Level does not match: label 'Classical · Ayurveda' but the source is a modern review in Toxicology Reports". The same happened to "Haemorrhoids". All three still appear as text in medical_uses_notes.
13. **"Polyendocrine Metabolic Ovarian Syndrome (PMOS)", Classical, Capsule, "APP"**: cause **f**. A quick PubMed check during this comparison found only animal, zebrafish and in silico PCOS work (PMC10652831, PubMed 38315510) and no human study. The brief says "Animal data never go to medical uses". Ours puts the rat PCOS study in experimental_pharmacology.
14. **Dose "90 ml" decoction (reference) vs "20-30 g of the drug for decoction (API)" (ours)**: cause **f**. The reference shows no source for 90 ml. Ours takes its dose from API p. 18.
15. **Classical rows Cardiotonic and Anti-inflammatory lost their notes**: cause **c**. Verdicts: "API p. 18 gives Hrdya but not the rat cyclophosphamide cardiotoxicity finding" and "API p. 18 gives Sothahara but not the rat adjuvant-arthritis seed-extract finding." The rows themselves were kept.
16. **pharmacodynamics empty**: cause **b**. `searched`: "PubMed and Europe PMC searched for Saraca asoca / Saraca indica / Ashokarishta with CYP, herb-drug, pharmacokinetic, platelet, anticoagulant and hypoglycaemic terms: no human pharmacodynamic data and no animal or lab finding that names an interacting drug class (D1)".
17. **food_forms empty**: cause **b**. `searched`: "PubMed/Europe PMC and FSSAI-related web search found no food product or ethnobotanical food use of Saraca asoca in an allowlisted source."
18. **pharmacokinetics empty**: no `searched` line. It is not a research target, so `check_research.py` (`unexplained_targets`) does not require one. Only the pharmacodynamics line mentions "pharmacokinetic" search terms. The reference is also empty here, so this is not counted as a difference.
19. **Pregnancy and breast-feeding categories empty**: cause **a** (D2) and **b**. `searched`: "no source states a pregnancy category"; "LactMed (no record for Saraca asoca or Ashoka found; the NCBI Bookshelf search page was blocked by a browser check)".
20. **Pharmacovigilance acute-toxicity row blanked**: cause **c**. Verdict: "Acute toxicity was done in Swiss albino mice, not rats, and the subacute rat data (Table 2) record one death each at 900 and 1000 mg/kg."
21. **CITES "Not listed" blanked**: cause **c**. Verdict: "The CITES Checklist search page loads results with JavaScript ... could not confirm".
22. **Nine sections the reference does not have (experimental, basic, clinical, pharmacovigilance, dosage forms, formulations, lab values, legal status, medical-use notes)**: cause **e**. The reference page shows only names, description, natural contents and medical uses. Ours fills these sections because the brief lists them as research targets.

### Real gaps (d)

1. **High: Pharmacological medical_uses rows from published human studies.** Add HMB and dysmenorrhoea from PMC13574237 (open-label, 228 women), and menopausal syndrome from PMC3665193 (Ashokarishta combination, open trial). Then repeat the D4 search (PubMed with a trial filter, CTRI, ClinicalTrials.gov) for "Ashokarishta" and "Saraca asoca" in menorrhagia and dysmenorrhoea. The CTRI-registered RCT CTRI/2023/05/052929 (protocol PMC11997518) is due to report in 2026; include it only once results are published.
2. **Medium: Dysmenorrhoea as a classical indication.** Search the API/library monographs and a PMC review that cites a classical text (e.g. PMC11416659, PMC10652831 mentions "uterine tonic in leucorrhea and dysmenorrhea"). The row must cite a classical source to avoid the "Level does not match" blank.
3. **Medium: Parts used: Flower and Seed rows.** Ours already relies on flower and seed studies. Sources: PMC11416659 (review) and PMC9360865 / PMC3960775 for the part named.
4. **Low: Description morphology (habit/height, leaves, fruit pod).** Search the PMC reviews (PMC11416659, PMC5125291); the IMPPAT plant page, a tier-1 source, is another option.
5. **Low: Names (Hindi "Ashok - अशोक", "Asoka tree", the missing Sanskrit names with Devanagari).** Search the ENVIS/FRLHT names page (the tds pages are already used for legal status), hi.wikipedia, sa.wikipedia and the Wikidata labels (Q757356).

### Why it looks different

- **The reference stops after Medical uses, and ours continues.** Example: ours adds 6 API lab rows such as "Total ash | Not more than 11 per cent, Appendix 2.2.3" and the legal status "IUCN | Vulnerable". The reference has none of these sections.
- **The Natural Contents table will show demo text, not compounds.** The reference lists 25 flavan-3-ols starting with "Catechin". Ours will show the admin's "Demo lectin compound / Demo value", because that row stopped the section from being researched.
- **Medical uses follow the API and D7/D8.** Ours has 9 classical rows from API p. 18, including properties as rows such as "Complexion enhancer" with the note "Classical term: Varnya". The reference has 5 rows and puts DUB and Leucorrhoea under Pharmacological.
- **Names carry their native script (D3).** Example: ours has "Kangkeli - कङ्केलि", while the reference has "Kankeli" in Latin letters only. Names without a sourced script are left out, so ours has 5 Sanskrit names against the reference's 11.
- **Doses come from a pharmacopoeia.** Ours gives "20-30 g of the drug for decoction (API)", where the reference gives "90 ml" with no source.

### Questions about D1-D8 the reference raises

- D5: The reference shows 25 phytochemicals and puts a lignan glycoside (nudiposide) under "Major Nutrients". When natural content is admin-entered, should D5's 10-row cap and ranking be applied to it, or only to AI rows?
- D5 / admin content: Should a demo placeholder row (e.g. "Demo lectin compound") count as "filled"? Or should the owner remove placeholders so that the section gets researched?
- D8: The reference uses "Heavy menstrual bleeding" and ours uses "Menorrhagia". Both are modern terms; is one preferred for column 3?
- D8: The reference lists a modern syndrome (PMOS/PCOS) as a Classical Indication with a capsule dose. Can a classical row name a modern disease that no classical text gives?
- D4: Do open-label, single-arm studies of a branded polyherbal syrup qualify for a Pharmacological row? Which evidence level should the Reference column use, given that the brief lists only SR/MA, RCT, Cohort and Case report?
- D3: The reference shows Sanskrit names in Latin letters only. Should a name with no sourced native script still be shown, or always be left out?
## Manjista (Rubia cordifolia), Drug 1

**Status note.** `demo_drugs_state.json` marks all 16 sections and all name languages of Drug 1 as `filled` (`empty_sections: []`). Only the empty fixed headings could be researched: basic_pharmacology (filled: 1, 2), pharmacokinetics (0, 9), pharmacodynamics (0, 4) and pharmacovigilance (0, 2, 5, 7, 8). The AI kept 32 of 36 claims. It added basic General Details (0), pharmacokinetics 4/6/7, pharmacodynamics 6 (3 interaction rows), 10 and 12, and pharmacovigilance 1 (6 ADR rows) and 6 (1 row). It lost 4 claims to validation: the drug header and Routes Of Administration (3) with its 2 notes. `ai_research/out/research/rubia-cordifolia.json` has **no `searched` key at all**. The gate did not require one, because no section is empty in the demo and pregnancy/breast-feeding (7, 8) are admin-filled (`research.unexplained_targets`). So for every heading left empty there is no record of a search, and none can be classed as cause b. The reference page (17 pp.) is much larger than the demo DB in natural contents, medical uses, dosage forms, lab values and legal status. All of these are admin-filled sections, so the AI never researched them. The demo DB holds **8 placeholder items** (listed below), and 2 of them are the only content under pharmacodynamics headings 0 and 4.

### Placeholder rows found in the admin export

| # | Where | Placeholder text | Effect |
|---|---|---|---|
| 1 | medical_uses[1] (whole row) | "Demo disease B", "Demo condition two", dosage "30 ml (demo)", source "Demo reference 2" | Section already counts as filled (row 0 is real), but this row would publish as fake content |
| 2 | medical_uses[2] (whole row) | "Pharmacological action (demo) C", "q.s. (demo)", "Demo reference 3" | Same; the reference has 3 real Pharmacological rows here |
| 3 | pharmacodynamics[0], heading 0 Mechanism of Action | "Placeholder mechanism of action (demo)." | **Blocks** AI research of Mechanism of Action (only content there) |
| 4 | pharmacodynamics[1], index_sort 4 | "Placeholder dose-response text (demo)." | **Blocks** heading 4. Its label reads "Dose-Response Relationship", but index 4 is Physiological Effects (PHP `backend_Pharmacodynamics.php`: 3 = Dose-Response). So the placeholder blocks the wrong slot |
| 5 | natural_content[1].notes[0] | "Demo note for natural content row 2." | Note only; row (Rubiarbonol A-F) is real |
| 6 | lab_values[0].notes[0] | "Demo lab-value note 1." | Note only; row (Taste: Bitter) is real |
| 7 | lab_values[1].reference_value | "Demo reference value" | The value (1.78 on the reference) sits in the note heading instead |
| 8 | basic_pharmacology[1] (Dosage) note source | `https://example.invalid/demo-link-3` "Link 3" | Dead placeholder link under real dosage text |

These are not placeholders, but their text has nothing to do with the drug. Each appears identically on the reference: experimental_pharmacology notes (phenylethylamine chemistry; "mass flow rate for CO2 of 1.8 g/min") and the legal_status note ("ESR comes to normal ... cardiac lesions with CHF"). basic_pharmacology heading 1 Therapeutic Category holds only "Link 2" (note heading "General Details") and states no category.

### Section table

| Section | Status | Filled by | Rows ours vs reference | Cause | Detail |
|---|---|---|---|---|---|
| names | Matched | Admin | 15 vs 15 | g | Same names. Admin "Manjatt" vs ref "Manjatti". Admin format "मजीठ majith" is not "Latin - native" |
| description | Matched | Admin | 3 vs 3 | g | Link 1, "PERENNIAL CLIMBER", Irani/Deshi Majith note, all identical |
| parts_used | Extra in ours | Admin | 1 vs 0 | g | Admin row with empty `part`, note "Cultivated for a red pigment dye"; no Parts Used block on the reference |
| natural_content | Partly matched | Admin | 3 vs 16 (2 nutrients + 14 phyto) | g | Ref has Purpurin, Rubicordifolin, Manjistin, Mollugin, Rubiadin, Lucidin ...; ours has Alizarin only as type 1 |
| medical_uses | Partly matched | Admin | 3 (1 real + 2 placeholders) vs 30 (27 classical + 3 pharmacological) | g | Only "Improve skin colour -Varnya" matches; placeholders occupy rows 2-3 |
| medical_uses_notes | Matched | Admin | 3 vs ≥1 visible | e | Unani block identical. Ref pp. 9-10 overlap hides the Practical use and Ayurveda blocks |
| experimental_pharmacology | Matched | Admin | 2 vs ~2 | e | Same headings and same unrelated note text; reference layout overlaps |
| basic_pharmacology | Partly matched | Admin+AI | 2 admin + 1 AI vs 2 headings (General Details: Link 2, Link 3; Dosage) | c (RoA), e | AI adds General Details (API monograph). Routes Of Administration blanked |
| clinical_pharmacology | Extra in ours | Admin | 1 vs 0 | g | Admin row on AUB studies (PMC9500525); no such section on the reference |
| pharmacokinetics | Extra in ours | Admin+AI | 2 admin + 3 AI vs 0 | e | Ref shows no PK block. Ours: Absorption, t1/2 (admin rat study) + Biotransformation, Localization/Storage, Excretion (AI, RA-700) |
| pharmacodynamics | Different | Admin+AI | 2 admin (placeholders) + 5 AI vs 2 (Drug Interactions, both rows blank) | a (D1), g | Ours: 3 interactions labelled per D1, plus Frequency of Administration and Duration of Use from a human pilot RCT |
| pharmacovigilance | Extra in ours | Admin+AI | 5 admin + 7 AI vs 5 | e | Admin 5 rows = ref 5 headings. AI adds 6 Other ADR rows + 1 Precautions with other medicines |
| dosage_forms | Partly matched | Admin | 1 vs 8+ (7 visible + "Ark" row overlapped) | g | Ref: Powder, Capsule/Tab, Decoction, Cold infusion, Oil, Extract, Glycerite, Ark |
| food_forms | Partly matched | Admin | 1 vs 2 | g | Ref adds a "Drink / Seed" row |
| important_formulations | Extra in ours | Admin | 3 vs 0 | g | Manjisthadi Churna, Kalyanaka Ghrita, Manjisthadi Kwath; none shown on reference |
| lab_values | Partly matched | Admin | 2 vs 19 (16 physical + 3 quantitative microscopy) | g | Ref adds solubility, moisture, extractives, stomatal index, vein-islet number |
| legal_status | Partly matched | Admin | 1 vs 5 | g | Ref adds IUCN "No mention" ×2, CITES "No mention", second CAMP row |

Counts: Matched 4, Partly matched 7, Extra in ours 5, Different 1, Missing 0.

### Differences

1. **natural_content, medical_uses, dosage_forms, food_forms, lab_values, legal_status smaller than reference (g).** State file: every one is `"filled"`. check_research.py: "is already filled in the demo ... leave it empty, it is not researched". The demo DB is a trimmed copy of the live page. The rows are missing from the DB, not from AI work.
2. **medical_uses placeholders (g).** "Demo disease B" / "Pharmacological action (demo) C" stand where the ref has 27 classical + 3 pharmacological rows. The section is filled, so the AI cannot add to it.
3. **pharmacodynamics 0 and 4 placeholders (g).** "Placeholder mechanism of action (demo)." keeps heading 0 out of research (`filled_headings.pharmacodynamics: [0, 4]`).
4. **basic Routes Of Administration blanked (c).** Report: "no supported source: its own sources were judged unsupported or unreachable". The verdicts said 18 g/day was "stronger than the page" and that the page "does not say the root".
5. **basic General Details extra (e).** The ref shows "General Details" with Link 2/Link 3, but in the DB those sit under heading 1 (Therapeutic Category) and 2 (Dosage). Index 0 was empty, so the AI filled it from API Part I Vol. III p. 112-113.
6. **pharmacodynamics Drug Interactions: ours 3 rows, reference 2 blank rows (a, D1).** Antiplatelet drugs, CYP1A2 substrates and Antidiabetic drugs all end "Possible interaction, based on animal/lab study only".
7. **pharmacokinetics extra (e).** The ref page has no PK block. The AI rows rest on PMID 8422188, a phase I study of RA-700 (an isolated compound from "Rubia akane or Rubia cordifolia"). Example verdict: "no metabolites in plasma or urine; seems metabolized by the liver".
8. **pharmacovigilance Other ADR extra (e).** Nausea/vomiting, fever, stomachache, hypotension, ECG abnormality and cardiac changes all come from IV RA-700 in cancer patients, not from the crude drug.
9. **Pregnancy / Breast Feeding "Caution" kept (g, conflicts with D2).** These are admin rows 7 and 8, identical to the ref ("Caution-consult your physician"). The pipeline never edits admin content, so D2's removal does not reach them.
10. **dosage_forms admin row keeps brand and company (g, conflicts with D6).** brand "Majishta Powder", company "Consumer product".
11. **parts_used, clinical_pharmacology, important_formulations, PK admin rows extra (g/e).** These DB rows (several PMC-cited, pipeline-style) are not on the reference page.
12. **AI drug header blanked (c).** "no supported source: a new Drug will be not-enough-evidence". There is no effect, because the admin header (family Rubiaceae, origin Plant) is used.

### Real gaps (d)

The research file has no `searched` lines, so every empty, researchable heading below is a gap with no record of a search.

1. **pharmacovigilance 3 Contraindicated in, 4 Contraindicated with, 9 Elderly/Pediatric Use (medium).** No rows, no searched line. Next: the API Part I Vol. III Manjistha monograph (library `api-1-3`, p. 112-113) for contraindications; PMC9500525 (safety/toxicity section); PubMed `"Rubia cordifolia"[tiab] AND (toxicity OR adverse OR contraindication)`.
2. **pharmacodynamics 3 Dose-Response Relationship, 1 Site of Therapeutic Action, 7 Food Interaction (medium).** Heading 3 is free only because the admin placeholder sits at index 4. Next: PMC10674165 (doses of 200 and 400 mg/kg in STZ rats; check for a stated dose-dependence); PMC9500525 for target organs; PubMed for food interactions (expected to yield nothing, but needs a searched line).
3. **pharmacokinetics 1 Bio Availability, 2 Distribution, 8 Drug Clearance, 3/5 (low-medium).** Next: PMC6273328 (the rat UHPLC-MS/MS study already cited by admin). Check whether it reports CL/F or Vd for purpurin, munjistin and mollugin, which would fill 2 and 8 with whole-extract data instead of RA-700. Then PubMed `mollugin pharmacokinetics`.
4. **pharmacodynamics 2, 5, 8, 9, 11 (low).** Little literature is expected. They need searched lines more than rows.

Not d: Routes Of Administration (c). A retry should cite a source that states route plus part, e.g. API Part I Vol. III (decoction, oral) or the human RCT PMID 32955913 (oral 2,000 mg).

### Why it looks different

- **The demo DB is a trimmed copy of the live page, and the AI may not add to filled sections.** Example: natural contents has 3 rows in the DB against 16 on the reference (Purpurin, Mollugin, Rubiadin ... all absent). Every one of those sections is `"filled"` in the state file.
- **Placeholders stand where real content was.** Example: medical_uses rows 2-3 read "Demo disease B" and "Pharmacological action (demo) C", while the reference has 27 classical + 3 pharmacological rows.
- **Our page fills fixed headings the reference never showed.** Example: the reference has no Pharmacokinetics block. Ours will show 5 PK headings (2 admin rat-study rows + 3 AI rows on RA-700).
- **AI safety rows come from one isolated compound, not the crude drug.** Example: all 6 Other ADR rows (fever, hypotension, ECG abnormality ...) cite IV RA-700 phase I studies (PMID 8422188, 8311490). The reference's Side Effects describe burning and skin allergy from the herb.
- **Interactions are labelled, not blank.** Example: the reference's Drug Interactions table has 2 empty rows. Ours has 3 rows, each ending "Possible interaction, based on animal/lab study only".

### Questions about D1-D8 the reference raises

- D2: Should the admin "Caution-consult your physician" pregnancy and breast-feeding rows (no source) be removed for existing Drugs too, or does "never change admin content" win?
- D6: Does the "Generic product" / empty-company rule apply at display time to admin rows such as "Majishta Powder" / "Consumer product", and to the reference's 8+ dosage-form rows?
- D8: Should the admin row "Improve skin colour -Varnya" (classical term in column 3) be shown as is?
- D5: The reference lists 14 Major Phyto Chemicals (cap is 10). Does the cap and the ranking apply to admin-entered lists?
- D4: Trial searches are "for every drug", but Drug 1's clinical_pharmacology is admin-filled, so none ran. Should D4 searches still run, at least to add Pharmacological medical-use rows? Example: the AI found the pilot RCT PMID 32955913 but used it only in pharmacodynamics.
- D1: The label is required in the interaction tables only. Should the CYP1A2 row under Pharmacovigilance 6 (in vitro data, no label) carry it too?
- D3: Admin names are written "मजीठ majith", not "Latin - native script". Is the D3 format to be applied to admin names?
- D7: The admin Unani note lists properties ("diuretic", "blood purifier"). Should these become Classical medical-use rows, or stay as notes because they are admin content?
- General: Is a compound "isolated from Rubia akane or Rubia cordifolia" (RA-700) acceptable evidence for this species, given the brief's "a property of the whole genus is not a property of this species"?
