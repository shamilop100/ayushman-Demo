# 06: Legal status and the new sources

**Needs from 0002:** E12, E14.14.

**What to build:** legal status gets filled from sources the validator can read: IUCN category via GBIF, CITES only
when a readable source states a listing, and FDA GRAS (eCFR), EMA/HMPC, FSSAI and D&C Schedule E(1) when an official
source states them. The allowed sources add GBIF, MSKCC "About Herbs", the MSD/Merck Manual, US eCFR and the JPHC
"Potion or Poison?" column (by DOI); Scribd, shop listings, title-only citations and the EDA stay out.

**Blocked by:** None (can start immediately)

**Status:** done (commit bbb5005), two points for the owner below

- [x] Source list, research brief and validator brief updated
- [x] Gate: no CITES "Not listed" rows; no "Not retrieved" legal-status rows (searched lines instead)
- [x] A spot check: the validator can open a GBIF species page and read the IUCN category
- [x] Tests at the gate seam

## Comments

**7 Dec 2026, implementation (commit bbb5005).**
- Spot check: the gbif.org species page returns HTTP 403 to the validator's fetch tool; the API page
  `https://api.gbif.org/v1/species/7458904/iucnRedListCategory` reads fine and states Saraca asoca as NEAR_THREATENED
  (NT). The briefs cite the API page. Ashoka's current row says "Vulnerable", from a PMC paper.
- GBIF trap: `species/match` for Prunus dulcis Mill. resolves to Prunus avium (cherry, LC), and Prunus amygdalus
  returns NOT_EVALUATED. Both briefs require checking the `scientificName` GBIF returns.
- **For the owner, 1:** IUCN "Not evaluated" is treated like CITES "Not listed": a searched line, never a row (E12
  names only CITES). Reason: GBIF's NOT_EVALUATED also means "GBIF found no match", as the almond case shows.
- **For the owner, 2:** E14.14 lists "product or shop listings" as not allowed. Shop pages still count for one thing
  only, that a dosage or food form exists (decision record 0001, D6), and never for content, dose or uses. Scribd and
  the EDA never count, not even for that. Say if shop pages should go entirely.
- MSKCC, the MSD/Merck Manual and the JPHC column count only in pharmacodynamics and pharmacovigilance
  ("interactions and safety").

**7 Dec 2026, owner's answers:**
1. IUCN "Not evaluated": keep it as a searched line only, never a row (GBIF also says "Not evaluated" when it cannot
   match the name, as with Almond).
2. Shop pages: keep them for one thing only, proving a dosage or food form exists (D6); never for content, doses or uses.
