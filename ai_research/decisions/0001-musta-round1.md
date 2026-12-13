# Decision Record 0001: Musta review, Round 1

**Project:** AYUSHMAN AI drug research pipeline
**Decided by:** ____________ (project owner)
**Date:** 30 Nov 2026
**Status:** ✅ Decided. Apply to every drug from now on.
**Applies to:** `drug-monograph-brief.md`, `sources.json`, research and validator agents, importer

> These decisions **override** any older rule in the brief, spec, tickets or earlier suggestions. Where they conflict, this record wins.

---

## D1. Drug interactions without human proof

**Decision:** Show them, labelled **"Possible interaction, based on animal/lab study only"**.

**Rule:**
- An interaction found only in animal or lab (in vitro) studies **may** be shown in the Pharmacodynamics interaction tables (Drug interactions, Food interactions).
- Every such row **must** have this exact label in the Notes column: `Possible interaction, based on animal/lab study only`.
- The row still needs a source the validator has opened. The source must report the animal/lab finding (e.g. antiplatelet effect, AChE inhibition); the AI must not invent the mechanism.
- **This is an exception to "never extrapolate"** for interaction tables only. It does **not** allow animal data in Medical uses.
- Musta example: anticoagulants/antiplatelets, AChE inhibitors and anticholinergic drugs are all shown, each with the label.
- **Narrowed by decision record 0002, E15.4 (13 Dec 2026):** the animal/lab study must itself state the interaction
  with that drug or drug class (e.g. bleeding time with warfarin in rats). A drug class inferred from a mechanism
  (AChE inhibition → "AChE inhibitors", "Anticholinergic drugs") is never an interaction row; the finding goes in the
  Preclinical pharmacological findings table (ticket 17). The Musta example above predates this.

---

## D2. Pregnancy and breast-feeding category

**Decision:** If there's no source, **leave it empty**.

**Rule:**
- A pregnancy or breast-feeding category is filled **only** when a source states it.
- If no source states it, the cell stays **empty**. No default text and no inferred category.
- Musta: the website's "Caution" and "Possibly safe" are removed unless a source is found.

---

## D3. Names in Indian languages

**Decision:** Add **flowersofindia.net** as a trusted name source.

**Rule:**
- Add `flowersofindia.net` to `sources.json` (names tier).
- The agents must **search flowersofindia.net** for every drug's names, along with the existing name sources (FRLHT/ENVIS, API and others).
- The format stays the same: `English letters - native script` (e.g. `Mustaka - मुस्तक`).

---

## D4. Human clinical trials

**Decision:** **Yes, always** search for trials.

**Rule:** for every drug, these searches are **mandatory**:
- PubMed (clinical trial filter)
- CTRI (Clinical Trials Registry, India)
- ClinicalTrials.gov
- Other trial registries where relevant

Registry entries are used to **find** published results. A registered trial with no published results is not evidence for Medical uses.

---

## D5. Top 10 chemicals: how to rank "most important"

**Decision:** Rank by **main medicinal effect**.

**Rule:**
- Natural contents, section B (Major Phyto Chemicals): at most 10 rows, ordered by **how strongly the compound is linked to the drug's main medicinal effects**, most important first.
- Not ranked by amount in the plant, or by how many papers mention it.
- The Notes column states the compound's medicinal effect (no vague terms).

---

## D6. Market products (Dosage forms table)

**Decision:** We do not promote companies. **No company names.**

**Rule for the Dosage form table (Section 16):**
- **Company** column: always **empty**.
- **Common Name / product name:** shown as **"Generic product"**, never a brand.
- **One row per dosage form.** Include **all** dosage forms that exist (capsule, powder, tablet, syrup, oil, tincture and others), but only **one example per form**. No two capsules from two different companies.
- Company or shop pages may be used **internally** to confirm that a form exists and to read its typical content or dose, but no company or brand name appears on the site.
- **Reference example:** the **Almond** page on the website.

---

## D7. Properties like astringent, diaphoretic, diuretic

**Decision:** The AI's way is fine, with **no repetition**.

**Rule:**
- Each property is **one row** under Medical uses → Classical Indication (e.g. `Diuretic | Classical | API`).
- It is **not** repeated as a list in Basic pharmacology.

---

## D8. Classical (Ayurveda) terms in the Medical uses table

**Decision:** No Ayurveda terms in **column 3 (Diseases/Action)**. For user-friendliness, show them in **column 11 (Notes)**.

**Rule:**
- Column 3 uses **modern medical terms only** (e.g. `Fever`, never `Jwara`).
- Column 11 (Notes) **may** show the classical term for reference, e.g. `Classical term: Jwara`.
- This is a **label only**. Notes must still not **explain** the action through Ayurveda theory (dosha, rasa and so on), as in the brief's main rule.

---

## Changes to apply (for Claude Code)

| # | File / part | Change |
|---|---|---|
| D1 | Brief §2.7 and §5 (Section 14) | Add the animal/lab interaction exception and the exact label |
| D2 | Brief §5 (Section 15, items 8–9) | Category only if a source states it, otherwise empty |
| D3 | `sources.json` + researcher brief | Add flowersofindia.net (names tier) and a required name search |
| D4 | Researcher brief + workflow | Required trial searches: PubMed, CTRI, ClinicalTrials.gov |
| D5 | Brief §5 (Section 8) | Rank phytochemicals by main medicinal effect |
| D6 | Brief §5 (Section 16) + importer | Company empty, "Generic product", one row per dosage form |
| D7 | Brief §5 (Sections 9, 12) | Properties only as Medical-use rows, not repeated |
| D8 | Brief §3.2 and §5 (Section 9) + validator | Modern terms in col 3; classical term allowed in Notes as a label |

**After updating:** re-run **Musta (Drug 939)** and show what changed against the previous run.
