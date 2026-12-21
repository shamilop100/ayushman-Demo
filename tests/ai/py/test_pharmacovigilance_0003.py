"""Decision record 0003, §15 Pharmacovigilance (ai_research/decisions/0003-context/pharmacovigilance.md, ticket
.scratch/liquorice-review/issues/02-pharmacovigilance.md). Pure tests (no database): the gate's pieces, the Admin
fixes, the Admin save handler's values and the public page's template.

  .venv\\Scripts\\python -m pytest tests/ai/py/test_pharmacovigilance_0003.py -q
"""
import os
import re

import pytest

from drugai import admin_rows, export, general_rules, research, wording

from fixtures import DEMO, api_library_fixture, manjista_as, run_script, well_sourced, write_json

MSKCC = {'url': 'https://www.mskcc.org/cancer-care/integrative-medicine/herbs/testia', 'label': 'MSKCC About Herbs'}


def article(label, pmid=28660884):
    return {'url': 'https://pubmed.ncbi.nlm.nih.gov/%d/' % pmid, 'label': label}


def note(html, sources=None):
    return {'heading': '', 'html': html, 'photo': '', 'photo_tag': '', 'evidence': 'evidence-based',
            'sources': sources if sources is not None else []}


def pv_row(index, sub_heading, note_html='', sources=None, **columns):
    row = {'index': index, 'heading': '', 'sub_heading': sub_heading, 'evidence': 'evidence-based',
           'sources': sources if sources is not None else [dict(MSKCC)],
           'notes': [note(note_html)] if note_html else []}
    row.update(columns)
    return row


def doc(rows=None):
    d = well_sourced(manjista_as('Testpv', 'Testia pvi'))
    if rows is not None:
        d['pharmacovigilance'] = rows
    return d


def paths(problems):
    return [p for p, _ in problems]


def messages(problems):
    return ' | '.join(m for _, m in problems)


# ---- P4: Severity or category ------------------------------------------------------------------

PV_VALUES = ('Mild', 'Mild to moderate', 'Moderate', 'Moderate to severe', 'Severe', 'Contraindicated',
             'Not recommended', 'Precaution', 'Not stated')


def test_severity_or_category_is_the_owners_fixed_list():
    assert export.PV_SEVERITIES == PV_VALUES
    for index in (0, 1, 3, 4, 5, 6):
        for value in PV_VALUES:
            row = pv_row(index, 'Hypertension', phytochemical='Whole drug', severity=value)
            if index >= 3:
                row['advice'] = 'Avoid'
            assert research.pharmacovigilance_table_problems(doc([row])) == [], (index, value)
    for value in ('Major', 'Concomitant use not recommended', 'Avoid', 'moderate to Severe'):
        d = doc([pv_row(4, 'Digoxin', phytochemical='Glycyrrhizin (GZ)', severity=value, advice='Avoid')])
        problems = research.pharmacovigilance_table_problems(d)
        assert paths(problems) == ['pharmacovigilance[0].severity'], value
        assert 'Not recommended' in messages(problems) and 'Severity or category' in messages(problems)


def test_pharmacodynamics_keeps_its_own_severity_list():
    d = doc()
    d['pharmacodynamics'] = [{'index_sort': 6, 'heading': '', 'sub_heading': 'Warfarin', 'evidence': 'evidence-based',
                              'phytochemical': 'Whole drug', 'mechanism': 'Not known', 'severity': 'Not recommended',
                              'sources': [dict(MSKCC)], 'notes': []}]
    assert paths(research.pharmacodynamics_table_problems(d)) == ['pharmacodynamics[0].severity']


def test_every_severity_or_category_fits_the_database_column():
    for name in ('ai_import.sql', 'schema.sql'):
        with open(os.path.join(DEMO, 'db', name), encoding='utf-8') as f:
            sql = f.read()
        widths = re.findall(r'severity\W{0,2}\s+VARCHAR\((\d+)\)', sql, re.IGNORECASE)
        assert widths, name
        assert max(len(v) for v in export.PV_SEVERITIES) <= min(int(w) for w in widths), name


def test_a_pregnancy_category_is_not_severity_or_category_wording_of_the_old_list():
    for value in ('Caution', 'Moderate', 'Not stated'):
        d = doc([pv_row(7, 'LactMed', '<p>Whole drug: x.</p>', category=value, advice='Caution')])
        assert paths(research.pharmacovigilance_table_problems(d)) == ['pharmacovigilance[0].category'], value


# ---- P9: letter categories --------------------------------------------------------------------

def test_a_pregnancy_letter_is_written_category_x():
    good = ('Category C', 'Category B2', 'Category X', 'Safety not established; use not recommended')
    for value in good:
        d = doc([pv_row(7, 'Therapeutic Goods Administration (Australia)', '<p>Whole drug: x.</p>', category=value)])
        assert research.pharmacovigilance_category_problems(d) == [], value
    for value, fix in (('C', 'Category C'), ('B2', 'Category B2'), ('category c', 'Category C'),
                       ('Pregnancy category D', 'Category D'), ('Cat. X', 'Category X')):
        d = doc([pv_row(7, 'Food and Drug Administration (United States)', '<p>Whole drug: x.</p>', category=value)])
        problems = research.pharmacovigilance_category_problems(d)
        assert paths(problems) == ['pharmacovigilance[0].category'], value
        assert '"%s"' % fix in messages(problems), (value, messages(problems))


def test_a_hales_level_is_written_l1_to_l5():
    for value in ('L3', 'L1', 'Compatible'):
        d = doc([pv_row(8, "Hale's Medications and Mothers' Milk", '<p>Whole drug: x.</p>', category=value)])
        assert research.pharmacovigilance_category_problems(d) == [], value
    for value, fix in (('l3', 'L3'), ('L 3', 'L3'), ('Lactation risk category L2', 'L2'), ('L-4', 'L4')):
        d = doc([pv_row(8, "Hale's Medications and Mothers' Milk", '<p>Whole drug: x.</p>', category=value)])
        problems = research.pharmacovigilance_category_problems(d)
        assert paths(problems) == ['pharmacovigilance[0].category'], value
        assert '"%s"' % fix in messages(problems), (value, messages(problems))


def test_letter_checks_touch_only_pregnancy_and_breast_feeding():
    d = doc([pv_row(0, 'C', phytochemical='Whole drug', severity='Mild')])
    assert research.pharmacovigilance_category_problems(d) == []


# ---- P8: human-study rows ---------------------------------------------------------------------

def test_a_human_study_row_passes_and_an_animal_one_does_not():
    study = pv_row(7, 'Case-control study', '<p>Whole drug: 95 preterm cases and 107 controls.</p>',
                   sources=[article('(CC, Level 3b) Am J Epidemiol 2002, PMID 12396997', 12396997)],
                   category='Preterm birth', trimester='Delivery outcome', advice='Avoid',
                   exposure='Glycyrrhizin (GZ) 500 mg a week or more')
    milk = pv_row(8, 'Case series', '<p>Glycyrrhizin (GZ): detected in 2 of 10 women.</p>',
                  sources=[article('(CS, Level 4) Clin Pharmacol Ther 2005, PMID 15900000', 15900000)],
                  category='Glycyrrhizin detected in breast milk', exposure='Licorice extract, about 400 mg a day')
    d = doc([study, milk])
    assert research.pharmacovigilance_table_problems(d) == []
    assert research.pharmacovigilance_category_problems(d) == []
    assert research.pharmacovigilance_evidence_problems(d) == []
    assert research.pharmacology_block_problems(d) == []
    for sub_heading, category in (('Animal study (rats)', 'Reduced fetal weight'),
                                  ('Developmental toxicity study', 'Fetal resorption in rats'),
                                  ('In vitro study', 'Placental cell toxicity')):
        d = doc([pv_row(7, sub_heading, '<p>Whole drug: x.</p>', category=category)])
        problems = research.pharmacovigilance_category_problems(d)
        assert len(problems) == 1 and 'Toxicity' in messages(problems), (sub_heading, problems)


def test_an_editorial_or_not_retrieved_row_is_still_refused():
    lists = wording.load()
    d = doc([pv_row(7, 'Working equivalent (editorial, not official)', '<p>Whole drug: x.</p>',
                    category='D-equivalent for sustained heavy intake')])
    assert wording.invented_category_problems(d, lists) != []
    d = doc([pv_row(8, 'Effects in breastfed infants', '<p>Whole drug: not retrieved; left empty.</p>',
                    category='No data')])
    assert wording.not_retrieved_problems(d, lists) != []


# ---- P6: evidence labels on article sources ---------------------------------------------------

def test_an_article_on_a_table_row_carries_its_evidence_label():
    labelled = '(SR/MA, Level 1a) J Hypertens 2017, PMID 28660884'
    d = doc([pv_row(0, 'Hypertension', sources=[article(labelled)], phytochemical='Whole drug', severity='Moderate')])
    assert research.pharmacovigilance_evidence_problems(d) == []
    assert general_rules.reference_label_problem(article(labelled), wording.load()) == ''
    d['pharmacovigilance'][0]['sources'] = [article('J Hypertens 2017, PMID 28660884')]
    problems = research.pharmacovigilance_evidence_problems(d)
    assert paths(problems) == ['pharmacovigilance[0].sources[0]'] and '(SR/MA, Level 1a)' in messages(problems)
    d['pharmacovigilance'][0]['sources'] = [article('(SR/MA, Level 1b) J Hypertens 2017, PMID 28660884')]
    assert 'OCEBM' in messages(research.pharmacovigilance_evidence_problems(d))
    # on a note too
    d['pharmacovigilance'][0]['sources'] = [dict(MSKCC)]
    d['pharmacovigilance'][0]['notes'] = [note('<p>Chronic intake.</p>', [article('J Hypertens 2017, PMID 28660884')])]
    assert paths(research.pharmacovigilance_evidence_problems(d)) == ['pharmacovigilance[0].notes[0].sources[0]']


def test_monographs_and_bullet_headings_need_no_evidence_label():
    rows = [pv_row(5, 'Hypertension', sources=[{'url': 'https://www.ema.europa.eu/en/x', 'label': 'EMA/HMPC/571119/2010'}],
                   phytochemical='Whole drug', severity='Not recommended', advice='Avoid'),
            pv_row(2, 'Acute toxicity', '<p>Whole drug: LD50 above 2 g/kg, oral, rats.</p>',
                   sources=[article('Food Chem Toxicol 2006, PMID 16000000', 16000000)]),
            pv_row(9, 'Children', '<p>Whole drug: not recommended under 12 years.</p>',
                   sources=[article('Pediatrics 2010, PMID 20000000', 20000000)])]
    assert research.pharmacovigilance_evidence_problems(doc(rows)) == []


def test_the_reference_check_still_wants_the_journal_form_after_a_label():
    lists = wording.load()
    assert general_rules.reference_label_problem(article('(RCT, Level 1b) J Test'), lists) != ''
    assert general_rules.reference_label_problem(article('(RCT, Level 1b) J Test 2020, PMID 7'), lists) == ''


# ---- P10, P11: word limits --------------------------------------------------------------------

def words(n):
    return ' '.join(['word'] * n)


def test_toxicity_and_elderly_use_are_under_250_words_each():
    lists = wording.load()
    mine = [w for w in lists['word_limits'] if '0003-context/pharmacovigilance.md' in w.get('rule', '')]
    assert sorted((w['heading'], w['max'], w['per']) for w in mine) == [(2, 250, 'all'), (9, 250, 'all')]
    for heading in (2, 9):
        rows = [pv_row(heading, 'Point one', '<p>Whole drug: %s</p>' % words(120)),
                pv_row(heading, 'Point two', '<p>Whole drug: %s</p>' % words(120))]
        assert wording.word_limit_problems(doc(rows), lists) == [], heading
        rows[1]['notes'][0]['html'] = '<p>Whole drug: %s</p>' % words(140)
        problems = wording.word_limit_problems(doc(rows), lists)
        assert paths(problems) == ['pharmacovigilance'] and 'over the limit of 250' in messages(problems), heading
    # other headings do not count
    rows = [pv_row(0, 'Point', '<p>%s</p>' % words(300), phytochemical='Whole drug', severity='Mild')]
    assert wording.word_limit_problems(doc(rows), lists) == []


def test_a_word_limit_can_count_only_one_fixed_heading():
    d = doc([pv_row(2, 'A', '<p>%s</p>' % words(6)), pv_row(9, 'B', '<p>%s</p>' % words(6))])
    limit = {'where': r'pharmacovigilance\[\d+\]\.notes\[\d+\]\.html', 'max': 10, 'per': 'all', 'rule': 'test'}
    assert paths(wording.word_limit_problems(d, {'word_limits': [limit]})) == ['pharmacovigilance']
    assert wording.word_limit_problems(d, {'word_limits': [dict(limit, heading=2)]}) == []
    with pytest.raises(RuntimeError):
        wording.word_limit_problems(d, {'word_limits': [dict(limit, heading='2')]})


# ---- P12: no row cites another row ------------------------------------------------------------

def test_no_row_cites_another_row():
    for text in ('Human observational data, rows 5-7', 'See row 3.', 'Rows 1\u20134, 6\u20137',
                 'GZ causes potassium loss (Part 2, Section 14)'):
        d = doc([pv_row(7, 'LactMed', '<p>Whole drug: %s</p>' % text, category='No category assigned')])
        assert paths(research.row_reference_problems(d)) == ['pharmacovigilance[0].notes[0].html'], text
    d = doc([pv_row(7, 'LactMed', '<p>Whole drug: stop 2 weeks before surgery; 5-7 days.</p>', category='No data')])
    assert research.row_reference_problems(d) == []
    d['pharmacovigilance'][0]['sources'] = [{'url': '', 'label': 'Rows 1-4, 6-7', 'library': 'x'}]
    assert paths(research.row_reference_problems(d)) == ['pharmacovigilance[0].sources[0]']


# ---- the gate ---------------------------------------------------------------------------------

def test_the_gate_runs_the_pharmacovigilance_checks(tmp_path):
    d = doc([pv_row(7, 'Food and Drug Administration (United States)', '<p>Whole drug: see rows 5-7.</p>',
                    category='C', advice='Avoid'),
             pv_row(0, 'Hypertension', sources=[article('J Hypertens 2017, PMID 28660884')],
                    phytochemical='Whole drug', severity='Moderate')])
    path = write_json(tmp_path, 'testia-pvi.json', d)
    library = api_library_fixture(tmp_path)
    code, out, _ = run_script('check_research.py', [path, '--library', library, '--reference-dir', str(tmp_path)])
    assert code == 1
    for cell in ('pharmacovigilance[0].category', 'pharmacovigilance[0].notes[0].html',
                 'pharmacovigilance[1].sources[0]'):
        assert cell in out, (cell, out)


# ---- Admin -------------------------------------------------------------------------------------

def test_admin_fixes_use_the_severity_or_category_list():
    d = doc([pv_row(5, 'Hypertension', '<p>Whole drug: x.</p>', phytochemical='Whole drug',
                    severity='Not recommended', advice='Avoid'),
             pv_row(3, 'Kidney disease', '<p>Whole drug: x.</p>', phytochemical='Whole drug', severity='Major',
                    advice='Avoid')])
    fixes = [(p, rule) for p, rule, _ in admin_rows.admin_fixes(d) if rule == 'E14.6']
    assert fixes == [('pharmacovigilance[1].severity', 'E14.6')]


def _web():
    """web/ on sys.path and Django set up (no database connection is opened)."""
    import sys
    web = os.path.join(DEMO, 'web')
    if web not in sys.path:
        sys.path.insert(0, web)
    os.environ.setdefault('DJANGO_SETTINGS_MODULE', 'ayushman.settings')
    import django
    django.setup()


def _web_file(*parts):
    with open(os.path.join(DEMO, 'web', *parts), encoding='utf-8') as f:
        return f.read()


ADMIN = ('phpsite', 'jinja2', 'php', 'Admin', 'Drugs', 'front_end')


@pytest.mark.parametrize('parts', [ADMIN + ('Pharmacovigilance', 'modal_pharmacovigilance.php'),
                                   ADMIN + ('ajax_for_editing_notes.php',)])
def test_the_admin_forms_offer_the_severity_or_category_list(parts):
    text = _web_file(*parts)
    start = text.index('name="pv_severity"')
    select = text[start:text.index('</select>', start)]
    assert re.findall(r'<option value="([^"{]+)"', select) == list(PV_VALUES), parts
    assert 'Severity or category' in text


def test_the_admin_list_and_public_page_say_severity_or_category():
    macros = _web_file(*ADMIN + ('Pharmacovigilance', 'section_pharmacovigilance.php.macros'))
    assert "'Severity or category': 'severity'" in macros and "'Severity': 'severity'" not in macros
    _web()
    from drugs import views
    for index in (0, 1, 3, 4, 5, 6):
        assert ('Severity or category', 'severity') in views.VIGILANCE_TABLE_COLUMNS[index]
    assert ('Severity', 'severity') in views.DYNAMICS_TABLE_COLUMNS[6], 'pharmacodynamics keeps its header'


def test_the_admin_save_handler_keeps_the_new_values():
    _web()
    from drugs.save import pharmacology

    class Save:
        def __init__(self, posted):
            self.posted_values = posted

        def post(self, name):
            return self.posted_values.get(name, '')

    for value in PV_VALUES:
        cols = pharmacology._vigilance_table_values(Save({'pv_phytochemical': 'Whole drug', 'pv_severity': value,
                                                          'pv_advice': 'Avoid'}), '5')
        assert cols[pharmacology.VIGILANCE_COLUMNS.index('severity')] == value
    cols = pharmacology._vigilance_table_values(Save({'pv_severity': 'Major'}), '5')
    assert cols[pharmacology.VIGILANCE_COLUMNS.index('severity')] is None
    # pharmacodynamics keeps its list
    cols = pharmacology._dynamics_table_values(Save({'pd_severity': 'Not recommended'}), '6')
    assert cols[pharmacology.DYNAMICS_COLUMNS.index('severity')] is None


# ---- the public page ----------------------------------------------------------------------------

def _render(blocks, **extra):
    _web()
    from django.template import engines
    return engines['jinja2'].get_template('drugs/sections/_index_sort_blocks.html').render(dict(blocks=blocks, **extra))


def _row(**values):
    row = {'id': 1, 'main_heading': 'Heading', 'sub_heading': '', 'heading': '', 'notes': '', 'photo': '',
           'photo_tag': '', 'link': '', 'link_word': '', 'NOTE_EXIST': 1}
    row.update(values)
    return row


def test_the_public_tables_say_evidence_reference():
    _web()
    from drugs import views
    rows = [_row(main_heading='Side Effects', sub_heading='Hypertension', phytochemical='Whole drug',
                 severity='Moderate', link_word='(SR/MA, Level 1a) J Hypertens 2017, PMID 28660884')]
    html = _render([('table', rows, views.VIGILANCE_TABLE_COLUMNS[0])], evidence_header='Evidence / reference')
    heads = [re.sub(r'<[^>]+>|\s+', ' ', h).strip() for h in re.findall(r'<t[hd][^>]*><b>(.*?)</b></t[hd]>', html)]
    assert heads == ['SLNO', 'Item', 'Phytochemical or whole drug', 'Severity or category', 'Evidence / reference',
                     'Notes']
    html = _render([('table', rows, views.DYNAMICS_TABLE_COLUMNS[6])])
    assert '<b>Evidence</b>' in html, 'pharmacodynamics keeps "Evidence"'


def test_toxicity_and_elderly_use_are_bulleted_lists():
    rows = [_row(main_heading='Toxicity / Over dose', sub_heading='Acute toxicity',
                 notes='<p>Whole drug: LD50 above 2 g/kg, oral, rats.</p>'),
            _row(main_heading='Toxicity / Over dose', sub_heading='Chronic intake',
                 notes='<p>Whole drug: pseudoaldosteronism.</p>')]
    html = _render([('bullets', rows, None)])
    assert html.count('<li') == 2 and '<ul' in html and 'Toxicity / Over dose' in html
    assert 'Acute toxicity' in html and 'LD50 above 2 g/kg' in html


def test_the_page_shows_toxicity_and_elderly_use_as_bullets():
    _web()
    from drugs import views
    assert views.VIGILANCE_BULLET_HEADINGS == (2, 9)
