"""Decision record 0003, sections 10 and 11: Experimental and Clinical pharmacology as tables
(ai_research/decisions/0003-context/experimental_pharmacology.md, clinical_pharmacology.md).

A row's own columns are export.PHARMACOLOGY_COLUMNS; its heading is the first column (the activity, or the condition /
outcome), its note the Result (Summary of findings) and the note's source the Reference. Every row names its model or
subject, its preparation, its evidence level (an animal or in vitro study here, a human study there) and its
conclusion; the dose may be empty (G7). The 250 words of each section are in ai_research/wording.json `word_limits`.
"""
from . import general_rules, php
from .export import PHARMACOLOGY_COLUMNS

EXPERIMENTAL = 'experimental_pharmacology'
CLINICAL = 'clinical_pharmacology'
HUMAN_STUDY_TYPES = ('SR/MA', 'SR', 'MA', 'RCT', 'NRCT', 'Coh', 'CC', 'CS', 'CR')
PRECLINICAL_STUDY_TYPES = ('Animal', 'In vitro')
# the columns a row must fill (a dose is optional: a source may give none), and what each is called
REQUIRED = {
    EXPERIMENTAL: ('heading', 'model', 'preparation', 'evidence_level', 'conclusion'),
    CLINICAL: ('heading', 'subject', 'preparation', 'route', 'evidence_base', 'evidence_level', 'grade_basis',
               'conclusion'),
}
LABELS = {
    'heading': {EXPERIMENTAL: 'the activity', CLINICAL: 'the condition or outcome'},
    'model': 'the model: in vitro (the cells or tissue), or the animal and species',
    'preparation': 'the preparation tested ("Aqueous root extract", "Glabridin")',
    'subject': 'who was studied ("Adults with functional dyspepsia, 100 subjects")',
    'route': 'the route ("Oral")',
    'evidence_base': 'the study design and size ("Randomised, double-blind, placebo-controlled trial, 30 days")',
    'evidence_level': {EXPERIMENTAL: 'the OCEBM label of the animal or in vitro study, "(Animal, Level 5)"',
                       CLINICAL: 'the OCEBM label of the human study, "(RCT, Level 1b)"'},
    'grade_basis': 'why that level: design, blinding, size, risk of bias',
    'conclusion': 'a one-sentence conclusion the source supports',
}
RULE = {EXPERIMENTAL: 'decision record 0003, Experimental pharmacology', CLINICAL: 'decision record 0003, Clinical pharmacology'}


def _plain(html):
    return php.trim(php.html_entity_decode(php.strip_tags(php.strval(html))))


def _label(field, key):
    label = LABELS[field]
    return label[key] if isinstance(label, dict) else label


def problems(doc):
    """(path, message) for the rows of both sections."""
    found = []
    for key, allowed, what in ((EXPERIMENTAL, PRECLINICAL_STUDY_TYPES, 'an animal or in vitro'),
                               (CLINICAL, HUMAN_STUDY_TYPES, 'a human')):
        for i, row in enumerate(php.values(doc.get(key) or [])):
            path = '%s[%d]' % (key, i)
            for field in REQUIRED[key]:
                value = php.trim(php.strval(row.get(field)))
                if value == '':
                    found.append(('%s.%s' % (path, field), 'give %s (%s)' % (_label(field, key), RULE[key])))
                elif field == 'evidence_level':
                    message = general_rules.evidence_label_problem(value)
                    kind = None if message else general_rules.evidence_label(value)[0]
                    if message:
                        found.append(('%s.%s' % (path, field), message))
                    elif kind not in allowed:
                        found.append(('%s.%s' % (path, field), '"%s": this section holds %s study (%s), not %s '
                                      '(%s)' % (value, what, ', '.join(allowed), kind, RULE[key])))
            notes = [nt for nt in php.values(row.get('notes') or []) if _plain(nt.get('html'))]
            result = 'the Result' if key == EXPERIMENTAL else 'the Summary of findings'
            if not notes:
                found.append((path + '.notes', 'no note: write %s as the row\'s note, with its source (%s)'
                              % (result, RULE[key])))
            for j, nt in enumerate(php.values(row.get('notes') or [])):
                if _plain(nt.get('html')) and not php.values(nt.get('sources') or []):
                    found.append(('%s.notes[%d]' % (path, j), 'the note cites no source: the Reference of each row is '
                                  'its source, in the short form (%s)' % RULE[key]))
    return found


def columns(key):
    return PHARMACOLOGY_COLUMNS[key]
