"""The section pack (token saving, 2026-12-22): what a section rerun's researcher reads, cut down to its section.

The whole research brief (about 88 KB), the whole schema (41 KB), the example Drug (25 KB) and the two library indexes
(116 KB) were read by every researcher, at every turn of its loop, for one section. The pack keeps the brief's
general rules and only this section's rules under "Sections: what goes where", the schema and the example with only
the section's keys, and only the library monographs of this Drug. section_rerun.py plan writes it beside the rerun's
files; the workflow tells the researcher to read it in place of the whole files.
"""
import re

from .library import monograph_is_for

SECTIONS_HEADING = '## Sections: what goes where'
FRAME = ('schema_version', 'drug', 'searched', 'leads')
BULLET = re.compile(r'^- `([a-z_]+)`')


def brief(text, keys):
    """The research brief with the other sections' bullets (and their indented lines) left out of its Sections part."""
    out = []
    inside = False   # in the Sections part
    keep = True      # the current bullet is kept
    for line in text.split('\n'):
        if line.startswith('## '):
            inside = line.rstrip('\r') == SECTIONS_HEADING
            keep = True
        elif inside:
            m = BULLET.match(line)
            if m:
                keep = m.group(1) in keys
            elif line.strip() == '':
                keep = True
            elif not line.startswith(' '):
                keep = True
        if keep:
            out.append(line)
    return '\n'.join(out)


def schema(full, keys):
    """The Drug schema with only the frame (schema_version, drug, searched, leads) and the section's keys."""
    want = [k for k in full['properties'] if k in FRAME or k in keys]
    out = {k: v for k, v in full.items() if k not in ('properties', 'required')}
    out['properties'] = {k: full['properties'][k] for k in want}
    out['required'] = [k for k in full.get('required', []) if k in want]
    return out


def example(doc, keys):
    """The example Drug with only the frame and the section's keys; its searched lines only for the section."""
    out = {}
    for k, v in doc.items():
        if k == 'searched':
            out[k] = [s for s in v if str(s.get('section', '')).split('.')[0] in keys]
        elif k in FRAME or k in keys:
            out[k] = v
    return out


def library_entries(index, folder, scientific_name):
    """One library index cut to this Drug: its monographs (by scientific name or synonym) and their volumes."""
    monographs = [m for m in index['monographs'] if monograph_is_for(m, scientific_name)]
    ids = [m['volume'] for m in monographs]
    volumes = [v for v in index['volumes'] if v['id'] in ids]
    return {'description': index.get('description', ''), 'folder': folder, 'volumes': volumes, 'monographs': monographs}
