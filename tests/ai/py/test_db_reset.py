"""A reset (setup.ps1 loads db/schema.sql) must drop every AI import table: they describe rows of the old data, and a
new batch numbered like an old one would otherwise undo the old batch's rows as well."""
import os
import re

DB = os.path.join(os.path.dirname(__file__), '..', '..', '..', 'db')


def read(name):
    with open(os.path.join(DB, name), encoding='utf-8') as f:
        return f.read()


def test_reset_drops_every_ai_import_table():
    created = re.findall(r'CREATE TABLE IF NOT EXISTS (\w+)', read('ai_import.sql'))
    dropped = set(re.findall(r'DROP TABLE IF EXISTS (\w+)', read('schema.sql')))
    assert 'ai_import_replaced' in created
    assert [t for t in created if t not in dropped] == []
