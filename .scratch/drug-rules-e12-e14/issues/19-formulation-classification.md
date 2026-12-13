# 19: Main, Minor or Unclassified formulations

**Needs from 0002:** E15.6 (replaces E14.9's "main = named after the Drug"; E3 for Admin rows).

**What to build:** each formulation carries a **classification** (Main, Minor, Unclassified) and, separately, its
**relationship** to the Drug (named after it, or contains it as an ingredient). Main or Minor only when an
authoritative source states it, with that source stored; otherwise Unclassified. Never from the name or popularity.
No formulation is dropped for an unknown classification. Order on the page: Main, Unclassified, Minor; limit 8 per
system. The AFI index's `main: true` becomes "named after" only.

Today the research brief (AFI section) and the importer call a formulation named after the Drug "main" and note the
others "Minor ingredient; role not described". Both change.

**Blocked by:** None (can start immediately)

**Status:** ready-for-agent

- [ ] Storage: two nullable columns on the formulations table (classification, relationship), Admin form, public page
- [ ] Schema, research brief (AFI section), validator brief, gate (a Main / Minor without a stating source fails)
- [ ] Repair of AI-imported formulations of the Drugs already imported: Unclassified + relationship, recorded so undo
  restores them; Admin rows untouched, listed on the Admin fixes report (E3)
- [ ] Tests: gate, importer (import, repair, undo), public page order
