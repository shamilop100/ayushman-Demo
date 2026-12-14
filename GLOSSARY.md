# AYUSHMAN

A reference site on medicinal herbs (Drugs). Its content is researched and validated by an AI research pipeline,
then imported into the site.

## Language

### Research pipeline

**Drug**:
One medicinal herb, identified by its common and scientific name. Its slug is the scientific name in lower case
with hyphens (`prunus-dulcis`). It can be researched before it exists on the site.
_Avoid_: herb, plant, medicine

**Research run**:
One automated `/research-drugs` run over a list of Drugs: it researches, gates, validates and applies them.
_Avoid_: batch (that is an import batch), session, job

**Step**:
One labelled piece of work inside a Research run for one Drug, such as research, gate, fix, validate,
revalidate, second look, or a Python check helper. The run-wide "plan" is not a Step of any Drug.
_Avoid_: task, stage, phase (a phase groups Steps)

**Research cost**:
The Claude usage of all Steps of one Drug, summed over all its Research runs, repeats included: tokens, web
searches and fetches, and a rupee estimate at API prices. Work done by hand outside a Research run is not part of it.
_Avoid_: price (a Drug's market price is a different thing), bill, spend
