# 18: Material and regulatory scope checks

**Needs from 0002:** E15.5 (and E7, E12).

**What to build:** the researcher and the validator check every claim against its source on five points: exact plant
species; plant part (kernel, leaf, bark ...); material type (sweet almond, bitter almond); preparation (oil, extract,
powder ...); intended use and regulatory scope. A row whose source covers another part, material or preparation may
stay as context, its note naming what the source covers, and is never presented as evidence for the Drug's own part.

Found in the Almond rerun: the US FDA GRAS row (21 CFR 182.20) is for bitter almond essential oil. It stays, noted
"Applies to bitter almond essential oil (free from prussic acid), not to the sweet almond kernel."

**Blocked by:** None (can start immediately)

**Status:** ready-for-agent

- [ ] Research brief: the five checks, with the bitter-almond-oil example
- [ ] Validator brief: a verdict names a mismatch on any of the five; a mismatch is unsupported unless the row's note
  states the scope
- [ ] Gate: a legal-status row whose source's material differs from the Drug's part needs a scope note (if it can be
  checked from the file; otherwise say so in Comments)
- [ ] Tests at the seams that change
