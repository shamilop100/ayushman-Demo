"""Decision record 0003, section 14 (ai_research/decisions/0003-context/pharmacodynamics.md): the owner's context for
Pharmacodynamics. Pure tests (no database, no web) on the gate, the Admin fixes list and the claims; the page and the
Admin form are in tests/web/test_drug_page_pharmacodynamics_context.py.

  .venv\\Scripts\\python -m pytest tests/ai/py/test_context_pharmacodynamics.py -q
"""
from drugai import admin_rows, export, research

from fixtures import api_library_fixture, manjista_as, run_script, well_sourced, write_json


def doc():
    return well_sourced(manjista_as('Testrule', 'Testia rulei'))


def paths(problems):
    return [p for p, _ in problems]


def pd_row(index_sort, sub_heading, note_html='', **columns):
    """A pharmacodynamics row on one source, with its table columns."""
    row = {'heading': '', 'sub_heading': sub_heading, 'index_sort': index_sort, 'evidence': 'evidence-based',
           'sources': [{'url': 'https://pubmed.ncbi.nlm.nih.gov/12345678/', 'label': 'J Test 2020, PMID 12345678'}],
           'notes': ([{'heading': '', 'html': note_html, 'photo': '', 'photo_tag': '', 'evidence': '', 'sources': []}]
                     if note_html else [])}
    row.update(columns)
    return row


def interaction(index_sort, item, severity, **columns):
    return pd_row(index_sort, item, phytochemical=columns.pop('phytochemical', 'Glycyrrhizin (GZ)'),
                  mechanism=columns.pop('mechanism', 'Additive potassium loss'), severity=severity, **columns)


# ---- P5: interaction Severity is Avoid, Caution, Monitor or Not stated ----------------------------------------

def test_p5_interaction_severity_values():
    assert export.INTERACTION_SEVERITIES == ('Avoid', 'Caution', 'Monitor', 'Not stated')
    assert export.severity_values('pharmacodynamics', 6) == export.INTERACTION_SEVERITIES
    assert export.severity_values('pharmacodynamics', '7') == export.INTERACTION_SEVERITIES
    assert export.severity_values('pharmacodynamics', 1) == export.SEVERITIES == ('Mild', 'Moderate', 'Severe',
                                                                                 'Not stated')
    # pharmacovigilance has the owner's own list (0003-context/pharmacovigilance.md, P4)
    assert export.severity_values('pharmacovigilance', 0) == export.PV_SEVERITIES


def test_p5_the_gate_takes_the_docx_severity_at_drug_and_food_interactions():
    d = doc()
    d['pharmacodynamics'] += [interaction(6, 'Digoxin', 'Avoid'), interaction(6, 'Thiazide diuretics', 'Monitor'),
                              interaction(7, 'High salt intake', 'Caution'), interaction(7, 'Grapefruit juice', '')]
    assert research.pharmacodynamics_table_problems(d) == []
    for value in ('Moderate', 'Severe', 'Mild', 'Avoid or monitor', 'caution'):
        d['pharmacodynamics'][2]['severity'] = value
        problems = research.pharmacodynamics_table_problems(d)
        assert paths(problems) == ['pharmacodynamics[2].severity'], value
        assert 'Avoid, Caution, Monitor, Not stated' in problems[0][1] and '0003' in problems[0][1], problems


def test_p5_pharmacovigilance_keeps_mild_moderate_severe():
    d = doc()
    pv = [r for r in d['pharmacovigilance'] if int(r['index']) == 0]
    assert pv, 'the fixture has a side effect row'
    i = d['pharmacovigilance'].index(pv[0])
    d['pharmacovigilance'][i].update(phytochemical='Whole drug', severity='Moderate')
    assert 'pharmacovigilance[%d].severity' % i not in paths(research.pharmacovigilance_table_problems(d))
    d['pharmacovigilance'][i]['severity'] = 'Caution'
    assert 'pharmacovigilance[%d].severity' % i in paths(research.pharmacovigilance_table_problems(d))


def test_p5_an_admin_interaction_severity_outside_the_new_values_is_listed():
    d = doc()
    d['pharmacodynamics'] += [interaction(6, 'Digoxin', 'Moderate'), interaction(7, 'High salt intake', 'Caution')]
    fixes = [(p, m) for p, rule, m in admin_rows.admin_fixes(d) if rule == 'E14.6']
    assert [p for p, _ in fixes] == ['pharmacodynamics[2].severity'], fixes
    assert 'Avoid, Caution, Monitor, Not stated' in fixes[0][1]


def test_p5_gate_on_a_file_with_the_docx_interaction_tables(tmp_path):
    d = doc()
    d['pharmacodynamics'] += [
        pd_row(1, 'Distal nephron', phytochemical='Glycyrrhetinic acid (GA)',
               effect='Inhibits 11-beta-hydroxysteroid dehydrogenase type 2'),
        interaction(6, 'Digoxin', 'Avoid', mechanism='Hypokalaemia increases digoxin toxicity'),
        interaction(7, 'High salt intake', 'Caution', mechanism='Compounds sodium retention'),
    ]
    library = api_library_fixture(tmp_path)
    path = write_json(tmp_path, 'testia-rulei.json', d)
    code, out, _ = run_script('check_research.py', [path, '--library', library, '--reference-dir', str(tmp_path)])
    assert code == 0, out
    d['pharmacodynamics'][-1]['severity'] = 'Moderate'
    write_json(tmp_path, 'testia-rulei.json', d)
    code, out, _ = run_script('check_research.py', [path, '--library', library, '--reference-dir', str(tmp_path)])
    assert code == 1 and 'pharmacodynamics[4].severity' in out, out


# ---- P2: thirteen headings; Preclinical Pharmacological Findings (13) is not researched ---------------------------

def test_p2_a_research_row_at_heading_13_is_refused():
    d = doc()
    assert research.preclinical_finding_problems(d) == []
    d['pharmacodynamics'] += [pd_row(13, 'Reduced brain acetylcholinesterase activity', phytochemical='Almond paste',
                                     model='Rats')]
    problems = research.preclinical_finding_problems(d)
    assert paths(problems) == ['pharmacodynamics[2]'], problems
    assert 'experimental_pharmacology' in problems[0][1] and '0003' in problems[0][1]


def test_p2_heading_13_is_no_research_target():
    d = doc()
    d['searched'] = [s for s in d['searched'] if s['section'] != 'pharmacodynamics.13']
    assert 'pharmacodynamics.13' not in research.unexplained_targets(d)
    # the twelve others still are (E6.4)
    d['searched'] = [s for s in d['searched'] if s['section'] != 'pharmacodynamics.12']
    assert 'pharmacodynamics.12' in research.unexplained_targets(d)


def test_p2_gate_refuses_heading_13(tmp_path):
    d = doc()
    d['pharmacodynamics'] += [pd_row(13, 'Reduced brain acetylcholinesterase activity', phytochemical='Almond paste',
                                     model='Rats')]
    library = api_library_fixture(tmp_path)
    path = write_json(tmp_path, 'testia-rulei.json', d)
    code, out, _ = run_script('check_research.py', [path, '--library', library, '--reference-dir', str(tmp_path)])
    assert code == 1 and 'pharmacodynamics[2]' in out and 'experimental_pharmacology' in out, out


# ---- P6: heading 5 is shown as "Relative Efficacy and Potency"; the stored text stays ------------------------------

def test_p6_the_stored_heading_does_not_change():
    assert export.PHARMACODYNAMICS_HEADINGS[5] == 'Relative Efficiency and Potency'
    assert export.PHARMACODYNAMICS_SHOWN_HEADINGS == {5: 'Relative Efficacy and Potency'}
