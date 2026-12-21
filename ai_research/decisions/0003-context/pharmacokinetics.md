# Decision record 0003, section 13: Pharmacokinetics

**Drug JSON key:** `pharmacokinetics` · **Database:** `drug___pharmacokinetics` · **Source:** the owner's context
document, §13 (no picture), and the owner's answers of 21 Dec 2026.

This file wins over `ai_research/briefs/research.md` for this section. The general rules (G1-G11) are in
`../0003-context.md` and still apply.

## The table

The section is **one table**, not heading + notes. Each of the admin's ten fixed headings is the Parameter of its
rows (`index_sort`): 0 Absorption, 1 Bio Availability, 2 Distribution, 3 Plasma Protien Binding, 4 Biotransformation,
5 Effect of First Pass Metabolism, 6 Localization/Storage, 7 Excertion, 8 Drug Clearence, 9 Plasma Half Life(t 1/2).
The headings keep the admin's spelling.

| Column | Where it lives | Rule |
|---|---|---|
| Parameter | `index_sort` (the admin's fixed heading) | one of the ten; `heading` stays `""` and the importer writes the fixed text |
| Whole drug or phytochemical | `subject` (new column) | `Whole drug`, or the phytochemical in full, "Glycyrrhizin (GZ)" (G10). One name per row (G4) |
| Finding | the row's note | what the source states for that parameter and subject, under 100 words |
| Evidence | `evidence_level` (new column) | the OCEBM label, "(RCT, Level 1b)" (G6) |
| Reference | the note's source | the short form of G8 |

`subject` and `evidence_level` are the section's **search module**: a column on `drug___pharmacokinetics`, a field on
the Admin form (`pk_subject`, `pk_evidence_level`) and a column of the table on the public Drug page. Admin rows keep
them empty; the Admin fixes report lists an AI-era row that has none.

## Rules

1. **Whole drug first.** At each parameter the whole-drug rows come before the phytochemical rows (the docx: "First
   show the pharmacokinetics of the Whole-drug. Then - one or two - important phytochemical"). The checker fails a
   whole-drug row written after a phytochemical row at the same parameter.
2. **At most two phytochemicals** in the section, chosen for pharmacological importance, systemic exposure and safety
   relevance, never for abundance in the plant. The checker fails a third.
3. **Never transfer a value from an isolated compound to the whole drug.** A `Whole drug` row rests on the crude drug
   or an extract of this species (E7). A phytochemical row may rest on either the phytochemical measured after the
   crude drug or extract was given, **or** on the isolated compound given on its own (owner, 21 Dec 2026); the
   Finding says which, and an isolated-compound study carries E7's label "isolated compound, not the crude drug".
4. **Animal data only where there is no human study** for the same parameter and subject (E7, 3 Dec), labelled
   `(Animal, Level 5)`; the Finding says what was measured and in which species. The checker fails an animal row
   where a human row stands at the same parameter for the same subject.
5. **One item per row** (G4): one value, one parameter, one subject per row; `subject` holds one name.
6. **Every row carries its evidence label** in `evidence_level` and its reference on the note (G6, G8).
7. **A parameter with nothing found stays empty** and gets its `searched` line (E6.4, E14.13 unchanged): never a
   "Not retrieved" row, never a value carried over from another parameter or another species.
8. **No AYUSH terms** here (G3), and no classical theory (G1).

## Word limits

| Where | Limit | Registered as |
|---|---|---|
| Finding (each row's note) | under 100 words | `"where": "pharmacokinetics\\[\\d+\\]\\.notes\\[\\d+\\]\\.html", "max": 100, "per": "cell"` |

## Older rules this section replaces

| Old rule | Replaced by |
|---|---|
| E14.15: "Pharmacokinetics stays heading + notes for now", and "Pharmacokinetics as a table" under E12-E14's out of scope | the five-column table above |
| G5 (0003) for this section: the note starts "Whole drug:" or "<phytochemical>:" | the `subject` column says it; the note is the Finding and starts with the finding itself |
| E7 for this section: "a study of an isolated compound ... is never used in pharmacokinetics" | rule 3: a phytochemical row may use one, a whole-drug row may not |

Kept: E14.8 (no editorial or invented categories), E14.13 (no "Not retrieved" rows, a `searched` line instead), no
row citing another row as its evidence, no EDA source.

## Tests

`tests/ai/py/test_decision_0003_pharmacokinetics.py` (no database) and
`tests/web/test_drug_page_pharmacokinetics_table.py` (the public table; needs the database).
