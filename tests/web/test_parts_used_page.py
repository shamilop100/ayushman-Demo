"""Decision record 0003, sections 6 and 7 (ai_research/decisions/0003-context/description.md and parts_used.md): the
public Drug page shows the Description as one paragraph, Parts Used as the table SL No | Part used | Description (the
part's name joined to it, the Admin's notes after the description), and under it the Adulterants table (SL No |
Adulterant drug name | Scientific name | Common name | Part used | Description). The Admin gets an Adulterants section with
add, edit and delete, and the search page an Adulterants search.

No database: the page's grouping (drugs.views.part_used_rows) on rows as the page's query returns them, the section
template rendered on its result, the Admin templates read as text, the save handler's registration.
"""
import os
import re

import django

django.setup()

from django.template.loader import get_template  # noqa: E402

from drugs import search, sql, views  # noqa: E402
from drugs.save import ADDRESSES, sections  # noqa: E402

ADMIN = os.path.join(os.path.dirname(views.__file__), '..', 'phpsite', 'jinja2', 'php', 'Admin', 'Drugs', 'front_end')


def text_of(html):
    return re.sub(r'\s+', ' ', re.sub(r'<[^>]+>', ' ', html)).strip()


def part_row(ref_id, part, name, description, heading='', notes='', context='PARTS USED NOTES', photo=''):
    """A row of the page's query: a part used joined to one of its notes."""
    return {'id': ref_id, 'single_drug_id': 18, 'part_used_id': 1, 'name_of_partUsed': name,
            'property_partUsed': description, 'part': part, 'ref_id': ref_id, 'heading': heading, 'notes': notes,
            'photo': photo, 'photo_tag': '', 'context': context}


ROWS = [   # ORDER BY ref_id, context
    part_row(1, 'Root', 'Mulethi', 'Dried, cylindrical pieces.', notes='The cited source.'),
    part_row(1, 'Root', 'Mulethi', 'Dried, cylindrical pieces.', heading='Storage', notes='Keep dry.',
             context='PARTS USED NOTES ADDITIONAL'),
    part_row(2, 'Oil (seed)', 'Castor oil', 'Cold-pressed from the seed.'),
    part_row(3, 'Rhizome', '', ''),
]

ADULTERANTS = [
    {'id': 1, 'single_drug_id': 18, 'adulterant_name': 'Abrus precatorius', 'scientific_name': 'Abrus precatorius L.',
     'common_name': 'Gunja', 'part_used': 'Root', 'adulterant_description': 'Woody, bitter.'},
    {'id': 2, 'single_drug_id': 18, 'adulterant_name': 'Cassia fistula', 'scientific_name': None,
     'common_name': None, 'part_used': None, 'adulterant_description': None},
]


def test_one_table_row_per_part_with_its_notes():
    rows = views.part_used_rows(ROWS)
    assert [(r['sl'], r['part'], r['name'], r['description']) for r in rows] == [
        (1, 'Root', 'Mulethi', 'Dried, cylindrical pieces.'),
        (2, 'Oil (seed)', 'Castor oil', 'Cold-pressed from the seed.'),
        (3, 'Rhizome', '', '')]
    assert [(n['heading'], n['notes']) for n in rows[0]['notes']] == [('', 'The cited source.'),
                                                                       ('Storage', 'Keep dry.')]
    assert rows[1]['notes'] == [], 'a note with no text or heading is not shown'


def test_the_part_used_table_joins_the_name_to_the_part():
    html = get_template('drugs/sections/part_used.html').render(
        {'part_rows': views.part_used_rows(ROWS), 'adulterants': []})
    text = text_of(html)
    assert 'SL No' in text and 'Part used' in text and 'Description' in text
    assert 'Root \u2013 Mulethi' in text and 'Oil (seed) \u2013 Castor oil' in text
    assert re.search(r'Rhizome\s*</', html) and 'Rhizome \u2013' not in text, 'no name: the part alone'
    assert 'Dried, cylindrical pieces.' in text and 'Storage' in text and 'Keep dry.' in text
    assert html.count('<table') == 1 and 'Adulterant' not in text, 'no rows: no Adulterants table'
    cells = re.findall(r'<td[^>]*>(\d+)</td>', html)
    assert cells == ['1', '2', '3']


def test_the_adulterants_table_under_it():
    html = get_template('drugs/sections/part_used.html').render(
        {'part_rows': views.part_used_rows(ROWS), 'adulterants': ADULTERANTS})
    text = text_of(html)
    assert html.count('<table') == 2
    for heading in ('Adulterant drug name', 'Scientific name', 'Common name', 'Part used', 'Description'):
        assert heading in text.split('Adulterants', 1)[1], heading
    assert 'Abrus precatorius L.' in text and 'Gunja' in text and 'Woody, bitter.' in text
    assert 'None' not in text, 'a column with nothing shows empty'
    assert html.index('Adulterants') > html.index('Castor oil'), 'under the Part used table'


def test_adulterants_alone_still_show_the_section():
    html = get_template('drugs/sections/part_used.html').render({'part_rows': [], 'adulterants': ADULTERANTS})
    assert html.count('<table') == 1 and 'Gunja' in html


def test_the_drug_page_queries_the_adulterants():
    assert 'drug___adulterants' in sql.SECTION_ADULTERANTS__QUERY_SELECT and 'single_drug_id' in \
        sql.SECTION_ADULTERANTS__QUERY_SELECT and 'ORDER BY' in sql.SECTION_ADULTERANTS__QUERY_SELECT.upper()


def test_the_description_is_one_paragraph_under_its_heading():
    html = get_template('drugs/sections/general_drugs.html').render({
        'row_single_drug': {'drug_Name': 'Yashtimadhu', 'origin': 'Plant', 'family_Name': 'Fabaceae', 'strength': ''},
        'names': [[], [], [], [], [], [], []],
        'general_notes': [{'heading': 'Description', 'notes': 'A perennial herb.', 'photo': '', 'photo_tag': '',
                           'link': '', 'link_word': '', 'ref_id': 18, 'id': 5}]})
    assert text_of(html).count('A perennial herb.') == 1


# ---- the search page -----------------------------------------------------------------------

def test_the_adulterants_search_page():
    assert search.QUERIES['adulterants'] == sql.ADULTERANTS__QUERY_DRUG___
    assert 'drug___adulterants' in sql.ADULTERANTS__QUERY_DRUG___ and 'demo_hidden = 0' in sql.ADULTERANTS__QUERY_DRUG___
    rows = [dict(ADULTERANTS[0], DRUG_NAME='Yashtimadhu')]
    text = text_of(get_template('drugs/search/adulterants.html').render({'rows': rows}))
    for heading in ('Adulterant drug name', 'Scientific name', 'Common name', 'Part used', 'Description', 'Drug name'):
        assert heading in text, heading
    assert 'Abrus precatorius L.' in text and 'Yashtimadhu' in text
    menu = text_of(get_template('drugs/search_index.html').render({}))
    assert 'Adulterants search' in menu


# ---- the Admin ---------------------------------------------------------------------------

def admin(*path):
    with open(os.path.join(ADMIN, *path), encoding='utf-8') as f:
        return f.read()


def test_the_admin_has_an_adulterants_section_with_add_edit_and_delete():
    section = admin('Adulterants', 'section_adulterants.php')
    assert 'Adulterants' in section and 'data-target="#modalAdd_adulterants"' in section
    assert 'del_id_adulterant=' in section and 'backend_adulterants.php' in section
    assert "'modalEdit_adulterants','Adulterants'" in section
    for name in ('modal_adulterants.php', 'ajax_for_modalEdit_adulterants.php'):
        form = admin('Adulterants', name)
        for field in ('adulterant_name', 'adulterant_scientific_name', 'adulterant_common_name', 'adulterant_part_used',
                      'adulterant_description'):
            assert 'name="%s"' % field in form, (name, field)
    add = admin('Adulterants', 'modal_adulterants.php')
    assert 'name="add_adulterant"' in add and 'backend_adulterants.php' in add
    edit = admin('Adulterants', 'ajax_for_modalEdit_adulterants.php')
    assert 'name="adulterant_id"' in edit
    assert 'name="edit_adulterant"' in admin('Adulterants', 'modal_adulterants.php')


def test_the_admin_drug_page_includes_the_section_under_parts_used():
    page = admin('add_drug.php')
    assert page.index("Part_used/section_part_used.php") < page.index("Adulterants/section_adulterants.php") \
        < page.index("Natural_contents/section_natural_content.php")


def test_the_save_handler_is_registered_and_the_parts_note_form_stays():
    assert ADDRESSES['backend_adulterants.php'] is sections.adulterants
    assert ADDRESSES['backend_parts_used.php'] is sections.parts_used
