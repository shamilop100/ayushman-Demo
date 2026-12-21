# Decision record 0003, section by section

One file per section of the owner's context document, written by that section's chat. The file is named after the
section's Drug JSON key, as in `tools/ai/drugai/sections.py`: `description.md`, `parts_used.md`, `natural_content.md`,
`medical_uses.md`, `pharmacokinetics.md` and so on.

The general rules, sections 1, 4 and 5, and the list of older rules replaced are in `../0003-context.md`.

Each file holds:

- the section's rules;
- the older rules it replaces (from 0001, 0002 or the brief);
- its word limits, also registered in `ai_research/wording.json` `word_limits`.

A section file wins over `ai_research/briefs/research.md` for its section. The section rerun gives the file to the
researcher (`ai_research/README.md`, "Section rerun").
