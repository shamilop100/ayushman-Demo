# Domain Docs

How the engineering skills should consume this repo's domain documentation when exploring the codebase.

## Before exploring, read these

- **`GLOSSARY.md`** at the repo root, if it exists (none yet; `/domain-modeling` creates it when terms get resolved).
- **`ai_research/decisions/`**: this project's decision records (ADRs), e.g. `0001-...` and
  `0002-reference-comparison.md`. Read the ones that touch the area you're about to work in. They **override** the
  research brief, the spec and earlier tickets where they conflict. There is no `docs/adr/`; new decisions go into
  this folder, and the owner prefers editing an existing record over starting a new one.

If a file doesn't exist, **proceed silently**. Don't flag its absence; don't suggest creating it upfront.

## Layout

Single-context repo:

```
/
├── GLOSSARY.md              (not yet created)
├── ai_research/decisions/   ← decision records (ADRs)
├── tools/ai/                ← AI Drug research pipeline (Python, package drugai)
└── web/                     ← Django port of the PHP site
```

## Use the glossary's vocabulary

When your output names a domain concept (in an issue title, a refactor proposal, a hypothesis, a test name), use the
term as defined in `GLOSSARY.md`. Don't drift to synonyms the glossary explicitly avoids.

## Flag decision-record conflicts

If your output contradicts a decision record, surface it explicitly rather than silently overriding:

> _Contradicts 0002 E2 (admin rows: additions only), but worth reopening because…_
