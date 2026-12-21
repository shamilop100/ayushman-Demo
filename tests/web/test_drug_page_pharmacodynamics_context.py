"""Decision record 0003, section 14 (ai_research/decisions/0003-context/pharmacodynamics.md): the public page shows the
docx's exact columns, heading 5 as "Relative Efficacy and Potency", and the Admin form offers the interaction Severity
values. No database: the section template is rendered from rows built here, and the save handler's column values are
read from a stand-in form.
"""
import os
import re

import django

django.setup()

from django.template.loader import get_template  # noqa: E402

from drugs import views  # noqa: E402
from drugs.save import pharmacology  # noqa: E402

NO_IMAGE = '../images/No_Image.png'
ADMIN = os.path.join(os.path.dirname(os.path.dirname(os.path.dirname(os.path.abspath(__file__)))), 'web', 'phpsite',
                     'jinja2', 'php', 'Admin', 'Drugs', 'front_end')


def row(id, index_sort, main_heading, sub_heading='', notes='', link='', link_word='', **columns):
    out = {'id': id, 'single_drug_id': 1, 'main_heading': main_heading, 'index_sort': index_sort,
           'sub_heading': sub_heading, 'phytochemical': None, 'effect': None, 'mechanism': None, 'severity': None,
           'model': None, 'heading': '', 'notes': notes, 'link': link, 'link_word': link_word, 'photo': NO_IMAGE,
           'photo_tag': '', 'NOTE_EXIST': 1 if notes else 0}
    out.update(columns)
    return out


def render(rows):
    return get_template('drugs/sections/pharmacodynamics.html').render({'dynamics_blocks': views.dynamics_blocks(rows)})


def table_after(text, heading):
    """(header cells, [row cells]) of the table under a green heading, tags stripped."""
    start = text.index('<font color="green">%s</font>' % heading)
    table = text[start:text.index('</table>', start)]
    assert 'data_table_' in table, 'searchable (the page makes every data_table_ table a DataTable)'

    def cells(html):
        return [' '.join(re.sub(r'<[^>]+>', ' ', c).split()) for c in re.findall(r'<t[hd][^>]*>(.*?)</t[hd]>', html, re.S)]
    head = cells(table[table.index('<thead'):table.index('</thead>')])
    rows = [cells(r) for r in re.findall(r'<tr>(.*?)</tr>', table[table.index('<tbody>'):], re.S)]
    return head, rows


LIQUORICE = [
    row(1, 1, 'Site Therapeutic Action', 'Distal nephron', '', 'https://pubmed.ncbi.nlm.nih.gov/33000000/',
        'Acta Pharmacol Sin 2021, PMID 33000000', phytochemical='Glycyrrhetinic acid (GA)',
        effect='11-beta-hydroxysteroid dehydrogenase type 2 inhibition'),
    row(2, 6, 'Drug Interactions', 'Digoxin', '<p>Hypokalaemia risk.</p>', 'https://www.mskcc.org/x', 'MSKCC About Herbs',
        phytochemical='Glycyrrhizin (GZ)', mechanism='Hypokalaemia increases digoxin toxicity', severity='Avoid'),
    row(3, 7, 'Food Interaction', 'High salt intake', '<p>Severe adverse effects in people eating a lot of salt.</p>',
        'https://www.nccih.nih.gov/health/licorice-root', 'NCCIH', phytochemical='Glycyrrhizin (GZ)',
        mechanism='Compounds sodium retention', severity='Caution'),
]


def test_site_of_therapeutic_action_has_the_five_docx_columns():
    head, rows = table_after(render(LIQUORICE), 'Site Therapeutic Action')
    assert head == ['SLNO', 'Site', 'Compound', 'Effect', 'Evidence']
    assert rows == [['1', 'Distal nephron', 'Glycyrrhetinic acid (GA)',
                     '11-beta-hydroxysteroid dehydrogenase type 2 inhibition', 'Acta Pharmacol Sin 2021, PMID 33000000']]


def test_interaction_tables_have_the_docx_columns_and_the_reference_ends_the_notes():
    text = render(LIQUORICE)
    head, rows = table_after(text, 'Drug Interactions')
    assert head == ['SLNO', 'Interacting drug', 'Phytochemical involved', 'Mechanism', 'Severity', 'Notes']
    assert rows == [['1', 'Digoxin', 'Glycyrrhizin (GZ)', 'Hypokalaemia increases digoxin toxicity', 'Avoid',
                     'Hypokalaemia risk. [ MSKCC About Herbs ]']]
    assert '<a href="https://www.mskcc.org/x" target="_blank">MSKCC About Herbs</a>' in text, 'the reference links'
    head, rows = table_after(text, 'Food Interaction')
    assert head == ['SLNO', 'Food', 'Phytochemical involved', 'Mechanism', 'Severity', 'Notes']
    assert rows == [['1', 'High salt intake', 'Glycyrrhizin (GZ)', 'Compounds sodium retention', 'Caution',
                     'Severe adverse effects in people eating a lot of salt. [ NCCIH ]']]


def test_a_row_without_note_or_source_leaves_its_notes_cell_empty():
    head, rows = table_after(render([row(1, 6, 'Drug Interactions', 'Aspirin', phytochemical='Whole drug')]),
                             'Drug Interactions')
    assert rows == [['1', 'Aspirin', 'Whole drug', '', '', '']]


def test_a_reference_without_a_link_is_shown_as_text():
    text = render([row(1, 6, 'Drug Interactions', 'Digoxin', '', '', '[C.S, Su-4, S-18]', phytochemical='Whole drug')])
    head, rows = table_after(text, 'Drug Interactions')
    assert rows[0][-1] == '[C.S, Su-4, S-18]', 'a classical short reference has its own brackets'


def test_heading_5_is_shown_as_relative_efficacy_and_potency():
    text = render([row(1, 5, 'Relative Efficiency and Potency', notes='<p>Whole drug: weaker than hydrocortisone.</p>')])
    assert '<font color="green">Relative Efficacy and Potency</font>' in text
    assert 'Efficiency' not in text


def test_other_headings_and_older_preclinical_findings_keep_their_layout():
    text = render([row(1, 0, 'Mechanism of Action', notes='<p>Whole drug: inhibits COX-2.</p>'),
                   row(2, 13, 'Preclinical Pharmacological Findings', 'Reduced brain acetylcholinesterase activity',
                       '<p>150 mg/kg.</p>', 'https://pmc.ncbi.nlm.nih.gov/articles/PMC2937319/', 'Indian J Pharmacol 2010',
                       phytochemical='Almond paste', model='Rats', effect='Improved memory')])
    assert 'Whole drug: inhibits COX-2.' in text
    head, rows = table_after(text, 'Preclinical Pharmacological Findings')
    assert head == ['SLNO', 'Finding', 'Phytochemical or preparation', 'Model', 'Effect', 'Evidence', 'Notes'], \
        'rows imported or entered before 0003 are still shown'
    assert text.index('Mechanism of Action') < text.index('Preclinical Pharmacological Findings')


# ---- the Admin form -----------------------------------------------------------------------------------------

def admin_file(name):
    with open(os.path.join(ADMIN, *name.split('/')), encoding='utf-8') as f:
        return f.read()


def test_admin_forms_offer_the_interaction_severity_and_heading_5():
    for name in ('Pharmacodynamics/modal_pharmacodynamics.php', 'ajax_for_editing_notes.php'):
        html = admin_file(name)
        start = html.index('name="pd_severity"')
        select = html[start:html.index('</select>', start)]
        assert re.findall(r'<option value="(Avoid|Caution|Monitor|Not stated)"', select) == [
            'Avoid', 'Caution', 'Monitor', 'Not stated'], name
        assert 'value="Moderate"' not in select, name
        assert 'Relative Efficacy and Potency' in html and 'Relative Efficiency' not in html, name


class Form:
    def __init__(self, **posted):
        self.posted = posted

    def post(self, name):
        return self.posted.get(name)


def test_the_save_keeps_a_severity_value_of_either_scale():
    columns = list(pharmacology.DYNAMICS_COLUMNS)

    def saved(severity):
        values = pharmacology._dynamics_table_values(Form(pd_phytochemical='Whole drug', pd_mechanism='x',
                                                          pd_severity=severity), '6')
        return values[columns.index('severity')]
    assert [saved(v) for v in ('Avoid', 'Caution', 'Monitor', 'Not stated')] == ['Avoid', 'Caution', 'Monitor',
                                                                                 'Not stated']
    # an older value comes back from the edit form's first option: kept (the Admin fixes list asks for a new one)
    assert saved('Moderate') == 'Moderate'
    assert saved('Avoid or monitor') is None and saved('') is None
