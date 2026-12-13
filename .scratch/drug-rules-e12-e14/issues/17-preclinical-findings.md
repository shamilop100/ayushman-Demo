# 17: Preclinical pharmacological findings, apart from drug interactions

**Needs from 0002:** E15.4 (and E7, E14.6, E14.8).

**What to build:** a new **Preclinical pharmacological findings** table in the Pharmacodynamics section, built like
ticket 04's tables (a new heading with its own columns, editable in the Admin, shown and searchable on the public
page, hidden when empty), part of the Drug file schema as its own field (not inside `drug_interactions`), written by
the researcher, checked by the gate, imported (undoable). The drug-interactions table only takes rows whose source
states the interaction with that drug or drug class.

Proposed columns (owner to confirm): **Finding** (`sub_heading`) · **Phytochemical or preparation** · **Model**
(in vitro, animal and species, ...) · **Effect** · **Evidence** (from the row's sources) · Notes.

Found in the Almond rerun: "Acetylcholinesterase inhibitors" and "Anticholinergic drugs" were drug-interaction rows
inferred from one rat study (PMC2937319) that names neither drug class. They become preclinical findings.

**Blocked by:** None (can start immediately)

**Status:** done

- [x] Storage (nullable columns, as ticket 04), Admin form, public page, `demo_read.py` / `export.py`
- [x] Schema: `preclinical_findings`; research brief: an interaction needs a source that states it, a mechanism from
  an animal or laboratory study goes here, written as the finding
- [x] Validator brief: a drug-interaction row whose source does not state the interaction is unsupported
- [x] Gate and importer tests; public page test (Django test client)

## Comments

**13 Dec 2026 (Claude Code):** Done. Preclinical Pharmacological Findings is pharmacodynamics heading 13, built like
ticket 04's tables: columns Finding (`sub_heading`), Phytochemical or preparation (`phytochemical`), Model (new
nullable `model VARCHAR(255)`), Effect (`effect`), then Evidence (the note's link, never stored) and Notes.
`db/ai_import.sql` adds the column (applied to the shared demo database with `tools/ai/migrate.py`, existing rows keep
NULL) and `db/schema.sql` has it. The public page shows it after the other headings, searchable, hidden when empty; the
Admin add and edit forms offer the heading and a Model field (saved only for 13) and the Admin list shows the columns.
Export, importer (dry run, import, undo), gate, list_claims and validation take it through the existing E14.6 code.
Choices the owner may want to revisit:
- **Not a top-level `preclinical_findings` key.** In the Drug file a finding is a `pharmacodynamics` row with
  `index_sort` 13 and its `model` field, as stored and as the other PD tables; apart from the interactions (6), but not a
  section of its own (which would need its own path through export, state, targets and importer).
- **A research target like every fixed heading (E6.4):** an empty heading 13 needs a `searched` line
  `pharmacodynamics.13`. Research files written before (Almond) fail the gate until rerun. The brief keeps activities in
  a disease model in Experimental pharmacology and findings on how the Drug acts (enzyme, receptor ...) here.
- **Gate:** `phytochemical` and `model` required; refuses a drug class as the finding ("... inhibitors", "... drugs"),
  a human study as the model (patients, volunteers, participants; human cells in vitro pass), and D1's interaction
  label in a finding's note. Effect may be blank. The validator treats `model` as core (unsupported: the row goes).
- **D1 narrowed:** the research and validator briefs now say an interaction row needs a source that states the
  interaction with that drug or class; an interaction a source states from animal data keeps D1's label; a class
  inferred from a mechanism is unsupported. Decision record 0001 D1 still describes the inferred class (its Musta
  example); E15.4 overrides it, but the owner may want D1 annotated.
- The two Almond rows stay as written in `ai_research/out/` (the audit trail); ticket 11's rerun from scratch writes them
  as findings under the new brief (the brief's example is this study).
- Existing Admin interaction rows that rest on an inferred class are not detected or moved (E3, E14.6); no Admin row is
  at heading 13 today.

**13 Dec 2026, review (Claude Code):** Two points the checklist above does not say. The schema item reads
`preclinical_findings`, but E15.4's table is pharmacodynamics heading 13 with a `model` field: there is no top-level
`preclinical_findings` key (see the first choice above). And a drug class inferred from a mechanism on a heading-6 row
(Drug interactions) is caught by the validator, not the gate: the gate cannot see whether a source states an
interaction, so the validator brief makes such a row unsupported and the validation removes it.
