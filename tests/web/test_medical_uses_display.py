"""Decision record 0003, Medical uses (ai_research/decisions/0003-context/medical_uses.md, M1, M2, M5-M7): the public
Drug page's and the search page's Medical uses tables. The docx's 11 headings; Type as "Therapeutic action", "In
diseases", "In signs & symptoms"; the SOM-Reference shown as its label cut at 25 characters, the whole on hover,
linked in a new tab; the Evidence Level, or an Admin row's Reliability when it has none.

No database: the helpers in web/drugs/medical_uses.py, and the templates rendered with rows given here.
"""
import re

import django

django.setup()

from django.template import loader  # noqa: E402

from drugs import medical_uses  # noqa: E402

HEADINGS = ['SLNO', 'Type', 'Diseases/Action', 'Disease Condition', 'Part Used', 'Route of Administration',
            'Dosage Form', 'Dosage', 'SOM-Reference', 'Evidence Level', 'Notes']
PMID_REF = 'Evid Based Complement Alternat Med 2012, PMID 21747893 (https://pubmed.ncbi.nlm.nih.gov/21747893/)'


def test_type_labels_are_the_docx_words():
    assert [medical_uses.type_label(v) for v in (0, '0', 1, '1', 2, '2')] == [
        'Therapeutic action', 'Therapeutic action', 'In diseases', 'In diseases',
        'In signs & symptoms', 'In signs & symptoms']
    assert medical_uses.type_label(None) == 'Therapeutic action', "PHP 7: null == 0, as the PHP page printed it"


def test_a_reference_is_its_label_cut_at_25_characters_linked_to_its_url():
    cell = medical_uses.reference_cell(PMID_REF)
    assert cell == {'short': 'Evid Based Complement Alt…', 'full': PMID_REF,
                    'url': 'https://pubmed.ncbi.nlm.nih.gov/21747893/'}
    assert len(cell['short']) == 26


def test_a_short_reference_is_not_cut():
    cell = medical_uses.reference_cell('J Test 2020, PMID 1 (https://pubmed.ncbi.nlm.nih.gov/1/)')
    assert cell['short'] == 'J Test 2020, PMID 1' and cell['url'] == 'https://pubmed.ncbi.nlm.nih.gov/1/'


def test_a_classical_reference_without_url_is_text():
    ref = 'Ayu · Ayurvedic Pharmacopoeia of India, Part I, Vol. I, p. 169'
    assert medical_uses.reference_cell(ref) == {'short': 'Ayu · Ayurvedic Pharmacop…', 'full': ref, 'url': ''}


def test_a_bare_link_and_no_reference():
    url = 'https://pmc.ncbi.nlm.nih.gov/articles/PMC1234567/'
    assert medical_uses.reference_cell(url) == {'short': 'https://pmc.ncbi.nlm.nih.…', 'full': url, 'url': url}
    assert medical_uses.reference_cell('') is None and medical_uses.reference_cell(None) is None


def test_the_evidence_level_falls_back_to_the_reliability():
    assert medical_uses.evidence_level({'DMU_EVIDENCE_LEVEL': '(RCT, Level 1b)', 'EFF_EFFICENCY': 'Clinical evidence'}) \
        == '(RCT, Level 1b)'
    assert medical_uses.evidence_level({'DMU_EVIDENCE_LEVEL': None, 'EFF_EFFICENCY': 'Traditional use'}) == 'Traditional use'
    assert medical_uses.evidence_level({'DMU_EVIDENCE_LEVEL': ' ', 'EFF_EFFICENCY': None}) == ''
    assert medical_uses.evidence_level({'EFF_EFFICENCY': 'Traditional use'}) == 'Traditional use', 'not migrated yet'


def rows():
    return medical_uses.decorate([
        {'DMU_TYPE': 1, 'DMU_DISEASE': 'Functional dyspepsia', 'DMU_CONDITION': '', 'part': 'Root', 'DMU_ROA': 'Oral',
         'DMU_DOSAGE_FORM': 'Standardised extract', 'DMU_DOSAGE': '75 mg twice daily (trial)', 'DMU_REFRENCE': PMID_REF,
         'DMU_EVIDENCE_LEVEL': '(RCT, Level 1b)', 'EFF_EFFICENCY': 'Clinical evidence', 'NOTE_EXIST': 0},
        {'DMU_TYPE': 2, 'DMU_DISEASE': 'Admin <row>', 'DMU_CONDITION': '', 'part': '', 'DMU_ROA': '',
         'DMU_DOSAGE_FORM': '', 'DMU_DOSAGE': '', 'DMU_REFRENCE': 'Book "A" & B', 'DMU_EVIDENCE_LEVEL': None,
         'EFF_EFFICENCY': 'Traditional use', 'NOTE_EXIST': 0}])


def cells(html):
    return [re.sub(r'<[^>]+>', '', c).strip() for c in re.findall(r'<t[dh][^>]*>(.*?)</t[dh]>', html, re.S)]


def test_the_drug_page_table():
    html = loader.get_template('drugs/sections/medical_uses.html').render(
        {'n_medical_tables': 2, 'medical_classical': [], 'medical_pharmacological': rows(), 'medical_notes': []})
    head = html[html.index('<thead'):html.index('</thead>')]
    assert cells(head)[:11] == HEADINGS
    assert 'Reliability' not in html and 'Theraputic' not in html
    body = html[html.index('<tbody>'):]
    assert ('<a href="https://pubmed.ncbi.nlm.nih.gov/21747893/" target="_blank" rel="noopener noreferrer" '
            'title="%s">Evid Based Complement Alt…</a>' % PMID_REF) in body
    assert '<span title="Book &#34;A&#34; &amp; B">Book &#34;A&#34; &amp; B</span>' in body, 'escaped, no link'
    found = cells(body)
    assert found[1:3] == ['In diseases', 'Functional dyspepsia'] and found[9] == '(RCT, Level 1b)'
    assert found[12] == 'In signs & symptoms' and found[20] == 'Traditional use'


def test_the_search_page_table():
    found = medical_uses.decorate([dict(r, DMU_USE_TYPE=1, DMU_SINGLE_DRUG_ID=18, DRUG_NAME='Yashtimadhu')
                                   for r in rows()])
    html = loader.get_template('drugs/search/medical_uses.html').render({'rows': found})
    assert 'SOM-Reference' in html and 'Evidence Level' in html and 'Reliability' not in html
    assert 'title="%s">Evid Based Complement Alt…</a>' % PMID_REF in html
    assert '(RCT, Level 1b)' in html and 'Traditional use' in html and 'In diseases' in html


# ---- the Admin form (M7): an Evidence Level field; the list and the forms in the docx's words ----------------------

ADMIN = 'php/Admin/Drugs/front_end/Medical_Users/'


def test_the_admin_form_saves_the_evidence_level_or_null():
    from drugs.save import sections

    class Posted:
        def __init__(self, value):
            self.value = value

        def post(self, name):
            assert name == 'evidence_level_medical_users'
            return self.value
    assert sections._evidence_level(Posted(' (RCT, Level 1b) ')) == '(RCT, Level 1b)'
    assert sections._evidence_level(Posted('')) is None and sections._evidence_level(Posted(None)) is None


def test_the_admin_templates_compile_and_name_the_new_field():
    for name in ('modal_medical_users.php', 'ajax_for_modalEdit_medical_usesDetailes.php', 'section_medical_users.php'):
        template = loader.get_template(ADMIN + name)
        with open(template.origin.name, encoding='utf-8') as f:
            text = f.read()
        assert 'Theraputic' not in text and 'Sypmtoms' not in text, name
        if name != 'section_medical_users.php':
            assert 'name="evidence_level_medical_users"' in text and 'SOM-Reference' in text, name
        assert 'evidence_level' in text, name
