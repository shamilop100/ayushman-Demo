# Musta (Cyperus rotundus): round 3 (decision record 0001) vs round 2

- **This run:** `ai_research/out/validated/cyperus-rotundus.json`, 2026-11-30, after the owner's decision record `ai_research/decisions/0001-musta-round1.md` (D1-D8). Opus researcher and validator. Per-claim evidence: `cyperus-rotundus.report.json`. Imported as **Drug 952** (batch 1058), replacing round 2's Drug 939 (batch 1042, undone: 237 rows).
- **Previous run:** round 2 (commit bb1fd28, imported as Drug 939). Its comparison against the admins' page is in git history at this path.
- **Validation:** 189 claims (round 2: 190), **178 kept**, 11 blanked (round 2: 164 kept, 26 blanked). Sources: 203 supported, 14 unsupported, 2 unreachable.

## What each decision changed

| # | Decision | Round 2 | Round 3 |
|---|---|---|---|
| D1 | Animal/lab interactions shown, labelled | 1 interaction row (Piperine, a co-ingredient of a trial product); the page's anticoagulant / AChE / anticholinergic rows missed (no source "names" them) | **5 rows**, each ending "Possible interaction, based on animal/lab study only": Antiplatelet drugs and Anticoagulants (extract and nootkatone inhibited platelet aggregation in vitro, prolonged bleeding time in mice; PMC9585201), AChE inhibitors and Anticholinergic drugs (methanolic extract inhibited AChE in vitro; PMID 17367818), CYP3A4 substrates (PXR-mediated CYP3A4 activation in HepG2 cells; PMC6488921). Piperine row gone. All 5 kept by the validator |
| D2 | Pregnancy / breast-feeding: empty unless a source states it | empty (searched) | empty (LactMed, WHO, PubMed searched; none states a category). The rat fetal-growth finding is now a Toxicity row ("Fetal growth inhibition"), not text under Pregnancy |
| D3 | flowersofindia.net as a name source | n/a | Searched and cited. Gave the English names Common Nut Sedge, Purple nutsedge, Coco grass, **Sanskrit Megh - मेघः** (first Sanskrit name in any round), and Hindi Bara-nagar-motha and Korehi-jhar (with Motha). All kept |
| D4 | Trials searched always | 5 RCTs found | Same trials found (ClinicalTrials.gov, CTRI, PubMed). Medical uses: 4 RCT rows (obesity, axillary hyperpigmentation, unwanted axillary hair, post-laser pain); clinical pharmacology groups the 3 topical-oil trials into one row (5 → 3 rows) |
| D5 | Top phytochemicals by main medicinal effect | 10, ranked by % in the oil (α-copaene first) | **9**, ranked by link to the main effects: α-cyperone, nootkatone, piceatannol, scirpusin B, scirpusin A (the stilbenes behind the anti-obesity trials), valencene, β-selinene, lupeol, cyperene. Notes state the effect ("Anti-obesity: ...", "Anti-inflammatory: ..."). 4 effect notes blanked by the validator, so nootkatone, valencene and β-selinene show without a note |
| D6 | Dosage forms: generic, no company, one per form | 2 (powder, decoction), brand names "Musta powder" / "Musta decoction"; product sites proposed for approval | **4**: Powder (3-6 g, API), Decoction (20-30 ml, API), Capsule (500 mg twice daily, trial), Oil (topical trials, no dose); all "Generic product", company empty. No shop page was needed. Food forms: 0 → 2 (tuber starch, edible tuber) |
| D7 | Properties only as medical-use rows | Basic pharmacology's Therapeutic Category listed "antidiarrhoeal, appetite stimulant and digestive" | Those actions are only Classical medical-use rows; Therapeutic Category now says "Weight-management agent" (from the trials) |
| D8 | Classical term in Notes as a label | not allowed | **21 Classical rows** carry it, e.g. Fever: "Classical term: Jvara", Indigestion: "Classical term: Ajirna", Appetite stimulant: "Classical term: Dipana". Column 3 stays modern |

## Other differences

- Section counts (round 2 → 3): description 3 → 5, natural content 16 → 9, medical uses 28 → 27, medical-use notes 0 → 1, experimental pharmacology 13 → 10, pharmacodynamics 5 → 8, pharmacovigilance 2 → 3, lab values 8 → 9, formulations 8 → 8, legal status 0 → 0.
- **Regression: the 6 major nutrients are gone** (round 2: fructose, glucose, iron, calcium, zinc, manganese). D5 only concerns phytochemicals; the researcher wrote none this time. Natural content is not a research target, so the gate does not ask for it.
- Tamil "Korai-Kizhangu" blanked (one of its two sources did not support its half); "Musta" as an English common name blanked (no source calls it English; it stays the display name).
- Legal status researched again (IUCN Least Concern, CITES not listed) and blanked again: the validator could not read either site.

## Questions for the next round

1. **Nutrients:** should natural content (nutrients and phytochemicals) become a research target, so an empty one needs a searched line?
2. **CYP3A4 substrates:** D1's examples are pharmacodynamic. A PXR/CYP3A4 reporter-assay finding is a pharmacokinetic interaction. Keep it under the same label?
3. **Phytochemicals without a note:** D5 asks every note to state the effect. Should a phytochemical whose effect note is blanked be dropped from the top 10?
4. **Legal status:** still unreadable automatically. Should the admins enter it?
