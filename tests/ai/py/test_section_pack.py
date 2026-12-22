"""The section pack (token saving, 2026-12-22): a section rerun's researcher reads only what its section needs, the
brief without the other sections' rules, the schema and the example with only its keys, and the library monographs
of its Drug instead of the two whole indexes.

  .venv\\Scripts\\python -m pytest tests/ai/py/test_section_pack.py -q
"""
import json
import os

from drugai import section_pack

DEMO = os.path.join(os.path.dirname(__file__), '..', '..', '..')

BRIEF = '''# Brief

General rule.

## Sections: what goes where

Rows of every section have sources.

- `description` (E14.1): old description rule.
- `parts_used`: one row per part.
- `adulterants`: the Adulterants table.
- `legal_status`: the status.
  - **IUCN**: the category.
  The checker requires each list.
- `description` (decision record 0003): new description rule.

## Research targets

Every Drug's research must attempt these sections.
'''


def test_the_brief_keeps_only_the_sections_rules():
    out = section_pack.brief(BRIEF, ['parts_used', 'adulterants'])
    assert 'General rule.' in out and 'Rows of every section have sources.' in out
    assert 'one row per part' in out and 'the Adulterants table' in out
    assert 'description' not in out.split('## Research targets')[0].split('## Sections')[1]
    assert 'IUCN' not in out and 'The checker requires each list' not in out
    assert 'Every Drug\'s research must attempt these sections.' in out


def test_the_brief_keeps_every_rule_of_a_repeated_section():
    out = section_pack.brief(BRIEF, ['description'])
    assert 'old description rule' in out and 'new description rule' in out
    assert 'one row per part' not in out


def test_the_real_brief_shrinks_and_keeps_its_headings():
    with open(os.path.join(DEMO, 'ai_research', 'briefs', 'research.md'), encoding='utf-8') as f:
        text = f.read()
    out = section_pack.brief(text, ['description'])
    assert len(out) < len(text) * 0.6
    assert [l for l in out.splitlines() if l.startswith('#')] == [l for l in text.splitlines() if l.startswith('#')]


def test_the_schema_keeps_the_frame_and_the_sections_keys():
    with open(os.path.join(DEMO, 'ai_research', 'schema', 'drug.schema.json'), encoding='utf-8') as f:
        schema = json.load(f)
    out = section_pack.schema(schema, ['parts_used', 'adulterants'])
    assert set(out['properties']) == {'schema_version', 'drug', 'searched', 'leads', 'parts_used', 'adulterants'}
    assert out['definitions'] == schema['definitions']
    assert set(out['required']) <= set(out['properties'])


def test_the_example_keeps_the_drug_and_the_sections_keys():
    doc = {'schema_version': 1, 'drug': {'scientific_name': 'X'}, 'names': {'0': []}, 'parts_used': [1], 'lab_values': [2],
           'searched': [{'section': 'parts_used', 'note': 'a'}, {'section': 'lab_values', 'note': 'b'}]}
    out = section_pack.example(doc, ['parts_used'])
    assert out == {'schema_version': 1, 'drug': {'scientific_name': 'X'}, 'parts_used': [1],
                   'searched': [{'section': 'parts_used', 'note': 'a'}]}


def test_the_library_entries_of_one_drug():
    index = {'description': 'API', 'volumes': [{'id': 'v1', 'label': 'Vol. I', 'file': 'a.pdf'},
                                               {'id': 'v2', 'label': 'Vol. II', 'file': 'b.pdf'}],
             'monographs': [{'name': 'Yashti', 'scientific_name': 'Glycyrrhiza glabra', 'volume': 'v1', 'pages': [1, 2]},
                            {'name': 'Other', 'scientific_name': 'Other plant', 'volume': 'v2', 'pages': [3, 4]},
                            {'name': 'Syn', 'scientific_name': 'Liquiritia x', 'synonyms': ['Glycyrrhiza  Glabra'],
                             'volume': 'v2', 'pages': [5, 6]}]}
    out = section_pack.library_entries(index, 'ai_research/library/api', 'Glycyrrhiza glabra')
    assert out['folder'] == 'ai_research/library/api'
    assert [m['name'] for m in out['monographs']] == ['Yashti', 'Syn']
    assert [v['id'] for v in out['volumes']] == ['v1', 'v2']
    assert out['description'] == 'API'


def test_the_plan_writes_the_pack(tmp_path):
    import section_rerun
    paths = section_rerun.files(str(tmp_path), 'glycyrrhiza-glabra', 'parts_used')
    section_rerun.write_pack(paths, 'parts_used', 'Glycyrrhiza glabra')
    with open(paths['brief'], encoding='utf-8', newline='') as f:
        text = f.read()
    assert '`adulterants`' in text and '- `lab_values`' not in text
    with open(paths['schema'], encoding='utf-8') as f:
        assert set(json.load(f)['properties']) == {'schema_version', 'drug', 'searched', 'leads', 'parts_used', 'adulterants'}
    with open(paths['example'], encoding='utf-8') as f:
        assert 'lab_values' not in json.load(f)
    with open(paths['library'], encoding='utf-8') as f:
        library = json.load(f)
    assert [e['folder'] for e in library] == ['ai_research/library/api', 'ai_research/library/upi']
    assert all(m['scientific_name'] for e in library for m in e['monographs'])
