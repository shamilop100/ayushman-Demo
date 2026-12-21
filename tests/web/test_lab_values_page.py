"""Decision record 0003, section 19 (ai_research/decisions/0003-context/lab_values.md): on the public Drug page, Lab
values are grouped by Heading (the row's type) and, under it, one table per Subheading; column 2 is "Name of Drug /
Signature Phytochemical" (the phytochemical, or the Drug's name when it is empty). Admin rows without a Subheading stay
one table under their type.

No database: the page's grouping (drugs.views.lab_value_tables) on rows as the page's query returns them, and the
section template rendered on its result.
"""
import re

import django

django.setup()

from django.template.loader import get_template  # noqa: E402

from drugs import views  # noqa: E402


def row(i, type_, index_sort, test, sub_heading=None, phytochemical=None):
    return {'id': i, 'type': type_, 'index_sort': index_sort, 'sub_heading': sub_heading, 'phytochemical': phytochemical,
            'part_used': 'Root', 'test_for': test, 'test_name': test, 'refrence_value': 'NMT 5%', 'NOTE_EXIST': 1,
            'NAME_DRUG': 'Yashtimadhu'}


ROWS = [   # ORDER BY index_sort, TYPE, id
    row(1, 'Physical Test', 0, 'Moisture'),                                   # an Admin row: no Subheading
    row(2, 'Identity and authentication', 8, 'Taste', 'Macroscopic / Organoleptic Evaluation'),
    row(3, 'Physical constants', 9, 'Total ash', 'Ash Values'),
    row(4, 'Physical constants', 9, 'Alcohol-soluble extractive', 'Extractive Values'),
    row(5, 'Physical constants', 9, 'Acid-insoluble ash', 'Ash Values'),
    row(6, 'Chemical and phytochemical profiling', 10, 'Glycyrrhizin', 'Assay of Marker Compounds', 'Glycyrrhizin (GZ)'),
]


def test_one_table_per_subheading_under_its_heading():
    tables = views.lab_value_tables(ROWS)
    assert [(t['type'], t['first'], t['sub_heading'], [r['id'] for r in t['rows']]) for t in tables] == [
        ('Physical Test', True, '', [1]),
        ('Identity and authentication', True, 'Macroscopic / Organoleptic Evaluation', [2]),
        ('Physical constants', True, 'Ash Values', [3, 5]),
        ('Physical constants', False, 'Extractive Values', [4]),
        ('Chemical and phytochemical profiling', True, 'Assay of Marker Compounds', [6]),
    ]


def test_the_page_shows_headings_subheadings_and_column_2():
    html = get_template('drugs/sections/lab_values.html').render({'lab_tables': views.lab_value_tables(ROWS)})
    text = re.sub(r'\s+', ' ', re.sub(r'<[^>]+>', ' ', html))
    assert text.count('Physical constants') == 1, 'a Heading once'
    assert 'Ash Values' in text and 'Extractive Values' in text
    assert 'Name of Drug / Signature Phytochemical' in text and 'Common Name' not in text
    assert 'Glycyrrhizin (GZ)' in text, 'the phytochemical in column 2'
    assert text.count('Yashtimadhu') == 5, "the Drug's name where the row names no phytochemical"
    assert html.count('<table') == 5


def test_the_admin_form_stores_the_headings_index_sort_as_the_importer_does():
    from drugs.save import sections
    headings = ['Identity and authentication', 'Physical constants', 'Chemical and phytochemical profiling',
                'Chromatographic and spectroscopic fingerprinting', 'Contaminants and safety']
    assert [sections._lab_index(h) for h in headings] == [8, 9, 10, 11, 12]
    assert sections._lab_index('Physical Test') == 0 and sections._lab_index('Smell Test') == 7


def test_the_admin_forms_offer_the_headings_and_the_new_fields():
    import os
    folder = os.path.join(os.path.dirname(views.__file__), '..', 'phpsite', 'jinja2', 'php', 'Admin', 'Drugs',
                          'front_end', 'Lab_Values')
    for name in ('modal_lab_values.php', 'ajax_for_modalEdit_lab_values.php'):
        with open(os.path.join(folder, name), encoding='utf-8') as f:
            form = f.read()
        assert '<option value="Contaminants and safety">' in form, name
        assert 'name="lab_values_sub_heading"' in form and '<option value="HPTLC Fingerprint">' in form, name
        assert 'name="lab_values_phytochemical"' in form, name
