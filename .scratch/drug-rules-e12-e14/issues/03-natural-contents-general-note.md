# 03: Natural contents general note, end to end

**Needs from 0002:** E14.2 (and E14.12, no abbreviations in table cells).

**What to build:** a Drug can have a general note above its natural contents table, built like the existing Medical
uses notes: editable in the Admin, shown on the public page, part of the Drug file schema, written by the researcher,
checked by the gate and imported (undoable).

**Blocked by:** None (can start immediately)

**Status:** done

- [x] The Admin can add, edit and delete the note; the public page shows it above the table
- [x] The Drug file schema and research brief have the note; the gate expects it when natural contents has rows
- [x] The importer writes it and undo removes it; an existing Admin note is never replaced
- [x] Tests at the gate, importer and public-page seams

## Comments

**7 Dec 2026, Claude:** Done in 8286b42. The note is a `notes` row with ref_tableName `drug___natural_content`, ref_id
the Drug's id, context `NATURAL CONTENT NOTES`; Drug file key `natural_content_notes` (required, like
`medical_uses_notes`). Choices the owner may want to revisit:
- **A Drug with only the note shows the Natural contents section** (Medical uses notes alone do not show theirs).
- **E14.12 is not yet checked in the natural contents cells.** The gate checks abbreviations only in the
  pharmacodynamics table cells (ticket 04); this ticket lets the general note hold one ("glycyrrhizin (GZ)"). Extending
  the cell check to `natural_content` (phyto_chemical, category, parts_used) would be a small follow-up.
- **The example `manjista.json` has `"natural_content_notes": []`** beside its 3 rows, true to the demo (no Admin
  note yet); the test fixture adds a note.
- Deleting the note in the Admin returns to `#general`, as for Medical uses notes (the shared delete link).

