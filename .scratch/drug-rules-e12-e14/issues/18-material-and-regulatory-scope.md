# 18: Material and regulatory scope checks

**Needs from 0002:** E15.5 (and E7, E12).

**What to build:** the researcher and the validator check every claim against its source on five points: exact plant
species; plant part (kernel, leaf, bark ...); material type (sweet almond, bitter almond); preparation (oil, extract,
powder ...); intended use and regulatory scope. A row whose source covers another part, material or preparation may
stay as context, its note naming what the source covers, and is never presented as evidence for the Drug's own part.

Found in the Almond rerun: the US FDA GRAS row (21 CFR 182.20) is for bitter almond essential oil. It stays, noted
"Applies to bitter almond essential oil (free from prussic acid), not to the sweet almond kernel."

**Blocked by:** None (can start immediately)

**Status:** done

- [x] Research brief: the five checks, with the bitter-almond-oil example
- [x] Validator brief: a verdict names a mismatch on any of the five; a mismatch is unsupported unless the row's note
  states the scope
- [x] Gate: a legal-status row whose source's material differs from the Drug's part needs a scope note (if it can be
  checked from the file; otherwise say so in Comments)
- [x] Tests at the seams that change

## Comments

13 Dec 2026 (Claude Code): done, as instructions only; no code changed. The research brief has a writing rule
"Material and regulatory scope (E15.5)": the five checks (species, part, material type, preparation, intended use or
regulatory scope), a context row whose note says what the source covers and whose `part`/`parts_used` cell names the
source's part or stays empty, and the bitter-almond-oil example (US FDA GRAS row, `parts_used` empty, the note
"Applies to bitter almond essential oil (free from prussic acid), not to the sweet almond kernel."). The US FDA GRAS
bullet under `legal_status` and the "Before you finish" list point to it. The validator brief has the same five checks:
a mismatch is `unsupported` with `reason` naming the point; a row whose note states the scope is judged on what the
source does state, and a cell that still presents the source as evidence for the Drug's own part goes in
`unsupported_fields` (or makes the verdict `unsupported` when it is core). Its eCFR bullet now asks for the product's
material and preparation too.

Gate: not built, because it cannot be checked reliably from the Drug file. What a source covers is only in prose (the
status cell and the note), never in a field: the Almond GRAS row has `parts_used` empty, and "bitter" vs "sweet" or
"essential oil" vs "kernel" appear only as words. The one structured field, a legal-status row's `parts_used`, would
catch only a row naming another part, and conservation statuses (IUCN, CITES, CAMP) carry "Whole plant" for a Drug
whose parts are Root or Seed, so it would need a special case. A keyword check ("bitter", "oil", "extract") would be a
heuristic. The check is the researcher's and the validator's, who read the source. If the owner wants the gate to
check it, the schema would need a field for what the source covers (e.g. a `scope` on legal-status rows), which is a
decision for the record. Tests: none, since only the briefs changed and they have no test seam.

For the owner: the Almond validated file's GRAS row has the authority "US Food and Drug Administration, 21 CFR
182.20", which the gate now refuses under E14.12 ("US", ticket 16); the Almond rerun (ticket 11) will write it in full.
