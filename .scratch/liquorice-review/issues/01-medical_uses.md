# 01: Medical uses (§9 of the owner's context) for the Yashtimadhu review

**Needs from:** `ai_research/decisions/context.docx` ("Rules" and §9; no pictures), decision record 0003
(`ai_research/decisions/0003-context.md`), and what ticket 00 left open (the "RCT · " reference prefix, Reliability →
Evidence Level).

**Branch:** `liq-medical_uses` (from `drug-rules-liquorice`)

**Status:** done on `liq-medical_uses`; rerun dry-run ready to import (nothing imported)

Rules: `ai_research/decisions/0003-context/medical_uses.md` (M1-M8, the older rules replaced, no word limits).

## What to build

1. **Evidence Level** (new column `drug___medical_uses.evidence_level`, JSON `evidence_level`): "Classical" on a
   Classical row, "(RCT, Level 1b)" on a Pharmacological row (a human study type with its OCEBM level). Guarded ALTER
   TABLE in `db/ai_import.sql`, the same in `db/schema.sql`. Admin rows keep it empty; the page then shows their
   Reliability.
2. **SOM-Reference:** the "RCT · " / "Classical · Ayurveda · " prefix goes. A Classical row's first source label is
   "<SOM> · <short reference>" (Ayu, Siddha, Homeo, Unani, So-Ri); a Pharmacological row's is the short reference
   alone.
3. **Classical terms in column 3:** "Kasa-Cough", one row per system; checked for the hyphen form.
4. **Type** labels as the docx: Therapeutic action, In diseases, In signs & symptoms.
5. **Checker** (`research.medical_use_problems` in place of `medical_use_reference_problems`), **validator**
   (evidence_level is core; the row goes when its first source does), **importer** (writes evidence_level; a database
   without the column: the dry run says so, the import refuses), **export**, **schema**.
6. **Briefs:** research brief (`medical_uses`) and validator brief.
7. **Public page and search page:** the docx's 11 headings; the reference as a short label (25 characters, "…"), the
   whole on hover, linked in a new tab; Evidence Level (falls back to Reliability).
8. **Admin form:** Evidence Level field (add and edit), SOM-Reference label, Type labels; the section list's headings.

## Rules for this ticket

- Keep each file's line endings. Edit only Medical uses' parts of the shared files.
- Do not run `setup.ps1`, `migrate.py` or a test that uses the database; do not re-export `demo_drugs_state.json`;
  import nothing.
- Build test-first. Commit on `liq-medical_uses`.
- Then `/rerun-section glycyrrhiza-glabra medical_uses <this worktree>` (writes to the main demo folder, imports nothing).

## Checklist

- [x] Questions to the owner (one round)
- [x] `0003-context/medical_uses.md` and this ticket
- [x] Checker, validator, importer, export, schema, database
- [x] Research brief and validator brief
- [x] Public page, search page, Admin form
- [x] Non-database tests green (318 passed; the database tests were not run)
- [x] Commit
- [x] Section rerun of Liquorice (dry run only)

## Comments

**21 Dec 2026, owner's answers** (recorded in `medical_uses.md`):

1. Admin rows' Evidence Level falls back to their Reliability on the page; the Admin form gets an Evidence Level field
   and keeps the Reliability picker.
2. One Classical row per system; column 3 "<classical term>-<English>", checked; no term in the source, no row.
3. SOM-Reference "<SOM> · <short reference>" ("Ayu · Ayurvedic Pharmacopoeia of India, Part I, Vol. I, p. 169").
4. The page shows the label cut at 25 characters with "…", the whole on hover, linked in a new tab.

Noted: the Type column (Therapeutic action / In disease / In signs & symptoms) already existed in the database, the
Admin form ("Type 2") and the page; only its labels change.

**21 Dec 2026, section rerun** (`/rerun-section glycyrrhiza-glabra medical_uses <this worktree>`):

- Researched 24 rows: 9 Ayurveda (Ayurvedic Pharmacopoeia of India, "Kasa-Cough" ...), 11 Unani (Unani
  Pharmacopoeia of India, "Sual-Cough" ...), 4 Pharmacological "(RCT, Level 1b)", and 1 general note. Gate passed.
- Validation: 52 claims, 49 kept. The 3 blanked are outside the section (the drug block, 2 parts_used rows) and are
  not merged. All 24 rows and the note were kept. One source was dropped: NCCIH, the second source of "Postoperative
  sore throat", which stands on its trial.
- Merged into `ai_research/out/validated/glycyrrhiza-glabra.json`. The earlier section is
  `out/sections/glycyrrhiza-glabra/medical_uses.previous-20261221-162129.json`. Checked whole-file: no problems
  listed in other sections.
- Dry run (Drug 18): replaces 70 AI rows of batch 81 (drug___medical_uses 19, notes 20, efficency_set_map 19,
  ai_note_source 12) and says the database has no `evidence_level` column yet. A real import refuses until
  `tools\ai\migrate.py` has run.
- Workflow problem: from a worktree, the researcher and validator agents may not write into the main folder's
  `ai_research/out`. The first run stopped at the gate ("not readable JSON": the file was in the worktree). The
  rerun went through after a run-only edit of the script: agents write under the worktree and a command copies the
  file across. `.claude/workflows/rerun-section.js` itself is unchanged and needs the same fix.
