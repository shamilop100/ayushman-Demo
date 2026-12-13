# 16: Accepted abbreviations "UPI" and "LDL"

**Needs from 0002:** E15.3 (and E14.12).

**What to build:** "UPI" and "LDL" may stay in table cells ("7-11 kernels (UPI)", "LDL cholesterol lowering").
They go in `abbreviations_allowed` in `ai_research/wording.json`, which the owner extends. The gate's abbreviation
check, today on the pharmacology tables only, covers every table cell as E14.12 says, minus the accepted list.

**Blocked by:** None (can start immediately)

**Status:** ready-for-agent

- [ ] `wording.json`: `abbreviations_allowed` holds "UPI", "LDL"
- [ ] Gate: abbreviation check on every table cell (medical uses, dosage forms, lab values ... ), accepted ones pass
- [ ] Research brief: names the list
- [ ] Gate tests: "LDL cholesterol lowering" passes, an unlisted abbreviation in a medical-uses cell fails
