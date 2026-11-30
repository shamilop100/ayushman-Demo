"""Shared fixtures for tests/ai/py: Drug JSON documents built from the real Manjista example.
Python port of tests/ai/fixtures.php (ticket 18). Every function returns a new document; inputs are
never changed (PHP passes arrays by value).
"""
import copy
import json
import os
import subprocess

from drugai.export import SECTIONS as DRUG_SECTIONS
from drugai.php import trim
from drugai.export import has_heading
from drugai.research import HEADING_TARGETS, TARGETS as DRUG_RESEARCH_TARGETS

DEMO = os.path.dirname(os.path.dirname(os.path.dirname(os.path.dirname(os.path.abspath(__file__)))))
PYTHON = os.path.join(DEMO, '.venv', 'Scripts', 'python.exe')


def allowlisted(doc):
    """Every claim of a Drug JSON cited from the allowlist (ai_research/sources.json), so the importer
    keeps it: urls moved to an allowlisted host (labels kept), and a source added to the Drug, every
    name and every note that has none. Manjista's own sources are admin-entered and mostly not on the
    allowlist, so a plain copy would rightly be blanked."""
    doc = copy.deepcopy(doc)
    n = [0]

    def cite(sources):
        out = []
        for s in sources:
            n[0] += 1
            out.append({'url': 'https://pubmed.ncbi.nlm.nih.gov/%d/' % n[0], 'label': s['label']})
        if out:
            return out
        n[0] += 1
        return [{'url': 'https://pubmed.ncbi.nlm.nih.gov/%d/' % n[0], 'label': 'PubMed'}]

    doc['drug']['sources'] = cite(doc['drug']['sources'])
    for lang, names in doc['names'].items():
        for name in names:
            name['sources'] = [{'url': 'https://www.wikidata.org/wiki/Q1', 'label': 'Wikidata'}]
    for key in ('description', 'medical_uses_notes'):
        for note in doc[key]:
            note['sources'] = cite(note['sources'])
    for key in DRUG_SECTIONS:
        if key in ('description', 'medical_uses_notes'):
            continue
        for row in doc[key]:
            if row['sources']:
                row['sources'] = cite(row['sources'])
            for notes_key in ('notes', 'additional_notes'):
                for note in row.get(notes_key) or []:
                    note['sources'] = cite(note['sources'])
    return doc


def manjista_as(common, scientific):
    """Manjista's real record as a new Drug (blank display name, new names), every claim allowlisted."""
    with open(os.path.join(DEMO, 'ai_research', 'examples', 'manjista.json'), encoding='utf-8') as f:
        doc = json.load(f)
    doc['drug']['display_name'] = ''
    doc['drug']['common_name'] = common
    doc['drug']['scientific_name'] = scientific
    doc['drug']['synonyms'] = []
    doc['names']['0'] = []   # Manjista's common names would make every copy a Maybe-duplicate
    return searched_for_empty(generic(worded(labelled(allowlisted(doc)))))


# Ticket 21's name format, one name per row: "<Latin> - <native script>" (Manjista's admin names are mixed).
WORDED_NAMES = {'2': 'Manjishtha - मञ्जिष्ठा', '3': 'Majith - मजीठ', '4': 'Majith - مجيٿهہ',
                '5': 'Mancitti - மஞ்சிட்டி', '6': 'Manjatti - മഞ്ചട്ടി'}


def worded(doc):
    """Ticket 21's wording on an admin-entered record: each name language holds one "Latin - native script"
    name (keeping the first name's sources), the cluster "Rubiarbonol A, B, C, D, E and F" is one name, and
    the admin's banned words ("blood purifier", "pitta") are gone from the medical-use notes."""
    doc = copy.deepcopy(doc)
    html = [note['html'] for note in doc['medical_uses_notes']]
    assert any(' (blood purifier)' in h for h in html) and any('pitta sanshamana varga' in h for h in html), \
        'manjista.json changed: update worded()'
    for note in doc['medical_uses_notes']:
        note['html'] = note['html'].replace(' (blood purifier)', '').replace('pitta sanshamana varga', 'a cooling group')
    for lang, value in WORDED_NAMES.items():
        if doc['names'][lang]:
            doc['names'][lang] = [{'value': value, 'sources': doc['names'][lang][0]['sources']}]
    for row in doc['natural_content']:
        if row['phyto_chemical'].startswith('Rubiarbonol'):
            row['phyto_chemical'] = 'Rubiarbonol A'
    return doc


def generic(doc):
    """Decision record 0001, D6, on an admin-entered record: every dosage form a "Generic product" with no company,
    and no food form company (Manjista's admin rows name brands and companies)."""
    doc = copy.deepcopy(doc)
    for row in doc['dosage_forms']:
        row['brand_name'] = 'Generic product'
        row['company'] = ''
    for row in doc['food_forms']:
        row['company_name'] = ''
    return doc


def labelled(doc):
    """Ticket 20's labels on an admin-entered record: each medical use's reference starts with its evidence
    level (classical rows also with their system), every pharmacokinetics / pharmacodynamics /
    pharmacovigilance note starts with what it describes ("Whole drug:"), and every pharmacovigilance row
    names its item in sub_heading."""
    doc = copy.deepcopy(doc)
    for row in doc['medical_uses']:
        prefix = 'Classical · Ayurveda · ' if row['medical_use_type'] == 0 else 'RCT · '
        if row['sources']:
            row['sources'][0]['label'] = prefix + row['sources'][0]['label']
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
    """A `searched` line for every research target left empty, as the research brief requires."""
    doc = copy.deepcopy(doc)
    doc['searched'] = []
    for key in DRUG_RESEARCH_TARGETS:
        if not doc[key]:
            note = ('Searched ClinicalTrials.gov, CTRI and PubMed (trial filter); nothing qualified.' if key == 'clinical_pharmacology'
                    else 'Searched PMC and the library; nothing qualified.')
            doc['searched'].append({'section': key, 'note': note})
    for target, (section, index) in HEADING_TARGETS.items():
        if not has_heading(doc, section, index):
            doc['searched'].append({'section': target, 'note': 'Searched LactMed, WHO monographs and PubMed; nothing qualified.'})
    return doc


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
                r['sources'].append({'url': 'https://pubmed.ncbi.nlm.nih.gov/dose/', 'label': 'PubMed'})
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
