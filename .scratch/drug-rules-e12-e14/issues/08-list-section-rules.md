# 08: Rules for list sections

**Needs from 0002:** E14.5, E14.9, E14.10, E14.11, E3, E9.

**What to build:** Company is "Generic" or "Proprietary" in Dosage forms and Food forms (Admin rows that break it go
on the Admin fixes report); formulations list main-ingredient ones first and minor ones labelled; lab values may
use measured values from a published analysis, labelled "Measured in one sample, <study>", after pharmacopoeia
limits; each part used carries market names, substitutes and adulterants, sourced.

**Blocked by:** None (can start immediately)

**Status:** done

- [x] Brief and gate: company values; formulation order and minor-ingredient note; measured-value label
- [x] Importer: Admin rows with other company values listed in Admin fixes, never changed
- [x] Tests at the gate and importer seams

## Comments

- 7 Dec 2026, implemented in a4597c5. Choices to confirm with the owner: (1) AI dosage forms now write the product's
  name in `brand_name` (e.g. "Almond oil"); the gate refuses an empty one or "Generic product". (2) The clean step
  blanks a company value that is not Generic or Proprietary (never a company name on the site), so an AI row that
  skipped the gate could be stored with an empty company. (3) Every admin dosage/food form with an empty company
  (all rows imported under D6) is now listed in Admin fixes. (4) E14.10's "when no pharmacopoeia covers the Drug" is
  in the brief only; the gate does not refuse measured values for a Drug that has a monograph. E14.11 is brief-only.
