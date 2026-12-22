"""Shared fixtures for tests/ai/py: Drug JSON documents built from the real Manjista example.
Python port of tests/ai/fixtures.php (ticket 18). Every function returns a new document; inputs are
never changed (PHP passes arrays by value).
"""
import copy
import json
import os
import subprocess
import sys

from drugai.export import SECTIONS as DRUG_SECTIONS, with_defaults
from drugai.php import trim
from drugai.export import has_heading, lab_index
from drugai.research import HEADING_TARGETS, TARGETS as DRUG_RESEARCH_TARGETS

DEMO = os.path.dirname(os.path.dirname(os.path.dirname(os.path.dirname(os.path.abspath(__file__)))))
# the Python running the tests (the demo's .venv; from a worktree, the main folder's .venv)
PYTHON = sys.executable


def allowlisted(doc):
    """Every claim of a Drug JSON cited from the allowlist (ai_research/sources.json), so the importer
    keeps it: urls moved to an allowlisted host (labels kept), and a source added to the Drug, every
    name and every note that has none. Manjista's own sources are admin-entered and mostly not on the
    allowlist, so a plain copy would rightly be blanked. Labels are in the short form of decision record 0003
    ("J Test 2020, PMID 7")."""
    doc = copy.deepcopy(doc)
    n = [0]

    def cite(sources):
        out = []
        for s in sources:
            n[0] += 1
            out.append({'url': 'https://pubmed.ncbi.nlm.nih.gov/%d/' % n[0], 'label': short_label(n[0])})
        if out:
            return out
        n[0] += 1
        return [{'url': 'https://pubmed.ncbi.nlm.nih.gov/%d/' % n[0], 'label': short_label(n[0])}]

    doc['drug']['sources'] = cite(doc['drug']['sources'])
    for lang, names in doc['names'].items():
        for name in names:
            name['sources'] = [{'url': 'https://www.wikidata.org/wiki/Q1', 'label': 'Wikidata'}]
    for key in ('description', 'natural_content_notes', 'medical_uses_notes'):
        for note in doc[key]:
            note['sources'] = cite(note['sources'])
    for key in DRUG_SECTIONS:
        if key in ('description', 'natural_content_notes', 'medical_uses_notes'):
            continue
        for row in doc[key]:
            if row['sources']:
                row['sources'] = cite(row['sources'])
            for notes_key in ('notes', 'additional_notes'):
                for note in row.get(notes_key) or []:
                    note['sources'] = cite(note['sources'])
    return doc


def short_label(pmid):
    """A journal article's label in the short form of decision record 0003: "Journal year, PMID n"."""
    return 'J Test 2020, PMID %s' % pmid


def manjista_as(common, scientific):
    """Manjista's real record as a new Drug (blank display name, new names), every claim allowlisted."""
    with open(os.path.join(DEMO, 'ai_research', 'examples', 'manjista.json'), encoding='utf-8') as f:
        doc = json.load(f)
    doc['drug']['display_name'] = ''
    doc['drug']['common_name'] = common
    doc['drug']['scientific_name'] = scientific
    doc['drug']['synonyms'] = []
    doc['names']['0'] = []   # Manjista's common names would make every copy a Maybe-duplicate
    return searched_for_empty(columned(tabled(natural_noted(followed_through(lab_headed(measured(generic(unabbreviated(
        worded(labelled(described(allowlisted(undemo(with_defaults(doc)))))))))))))))



def described(doc):
    """Decision record 0003, section 6, on an admin-entered record: the Description is one note headed "Description"
    (Manjista's admin entered three: a link, a sentence and a long text), with the sources of the text notes."""
    import re as _re
    doc = copy.deepcopy(doc)
    texts = [n for n in doc['description'] if len(_re.sub(r'<[^>]+>', ' ', n['html']).split()) > 5 or '<a ' not in n['html']]
    texts = [n for n in texts if trim(_re.sub(r'<[^>]+>', ' ', n['html'])) != ''] or doc['description'][:1]
    one = dict(texts[0], heading='Description', html=''.join(n['html'] for n in texts),
               sources=[dict(src) for src in texts[0]['sources']])
    doc['description'] = [one]
    return doc


def undemo(doc):
    """The demo Manjista's placeholder wording ("Demo disease B", "Placeholder mechanism of action (demo).") made plain
    test text: the importer never writes a placeholder (decision record 0002, E1), and a copy must round-trip."""
    import re as _re

    def fix(v):
        if isinstance(v, str):
            v = _re.sub(r'\s*\(demo\)', '', v)
            v = _re.sub(r'\bPlaceholder\b', 'Test', v)
            v = _re.sub(r'\bDemo\b', 'Test', v)
            return v
        if isinstance(v, list):
            return [fix(x) for x in v]
        if isinstance(v, dict):
            return {k: fix(x) for k, x in v.items()}
        return v
    return fix(copy.deepcopy(doc))


def natural_noted(doc):
    """Decision record 0002, E14.2: a Natural contents general note whenever natural contents has rows (the demo
    Manjista has none)."""
    doc = copy.deepcopy(doc)
    if doc['natural_content'] and not doc['natural_content_notes']:
        doc['natural_content_notes'] = [{
            'heading': 'General note',
            'html': '<ul><li>The signature compounds are anthraquinones.</li><li>Their content varies with origin and processing.</li></ul>',
            'photo': '', 'photo_tag': '', 'evidence': '',
            'sources': [{'url': 'https://pubmed.ncbi.nlm.nih.gov/natural-note/', 'label': short_label(9001)}]}]
    # decision record 0003, Natural contents (N5): every row's note gives the compound's indication, with its source
    for row in doc['natural_content']:
        if not any(n.get('html') for n in row['notes']):
            row['notes'] = [{'heading': '', 'html': '<p>Anti-inflammatory: inhibited COX-2 in vitro.</p>', 'photo': '',
                             'photo_tag': '', 'evidence': '',
                             'sources': [{'url': 'https://pubmed.ncbi.nlm.nih.gov/natural-row/', 'label': short_label(9002)}]}]
    return doc


def followed_through(doc):
    """Decision record 0002, E6.1 and E6.2, on an admin-entered record: every human study of clinical pharmacology also
    cited by a Pharmacological medical use, and every part a row names in parts_used."""
    from drugai.research import _row_urls, _url_key, part_problems
    doc = copy.deepcopy(doc)
    for path, message in part_problems(doc):
        part = message.split('"')[1]
        # the source on the row's note: the importer stores a parts_used row's first source there anyway
        doc['parts_used'].append({'part': part, 'name': '', 'property_html': '', 'evidence': '', 'sources': [],
                                  'notes': [{'heading': '', 'html': '<p>%s is used.</p>' % part, 'photo': '', 'photo_tag': '',
                                             'evidence': '',
                                             'sources': [{'url': 'https://pubmed.ncbi.nlm.nih.gov/part-%s/' % part.lower(),
                                                          'label': short_label(9002)}]}],
                                  'additional_notes': []})
    have = set()
    for row in doc['medical_uses']:
        if row['medical_use_type'] == 1:
            have |= _row_urls(row)
    for row in doc['clinical_pharmacology']:
        for nt in row['notes']:
            for s in nt['sources']:
                if s['url'] == '' or _url_key(s['url']) in have:
                    continue
                # one Pharmacological row per human study, its only source (so it survives a round trip through the DB)
                doc['medical_uses'].append({
                    'medical_use_type': 1, 'type': 1, 'diseases': 'Studied condition %d' % (len(have) + 1),
                    'disease_condition': '', 'part': '', 'roa': '', 'dosage_form': '', 'dosage': '',
                    'efficacy': ['Clinical evidence'], 'evidence': 'evidence-based', 'evidence_level': '(RCT, Level 1b)',
                    'sources': [{'url': s['url'], 'label': s['label'] or short_label(9003)}], 'notes': []})
                have.add(_url_key(s['url']))
    return doc


# Ticket 21's name format, one name per row: "<Latin> - <native script>" (Manjista's admin names are mixed).
WORDED_NAMES = {'2': 'Manjishtha - मञ्जिष्ठा', '3': 'Majith - मजीठ', '4': 'Majith - مجيٿهہ',
                '5': 'Mancitti - மஞ்சிட்டி', '6': 'Manjatti - മഞ്ചട്ടി'}


def worded(doc):
    """Ticket 21's wording on an admin-entered record: each name language holds one "Latin - native script"
    name (keeping the first name's sources), the cluster "Rubiarbonol A, B, C, D, E and F" is one name, the
    admin's banned words ("blood purifier", "pitta") are gone from the medical-use notes, and the AYUSH term "varnya"
    there has its English after it (decision record 0003)."""
    doc = copy.deepcopy(doc)
    html = [note['html'] for note in doc['medical_uses_notes']]
    assert any(' (blood purifier)' in h for h in html) and any('pitta sanshamana varga' in h for h in html), \
        'manjista.json changed: update worded()'
    for note in doc['medical_uses_notes']:
        note['html'] = note['html'].replace(' (blood purifier)', '').replace('pitta sanshamana varga', 'a cooling group')
    # decision record 0003: an AYUSH term in Medical uses is followed by its English ("Varnya-Complexion promoting")
    import re as _re
    for note in doc['medical_uses_notes'] + [n for row in doc['medical_uses'] for n in row['notes']]:
        note['html'] = _re.sub(r'\b([Vv]arnya)\b(?!-)', r'\1-Complexion promoting', note['html'])
    for lang, value in WORDED_NAMES.items():
        if doc['names'][lang]:
            doc['names'][lang] = [{'value': value, 'sources': doc['names'][lang][0]['sources']}]
    for row in doc['natural_content']:
        if row['phyto_chemical'].startswith('Rubiarbonol'):
            row['phyto_chemical'] = 'Rubiarbonol A'
    # decision record 0003, one item per row: the first column of every table holds one item
    for row in doc['food_forms']:
        if row['food_form_used'].startswith('Stew'):
            row['food_form_used'] = 'Stew'
    return doc


def unabbreviated(doc):
    """Decision record 0002, E14.12, on an admin-entered record: no abbreviation in a table cell, so Manjista's legal
    status authority "CAMP" is written in full."""
    doc = copy.deepcopy(doc)
    for row in doc['legal_status']:
        if row['authority'] == 'CAMP':
            row['authority'] = 'Conservation Assessment and Management Prioritisation'
    return doc


def generic(doc):
    """Decision records 0002, E14.5, and 0003, on an admin-entered record: every dosage form and food form "Generic", the
    dosage form's product named for its form, never a brand (Manjista's admin rows name brands and companies)."""
    doc = copy.deepcopy(doc)
    for row in doc['dosage_forms']:
        row['brand_name'] = '%s of the root' % row['dosage_form']
        row['company'] = 'Generic'
    for row in doc['food_forms']:
        row['company_name'] = 'Generic'
    # decision record 0003, Basic pharmacology: the AI writes General Details and Therapeutic Category only (the dosage
    # and the route are in Dosage forms), so the copy drops Manjista's Dosage and Routes Of Administration rows
    doc['basic_pharmacology'] = [row for row in doc['basic_pharmacology'] if row['index_sort'] in (0, 1)]
    return doc


def measured(doc):
    """Decision record 0002, E14.10, on an admin-entered record: Manjista's lab values come from published analyses,
    not a pharmacopoeia, so each carries the note "Measured in one sample, <study>"."""
    doc = copy.deepcopy(doc)
    for row in doc['lab_values']:
        sources = row['sources'] or next((nt['sources'] for nt in row['notes'] if nt['sources']), [])
        study = sources[0]['label'] if sources else 'the cited study'
        row['notes'].append({'heading': '', 'html': '<p>Measured in one sample, %s.</p>' % study, 'photo': '',
                             'photo_tag': '', 'evidence': '', 'sources': [dict(s) for s in sources]})
    return doc


# Decision record 0003, sections 10, 11 and 20: the columns of an admin-entered record's rows, filled as a researcher would
# (the keys in the export's order: heading first, then the section's columns; legal status: classification_name first)
EXPERIMENTAL_COLUMNS = {'model': 'Mice, in vivo', 'preparation': 'Aqueous extract', 'dose': '150 mg/kg orally',
                        'evidence_level': '(Animal, Level 5)', 'conclusion': 'Activity seen in mice.'}
CLINICAL_COLUMNS = {'subject': 'Adults with the condition', 'preparation': 'Standardised extract', 'route': 'Oral',
                    'evidence_base': 'Randomised, double-blind trial', 'evidence_level': '(RCT, Level 1b)',
                    'grade_basis': 'Blinded and placebo-controlled.', 'conclusion': 'Symptoms improved.'}


ONE_ACTIVITY = {'CNS depressant and skeletal muscle relaxant activity': 'Central nervous system depressant activity'}


def columned(doc):
    """Decision record 0003, sections 10, 11 and 20, on an admin-entered record: every experimental and clinical
    pharmacology row with its columns, and every legal status row with its Classification Name."""
    doc = copy.deepcopy(doc)
    for key, columns in (('experimental_pharmacology', EXPERIMENTAL_COLUMNS), ('clinical_pharmacology', CLINICAL_COLUMNS)):
        for i, row in enumerate(doc[key]):
            rest = {k: v for k, v in row.items() if k != 'heading'}
            # X1 and G4: one activity per row, its full name (the admin wrote two, the first as "CNS")
            heading = ONE_ACTIVITY.get(row['heading'], row['heading'])
            doc[key][i] = dict({'heading': heading}, **columns, **rest)
    for i, row in enumerate(doc['legal_status']):
        doc['legal_status'][i] = dict({'classification_name': 'Conservation Assessment Workshop'}, **row)
    return doc


# Decision record 0003, Lab values: Manjista's old types as a Heading and Subheading
LAB_HEADINGS = {'Physical Test': ('Identity and authentication', 'Macroscopic / Organoleptic Evaluation'),
                'Quantitative Microscopy': ('Identity and authentication', 'Quantitative Microscopy')}


def lab_headed(doc):
    """Decision record 0003, Lab values, on an admin-entered record: each row under a Heading and Subheading (its index_sort
    the Heading's, as the importer stores it), every note
    with a source (a row without one cites a PubMed paper)."""
    doc = copy.deepcopy(doc)
    for i, row in enumerate(doc['lab_values']):
        heading, sub_heading = LAB_HEADINGS[row['type']]
        # the keys in the export's order: the two new columns after reference_value; index_sort from the type, as
        # the importer sets it (E1, 7 Dec)
        order = ('type', 'part_used', 'test_for', 'test_name', 'reference_value', 'sub_heading', 'phytochemical')
        values = dict(row, type=heading, sub_heading=sub_heading, phytochemical='', index_sort=lab_index(heading))
        row = doc['lab_values'][i] = {k: values[k] for k in order + tuple(k for k in values if k not in order)}
        fallback = row['sources'] or next((nt['sources'] for nt in row['notes'] if nt['sources']), None) or [
            {'url': 'https://pubmed.ncbi.nlm.nih.gov/9005/', 'label': short_label(9005)}]
        for nt in row['notes']:
            if not nt['sources']:
                nt['sources'] = [dict(s) for s in fallback]
    return doc


def labelled(doc):
    """Ticket 20's labels on an admin-entered record, as decision record 0003 (Medical uses) writes them: each medical
    use has its Evidence Level ("Classical", or "(RCT, Level 1b)"), a classical row's reference starts with its system
    of medicine ("Ayu · ") and its column 3 names the classical term ("Varnya-Improve skin colour"); every
    pharmacokinetics / pharmacodynamics / pharmacovigilance note starts with what it describes ("Whole drug:"), and
    every pharmacovigilance row names its item in sub_heading."""
    doc = copy.deepcopy(doc)
    for row in doc['medical_uses']:
        classical = row['medical_use_type'] == 0
        row['evidence_level'] = 'Classical' if classical else '(RCT, Level 1b)'
        if classical and '-' not in row['diseases']:
            row['diseases'] = 'Varnya-' + row['diseases']
        if row['sources'] and classical:
            # decision record 0002, E6.3: a classical indication cites a classical source first (here a classical text
            # by name, which survives a round trip through the database; the rows are traditional-use)
            # (decision record 0003: in its short form, after its system of medicine)
            row['sources'][0] = {'url': '', 'label': 'Ayu · Bhavaprakasha, Haritakyadi Varga [B.P, Su-6, S-1]'}
    for key in ('pharmacokinetics', 'pharmacodynamics', 'pharmacovigilance'):
        for row in doc[key]:
            for note in row['notes']:
                if trim(note['html']) != '':
                    html = note['html'].lstrip()
                    note['html'] = '<p>Whole drug: ' + html[3:] if html.startswith('<p>') else 'Whole drug: ' + html
    for row in doc['pharmacovigilance']:
        if trim(row['sub_heading']) == '':
            row['sub_heading'] = 'Reported effect'
    return doc


def tabled(doc):
    """Decision record 0002, E14.6 (ticket 05), on an admin-entered record: Manjista's pharmacovigilance rows at the table
    headings get their columns (the admin's rows keep their item and notes there), after sub_heading and in
    export.TABLE_COLUMNS order, as the export gives them back. Pregnancy and breast-feeding name the classification
    system first and the category it gives."""
    doc = copy.deepcopy(doc)
    rows = []
    for row in doc['pharmacovigilance']:
        index = int(row['index'])
        columns = {}
        if index in (0, 1, 3, 4, 5, 6):
            # a severity the source states (E15.2: "Not stated" only from the validator, after it read the source)
            columns = {'phytochemical': 'Whole drug', 'severity': 'Mild'}
            if index >= 3:
                columns['advice'] = 'Caution'
        elif index in (7, 8):
            row['sub_heading'] = 'Natural Medicines'
            columns = {'category': 'Insufficient reliable information'}
            if index == 7:
                columns['trimester'] = 'All trimesters'
            columns.update(advice='Caution', exposure='Medicinal doses')
        if index in (0, 1, 3, 4, 5, 6, 7, 8):
            # decision record 0003, 0003-context/pharmacovigilance.md, P6: a journal article on a table row starts with
            # its evidence label
            for source in [s for nt in row['notes'] for s in nt['sources']] + row['sources']:
                if 'pubmed.ncbi.nlm.nih.gov' in source.get('url', '') and not source['label'].startswith('('):
                    source['label'] = '(CR, Level 4) ' + source['label']
        out = {}
        for key, value in row.items():
            out[key] = value
            if key == 'sub_heading':
                out.update(columns)
        rows.append(out)
    doc['pharmacovigilance'] = rows
    return doc


def api_source(page=None):
    """A citation of the test library volume (ticket 12): the book, no url."""
    s = {'url': '', 'label': 'Ayurvedic Pharmacopoeia of India, Part I, Vol. III' + (', p. %s' % page if page is not None else '')}
    if page is not None:
        s['page'] = page
    s['library'] = 'api-1-3'
    return s


def api_library_fixture(directory):
    """Write a library index with one volume holding one monograph (Testia apii, pages 120-124) to directory; returns its path."""
    path = os.path.join(str(directory), 'library.json')
    with open(path, 'w', encoding='utf-8', newline='') as f:
        f.write(json.dumps({
            'volumes': [{'id': 'api-1-3', 'label': 'Ayurvedic Pharmacopoeia of India, Part I, Vol. III',
                         'file': 'api-part1-vol3.pdf', 'downloaded_from': 'https://example.org/API-Vol-3.pdf'}],
            'monographs': [{'scientific_name': 'Testia apii', 'synonyms': ['Testia oldnamii'], 'name': 'Testapi',
                            'volume': 'api-1-3', 'pages': [120, 124]}],
        }, separators=(',', ':')))
    return path


def searched_for_empty(doc):
    """A `searched` line for every research target left empty (sections and fixed headings, decision record 0002,
    E6.4), as the research brief requires."""
    from drugai.research import unexplained_targets
    doc = copy.deepcopy(doc)
    doc['searched'] = []
    for target in unexplained_targets(doc):
        note = ('Searched ClinicalTrials.gov, CTRI and PubMed (trial filter); nothing qualified.' if target == 'clinical_pharmacology'
                else 'Searched LactMed, WHO monographs and PubMed; nothing qualified.' if target in HEADING_TARGETS
                else 'Searched PMC and the library; nothing qualified.')
        doc['searched'].append({'section': target, 'note': note})
    return doc


def heading_lines(doc, only_these=None, filled_headings=None, skip=()):
    """`searched` lines for every empty research target (decision record 0002, E6.4) except those in skip, whatever
    the document's own searched lines say."""
    from drugai.research import unexplained_targets
    bare = dict(doc, searched=[])
    return [{'section': t, 'note': 'Searched LactMed, WHO monographs, ClinicalTrials.gov, CTRI, PubMed (trial filter), '
                                   'PMC and the library; nothing qualified.'}
            for t in unexplained_targets(bare, only_these, filled_headings) if t not in skip]


def well_sourced(doc):
    """Give dosage, pharmacovigilance and legal status claims a second source (a WHO monograph), so a
    test can take one away to get a claim on a single source."""
    doc = copy.deepcopy(doc)
    who = {'url': 'https://www.who.int/monograph', 'label': 'WHO monograph'}
    for r in doc['pharmacovigilance']:
        r['sources'].append(dict(who))
    for r in doc['legal_status']:
        r['sources'].append(dict(who))
    for key in ('medical_uses', 'dosage_forms'):
        for r in doc[key]:
            if trim(r['dosage']) != '':
                # a dose counts only the row's own sources, so the row itself cites both sites
                r['sources'].append({'url': 'https://pubmed.ncbi.nlm.nih.gov/dose/', 'label': short_label(9004)})
                r['sources'].append(dict(who))
    return doc


def write_json(directory, name, value):
    """Write value (a string as is, anything else as pretty JSON) to directory/name; returns the path."""
    path = os.path.join(str(directory), name)
    text = value if isinstance(value, str) else json.dumps(value, indent=4, ensure_ascii=False)
    with open(path, 'w', encoding='utf-8', newline='') as f:
        f.write(text)
    return path


def run_script(script, args):
    """Run tools/ai/<script> with the venv Python from the demo folder; returns (exit code, stdout, stderr)."""
    p = subprocess.run([PYTHON, os.path.join(DEMO, 'tools', 'ai', script)] + list(args), cwd=DEMO,
                       capture_output=True, encoding='utf-8', errors='replace')
    return p.returncode, p.stdout, p.stderr


def identical(a, b):
    """PHP ===: same values, types and key order."""
    return json.dumps(a) == json.dumps(b)
