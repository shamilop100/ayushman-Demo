# Spec: Research cost per Drug

Status: ready-for-agent

Agreed in the owner's grilling session of 2026-12-14. Terms as in `GLOSSARY.md` (Drug, Research run, Step,
Research cost).

## Problem Statement

The owner researches Drugs with the automated `/research-drugs` pipeline (researcher on Opus, validator on Sonnet).
The Claude usage limit drains fast, but there is no way to see how much one Drug cost to research and validate,
which Steps cost the most, or whether a change (e.g. the researcher on Sonnet instead of Opus) makes a Drug cheaper.
Claude Code keeps the numbers in its transcripts, but deletes them after 30 days and shows them nowhere per Drug.

## Solution

A report command in the AI pipeline reads Claude Code's workflow transcripts, finds every Step of every Drug in
each Research run, and adds up its tokens, web searches and fetches, and a rupee estimate at API prices. It prints
a table (a total per Drug, then one line per Step) and keeps the lines in a CSV that is committed to git, so they
outlive the transcripts. `/research-drugs` runs it as its last step, so every future Research run is recorded
automatically. The first report covers Almond and Liquorice from their existing Research runs. The website, the
database and the running demo are not touched.

## User Stories

1. As the owner, I want to see the total Research cost of each Drug, so that I know what one Drug costs to research.
2. As the owner, I want the Research cost in rupees, so that I can understand it without converting from dollars.
3. As the owner, I want the rupee figure labelled as an estimate at API prices without GST, so that I don't mistake it for a bill (I am on a subscription).
4. As the owner, I want to see tokens too (input, cache write, cache read, output), so that I can compare Drugs against my usage limit, which counts tokens, not rupees.
5. As the owner, I want web searches and web fetches counted per Step, so that I can see how much of the work is reading sources.
6. As the owner, I want one line per Step (date, Research run, Step, agent type, model, tokens, searches, fetches, rupees), so that I can see which Step is the most expensive.
7. As the owner, I want repeated Steps (a fix after a failed gate, a revalidate, a second look) counted, each on its own line, so that the total is what the Drug really cost.
8. As the owner, I want a Drug researched in more than one Research run to add up on one Drug total, so that a re-research is visible in its cost.
9. As the owner, I want each Drug identified by its slug, with its common name and site Drug id once imported (Almond, Drug 155; Liquorice, Drug 18), so that I recognise it.
10. As the owner, I want each reply of Claude counted once, so that the token totals are the true usage, not inflated by Claude Code writing one reply on several transcript lines.
11. As the owner, I want the run-wide "plan" Step left out of every Drug, so that a Drug's cost is only work done for that Drug.
12. As the owner, I want work done by hand outside a Research run left out, so that the figure measures the automated pipeline.
13. As the owner, I want `/research-drugs` to record the cost of its run as its last step, so that I never have to remember to run the report.
14. As the owner, I want the recorded lines kept in a CSV in git, so that they survive Claude Code deleting transcripts after 30 days.
15. As the owner, I want to run the report myself at any time, so that I can see the costs without starting a Research run.
16. As the owner, I want running the report twice to add nothing new, so that the CSV never double-counts a Research run.
17. As the owner, I want the prices and the rupee rate in one file I edit by hand, with the date they were checked, so that I can update them when Anthropic's prices or the exchange rate change.
18. As the owner, I want a Step with a model that has no price in the price file to be reported clearly (tokens shown, rupees missing and named), so that a new model is never silently priced at zero.
19. As the owner, I want the first report to include Almond and Liquorice from their existing Research runs, so that I have a starting point.
20. As the owner, I want Drugs researched before Almond and Liquorice left out, so that the report starts clean from the current pipeline.
21. As the owner, I want the report to use the existing Research runs as they were labelled (`<step> <slug>`, with suffixes like "(after fix)"), so that no change to the old runs is needed.
22. As the owner, I want this built on its own branch in its own folder, so that the demo running on port 8081 is never touched.
23. As a future agent, I want the report to name which Research runs it read and how many lines it added, so that I can check that a run was recorded.

## Implementation Decisions

- **Where it lives:** a new command in the AI pipeline tools (Python, alongside the other pipeline scripts), with its
  logic in the `drugai` package where that suits the existing layout. No change to the website, the database or the
  schema.
- **Input:** Claude Code's workflow transcripts for this project: per Research run, a journal listing each agent's
  label and agent id, and one transcript per agent with its usage. The agent's metadata file gives the agent type;
  the model comes from the transcript's replies. The transcripts folder defaults to this project's Claude Code
  folder and can be passed as an option (runs started from another folder, e.g. this worktree, are stored under a
  different project folder).
- **Which agents count:** only agents whose journal label is `<step> <slug>` for a Drug; the label may have a suffix
  such as "(after fix)". The Step name is the label without the slug and suffix. The "plan" agent, any other
  unlabelled agent, and subagents outside workflow runs are ignored. The cost-recording step itself is not a Step.
- **Counting:** each assistant reply is counted once, by its message id; Claude Code writes the same usage on every
  line of a reply (one per content block), and summing lines inflated a real Liquorice validate Step by ~2.3x.
  Counted per Step: input, cache write (5-minute and 1-hour kept apart where the transcript gives them, since they
  are priced differently), cache read and output tokens, web search requests and web fetch requests.
- **Prices:** a hand-edited price file in the pipeline's cost folder: per model id, USD per million tokens for
  input, cache write (5 min, 1 h), cache read and output, USD per web search; plus `inr_per_usd` and the date
  checked. Filled from Anthropic's published API prices when built (Opus, Sonnet and Haiku of the current family).
  The report shows rupees only, rounded to the paisa in the CSV and to the rupee in the table; no GST. A model
  missing from the file: tokens shown, rupees blank, and a warning naming the model.
- **Output:** a table on stdout (per Drug: common name, Drug id, total tokens, total rupees, then its Steps) and a
  CSV in the pipeline's cost folder, committed to git. One CSV row per Step per Research run, keyed by Research run
  id + agent id; rows already present are never added again (idempotent). Rupees in the CSV are computed with the
  prices at the time of recording, and the row records the rate's date.
- **Drug identity:** the slug. Common name from the Research run's Drug list line ("Almond | Prunus dulcis"); site
  Drug id looked up from the pipeline's own records of imported Drugs where available, else blank. No database read.
- **Backfill:** the first run of the report records only the Research runs of Almond (`prunus-dulcis`) and Liquorice
  (`glycyrrhiza-glabra`); earlier Drugs are excluded by a start date or an explicit slug list (implementer's choice,
  documented in the command's help).
- **Workflow:** `/research-drugs` gains a last step, after all Drugs are done, that runs the report command through
  the existing command-runner helper and prints its summary. A failure of the cost step is reported but does not
  mark any Drug as failed.
- **Isolation:** all work on branch `cost-tracking` in the separate worktree next to the demo. Nothing in this spec
  needs the database or the web server; if one is ever needed, it is a copy of the demo database and port 8082,
  never the demo's own.

## Testing Decisions

- **One seam: the report command, end to end.** Tests build a fake transcripts folder in a temporary directory
  (journals, agent transcripts, metadata files, in Claude Code's real format) and a price file, run the command as a
  subprocess, and check the CSV and the printed table. No database, no web, no Claude calls.
- What is tested: Steps matched by label, including suffixes like "(after fix)"; "plan" and unlabelled agents left
  out; each reply counted once when its usage is repeated over several lines; a Drug across two Research runs adds up
  on one total; rupees from the price file, including the cache-write split and web searches; a model missing from
  the price file gives a warning and no rupees; running twice adds no rows; common name and Drug id filled when
  known.
- Good tests check what the owner sees (CSV rows, table totals), not internal functions.
- Prior art: `tests/ai/py/test_batch_plan.py` (pipeline command run as a subprocess on files in a temporary folder).
- Not tested automatically: the new last step of `/research-drugs` (JavaScript run by Claude Code). It is checked by
  the Almond and Liquorice backfill and by the next real Research run.

## Out of Scope

- A Drug's market price (cost of the herb or its formulations).
- An Admin page, database tables or anything on the website.
- Work done by hand outside a Research run, the main chat session, and the run-wide "plan" Step.
- Drugs researched before Almond and Liquorice.
- Changing Claude Code's transcript clean-up setting.
- USD in the report, GST, and live exchange rates.
- Deploying the demo (paused; the hosting account is the partner's).

## Further Notes

- The owner is on a Claude subscription, so the rupee figure is a comparison number, e.g. for the pending test of
  the researcher on Sonnet against Opus, not a bill.
- Transcripts older than 30 days are deleted by Claude Code; the CSV is the only lasting record.
