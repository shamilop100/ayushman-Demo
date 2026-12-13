# 15: "Not stated" only after the validator read the source

**Needs from 0002:** E15.2 (and E14.6, E5).

**What to build:** an empty Severity or Advice cell becomes "Not stated" when the validator opened the row's source,
read it, and the source gives no severity or advice. An unreachable source never produces "Not stated". Advice gets
"Not stated" as a fourth fixed value. Found in the Almond rerun: Anaphylaxis (Severity) and Almond allergy (Advice)
were left blank.

**Blocked by:** None (can start immediately)

**Status:** ready-for-agent

- [ ] Advice values: Avoid, Caution, Monitor, Not stated (schema, gate, Admin select, public page)
- [ ] `apply_validation.py`: a blank Severity / Advice on a row whose source verdict is `supported` becomes
  "Not stated"; with `unreachable`, the row follows E5 unchanged
- [ ] Validator brief: the verdict says whether the source states a severity / advice
- [ ] Tests at the apply and gate seams
