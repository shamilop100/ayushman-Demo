"""Tests for the API index builder (tools/ai/drugai/api_index.py, tools/ai/build_api_index.py): monographs found
from page text, overrides, the index file format. No PDFs needed: pages are given as text."""
import json
import os
import subprocess
import sys

from drugai import api_index

DEMO = os.path.dirname(os.path.dirname(os.path.dirname(os.path.dirname(os.path.abspath(__file__)))))

FRONT = ['Contents\n1. Ajagandha ..... 13\n'] * 8   # pages 1-8: front matter, never a monograph


def pages():
    return FRONT + [
        '1. Ajagandha (Sd.)\nAjagandha consists of dried seeds of Cleome gynandra Linn. (Syn. Gynandropsis gynandra)\n',
        'more of monograph 1\n',
        '2. Musta (Rz.)\nMusta is the dried rhizome of Cyperus rotundus Linn. (Fam. Cyperaceae)\n',
        '3. Notes on storage\nThis page starts with a number but has no monograph opening.\n',
        'APPENDIX 1\n',
    ]


def test_finds_monographs_with_pages_names_and_synonyms():
    assert api_index.monographs('api-1-1', pages()) == [
        {'number': 1, 'name': 'Ajagandha (Sd.)', 'scientific_name': 'Cleome gynandra',
         'synonyms': ['Gynandropsis gynandra'], 'volume': 'api-1-1', 'pages': [9, 10]},
        # the last monograph ends before the appendix; a numbered page without an opening is not a monograph
        {'number': 2, 'name': 'Musta (Rz.)', 'scientific_name': 'Cyperus rotundus',
         'synonyms': [], 'volume': 'api-1-1', 'pages': [11, 12]},
    ]


def test_front_matter_is_never_a_monograph():
    front = ['1. Ajagandha (Sd.)\nAjagandha consists of dried seeds of Cleome gynandra Linn.\n'] * 8
    assert api_index.monographs('v', front) == []


def test_overrides_set_fields_and_report_unknown_monographs():
    found = api_index.monographs('api-1-1', pages())
    errors = api_index.apply_overrides(found, [
        {'volume': 'api-1-1', 'number': 2, 'synonyms': ['Cyperus x'], 'note': 'why'},
        {'volume': 'api-1-1', 'number': 9, 'synonyms': []},
    ])
    assert errors == ['override api-1-1 #9 matches 0 monographs']
    assert found[1]['synonyms'] == ['Cyperus x']
    assert 'note' not in found[1]


def test_problems_list_missing_botanical_names_and_long_ranges():
    found = [{'number': 5, 'name': 'X', 'scientific_name': '', 'volume': 'v', 'pages': [10, 16]}]
    assert api_index.problems(found) == ['v #5 X: no botanical name found', 'v #5 X: 7 pages long']


def test_file_format():
    text = api_index.dumps({'volumes': [{'id': 'v', 'pages': [1, 2]}], 'monographs': []})
    assert text == '{\n  "volumes": [\n    {\n      "id": "v",\n      "pages": [1, 2]\n    }\n  ],\n  "monographs": []\n}\n'


def test_committed_index_is_in_the_format_the_builder_writes():
    path = os.path.join(DEMO, 'ai_research', 'library', 'api', 'index.json')
    with open(path, encoding='utf-8', newline='') as f:
        text = f.read()
    assert api_index.dumps(json.loads(text)) == text


def test_cli_refuses_a_volume_whose_pdf_is_missing(tmp_path):
    index = tmp_path / 'index.json'
    index.write_text(json.dumps({'volumes': [{'id': 'v', 'label': 'L', 'file': 'missing.pdf'}], 'monographs': []}))
    p = subprocess.run([sys.executable, os.path.join(DEMO, 'tools', 'ai', 'build_api_index.py'), '--index', str(index), '--check'],
                       capture_output=True, text=True)
    assert p.returncode == 1
    assert 'missing.pdf is not in' in p.stderr
