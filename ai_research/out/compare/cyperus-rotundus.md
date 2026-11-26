# Musta (Cyperus rotundus): AI run vs the admins' page (ticket 22, round 2)

- **Our run:** `ai_research/out/validated/cyperus-rotundus.json`, 2026-11-26, after the round 2 rules (b3c4ab1): mandatory trial and safety searches, regional Wikipedias as name sources, potential interactions a source names, natural content ranked by reported amount, product pages only from approved sites. Opus researcher and validator. Per-claim evidence is in `cyperus-rotundus.report.json`. Round 1 is in git history (62db931).
- **Benchmark:** the live site's Cyperus rotundus page (Drug id 6), a 13-page print dated 2026-11-23: a **coverage benchmark, not an answer key** (nothing copied; parts of it break the client's rules, marked "rule").
- **Validation:** 190 claims (round 1: 102), 164 kept, 26 blanked. Most blanked items are notes that said more than their source (a second trial, a dose, "rats" where the study used mice), 3 common names given without a language, and the 2 legal-status rows (IUCN answered 403, CITES served an empty script page).

## Summary

| Section | Admins' page | Round 1 | Round 2 | Result |
|---|---|---|---|---|
| Common name, display | Musta | Musta (Cyperus rotundus) | same | found |
| Common names | 6 (Nut grass, Common Nut Sedge, Coco grass, Purple nutsedge, Java grass, Musta) | 1 | 3: Nut Grass, Coco grass, Common nut sedge | found 3; Purple nutsedge and Java grass blanked (their sources give no language), Musta is not English |
| Sanskrit | Mustaka, Vaarida, Mustha (मुस्ता) | none | none | still missed |
| Hindi | Nagar Motha, Motha | Motha - मोथा | same | found 1 |
| Urdu | Habu-ul-zillam, Saad Kufi | none | none | still missed |
| Tamil | korai kizhangu | 2 | same | found, plus 1 |
| Malayalam | Muthanga | Muthanga - മുത്തങ്ങ | same | found |
| Family / origin | Cyperaceae, Plant | found | found | found |
| Parts used | (not shown) | Rhizome | Rhizome | added |
| Natural content | 1 nutrient row (Cyperene, rule), 34 phytochemical rows, clustered (rule) | 0 nutrients, 9 phytochemicals | 6 nutrients (fructose, glucose, iron, calcium, zinc, manganese); 10 phytochemicals ranked by % of the oil: α-copaene, α-cyperone, cyperene, valerenal, caryophyllene oxide, trans-pinocarveol, then nootkatone, valencene, β-sitosterol, quercetin | found cyperone and cyperene; pinenes, rotunol, selinenes still not chosen; nutrients added |
| Medical uses | 9 classical + 9 pharmacological rows, nearly all animal data (rule) | 14 classical (API) | 23 classical (API) + **5 human trials** (obesity; axillary hyperpigmentation, unwanted axillary hair, post-laser pain and erythema with the topical oil) | trials added |
| Experimental pharmacology | (not shown) | 12 | 13 | added |
| Clinical pharmacology | none | 0 | **5 trials** (2 oral extract in obesity, 3 topical oil) | fixed by the mandatory search |
| Pharmacodynamics | 6 interactions (anticholinergics, AChE inhibitors, anticoagulants/antiplatelets) | mechanism only | physiological effects, frequency and duration of use (trials); interaction rows: Piperine kept, Indomethacin blanked | page's interactions still missed: no source names them. **Piperine is doubtful** (see questions) |
| Pharmacovigilance | Pregnancy: Caution; Breast feeding: Possibly safe | 3 toxicity rows | 2 toxicity rows; LactMed and WHO searched, no category stated | categories still missed (no source states them) |
| Dosage forms | 6: powder, decoction, capsule/tablet, tincture, essential oil, syrup | 2 | 2: powder, decoction; product sites proposed: 1mg.com, myupchar.com | commercial forms wait for approved product sites |
| Food forms | flour | 0 | 0 (searched) | missed |
| Important formulations | none | 6 | 8 Ayurveda | added |
| Lab values | 9 names, no values | 8 with API limits | 8 with API limits (incl. starch grains) | found 6-7 with values |
| Legal status | none | 0 | researched (IUCN Least Concern, CITES not listed), both blanked: sites could not be read | - |
| Image | photo | placeholder | placeholder | ticket 23 |

## Round 2 changes that worked

- The mandatory trial search found 5 published RCTs (round 1: none). They give human medical uses, a trial dose (525 mg twice daily), and pharmacodynamics rows.
- Natural content ranked by the reported amount in the oil; the six major nutrients are now filled.
- Pregnancy and breast-feeding: LactMed and WHO were searched and named; no category is stated anywhere, so none was written.

## Questions for round 3

1. **Piperine "interaction".** In one trial piperine was added to the extract to raise absorption. The validator kept it as a drug interaction, but it is a co-ingredient, not a drug a patient takes with Musta. Should the validator brief say an ingredient of the studied product is not an interaction (and the row go)?
2. **Product sites proposed:** 1mg.com and myupchar.com (online pharmacies listing Nagarmotha churna and powders from Hass, Tansukh, Vyas, Herbal Hills, Healthvit). Approve them for `product_only`, or only manufacturers' own sites?
3. **Sanskrit and Urdu names** are still missing although the regional Wikipedias are now allowed. Should round 3 make the regional Wikipedias a required stop for each empty language (with a searched line)?
4. **Legal status:** IUCN blocks automated reading (403) and the CITES checklist is a script page. Accept that legal status stays empty, or should the admins enter it?
5. **Interactions on the admins' page** (anticholinergics, AChE inhibitors, anticoagulants): still no source names them. Can the admins point to the source they used?
