# 12: `--replace <drug_id>`: a rerun keeps the Drug's id

**Needs from 0002:** none (import mechanics only). Review of 2026-12-12, finding R2 / decision D8.

**What to build:** re-importing a re-researched Drug meant `--undo <batch> --drug <id>`, then a fresh import, and a
Drug the AI had made came back under a new id, so its public URL changed. `import_drugs.py <folder> --replace
<drug_id>` does both in one transaction and keeps the id.

**Blocked by:** none

**Status:** done

- [x] Only the folder's file for that Drug is imported; other files are left out, an invalid one too when its
  scientific name names another Drug (`ai_research/out/validated` still holds 6 files in an older format)
- [x] Every AI import, fill or repair of the Drug not yet undone is undone for it first, with `--undo`'s refusals
  (an admin row hanging off what it wrote blocks it, and nothing changes)
- [x] A Drug an import made is written again under its own id, keeping what an admin set on its row (`icon_Image`,
  `image_tag`, `demo_hidden`); a filled Drug is filled again
- [x] A rerun that writes nothing is rolled back whole and exits 1: the old import stays
- [x] `--dry-run` changes nothing, AUTO_INCREMENT counters included
- [x] Refused: a Drug with no AI import, no folder, a folder with no file for the Drug (no empty batch left behind)
- [x] Tests: `test_replace_imported_drug`, `test_replace_filled_drug`, `test_replace_refusals` in
  `tests/ai/py/test_import_drugs.py`; README updated

## Comments

12 Dec 2026 (Claude Code): undoing the replace batch removes what it wrote, as any undo does; the replaced version
does not come back (re-import its file for that). Ticket 11's Almond import can now be
`import_drugs.py <folder> --replace 1182` instead of `--undo 1346 --drug 1182` then import.
