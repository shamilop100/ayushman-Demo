"""Decision record 0003, sections 10, 11 and 20 (ai_research/decisions/0003-context/experimental_pharmacology.md,
clinical_pharmacology.md, legal_status.md): on the public Drug page, Experimental and Clinical pharmacology are tables
with their own columns, and Legal status shows the Classification Name and the status with its reference in one cell.
An Admin row has none of the new columns: its cells stay empty.

No database: the section and search templates rendered on rows as the page's queries return them.
"""
import re

import django

django.setup()

from django.template.loader import get_template  # noqa: E402


def text_of(html):
    return re.sub(r'\s+', ' ', re.sub(r'<[^>]+>', ' ', html))


def header_names(html):
    head = html.split('<thead')[1].split('</thead>')[0]
    return [re.sub(r'\s+', ' ', re.sub(r'<[^>]+>', '', c)).strip() for c in re.findall(r'<t[dh][^>]*>(.*?)</t[dh]>', head, re.S)]


def note(**fields):
    base = {'heading': '', 'notes': 'Learning improved.', 'photo': '', 'photo_tag': '', 'link': 'https://pubmed.ncbi.nlm.nih.gov/1/',
            'link_word': 'Phytother Res 2018, PMID 30117204'}
    base.update(fields)
    return base


EXPERIMENTAL = [
    note(main_heading='Memory-enhancing activity', model='Mice, in vivo', preparation='Aqueous root extract',
         dose='150 mg/kg orally', evidence_level='(Animal, Level 5)', conclusion='Improved memory in mice.'),
    note(main_heading='Admin finding', notes='An Admin note.', heading='Note heading', link='', link_word=''),
]
CLINICAL = [
    note(main_heading='Functional dyspepsia', subject='Adults, 100 subjects', preparation='Root extract 75 mg', route='Oral',
         evidence_base='Randomised double-blind trial', evidence_level='(RCT, Level 1b)', grade_basis='Blinded, placebo-controlled.',
         conclusion='Reduced symptom scores.'),
]
LEGAL = [
    {'classification_name': 'IUCN Red List category', 'legal_status': 'Least Concern', 'refrence': 'IUCN Red List via GBIF',
     'parts_used': 'Whole plant', 'NAME_DRUG': 'Yashtimadhu', 'NOTE_EXIST': 0, 'heading': '', 'notes': '', 'photo': ''},
    {'classification_name': None, 'legal_status': 'Vulnerable', 'refrence': 'CAMP', 'parts_used': 'Root',
     'NAME_DRUG': 'Yashtimadhu', 'NOTE_EXIST': 0, 'heading': '', 'notes': '', 'photo': ''},
]


def test_experimental_pharmacology_is_a_table_with_the_columns_of_the_docx():
    html = get_template('drugs/sections/experimental_pharmacology.html').render({'experimental': EXPERIMENTAL})
    assert header_names(html) == ['SLNO', 'Activity', 'Model', 'Preparation', 'Dose', 'Result', 'Evidence level',
                                  'Conclusion', 'Reference']
    text = text_of(html)
    for cell in ('Memory-enhancing activity', 'Mice, in vivo', 'Aqueous root extract', '150 mg/kg orally',
                 'Learning improved.', '(Animal, Level 5)', 'Improved memory in mice.', 'Phytother Res 2018, PMID 30117204'):
        assert cell in text, cell
    assert html.count('target="_blank"') == 1, 'the reference opens in a new tab'
    assert html.count('<table') == 1


def test_an_admin_row_leaves_the_new_cells_empty_and_shows_its_note():
    html = get_template('drugs/sections/experimental_pharmacology.html').render({'experimental': EXPERIMENTAL[1:]})
    text = text_of(html)
    assert 'Admin finding' in text and 'An Admin note.' in text and 'Note heading' in text
    assert 'None' not in text


def test_clinical_pharmacology_is_a_table_with_the_columns_of_the_docx():
    html = get_template('drugs/sections/clinical_pharmacology.html').render({'clinical': CLINICAL})
    assert header_names(html) == ['SLNO', 'Condition / outcome', 'Subject', 'Preparation', 'Route', 'Evidence base',
                                  'Summary of findings', 'Evidence grade', 'Basis for grade', 'Conclusion', 'Reference']
    text = text_of(html)
    for cell in ('Functional dyspepsia', 'Adults, 100 subjects', 'Root extract 75 mg', 'Oral', 'Randomised double-blind trial',
                 'Learning improved.', '(RCT, Level 1b)', 'Blinded, placebo-controlled.', 'Reduced symptom scores.'):
        assert cell in text, cell


def test_legal_status_has_the_columns_of_the_docx():
    html = get_template('drugs/sections/legal_status.html').render({'legal_status': LEGAL})
    assert header_names(html) == ['SLNO', 'Classification Name', 'Classification Status (Reference)', 'Common Name',
                                  'Part Used', 'Notes']
    text = text_of(html)
    assert 'IUCN Red List category' in text
    assert 'Least Concern (IUCN Red List via GBIF)' in text, 'the status with its reference in one cell'
    assert text.count('Yashtimadhu') == 2, "the Drug's common name"
    assert 'None' not in text, 'an Admin row has no Classification Name'


def test_the_legal_status_search_page_lists_the_classification_name_and_the_status():
    """A search page is a template that extends search_base; its columns are read from the file."""
    import os
    path = os.path.join(os.path.dirname(__file__), '..', '..', 'web', 'drugs', 'jinja2', 'drugs', 'search',
                        'legal_status.html')
    with open(path, encoding='utf-8') as f:
        source = f.read()
    assert '<th><b>Classification Name</b></th>' in source and 'row.classification_name' in source
    assert '<th><b>Classification Status</b></th>' in source


def test_the_admin_handlers_save_the_new_columns():
    from drugs.save import pharmacology, sections
    assert pharmacology.EXPERIMENTAL_COLUMNS == ('model', 'preparation', 'dose', 'evidence_level', 'conclusion')
    assert pharmacology.CLINICAL_COLUMNS == ('subject', 'preparation', 'route', 'evidence_base', 'evidence_level',
                                             'grade_basis', 'conclusion')

    class Save:
        def __init__(self, values):
            self.values = values

        def post(self, name):
            return self.values.get(name, '')

    form = Save({'exp_model': ' Mice ', 'exp_dose': '', 'clin_subject': 'Adults'})
    assert pharmacology._table_columns(form, 'exp', pharmacology.EXPERIMENTAL_COLUMNS) == [
        'Mice', None, None, None, None], 'trimmed, and NULL when left empty'
    assert pharmacology._table_columns(form, 'clin', pharmacology.CLINICAL_COLUMNS)[0] == 'Adults'
    assert sections.legal_status is not None
