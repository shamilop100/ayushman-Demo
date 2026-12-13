# 15: "Not stated" only after the validator read the source

**Needs from 0002:** E15.2 (and E14.6, E5).

**What to build:** an empty Severity or Advice cell becomes "Not stated" when the validator opened the row's source,
read it, and the source gives no severity or advice. An unreachable source never produces "Not stated". Advice gets
"Not stated" as a fourth fixed value. Found in the Almond rerun: Anaphylaxis (Severity) and Almond allergy (Advice)
were left blank.

**Blocked by:** None (can start immediately)

**Status:** done

- [x] Advice values: Avoid, Caution, Monitor, Not stated (schema, gate, Admin select, public page)
- [x] `apply_validation.py`: a blank Severity / Advice on a row whose source verdict is `supported` becomes
  "Not stated"; with `unreachable`, the row follows E5 unchanged
- [x] Validator brief: the verdict says whether the source states a severity / advice
- [x] Tests at the apply and gate seams

## Comments

13 Dec 2026 (Claude Code): done. Advice takes "Not stated" (`ADVICE` in `tools/ai/drugai/export.py`, used by the gate
and the Admin fixes report; `web/drugs/save/pharmacology.py`; the Admin add and edit forms; the public page shows the
stored value). `list_claims.py` gives a table row's claim `not_stated_columns` (its Severity and Advice columns, PD
interactions and PV tables); the validator answers with `"not_stated": [...]` on a `supported` or `partly_supported`
verdict, for each column the page states none for. `apply_validation.py` writes "Not stated" into an empty cell (or one
it just blanked as unsupported) only when every source still counting for the row says so; an unreachable or
unsupported source is dropped first and never contributes (E5 unchanged). The report lists the cells under the claim's
`not_stated` and in `summary.not_stated`, and the script prints them. Tests: `test_decision_0002.py` (gate, claims,
apply), `test_validation.py` (the script), `tests/web/test_drug_page_pharmacovigilance_tables.py` (public page, Admin
forms and save).

Choices for the owner:
- The research brief now asks the researcher to **leave** Severity and Advice empty when the source gives none (it used
  to write "Not stated" itself), so "Not stated" comes only from the validation. A researcher-written "Not stated" is
  still accepted by the gate and judged by the validator as before.
- With several sources on a row, all of them must state none; if one was read and its verdict does not say "not
  stated", the cell stays empty (that page may state a severity the researcher left out).
- Admin rows are not filled (E3: reported, never changed); an empty Severity / Advice on them stays on the Admin fixes
  report.
