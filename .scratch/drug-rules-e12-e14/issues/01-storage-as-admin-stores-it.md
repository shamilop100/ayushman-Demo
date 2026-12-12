# 01: Lab values and system of medicine stored as the Admin stores them

**Needs from 0002:** E1, "Storage as the Admin stores it (added 7 Dec 2026)".

**What to build:** every lab value the importer writes shows on the public Drug page, and formulations show their real
system of medicine. The importer sets lab `index_sort` from the test type and stores `system_of_medicine` as the
Admin's code. The six Drugs already imported (Musta, Almond, Ashoka, Manjista, Amalaki, Nirgundi) are repaired in
place, each change recorded so undo restores it. Admin rows are not touched.

**Blocked by:** None (can start immediately)

**Status:** done

- [x] Importing a Drug with several lab values of one type shows all of them on the public page
- [x] A Unani or Siddha formulation is stored as its code and shows as Unani or Siddha
- [x] A repair run fixes the AI rows of the six Drugs; a dry run lists the changes first
- [x] Undo of the repair restores the old values; Admin rows are never changed
- [x] Tests at the importer seam (demo database: dry run, import, undo)

## Comments

**7 Dec 2026, Claude (commit 0ff4098):** Done. The importer stores lab `index_sort` from the type and
`system_of_medicine` as the Admin's code. The export maps codes back to names. An unknown system name makes the
Drug invalid. `import_drugs.py --repair [--drug <id>] [--dry-run]` repairs the AI rows as one undoable batch
(outcome `repaired`, migration run). The repair has **not been run on the demo database yet**: the dry run lists
Manjista, Ashoka and Musta. Amalaki, Nirgundi and Almond have no lab or formulation rows. Run
`.venv\Scripts\python tools\ai\import_drugs.py --repair` when ready.
The public page sorts formulations by code (Ayurveda, Homeopathy, Siddha, Unani), not in the brief's order
(Ayurveda, Siddha, Unani, Homeopathy).
