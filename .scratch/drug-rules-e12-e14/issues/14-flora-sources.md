# 14: Flora sources for the plant description

**Needs from 0002:** E15.1 (and E14.1, E14.14).

**What to build:** the description (habit, stem or bark, leaves, flowers, fruit, seed, distribution) can come from
flora sites the validator can read. eFlora (efloras.org, Flora of China included) and similar national floras join
`ai_research/sources.json`, counting for the description and the part used only, not for uses, doses or safety. The
researcher brief says it may find pages anywhere but cites only allowed sources, and every published claim is checked
by the validator.

**Blocked by:** None (can start immediately)

**Status:** ready-for-agent

- [ ] `sources.json`: efloras.org (and any other flora the owner names) with `section_only` description / parts used
- [ ] Research brief: flora sources for E14.1's elements; "discover anywhere, cite only allowed, publish only
  verified" stated once
- [ ] Spot check: the validator's fetch tool reads an eFlora page (Flora of China treatment of *Prunus dulcis* or
  *Glycyrrhiza*). If it is refused (like POWO, HTTP 403), say so in Comments and find another readable flora
- [ ] Gate test: an eFlora source counts in the description and is refused in medical uses
