# 14: Flora library for the plant description

**Needs from 0002:** E15.1 (and E14.1, E13).

**What to build:** the description (habit, stem or bark, leaves, flowers, fruit, seed, distribution) and the part
used can come from floras. No online flora can be read by the validator (see Comments), so the floras are a local
library like the UPI and AFI: `ai_research/library/flora/index.json` lists the volumes (PDFs git-ignored); a lookup
(`tools/ai/flora_pages.py`, like `afi_formulations.py`) writes `ai_research/out/flora/<slug>.json`, the pages that
name the Drug by its scientific name or a synonym, each with the citation to copy. A flora volume counts as a source
only in `description` and `parts_used`. The research workflow runs the lookup before the researcher; the brief says
to read those pages for E14.1's elements.

Volumes: Hooker's *Flora of British India* (7 vols, public domain, archive.org; Claude downloads them) and the
*Flora of China* volumes the owner downloads for the Drugs' families (e.g. Vol. 9 Rosaceae, Vol. 10 Fabaceae).

**Blocked by:** None (can start immediately). Flora of China: the owner's downloads (the lookup works without them).

**Status:** done

- [x] `ai_research/library/flora/` with `.gitignore` and `index.json` (volumes: id, label, file, downloaded_from,
  printed page offset, sections)
- [x] Loader and lookup (`drugai/library.py`): pages naming the Drug, its API/UPI synonyms and `--name`s; the
  citation carries the printed page in the label and the PDF page in `page`
- [x] Gate: a flora volume counts in `description` and `parts_used`, and is refused elsewhere
- [x] `research-drugs.js` runs the lookup; research brief and drug-researcher agent read the file
- [x] Tests: the lookup on page text (no PDF needed), the gate
- [x] Spot check on the real volumes: Almond (*Prunus amygdalus* / *Amygdalus communis*, FBI Vol. 2, p. 313)

## Comments

13 Dec 2026 (Claude Code): spot check of online floras with the fetch tool the validator uses: efloras.org (Flora of
China) 403; POWO pages and its API 403; flora.org.il 403; Jepson eFlora (herbariadb.berkeley.edu) a bot-check page;
iPlant (iplant.cn) and Tropicos load their text by script; floraiberica.es a broken response; BHL 403. archive.org
serves Hooker's Flora of British India as PDF with a text layer. FBI covers almond (Vol. 2, p. 313, as *Prunus
amygdalus*, short entry) but not liquorice. Owner's choice: both FBI and Flora of China, as a local library.

13 Dec 2026 (Claude Code), implementation: `library.load_flora()`, `flora_pages()`, `flora_missing()`
(`tools/ai/drugai/library.py`); `tools/ai/flora_pages.py` writes `ai_research/out/flora/<slug>.json` (names: the
scientific name, then the API/UPI monograph synonyms and `--name`s). A name is found written out or, Hooker's way, with
the genus abbreviated ("P. PERSICA") on a page naming the genus. A volume whose PDF is not here is skipped and listed
in `missing`. The page-text cache is written whole then renamed (Drugs run in parallel). `clean.py`: a library volume
with `sections` counts only there; a flora cited elsewhere (a use, a name) is refused with "a flora volume: counts
only in description, parts_used". Briefs: research ("The floras"), validator (a flora source has no monograph pages).
Tests: `tests/ai/py/test_flora_library.py`. Printed-page offsets from archive.org's page-number maps (one per
volume: -14, -12, -8, -6, -8, -8, -12).

13 Dec 2026 (Claude Code), spot check on the real volumes: FBI Vol. II has 808 PDF pages (as archive.org's map);
Almond is found on PDF page 325 = printed page 313 (by its synonym *Amygdalus communis*; the heading reads
"P. AMTGDALTJS" in the OCR). A second hit, printed page 315, is Hooker's *Prunus communis*, the plum: the UPI gives
*Prunus communis* as an almond synonym, Hooker uses it for another species. The brief tells the researcher to use a
page only when it carries the Drug's own treatment, and the validator checks the species. Reading a volume's text
layer takes about 4 minutes once (then cached); the caches of the 7 volumes are being built.
