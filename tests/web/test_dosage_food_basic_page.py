"""Decision record 0003, sections 16, 17 and 12 (ai_research/decisions/0003-context/dosage_food_basic.md): the public
Drug page's Dosage forms and Food forms tables have the docx's columns in its order ("Brand Name" shown as "Generic
Name", "Uses" as "Usage"), the search page and the Admin forms use the same labels, and the Admin company list offers
Generic, OTC and POM.

No database: the section templates rendered on rows as the page's query returns them.
"""
import os
import re

import django

django.setup()

from django.template.loader import get_template  # noqa: E402

from drugs import views  # noqa: E402

ADMIN = os.path.join(os.path.dirname(views.__file__), '..', 'phpsite', 'jinja2', 'php', 'Admin', 'Drugs', 'front_end')

DOSAGE_COLUMNS = ['SLNO', 'Common Name', 'Part Used', 'Generic Name', 'Content Specification', 'Company', 'Dosage Form',
                  'Form Used Inside', 'ROA', 'Dosage', 'Usage', 'Notes']
FOOD_COLUMNS = ['SLNO', 'Common Name', 'Food Form Used', 'Name of Product', 'Part Used', 'Company Name', 'Notes']


def text_of(html):
    return re.sub(r'\s+', ' ', re.sub(r'<[^>]+>', ' ', html)).strip()


def headers(html):
    return [text_of(h) for h in re.findall(r'<t[hd][^>]*>(.*?)</t[hd]>', html.split('<tbody>')[0], re.S)]


def read(*parts):
    with open(os.path.join(ADMIN, *parts), encoding='utf-8') as f:
        return f.read()


def test_the_dosage_form_table_has_the_docx_columns_in_order():
    row = {'id': 1, 'NAME_DRUG': 'Yashtimadhu', 'part_used': 'Root', 'brand_name': 'Liquorice root powder',
           'content_specification': 'Dried root', 'company': 'OTC', 'dosage_form': 'Powder', 'form_used_inside': 'Oral',
           'roa': 'Oral', 'dosage': '1 to 3 g a day', 'uses': 'Cough', 'NOTE_EXIST': 0}
    html = get_template('drugs/sections/dosage_form.html').render({'dosage_form': [row]})
    assert headers(html) == DOSAGE_COLUMNS
    cells = [text_of(c) for c in re.findall(r'<td[^>]*>(.*?)</td>', html.split('<tbody>')[1], re.S)]
    assert cells[:11] == ['1', 'Yashtimadhu', 'Root', 'Liquorice root powder', 'Dried root', 'OTC', 'Powder', 'Oral',
                          'Oral', '1 to 3 g a day', 'Cough'], cells
    assert 'Brand' not in html and 'Uses' not in html


def test_the_food_form_table_has_the_docx_columns_in_order():
    row = {'id': 1, 'NAME_DRUG': 'Yashtimadhu', 'food_form_used': 'Tea', 'name_of_product': 'Herbal tea',
           'parts_used': 'Root', 'company_name': 'Generic', 'NOTE_EXIST': 0}
    html = get_template('drugs/sections/food_form.html').render({'food_form': [row]})
    assert headers(html) == FOOD_COLUMNS


def test_the_search_page_says_generic_name():
    with open(os.path.join(os.path.dirname(views.__file__), 'jinja2', 'drugs', 'search', 'dosage_form.html'),
              encoding='utf-8') as f:
        page = f.read()
    assert '<b>Generic Name</b>' in page and 'Brand Name' not in page
    assert '<b>Usage</b>' in page


def test_the_admin_forms_say_generic_name_and_usage():
    for name in ('modal_dosage_form.php', 'ajax_for_modalEdit_dosage_form.php'):
        form = read('Dosage_Forms', name)
        assert '<label>Generic Name</label>' in form and 'Brand Name' not in form, name
    table = read('Dosage_Forms', 'section_dosage_form.php')
    assert '<th><b>Generic Name</b></th>' in table and 'Brand Name' not in table
    assert '<th><b>Usage</b></th>' in table and '<th><b>Uses</b></th>' not in table


def test_the_admin_company_list_offers_generic_otc_and_pom():
    for name in ('modal_dosage_form.php', 'ajax_for_modalEdit_dosage_form.php'):
        form = read('Dosage_Forms', name)
        for value in ('Generic', 'OTC', 'POM'):
            assert '<option value="%s" />' % value in form, (name, value)
        assert 'SELECT DISTINCT company' not in form, name
    for name in ('modal_food_form_used.php', 'ajax_for_modalEdit_food_form_used.php'):
        form = read('Food_Form_Used', name)
        assert '<option value="Generic" />' in form, name
        assert 'SELECT DISTINCT company_name' not in form, name
