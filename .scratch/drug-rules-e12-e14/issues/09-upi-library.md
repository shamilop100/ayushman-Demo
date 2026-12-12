# 09: UPI library

**Needs from 0002:** E13.

**What to build:** the Unani Pharmacopoeia of India Part I volumes join the library, indexed like the API (one
monograph per herb, by scientific name and synonyms, page ranges), so lab values and doses come from the UPI when the
API lacks the Drug. Cited as the book with the printed page.

**Blocked by:** the owner downloading UPI Part I (all volumes) from pcimh.gov.in into the library's `upi` folder
(git-ignored)

**Status:** done (not committed: the AFI session, ticket 10, has uncommitted edits in the same files)

- [x] Index built from the PDFs; Almond (Prunus dulcis) found if the UPI has it
- [x] Researcher sees UPI monographs the same way as API ones
- [x] Tests at the library loader seam

## Comments

**7 Dec 2026, state of the downloads:**
- `upi/` holds UPI Part I **Vol. I** (237 pages, text readable) and **Vol. II** (257 pages, **scanned images, no
  text**: needs OCR, or its monographs entered by page ranges by hand). Vols III-VI are not downloaded yet.
- The owner also added **API Part I Vols II, IV and V** to `api/`; they are not in the API index yet. Index them in
  this ticket too (same builder as Vols I and III).
- Almond: no monograph found in UPI Vol. I or API Vols II, IV, V (only passing mentions). UPI Vol. II is unread
  (scanned). If Almond is in none of the books, ticket 11 uses measured values (E14.10).

**7 Dec 2026, done:**
- **Almond is in the UPI:** Vol. II, monograph 9, Badam Shireen (Seed), PDF pp. 53-54 (printed pp. 17-18). The book
  names it *Prunus amygdalus* Batsch. var. "dulces" (Syn. *Prunus communis*, *Amygdalus communis*); *Prunus dulcis* is
  added as a synonym with a note so the Drug matches. It gives lab limits (foreign matter, total ash, acid-insoluble
  ash, alcohol- and water-soluble extractives), a TLC, Unani action and uses, the dose "7-11 kernels" and important
  formulations. Ticket 11 uses these instead of measured values.
- `ai_research/library/upi/index.json` (new, same format as the API's): Vol. I parsed from text (45 monographs, number
  and name from the contents list); Vol. II is a scan, so its 50 monographs are entered by hand (`by_hand`) from the
  page images (printed page = PDF page - 36). Overrides fix misprinted names (e.g. "Calotropis pocera") and Sumbul-ut-Teeb,
  which prints no botanical name (set to *Nardostachys jatamansi*, from its names Jatamansi / Indian Spikenard).
- API Vols. II, IV and V indexed (78, 68 and 92 monographs, all the contents list); the builder now also reads the
  openings "consist of", "is a resin obtained from", "galls found on", hyphenated epithets and lower-case "syn.".
  Vols. I and III are unchanged except 14 synonyms the books print with "syn.". 8 misprints get overrides
  (e.g. "Acarus calamus" -> *Acorus calamus*, "Asparagus recemosus" -> *Asparagus racemosus*).
- `library.load()` of the default library adds the UPI after the API (API first); `--library <other index>` loads that
  index alone. Brief, researcher agent and README updated. Tests: `tests/ai/py/test_upi_library.py`.
- Owner's answers to tickets 06 and 07 recorded there; "Varnya" and the Unani terms of Badam Shireen
  (Muqawwi-e-Dimagh, Muqawwi-e-Bah, Mulaiyin, Zof-e-Dimagh, Zof-e-Bah, Sual) added to `ayush_terms`; the Manjista
  example moves "Varnya" from the cell to the note.
- `test_import_drugs.py` has 4 failures from the demo database's state (the demo Manjista has lost its placeholders;
  test Drug 2158 is left from an earlier batch), not from this ticket.
