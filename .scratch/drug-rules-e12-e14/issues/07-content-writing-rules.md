# 07: Writing rules for content

**Needs from 0002:** E14.1, E14.3, E14.4, E14.8, E14.13.

**What to build:** the researcher writes a whole-plant description, always a Medical uses general note when there are
medical uses, AYUSH terms only in notes, no invented categories, and never "Not retrieved" rows. The gate enforces
each.

**Blocked by:** None (can start immediately)

**Status:** done, points for the owner below

- [x] Brief updated; gate checks each description element is present or searched
- [x] Gate fails an empty Medical uses note when the table has rows
- [x] Gate flags AYUSH terms in Medical uses and Dosage forms cells (term list the owner can extend)
- [x] Gate rejects "Not retrieved" / "left empty" rows
- [x] Tests at the gate seam

## Comments

**7 Dec 2026, implementation.** Gate: `research.unexplained_targets` asks each description element (searched name
`description.<element>`; headings in `research.DESCRIPTION_ELEMENTS`, short forms accepted);
`research.medical_uses_note_problems` (the admin's medical uses and note count for an existing Drug);
`wording.ayush_term_problems`, `invented_category_problems`, `not_retrieved_problems` from the new `ayush_terms`,
`invented_categories` and `not_retrieved` lists in `ai_research/wording.json`. Validation adds a searched line for a
description element whose note it removed.

For the owner:
- E14.4 replaces D8's "Classical term: <term>" label-only rule: AYUSH terms (doshas included) now pass anywhere in
  Medical uses notes, the general notes and Dosage form notes. The doshas stay refused in every other section.
- E14.1 and E14.3 also apply to validated files: if the validator blanks the general note, the file fails the gate
  and needs a rerun (the spec says the gate fails when it is empty).
- The seed lists (AYUSH terms, invented-category wording) are a first cut; "Varnya" (in Manjista's admin row) is not
  on it.

**7 Dec 2026, owner's answer:** AYUSH terms allowed in the notes and refused in every other section: OK. Add terms to
the list whenever one is missing. Added "Varnya" and the Unani terms of UPI Badam Shireen (ticket 09).
