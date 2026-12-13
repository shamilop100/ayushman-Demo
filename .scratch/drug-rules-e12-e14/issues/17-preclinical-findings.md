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

**Status:** ready-for-agent

- [ ] Storage (nullable columns, as ticket 04), Admin form, public page, `demo_read.py` / `export.py`
- [ ] Schema: `preclinical_findings`; research brief: an interaction needs a source that states it, a mechanism from
  an animal or laboratory study goes here, written as the finding
- [ ] Validator brief: a drug-interaction row whose source does not state the interaction is unsupported
- [ ] Gate and importer tests; public page test (Django test client)
