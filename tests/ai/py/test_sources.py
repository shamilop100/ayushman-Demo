"""Unit tests for the source roles in tools/ai/drugai/clean.py (ticket 22 round 2; decision record 0001, D6): a
company or shop page (any https page off the allowlist) counts only for a dosage_forms or food_forms row, and only for
"a product in this form exists": its content, dose and uses go unless another source supports the row. A company
name never reaches the site: the company column keeps only "Generic", "OTC" or "POM" (decision record 0003; before: 0002, E14.5).

  .venv\\Scripts\\python -m pytest tests/ai/py/test_sources.py -q
"""
import copy

from drugai.clean import clean_document, source_counts
from drugai.validation import claim_role

from fixtures import allowlisted, manjista_as

ALLOWLIST = {'domains': {'ncbi.nlm.nih.gov': 1}, 'names_only': [], 'vernacular_only': [],
             'name_sources': ['ncbi.nlm.nih.gov'], 'library_volumes': []}
PRODUCT = {'url': 'https://www.maker.example/musta-capsules', 'label': 'Maker, Musta capsules'}
PUBMED = {'url': 'https://pubmed.ncbi.nlm.nih.gov/1/', 'label': 'PubMed'}


def test_product_page_counts_for_product_rows_only():
    assert source_counts(PRODUCT, '', ALLOWLIST, 'product')
    for role in (False, 'names', 'taxonomy'):
        assert not source_counts(PRODUCT, '', ALLOWLIST, role), role
    assert not source_counts({'url': 'http://www.maker.example/x', 'label': 'x'}, '', ALLOWLIST, 'product'), 'https only'
    assert source_counts(PUBMED, '', ALLOWLIST, 'product'), 'an ordinary source still counts for a product row'


def test_product_row_on_a_product_page_keeps_only_the_form():
    doc = allowlisted(manjista_as('Testprod', 'Testia prodii'))
    form = copy.deepcopy(doc['dosage_forms'][0])
    form.update(dosage='2 capsules', uses_html='<p>For indigestion</p>', content_specification='500 mg root powder',
                brand_name='Maker Musta', company='Maker Ltd', sources=[dict(PRODUCT)])
    for nt in form['notes']:
        nt['sources'] = []
    both = copy.deepcopy(form)
    both['sources'] = [dict(PRODUCT), dict(PUBMED)]
    doc['dosage_forms'] = [form, both]
    food = copy.deepcopy(doc['food_forms'][0])
    use = copy.deepcopy(doc['medical_uses'][0])
    use['sources'] = [dict(PRODUCT)]
    for nt in use['notes']:
        nt['sources'] = []
    doc['medical_uses'] = [use]
    clean, _, _, log = clean_document(doc, ALLOWLIST)

    first = clean['dosage_forms'][0]
    assert first['dosage_form'] == form['dosage_form'] and first['sources'] == [PRODUCT], 'the form stays on a product page'
    assert first['dosage'] == '' and first['uses_html'] == '' and first['content_specification'] == '', \
        'its content, dose and uses go'
    assert first['notes'] == [], 'and its notes, which no source supports'
    assert any('dosage_forms[0]: content_specification, dosage, uses_html blanked' in line for line in log), log
    assert clean['dosage_forms'][1]['dosage'] == '2 capsules', 'another source keeps the dose'
    assert [row['company'] for row in clean['dosage_forms']] == ['', ''], 'never a company name'
    form['company'] = 'OTC'
    assert clean_document(doc, ALLOWLIST)[0]['dosage_forms'][0]['company'] == 'OTC', 'decision record 0003 values stay'
    assert clean['medical_uses'] == [], 'a product page is no source for a medical use'
    food['sources'] = [dict(PRODUCT)]
    doc['food_forms'] = [food]
    assert clean_document(doc, ALLOWLIST)[0]['food_forms'], 'a food form on a product page stays'


def test_validation_counts_a_product_page_for_the_form_row_only():
    assert claim_role('dosage_forms[0]') == 'product' and claim_role('food_forms[2]') == 'product'
    assert claim_role('dosage_forms[0].notes[0]') is False and claim_role('medical_uses[0]') is False
    assert claim_role('names.3[0]') == 'names' and claim_role('drug.family') == 'taxonomy'


def test_a_shop_page_is_a_product_page_and_an_allowlisted_one_is_not():
    """D6: the importer drops product (company or shop) pages from what it writes, so they never reach the site."""
    from drugai.clean import on_product_page
    assert on_product_page(PRODUCT, ALLOWLIST)
    assert not on_product_page(PUBMED, ALLOWLIST)
    assert not on_product_page({'url': '', 'label': 'Ayurvedic Pharmacopoeia of India', 'library': 'api-1-3'}, ALLOWLIST)
