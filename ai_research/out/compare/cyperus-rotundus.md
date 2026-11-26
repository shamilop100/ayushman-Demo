# Musta (Cyperus rotundus): AI run vs the admins' page (ticket 22, round 1)

- **Our run:** `ai_research/out/validated/cyperus-rotundus.json`, 2026-11-26. Opus researcher and validator, then a names-only pass after the names rule was fixed (round 1). Per-claim evidence is in `cyperus-rotundus.report.json`.
- **Benchmark:** the live site's Cyperus rotundus page (Drug id 6), a 13-page print dated 2026-11-23. It is a **coverage benchmark, not an answer key**: nothing was copied from it, and parts of it break the client's own rules (marked "rule" below).
- **Validation:** 102 claims, 98 kept, 4 blanked:
  - 3 common names: one rejected as not English, two whose PMC page was behind a captcha;
  - 1 platelet note that mixed an extract finding into a nootkatone note.

## Summary

| Section | Admins' page | AI run | Found / missed / added |
|---|---|---|---|
| Common name, display | Musta | Musta (Cyperus rotundus) | found |
| Common names | 6 (Nut grass, Common Nut Sedge, Coco grass, Purple nutsedge, Java grass, Musta) | 1 (Nut Grass) | missed 5 (Musta is the display name; 2 lost to a captcha) |
| Sanskrit | Mustaka, Vaarida, Mustha (मुस्ता) | none | missed: the API gives the Latin forms, no name source gave the Devanagari |
| Hindi | Nagar Motha (नागर मोथा), Motha (मोथा) | Motha - मोथा | found 1, missed Nagar Motha (Wikidata's नागरमोथा is the Marathi label) |
| Urdu | Habu-ul-zillam, Saad Kufi | none | missed: the API gives Sad Kufi in Latin only |
| Tamil | korai kizhangu | Korai - கோரை, Korai-Kizhangu - கோரைக் கிழங்கு | found, plus 1 |
| Malayalam | Muthanga (മുത്തങ്ങ) | Muthanga - മുത്തങ്ങ | found |
| Family / origin | Cyperaceae, Plant | Cyperaceae, Plant | found |
| Description | 1 line ("perennial herb that looks like grass ... weed") | 3 notes: description, habitat, distribution | found, more detail |
| Parts used | (not on the page) | Rhizome | added |
| Natural content | 1 nutrient row (Cyperene, rule: it is a phytochemical), 34 phytochemical rows, clustered (rule) | 9 phytochemicals, one compound each (Cyperene, Cyperotundone, Rotundone, Nootkatone, Valencene, Caryophyllene, Limonene, Beta-sitosterol, Oleanolic acid) | found Cyperene, Cyperotundone; the page's cyperones, pinenes, rotunol, selinenes, mustakone, isocyperol, isocurcumenol missed; 7 added. 0 nutrients. |
| Medical uses, classical | 9 rows, nearly all animal/extract studies with rat doses (rule: belong in experimental pharmacology); carminative 3 g / 30 ml | 14 rows from the API: actions (anti-inflammatory, appetite stimulant, anthelmintic, antipyretic, anti-obesity) and conditions (fever, cough, dyspnoea, vomiting, excessive thirst, dysuria, diarrhoea, indigestion, worm infestation), dose 3-6 g (API) | antipyretic/fever, diarrhoea, digestive use found; the page's anticonvulsant, antidiabetic, antimicrobial, larvicidal, anti-androgenic rows are animal or in vitro, so not medical uses under the new rules |
| Medical uses, pharmacological | 9 rows (wound healing, anti-inflammatory, anti-obesity, antiplatelet, antimalarial, gastroprotective, lactation, Na+/K+ ATPase, endometrial receptivity), animal (rule) | 0 (no human trial passed) | by rule; the animal findings are in experimental pharmacology instead |
| Experimental pharmacology | (not on the page) | 12: wound healing, antipyretic, anti-inflammatory, analgesic, antidiarrhoeal, anticonvulsant, antiplatelet, gastroprotective, hepatoprotective, anti-obesity, antidiabetic, anthelmintic | added; covers 8 of the page's medical-use rows |
| Medical uses notes | Ayurveda: decoction in fevers and "stomach complaints" (rule: vague term) | Ayurveda: the API dose | found (different content) |
| Basic pharmacology | Dose 3-6 g powder, 20-30 ml decoction (API); properties list (astringent, diaphoretic, ...) | General details, dose 3-6 g / 20-30 ml (API) | dose found; properties list missed |
| Clinical pharmacology | none | 0 | (the previous run found 4 trials: **missed this time**) |
| Pharmacokinetics | none | 0 | - |
| Pharmacodynamics | 6 drug interactions (anticholinergics, AChE inhibitors, anticoagulants/antiplatelets, each twice) | Mechanism of action: "mechanisms not very clear" (whole drug); interactions searched, none stated | **missed the interactions**; searched line says the review does not address them |
| Pharmacovigilance | Pregnancy: Caution; Breast feeding: Possibly safe; rat fetal-growth and rat lactation notes | 3 toxicity rows (mouse acute oral, intraperitoneal, genotoxicity; animal data); pregnancy and breast-feeding searched, none found | **missed both categories**; added toxicity |
| Dosage forms | 6: powder, decoction, capsule/tablet, tincture, essential oil, syrup | 2: powder, decoction (API dose) | found 2, missed 4 (commercial forms) |
| Food forms | 1 (flour, rhizome) | 0 (searched) | missed |
| Important formulations | none | 6 Ayurveda (Mustakadi Kvatha, Mustakadi Churna, Mustakadi Lehya, Ashokarishta, Dhanyapanchaka Kvatha Churna, Mahalakshadi Taila) | added |
| Lab values | 9 names, no values: foreign matter, total ash, acid-insoluble ash, alcohol- and water-soluble extractive, volatile oil, white starch, amylose, water-soluble ash | 8 with API limits: foreign matter ≤2%, total ash ≤8%, acid-insoluble ash ≤4%, alcohol-soluble extractive ≥5%, water-soluble extractive ≥11%, volatile oil ≥1%, TLC, powder microscopy | found 6 (with values), missed 3 (starch, amylose, water-soluble ash), added 2 |
| Legal status | none | 0 | - |
| Image | photo | placeholder | missed (ticket 23) |

## What the run gets right that the page does not

- Every row has a source the validator opened and confirmed.
- One compound, disease or action per row; modern terms only.
- Animal data is kept apart from human medical uses.
- Lab values carry the pharmacopoeial limits, which the page lists without values.
- There are six classical formulations, which the page lacks.

## Gaps for the admin to judge (candidates for round 2)

1. **Drug interactions.** The page has anticholinergic, AChE-inhibitor and anticoagulant/antiplatelet interactions. Our researcher found no source stating them. They probably come from the animal antiplatelet and anticholinesterase findings, which the rules forbid turning into an interaction claim. Should a "potential interaction (mechanism-based, animal data)" row be allowed, or does it stay out?
2. **Pregnancy and breast-feeding categories.** The page's "Caution" and "Possibly safe" have no source shown. Our rules allow a category only if a source states it. Which source do the admins use for these categories?
3. **Regional names.** We miss the Sanskrit Devanagari forms, Urdu, and some Hindi and common names. Name sources give the Latin and the native script separately, and Wikidata lacks Sanskrit and Urdu labels. Can the admins name a source that gives both (e.g. an FRLHT or AYUSH page)?
4. **Clinical trials.** These were missed this time but found in the previous run. This is a researcher thoroughness point, and the brief could make the trial-registry search mandatory.
5. **Natural content.** The page lists about 34 constituents; we keep at most 10, sorted by importance (client rule). Are the 9 we chose the right ones (the page leads with cyperone, pinene, rotunol, selinene)?
6. **Commercial dosage forms and food forms** (capsule, tincture, oil, syrup, flour). The rules need a source naming the product. Is a manufacturer's page acceptable as a source?
7. **The properties list** (astringent, diaphoretic, ...) under basic pharmacology. Our run wrote the classical actions as medical-use rows instead (ticket 20). Is that the placement the admins want?
