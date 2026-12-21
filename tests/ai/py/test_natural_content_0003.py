"""Decision record 0003, section 8: Natural contents (ai_research/decisions/0003-context/natural_content.md). Pure tests
(no database): the counts, Range/Value with a unit, a note on every row, the bulleted general note, "Glycyrrhizin (GZ)"
in the cells, the schema and the importer's cap.

  .venv\\Scripts\\python -m pytest tests/ai/py/test_natural_content_0003.py -q
"""
import copy

from drugai import importer, natural_content, wording

from fixtures import manjista_as, well_sourced


def doc():
    return well_sourced(manjista_as('Testnat', 'Testia natii'))


def row(kind, name, value='', notes=True):
    d = doc()
    r = copy.deepcopy(d['natural_content'][0])
    r.update(type=kind, phyto_chemical=name, range_of_value=value)
    if not notes:
        r['notes'] = []
    return r


def paths(found):
    return [p for p, _ in found]


def with_note(html):
    d = doc()
    d['natural_content_notes'] = [dict(d['natural_content_notes'][0], html=html)]
    return d


# ---- N1: at most 10 nutrients and 12 phytochemicals --------------------------------------------

def test_the_counts_are_ten_nutrients_and_twelve_phytochemicals():
    d = doc()
    d['natural_content'] = [row(0, 'Nutrient %d' % n) for n in range(10)] + [row(1, 'Chemical %d' % n) for n in range(12)]
    assert wording.count_problems(d) == []
    d['natural_content'] += [row(0, 'Nutrient 10'), row(1, 'Chemical 12')]
    assert [m for _, m in wording.count_problems(d)] == ['11 nutrients: keep the 10 most important',
                                                         '13 phytochemicals: keep the 12 most important']


def test_the_importer_keeps_room_for_twelve_phytochemicals_in_all():
    assert importer.PHYTO_CAP == 12


# ---- N4: Range/Value is an amount with its unit, or empty --------------------------------------

def test_a_range_value_is_empty_or_an_amount_with_a_unit():
    for ok in ('', '100-200 mg/g', '2.5 %', '0.4 per cent (HPLC)', '3\u20135 mg/100 g', '1.2 g/kg'):
        assert natural_content.range_value_problem(ok) is None, ok
    for bad in ('high', '12', 'Demo value', 'rich in'):
        assert natural_content.range_value_problem(bad), bad


def test_the_gate_names_the_bad_range_value():
    d = doc()
    d['natural_content'][0]['range_of_value'] = 'high'
    assert paths(natural_content.problems(d)) == ['natural_content[0].range_of_value']


# ---- N5: a note on every row ----------------------------------------------------------------------

def test_a_row_without_a_note_fails():
    d = doc()
    d['natural_content'] = [row(1, 'Alizarin', notes=False)]
    assert paths(natural_content.problems(d)) == ['natural_content[0].notes']
    d['natural_content'] = [row(1, 'Alizarin')]
    assert natural_content.problems(d) == []


# ---- N6: the general note is bullet points, each under 200 words ------------------------------------

def test_the_general_note_is_bullets_only():
    assert natural_content.problems(with_note('<ul><li>One.</li><li>Two.</li></ul>')) == []
    assert paths(natural_content.problems(with_note('<p>A paragraph, not bullets.</p>'))) == ['natural_content_notes[0].html']
    assert paths(natural_content.problems(with_note('<p>Intro.</p><ul><li>One.</li></ul>'))) == ['natural_content_notes[0].html']


def test_each_bullet_is_under_200_words():
    ok = '<ul><li>%s</li><li>%s</li></ul>' % ('word ' * 199, 'word ' * 200)
    assert natural_content.problems(with_note(ok)) == [], 'the limit is per bullet, so 399 words in all pass'
    over = natural_content.problems(with_note('<ul><li>Fine.</li><li>%s</li></ul>' % ('word ' * 201)))
    assert paths(over) == ['natural_content_notes[0].html'] and 'bullet 2 has 201 words' in over[0][1]


# ---- G10: compounds with the full name first -----------------------------------------------------------

def test_a_compound_is_written_with_its_full_name_first():
    d = doc()
    d['natural_content'][0]['phyto_chemical'] = 'GZ'
    assert 'natural_content[0].phyto_chemical' in paths(wording.abbreviation_problems(d, wording.load()))
    d['natural_content'][0]['phyto_chemical'] = 'Glycyrrhizin (GZ)'
    assert 'natural_content[0].phyto_chemical' not in paths(wording.abbreviation_problems(d, wording.load()))


def test_the_importer_keeps_the_general_note_bullets():
    from drugai.clean import clean_html
    html = '<ul><li>Glycyrrhizin (GZ) is the sweet principle.</li><li>Content varies with origin.</li></ul>'
    assert clean_html(html) == html
