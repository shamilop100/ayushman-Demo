"""Research rules the gate (check_research.py) and the validation step share:
 - research targets: sections every Drug's research must attempt (ticket 13);
 - names: the sites a name may come from and how it is written (tickets 14, 21).
"""
import regex

from . import php
from .clean import source_counts, url_on
from .export import has_heading

# Sections that must be researched; left empty, they need a `searched` line saying what was searched.
TARGETS = ('parts_used', 'basic_pharmacology', 'lab_values', 'important_formulations',
           'dosage_forms', 'pharmacovigilance', 'pharmacodynamics', 'food_forms', 'clinical_pharmacology')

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


def unexplained_targets(doc, only_these=None, filled_headings=None):
    """Empty research targets with no (non-blank) `searched` line.
    only_these: for an existing Drug, the sections empty in the demo (others are not researched);
    filled_headings: for an existing Drug, the headings it has rows at (a heading target it has is not researched)."""
    explained = set()
    for s in php.values(doc.get('searched') or []):
        if php.trim(s['note']) != '':
            explained.add(s['section'])
    missing = [key for key in TARGETS
               if target_empty(doc, key) and key not in explained and (only_these is None or key in only_these)]
    for target, (section, index) in HEADING_TARGETS.items():
        in_demo = only_these is not None and index in [php.intval(i) for i in (filled_headings or {}).get(section, [])]
        if target_empty(doc, target) and target not in explained and not in_demo:
            missing.append(target)
    return missing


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


# Ticket 20: a medical use's reference (its first source's label) starts with the evidence level, " · ",
# and for a classical indication the system of medicine, " · ": "RCT · J Ethnopharmacol 2020, PMID 31883475",
# "Classical · Ayurveda · Ayurvedic Pharmacopoeia of India, Part I, Vol. III, p. 131".
LABEL_SEPARATOR = ' · '
HUMAN_LEVELS = ('SR/MA', 'RCT', 'Cohort', 'Case report')
EXPERIMENTAL_LEVELS = ('Animal', 'In vitro')
CLASSICAL_LEVEL = 'Classical'
EVIDENCE_LEVELS = HUMAN_LEVELS + EXPERIMENTAL_LEVELS + (CLASSICAL_LEVEL,)
SYSTEMS = ('Ayurveda', 'Siddha', 'Unani', 'Homeopathy')


def evidence_level(label):
    """The evidence level a reference label starts with ("RCT" for "RCT · J Ethnopharmacol 2020 ..."), or ''."""
    parts = label.split(LABEL_SEPARATOR)
    return parts[0] if len(parts) > 1 and parts[0] in EVIDENCE_LEVELS else ''


def medical_use_reference_problems(doc):
    """Medical uses whose reference does not carry its evidence level (and system), or that are not human
    evidence where they must be: a list of (path, message)."""
    problems = []
    for i, row in enumerate(php.values(doc['medical_uses'])):
        sources = php.values(row['sources'])
        if not sources:
            continue
        label = sources[0]['label']
        parts = label.split(LABEL_SEPARATOR)
        level = evidence_level(label)
        path = 'medical_uses[%d]' % i
        if level == '':
            problems.append((path, 'the reference "%s" must start with its evidence level (%s) and "%s", e.g. "RCT%sJ Ethnopharmacol 2020, PMID 31883475"'
                             % (label, ', '.join(HUMAN_LEVELS + (CLASSICAL_LEVEL,)), LABEL_SEPARATOR, LABEL_SEPARATOR)))
        elif level in EXPERIMENTAL_LEVELS:
            problems.append((path, 'an %s study is not a medical use (human evidence only): it belongs in experimental_pharmacology'
                             % level.lower()))
        elif row['medical_use_type'] == 0 and (level != CLASSICAL_LEVEL or len(parts) < 3 or parts[1] not in SYSTEMS):
            problems.append((path, 'a classical indication\'s reference must start with "Classical%s<system>%s" (system: %s), got "%s"'
                             % (LABEL_SEPARATOR, LABEL_SEPARATOR, ', '.join(SYSTEMS), label)))
        elif row['medical_use_type'] == 1 and level not in HUMAN_LEVELS:
            problems.append((path, 'a pharmacological study must be human evidence (%s), got "%s"' % (', '.join(HUMAN_LEVELS), level)))
    return problems


# Ticket 20: pharmacology blocks say whether they describe the whole drug or a named phytochemical, and
# interaction (pharmacodynamics 6 Drug Interactions, 7 Food Interaction) and pharmacovigilance rows name
# their item (the interacting drug or food, the side effect, ...) in sub_heading.
SUBJECT_SECTIONS = ('pharmacokinetics', 'pharmacodynamics', 'pharmacovigilance')
INTERACTION_HEADINGS = (6, 7)
# "Whole drug:" or a phytochemical's name ("Cyperene:", "1,8-cineole:", "alpha-cyperone:"), then a space; a link
# ("https:") or a study description ("In rats (200 mg/kg):") is not a subject.
SUBJECT = regex.compile(r"(?:Whole drug|[\p{L}\p{N}][\p{L}\p{N} ,'-]{0,79}):\s")


def pharmacology_block_problems(doc):
    """Pharmacology notes that do not start with what they describe, and rows without their item: (path, message)."""
    problems = []
    for key in SUBJECT_SECTIONS:
        for i, row in enumerate(php.values(doc[key])):
            path = '%s[%d]' % (key, i)
            named = key == 'pharmacovigilance' or (key == 'pharmacodynamics' and php.intval(row['index_sort']) in INTERACTION_HEADINGS)
            if named and php.trim(row['sub_heading']) == '':
                what = 'interacting drug or food' if key == 'pharmacodynamics' else 'item (side effect, contraindication, ...)'
                problems.append((path, 'give the %s in sub_heading, one per row' % what))
            for j, note in enumerate(php.values(row['notes'])):
                text = php.trim(php.html_entity_decode(php.strip_tags(note['html'])))
                if text != '' and not SUBJECT.match(text):
                    problems.append(('%s.notes[%d]' % (path, j), 'start the note with what it describes: "Whole drug:" or '
                                     '"<phytochemical>:", e.g. "Whole drug: ..." or "Cyperene: ..."'))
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
    return problems


def dosage_form_problems(doc):
    """D6: no company or brand names, every dosage form a generic product, one row per dosage form: (path, message)."""
    from .clean import GENERIC_PRODUCT
    problems = []
    seen = {}
    for i, row in enumerate(php.values(doc['dosage_forms'])):
        path = 'dosage_forms[%d]' % i
        if php.trim(row['company']) != '':
            problems.append((path + '.company', 'leave company empty: no company names (decision record 0001, D6)'))
        if php.trim(row['brand_name']) != GENERIC_PRODUCT:
            problems.append((path + '.brand_name', 'write "%s", never a brand (decision record 0001, D6)' % GENERIC_PRODUCT))
        form = php.strtolower(php.trim(row['dosage_form']))
        if form != '' and form in seen:
            problems.append((path, 'a second "%s" row (first: dosage_forms[%d]): one row per dosage form (decision record 0001, D6)'
                             % (php.trim(row['dosage_form']), seen[form])))
        seen.setdefault(form, i)
    for i, row in enumerate(php.values(doc['food_forms'])):
        if php.trim(row['company_name']) != '':
            problems.append(('food_forms[%d].company_name' % i, 'leave company_name empty: no company names (decision record 0001, D6)'))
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
