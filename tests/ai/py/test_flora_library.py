"""Tests for the flora library (ticket 14, decision record 0002, E15.1): the loader and the "pages that name this Drug"
lookup (tools/ai/drugai/library.py, tools/ai/flora_pages.py), and the gate's rule that a flora counts only for the
description and the part used. The lookup is tested on page text (a volume's page-text cache), no PDF needed."""
import json
import os
import subprocess
import sys

from drugai import library as lib

from fixtures import manjista_as, run_script, well_sourced, write_json

DEMO = os.path.dirname(os.path.dirname(os.path.dirname(os.path.dirname(os.path.abspath(__file__)))))

# Flora of British India, Vol. II as its OCR text layer reads, shortened: PDF page 3 is printed page 313 (offset 310)
FBI_PAGES = [
    'THE FLORA OF BRITISH INDIA\nVOL. II.',
    'Prunus.] LI. ROSACEAE. (J. D. Hooker.) 312\n3. PRUNUS, Linn.\nTrees or shrubs ...',
    'Prunus.] LI. ROSACEA. (J. D. Hooker.) 313\nP. AMTGDALTJS, Baill. ; leaves appearing after the flowers oblong-lanceolate'
    ' ser-\nrulate, petiole glandular.\nAmygdalus  communis,  Linn.;  Roxh.  Fl.  Ind.  ii.  500. — The  almond.\n'
    'Cultivated in the cooler parts of India.',
    '314 LI. ROSACEAE. [Prunus.\nP. PERSICA, Benth. Amygdalus persica, Linn. — The peach.',
]


def flora_index(tmp_path, pages=FBI_PAGES):
    """A flora index with one volume whose page-text cache holds `pages`."""
    folder = tmp_path / 'flora'
    folder.mkdir()
    (folder / 'fbi-vol-2.pages.json').write_text(json.dumps(pages), encoding='utf-8')
    index = {'volumes': [{'id': 'fbi-2', 'label': 'Hooker, The Flora of British India, Vol. II', 'file': 'fbi-vol-2.pdf',
                          'downloaded_from': 'https://archive.org/details/floraofbritishin02hook', 'printed_offset': 310,
                          'sections': ['description', 'parts_used']}]}
    path = folder / 'index.json'
    path.write_text(json.dumps(index), encoding='utf-8')
    return str(path)


def test_lookup_finds_the_page_that_names_a_synonym_and_cites_the_printed_page(tmp_path):
    flora = lib.load_flora(flora_index(tmp_path))
    hits = lib.flora_pages(['Prunus dulcis', 'Amygdalus communis'], flora)
    assert hits == [{'volume': 'fbi-2', 'page': 3, 'printed_page': 313, 'matched_on': 'Amygdalus communis',
                     'source': {'url': '', 'label': 'Hooker, The Flora of British India, Vol. II, p. 313', 'page': 3,
                                'library': 'fbi-2'}}]


def test_lookup_finds_a_species_printed_with_its_genus_abbreviated_under_the_genus(tmp_path):
    """Hooker prints a species as "P. PERSICA" under the genus Prunus (its name in the page's running head)."""
    flora = lib.load_flora(flora_index(tmp_path))
    assert [h['printed_page'] for h in lib.flora_pages(['Prunus persica'], flora)] == [314]
    assert lib.flora_pages(['Pyrus persica'], flora) == [], 'the abbreviation counts only under its own genus'


def test_a_volume_whose_pdf_is_not_there_is_skipped_and_named(tmp_path):
    index = flora_index(tmp_path)
    data = json.loads(open(index, encoding='utf-8').read())
    data['volumes'].append(dict(data['volumes'][0], id='foc-9', label='Flora of China, Vol. 9', file='foc-vol-9.pdf'))
    with open(index, 'w', encoding='utf-8') as f:
        json.dump(data, f)
    flora = lib.load_flora(index)
    assert [h['volume'] for h in lib.flora_pages(['Amygdalus communis'], flora)] == ['fbi-2']
    p = run_lookup('Almond | Prunus dulcis', '--flora', index)
    assert p.returncode == 0, p.stderr
    assert json.loads(p.stdout)['missing'] == ['foc-9']


# --- the lookup script ---------------------------------------------------------------------------------------------------

def run_lookup(*args):
    return subprocess.run([sys.executable, os.path.join(DEMO, 'tools', 'ai', 'flora_pages.py'), *args],
                          capture_output=True, text=True, encoding='utf-8')


def test_lookup_script_adds_the_synonyms_of_the_drugs_pharmacopoeia_monographs(tmp_path):
    """Almond: the UPI's Badam Shireen monograph lists Amygdalus communis, the name Hooker prints."""
    out = tmp_path / 'out' / 'prunus-dulcis.json'
    p = run_lookup('Almond | Prunus dulcis', '--flora', flora_index(tmp_path), '--out', str(out))
    assert p.returncode == 0, p.stderr
    doc = json.loads(out.read_text(encoding='utf-8'))
    assert doc['drug'] == 'Almond | Prunus dulcis' and doc['count'] == 1
    assert 'Amygdalus communis' in doc['names'] and doc['names'][0] == 'Prunus dulcis'
    assert doc['pages'][0]['source'] == {'url': '', 'label': 'Hooker, The Flora of British India, Vol. II, p. 313',
                                         'page': 3, 'library': 'fbi-2'}


def test_lookup_script_takes_an_extra_name_and_finding_nothing_is_not_an_error(tmp_path):
    index = flora_index(tmp_path)
    p = run_lookup('Liquorice | Glycyrrhiza glabra', '--flora', index)
    assert p.returncode == 0, p.stderr
    assert json.loads(p.stdout)['pages'] == []
    p = run_lookup('Peach | Testia persica', '--flora', index, '--name', 'Amygdalus persica')
    assert [x['printed_page'] for x in json.loads(p.stdout)['pages']] == [314]


def test_lookup_script_refuses_a_missing_drug_and_an_unreadable_index(tmp_path):
    assert run_lookup().returncode == 1
    bad = tmp_path / 'index.json'
    bad.write_text('{}')
    p = run_lookup('x | Y z', '--flora', str(bad))
    assert p.returncode == 1 and 'cannot read the flora index' in p.stderr


# --- the gate: a flora counts only for the description and the part used ----------------------------------------------

def flora_source(printed=313, page=3):
    return {'url': '', 'label': 'Hooker, The Flora of British India, Vol. II, p. %d' % printed, 'page': page,
            'library': 'fbi-2'}


def gate(tmp_path, doc):
    """check_research.py on doc, with a library index holding an API volume and a flora volume (sections)."""
    library = write_json(tmp_path, 'library.json', {
        'volumes': [{'id': 'api-1-3', 'label': 'Ayurvedic Pharmacopoeia of India, Part I, Vol. III',
                     'file': 'api-part1-vol3.pdf', 'downloaded_from': 'https://example.org/API-Vol-3.pdf'},
                    {'id': 'fbi-2', 'label': 'Hooker, The Flora of British India, Vol. II', 'file': 'fbi-vol-2.pdf',
                     'downloaded_from': 'https://archive.org/details/floraofbritishin02hook', 'printed_offset': 310,
                     'sections': ['description', 'parts_used']}],
        'monographs': []})
    state = write_json(tmp_path, 'state.json', {'schema_version': 1, 'drugs': []})
    path = write_json(tmp_path, 'testia-florai.json', doc)
    code, out, err = run_script('check_research.py', [path, '--state', state, '--library', library])
    return code, out + err


def test_gate_counts_a_flora_in_the_description_and_the_part_used_only(tmp_path):
    doc = well_sourced(manjista_as('Testflora', 'Testia florai'))
    doc['description'][0]['sources'] = [flora_source()]
    doc['parts_used'][0]['sources'] = [flora_source()]
    code, out = gate(tmp_path, doc)
    assert code == 0, 'a flora cited for the description and the part used passes\n' + out
    doc['medical_uses'][0]['sources'] = [dict(flora_source(), label='Classical · Ayurveda · ' + flora_source()['label'])]
    doc['names']['2'][0]['sources'] = [flora_source()]
    code, out = gate(tmp_path, doc)
    assert code == 1, out
    assert 'medical_uses[0]: source' in out and 'Flora of British India' in out \
        and 'counts only in description, parts_used' in out, 'a flora is no source for a use, and says where it counts\n' + out
    assert 'names.2[0]: source' in out, 'nor for a name\n' + out


# --- the committed index ---------------------------------------------------------------------------------------------

def test_committed_index_lists_the_flora_of_british_india_and_the_default_library_cites_it():
    flora = lib.load_flora()
    fbi = [v for v in flora['volumes'].values() if v['id'].startswith('fbi-')]
    assert [v['id'] for v in fbi] == ['fbi-%d' % n for n in range(1, 8)]
    assert all(v['sections'] == ['description', 'parts_used'] for v in flora['volumes'].values())
    assert all(v['downloaded_from'].startswith('https://archive.org/details/floraofbritishin0') for v in fbi)
    # the owner's download for Liquorice (Fabaceae): Glycyrrhiza glabra on printed page 510
    assert flora['volumes']['foc-10']['file'] == 'foc-vol-10.pdf' and flora['volumes']['foc-10']['printed_offset'] == -16
    library = lib.load()
    assert all(library['volumes'][vid]['sections'] == ['description', 'parts_used'] for vid in flora['volumes'])
