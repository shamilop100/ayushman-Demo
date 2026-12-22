"""Drug JSON (format v1) export: raw demo DB rows for one Drug -> Drug JSON document.
The contract is ai_research/schema/drug.schema.json. Pure functions, no database.
"""
import re

from . import php

FORMAT_VERSION = 1

# Name languages kept under "names" (language 1, Scientific, lives in drug.scientific_name/synonyms).
NAME_LANGUAGES = (0, 2, 3, 4, 5, 6)

# Section keys of a Drug JSON document, in schema order.
SECTIONS = ('description', 'parts_used', 'adulterants', 'natural_content', 'natural_content_notes', 'medical_uses',
            'medical_uses_notes', 'experimental_pharmacology', 'basic_pharmacology', 'clinical_pharmacology', 'pharmacokinetics',
            'pharmacodynamics', 'pharmacovigilance', 'dosage_forms', 'food_forms', 'important_formulations',
            'lab_values', 'legal_status')

# Sections whose rows sit under the admin's fixed headings: section => the row field holding the
# heading's index, and the number of headings (as in importer.py's *_HEADINGS lists). An existing
# Drug is filled per heading in these (ticket 17).
HEADING_SECTIONS = {
    'basic_pharmacology': {'field': 'index_sort', 'count': 4},
    'pharmacokinetics': {'field': 'index_sort', 'count': 10},
    'pharmacodynamics': {'field': 'index_sort', 'count': 14},
    'pharmacovigilance': {'field': 'index', 'count': 10},
}

# Fixed headings by index, text as the admin back ends (admin/Admin/Drugs/back_end/backend_*.php) store them.
BASIC_PHARMACOLOGY_HEADINGS = ('General Details', 'Therapeutic Category', 'Dosage', 'Routes Of Administration')
PHARMACOKINETICS_HEADINGS = ('Absorption', 'Bio Availability', 'Distribution', 'Plasma Protien Binding',
                             'Biotransformation', 'Effect of First Pass Metabolism', 'Localization/Storage', 'Excertion',
                             'Drug Clearence', 'Plasma Half Life(t 1/2)')
PHARMACODYNAMICS_HEADINGS = ('Mechanism of Action', 'Site Therapeutic Action', 'Onset of Action',
                             'Dose-Response Relationship', 'Physiological Effects', 'Relative Efficiency and Potency',
                             'Drug Interactions', 'Food Interaction', 'Duration of Action', 'Time of Peak Action',
                             'Frequency of Administration', 'Factors Modifying the Drug Action', 'Duration of Use',
                             'Preclinical Pharmacological Findings')
# Decision record 0002, E15.4 (ticket 17): what an animal or laboratory study found, apart from the drug interactions.
# Decision record 0003 (pharmacodynamics P2): no longer researched (the findings go to experimental_pharmacology); rows
# already there are still imported, checked on the Admin fixes list and shown.
PRECLINICAL_FINDINGS = 13
# Decision record 0002, E14.6: the fixed headings shown as tables, and each one's own columns (JSON key = database
# column, all nullable). The first column is sub_heading, Notes the note, Evidence the row's sources (never stored).
# Every other heading stays heading + notes and has none of these columns.
TABLE_COLUMNS = {
    # Decision record 0003, section 13 (0003-context/pharmacokinetics.md, replacing E14.15 "stays heading + notes"):
    # the whole section is one table, every one of the ten parameters a row of it: Parameter (the fixed heading),
    # Whole drug or phytochemical (subject), Finding (the note), Evidence (evidence_level) and Reference (the note's
    # source). Every heading has the same two columns.
    'pharmacokinetics': {i: ('subject', 'evidence_level') for i in range(HEADING_SECTIONS['pharmacokinetics']['count'])},
    'pharmacodynamics': {
        1: ('phytochemical', 'effect'),                    # Site of therapeutic action: Site, Compound, Effect
        6: ('phytochemical', 'mechanism', 'severity'),     # Drug interactions: Interacting drug, Phytochemical, ...
        7: ('phytochemical', 'mechanism', 'severity'),     # Food interactions: Food, Phytochemical, ...
        # E15.4: Finding, Phytochemical or preparation, Model (in vitro, the animal and species), Effect
        PRECLINICAL_FINDINGS: ('phytochemical', 'model', 'effect'),
    },
    # ticket 05: Item, Phytochemical or whole drug, Severity (and Advice), Evidence, Notes; Pregnancy and Breast-feeding:
    # Classification system, Category, Trimester (Pregnancy only), Advice, Exposure / preparation, Evidence, Notes.
    # Toxicity / Over dose (2) and Elderly/Pediatric Use (9) stay heading + notes.
    'pharmacovigilance': {
        0: ('phytochemical', 'severity'),                  # Side Effects
        1: ('phytochemical', 'severity'),                  # Other Adverse Drug Reaction(ADR)
        3: ('phytochemical', 'severity', 'advice'),        # Contraindicated in (Diseases or Symptoms)
        4: ('phytochemical', 'severity', 'advice'),        # Contraindicated with (Other Medicine)
        5: ('phytochemical', 'severity', 'advice'),        # Precautions /Warning (in Diseases)
        6: ('phytochemical', 'severity', 'advice'),        # Precautions /Warning (with Other Medicines)
        7: ('category', 'trimester', 'advice', 'exposure'),  # Pregnancy Category
        8: ('category', 'advice', 'exposure'),             # Breast Feeding Category
    },
}
SEVERITIES = ('Mild', 'Moderate', 'Severe', 'Not stated')
# Decision record 0003, §15 (0003-context/pharmacovigilance.md, P4): the pharmacovigilance tables' "Severity or
# category", the owner's fixed list; pharmacodynamics keeps SEVERITIES. Each fits drug___pharmacovigilance.severity
# (VARCHAR(20)).
PV_SEVERITIES = ('Mild', 'Mild to moderate', 'Moderate', 'Moderate to severe', 'Severe', 'Contraindicated',
                 'Not recommended', 'Precaution', 'Not stated')


# decision record 0002, E15.2: Advice has "Not stated" as a fourth value (E14.6 listed three); the validation writes it
# into an empty Severity or Advice cell only when the validator read the row's source and it states none
ADVICE = ('Avoid', 'Caution', 'Monitor', 'Not stated')
# decision record 0003, pharmacodynamics P5: a drug or food interaction's Severity (pharmacodynamics 6, 7) takes the
# context document's wording; Mild, Moderate and Severe stay for pharmacovigilance
INTERACTION_SEVERITIES = ('Avoid', 'Caution', 'Monitor', 'Not stated')
# decision record 0003, pharmacodynamics P6: headings shown under another name than the one stored (page and Admin
# dropdowns only; main_heading keeps PHARMACODYNAMICS_HEADINGS)
PHARMACODYNAMICS_SHOWN_HEADINGS = {5: 'Relative Efficacy and Potency'}


def severity_values(section, index):
    """The Severity values a table row at this fixed heading takes (decision record 0003: pharmacodynamics P5,
    pharmacovigilance P4)."""
    if section == 'pharmacodynamics' and php.intval(index) in (6, 7):
        return INTERACTION_SEVERITIES
    if section == 'pharmacovigilance':
        return PV_SEVERITIES    # 0003-context/pharmacovigilance.md, P4
    return SEVERITIES


def table_columns(section, index):
    """The E14.6 columns of a row at this fixed heading ((), when the heading is not a table)."""
    return TABLE_COLUMNS.get(section, {}).get(php.intval(index), ())


def all_table_columns(section):
    """Every E14.6 column a section's table headings have, in first-seen order."""
    out = []
    for cols in TABLE_COLUMNS.get(section, {}).values():
        out += [c for c in cols if c not in out]
    return tuple(out)


PHARMACOVIGILANCE_HEADINGS = ('Side Effects', 'Other Adverse Drug Reaction(ADR)', 'Toxicity / Over dose',
                              'Contraindicated in (Diseases or Symptoms)', 'Contraindicated with (Other Medicine)',
                              'Precautions /Warning (in Diseases)', 'Precautions /Warning (with Other Medicines)',
                              'Pregnancy Category', 'Breast Feeding Category', 'Elderly/Pediatric Use')

# Decision record 0002, E1 (7 Dec): values stored as the Admin form stores them.
# Lab test types in index_sort order, as the Admin save handler has them (backend_lab_values.php, now
# web/drugs/save/sections.py LAB_TEST_ORDER); any other type is 7.
LAB_TEST_ORDER = ('Physical Test', 'Chemical Test', 'Heavy Metal Test', 'Microscopic Test', 'Bacteriological Test',
                  'Test for Pesticides', 'Chromatographic Fingerprinting Test')
# Decision record 0003, section 19 (0003-context/lab_values.md): the five Headings, stored as the type, in their order;
# their index_sort follows the old types' (8 to 12), so the rows stored before keep theirs.
LAB_HEADINGS = ('Identity and authentication', 'Physical constants', 'Chemical and phytochemical profiling',
                'Chromatographic and spectroscopic fingerprinting', 'Contaminants and safety')
LAB_HEADING_FIRST_INDEX = len(LAB_TEST_ORDER) + 1
# Systems of medicine by the code the Admin form stores in drug___important_formulations.system_of_medicine (the page
# names them in web/drugs/jinja2/drugs/sections/important_formulations.html).
# Code 7 is the Admin form's "Other"; 8 is Sowa-Rigpa (decision record 0003, Important formulations), appended so no
# older code changes.
SYSTEMS_OF_MEDICINE = ('Ayurveda', 'Homeopathy', 'Siddha', 'Unani', 'Allopathic', 'Traditional Chinese Medicine',
                       'Western Herbal Medicine', 'Other', 'Sowa-Rigpa')
# Decision record 0002, E15.6 (ticket 19): a formulation's classification, in the page's order (Main, then
# Unclassified, then Minor). Main or Minor only when a source states it, stored in classification_source ("Label (url)",
# like refrence); otherwise Unclassified. Never from the name or popularity.
CLASSIFICATIONS = ('Main', 'Unclassified', 'Minor')
UNCLASSIFIED = 'Unclassified'
# ... and, apart from it, how the formulation holds the Drug
NAMED_AFTER = 'Named after the Drug'
INGREDIENT = 'Contains it as an ingredient'
RELATIONSHIPS = (NAMED_AFTER, INGREDIENT)


def stated_classification(classification, sources):
    """E15.6: a formulation's classification as it may stand: Main or Minor only with a stated source (sources, a list),
    otherwise Unclassified."""
    classification = php.trim(php.strval(classification))
    if classification in CLASSIFICATIONS and classification != UNCLASSIFIED and php.values(sources or []):
        return classification
    return UNCLASSIFIED


def lab_index(test_type):
    """A lab row's index_sort: its type's place in LAB_TEST_ORDER, a Heading's 8 to 12 (decision record 0003), 7 for any
    other type (matched as the Admin does, untrimmed)."""
    t = php.strval(test_type)
    if t in LAB_HEADINGS:
        return LAB_HEADING_FIRST_INDEX + LAB_HEADINGS.index(t)
    return LAB_TEST_ORDER.index(t) if t in LAB_TEST_ORDER else len(LAB_TEST_ORDER)


def _system_code_text(t):
    """True when a stored or written value is one of the Admin's system codes ("0" .. "6")."""
    return re.fullmatch(r'[0-9]+', t) is not None and int(t) < len(SYSTEMS_OF_MEDICINE)


def system_code(system):
    """The Admin's code for a system of medicine named in a Drug JSON (case ignored) as stored text, or None when the
    name is not one of SYSTEMS_OF_MEDICINE. A code is kept as it is."""
    t = php.trim(php.strval(system))
    if _system_code_text(t):
        return str(int(t))
    names = [n.lower() for n in SYSTEMS_OF_MEDICINE]
    return str(names.index(t.lower())) if t.lower() in names else None


def system_name(stored):
    """A stored system_of_medicine as its name: a code becomes the name, anything else stays as stored."""
    t = php.trim(php.strval(stored))
    return SYSTEMS_OF_MEDICINE[int(t)] if _system_code_text(t) else php.strval(stored)


# Reliability (efficency_set) values that say how a medical use is supported.
RELIABILITY_TRADITIONAL = 'Traditional use'
RELIABILITY_EVIDENCE = ('Preclinical evidence', 'Clinical evidence')


def s(v):
    """"" for NULL, otherwise the value as a string."""
    return php.strval(v)


def to_int(v):
    """NULL / "" -> None, otherwise int."""
    return None if v is None or v == '' else php.intval(v)


def photo(p):
    """Stored note photo -> JSON: the No_Image.png placeholder (or nothing) is ""."""
    p = s(p)
    base = p.replace('\\', '/').rstrip('/').rsplit('/', 1)[-1]
    return '' if p == '' or base == 'No_Image.png' else p


def note(n):
    """notes row -> note object; link + link_word become the first source, then its further sources (ai_note_source,
    given as n['further_sources'] by demo_read, ticket 13)."""
    url, label = s(n['link']), s(n['link_word'])
    sources = [{'url': url, 'label': label}] if url != '' or label != '' else []
    sources += [{'url': s(f['url']), 'label': s(f['label'])} for f in n.get('further_sources', [])
                if s(f['url']) != '' or s(f['label']) != '']
    return {
        'heading': s(n['heading']),
        'html': s(n['notes']),
        'photo': photo(n['photo']),
        'photo_tag': s(n['photo_tag']),
        'evidence': '',
        'sources': sources,
    }


def notes_for(notes, ref_table, ref_id, context):
    """Notes attached to (ref_tableName, ref_id) with the given context, in input order."""
    return [note(n) for n in notes
            if n['ref_tableName'] == ref_table and php.intval(n['ref_id']) == php.intval(ref_id) and n['context'] == context]


def ref_sources(ref):
    """A referene/refrence column -> sources: "Label (url)" gives both, a bare link goes to url, anything else to label."""
    ref = php.trim(s(ref))
    if ref == '':
        return []
    m = re.fullmatch(r'(.*?\S)\s+\((https?://\S+)\)', ref, re.ASCII)
    if m:
        return [{'url': m.group(2), 'label': m.group(1)}]
    if re.match(r'^https?://', ref, re.ASCII | re.IGNORECASE):
        return [{'url': ref, 'label': ''}]
    return [{'url': '', 'label': ref}]


def rows(raw, table):
    """Rows of one section table for this Drug (missing table = no rows)."""
    return raw['rows'].get(table, [])


def part(raw, part_id):
    """drug___part name for a part id, "" when unknown."""
    if part_id is None:
        return ''
    key = php.intval(part_id)
    return s(raw['parts'][key]) if key in raw['parts'] and raw['parts'][key] is not None else ''


# Decision record 0003, sections 10 and 11 (0003-context/experimental_pharmacology.md, clinical_pharmacology.md): these
# two sections are tables whose own columns sit on the row (all nullable; the Admin's rows keep them NULL). The first
# column is the row's heading (main_heading), the Result / Summary of findings the note, the Reference the note's link.
PHARMACOLOGY_COLUMNS = {
    'experimental_pharmacology': ('model', 'preparation', 'dose', 'evidence_level', 'conclusion'),
    'clinical_pharmacology': ('subject', 'preparation', 'route', 'evidence_base', 'evidence_level', 'grade_basis',
                              'conclusion'),
}


def parts_used(raw):
    return [{
        'part': part(raw, r['part_used_id']),
        'name': s(r['name_of_partUsed']),
        'property_html': s(r['property_partUsed']),
        'evidence': '',
        'sources': [],
        'notes': notes_for(raw['notes'], 'drug___part_used', r['id'], 'PARTS USED NOTES'),
        'additional_notes': notes_for(raw['notes'], 'drug___part_used', r['id'], 'PARTS USED NOTES ADDITIONAL'),
    } for r in rows(raw, 'drug___part_used')]


def adulterants(raw):
    """Decision record 0003, section 7 (0003-context/parts_used.md): the Adulterants table, drug___adulterants. A database
    without the table (not migrated yet) has no rows."""
    return section(raw, 'drug___adulterants', 'ADULTERANTS', lambda r: {
        'name': s(r['adulterant_name']), 'scientific_name': s(r['scientific_name']), 'common_name': s(r['common_name']),
        'part_used': s(r['part_used']), 'description_html': s(r['adulterant_description'])})


def with_defaults(doc):
    """A Drug JSON document written before a section existed, with that section empty: `adulterants` (decision record
    0003, section 7), placed after `parts_used` as the exporter puts it. A copy; anything but a document is returned as
    it is."""
    if not isinstance(doc, dict) or 'adulterants' in doc or 'parts_used' not in doc:
        return doc
    out = {}
    for key, value in doc.items():
        out[key] = value
        if key == 'parts_used':
            out['adulterants'] = []
    return out


def natural_content(raw):
    return [{
        'type': to_int(r['type']),
        'category': s(r['category']),
        'sub_category': s(r['sub_category']),
        'phyto_chemical': s(r['phyto_chemical']),
        'parts_used': s(r['parts_used']),
        'range_of_value': s(r['range_of_value']),
        'evidence': '',
        'sources': [],
        'notes': notes_for(raw['notes'], 'drug___natural_content', r['id'], 'NATURAL CONTENT'),
    } for r in rows(raw, 'drug___natural_content')]


def evidence_from_reliability(efficacy):
    """A medical use's evidence, read from its Reliability: Traditional use wins, then any evidence level."""
    if RELIABILITY_TRADITIONAL in efficacy:
        return 'traditional-use'
    return 'evidence-based' if any(e in efficacy for e in RELIABILITY_EVIDENCE) else ''


def medical_uses(raw):
    out = []
    for r in rows(raw, 'drug___medical_uses'):
        rid = php.intval(r['id'])
        efficacy = [s(e) for e in raw['efficacy'][rid]] if raw.get('efficacy', {}).get(rid) is not None else []
        out.append({
            'medical_use_type': to_int(r['medical_use_Type']),
            'type': to_int(r['type']),
            'diseases': s(r['diseases']),
            'disease_condition': s(r['disease_condition']),
            'part': part(raw, r['part_used_id']),
            'roa': s(r['ROA']),
            'dosage_form': s(r['dosage_form']),
            'dosage': s(r['dosage']),
            'efficacy': efficacy,
            'evidence': evidence_from_reliability(efficacy),
            # decision record 0003, Medical uses (M6): nullable; Admin rows and a database not migrated yet have none
            'evidence_level': s(r.get('evidence_level')),
            'sources': ref_sources(r['referene']),
            'notes': notes_for(raw['notes'], 'drug___medical_uses', rid, 'MEDICAL USERS'),
        })
    return out


def section(raw, table, context, fields, sources=None):
    """Rows of a section table -> JSON rows: fields(row), then evidence, sources and the row's notes."""
    out = []
    for r in rows(raw, table):
        row = dict(fields(r))
        row.setdefault('evidence', '')
        row.setdefault('sources', sources(r) if sources else [])
        row.setdefault('notes', notes_for(raw['notes'], table, r['id'], context))
        out.append(row)
    return out


def heading_rows(raw, table, context, heading_column, sorted_):
    def fields(r):
        row = {'heading': s(r[heading_column])}
        if sorted_:
            row['index_sort'] = to_int(r['index_sort'])
        return row
    return section(raw, table, context, fields)


def pharmacology_table(raw, key, table, context):
    """Decision record 0003, sections 10 and 11: a row also carries its section's columns (PHARMACOLOGY_COLUMNS); they
    are empty on a database without them."""
    return section(raw, table, context, lambda r: dict(
        {'heading': s(r['main_heading'])}, **{c: s(r.get(c)) for c in PHARMACOLOGY_COLUMNS[key]}))


def pharmacokinetics(raw):
    """Decision record 0003, section 13: every row carries the table's columns (subject, evidence_level)."""
    return section(raw, 'drug___pharmacokinetics', 'PHARMACOKINETICS', lambda r: dict({
        'heading': s(r['main_heading']), 'index_sort': to_int(r['index_sort'])},
        **{c: s(r.get(c)) for c in table_columns('pharmacokinetics', r['index_sort'])}))


def pharmacodynamics(raw):
    """A row at a table heading (decision record 0002, E14.6) also carries that table's columns."""
    return section(raw, 'drug___pharmacodynamics', 'PHARMACODYNAMICS', lambda r: dict({
        'heading': s(r['main_heading']), 'sub_heading': s(r['sub_heading']), 'index_sort': to_int(r['index_sort'])},
        **{c: s(r.get(c)) for c in table_columns('pharmacodynamics', r['index_sort'])}))


def pharmacovigilance(raw):
    """A row at a table heading (decision record 0002, E14.6) also carries that table's columns."""
    return section(raw, 'drug___pharmacovigilance', 'PHARMACOVIGILANCE', lambda r: dict({
        'index': to_int(r['index_sort']), 'heading': s(r['main_heading']), 'sub_heading': s(r['sub_heading'])},
        **{c: s(r.get(c)) for c in table_columns('pharmacovigilance', r['index_sort'])}))


def columns(r, mapping):
    """Copy columns as strings: {json key: column}."""
    return {key: s(r[col]) for key, col in mapping.items()}


def dosage_forms(raw):
    return section(raw, 'drug___dosage_form', 'DOSAGE FORM', lambda r: columns(r, {
        'part_used': 'part_used', 'brand_name': 'brand_name', 'content_specification': 'content_specification',
        'company': 'company', 'dosage_form': 'dosage_form', 'form_used_inside': 'form_used_inside',
        'roa': 'roa', 'dosage': 'dosage', 'uses_html': 'uses'}))


def food_forms(raw):
    return section(raw, 'drug___food_form_used', 'FOOD FORM USED', lambda r: columns(r, {
        'food_form_used': 'food_form_used', 'name_of_product': 'name_of_product',
        'parts_used': 'parts_used', 'company_name': 'company_name'}))


def important_formulations(raw):
    def fields(r):
        row = columns(r, {'formulation': 'formulation', 'parts_used': 'parts_used', 'system_of_medicine': 'system_of_medicine',
                          'dosage_form_under': 'dosage_form_under', 'dosage_form_som': 'dosage_form_som'})
        row['system_of_medicine'] = system_name(r['system_of_medicine'])   # stored as the Admin's code (0002, E1)
        # E15.6 (ticket 19): nullable columns; a database not migrated yet has none
        row['classification'] = s(r.get('classification'))
        row['classification_source'] = ref_sources(r.get('classification_source'))
        row['relationship'] = s(r.get('relationship'))
        # decision record 0003, Important formulations: the Drug's quantity in the formulation (AFI amount), for the order
        row['quantity'] = s(r.get('quantity'))
        return row
    return section(raw, 'drug___important_formulations', 'IMPORTANT FORMULATION', fields,
                   lambda r: ref_sources(r['refrence']))


def lab_value_fields(r):
    """A drug___lab_values row's fields; sub_heading and phytochemical (decision record 0003, section 19) are empty on a
    database without them."""
    row = columns(r, {'type': 'type', 'part_used': 'part_used', 'test_for': 'test_for',
                      'test_name': 'test_name', 'reference_value': 'refrence_value'})
    row['sub_heading'] = s(r.get('sub_heading'))
    row['phytochemical'] = s(r.get('phytochemical'))
    row['index_sort'] = to_int(r['index_sort'])
    return row


def lab_values(raw):
    return section(raw, 'drug___lab_values', 'LAB VALUES', lab_value_fields)


def legal_status(raw):
    """Decision record 0003, section 20: the classification_name column comes first (empty on a database without it)."""
    return section(raw, 'drug___legal_status', 'LEGAL STATUS', lambda r: dict(
        {'classification_name': s(r.get('classification_name'))}, **columns(r, {
            'legal_status': 'legal_status', 'authority': 'refrence', 'parts_used': 'parts_used'})))


def assemble(raw):
    """raw: {'drug': drug row, 'names': name rows, 'parts': {part id: part}, 'efficacy': {medical-use id: [indicator]},
    'rows': {table: rows}, 'notes': notes rows} -> Drug JSON, format v1."""
    drug_id = php.intval(raw['drug']['id'])
    by_language = {}
    for n in raw['names']:
        by_language.setdefault(php.intval(n['language']), []).append(s(n['name']))
    scientific = by_language.get(1, [])
    common = by_language.get(0, [])
    names = {}
    for lang in NAME_LANGUAGES:
        names[str(lang)] = [{'value': v, 'sources': []} for v in by_language.get(lang, [])]
    d = raw['drug']
    return {
        'schema_version': FORMAT_VERSION,
        'drug': {
            'display_name': s(d['drug_Name']),
            'common_name': common[0] if common else s(d['drug_Name']),
            'scientific_name': scientific[0] if scientific else '',
            'synonyms': scientific[1:],
            'family': s(d['family_Name']),
            'origin': s(d['origin']),
            'strength': s(d['strength']),
            'sources': [],
        },
        'names': names,
        'description': notes_for(raw['notes'], 'drug___single_drug', drug_id, 'SINGLE DRUG NOTES'),
        'parts_used': parts_used(raw),
        'adulterants': adulterants(raw),
        'natural_content': natural_content(raw),
        'natural_content_notes': notes_for(raw['notes'], 'drug___natural_content', drug_id, 'NATURAL CONTENT NOTES'),
        'medical_uses': medical_uses(raw),
        'medical_uses_notes': notes_for(raw['notes'], 'drug___medical_uses', drug_id, 'MEDICAL USES NOTES'),
        'experimental_pharmacology': pharmacology_table(raw, 'experimental_pharmacology', 'drug___experimental_pharmacology', 'EXPERIMENTAL PHARMACOLOGY'),
        'basic_pharmacology': heading_rows(raw, 'drug___basic_pharmacology', 'BASIC PHARMACOLOGY', 'main__heading', True),
        'clinical_pharmacology': pharmacology_table(raw, 'clinical_pharmacology', 'drug___clinical_pharmacology', 'CLINICAL PHARMACOLOGY'),
        'pharmacokinetics': pharmacokinetics(raw),
        'pharmacodynamics': pharmacodynamics(raw),
        'pharmacovigilance': pharmacovigilance(raw),
        'dosage_forms': dosage_forms(raw),
        'food_forms': food_forms(raw),
        'important_formulations': important_formulations(raw),
        'lab_values': lab_values(raw),
        'legal_status': legal_status(raw),
    }


def row_heading(key, row):
    """The heading index of a row of a fixed-heading section."""
    return php.intval(row[HEADING_SECTIONS[key]['field']])


def heading_taken(key, row, filled_indexes):
    """Is this row at one of the given (already filled) headings?"""
    return row_heading(key, row) in [php.intval(i) for i in filled_indexes]


def has_heading(doc, key, index):
    """Does the document have a row at this heading of a fixed-heading section?"""
    return any(row_heading(key, row) == index for row in php.values(doc[key]))


def missing_headings(key, filled_indexes):
    """The headings of a fixed-heading section that have no row, given the ones that do."""
    filled = [php.intval(i) for i in filled_indexes]
    return [i for i in range(HEADING_SECTIONS[key]['count']) if i not in filled]


def filled_headings(doc):
    """For each fixed-heading section that has rows: the heading indexes it has rows at, ascending."""
    filled = {}
    for key in HEADING_SECTIONS:
        indexes = sorted(set(row_heading(key, row) for row in php.values(doc[key])))
        if indexes:
            filled[key] = indexes
    return filled


def section_status(doc):
    """Which languages and sections of a Drug JSON document hold anything."""
    def mark(filled):
        return 'filled' if filled else 'empty'
    names = {}
    for lang in range(7):
        names[str(lang)] = mark(doc['drug']['scientific_name'] != '' if lang == 1
                                else php.truthy(doc['names'].get(str(lang)) if isinstance(doc['names'], dict) else None))
    sections = {key: mark(php.truthy(doc.get(key))) for key in SECTIONS}
    return {'names': names, 'sections': sections}


def state_entry(drug_id, drug_name, doc, schema_errors):
    """One Drug's entry in demo_drugs_state.json (names stays an object with keys "0".."6").
    Decision record 0002: demo placeholders count as empty (E1); the admin rows' keys of the list sections the AI
    may add to (E2) and the admin's Major Phyto Chemical count (E4) go with it."""
    from . import admin_rows
    real = admin_rows.without_placeholders(doc)
    status = section_status(real)
    sections, names = admin_rows.admin_keys(doc)
    return {
        'id': php.intval(drug_id),
        'drug_name': s(drug_name),
        'scientific_name': doc['drug']['scientific_name'],
        'names': php.PhpObject(status['names']),
        'sections': status['sections'],
        'empty_sections': [k for k, v in status['sections'].items() if v == 'empty'],
        'filled_headings': filled_headings(real),
        'placeholders': admin_rows.placeholders(doc),
        'admin_keys': php.PhpObject(sections),
        'admin_names': php.PhpObject(names),
        'admin_phyto_count': admin_rows.phyto_count(doc),
        'schema_errors': schema_errors,
    }
