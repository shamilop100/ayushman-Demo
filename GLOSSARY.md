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

### Evidence

**Claim**:
One statement about a Drug that must carry its own source: a name, a description note, a section row, or a note.
_Avoid_: fact, finding, statement

**Unsupported claim**:
A Claim that no source it cites supports. Whether the model invented it or misread a real source is not
distinguished: only the missing support can be observed.
_Avoid_: hallucination, bad citation, fake claim

**Omission**:
Something an available source states about a Drug, within a section being researched, that the research left out.
_Avoid_: gap, missing info

**Unverified absence**:
A statement that a search found nothing qualifying for a section, which nobody has checked.
_Avoid_: empty section, not found

**Contradiction**:
A source that states the opposite of a Claim that has kept its support.
_Avoid_: conflict, disagreement

### Sites

**Live site**:
The client's PHP AYUSHMAN site at ayushmanonline.com, with its own database. It is in use and is never changed by
work on the Demo.
_Avoid_: old site, production, the .com

**Demo**:
The Python (Django) version of the site, built and run on the owner's PC; the owner's PC holds its master database.
_Avoid_: local site, new site

**Review site**:
A copy of the Demo on ayushmanonline.in, read-only, behind the site's login, for reviewers. It is updated from the
Demo and never edited on its own.
_Avoid_: staging, deployed site, production
