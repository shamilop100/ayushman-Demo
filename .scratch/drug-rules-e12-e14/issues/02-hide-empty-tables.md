# 02: Hide empty tables on the public page

**Needs from 0002:** E14.7.

**What to build:** on the public Drug page, any section heading or table with no rows is not shown, in every section.

**Blocked by:** None (can start immediately)

**Status:** done

- [x] A Drug with no lab values, no formulations or no legal status shows no empty table or heading for them
- [x] Sections with rows render exactly as before
- [x] Tests through the Django test client on the public Drug page

## Comments

Done in f9f718b. Also hides a blank Natural contents "Strength" line and the names table when no language has names. Not done (E14.7 says nothing about it): a notes row whose heading, text and photo are all blank still prints an empty table in General Details, Medical Uses notes and Parts Used. Owner to decide.
