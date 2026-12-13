# Almond and Liquorice under decision record 0002, E15 (13 Dec 2026): for the owner's review

Ticket 11. Almond (*Prunus dulcis*, a new Drug) and Liquorice (*Glycyrrhiza glabra*, the demo's Admin Drug 18
"Yashtimadhu") were researched from scratch with the E15 pipeline: research, gate, validator, retry pass, second look,
apply, Admin check. **Neither is imported.** Files: `out/research/<slug>.json`, `out/validated/<slug>.json` and its
`.report.json` (`prunus-dulcis`, `glycyrrhiza-glabra`). The 7 Dec Almond files are in git at b11cc57.

| | Claims | Kept | Blanked | Trimmed | Sources: supported / partly / unsupported / unreachable | "Not stated" written |
|---|---|---|---|---|---|---|
| Almond | 173 | 173 | 0 | 5 | 164 / 21 / 11 / 0 | 1 |
| Liquorice | 267 | 264 | 3 | 21 | 245 / 92 / 16 / 0 | 25 |

Liquorice's three blanked claims are the Drug's own fields (the Admin's, not imported), the English name
"Yashtimadhu" (the UPI gives it as Sanskrit) and the Hindi name "Jethimadh" (no language given on its source).

## Rows per section

| Section | Almond 7 Dec | Almond now | Liquorice |
|---|---|---|---|
| Description notes | 6 | 7 | 9 |
| Parts used | 2 | 2 | 3 (root, stolon, rhizome) |
| Natural content (+ general notes) | 16 (+1) | 16 (+2) | 9 (+1) |
| Medical uses (+ general notes) | 11 (+2) | 11 (+2) | 16 (+1): 10 traditional (UPI), 6 clinical |
| Experimental / basic / clinical pharmacology | 3 / 3 / 5 | 2 / 3 / 5 | 5 / 4 / 6 |
| Pharmacokinetics | 3 | 2 | 8 |
| Pharmacodynamics | 6 | 6 (4 preclinical findings) | 19 (12 drug interactions, 2 preclinical findings) |
| Pharmacovigilance | 6 | 3 | 26 |
| Dosage forms / food forms | 2 / 8 | 2 / 8 | 2 / 3 |
| Important formulations | 8 | 8 (Unani) | 16 (8 Ayurveda from the AFI, 8 Unani from the UPI) |
| Lab values | 8 | 10 | 4 |
| Legal status | 2 | 2 | 3 (IUCN Least Concern via GBIF, US FDA 21 CFR 184.1408, EMA herbal monograph) |

## Almond against the owner's answers on the 7 Dec run (E15)

1. **Floras (E15.1):** the description now has habit, leaves, flowers, fruit, seed, distribution and part used. Leaves,
   flowers, fruit and distribution cite Hooker's *Flora of British India* Vol. II p. 313 (*P. amygdalus*). Flowers,
   fruit and distribution also cite the UPI for flowering and fruiting months and Indian cultivation. Only the stem is
   a `searched` line: neither Hooker nor the UPI describes it.
2. **"Not stated" (E15.2):** written once, on the advice for tree nut allergy (precautions), after the validator read
   the source. Anaphylaxis and tree nut allergy keep an empty severity: their sources give rates of severe reactions,
   which is a severity statement, so the cell is not "Not stated".
3. **"UPI" and "LDL" (E15.3):** kept ("7-11 kernels (UPI)", "LDL cholesterol lowering").
4. **Preclinical findings (E15.4):** the two inferred interactions from the 7 Dec run ("Acetylcholinesterase
   inhibitors", "Anticholinergic drugs") are gone. PMC2937319 is now the finding "Reduced brain acetylcholinesterase
   activity", almond paste, Wistar rats. Three more findings: almond oil on mouse wounds, almond skin extract in rat
   paw inflammation and in U937 cells. No drug interaction row: the `searched` line says no source states one.
5. **Material and regulatory scope (E15.5):** the US FDA GRAS row (21 CFR 182.20) stays, noted "Applies to bitter
   almond essential oil (free from prussic acid) ... not to the sweet almond kernel", with no part used. The bitter
   almond cyanide-poisoning case (toxicity) is noted the same way.
6. **Formulations (E15.6):** the eight UPI formulations are all **Unclassified**, because the UPI states no main or
   minor role. Laooq-e-Badam and Raughan-e-Badam Shireen are "Named after the Drug". The other six are "Contains it
   as an ingredient". No "Minor ingredient" note. The AFI lists no formulation containing almond.

## Liquorice

- **Names:** English Liquorice root, Sweetwood, Licorice, Liquorice. Hindi "Mulethi - मुलेठी". Urdu "Mulethi - ملٹھی".
  Tamil "Athimadhuram - அதிமதுரம்". Malayalam "Irattimadhuram - ഇരട്ടിമധുരം" (one word; the ticket wrote
  ഇരട്ടി മധുരം). Sanskrit stays the Admin's.
- **Description:** from *Flora of China* Vol. 10 (habit, stem, leaves, flowers, fruit, seed, distribution) and the UPI
  (the drug, part used).
- **Interactions:** 12 rows, each stated by its source (EMA monograph, MSD/Merck Manual, MSKCC, PMC): antihypertensives,
  diuretics, cardiac glycosides, corticosteroids, stimulant laxatives, midazolam, omeprazole, warfarin, cisplatin,
  paclitaxel, estrogens, oral contraceptives.
- **Admin rows:** none to check (Drug 18 has only the two demo placeholder rows, which the import replaces).

## Points for the owner

1. **Liquorice was researched without its Ayurvedic Pharmacopoeia monograph.** The API index
   (`ai_research/library/api/index.json`) names the volumes `API-Vol-1.pdf` ... `API-Vol-5.pdf`, but the files in
   `ai_research/library/api/` are now `API-PART1-Vol-1.pdf` ... `API-PART1-Vol-5.pdf`. The researcher recorded that it
   could not read API Vol. I (Yashti, PDF pages 180-181). So Liquorice has no Ayurvedic uses, doses or lab values from
   the API, which the brief takes first. Its 10 traditional uses, its dose (3-7 g) and its 4 lab values come from the
   UPI. The 3 Dec runs (Ashoka, Manjista, Musta) did cite the API, so the files were renamed after them. Almond is not
   in the API, so it is not affected. **Proposed:** rename the five PDFs back to the index's names (or change the
   index to the new names), then research Liquorice again from scratch before it is imported.
2. **Empty Advice and Severity cells where the source does state one (Liquorice).** E15.2 allows "Not stated" only
   when the source gives none. Eight precaution and contraindication rows have an empty advice cell although their
   sources say "not recommended" or "should avoid" (e.g. hypertension, hypokalaemia, kidney disease). Six side effects
   and two interactions have an empty severity although a source calls them "serious". The researcher left these cells
   empty, and the validator only judges what is written. The public page shows them empty. Should the researcher map
   "not recommended" / "should avoid" to Avoid, as the brief's "stricter value" rule suggests, and "serious" to Severe?
3. **Fixed in the pipeline during this run:** three Almond description notes (flowers, fruit, distribution) were
   first blanked. Each joins two paragraphs from two sources (Hooker for the form, the UPI for the months and places).
   The claim text ran the paragraphs together ("campanulate.Flowering"), so the second look counted one sentence and
   skipped them. `note_text` now joins paragraphs with a space (`tools/ai/drugai/validation.py`, test in
   `test_decision_0002.py`). The second look then found each sentence supported by one of the two sources, and all
   three notes are kept. Liquorice had no note affected.

## Dry run (13 Dec 2026, both files in one folder)

```
imported (1)   Almond (Prunus dulcis)   prunus-dulcis.json
filled (1)     Yashtimadhu [Drug 18]   glycyrrhiza-glabra.json - filled: names 0, 3, 4, 5, 6 and every section;
               2 demo placeholder(s) replaced
skipped / maybe-duplicate / not-enough-evidence / invalid / failed: 0
Admin fixes: Drug 18 natural_content[0], [1]: demo placeholders (replaced by the importer)
Placeholder image No_Image.png: both (upload a real image in the Admin)
```

The dry run rolls back, so Almond's Drug id is given only at the real import. The import, on approval (a folder
holding only the approved validated files):

```
.venv\Scripts\python tools\ai\import_drugs.py <folder> --dry-run
.venv\Scripts\python tools\ai\import_drugs.py <folder>
```

Undo: `.venv\Scripts\python tools\ai\import_drugs.py --undo <batch> --drug <id>`. Liquorice's undo restores the two
demo placeholders.

**Waiting for the owner's approval before the import.** After import: check the public pages (description, notes,
pharmacology tables, preclinical findings, lab values, formulations, legal status).
