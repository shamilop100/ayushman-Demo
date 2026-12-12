# 10: AFI library by ingredient

**Needs from 0002:** E13, E14.9.

**What to build:** the Ayurvedic Formulary of India Part I joins the library, indexed by ingredient (each formulation
with the herbs in it, Sanskrit and Latin names, and pages), so the researcher gets "formulations containing this Drug"
and cites the AFI page.

**Blocked by:** the owner downloading AFI Part I from pcimh.gov.in into the library's `afi` folder (git-ignored)

**Status:** done

- [x] Index built from the PDF; formulations containing a given herb found by Sanskrit or Latin name
- [x] Researcher brief: pick main-ingredient formulations first (E14.9)
- [x] Tests at the library loader seam

## Comments

**7 Dec 2026:** `afi/` holds the AFI Part I e-book, Part A (compound formulations), 756 pages, text readable. No
Almond mention found in it.

**7 Dec 2026, implemented (not committed yet).** `tools/ai/drugai/afi_index.py` + `tools/ai/build_afi_index.py` build
`ai_research/library/afi/index.json` (444 formulations, the book's own count; 7,069 ingredient lines);
`library.load_formulary()` / `library.formulations_containing()` are the loader and lookup; `tools/ai/afi_formulations.py`
writes the researcher's file `ai_research/out/afi/<slug>.json`, which `research-drugs.js` now creates before each
research step. Tests: `tests/ai/py/test_afi_index.py`. Choices to confirm with the owner:
1. **The e-book prints no Latin names**, only Sanskrit names with a common name in brackets. Botanical names come from the
   API monograph with the same Sanskrit heading (about 60% of ingredient lines); the rest (salts, ghee, water, rare
   drugs) are found by Sanskrit name only. The index's `names` list takes hand additions ({ingredient, scientific_name,
   note}); I added none, because a Latin name needs a source. The Appendices PDF (Part II Part B) has no herb list.
2. **"Main ingredient" = the formulation is named after the herb** (Mustakariṣṭa: Mustaka). The AFI never says a role,
   so the researcher notes every other formulation "Minor ingredient; role not described" (E14.9).
3. The e-book's names keep the book's own spelling, sometimes without a diacritic (it prints "ABHAYËRIâTA", not
   Abhayāriṣṭa). Lookup ignores diacritics and treats sh/s, ch/c, w/v, ee/i, oo/u alike.
4. The book prints "4:3" for two formulations; the index keeps both. About 130 ingredient lines have no amount or hold
   two items on one line (oil and ghee formulations); they are kept as printed.
5. Almond (Prunus dulcis): no formulation, as noted above.

