"""Research rules the gate (check_research.py) and the validation step share:
 - research targets: sections every Drug's research must attempt (ticket 13);
 - names: the sites a name may come from and how it is written (tickets 14, 21);
 - legal status: only a status an official, readable source states (decision record 0002, E12);
 - the description's elements and the Medical uses general note (decision record 0002, E14.1 and E14.3);
 - list sections: company values (E14.5), formulation classification, relationship and order (E15.6, replacing
   E14.9), measured lab values (E14.10).
"""
import re

import regex

from . import general_rules, php
from .clean import source_counts, url_on
from .export import (ADVICE, CLASSIFICATIONS, PV_SEVERITIES, HEADING_SECTIONS, PHARMACODYNAMICS_HEADINGS,
                     PHARMACOKINETICS_HEADINGS, PHARMACOVIGILANCE_HEADINGS, PRECLINICAL_FINDINGS, RELATIONSHIPS,
                     SECTIONS, SEVERITIES, UNCLASSIFIED, all_table_columns, has_heading, severity_values,
                     stated_classification, table_columns)

# Sections that must be researched; left empty, they need a `searched` line saying what was searched.
# Decision record 0002, E6.4: every section (before: only the nine the admins most needed).
TARGETS = SECTIONS

# Each name language's native script (ticket 21): a name is "<Latin> - <native script>", e.g. Hindi
# "Nagarmotha - नागरमोथा". Common names (language 0) are plain Latin.
NATIVE_SCRIPTS = {'2': 'Devanagari', '3': 'Devanagari', '4': 'Arabic', '5': 'Tamil', '6': 'Malayalam'}
NAME_SEPARATOR = ' - '
# a second name: joined by a comma, slash or semicolon, also the Arabic-script comma and semicolon and the danda
SECOND_NAME = regex.compile(r'[,/;\u060C\u061B\u0964]')


# Headings that are research targets of their own (ticket 20): target => (section, heading index).
HEADING_TARGETS = {
    'pregnancy_category': ('pharmacovigilance', 7),
    'breast_feeding_category': ('pharmacovigilance', 8),
}


# Decision record 0002, E14.1: the description covers the whole plant. Each element is a description note with one of
# its headings (any case) and some text, or a `searched` line "description.<element>". A description with no notes at
# all is one target, "description", like any empty section.
DESCRIPTION_ELEMENTS = {
    'habit': ('Habit and size', 'Habit'),
    'stem': ('Stem or bark', 'Stem', 'Bark'),
    'leaves': ('Leaves', 'Leaf'),
    'flowers': ('Flowers', 'Flower'),
    'fruit': ('Fruit', 'Fruits'),
    'seed': ('Seed', 'Seeds'),
    'distribution': ('Distribution and cultivation', 'Distribution', 'Cultivation'),
    'part_used': ('Part used', 'Parts used'),
}
_ELEMENT_BY_HEADING = {php.strtolower(h): e for e, headings in DESCRIPTION_ELEMENTS.items() for h in headings}


def description_target(element):
    """The `searched` name of one description element (decision record 0002, E14.1): "description.leaves"."""
    return 'description.' + element


def has_text(notes):
    """Does a list of notes hold one with some text?"""
    return any(php.trim(php.strip_tags(php.strval(nt['html']))) != '' for nt in php.values(notes))


def description_elements_present(doc):
    """The E14.1 elements the description has a note for (a note headed with the element, with some text)."""
    return {_ELEMENT_BY_HEADING[php.strtolower(php.trim(php.strval(nt['heading'])))]
            for nt in php.values(doc['description'])
            if php.strtolower(php.trim(php.strval(nt['heading']))) in _ELEMENT_BY_HEADING and has_text([nt])}


# Ticket 22 round 2: what an empty target's searched note must name (searched in full, every time).
REQUIRED_SEARCHES = {
    'clinical_pharmacology': ('ClinicalTrials.gov', 'CTRI', 'PubMed'),
    'pregnancy_category': ('WHO',),
    'breast_feeding_category': ('LactMed', 'WHO'),
}
# matched case-sensitively: "who" in prose is not WHO; the other names match in any case
CASE_SENSITIVE_SEARCHES = ('WHO',)
# the searched note apply_validation writes for a researched target whose rows validation removed
VALIDATION_EMPTIED_NOTE = 'Researched, but all rows were blanked by validation (no supported source); see the report.'


def target_empty(doc, target):
    """Is a research target (a section, or a heading target) empty in the document?"""
    if target in HEADING_TARGETS:
        return not has_heading(doc, *HEADING_TARGETS[target])
    return not php.truthy(doc[target])


def missing_searches(doc):
    """Empty targets whose searched notes do not name every required search: [(target, [missing names])],
    each name matched as a whole word. A target the validation emptied is not asked: its rows were researched."""
    out = []
    for target, required in REQUIRED_SEARCHES.items():
        notes = ' '.join(php.strval(s['note']) for s in php.values(doc.get('searched') or []) if s['section'] == target)
        if not target_empty(doc, target) or php.trim(notes) == '' or VALIDATION_EMPTIED_NOTE in notes:
            continue  # filled, not searched at all (unexplained_targets reports that), or emptied by validation
        missing = [name for name in required
                   if not regex.search(r'(?<!\w)%s(?!\w)' % regex.escape(name), notes,
                                       0 if name in CASE_SENSITIVE_SEARCHES else regex.IGNORECASE)]
        if missing:
            out.append((target, missing))
    return out


def heading_target(section, index):
    """The `searched` name of one fixed heading (decision record 0002, E6.4): "pharmacokinetics.1"."""
    for target, (s, i) in HEADING_TARGETS.items():
        if (s, i) == (section, index):
            return target  # pregnancy_category, breast_feeding_category keep their names
    return '%s.%d' % (section, index)


def unexplained_targets(doc, only_these=None, filled_headings=None):
    """Empty research targets with no (non-blank) `searched` line (decision record 0002, E6.4: every empty section,
    and every empty fixed heading of a section that has rows; a section with no rows at all is one target).
    only_these: for an existing Drug, the sections empty in the demo (others are not researched);
    filled_headings: for an existing Drug, the headings it has rows at (a heading target it has is not researched)."""
    explained = set()
    for s in php.values(doc.get('searched') or []):
        if php.trim(s['note']) != '':
            explained.add(s['section'])
    filled_headings = filled_headings or {}
    missing = []
    for key in TARGETS:
        if key in HEADING_SECTIONS:
            in_demo = [php.intval(i) for i in filled_headings.get(key, [])]
            researchable = only_these is None or key in only_these or bool(in_demo)
            if not researchable:
                continue
            if not php.truthy(doc[key]) and not in_demo:
                # nothing at all in the section: one line for the section (pregnancy and breast feeding still have their own)
                if key not in explained:
                    missing.append(key)
                for target, (section, index) in HEADING_TARGETS.items():
                    if section == key and target not in explained:
                        missing.append(target)
                continue
            for index in range(HEADING_SECTIONS[key]['count']):
                if index in NOT_RESEARCHED_HEADINGS.get(key, ()):
                    continue  # decision record 0003, pharmacodynamics P2
                target = heading_target(key, index)
                if index in in_demo or has_heading(doc, key, index) or target in explained:
                    continue
                missing.append(target)
            continue
        if only_these is not None and key not in only_these:
            continue
        if target_empty(doc, key):
            if key not in explained:
                missing.append(key)
        elif key == 'description':
            present = description_elements_present(doc)
            missing += [description_target(e) for e in DESCRIPTION_ELEMENTS
                        if e not in present and description_target(e) not in explained]
    return missing


def all_target_names():
    """Every name a `searched` line may give: a section, a fixed heading ("pharmacokinetics.1") or a heading target."""
    names = list(SECTIONS) + list(HEADING_TARGETS) + [description_target(e) for e in DESCRIPTION_ELEMENTS]
    for key, spec in HEADING_SECTIONS.items():
        names += ['%s.%d' % (key, i) for i in range(spec['count'])]
    return names


def only_script(text, script):
    """Does the text have a letter, and none outside the script (letters and their vowel signs)?"""
    outside = regex.sub(r'\p{%s}' % script, '', text)
    return regex.search(r'\p{%s}' % script, text) is not None and regex.search(r'\p{L}', outside) is None


def name_format_problems(names):
    """Names not written as one "<Latin> - <native script>" name (a common name: one plain Latin name): (path, message)."""
    problems = []
    for lang, lst in php.items(names):
        lang = str(lang)
        for i, n in enumerate(php.values(lst)):
            value = php.trim(n['value'])
            path = 'names.%s[%d]' % (lang, i)
            if lang not in NATIVE_SCRIPTS:
                if not only_script(value, 'Latin') or SECOND_NAME.search(value) or NAME_SEPARATOR in value:
                    problems.append((path, '"%s" is not one common name in Latin letters' % value))
                continue
            halves = value.split(NAME_SEPARATOR)
            ok = (len(halves) == 2 and only_script(halves[0], 'Latin') and only_script(halves[1], NATIVE_SCRIPTS[lang])
                  and not SECOND_NAME.search(value))
            if not ok:
                problems.append((path, '"%s" is not one name written "<Latin>%s<%s>", e.g. "Nagarmotha - नागरमोथा" '
                                       '(both halves from the name source; leave the name out if it gives only one)'
                                 % (value, NAME_SEPARATOR, NATIVE_SCRIPTS[lang])))
    return problems


# Systems of medicine (a formulation's system_of_medicine; wording.formulation_order_problems)
SYSTEMS = ('Ayurveda', 'Siddha', 'Unani', 'Homeopathy')

# Decision record 0003, Medical uses (ai_research/decisions/0003-context/medical_uses.md, replacing ticket 20's
# "RCT · " / "Classical · Ayurveda · " reference prefix):
#  - M6: the Evidence Level is its own column, `evidence_level`: "Classical" on a Classical row, "(<type>, Level <n>)"
#    with a human study type and its OCEBM level on a Pharmacological row (general_rules, G6);
#  - M4: the SOM-Reference, the first source's label: "<SOM> · <short reference>" on a Classical row ("Ayu · Ayurvedic
#    Pharmacopoeia of India, Part I, Vol. I, p. 169"), the short reference alone on a Pharmacological row;
#  - M3: column 3 of a Classical row is "<classical term>-<English>" ("Kasa-Cough").
SOM = ('Ayu', 'Siddha', 'Homeo', 'Unani', 'So-Ri')
SOM_SEPARATOR = ' · '
HUMAN_STUDY_TYPES = ('SR/MA', 'SR', 'MA', 'RCT', 'NRCT', 'Coh', 'CC', 'CS', 'CR')
EXPERIMENTAL_STUDY_TYPES = ('Animal', 'In vitro')
# what ticket 20 put before a reference: an evidence level, or "Classical" and a system
LEGACY_LEVELS = ('SR/MA', 'RCT', 'Non-randomised trial', 'Cohort', 'Case report', 'Animal', 'In vitro', 'Classical')
# "Kasa-Cough", "Pandu - Anemia", "Mohallil-e-Waram-Anti-inflammatory": a term, a hyphen (or dash), an English word
CLASSICAL_TERM_FORM = regex.compile(r'\S.*?\s?[-\u2013]\s?\p{L}.*', regex.DOTALL)
CLASSICAL_TERM_EXAMPLE = '"<classical term>-<English>", e.g. "Kasa-Cough", "Jwaram-Fever", "Deepana-Appetite stimulant"'


def som_of(label):
    """The system of medicine a SOM-Reference starts with ("Ayu" for "Ayu · Ayurvedic Pharmacopoeia ..."), or ''."""
    head, sep, _ = php.strval(label).partition(SOM_SEPARATOR)
    return head if sep and head in SOM else ''


def _legacy_level(label):
    head, sep, _ = php.strval(label).partition(SOM_SEPARATOR)
    from .general_rules import STUDY_TYPES
    return head if sep and (head in LEGACY_LEVELS or head in STUDY_TYPES) else ''


def medical_use_problems(doc):
    """Medical uses against decision record 0003, M3, M4 and M6: [(path, message)]. A row without sources is left to
    the source checks."""
    from .general_rules import CLASSICAL, evidence_label, evidence_label_problem
    problems = []
    for i, row in enumerate(php.values(doc['medical_uses'])):
        path = 'medical_uses[%d]' % i
        classical = php.intval(row.get('medical_use_type')) == 0
        level = php.trim(php.strval(row.get('evidence_level')))
        kind = None
        if level == '':
            problems.append((path, 'the Evidence Level (evidence_level) is empty: "Classical" for a classical indication, '
                                   '"(RCT, Level 1b)" (the human study type and its OCEBM level) for a pharmacological action'))
        else:
            message = evidence_label_problem(level)
            if message:
                problems.append((path, 'Evidence Level: ' + message))
            else:
                kind = evidence_label(level)[0]
        if classical and kind is not None and kind != CLASSICAL:
            problems.append((path, 'a classical indication\'s Evidence Level is "Classical", got "%s"' % level))
        elif not classical and kind in EXPERIMENTAL_STUDY_TYPES:
            problems.append((path, 'an %s study is not a medical use (human evidence only): it belongs in '
                                   'experimental_pharmacology' % kind.lower()))
        elif not classical and kind is not None and kind not in HUMAN_STUDY_TYPES:
            problems.append((path, 'a pharmacological action rests on a human study (%s), got "%s"'
                             % (', '.join(HUMAN_STUDY_TYPES), level)))
        if classical and not CLASSICAL_TERM_FORM.fullmatch(php.trim(php.strval(row.get('diseases')))):
            problems.append((path, '"%s": a classical indication names its classical term and its English, %s'
                             % (php.trim(php.strval(row.get('diseases'))), CLASSICAL_TERM_EXAMPLE)))
        sources = php.values(row.get('sources') or [])
        if not sources:
            continue
        label = php.trim(php.strval(sources[0].get('label')))
        if _legacy_level(label):
            problems.append((path, 'the reference "%s" carries no evidence level: write it in the Evidence Level '
                                   '(evidence_level) and leave "%s%s" out of the label' % (label, _legacy_level(label), SOM_SEPARATOR)))
        if classical and som_of(label) == '':
            problems.append((path, 'a classical indication\'s SOM-Reference starts with its system of medicine and "%s" '
                                   '(SOM: %s), e.g. "Ayu%sAyurvedic Pharmacopoeia of India, Part I, Vol. I, p. 169", got "%s"'
                             % (SOM_SEPARATOR, ', '.join(SOM), SOM_SEPARATOR, label)))
        elif not classical and som_of(label) != '' and not _legacy_level(label):
            problems.append((path, 'a pharmacological action\'s reference is the short reference alone, without a system of '
                                   'medicine: "J Ethnopharmacol 2020, PMID 31883475", got "%s"' % label))
    return problems


# Ticket 20: pharmacology blocks say whether they describe the whole drug or a named phytochemical, and
# interaction (pharmacodynamics 6 Drug Interactions, 7 Food Interaction) and pharmacovigilance rows name
# their item (the interacting drug or food, the side effect, ...) in sub_heading.
SUBJECT_SECTIONS = ('pharmacokinetics', 'pharmacodynamics', 'pharmacovigilance')
INTERACTION_HEADINGS = (6, 7)
# "Whole drug:" (or "Whole drug (glycyrrhizin-containing):") or a phytochemical's name ("Cyperene:", "1,8-cineole:",
# "alpha-cyperone:"), with its abbreviation after it if it has one ("Glycyrrhizin (GZ):", decision record 0003), then a
# space; a link ("https:") or a study description ("In rats (200 mg/kg):") is not a subject.
SUBJECT = regex.compile(r"(Whole drug(?: \([^()]{1,80}\))?|[\p{L}\p{N}][\p{L}\p{N} ,'-]{0,79}(?: \([\p{Lu}\p{N}-]{1,15}\))?):\s")


def pharmacology_block_problems(doc, allowed=None):
    """Pharmacology notes that do not start with what they describe, and rows without their item: (path, message).
    A table row with a phytochemical column (decision record 0002, E14.6) names what it describes there instead, and
    its note is the Notes column. Decision record 0003: every row says it, so a row whose notes say nothing fails, and
    a Pregnancy or Breast-feeding row (no phytochemical column) says it in its note; a phytochemical is named in full
    ("Glycyrrhizin (GZ):", never "GZ:"). allowed: the accepted abbreviations (wording.json)."""
    from .wording import load, undefined_abbreviations
    if allowed is None:
        try:
            allowed = {php.strtolower(php.trim(w)) for w in load()['abbreviations_allowed']}
        except RuntimeError:
            allowed = set()
    problems = []
    for key in SUBJECT_SECTIONS:
        for i, row in enumerate(php.values(doc[key])):
            path = '%s[%d]' % (key, i)
            named = key == 'pharmacovigilance' or (key == 'pharmacodynamics' and php.intval(row['index_sort']) in INTERACTION_HEADINGS)
            if named and php.trim(row['sub_heading']) == '':
                what = ('interacting drug or food' if key == 'pharmacodynamics' else
                        'classification system' if 'category' in table_columns(key, row['index']) else
                        'item (side effect, contraindication, ...)')
                problems.append((path, 'give the %s in sub_heading, one per row' % what))
            # a table row says it in its own column instead (decision record 0002, E14.6: phytochemical; 0003,
            # section 13: the pharmacokinetics subject), and *_table_problems ask for it there
            if {'phytochemical', 'subject'} & set(table_columns(key, row.get(HEADING_SECTIONS[key]['field']))):
                continue
            said = False
            for j, note in enumerate(php.values(row['notes'])):
                text = php.trim(php.html_entity_decode(php.strip_tags(note['html'])))
                if text == '':
                    continue
                said = True
                m = SUBJECT.match(text)
                if not m:
                    problems.append(('%s.notes[%d]' % (path, j), 'start the note with what it describes: "Whole drug:" or '
                                     '"<phytochemical>:", e.g. "Whole drug: ..." or "Glycyrrhizin (GZ): ..."'))
                elif undefined_abbreviations(m.group(1), allowed):
                    problems.append(('%s.notes[%d]' % (path, j), '"%s:" name the phytochemical in full first, e.g. '
                                     '"Glycyrrhizin (GZ):" (decision record 0003)' % m.group(1)))
            if not said:
                problems.append((path, 'the row says nothing: its note starts with what it describes, "Whole drug:" or '
                                       '"<phytochemical>:" (decision record 0003)'))
    return problems


TABLE_LABELS = {'phytochemical': 'Phytochemical (Compound)', 'effect': 'Effect', 'mechanism': 'Mechanism',
                'severity': 'Severity', 'advice': 'Advice', 'category': 'Category', 'trimester': 'Trimester',
                'exposure': 'Exposure / preparation', 'model': 'Model',
                # decision record 0003, section 13
                'subject': 'Whole drug or phytochemical', 'evidence_level': 'Evidence'}
TABLE_HEADINGS = {'pharmacodynamics': PHARMACODYNAMICS_HEADINGS, 'pharmacovigilance': PHARMACOVIGILANCE_HEADINGS,
                  'pharmacokinetics': PHARMACOKINETICS_HEADINGS}
# Advice and Severity wording is never a category (E14.8): the source's category, or no row (D2)
NOT_A_CATEGORY = {php.strtolower(v) for v in ADVICE + SEVERITIES}
# E15.2: the Severity and Advice value only the validation writes
NOT_STATED = 'Not stated'


def _sourced(row):
    """A row with a source of its own or on one of its notes."""
    return bool(php.values(row.get('sources') or [])) or any(php.values(nt.get('sources') or [])
                                                            for nt in php.values(row.get('notes') or []))


def table_problems(doc, key):
    """Decision record 0002, E14.6: a section's table headings have their own columns and no other heading has them.
    A table row names what it describes (`phytochemical`: "Whole drug" or the compound) or, at Pregnancy and
    Breast-feeding, the `category` a source states (E14.8: never Advice or Severity wording, never without a source);
    Severity and Advice are fixed values: (path, message)."""
    problems = []
    every = all_table_columns(key)
    headings = TABLE_HEADINGS[key]
    field = HEADING_SECTIONS[key]['field']
    for i, row in enumerate(php.values(doc[key])):
        path = '%s[%d]' % (key, i)
        index = php.intval(row[field])
        own = table_columns(key, index)
        for col in every:
            value = php.trim(php.strval(row.get(col)))
            cell = '%s.%s' % (path, col)
            if col not in own:
                if value != '':
                    where = ('heading %d has no %s column' % (index, TABLE_LABELS[col]) if own else
                             'heading %d (%s) stays heading + notes' % (index, headings[index]
                                                                         if index < len(headings) else '?'))
                    problems.append((cell, '%s: write it in the note (decision record 0002, E14.6)' % where))
            elif col == 'phytochemical' and value == '':
                problems.append((cell, 'name what the row describes: "Whole drug" or the phytochemical '
                                       '(decision record 0002, E14.6)'))
            # decision record 0003, section 13: the subject column says what the row describes, the Evidence column
            # carries its OCEBM label
            elif col == 'subject' and value == '':
                problems.append((cell, 'name what the row describes: "Whole drug" or the phytochemical in full, '
                                       '"Glycyrrhizin (GZ)" (decision record 0003, section 13)'))
            elif col == 'evidence_level':
                message = general_rules.evidence_label_problem(value) if value != '' else (
                    'give the row\'s evidence label, %s (decision record 0003, section 13)' % general_rules.LABEL_EXAMPLE)
                if message:
                    problems.append((cell, message))
            elif col == 'model' and value == '':
                problems.append((cell, 'name the model the study used: in vitro (the cells or tissue), or the animal '
                                       'and species (decision record 0002, E15.4)'))
            elif col == 'category' and value == '':
                problems.append((cell, 'give the category the source states; with none, leave the heading empty and '
                                       'write a searched line (decision record 0001, D2; 0002, E14.6)'))
            elif col == 'category' and php.strtolower(value) in NOT_A_CATEGORY:
                problems.append((cell, '"%s" is Advice or Severity wording, not a category: give the category the '
                                       'source states, the advice in Advice (decision record 0002, E14.8)' % value))
            elif col == 'category' and not _sourced(row):
                problems.append((cell, 'a category with no source: only a category a source states (decision record '
                                       '0002, E14.8)'))
            elif col == 'severity' and value != '' and value not in severity_values(key, index):
                if key == 'pharmacovigilance':
                    problems.append((cell, 'Severity or category is one of %s, got "%s": the value that matches the '
                                           'source without making it stronger ("Concomitant use not recommended" is '
                                           '"Not recommended"), its exact words in the note (decision record 0003, '
                                           '0003-context/pharmacovigilance.md, P4)' % (', '.join(PV_SEVERITIES), value)))
                else:
                    problems.append((cell, 'Severity is one of %s, got "%s"; other wording goes in the note '
                                           '(decision record 0002, E14.6%s)'
                                     % (', '.join(severity_values(key, index)), value,
                                        '; 0003, pharmacodynamics P5: "Avoid or monitor" takes Avoid'
                                        if severity_values(key, index) != SEVERITIES else '')))
            elif col == 'advice' and value != '' and value not in ADVICE:
                problems.append((cell, 'Advice is one of %s, got "%s": "Avoid or monitor" takes the stricter value, '
                                       'the rest and regulatory wording ("Contraindicated") go in the note (decision '
                                       'record 0002, E14.6, E15.2)' % (', '.join(ADVICE), value)))
    return problems


def pharmacodynamics_table_problems(doc):
    """Decision record 0002, E14.6: Site of therapeutic action (1), Drug (6) and Food interactions (7) are tables."""
    return table_problems(doc, 'pharmacodynamics')


# Decision record 0003, section 13 (0003-context/pharmacokinetics.md): the whole drug, written exactly so, and the
# study types that are human evidence (the rest - animal, in vitro, expert opinion - are not)
WHOLE_DRUG = 'whole drug'
HUMAN_STUDY_TYPES = ('SR/MA', 'SR', 'MA', 'RCT', 'NRCT', 'Coh', 'CC', 'CS', 'CR')
EXPERIMENTAL_TYPES = ('Animal', 'In vitro')
PHYTOCHEMICALS_PER_DRUG = 2


def _is_whole_drug(subject):
    """"Whole drug", also written "Whole drug (glycyrrhizin-containing)"."""
    return php.strtolower(php.trim(subject)).startswith(WHOLE_DRUG)


def _study_type(evidence_level):
    found = general_rules.evidence_label(evidence_level)
    return found[0] if found else ''


def pharmacokinetics_table_problems(doc):
    """Decision record 0003, section 13: Pharmacokinetics is one table (replacing E14.15, heading + notes). Each of
    the ten parameters has the same columns, and over the rows:
     - the whole-drug rows of a parameter come before its phytochemical rows (the docx: whole drug first, then one or
       two important phytochemicals);
     - at most two phytochemicals in the section, chosen for pharmacological importance, systemic exposure and safety
       relevance, never abundance;
     - animal data only where no human study stands at that parameter for that subject (E7, 3 Dec).
    Returns (path, message)."""
    problems = table_problems(doc, 'pharmacokinetics')
    rows = php.values(doc['pharmacokinetics'])
    phytochemicals = []
    seen_phytochemical = set()
    human = set()
    for row in rows:
        subject = php.trim(php.strval(row.get('subject')))
        if _study_type(row.get('evidence_level')) in HUMAN_STUDY_TYPES:
            human.add((php.intval(row['index_sort']), php.strtolower(subject)))
    for i, row in enumerate(rows):
        path = 'pharmacokinetics[%d]' % i
        subject = php.trim(php.strval(row.get('subject')))
        index = php.intval(row['index_sort'])
        if subject == '':
            continue           # table_problems has it
        if _is_whole_drug(subject):
            if index in seen_phytochemical:
                problems.append((path, '"%s" comes after a phytochemical of the same parameter (%s): the whole drug '
                                       'is shown first (decision record 0003, section 13)'
                                 % (subject, PHARMACOKINETICS_HEADINGS[index] if index < len(PHARMACOKINETICS_HEADINGS) else index)))
        else:
            seen_phytochemical.add(index)
            key = php.strtolower(subject)
            if key not in phytochemicals:
                phytochemicals.append(key)
            rank = phytochemicals.index(key) + 1
            if rank > PHYTOCHEMICALS_PER_DRUG:
                problems.append(('%s.subject' % path, '"%s" is phytochemical %d: a Drug shows the whole drug and one '
                                 'or two phytochemicals, chosen for pharmacological importance, systemic exposure and '
                                 'safety relevance (decision record 0003, section 13)' % (subject, rank)))
        if _study_type(row.get('evidence_level')) in EXPERIMENTAL_TYPES and (index, php.strtolower(subject)) in human:
            problems.append((path, '"%s": a human study of the same subject stands at this parameter, so animal or '
                                   'laboratory data are not used here (decision record 0002, E7; 0003, section 13)'
                             % subject))
    return problems


# Decision record 0003, pharmacodynamics P2: the context document gives Pharmacodynamics thirteen headings (0-12);
# Preclinical Pharmacological Findings (13, 0002 E15.4) is no longer researched, and its findings go to
# experimental_pharmacology. Rows already imported or entered by the admins stay (the importer and the page keep 13).
# Basic pharmacology B1: the AI writes General Details (0) and Therapeutic Category (1) only; Dosage (2) and Route (3)
# are no research targets (dosage_food_basic.md).
NOT_RESEARCHED_HEADINGS = {'pharmacodynamics': (PRECLINICAL_FINDINGS,), 'basic_pharmacology': (2, 3)}


def preclinical_finding_problems(doc):
    """Decision record 0003, pharmacodynamics P2: a research row at Preclinical Pharmacological Findings
    (pharmacodynamics 13) is refused; an animal or laboratory finding is an experimental_pharmacology row (the activity
    as its heading; model, preparation, dose and result in the note), and an interaction still needs a source that
    states it (0002, E15.4): (path, message)."""
    return [('pharmacodynamics[%d]' % i, 'Preclinical Pharmacological Findings (heading 13) is not researched: write '
             'the finding as an experimental_pharmacology row (decision record 0003, pharmacodynamics P2)')
            for i, row in enumerate(php.values(doc['pharmacodynamics']))
            if php.intval(row['index_sort']) == PRECLINICAL_FINDINGS]


def pharmacovigilance_table_problems(doc):
    """Decision record 0002, E14.6 (ticket 05): Side effects (0), Other ADRs (1), Contraindicated in / with (3, 4),
    Precautions in diseases / with other medicines (5, 6), Pregnancy (7) and Breast-feeding (8) are tables."""
    return table_problems(doc, 'pharmacovigilance')


# ---- decision record 0003, §15 (ai_research/decisions/0003-context/pharmacovigilance.md) -------------------------

PREGNANCY, BREAST_FEEDING = 7, 8
# P9: a pregnancy letter (US FDA legacy A, B, C, D, X; TGA A, B1, B2, B3, C, D, X) is written "Category C"; anything
# else that is only such a letter ("C", "category c", "Pregnancy category D", "Cat. X") is refused with that fix
PREGNANCY_LETTER = regex.compile(r'(?:(?:US\s+)?(?:FDA\s+)?(?:pregnancy\s+)?(?:category|cat\.?)\s*)?([ABCDX][1-3]?)',
                                 regex.IGNORECASE)
# ... and a Hale's lactation risk level "L1" to "L5" ("l3", "L 3", "L-4", "Lactation risk category L2" are refused)
HALE_LEVEL = regex.compile(r'(?:(?:lactation\s+)?(?:risk\s+)?(?:category\s+)?)L\s*-?\s*([1-5])', regex.IGNORECASE)
CATEGORY_RULE = 'decision record 0003, 0003-context/pharmacovigilance.md'


def pharmacovigilance_category_problems(doc):
    """P8, P9: Pregnancy (7) and Breast-feeding (8) rows. A letter category is written "Category C", a Hale's level
    "L3"; a row is a classification system or a human study, never an animal or laboratory study (those findings go
    under Toxicity / Over dose): (path, message)."""
    problems = []
    for i, row in enumerate(php.values(doc['pharmacovigilance'])):
        if php.intval(row['index']) not in (PREGNANCY, BREAST_FEEDING):
            continue
        path = 'pharmacovigilance[%d]' % i
        category = php.trim(php.strval(row.get('category')))
        letter = PREGNANCY_LETTER.fullmatch(category)
        level = HALE_LEVEL.fullmatch(category)
        if letter and category != 'Category ' + letter.group(1).upper():
            problems.append((path + '.category', 'a pregnancy letter is written "Category %s", got "%s" (%s, P9)'
                             % (letter.group(1).upper(), category, CATEGORY_RULE)))
        elif level and category != 'L' + level.group(1):
            problems.append((path + '.category', 'a Hale\'s level is written "L%s", got "%s" (%s, P9)'
                             % (level.group(1), category, CATEGORY_RULE)))
        said = php.strval(row['sub_heading']) + ' ' + category
        if ANIMAL_LAB_WORDS.search(said):
            problems.append((path, 'a Pregnancy or Breast-feeding row is a classification system or a human study; an '
                                   'animal or laboratory finding goes under 2 Toxicity / Over dose (%s, P8; decision '
                                   'record 0001, D2)' % CATEGORY_RULE))
    return problems


# P6: the table headings whose journal-article sources carry an evidence label
EVIDENCE_HEADINGS = (0, 1, 3, 4, 5, 6, 7, 8)
LEADING_LABEL = regex.compile(r'\([^()]{1,40},\s*Level\s*[^()]{0,6}\)')


def pharmacovigilance_evidence_problems(doc):
    """P6: on a pharmacovigilance table row, a journal article (a PubMed, PMC or DOI source, on the row or its notes)
    starts with its evidence label with the OCEBM level of its study type: "(SR/MA, Level 1a) J Hypertens 2017, PMID
    28660884". Monographs and safety databases keep their short names: (path, message)."""
    from .general_rules import _is_article, evidence_label_problem
    problems = []
    for i, row in enumerate(php.values(doc['pharmacovigilance'])):
        if php.intval(row['index']) not in EVIDENCE_HEADINGS:
            continue
        path = 'pharmacovigilance[%d]' % i
        found = [('%s.sources[%d]' % (path, j), s) for j, s in enumerate(php.values(row.get('sources') or []))]
        for k, nt in enumerate(php.values(row.get('notes') or [])):
            found += [('%s.notes[%d].sources[%d]' % (path, k, j), s) for j, s in enumerate(php.values(nt.get('sources') or []))]
        for where, source in found:
            if not _is_article(source.get('url')):
                continue
            label = php.trim(php.strval(source.get('label')))
            m = LEADING_LABEL.match(label)
            if not m:
                problems.append((where, 'a journal article on a pharmacovigilance table row starts with its evidence '
                                        'label, e.g. "(SR/MA, Level 1a) J Hypertens 2017, PMID 28660884", got "%s" '
                                        '(%s, P6)' % (label, CATEGORY_RULE)))
                continue
            message = evidence_label_problem(m.group(0))
            if message:
                problems.append((where, message))
    return problems


# P12: no row cites another row ("rows 5-7", "row 3", "Part 2, Section 14"): each row has its own source
ROW_REFERENCE = regex.compile(r'(?<![\p{L}])(?:rows?\s+\d+(?:\s*[-\u2013,]\s*\d+)*|part\s+\d+\s*,\s*section\s+\d+)(?![\p{L}])',
                              regex.IGNORECASE)


def row_reference_problems(doc):
    """P12: a pharmacovigilance cell, note or source label that points at other rows: (path, message)."""
    from .wording import content_cells
    problems = []
    message = ('each row has its own source and says it itself; it never points at other rows (%s, P12)'
               % CATEGORY_RULE)
    for path, text in content_cells(doc):
        if path.startswith('pharmacovigilance[') and ROW_REFERENCE.search(text):
            problems.append((path, message))
    for i, row in enumerate(php.values(doc['pharmacovigilance'])):
        found = [('pharmacovigilance[%d].sources[%d]' % (i, j), s) for j, s in enumerate(php.values(row.get('sources') or []))]
        for k, nt in enumerate(php.values(row.get('notes') or [])):
            found += [('pharmacovigilance[%d].notes[%d].sources[%d]' % (i, k, j), s)
                      for j, s in enumerate(php.values(nt.get('sources') or []))]
        problems += [(where, message) for where, s in found if ROW_REFERENCE.search(php.strval(s.get('label')))]
    return problems


def not_stated_problems(doc):
    """Decision record 0002, E15.2: a research file leaves a Severity or Advice its source does not state empty; only
    the validation writes "Not stated", once the validator read the row's source and it states none: (path, message)."""
    problems = []
    for key in ('pharmacodynamics', 'pharmacovigilance'):
        for i, row in enumerate(php.values(doc[key])):
            for col in ('severity', 'advice'):
                if php.trim(php.strval(row.get(col))) == NOT_STATED:
                    problems.append(('%s[%d].%s' % (key, i, col), 'leave it empty: the validator writes "%s" once it '
                                     'read the row\'s source and the source states none (decision record 0002, E15.2)'
                                     % NOT_STATED))
    return problems


# Decision record 0001, D1: an interaction found only in animal or lab (in vitro) studies may be shown, with this
# exact label in its note (the Notes column of the interaction table).
ANIMAL_LAB_LABEL = 'Possible interaction, based on animal/lab study only'
# words that say a note rests on animal or lab data; such an interaction note must carry the label
ANIMAL_LAB_WORDS = regex.compile(r'(?<![\p{L}])(?:animals?|rats?|mice|mouse|rabbits?|dogs?|in[ -]vitro|in[ -]vivo|'
                                 r'preclinical|laboratory|lab)(?![\p{L}])', regex.IGNORECASE)


def interaction_label_problems(doc):
    """Drug and food interaction notes (pharmacodynamics 6, 7) resting on animal or lab data without D1's exact label,
    or with an older or misspelt form of it: (path, message)."""
    problems = []
    for i, row in enumerate(php.values(doc['pharmacodynamics'])):
        if php.intval(row['index_sort']) not in INTERACTION_HEADINGS:
            continue
        for j, note in enumerate(php.values(row['notes'])):
            text = php.trim(php.html_entity_decode(php.strip_tags(note['html'])))
            if text == '' or ANIMAL_LAB_LABEL in text:
                continue
            path = 'pharmacodynamics[%d].notes[%d]' % (i, j)
            if regex.search(r'(?:possible|potential)\s+interaction', text, regex.IGNORECASE) or ANIMAL_LAB_WORDS.search(text):
                problems.append((path, 'an interaction based on animal or lab data must carry the exact label "%s" '
                                       '(decision record 0001, D1)' % ANIMAL_LAB_LABEL))
        # decision record 0002, E14.6: a Mechanism cell resting on animal or lab data needs the label in a note
        mechanism = php.strval(row.get('mechanism'))
        labelled = any(ANIMAL_LAB_LABEL in php.html_entity_decode(php.strip_tags(nt['html']))
                       for nt in php.values(row['notes']))
        if ANIMAL_LAB_WORDS.search(mechanism) and not labelled:
            problems.append(('pharmacodynamics[%d].mechanism' % i, 'an interaction based on animal or lab data must carry '
                             'the exact label "%s" in its note (decision record 0001, D1)' % ANIMAL_LAB_LABEL))
    return problems


def dosage_form_problems(doc):
    """Company of a dosage form "Generic", "OTC", "POM" or empty, of a food form "Generic" or empty, the product's
    generic name in its own column (decision record 0003, Dosage forms and Food forms, replacing E14.5); one row per
    dosage form, part used and company (replacing 0001, D6): (path, message)."""
    from .clean import COMPANY_FIELDS, COMPANY_VALUES, GENERIC_PRODUCT
    problems = []
    for key, field in COMPANY_FIELDS.items():
        allowed = ', '.join('"%s"' % v for v in COMPANY_VALUES[key][:-1])
        allowed = (allowed + ' or ' if allowed else '') + '"%s"' % COMPANY_VALUES[key][-1]
        for i, row in enumerate(php.values(doc[key])):
            company = php.trim(row[field])
            if company != '' and company not in COMPANY_VALUES[key]:
                problems.append(('%s[%d].%s' % (key, i, field), 'write %s, or leave it empty, never a company name '
                                 '(decision record 0003, %s)' % (allowed, 'Dosage forms' if key == 'dosage_forms'
                                                                 else 'Food forms')))
    not_a_name = (GENERIC_PRODUCT,) + tuple(v for values in COMPANY_VALUES.values() for v in values)
    seen = {}
    for i, row in enumerate(php.values(doc['dosage_forms'])):
        path = 'dosage_forms[%d]' % i
        name = php.trim(row['brand_name'])
        if name == '' or name in not_a_name:
            problems.append((path + '.brand_name', 'write the product\'s generic name (e.g. "Almond oil"), never a brand, '
                             'a company or "%s" (decision record 0003, Dosage forms)' % '", "'.join(not_a_name[:4])))
        form = php.strtolower(php.trim(row['dosage_form']))
        key = (form, php.strtolower(php.trim(row['part_used'])), php.strtolower(php.trim(row['company'])))
        if form != '' and key in seen:
            problems.append((path, 'a second "%s" row of the same part used and company (first: dosage_forms[%d]): one row '
                             'per dosage form, part used and company (decision record 0003, Dosage forms)'
                             % (php.trim(row['dosage_form']), seen[key])))
        seen.setdefault(key, i)
    return problems


def basic_pharmacology_problems(doc):
    """Decision record 0003, Basic pharmacology (B1): the AI writes General Details (0) and Therapeutic Category (1);
    the dosage and the route of administration are in Dosage forms: (path, message)."""
    problems = []
    for i, row in enumerate(php.values(doc['basic_pharmacology'])):
        if php.intval(row['index_sort']) not in (0, 1):
            problems.append(('basic_pharmacology[%d]' % i, 'write General Details (0) and Therapeutic Category (1) only: '
                             'the dosage and the route of administration are given in Dosage forms (decision record 0003, '
                             'Basic pharmacology)'))
    return problems


# Decision record 0002, E15.6 (replacing E14.9's "main = named after the Drug" and its minor-ingredient note): the
# classification is its own field, never a note
CLASSIFICATION_NOTE = regex.compile(r'^\s*(?:Main|Minor)[ -]ingredient\b', regex.IGNORECASE)


def _plain(html):
    return php.trim(php.html_entity_decode(php.strip_tags(php.strval(html))))


def formulation_problems(doc):
    """Decision record 0002, E15.6: every formulation is Main, Minor or Unclassified, Main or Minor only with a source
    that states it (classification_source), and separately Named after the Drug or Contains it as an ingredient; in
    each system Main first, then Unclassified, then Minor; no "Minor ingredient" note (E14.9's, replaced): (path,
    message)."""
    problems = []
    last = {}   # system => (rank, index) of its last row
    for i, row in enumerate(php.values(doc['important_formulations'])):
        path = 'important_formulations[%d]' % i
        classification = php.trim(php.strval(row.get('classification')))
        sources = php.values(row.get('classification_source') or [])
        if classification not in CLASSIFICATIONS:
            problems.append((path + '.classification', 'write %s: Main or Minor only when a source states it, '
                             'otherwise %s, never from the name or popularity (decision record 0002, E15.6)'
                             % (', '.join(CLASSIFICATIONS), UNCLASSIFIED)))
        elif stated_classification(classification, sources) != classification:
            problems.append((path + '.classification_source', '%s needs the source that states it in '
                             'classification_source; with none the formulation is %s (decision record 0002, E15.6)'
                             % (classification, UNCLASSIFIED)))
        elif classification == UNCLASSIFIED and sources:
            problems.append((path + '.classification_source', 'an %s formulation has no classification source: write '
                             'Main or Minor as the source states it, or leave the source out (decision record 0002, '
                             'E15.6)' % UNCLASSIFIED))
        if php.trim(php.strval(row.get('relationship'))) not in RELATIONSHIPS:
            problems.append((path + '.relationship', 'write "%s" or "%s" (decision record 0002, E15.6)' % RELATIONSHIPS))
        for n, nt in enumerate(php.values(row['notes'])):
            if CLASSIFICATION_NOTE.match(_plain(nt['html'])):
                problems.append(('%s.notes[%d]' % (path, n), 'the classification is the classification field, not a '
                                 'note (decision record 0002, E15.6, replacing E14.9\'s "Minor ingredient" note)'))
        if classification in CLASSIFICATIONS:
            system = php.trim(row['system_of_medicine'])
            rank = CLASSIFICATIONS.index(classification)
            if system in last and last[system][0] > rank:
                problems.append((path, 'a %s formulation after a %s one (important_formulations[%d]): in each system '
                                 '%s (decision record 0002, E15.6)' % (classification, CLASSIFICATIONS[last[system][0]],
                                                                       last[system][1], ', then '.join(CLASSIFICATIONS))))
            else:
                last[system] = (rank, i)
    return problems


# Decision record 0002, E14.10: a lab value from a published analysis (no pharmacopoeia among its sources) carries the
# note "Measured in one sample, <study>", is never written as a limit, and follows its type's pharmacopoeia limits.
MEASURED_LABEL = 'Measured in one sample, '
MEASURED_NOTE = regex.compile(r'^\s*%s\s*\S' % regex.escape(MEASURED_LABEL.strip()), regex.IGNORECASE)
LIMIT_WORDING = regex.compile(r'\b(?:not (?:more|less) than|NMT|NLT|at (?:least|most))\b'
                              r'|[<>≤≥]', regex.IGNORECASE)
PHARMACOPOEIA = regex.compile(r'pharmacop[oe]?eia', regex.IGNORECASE)


def is_pharmacopoeia_source(source):
    """A pharmacopoeia cited as the book: a library volume (decision record 0002, E13) or a label naming one."""
    return php.trim(php.strval(source.get('library'))) != '' or bool(PHARMACOPOEIA.search(php.strval(source.get('label'))))


def lab_value_problems(doc):
    """Decision record 0002, E14.10: measured lab values labelled, never limits, after the pharmacopoeia limits of
    their Heading and Subheading (decision record 0003, Lab values, L9): (path, message). A row noted "General limit for
    all herbal drugs" (L8) is a limit."""
    from .lab_values import is_general_limit
    problems = []
    first_measured = {}   # (Heading, Subheading) => index of its first measured row
    for i, row in enumerate(php.values(doc['lab_values'])):
        path = 'lab_values[%d]' % i
        kind = (php.trim(php.strval(row.get('type'))), php.trim(php.strval(row.get('sub_heading'))))
        cited = php.values(row['sources']) + [s for nt in php.values(row['notes']) for s in php.values(nt['sources'])]
        if is_general_limit(row) or any(is_pharmacopoeia_source(s) for s in cited):
            if kind in first_measured:
                problems.append((path, 'a pharmacopoeia limit after a measured value of the same Heading and Subheading '
                                 '(lab_values[%d]): pharmacopoeia limits come first (decision record 0002, E14.10)'
                                 % first_measured[kind]))
            continue
        first_measured.setdefault(kind, i)
        if not any(MEASURED_NOTE.match(_plain(nt['html'])) for nt in php.values(row['notes'])):
            problems.append((path, 'no pharmacopoeia gives this value: add the note "%s<study>" naming the published '
                             'analysis (decision record 0002, E14.10)' % MEASURED_LABEL))
        found = LIMIT_WORDING.search(php.strval(row['reference_value']))
        if found:
            problems.append((path + '.reference_value', '"%s": a measured value is never written as a limit; give the '
                             'value the study measured (decision record 0002, E14.10)' % found.group(0)))
    return problems


def off_list_name_sources(names, allowlist):
    """Name sources that are not on the allowlist's name_sources: a list of (path, url)."""
    off = []
    for lang, lst in php.items(names):
        for i, n in enumerate(php.values(lst)):
            for s in php.values(n['sources']):
                if php.trim(s['url']) == '' and s.get('library') is not None:
                    continue  # the API monograph (a library volume) is a name source
                listed = any(url_on(s['url'], d) for d in allowlist['name_sources'])
                if not listed and source_counts(s, '', allowlist, 'names'):
                    off.append(('names.%s[%d]' % (lang, i), s['url']))
    return off


# ---- decision record 0002 ------------------------------------------------------------------------

def _url_key(url):
    """A source url compared loosely: no scheme, no "www.", no trailing slash, lower case."""
    u = php.strtolower(php.trim(php.strval(url)))
    u = regex.sub(r'^https?://(www\.)?', '', u)
    return u.rstrip('/')


def _row_urls(row):
    urls = {_url_key(s['url']) for s in php.values(row.get('sources') or []) if php.trim(s['url']) != ''}
    for notes_key in ('notes', 'additional_notes'):
        for nt in php.values(row.get(notes_key) or []):
            urls |= {_url_key(s['url']) for s in php.values(nt.get('sources') or []) if php.trim(s['url']) != ''}
    return urls


def human_study_problems(doc):
    """E6.1: every human study cited in clinical pharmacology also gives a Pharmacological medical use (a
    medical_uses row of medical_use_type 1 citing the same article): (path, message)."""
    pharmacological = set()
    for row in php.values(doc['medical_uses']):
        if php.intval(row.get('medical_use_type')) == 1:
            pharmacological |= _row_urls(row)
    problems = []
    for i, row in enumerate(php.values(doc['clinical_pharmacology'])):
        for url in sorted(_row_urls(row)):
            if url not in pharmacological:
                problems.append(('clinical_pharmacology[%d]' % i, 'the human study %s has no Pharmacological medical use: add a '
                                 'medical_uses row (medical_use_type 1) for the condition it treated, citing it (decision record '
                                 '0002, E6.1)' % url))
    return problems


# Parts of a plant (parts_used.part), singular, and the words that name them.
PARTS = {'root': 'Root', 'roots': 'Root', 'rhizome': 'Rhizome', 'rhizomes': 'Rhizome', 'stem': 'Stem', 'stems': 'Stem',
         'leaf': 'Leaf', 'leaves': 'Leaf', 'fruit': 'Fruit', 'fruits': 'Fruit', 'seed': 'Seed', 'seeds': 'Seed',
         'kernel': 'Seed', 'kernels': 'Seed', 'flower': 'Flower', 'flowers': 'Flower', 'bark': 'Bark', 'stem bark': 'Bark',
         'whole plant': 'Whole plant'}
_PART_WORD = regex.compile(r'(?<![\p{L}])(stem bark|whole plant|roots?|rhizomes?|stems?|leaf|leaves|fruits?|seeds?|kernels?|'
                           r'flowers?|bark)(?![\p{L}])', regex.IGNORECASE)
# in pharmacology text a part counts only when it names a preparation: "flower extract", "seed oil"
_PART_PREPARATION = regex.compile(r'(?<![\p{L}])(stem bark|whole plant|roots?|rhizomes?|stems?|leaf|leaves|fruits?|seeds?|'
                                  r'kernels?|flowers?|bark)(?:\s+\p{L}+)?\s+(?:extracts?|powder|decoction|oil|juice|paste|'
                                  r'infusion|fractions?)(?![\p{L}])', regex.IGNORECASE)
PART_FIELDS = {'natural_content': 'parts_used', 'medical_uses': 'part', 'dosage_forms': 'part_used',
               'food_forms': 'parts_used', 'important_formulations': 'parts_used', 'lab_values': 'part_used'}


def part_problems(doc, admin_parts=()):
    """E6.2: every plant part a row or a study names appears in parts_used (this file's, or the admin's for an
    existing Drug): (path, message)."""
    have = {php.strtolower(php.trim(row.get('part') or '')) for row in php.values(doc['parts_used'])}
    have |= {php.strtolower(php.trim(p)) for p in admin_parts}
    named = {}
    for key, field in PART_FIELDS.items():
        for i, row in enumerate(php.values(doc[key])):
            for m in _PART_WORD.finditer(php.strval(row.get(field))):
                named.setdefault(PARTS[m.group(1).lower()], '%s[%d].%s' % (key, i, field))
    for key in ('experimental_pharmacology', 'clinical_pharmacology'):
        for i, row in enumerate(php.values(doc[key])):
            text = ' '.join([php.strval(row.get('heading'))] + [php.html_entity_decode(php.strip_tags(nt['html']))
                                                                  for nt in php.values(row.get('notes') or [])])
            for m in _PART_PREPARATION.finditer(text):
                named.setdefault(PARTS[m.group(1).lower()], '%s[%d]' % (key, i))
    return [(path, 'names the part "%s", which has no parts_used row: add it with its source (decision record 0002, E6.2)'
             % part) for part, path in named.items() if part.lower() not in have]


def classical_source_problems(doc):
    """E6.3: a Classical medical use cites a classical source first: a volume of the library (API ...), a classical
    text cited by name (no url), or the Pharmacopoeia Commission's own site. A modern review is not one: (path, message)."""
    problems = []
    for i, row in enumerate(php.values(doc['medical_uses'])):
        if php.intval(row.get('medical_use_type')) != 0 or not php.values(row['sources']):
            continue
        first = php.values(row['sources'])[0]
        url = php.trim(first['url'])
        if url == '' or url_on(url, 'pcimh.gov.in'):
            continue
        problems.append(('medical_uses[%d]' % i, 'a Classical indication must cite a classical source first (the library\'s '
                         'pharmacopoeia, or a classical text by name), not %s: a use a modern review only mentions goes in the '
                         'notes or, with a human study, under Pharmacological (decision record 0002, E6.3)' % url))
    return problems


ISOLATED_LABEL = 'isolated compound, not the crude drug'


def isolated_compound_problems(doc):
    """E7: isolated-compound evidence is allowed only in natural contents and experimental pharmacology.
    Decision record 0003, section 13 (the owner, 21 Dec 2026): and on a pharmacokinetics row whose subject is a
    phytochemical, which may rest on the compound given on its own; a "Whole drug" row never may, because a value
    from an isolated compound is never transferred to the whole herbal drug."""
    problems = []
    for key in ('medical_uses', 'pharmacokinetics', 'pharmacodynamics', 'pharmacovigilance', 'clinical_pharmacology'):
        for i, row in enumerate(php.values(doc[key])):
            if key == 'pharmacokinetics' and not _is_whole_drug(php.strval(row.get('subject'))):
                continue
            for j, nt in enumerate(php.values(row.get('notes') or [])):
                if ISOLATED_LABEL in php.strtolower(php.html_entity_decode(php.strip_tags(nt['html']))):
                    problems.append(('%s[%d].notes[%d]' % (key, i, j), 'an isolated compound\'s data belong only in natural_content '
                                     'or experimental_pharmacology, never in %s (decision record 0002, E7)' % key))
    return problems


# E9: food products go in food_forms, not dosage_forms.
_FOOD_WORDS = regex.compile(r'(?<![\p{L}])(milk|flour|butter|flakes?|roasted|blanched|snacks?|cookies?|bars?)(?![\p{L}])',
                            regex.IGNORECASE)


def food_in_dosage_problems(doc):
    problems = []
    for i, row in enumerate(php.values(doc['dosage_forms'])):
        for field in ('dosage_form', 'form_used_inside', 'content_specification'):
            m = _FOOD_WORDS.search(php.strval(row.get(field)))
            if m:
                problems.append(('dosage_forms[%d].%s' % (i, field), '"%s" is a food product: it goes in food_forms; dosage_forms '
                                 'holds medicinal preparations (decision record 0002, E9)' % m.group(1)))
                break
    return problems


LEAD_OUTCOMES = ('row', 'searched')


def lead_problems(doc, has_reference):
    """E8: with a reference page, every lead it gives ends as a row (its path) or a searched note: (path, message)."""
    leads = php.values(doc.get('leads') or [])
    if not has_reference:
        return []
    if not leads:
        return [('leads', 'a reference page exists for this Drug (ai_research/reference/): list its items as leads, each '
                          'ending as a row or a searched note (decision record 0002, E8)')]
    from .validation import claims
    paths = {c['path'] for c in claims(doc)}
    problems = []
    for i, lead in enumerate(leads):
        path = 'leads[%d]' % i
        if lead.get('outcome') == 'row':
            if php.strval(lead.get('path')) not in paths:
                problems.append((path, 'lead "%s" says row, but %s is not a row of this file' % (lead.get('item'), lead.get('path'))))
        elif php.trim(php.strval(lead.get('note'))) == '':
            problems.append((path, 'lead "%s" was not written as a row: say what was searched and why nothing qualified'
                             % lead.get('item')))
    return problems


# Decision record 0002, E12: an absence ("Not listed", "Not evaluated") or a status nobody found ("Not retrieved")
# is never a legal status row: the researcher writes a searched line instead.
ABSENCE = re.compile(r'^\s*((not\s+(yet\s+)?(listed|evaluated|assessed|included|retrieved|found|available|stated|known)'
                     r'|unlisted|unknown|no\s+(data|information|listing|record)|n/?a)\b|-+\s*$)',
                     re.IGNORECASE | re.ASCII)

# Decision record 0002, E12: a classification names its authority and is stated on that authority's own readable
# source: (authority pattern, sites, what the error names). The IUCN category is read through GBIF (the Red List site
# cannot be read); CITES may stand on any counting source that states a listing (a paper, the appendices PDF). Each
# authority is known by its full name, as E14.12 has the cell write it, and by its abbreviation.
OFFICIAL_SOURCES = (
    (re.compile(r'\bIUCN\b|International\s+Union\s+for\s+(the\s+)?Conservation\s+of\s+Nature', re.IGNORECASE),
     ('gbif.org',), 'IUCN Red List category via GBIF'),
    (re.compile(r'\b(FDA|GRAS)\b|21\s*CFR|Food\s+and\s+Drug\s+Administration|Generally\s+recogni[sz]ed\s+as\s+safe',
                re.IGNORECASE), ('ecfr.gov',), 'US FDA GRAS (eCFR, 21 CFR 182/184)'),
    (re.compile(r'\b(EMA|HMPC)\b|European\s+Medicines\s+Agency|Committee\s+on\s+Herbal\s+Medicinal\s+Products',
                re.IGNORECASE), ('ema.europa.eu',), 'EMA/HMPC'),
    (re.compile(r'\bFSSAI\b|Food\s+Safety\s+and\s+Standards\s+Authority', re.IGNORECASE), ('fssai.gov.in',), 'FSSAI'),
    (re.compile(r'Drugs\s+(and|&)\s+Cosmetics|Schedule\s+E\s*\(?1\)?', re.IGNORECASE), ('cdsco.gov.in',),
     'Drugs and Cosmetics Rules (CDSCO)'),
)
GBIF = 'gbif.org'


def legal_status_sources(row):
    """A legal status row's sources: its own and its notes' (the status is stated in either)."""
    sources = list(php.values(row['sources']))
    for nt in php.values(row['notes']):
        sources += php.values(nt['sources'])
    return sources


def legal_status_problems(doc):
    """[(path, message)]: decision record 0002, E12."""
    problems = []
    for i, row in enumerate(php.values(doc['legal_status'])):
        path = 'legal_status[%d]' % i
        if ABSENCE.search(row['legal_status']) or php.trim(row['legal_status']) == '':
            problems.append((path, '"%s" (%s) is not a status a source states: leave the row out and write a searched '
                                   'line saying what was searched (E12)' % (row['legal_status'], row['authority'])))
            continue
        urls = [s['url'] for s in legal_status_sources(row)]
        text = row['authority'] + ' ' + row['legal_status']
        official = [(sites, name) for pattern, sites, name in OFFICIAL_SOURCES if pattern.search(text)]
        for sites, name in official:
            if not any(url_on(u, site) for u in urls for site in sites):
                problems.append((path, '%s must cite %s (%s), the official source that states it; with none, leave the '
                                       'row out and write a searched line (E12)' % (name, ' or '.join(sites), row['authority'])))
        if any(url_on(u, GBIF) for u in urls) and not any(GBIF in sites for sites, _ in official):
            problems.append((path, 'GBIF (%s) counts only for the IUCN Red List category, and this row is %s (E12)'
                                   % (GBIF, row['authority'])))
    return problems


def natural_content_note_problems(doc, admin_has_note=False, admin_has_rows=False):
    """[(path, message)]: decision record 0002, E14.2: a Drug with natural contents (this file's or, for a Drug the
    demo already has, the admin's) has a Natural contents general note (the admin's counts)."""
    has_rows = admin_has_rows or php.truthy(doc['natural_content'])
    if admin_has_note or not has_rows or has_text(doc['natural_content_notes']):
        return []
    return [('natural_content_notes', 'the Drug has natural contents but no Natural contents general note: write a '
                                      'short note on what the signature compounds are and how content varies with '
                                      'species, origin and processing, heading "General note" (decision record 0002, '
                                      'E14.2)')]


def medical_uses_note_problems(doc, admin_has_note=False, admin_has_uses=False):
    """[(path, message)]: decision record 0002, E14.3: a Drug with medical uses (this file's or, for a Drug the demo
    already has, the admin's) has a Medical uses general note (the admin's counts)."""
    has_uses = admin_has_uses or php.truthy(doc['medical_uses'])
    if admin_has_note or not has_uses or has_text(doc['medical_uses_notes']):
        return []
    return [('medical_uses_notes', 'the Drug has medical uses but no Medical uses general note: write a short summary '
                                   'of the evidence and the traditional view, heading "General note" '
                                   '(decision record 0002, E14.3)')]
