"""The sections of a Drug as the owner's context document has them (decision record 0003), for the section rerun: one
section of one Drug researched again, validated alone, merged into the Drug's validated file and imported in place of
only that section's AI rows (README, "Section rerun").

A section (a group) is the Drug JSON keys one docx section covers: Medical uses is the table and its general notes,
Natural contents the table and its general note; names is the name languages. What a group owns (its keys, the
`searched` targets of its headings and description elements, paths and messages that start with them) is what a rerun
replaces, validates and must pass.
"""
import copy

import regex

from . import php
from .export import HEADING_SECTIONS, SECTIONS
from .research import DESCRIPTION_ELEMENTS, HEADING_TARGETS, description_target

NAMES = 'names'
GROUPS = {
    NAMES: (NAMES,),
    'description': ('description',),
    'parts_used': ('parts_used',),
    'natural_content': ('natural_content', 'natural_content_notes'),
    'medical_uses': ('medical_uses', 'medical_uses_notes'),
    'experimental_pharmacology': ('experimental_pharmacology',),
    'clinical_pharmacology': ('clinical_pharmacology',),
    'basic_pharmacology': ('basic_pharmacology',),
    'pharmacokinetics': ('pharmacokinetics',),
    'pharmacodynamics': ('pharmacodynamics',),
    'pharmacovigilance': ('pharmacovigilance',),
    'dosage_forms': ('dosage_forms',),
    'food_forms': ('food_forms',),
    'important_formulations': ('important_formulations',),
    'lab_values': ('lab_values',),
    'legal_status': ('legal_status',),
}


def keys(group):
    """The Drug JSON keys of a group; ValueError for a name that is no group."""
    if group not in GROUPS:
        raise ValueError('"%s" is not a section: one of %s' % (group, ', '.join(GROUPS)))
    return GROUPS[group]


def targets(group):
    """The `searched` names a group owns: its keys, its fixed headings ("pharmacokinetics.3"), its heading targets
    (pregnancy_category) and description elements ("description.leaves")."""
    out = [k for k in keys(group) if k != NAMES]
    for key in list(out):
        if key in HEADING_SECTIONS:
            out += ['%s.%d' % (key, i) for i in range(HEADING_SECTIONS[key]['count'])]
            out += [t for t, (section, _) in HEADING_TARGETS.items() if section == key]
        if key == 'description':
            out += [description_target(e) for e in DESCRIPTION_ELEMENTS]
    return out


def _owner_pattern(group):
    words = sorted(set(targets(group)) | set(keys(group)), key=len, reverse=True)
    # a key, then the end, "[", ".", ":", " " or ","; "medical_uses" does not own "medical_uses_notes_x"
    return regex.compile(r'^(?:%s)(?=$|[\[.:, ])' % '|'.join(regex.escape(w) for w in words))


def owns(group, text):
    """Does a path, a `searched` name or a checker message (which starts with its path) belong to the group?"""
    return _owner_pattern(group).match(php.trim(php.strval(text))) is not None


def restrict(doc, group):
    """A copy of a Drug JSON document with only the group's content: every other section [], the names emptied (unless
    the group is names), only the group's `searched` lines and leads. The drug block stays."""
    own = keys(group)
    out = copy.deepcopy(doc)
    for key in SECTIONS:
        if key not in own:
            out[key] = []
    if NAMES not in own:
        out[NAMES] = {lang: [] for lang in out[NAMES]}
    out['searched'] = [s for s in php.values(out.get('searched') or []) if owns(group, s.get('section'))]
    if 'leads' in out:
        out['leads'] = [lead for lead in php.values(out['leads']) if lead.get('section') in own]
    return out


def merge(base, part, group):
    """(base with the group's content taken from part, the group's content of base as it was): the keys of the group,
    its `searched` lines and its leads. Nothing else of part is used."""
    merged = copy.deepcopy(base)
    for key in keys(group):
        merged[key] = copy.deepcopy(part[key])
    merged['searched'] = ([s for s in php.values(base.get('searched') or []) if not owns(group, s.get('section'))]
                          + [s for s in php.values(part.get('searched') or []) if owns(group, s.get('section'))])
    if 'leads' in base or 'leads' in part:
        merged['leads'] = ([lead for lead in php.values(base.get('leads') or []) if lead.get('section') not in keys(group)]
                           + [lead for lead in php.values(part.get('leads') or []) if lead.get('section') in keys(group)])
    return merged, restrict(base, group)
