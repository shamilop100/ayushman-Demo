# 13: the NOTES pop-up names a note's sources

**Needs from 0002:** none (display and storage only). Review of 2026-12-12, finding R1; owner's choice of 13 Dec 2026.

**What to build:** a doctor who opened a note on a Drug page usually saw no source. The importer put a note's first
source only in `notes.link` / `link_word`, which the pop-up never showed, and its further sources in the note text as a
"References:" line. The main page stays as it is (the PD/PV tables keep their Evidence column). The pop-up ends with a
small footer, only when the note has a valid source: `Source: ...` for one, a collapsed `Sources (N)` list for more.

**Blocked by:** none

**Status:** done

- [x] `note_sources()` (`web/legacy/notes.py`): the link / link_word first, then the further sources; a url counts when
  it is a web address, a label when it is not blank or a placeholder (`-`, `#`, `n/a` ...); duplicates and a url the
  note text already links to are left out
- [x] The pop-up (`legacy/_note_sources.html`, included by `modal_notes_view.html`) shows the footer on User and Admin
  pages, escaped; Admin-entered notes with a valid link get it too (display only, no row changed)
- [x] New table `ai_note_source` (`db/ai_import.sql`, applied by `tools/ai/migrate.py`): a note's further sources,
  position 2, 3 ...; the importer writes them instead of the References line and records them in `ai_import_row`, so
  undo, `--replace` and the dry run cover them
- [x] `export.py` / `demo_read.py` read them back as the note's sources
- [x] Tests: `tests/web/test_note_sources.py`; `test_import_one_and_undo` and `test_section_rules` in
  `tests/ai/py/test_import_drugs.py`; README updated

## Comments

13 Dec 2026 (Claude Code): the notes of the 6 Drugs imported before this are not changed. Their first source now shows
in the footer, and their "References:" line stays in the text until each Drug is rerun with `--replace` (Almond:
ticket 11). Splitting that line back into sources is not reliable (book labels contain commas).
