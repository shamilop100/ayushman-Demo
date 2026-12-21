# Decision record 0003, section 6: Description (`description`)

**Decided by:** the owner's context document (§6, "Description") and the owner's answer of 22 Dec 2026 (below). This file
wins over `ai_research/briefs/research.md` for the Description. The general rules of `../0003-context.md` apply too (no
AYUSH terms, no vague terms, "Glycyrrhizin (GZ)", evidence labels, short references).

## The section

The document: "General introduction, habitat and distribution, height, color, flowering and fruiting season, and other
identifying features. Don't discuss part used here. Make it under 400 words."

The Description is **one text block**, not a list of element notes (owner's answer 1). In the Drug JSON it stays the
`description` notes list, now with exactly one note:

| Part of the note | Drug JSON | Database |
|---|---|---|
| Heading | `heading`: `Description` | `notes.heading` (context SINGLE DRUG NOTES) |
| The text | `html`: the whole description, under 400 words | `notes.notes` |
| Its sources | `sources` (at least one; each claim in the text is in a cited source) | `notes.link` and `ai_note_source` |

The public page shows the one paragraph under "Description"; Admin notes of an existing Drug keep showing as they are.

## Rules

| # | Rule | Checker (`tools/ai/drugai/description_parts.py`) |
|---|---|---|
| D1 | **One block.** The `description` has one note, headed "Description", with text and its own source. | A second note, or a note headed otherwise, fails. |
| D2 | **Under 400 words**, the whole section. | `word_limits` (below); the checker fails over it. |
| D3 | **No part used.** The part used is described in the Part used table (§7), not here. | A note headed "Part used" fails; text that says "part used" / "parts used" fails. The validator judges the rest (a sentence that tells which part is medicinal is `unsupported`, "part used"). |
| D4 | **What it covers**: general introduction, habitat and distribution, height, colour, flowering and fruiting season, and other identifying features, from the floras of the library or pharmacopoeia sources (the research brief, "The floras", unchanged). | Brief and validator. |
| D5 | **Empty.** No source describes the plant: one `searched` line named `description`. | As any empty section (`unexplained_targets`). |

Kept: no editorial categories (E14.8), no "Not retrieved" rows (E14.13), no row cited as another row's evidence, no EDA,
nothing invented.

## Older rules replaced

| Old rule | Replaced by |
|---|---|
| E14.1: one note per element (Habit and size, Stem or bark, Leaves, Flowers, Fruit, Seed, Distribution and cultivation, Part used), each with its own source and heading; a `searched` line `description.<element>` for an element no source describes | D1, D5: one block; no per-element notes or `searched` lines (an older file that has them still validates, they are not asked for) |
| E14.1: under 400 words *per element* was not set | D2: 400 words for the whole Description |
| E14.1 "Part used" element of the description | D3: no part used in the Description |

## Word limits

| Where | Limit | `wording.json` `word_limits` |
|---|---|---|
| The whole Description | 400 words | `"where": "description\\[\\d+\\]\\.html", "max": 400, "per": "all"` |

## Owner's answers (22 Dec 2026)

1. **Shape:** one text block under 400 words (not the element notes of E14.1).
