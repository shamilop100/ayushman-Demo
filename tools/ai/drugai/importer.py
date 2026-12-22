"""Drug JSON (format v1) importer: writes new Drugs into the demo database (ticket 18: ported from PHP).
Every inserted row is recorded in ai_import_row so undo() removes exactly one batch (or one Drug of it).
The connection must be in autocommit mode (db.connect(autocommit=True)); each Drug is its own transaction.
"""
import functools
import glob
import json
import os

import regex

from . import admin_rows
from . import demo_read
from . import export
from . import php
from . import schema as drug_schema
from . import sections as drug_sections
from . import wording
from .afi_index import named_after
from .clean import PRODUCT_SECTIONS, allowlist_load, clean_document, has_section, on_product_page
from .db import text_row
from .export import (BASIC_PHARMACOLOGY_HEADINGS, HEADING_SECTIONS, INGREDIENT, NAMED_AFTER,
                     PHARMACODYNAMICS_HEADINGS, PHARMACOKINETICS_HEADINGS, PHARMACOLOGY_COLUMNS,
                     PHARMACOVIGILANCE_HEADINGS, RELATIONSHIPS, RELIABILITY_EVIDENCE, RELIABILITY_TRADITIONAL, SECTIONS, SYSTEMS_OF_MEDICINE,
                     UNCLASSIFIED, heading_taken, lab_index, row_heading, stated_classification, system_code,
                     table_columns, with_defaults)
from .importer_names import normalise_name, normalise_scientific

PLACEHOLDER = '../images/No_Image.png'

# Outcomes of a Drug file that wrote rows, and so can be undone.
WRITTEN_OUTCOMES = "'imported', 'filled', 'repaired'"  # SQL list, constants only

# Tables the importer may insert into, and so the only tables undo may delete from.
TABLES = ('drug___single_drug', 'drug___single_drug_names', 'notes', 'logs', 'drug___part',
          'efficency_set_map', 'drug___part_used', 'drug___adulterants', 'drug___natural_content', 'drug___medical_uses', 'drug___dosage_form',
          'drug___food_form_used', 'drug___important_formulations', 'drug___lab_values', 'drug___legal_status',
          'drug___experimental_pharmacology', 'drug___basic_pharmacology', 'drug___clinical_pharmacology',
          'drug___pharmacokinetics', 'drug___pharmacodynamics', 'drug___pharmacovigilance', 'ai_note_source')

# Tables whose AUTO_INCREMENT counter a dry run uses up and then restores.
COUNTED_TABLES = TABLES + ('ai_import_row', 'ai_import_replaced')

# Section tables that hang off a Drug by single_drug_id (undo checks nobody else added rows to them).
DRUG_SECTION_TABLES = ('drug___part_used', 'drug___adulterants', 'drug___natural_content', 'drug___medical_uses',
                       'drug___experimental_pharmacology', 'drug___basic_pharmacology', 'drug___clinical_pharmacology',
                       'drug___pharmacokinetics', 'drug___pharmacodynamics', 'drug___pharmacovigilance', 'drug___dosage_form',
                       'drug___food_form_used', 'drug___important_formulations', 'drug___lab_values', 'drug___legal_status')


class ImportError_(RuntimeError):
    pass


def _bind(v):
    """A value as mysqli bind_param('s') sends it: a string, or NULL."""
    return None if v is None else php.strval(v)


def query(con, sql, params=()):
    with con.cursor() as cur:
        cur.execute(sql, tuple(params) if params else None)
        return [text_row(r) for r in cur.fetchall()]


def scalar(con, sql, params=()):
    rows = query(con, sql, params)
    return list(rows[0].values())[0] if rows else None


class Recorder:
    """Inserts the rows of one Drug and remembers each one, so they can be tracked for undo; also removes demo
    placeholders (decision record 0002, E1) and remembers what they were, so undo can put them back."""

    def __init__(self, con):
        self.con = con
        self.inserted = []  # (table, id) in insert order
        self.replaced = []  # (table, id, 'deleted' | 'updated', old values) in the order done

    def delete(self, table, row):
        """DELETE one row (a placeholder), remembering it whole."""
        if table not in TABLES:
            raise ImportError_('importer may not change %s' % table)
        with self.con.cursor() as cur:
            cur.execute('DELETE FROM `%s` WHERE id = %%s' % table, (row['id'],))
        self.replaced.append((table, php.intval(row['id']), 'deleted', row))

    def blank(self, table, row, columns):
        """Set placeholder columns of one row to '', remembering their old values."""
        self.update(table, row, {c: '' for c in columns})

    def update(self, table, row, values):
        """Set columns of one row, remembering their old values."""
        if table not in TABLES:
            raise ImportError_('importer may not change %s' % table)
        columns = list(values)
        with self.con.cursor() as cur:
            cur.execute('UPDATE `%s` SET %s WHERE id = %%s' % (table, ', '.join('`%s` = %%s' % c for c in columns)),
                        tuple(values[c] for c in columns) + (row['id'],))
        self.replaced.append((table, php.intval(row['id']), 'updated', {c: row[c] for c in columns}))

    def insert(self, table, cols):
        """INSERT one row (every value bound) and remember it. Returns the new id (cols['id'] when it gives one)."""
        if table not in TABLES:
            raise ImportError_('importer may not write to %s' % table)
        names = '`' + '`, `'.join(cols.keys()) + '`'
        marks = ', '.join(['%s'] * len(cols))
        with self.con.cursor() as cur:
            cur.execute('INSERT INTO `%s` (%s) VALUES (%s)' % (table, names, marks), tuple(_bind(v) for v in cols.values()))
            new_id = int(cols['id']) if cols.get('id') is not None else int(cur.lastrowid)
        self.inserted.append((table, new_id))
        return new_id

    def track(self, batch_id, drug_id):
        """Record every remembered row in ai_import_row for this batch and Drug."""
        with self.con.cursor() as cur:
            for table, row_id in self.inserted:
                cur.execute('INSERT INTO ai_import_row (batch_id, drug_id, table_name, row_id) VALUES (%s, %s, %s, %s)',
                            (batch_id, drug_id, table, row_id))
            for table, row_id, action, old in self.replaced:
                cur.execute('INSERT INTO ai_import_replaced (batch_id, drug_id, table_name, row_id, action, old_row)'
                            ' VALUES (%s, %s, %s, %s, %s, %s)',
                            (batch_id, drug_id, table, row_id, action, json.dumps(old, default=str, ensure_ascii=False)))


# ---- identity ------------------------------------------------------------------------------

def name_index(con):
    """Names of every Drug, for identity checks: scientific / synonym / any / this_batch => drug id (or file)."""
    index = {'scientific': {}, 'synonym': {}, 'any': {}, 'this_batch': {}}
    for d in query(con, 'SELECT id, drug_Name FROM drug___single_drug ORDER BY id'):
        name = php.strval(d['drug_Name'])
        for n in (name, regex.sub(r'\s*\([^()]*\)\s*$', '', name)):
            key = normalise_name(n)
            if key != '':
                index['any'].setdefault(key, php.intval(d['id']))
    primary_seen = set()
    # only names of Drugs that exist: a name row left behind by a deleted Drug must not make a file "existing"
    for n in query(con, 'SELECT n.drug_id, n.language, n.name FROM drug___single_drug_names n'
                        ' JOIN drug___single_drug d ON d.id = n.drug_id ORDER BY n.id'):
        drug_id, lang = php.intval(n['drug_id']), php.intval(n['language'])
        index_add(index, drug_id, lang, php.strval(n['name']), drug_id not in primary_seen and lang == 1)
        if lang == 1:
            primary_seen.add(drug_id)
    return index


def index_add(index, drug_id, language, name, is_primary_scientific):
    if php.trim(name) == '':
        return
    index['any'].setdefault(normalise_name(name), drug_id)
    if language == 1:
        key = normalise_scientific(name)
        index['scientific' if is_primary_scientific else 'synonym'].setdefault(key, drug_id)


def identity(index, doc):
    """(identity, drug id or None, message): skipped-existing / existing / maybe-duplicate / new (spec decision 6)."""
    key = normalise_scientific(doc['drug']['scientific_name'])
    if key in index['this_batch']:
        return ('skipped-existing', index['scientific'].get(key),
                'same scientific name as %s, earlier in this batch' % index['this_batch'][key])
    if key in index['scientific']:
        return 'existing', index['scientific'][key], ''
    if key in index['synonym']:
        return 'maybe-duplicate', index['synonym'][key], 'scientific name is a synonym of Drug %d' % index['synonym'][key]
    for synonym in php.values(doc['drug']['synonyms']):
        k = normalise_scientific(synonym)
        for kind in ('scientific', 'synonym'):
            if k != '' and k in index[kind]:
                return 'maybe-duplicate', index[kind][k], 'synonym "%s" matches Drug %d' % (synonym, index[kind][k])
    common = [doc['drug']['common_name']] + [n['value'] for n in php.values(doc['names']['0'])]
    for name in common:
        k = normalise_name(name)
        if k != '' and k in index['any']:
            return 'maybe-duplicate', index['any'][k], 'common name "%s" matches a name of Drug %d' % (name, index['any'][k])
    return 'new', None, ''


def display_name(drug):
    """"Common (Scientific)", or just the scientific name when there is no common name."""
    common, scientific = php.trim(drug['common_name']), php.trim(drug['scientific_name'])
    return scientific if common == '' else '%s (%s)' % (common, scientific)


def names(doc):
    """Names to write as (language, name): language 0 starts with common_name, 1 is scientific_name + synonyms."""
    drug = doc['drug']
    common = [n['value'] for n in php.values(doc['names']['0'])]
    if php.trim(drug['common_name']) != '' and drug['common_name'] not in common:
        common.insert(0, drug['common_name'])
    by_language = {0: common, 1: [drug['scientific_name']] + php.values(drug['synonyms'])}
    for lang in (2, 3, 4, 5, 6):
        by_language[lang] = [n['value'] for n in php.values(doc['names'][str(lang)])]
    return [(lang, name) for lang, lst in by_language.items() for name in lst if php.trim(name) != '']


# ---- columns -------------------------------------------------------------------------------

def note_columns(note, ref_table, ref_id, context):
    """notes columns for one note: its first source -> link / link_word (where the Admin keeps it)."""
    sources = php.values(note['sources'])
    first = sources[0] if sources else {'url': '', 'label': ''}
    return {
        'heading': note['heading'],
        'notes': note['html'],
        'link': first['url'],
        'link_word': first['label'],
        'photo': note['photo'] if note['photo'] != '' else PLACEHOLDER,
        'photo_tag': note['photo_tag'],
        'ref_tableName': ref_table,
        'ref_id': ref_id,
        'context': context,
    }


def write_note(w, note, ref_table, ref_id, context, extra_sources=()):
    """Insert one note, then its further sources and extra_sources (the row's sources a reference column did not take)
    in ai_note_source, in order from position 2 (ticket 13: the NOTES pop-up shows them as "Sources (N)"). Returns
    the note's id."""
    note_id = w.insert('notes', note_columns(note, ref_table, ref_id, context))
    for position, source in enumerate(list(php.values(note['sources']))[1:] + list(extra_sources), start=2):
        w.insert('ai_note_source', {'note_id': note_id, 'position': position, 'url': source['url'], 'label': source['label']})
    return note_id


def blank_note():
    """The note the admin's Add forms store when nothing is entered; every section row needs one."""
    return {'heading': '', 'html': '', 'photo': '', 'photo_tag': '', 'evidence': '', 'sources': []}


def ref_value(sources):
    """A reference column value from a row's first source: "Label (https://...)", or whichever it has."""
    sources = php.values(sources)
    if not sources:
        return ''
    url, label = php.trim(sources[0]['url']), php.trim(sources[0]['label'])
    if url != '' and label != '':
        return '%s (%s)' % (label, url)
    return url if url != '' else label


def classification_columns(row):
    """A formulation's classification and its source as stored (decision record 0002, E15.6): Main or Minor with the
    source that states it, else Unclassified with none."""
    value = stated_classification(row.get('classification'), row.get('classification_source'))
    return {'classification': value,
            'classification_source': ref_value(row['classification_source']) if value != UNCLASSIFIED else None}


def fixed_heading(heading, fixed, index):
    """The heading as written, or when blank the admin's fixed text for the index."""
    return heading if php.trim(heading) != '' else fixed[php.intval(index)]


def structured_sections():
    """JSON key => (table, notes context, columns(row, part_id), reference column or None)."""
    return {
        'parts_used': ('drug___part_used', 'PARTS USED NOTES', lambda r, part_id: {
            'part_used_id': part_id(r['part']), 'name_of_partUsed': r['name'], 'property_partUsed': r['property_html']}, None),
        # decision record 0003, section 7: the Adulterants table under Parts Used (db/ai_import.sql creates it)
        'adulterants': ('drug___adulterants', 'ADULTERANTS', lambda r, part_id: {
            'adulterant_name': r['name'], 'scientific_name': r['scientific_name'], 'common_name': r['common_name'],
            'part_used': r['part_used'], 'adulterant_description': r['description_html']}, None),
        'natural_content': ('drug___natural_content', 'NATURAL CONTENT', lambda r, part_id: {
            'type': r['type'], 'category': r['category'], 'sub_category': r['sub_category'],
            'phyto_chemical': r['phyto_chemical'], 'parts_used': r['parts_used'], 'range_of_value': r['range_of_value']}, None),
        'medical_uses': ('drug___medical_uses', 'MEDICAL USERS', lambda r, part_id: {
            'medical_use_Type': r['medical_use_type'], 'type': r['type'], 'diseases': r['diseases'],
            'disease_condition': r['disease_condition'], 'part_used_id': part_id(r['part']), 'ROA': r['roa'],
            'dosage_form': r['dosage_form'], 'dosage': r['dosage'],
            # decision record 0003, Medical uses (M6): "(RCT, Level 1b)" or "Classical"; a file written before has none
            'evidence_level': r.get('evidence_level') or None}, 'referene'),
        'dosage_forms': ('drug___dosage_form', 'DOSAGE FORM', lambda r, part_id: {
            'part_used': r['part_used'], 'brand_name': r['brand_name'], 'content_specification': r['content_specification'],
            'company': r['company'], 'dosage_form': r['dosage_form'], 'form_used_inside': r['form_used_inside'],
            'roa': r['roa'], 'dosage': r['dosage'], 'uses': r['uses_html']}, None),
        'food_forms': ('drug___food_form_used', 'FOOD FORM USED', lambda r, part_id: {
            'food_form_used': r['food_form_used'], 'name_of_product': r['name_of_product'],
            'parts_used': r['parts_used'], 'company_name': r['company_name']}, None),
        # decision record 0002, E15.6: a missing or unknown classification is Unclassified (never guessed), an unknown
        # relationship NULL (the gate requires both; --repair sets the relationship of rows without one)
        'important_formulations': ('drug___important_formulations', 'IMPORTANT FORMULATION', lambda r, part_id: {
            'formulation': r['formulation'], 'parts_used': r['parts_used'], 'system_of_medicine': system_code(r['system_of_medicine']),
            'dosage_form_under': r['dosage_form_under'], 'dosage_form_som': r['dosage_form_som'],
            **classification_columns(r),
            'relationship': r.get('relationship') if r.get('relationship') in RELATIONSHIPS else None,
            # decision record 0003, Important formulations: NULL from older files and for Admin rows
            'quantity': php.trim(php.strval(r.get('quantity'))) or None}, 'refrence'),
        # decision record 0003, Lab values: the Heading is the type; sub_heading and phytochemical NULL from older files
        'lab_values': ('drug___lab_values', 'LAB VALUES', lambda r, part_id: {
            'type': r['type'], 'sub_heading': r.get('sub_heading'), 'phytochemical': r.get('phytochemical'),
            'part_used': r['part_used'], 'test_for': r['test_for'],
            'test_name': r['test_name'], 'refrence_value': r['reference_value'], 'index_sort': lab_index(r['type'])}, None),
        # decision record 0003, section 20: the Classification Name (NULL from older files)
        'legal_status': ('drug___legal_status', 'LEGAL STATUS', lambda r, part_id: {
            'classification_name': r.get('classification_name'),
            'legal_status': r['legal_status'], 'refrence': r['authority'], 'parts_used': r['parts_used']}, None),
        # decision record 0003, sections 10 and 11: a row is a table row and fills the section's own columns (NULL from
        # older files)
        'experimental_pharmacology': ('drug___experimental_pharmacology', 'EXPERIMENTAL PHARMACOLOGY', lambda r, part_id: dict(
            {'main_heading': r['heading']},
            **{c: r.get(c) for c in PHARMACOLOGY_COLUMNS['experimental_pharmacology']}), None),
        'basic_pharmacology': ('drug___basic_pharmacology', 'BASIC PHARMACOLOGY', lambda r, part_id: {
            'main__heading': fixed_heading(r['heading'], BASIC_PHARMACOLOGY_HEADINGS, r['index_sort']),
            'index_sort': r['index_sort']}, None),
        'clinical_pharmacology': ('drug___clinical_pharmacology', 'CLINICAL PHARMACOLOGY', lambda r, part_id: dict(
            {'main_heading': r['heading']},
            **{c: r.get(c) for c in PHARMACOLOGY_COLUMNS['clinical_pharmacology']}), None),
        # decision record 0003, section 13: every row is a table row and fills the section's own columns
        'pharmacokinetics': ('drug___pharmacokinetics', 'PHARMACOKINETICS', lambda r, part_id: dict({
            'main_heading': fixed_heading(r['heading'], PHARMACOKINETICS_HEADINGS, r['index_sort']),
            'index_sort': r['index_sort']},
            **{c: php.strval(r.get(c)) for c in table_columns('pharmacokinetics', r['index_sort'])}), None),
        # decision record 0002, E14.6: a table heading's row also fills its own columns (the others stay NULL)
        'pharmacodynamics': ('drug___pharmacodynamics', 'PHARMACODYNAMICS', lambda r, part_id: dict({
            'main_heading': fixed_heading(r['heading'], PHARMACODYNAMICS_HEADINGS, r['index_sort']),
            'index_sort': r['index_sort'], 'sub_heading': r['sub_heading']},
            **{c: php.strval(r.get(c)) for c in table_columns('pharmacodynamics', r['index_sort'])}), None),
        # the heading is fixed by the index, exactly as backend_Pharmacovigilance.php stores it
        # decision record 0002, E14.6 (ticket 05): a table heading's row also fills its own columns
        'pharmacovigilance': ('drug___pharmacovigilance', 'PHARMACOVIGILANCE', lambda r, part_id: dict({
            'main_heading': PHARMACOVIGILANCE_HEADINGS[php.intval(r['index'])], 'index_sort': r['index'],
            'sub_heading': r['sub_heading']},
            **{c: php.strval(r.get(c)) for c in table_columns('pharmacovigilance', r['index'])}), None),
    }


def section_note_contexts():
    """Notes contexts that hang off each section table's rows (undo checks nobody else added any)."""
    out = {}
    for section in structured_sections().values():
        out[section[0]] = [section[1]]
    out['drug___part_used'].append('PARTS USED NOTES ADDITIONAL')
    return out


def reliability_values(con):
    """Reliability values (efficency_set): indicator => id."""
    return {php.strval(r['efficency_indicator']): php.intval(r['id'])
            for r in query(con, 'SELECT id, efficency_indicator FROM efficency_set')}


def medical_use_reliability(mu):
    """A medical use's Reliability values, without repeats; a traditional-use claim always carries "Traditional use"."""
    values = list(php.values(mu['efficacy']))
    if mu['evidence'] == 'traditional-use':
        values.append(RELIABILITY_TRADITIONAL)
    out = []
    for v in values:
        if v not in out:
            out.append(v)
    return out


def reliability_problems(doc, reliability):
    """Why a Drug's medical uses cannot be written, if at all."""
    problems = []
    for i, mu in enumerate(php.values(doc['medical_uses'])):
        values = medical_use_reliability(mu)
        for v in values:
            if v not in reliability:
                problems.append('medical_uses[%d]: unknown Reliability value "%s" (known: %s)' % (i, v, ', '.join(reliability)))
        if mu['evidence'] == 'evidence-based':
            if RELIABILITY_TRADITIONAL in values:
                problems.append('medical_uses[%d]: evidence-based but Reliability says %s' % (i, RELIABILITY_TRADITIONAL))
            elif not any(e in values for e in RELIABILITY_EVIDENCE):
                problems.append('medical_uses[%d]: evidence-based needs Reliability %s' % (i, ' or '.join(RELIABILITY_EVIDENCE)))
    return problems


def system_problems(doc):
    """Formulations whose system of medicine has no Admin code (decision record 0002, E1: stored as the code)."""
    return ['important_formulations[%d]: unknown system_of_medicine "%s" (known: %s)'
            % (i, row['system_of_medicine'], ', '.join(SYSTEMS_OF_MEDICINE))
            for i, row in enumerate(php.values(doc['important_formulations'])) if system_code(row['system_of_medicine']) is None]


# ---- writing -------------------------------------------------------------------------------

def part_id(con, w, part):
    """drug___part id for a part name; a part the demo does not have yet is added (and tracked)."""
    rows = query(con, 'SELECT id FROM drug___part WHERE part = %s LIMIT 1', [_bind(part)])
    return php.intval(rows[0]['id']) if rows else w.insert('drug___part', {'part': part})


_COLUMN_LENGTHS = {}
SEE_NOTE = 'See note'


def column_lengths(con, table):
    """The longest text each column of a table holds (VARCHAR/CHAR), cached."""
    if table not in _COLUMN_LENGTHS:
        _COLUMN_LENGTHS[table] = {r['c']: php.intval(r['m']) for r in query(
            con, 'SELECT column_name AS c, character_maximum_length AS m FROM information_schema.columns'
                 " WHERE table_schema = DATABASE() AND table_name = %s AND data_type IN ('varchar', 'char')", [table])}
    return _COLUMN_LENGTHS[table]


def has_column(con, table, column):
    """Whether a table has a column (a database not migrated yet lacks the newest ones), cached."""
    key = (table, column)
    if key not in _HAS_COLUMN:
        _HAS_COLUMN[key] = bool(query(con, 'SELECT 1 FROM information_schema.columns WHERE table_schema = DATABASE()'
                                           ' AND table_name = %s AND column_name = %s', [table, column]))
    return _HAS_COLUMN[key]


_HAS_COLUMN = {}
# decision record 0003, sections 10, 11 and 20: the columns db/ai_import.sql adds to a section's table
TABLE_ADDED_COLUMNS = dict(PHARMACOLOGY_COLUMNS, legal_status=('classification_name',))
# decision record 0003, Medical uses (M6): db/ai_import.sql adds it (tools\ai\migrate.py)
EVIDENCE_LEVEL_COLUMN = ('drug___medical_uses', 'evidence_level')
NO_EVIDENCE_LEVEL_COLUMN = ('the database has no drug___medical_uses.evidence_level column (decision record 0003, '
                            'Medical uses): run tools\\ai\\migrate.py before importing')


def missing_column_problems(con, doc):
    """Why a Drug cannot be written to this database: its medical uses' Evidence Level has no column yet."""
    if php.values(doc['medical_uses']) and not has_column(con, *EVIDENCE_LEVEL_COLUMN):
        return [NO_EVIDENCE_LEVEL_COLUMN]
    return []


def write_structured(con, w, drug_id, doc, reliability, moved=None):
    """Write the structured sections of a Drug. A text too long for its column (e.g. a chromatography description in
    lab_values.refrence_value, 500 characters) goes, word for word, into a note on the row; the cell says "See note"
    (listed in `moved`)."""
    def pid(part):
        return part_id(con, w, part)
    for key, (table, context, columns, ref_column) in structured_sections().items():
        for r in php.values(doc[key]):
            cols = {'single_drug_id': drug_id}
            for k, v in columns(r, pid).items():
                cols.setdefault(k, v)
            if key == 'medical_uses' and not has_column(con, *EVIDENCE_LEVEL_COLUMN):
                # only a dry run gets here (import_file refuses the import): the rest can still be tried
                cols.pop('evidence_level', None)
                if moved is not None and NO_EVIDENCE_LEVEL_COLUMN + ' (evidence_level not written)' not in moved:
                    moved.append(NO_EVIDENCE_LEVEL_COLUMN + ' (evidence_level not written)')
            # decision record 0003, sections 10, 11 and 20: a database not migrated yet (db/ai_import.sql) lacks the new
            # columns; an empty value is left out so the other sections still import, a filled one fails loudly
            for col in TABLE_ADDED_COLUMNS.get(key, ()):
                if col in cols and php.trim(php.strval(cols[col])) == '' and not has_column(con, table, col):
                    cols.pop(col)
            extra = list(php.values(r['sources']))
            if ref_column is not None:
                cols[ref_column] = ref_value(extra)
                extra = extra[1:]
            long_notes = []
            for col, limit in column_lengths(con, table).items():
                value = cols.get(col)
                if isinstance(value, str) and limit and len(value) > limit and col != ref_column:
                    long_notes.append({'heading': col.replace('refrence', 'reference').replace('_', ' ').capitalize(),
                                       'html': '<p>%s</p>' % php.htmlspecialchars(value), 'photo': '', 'photo_tag': '',
                                       'evidence': r['evidence'], 'sources': []})
                    cols[col] = SEE_NOTE
                    if moved is not None:
                        moved.append('%s %s: %d characters (the column holds %d) moved to a note' % (key, col, len(value), limit))
            row_id = w.insert(table, cols)
            notes = [dict(n) for n in php.values(r['notes'])] if php.truthy(r['notes']) else [blank_note()]
            if long_notes:
                notes = [n for n in notes if php.trim(n['html']) != '' or n['sources']] + long_notes
            if ref_column is None and extra and not php.truthy(notes[0]['sources']):
                # no reference column: the row's first source becomes its first note's link (architecture §3)
                notes[0]['sources'] = [extra.pop(0)]
            for i, nt in enumerate(notes):
                write_note(w, nt, table, row_id, context, extra if i == 0 else ())
            if key == 'parts_used':
                for nt in php.values(r['additional_notes']):
                    write_note(w, nt, table, row_id, 'PARTS USED NOTES ADDITIONAL')
            if key == 'medical_uses':
                for value in medical_use_reliability(r):
                    w.insert('efficency_set_map', {'ref_id': row_id, 'efficency_id': reliability[value],
                                                   'ref_tableName': 'drug___medical_uses', 'context': 'MEDICAL USERS'})
    for nt in php.values(doc['natural_content_notes']):
        # the Natural contents general note (decision record 0002, E14.2): ref_id is the Drug id, as Medical uses notes
        write_note(w, nt, 'drug___natural_content', drug_id, 'NATURAL CONTENT NOTES')
    for nt in php.values(doc['medical_uses_notes']):
        # drug-level medical-use narrative: ref_id is the Drug id (section_medical_users.php)
        write_note(w, nt, 'drug___medical_uses', drug_id, 'MEDICAL USES NOTES')


def write_new_drug(con, w, doc, reliability, moved=None, old_row=None):
    """Write one new Drug: core row, names, description, structured sections, audit log row. Returns the new id.
    old_row (--replace): the Drug row an earlier import made. The Drug is written again under its id, and every column
    the file does not give (icon_Image, image_tag, demo_hidden: what an admin set) keeps its value."""
    drug = doc['drug']
    cols = dict(old_row) if old_row else {'icon_Image': PLACEHOLDER, 'image_tag': ''}
    cols.update({'drug_Name': display_name(drug), 'origin': drug['origin'], 'family_Name': drug['family'],
                 'strength': drug['strength'], 'ai_generated': 1})
    drug_id = w.insert('drug___single_drug', cols)
    for lang, name in names(doc):
        w.insert('drug___single_drug_names', {'drug_id': drug_id, 'language': lang, 'name': name})
    for nt in php.values(doc['description']):
        write_note(w, nt, 'drug___single_drug', drug_id, 'SINGLE DRUG NOTES')
    write_structured(con, w, drug_id, doc, reliability, moved)
    # audit: same shape as admin/Admin/function_logs.php writes, user ai-importer instead of a login
    w.insert('logs', {'user_name': 'ai-importer', 'module': 'DRUGS', 'section': 'GENERAL DETAILES',
                      'action': 'AI replace' if old_row else 'AI import', 'table_effected': 'drug___single_drug',
                      'id_of_table': drug_id})
    return drug_id


def existing_content(con, drug_id):
    """Which sections and name languages an existing Drug already has (filled ones are never touched)."""
    def count(sql):
        return php.intval(scalar(con, sql, [drug_id])) > 0
    has = {
        'description': count("SELECT COUNT(*) FROM notes WHERE ref_tableName = 'drug___single_drug' AND context = 'SINGLE DRUG NOTES' AND ref_id = %s"),
        'natural_content_notes': count("SELECT COUNT(*) FROM notes WHERE ref_tableName = 'drug___natural_content' AND context = 'NATURAL CONTENT NOTES' AND ref_id = %s"),
        'medical_uses_notes': count("SELECT COUNT(*) FROM notes WHERE ref_tableName = 'drug___medical_uses' AND context = 'MEDICAL USES NOTES' AND ref_id = %s"),
    }
    for key, section in structured_sections().items():
        has[key] = count('SELECT COUNT(*) FROM `%s` WHERE single_drug_id = %%s' % section[0])
    languages = {php.intval(list(r.values())[0]) for r in query(
        con, 'SELECT DISTINCT language FROM drug___single_drug_names WHERE drug_id = %s', [drug_id])}
    return has, languages


def heading_names():
    """The admin's fixed heading texts of each fixed-heading section, by index."""
    return {'basic_pharmacology': BASIC_PHARMACOLOGY_HEADINGS, 'pharmacokinetics': PHARMACOKINETICS_HEADINGS,
            'pharmacodynamics': PHARMACODYNAMICS_HEADINGS, 'pharmacovigilance': PHARMACOVIGILANCE_HEADINGS}


def existing_headings(con, drug_id, key):
    """The heading indexes an existing Drug has rows at in a fixed-heading section."""
    table = structured_sections()[key][0]
    return [php.intval(list(r.values())[0]) for r in query(
        con, 'SELECT DISTINCT index_sort FROM `%s` WHERE single_drug_id = %%s' % table, [drug_id])]


# Decision record 0002, E2: an admin row's columns that hold the fields admin_rows.row_keys() matches on.
KEY_COLUMNS = {
    'adulterants': {'name': 'adulterant_name'},
    'natural_content': {'phyto_chemical': 'phyto_chemical'},
    'medical_uses': {'diseases': 'diseases', 'medical_use_type': 'medical_use_Type'},
    'dosage_forms': {'dosage_form': 'dosage_form'},
    'food_forms': {'name_of_product': 'name_of_product', 'food_form_used': 'food_form_used'},
    'lab_values': {'test_name': 'test_name', 'test_for': 'test_for'},
    'legal_status': {'authority': 'refrence'},
    'important_formulations': {'formulation': 'formulation'},
}
PHYTO_CAP = 12  # decision record 0001, D5 / 0002, E4: Major Phyto Chemicals on the page, the admin's included


def admin_section_keys(con, drug_id, key):
    """The keys of an existing Drug's admin rows in one list section (placeholders already removed)."""
    if key == 'parts_used':   # the part is a name in drug___part
        return [k for r in query(con, 'SELECT p.part FROM drug___part_used u JOIN drug___part p ON p.id = u.part_used_id'
                                      ' WHERE u.single_drug_id = %s', [drug_id])
                for k in admin_rows.row_keys('parts_used', {'part': r['part']})]
    table = structured_sections()[key][0]
    keys = []
    for r in query(con, 'SELECT * FROM `%s` WHERE single_drug_id = %%s' % table, [drug_id]):
        keys += admin_rows.row_keys(key, {field: r.get(col) for field, col in KEY_COLUMNS[key].items()})
    return keys


def fill_plan(con, drug_id, doc):
    """What filling an existing Drug would write: (document with every other section emptied, names, what is filled,
    rows left out as maybe-duplicates). Decision record 0002, E2: in a list section or name language the admins
    filled, the AI rows whose key an admin row has are left out (a close key: listed as a maybe-duplicate); E4: at
    most 12 Major Phyto Chemicals in all."""
    doc = dict(doc)
    has, languages = existing_content(con, drug_id)
    filled = {}
    maybe = []
    fill_names = []
    admin_halves = {}
    for r in query(con, 'SELECT language, name FROM drug___single_drug_names WHERE drug_id = %s', [drug_id]):
        admin_halves.setdefault(php.intval(r['language']), []).append(admin_rows.latin_half(r['name']))
    for lang, name in names(doc):
        if lang == 1:
            continue
        if lang in languages:
            found = admin_rows.match([admin_rows.latin_half(name)], admin_halves.get(lang, []))
            if found == 'maybe':
                maybe.append('names.%d "%s"' % (lang, name))
            if found:
                continue
        fill_names.append((lang, name))
        filled['names %d' % lang] = True
    for key in SECTIONS:
        if has[key] and php.truthy(doc[key]) and key in admin_rows.LIST_SECTIONS:
            keys = admin_section_keys(con, drug_id, key)
            rows = []
            for row in php.values(doc[key]):
                if not admin_rows.row_keys(key, row):
                    maybe.append('%s row with nothing to compare (no %s)' % (key, key))   # cannot tell it is new
                    continue
                found = admin_rows.match(admin_rows.row_keys(key, row), keys)
                if found == 'maybe':
                    maybe.append('%s "%s"' % (key, ' / '.join(admin_rows.row_keys(key, row))))
                if not found:
                    rows.append(row)
            doc[key] = rows
            if rows:
                filled['%s (added to the admin\'s rows)' % key] = True
            continue
        if has[key] and php.truthy(doc[key]) and key in HEADING_SECTIONS:
            taken = existing_headings(con, drug_id, key)
            doc[key] = [row for row in php.values(doc[key]) if not heading_taken(key, row, taken)]
            if doc[key]:
                hn = heading_names()[key]
                headings = []
                for row in doc[key]:
                    h = hn[row_heading(key, row)]
                    if h not in headings:
                        headings.append(h)
                filled['%s: %s' % (key, ', '.join(headings))] = True
        elif has[key] or not php.truthy(doc[key]):
            doc[key] = []
        else:
            filled[key] = True
    admin_phyto = php.intval(scalar(con, 'SELECT COUNT(*) FROM drug___natural_content WHERE single_drug_id = %s AND type = 1',
                                    [drug_id]))
    room = max(0, PHYTO_CAP - admin_phyto)
    kept = []
    for row in php.values(doc['natural_content']):
        if php.intval(row['type']) == 1:
            if room == 0:
                maybe.append('natural_content "%s" (over the %d Major Phyto Chemicals)' % (row['phyto_chemical'], PHYTO_CAP))
                continue
            room -= 1
        kept.append(row)
    doc['natural_content'] = kept
    return doc, fill_names, list(filled.keys()), maybe


# ---- decision record 0002, E1: demo placeholders on an existing Drug -----------------------------

# The columns that say what a row is (admin_rows.MAIN_CELL, as the tables name them).
PLACEHOLDER_MAIN = {
    'drug___part_used': ('name_of_partUsed',), 'drug___adulterants': ('adulterant_name',),
    'drug___natural_content': ('phyto_chemical',),
    'drug___medical_uses': ('diseases',), 'drug___dosage_form': ('dosage_form', 'brand_name'),
    'drug___food_form_used': ('food_form_used', 'name_of_product'), 'drug___important_formulations': ('formulation',),
    'drug___lab_values': ('test_for', 'test_name'), 'drug___legal_status': ('legal_status', 'refrence'),
}
# columns never blanked: keys and fixed values
KEY_COLUMNS_NEVER_BLANKED = ('id', 'single_drug_id', 'index_sort', 'type', 'medical_use_Type', 'part_used_id',
                             'ref_tableName', 'ref_id', 'context', 'photo', 'photo_tag')


def _notes_of(con, table, row_id, contexts):
    in_ = ', '.join(['%s'] * len(contexts))
    return query(con, 'SELECT * FROM notes WHERE ref_tableName = %%s AND ref_id = %%s AND context IN (%s) ORDER BY id' % in_,
                 [table, row_id] + list(contexts))


def _note_placeholder(n):
    return admin_rows.is_placeholder(n.get('notes')) or admin_rows.is_placeholder(n.get('heading'))


def _clean_note(w, n, what):
    """A placeholder note goes; a real note with a placeholder link keeps its text and loses the link."""
    if _note_placeholder(n):
        w.delete('notes', n)
        what.append('note "%s"' % admin_rows._short(n.get('notes') or n.get('heading')))
    elif admin_rows.is_placeholder(n.get('link')) or admin_rows.is_placeholder(n.get('link_word')):
        w.blank('notes', n, ['link', 'link_word'])
        what.append('link "%s"' % n.get('link'))


def remove_placeholders(con, w, drug_id):
    """Delete an existing Drug's placeholder rows and notes, blank its placeholder cells and links (each remembered by
    the Recorder, so undo restores it). Returns what was removed, as short descriptions."""
    what = []
    for n in query(con, "SELECT * FROM notes WHERE ref_id = %s AND ((ref_tableName = 'drug___single_drug' AND context = 'SINGLE DRUG NOTES')"
                        " OR (ref_tableName = 'drug___natural_content' AND context = 'NATURAL CONTENT NOTES')"
                        " OR (ref_tableName = 'drug___medical_uses' AND context = 'MEDICAL USES NOTES')) ORDER BY id", [drug_id]):
        _clean_note(w, n, what)
    contexts = section_note_contexts()
    for table in demo_read.SECTION_TABLES:
        for r in query(con, 'SELECT * FROM `%s` WHERE single_drug_id = %%s ORDER BY id' % table, [drug_id]):
            notes = _notes_of(con, table, r['id'], contexts[table])
            if table in PLACEHOLDER_MAIN:
                whole = any(admin_rows.is_placeholder(r.get(c)) for c in PLACEHOLDER_MAIN[table])
            else:
                written = [n for n in notes if php.trim(php.strip_tags(php.strval(n.get('notes')))) != '']
                whole = bool(written) and all(_note_placeholder(n) for n in written)
            if whole:
                for n in notes:
                    w.delete('notes', n)
                if table == 'drug___medical_uses':
                    for m in query(con, "SELECT * FROM efficency_set_map WHERE ref_tableName = 'drug___medical_uses' AND ref_id = %s",
                                   [r['id']]):
                        w.delete('efficency_set_map', m)
                w.delete(table, r)
                what.append('%s row "%s"' % (table.replace('drug___', ''), admin_rows._short(
                    ' / '.join(php.strval(r.get(c)) for c in PLACEHOLDER_MAIN.get(table, ())) or
                    ' '.join(php.strval(n.get('notes')) for n in notes))))
                continue
            cells = [c for c, v in r.items() if c not in KEY_COLUMNS_NEVER_BLANKED and isinstance(v, str) and admin_rows.is_placeholder(v)]
            if cells:
                w.blank(table, r, cells)
                what.append('%s: %s "%s"' % (table.replace('drug___', ''), ', '.join(cells), admin_rows._short(r[cells[0]])))
            for n in notes:
                _clean_note(w, n, what)
    return what


# Notes that hang off the Drug itself (ref_id = drug id) though their ref_tableName names a section table.
DRUG_LEVEL_NOTES = (('drug___natural_content', 'NATURAL CONTENT NOTES'), ('drug___medical_uses', 'MEDICAL USES NOTES'))


def _owned_row(con, table, row_id, drug_id):
    """The row, if it exists and belongs to this Drug (a section row, a name, or a note of the Drug or of one of its rows)."""
    if table not in TABLES or not regex.fullmatch(r'drug___[a-z_]+|notes', table):
        return None
    rows = query(con, 'SELECT * FROM `%s` WHERE id = %%s' % table, [row_id])
    if not rows:
        return None
    row = rows[0]
    if table == 'drug___single_drug_names':
        return row if php.intval(row['drug_id']) == drug_id else None
    if table == 'notes':
        ref = php.strval(row['ref_tableName'])
        if ref in ('drug___single_drug',) or (ref, row['context']) in DRUG_LEVEL_NOTES:
            return row if php.intval(row['ref_id']) == drug_id else None
        if ref in demo_read.SECTION_TABLES:
            owner = query(con, 'SELECT single_drug_id FROM `%s` WHERE id = %%s' % ref, [row['ref_id']])
            return row if owner and php.intval(owner[0]['single_drug_id']) == drug_id else None
        return None
    return row if php.intval(row.get('single_drug_id')) == drug_id else None


def apply_admin_check(con, w, drug_id, actions):
    """Decision record 0002, E11: carry out the Admin check's actions on an existing Drug (each remembered by the
    Recorder, so undo restores it). Returns what was done, as short descriptions; an action whose row is gone or is
    not this Drug's is skipped."""
    from .validation import cut_phrase, tidy_punctuation
    done = []
    contexts = section_note_contexts()
    for a in php.values(actions):
        row = _owned_row(con, php.strval(a.get('table')), a.get('id'), drug_id)
        if row is None:
            continue
        table, what = a['table'], '%s (%s)' % (a.get('path'), php.strval(a.get('reason'))[:160])
        if a.get('do') == 'delete':
            if table in contexts:
                for n in _notes_of(con, table, row['id'], contexts[table]):
                    w.delete('notes', n)
                if table == 'drug___medical_uses':
                    for m in query(con, "SELECT * FROM efficency_set_map WHERE ref_tableName = 'drug___medical_uses' AND ref_id = %s",
                                   [row['id']]):
                        w.delete('efficency_set_map', m)
            w.delete(table, row)
            done.append('removed ' + what)
        elif a.get('do') == 'blank':
            columns = [c for c in php.values(a.get('columns') or []) if c in row and c not in KEY_COLUMNS_NEVER_BLANKED]
            if columns:
                w.blank(table, row, columns)
                done.append('blanked %s of %s' % (', '.join(columns), what))
        elif a.get('do') == 'cut' and table == 'notes':
            html = php.strval(row['notes'])
            for p in php.values(a.get('phrases') or []):
                cut = cut_phrase(html, php.strval(p))
                html = cut if cut is not None else html
            html = tidy_punctuation(html)
            if html != row['notes']:
                w.update('notes', row, {'notes': html})
                done.append('cut %d phrase(s) from %s' % (len(php.values(a.get('phrases') or [])), what))
    return done


def admin_check_file(path):
    """The Admin check's actions written next to a Drug's file (<slug>.admin.json), or None."""
    data = _read_json(path[:-len('.json')] + '.admin.json')
    return data if isinstance(data, dict) and isinstance(data.get('actions'), list) else None


def admin_fixes_for(con, drug_id):
    """E3: the existing Drug's admin rows that break a rule, as "path [rule]: message" lines (nothing is changed)."""
    raw = demo_read.load_raw(con, drug_id, demo_read.parts(con))
    if raw is None:
        return []
    try:
        banned = wording.load()['banned']
    except RuntimeError:
        banned = []
    return ['%s [%s]: %s' % f for f in admin_rows.admin_fixes(export.assemble(raw), banned)]


def write_fill(con, w, drug_id, doc, fill_names, reliability, moved=None, action='AI fill'):
    """Write a fill plan onto an existing Drug, with one audit log row."""
    for lang, name in fill_names:
        w.insert('drug___single_drug_names', {'drug_id': drug_id, 'language': lang, 'name': name})
    for nt in php.values(doc['description']):
        write_note(w, nt, 'drug___single_drug', drug_id, 'SINGLE DRUG NOTES')
    write_structured(con, w, drug_id, doc, reliability, moved)
    w.insert('logs', {'user_name': 'ai-importer', 'module': 'DRUGS', 'section': 'GENERAL DETAILES', 'action': action,
                      'table_effected': 'drug___single_drug', 'id_of_table': drug_id})


def existing_drug(con, drug_id):
    """An existing Drug's stored name and whether it shows the placeholder image."""
    rows = query(con, 'SELECT drug_Name, icon_Image FROM drug___single_drug WHERE id = %s', [drug_id])
    row = rows[0] if rows else None
    icon = php.trim(php.strval(row['icon_Image'])) if row else ''
    base = icon.replace('\\', '/').rstrip('/').rsplit('/', 1)[-1]
    return {'name': php.strval(row['drug_Name']) if row else '', 'placeholder': icon == '' or base == 'No_Image.png'}


def _read_json(path):
    try:
        with open(path, 'rb') as f:
            import json
            return with_defaults(json.loads(f.read().decode('utf-8')))   # a file written before the Adulterants table
    except (OSError, ValueError):
        return None


def replace_target(con, drug_id):
    """What --replace <drug_id> takes the place of: {'drug_id', 'batches': the batches whose import, fill or repair of
    the Drug is not undone, newest first, 'old_row': None, or when one of them made the Drug itself, its
    drug___single_drug row (write_new_drug writes it again under its id)}."""
    entries = query(con, "SELECT batch_id, MAX(outcome = 'imported') AS made FROM ai_import_drug WHERE drug_id = %%s"
                         ' AND undone_at IS NULL AND outcome IN (%s) GROUP BY batch_id ORDER BY batch_id DESC'
                    % WRITTEN_OUTCOMES, [drug_id])
    if not entries:
        raise ImportError_('Drug %d has no AI import to replace: import its file without --replace' % drug_id)
    rows = query(con, 'SELECT * FROM drug___single_drug WHERE id = %s', [drug_id])
    made = any(php.intval(e['made']) for e in entries)
    return {'drug_id': drug_id, 'batches': [php.intval(e['batch_id']) for e in entries],
            'old_row': rows[0] if rows and made else None}


def _names_other_drug(index, doc, drug_id):
    """Whether an invalid file's scientific name, when it has one, is not a name of Drug drug_id."""
    drug = doc.get('drug') if isinstance(doc, dict) else None
    name = drug.get('scientific_name') if isinstance(drug, dict) else None
    if not isinstance(name, str) or php.trim(name) == '':
        return False   # cannot tell whose file it is: it is reported
    key = normalise_scientific(name)
    return index['scientific'].get(key, index['synonym'].get(key)) != drug_id


# ---- decision record 0003: a section rerun takes the place of one section's AI rows -------------

# The notes a section keeps against the Drug itself (ref_id is the Drug id): key => (ref_tableName, context)
DRUG_NOTE_SECTIONS = {'description': ('drug___single_drug', 'SINGLE DRUG NOTES'),
                      'natural_content_notes': ('drug___natural_content', 'NATURAL CONTENT NOTES'),
                      'medical_uses_notes': ('drug___medical_uses', 'MEDICAL USES NOTES')}


def _live_ai(con, drug_id, table, exists_sql, params):
    """AI rows of one table for a Drug, from batches not undone, that are still in the table: [{batch_id, table_name,
    row_id}]. exists_sql: a condition on the table's row `t` (constants only, with %s for params)."""
    return query(con, 'SELECT r.batch_id, r.table_name, r.row_id FROM ai_import_row r'
                      ' JOIN ai_import_drug d ON d.batch_id = r.batch_id AND d.drug_id = r.drug_id'
                      ' AND d.undone_at IS NULL AND d.outcome IN (%s)'
                      ' WHERE r.drug_id = %%s AND r.table_name = %%s'
                      ' AND EXISTS (SELECT 1 FROM `%s` t WHERE t.id = r.row_id AND %s) ORDER BY r.id'
                 % (WRITTEN_OUTCOMES, table, exists_sql), [drug_id, table] + list(params))


def section_ai_rows(con, drug_id, group):
    """The AI rows that make up one section (drugai/sections.py) of a Drug now: its table rows, its notes kept against
    the Drug, its names. Not their own notes, sources and reliability (section_rows_to_remove adds those)."""
    found = []
    for key in drug_sections.keys(group):
        if key == drug_sections.NAMES:
            found += _live_ai(con, drug_id, 'drug___single_drug_names', 't.drug_id = %s', [drug_id])
        elif key in DRUG_NOTE_SECTIONS:
            ref_table, context = DRUG_NOTE_SECTIONS[key]
            found += _live_ai(con, drug_id, 'notes', 't.ref_tableName = %s AND t.context = %s AND t.ref_id = %s',
                              [ref_table, context, drug_id])
        else:
            found += _live_ai(con, drug_id, structured_sections()[key][0], 't.single_drug_id = %s', [drug_id])
    return found


def _ids(rows):
    return [php.intval(r['row_id'] if 'row_id' in r else r['id']) for r in rows]


def _in(ids):
    return ', '.join(['%s'] * len(ids))


def section_rows_to_remove(con, drug_id, group):
    """What replacing a section removes, deepest first: [(table, row as stored)]; and the batches it came from. Refused
    (ImportError_) when a row an admin or another Drug's import added hangs off it: admin rows never change."""
    main = section_ai_rows(con, drug_id, group)
    batches = sorted({php.intval(r['batch_id']) for r in main})
    tracked = {}
    for r in query(con, 'SELECT r.table_name, r.row_id FROM ai_import_row r JOIN ai_import_drug d ON d.batch_id = r.batch_id'
                        ' AND d.drug_id = r.drug_id AND d.undone_at IS NULL WHERE r.drug_id = %s', [drug_id]):
        tracked.setdefault(r['table_name'], set()).add(php.intval(r['row_id']))
    notes = [r for r in main if r['table_name'] == 'notes']
    rows = {}
    for r in main:
        rows.setdefault(r['table_name'], []).append(php.intval(r['row_id']))
    note_rows = query(con, 'SELECT * FROM notes WHERE id IN (%s)' % _in(_ids(notes)), _ids(notes)) if notes else []
    efficacy = []
    contexts = section_note_contexts()
    for table, ids in rows.items():
        if table in contexts:
            in_ = "'" + "', '".join(contexts[table]) + "'"   # constants, no user input
            note_rows += query(con, "SELECT * FROM notes WHERE ref_tableName = '%s' AND context IN (%s) AND ref_id IN (%s)"
                               % (table, in_, _in(ids)), ids)
        if table == 'drug___medical_uses':
            efficacy += query(con, "SELECT * FROM efficency_set_map WHERE ref_tableName = 'drug___medical_uses'"
                                   ' AND ref_id IN (%s)' % _in(ids), ids)
    note_ids = sorted({php.intval(n['id']) for n in note_rows})
    note_sources = query(con, 'SELECT * FROM ai_note_source WHERE note_id IN (%s)' % _in(note_ids), note_ids) if note_ids else []
    foreign = []
    for table, found in (('notes', note_rows), ('efficency_set_map', efficacy), ('ai_note_source', note_sources)):
        alien = sorted({php.intval(x['id']) for x in found} - tracked.get(table, set()))
        if alien:
            foreign.append('%d row(s) in %s (ids %s)' % (len(alien), table, ', '.join(str(i) for i in alien[:10])))
    if foreign:
        raise ImportError_('not replacing %s of Drug %d: rows an admin or another batch added hang off its AI rows, '
                           'and admin rows never change. Remove or keep them deliberately first:\n  %s'
                           % (group, drug_id, '\n  '.join(foreign)))
    remove = [('ai_note_source', r) for r in note_sources] + [('efficency_set_map', r) for r in efficacy]
    seen = set()
    for n in note_rows:
        if php.intval(n['id']) not in seen:
            seen.add(php.intval(n['id']))
            remove.append(('notes', n))
    for table, ids in rows.items():
        if table == 'notes':
            continue
        remove += [(table, r) for r in query(con, 'SELECT * FROM `%s` WHERE id IN (%s)' % (table, _in(ids)), ids)]
    return remove, batches


def remove_section(con, w, drug_id, group):
    """Delete a section's AI rows (and what hangs off them), each remembered so undo of this batch puts it back:
    report lines."""
    remove, batches = section_rows_to_remove(con, drug_id, group)
    for table, row in remove:
        w.delete(table, row)
    if not remove:
        return []
    counts = {}
    for table, _ in remove:
        counts[table] = counts.get(table, 0) + 1
    return ['%s: %d AI row(s) of %s replaced (%s)' % (group, len(remove), ', '.join('batch %d' % b for b in batches),
                                                     ', '.join('%s %d' % (t, n) for t, n in counts.items()))]


def section_target(con, group, drug_id):
    """What --replace-section <group> --drug <id> works on: {'drug_id', 'group'}."""
    try:
        drug_sections.keys(group)
    except ValueError as e:
        raise ImportError_(str(e))
    if not query(con, 'SELECT id FROM drug___single_drug WHERE id = %s', [drug_id]):
        raise ImportError_('no Drug %d in the demo' % drug_id)
    return {'drug_id': drug_id, 'group': group}


def import_file(con, batch_id, path, schema, index, reliability, allowlist, dry_run, replace=None, section=None):
    """Import one Drug JSON file in its own transaction (a dry run always rolls back). index is updated.
    replace (replace_target(), --replace): only the file of that Drug is imported (None for any other); in the same
    transaction its earlier AI imports are undone first, and a Drug an import made is written again under its own id.
    section (section_target(), --replace-section, decision record 0003): only that Drug's file, and of it only the
    section; in the same transaction the section's AI rows are removed (undo of this batch puts them back) and the
    section is filled as any fill is: admin rows never change, and E2's additions and duplicates hold."""
    result = {'file': os.path.basename(path), 'scientific_name': '', 'display_name': '',
              'drug_id': None, 'outcome': 'invalid', 'message': '', 'placeholder': False,
              'replaced': [], 'maybe_rows': [], 'admin_fixes': [], 'admin_removed': [], 'no_source': [],
              'section_replaced': []}
    target_id = replace['drug_id'] if replace is not None else section['drug_id'] if section is not None else None
    doc = _read_json(path)
    if not isinstance(doc, (dict, list)):
        result['message'] = 'not readable JSON'
        return result
    errors = drug_schema.validate(doc, schema)
    if errors and target_id is not None and _names_other_drug(index, doc, target_id):
        return None   # --replace: an invalid file of another Drug (e.g. one in an older format) is left out too
    if errors:
        result['message'] = '; '.join(errors[:5]) + (' ...' if len(errors) > 5 else '')
        return result
    result['scientific_name'] = doc['drug']['scientific_name']
    result['display_name'] = display_name(doc['drug'])

    doc, blanked, core_supported, _ = clean_document(doc, allowlist)
    doc = admin_rows.without_placeholders(doc)  # decision record 0002, E1: demo text is never written
    messages = ['%d claim(s) blanked (no allowlisted source)' % blanked] if blanked else []
    for key in PRODUCT_SECTIONS:
        for row in php.values(doc[key]):
            # D6: a company or shop page only confirmed internally that the form exists; it never reaches the site
            row['sources'] = [src for src in php.values(row['sources']) if not on_product_page(src, allowlist)]

    if php.trim(doc['drug']['scientific_name']) == '':
        result['outcome'] = 'not-enough-evidence'
        result['message'] = '; '.join(['no scientific name'] + messages)
        return result
    ident, match_id, message = identity(index, doc)
    old_row = None
    if replace is not None:
        if match_id is None or php.intval(match_id) != replace['drug_id']:
            return None
        result['drug_id'] = match_id
        if ident == 'existing' and replace['old_row'] is not None:
            ident, old_row = 'new', replace['old_row']   # the checks and the writing of a new Drug, under its old id
    if section is not None:
        if match_id is None or php.intval(match_id) != section['drug_id']:
            return None
        result['drug_id'] = match_id
        doc = drug_sections.restrict(doc, section['group'])   # nothing of another section is written
    if ident not in ('new', 'existing'):
        result['outcome'] = ident
        result['drug_id'] = match_id
        result['message'] = message
        return result
    if ident == 'new':
        # spec decision 11: a new Drug needs a scientific name, a family and one researched section
        missing = []
        if not core_supported:
            missing.append('no allowlisted source for the Drug itself (drug.sources)')
        if php.trim(doc['drug']['family']) == '':
            missing.append('no family')
        if not has_section(doc):
            missing.append('no researched section left')
        if missing:
            result['outcome'] = 'not-enough-evidence'
            result['message'] = '; '.join(missing + messages)
            return result

    scientific_key = normalise_scientific(doc['drug']['scientific_name'])
    fill_names = []
    existing = None
    if ident == 'existing':
        existing = existing_drug(con, match_id)
        result['drug_id'] = match_id
        result['display_name'] = existing['name']  # an existing Drug keeps its name

    w = Recorder(con)
    con.begin()
    try:
        if replace is not None:
            for b in replace['batches']:
                undo_rows(con, b, match_id)   # refuses, as --undo does, when rows it did not add hang off them
            messages.insert(0, 'replaces %s (undone for this Drug, which keeps id %d)'
                            % (', '.join('batch %d' % b for b in replace['batches']), match_id))
        if section is not None and ident == 'existing':
            result['section_replaced'] = remove_section(con, w, match_id, section['group'])
            if result['section_replaced']:
                messages.insert(0, 'replaces ' + '; '.join(result['section_replaced']))
            doc, fill_names, filled, result['maybe_rows'] = fill_plan(con, match_id, doc)
            if not filled:
                con.rollback()
                result['outcome'] = 'skipped-complete'
                result['message'] = '; '.join(['nothing to write for %s' % section['group']] + messages)
                return result
            messages.insert(0, 'filled: ' + ', '.join(filled))
        elif ident == 'existing':
            # decision record 0002, E3: reported, never changed (with --replace: the Drug without its earlier AI rows)
            result['admin_fixes'] = admin_fixes_for(con, match_id)
            # decision record 0002: placeholders out first (E1), so what they held counts as empty for the plan (E2)
            result['replaced'] = remove_placeholders(con, w, match_id)
            # E11: the Admin check's removals next, so what they held counts as empty too (and an AI row on the same
            # thing is no longer a duplicate)
            check = admin_check_file(path)
            if check is not None and php.intval(check.get('drug_id')) == php.intval(match_id):
                result['admin_removed'] = apply_admin_check(con, w, match_id, check['actions'])
                result['no_source'] = ['%s: %s' % (n.get('path'), php.strval(n.get('text'))[:120])
                                       for n in php.values(check.get('no_source') or [])]
                if result['admin_removed']:
                    messages.insert(0, '%d admin row(s) changed by the Admin check' % len(result['admin_removed']))
            doc, fill_names, filled, result['maybe_rows'] = fill_plan(con, match_id, doc)
            if not filled and not result['replaced'] and not result['admin_removed']:
                con.rollback()
                result['outcome'] = 'skipped-complete'
                result['message'] = '; '.join(['nothing empty to fill'] + messages)
                index['this_batch'][scientific_key] = result['file']
                return result
            if result['replaced']:
                messages.insert(0, '%d demo placeholder(s) replaced' % len(result['replaced']))
            messages.insert(0, 'filled: ' + (', '.join(filled) if filled else 'nothing'))

        # only what will be written is checked: a bad value in a section the Drug already has does not matter
        problems = reliability_problems(doc, reliability) + system_problems(doc)
        if not dry_run:
            problems += missing_column_problems(con, doc)
        if problems:
            con.rollback()
            result['outcome'] = 'invalid'
            result['message'] = '; '.join(problems)
            return result

        if ident == 'new':
            moved = []
            drug_id = write_new_drug(con, w, doc, reliability, moved, old_row)
            result['outcome'] = 'imported'
            result['placeholder'] = old_row is None or existing_drug(con, drug_id)['placeholder']
        else:
            drug_id = match_id
            moved = []
            write_fill(con, w, drug_id, doc, fill_names, reliability, moved,
                       'AI replace section' if section is not None else 'AI fill' if replace is None else 'AI replace')
            result['outcome'] = 'filled'
            result['placeholder'] = existing['placeholder']
        w.track(batch_id, drug_id)
        messages += moved
        if dry_run:
            con.rollback()
        else:
            con.commit()
        result['drug_id'] = drug_id
        result['message'] = '; '.join(messages)
        index['this_batch'][scientific_key] = result['file']
        if ident == 'new':
            primary = True
            for lang, name in names(doc):
                index_add(index, drug_id, lang, name, primary and lang == 1)
                primary = primary and lang != 1
    except Exception as e:
        con.rollback()
        result['outcome'] = 'failed'
        result['placeholder'] = False
        result['message'] = str(e)
    return result


def files(folder):
    """Drug JSON files in a folder (not the validator's *.report.json), sorted by name."""
    found = [f for f in glob.glob(folder.rstrip('/\\') + os.sep + '*.json')
             if not f.endswith('.report.json') and not f.endswith('.admin.json')]
    return sorted(found)


def counters(con):
    """Current AUTO_INCREMENT counters of COUNTED_TABLES."""
    query(con, 'SET SESSION information_schema_stats_expiry = 0')  # MySQL 8 caches these otherwise
    rows = query(con, 'SELECT table_name AS t, auto_increment AS a FROM information_schema.tables'
                      ' WHERE table_schema = DATABASE() AND table_name IN (%s)' % ', '.join(['%s'] * len(COUNTED_TABLES)),
                 COUNTED_TABLES)
    return {r['t']: php.intval(r['a']) for r in rows}


def restore_counters(con, saved):
    """Put AUTO_INCREMENT counters back after a dry run (ALTER TABLE commits: only with no transaction open)."""
    for table, nxt in saved.items():
        if table in COUNTED_TABLES:
            query(con, 'ALTER TABLE `%s` AUTO_INCREMENT = %d' % (table, php.intval(nxt)))


def run(con, folder, dry_run, replace=None, section=None, drug=None):
    """Import every Drug JSON file in folder as one batch: {'batch_id' (0 for a dry run), 'drugs': [results]}.
    replace (a Drug id, --replace): only that Drug's file, taking the place of its earlier AI imports (import_file).
    section and drug (--replace-section <section> --drug <id>): only that section of that Drug's file, taking the place
    of the section's AI rows (decision record 0003)."""
    target = replace_target(con, replace) if replace is not None else None
    in_section = section_target(con, section, drug) if section is not None else None
    schema = drug_schema.load()
    batch_id = 0
    saved = counters(con) if dry_run else {}
    if not dry_run:
        with con.cursor() as cur:
            cur.execute('INSERT INTO ai_import_batch (started_at, source_dir) VALUES (NOW(), %s)', (folder,))
            batch_id = int(cur.lastrowid)
    index = name_index(con)
    reliability = reliability_values(con)
    allowlist = allowlist_load()
    drugs = []
    try:
        for path in files(folder):
            r = import_file(con, batch_id, path, schema, index, reliability, allowlist, dry_run, target, in_section)
            if r is None:
                continue   # --replace: another Drug's file
            if not dry_run:
                query(con, 'INSERT INTO ai_import_drug (batch_id, file, scientific_name, drug_id, outcome, message)'
                           ' VALUES (%s, %s, %s, %s, %s, %s)',
                      [batch_id, r['file'], r['scientific_name'], r['drug_id'], r['outcome'], r['message']])
            drugs.append(r)
    finally:
        if dry_run:
            restore_counters(con, saved)
    only = replace if replace is not None else drug if section is not None else None
    if only is not None and not drugs:
        if batch_id:
            query(con, 'DELETE FROM ai_import_batch WHERE id = %s', [batch_id])   # it holds nothing
        raise ImportError_('no file in %s is Drug %d' % (folder, only))
    return {'batch_id': batch_id, 'drugs': drugs}


# ---- decision record 0002, E1 (7 Dec): repair of rows imported before the Admin's storage ----------
# ---- and E15.6 (ticket 19): formulations imported before their classification and relationship ----

def _lab_as_admin(row):
    wanted = lab_index(row['type'])
    return {} if row['index_sort'] is not None and php.intval(row['index_sort']) == wanted else {'index_sort': wanted}


def _formulation_as_admin(row, names):
    """E1: system_of_medicine as the Admin's code. E15.6: a row with no classification is Unclassified (no source ever
    stated Main or Minor for it), and its relationship is Named after the Drug when its name is made from one of the
    Drug's names (as the AFI index tells), otherwise Contains it as an ingredient."""
    values = {}
    code = system_code(row['system_of_medicine'])   # an unknown name is left as it is
    if code is not None and code != php.strval(row['system_of_medicine']):
        values['system_of_medicine'] = code
    if row.get('classification') is None:
        values['classification'] = UNCLASSIFIED
    if row.get('relationship') is None:
        values['relationship'] = NAMED_AFTER if any(named_after(php.strval(row['formulation']), n) for n in names) \
            else INGREDIENT
    return values


# E14.9's note on a formulation that held the Drug only as a minor ingredient, now the classification's work (E15.6)
MINOR_INGREDIENT_NOTE = regex.compile(r'^\s*Minor ingredient\s*[;:]\s*role not described\s*\.?\s*$', regex.IGNORECASE)


def _minor_ingredient_notes(con, row):
    """E15.6: the E14.9 notes of a formulation to empty: [(note row, change line)]."""
    return [(nt, 'note %s: "%s" -> "" (the classification says it now)' % (nt['id'], _plain_note(nt['notes'])))
            for nt in query(con, "SELECT * FROM notes WHERE ref_tableName = 'drug___important_formulations'"
                                 " AND context = 'IMPORTANT FORMULATION' AND ref_id = %s ORDER BY id", [row['id']])
            if MINOR_INGREDIENT_NOTE.match(_plain_note(nt['notes']))]


# Tables --repair fixes: table => (fixer(con, drug id): that Drug's row fix, row -> the columns the Admin form would
# store differently {column: value}; the row's name column; notes(con, row) -> [(note row, change line)] to empty, or
# None)
REPAIRED = {'drug___lab_values': (lambda con, drug: _lab_as_admin, 'test_name', None),
            'drug___important_formulations': (
                lambda con, drug: functools.partial(_formulation_as_admin, names=drug_names(con, drug)), 'formulation',
                _minor_ingredient_notes)}


def drug_names(con, drug_id):
    """Every name of a Drug a formulation may be named after: its display name before the brackets, and the Latin half
    of each name ("Manjishtha - मञ्जिष्ठा": Manjishtha)."""
    names = [regex.sub(r'\s*\(.*$', '', existing_drug(con, drug_id)['name'])]
    for r in query(con, 'SELECT name FROM drug___single_drug_names WHERE drug_id = %s', [drug_id]):
        names.append(php.strval(r['name']).split(' - ')[0])
    return [php.trim(n) for n in names if php.trim(n) != '']


def _plain_note(html):
    return php.trim(php.html_entity_decode(php.strip_tags(php.strval(html))))


def repair_storage(con, dry_run, drug_id=None):
    """Store the AI rows of every Drug (or one) still imported the way the Admin form does: lab index_sort from the
    test type, system_of_medicine as the Admin's code (E1); a formulation without a classification Unclassified, with
    its relationship, and E14.9's "Minor ingredient; role not described" note emptied (E15.6). Admin rows are never
    changed: only rows that a batch not undone inserted (ai_import_row); the Admin formulations of the Drugs repaired
    that lack a classification or relationship are listed (E3). Every change is recorded in ai_import_replaced under a
    new batch, so --undo restores it; a dry run changes nothing. Returns {'batch_id' (0 when nothing was written),
    'drugs': [{drug_id, display_name, changes}], 'admin_fixes': [{drug_id, display_name, lines}]}."""
    only = php.intval(drug_id)
    found = query(con, 'SELECT DISTINCT r.drug_id, r.table_name, r.row_id FROM ai_import_row r'
                       ' JOIN ai_import_drug d ON d.batch_id = r.batch_id AND d.drug_id = r.drug_id AND d.undone_at IS NULL'
                       ' JOIN ai_import_batch b ON b.id = r.batch_id AND b.undone_at IS NULL'
                       ' WHERE r.table_name IN (%s)' % ', '.join("'%s'" % t for t in REPAIRED) +   # constants
                       ' AND (%s = 0 OR r.drug_id = %s) ORDER BY r.drug_id, r.table_name, r.row_id', [only, only])
    changes = {}     # drug id => change lines, in Drug order
    recorders = {}   # drug id => the Recorder that remembers its old values
    fixes = {}       # (drug id, table) => its row fix
    repaired = {}    # table => {drug id: ids of its AI rows}
    con.begin()
    try:
        for ref in found:
            drug = php.intval(ref['drug_id'])
            table = ref['table_name']
            rows = query(con, 'SELECT * FROM `%s` WHERE id = %%s AND single_drug_id = %%s' % table, [ref['row_id'], drug])
            if not rows:
                continue   # removed since it was imported
            row = rows[0]
            fixer, name_column, notes = REPAIRED[table]
            repaired.setdefault(table, {}).setdefault(drug, []).append(php.intval(row['id']))
            if (drug, table) not in fixes:
                fixes[(drug, table)] = fixer(con, drug)
            values = fixes[(drug, table)](row)
            name = '%s %s "%s"' % (table.replace('drug___', ''), row['id'], row[name_column])
            if values:
                recorders.setdefault(drug, Recorder(con)).update(table, row, values)
                changes.setdefault(drug, []).extend('%s %s: %s -> %s' % (
                    name, column, 'NULL' if row[column] is None else php.strval(row[column]), value)
                    for column, value in values.items())
            for nt, line in notes(con, row) if notes else []:
                recorders.setdefault(drug, Recorder(con)).update('notes', nt, {'notes': ''})
                changes.setdefault(drug, []).append('%s %s' % (name, line))
        batch_id = 0
        if changes and not dry_run:
            with con.cursor() as cur:
                cur.execute('INSERT INTO ai_import_batch (started_at, source_dir) VALUES (NOW(), %s)',
                            ('--repair (decision record 0002, E1, E15.6)',))
                batch_id = int(cur.lastrowid)
            for drug, lines in changes.items():
                recorders[drug].track(batch_id, drug)
                query(con, 'INSERT INTO ai_import_drug (batch_id, file, scientific_name, drug_id, outcome, message)'
                           " VALUES (%s, '--repair', '', %s, 'repaired', %s)", [batch_id, drug, '; '.join(lines)])
            con.commit()
        else:
            con.rollback()
    except Exception:
        con.rollback()
        raise
    admin = []
    for drug, ai_ids in repaired.get('drug___important_formulations', {}).items():
        lines = []
        for row in query(con, 'SELECT * FROM drug___important_formulations WHERE single_drug_id = %s ORDER BY id', [drug]):
            if php.intval(row['id']) in ai_ids:
                continue
            message = admin_rows.formulation_fix({
                'formulation': row['formulation'], 'classification': row['classification'],
                'classification_source': export.ref_sources(row['classification_source']),
                'relationship': row['relationship']})
            if message:
                lines.append('important_formulations %s [E15.6]: %s' % (row['id'], message))
        if lines:
            admin.append({'drug_id': drug, 'display_name': existing_drug(con, drug)['name'], 'lines': lines})
    return {'batch_id': batch_id, 'drugs': [{'drug_id': drug, 'display_name': existing_drug(con, drug)['name'], 'changes': lines}
                                            for drug, lines in changes.items()], 'admin_fixes': admin}


# ---- undo ----------------------------------------------------------------------------------

def rows_to_undo(con, batch_id, drug_id=None):
    """The rows a batch inserted that an undo removes (all, or one Drug's), newest first: [{table_name, row_id}]."""
    only = php.intval(drug_id)
    return query(con, 'SELECT r.table_name, r.row_id FROM ai_import_row r'
                      ' WHERE r.batch_id = %s AND (%s = 0 OR r.drug_id = %s)'
                      ' AND NOT EXISTS (SELECT 1 FROM ai_import_drug d WHERE d.batch_id = r.batch_id AND d.drug_id = r.drug_id'
                      ' AND d.undone_at IS NOT NULL) ORDER BY r.id DESC', [batch_id, only, only])


def foreign_rows(con, batch_id, drug_id=None):
    """Rows that hang off what an undo removes but are not removed by it: ["Drug 26: 1 row(s) in drug___single_drug_names"]."""
    tracked = {}
    for r in rows_to_undo(con, batch_id, drug_id):
        tracked.setdefault(r['table_name'], []).append(php.intval(r['row_id']))
    only = php.intval(drug_id)
    checks = []
    for owned in tracked.get('drug___single_drug', []):
        owner = 'Drug %d' % owned
        checks.append((owner, 'drug___single_drug_names', 'SELECT id FROM drug___single_drug_names WHERE drug_id = %s', owned))
        checks.append((owner, 'notes', "SELECT id FROM notes WHERE ref_tableName = 'drug___single_drug' AND ref_id = %s", owned))
        checks.append((owner, 'notes', "SELECT id FROM notes WHERE ref_tableName = 'drug___natural_content' AND context = 'NATURAL CONTENT NOTES' AND ref_id = %s", owned))
        checks.append((owner, 'notes', "SELECT id FROM notes WHERE ref_tableName = 'drug___medical_uses' AND context = 'MEDICAL USES NOTES' AND ref_id = %s", owned))
        checks.append((owner, 'logs', "SELECT id FROM logs WHERE table_effected = 'drug___single_drug' AND id_of_table = %s", owned))
        for table in DRUG_SECTION_TABLES:
            checks.append((owner, table, 'SELECT id FROM `%s` WHERE single_drug_id = %%s' % table, owned))
    for table, contexts in section_note_contexts().items():
        in_ = "'" + "', '".join(contexts) + "'"  # constants, no user input
        for row_id in tracked.get(table, []):
            checks.append(('%s row %d' % (table, row_id), 'notes',
                           "SELECT id FROM notes WHERE ref_tableName = '%s' AND context IN (%s) AND ref_id = %%s" % (table, in_), row_id))
    for row_id in tracked.get('drug___medical_uses', []):
        checks.append(('drug___medical_uses row %d' % row_id, 'efficency_set_map',
                       "SELECT id FROM efficency_set_map WHERE ref_tableName = 'drug___medical_uses' AND ref_id = %s", row_id))
    for pid in tracked.get('drug___part', []):
        for table in ('drug___part_used', 'drug___medical_uses'):
            checks.append(('part %d' % pid, table, 'SELECT id FROM `%s` WHERE part_used_id = %%s' % table, pid))
    found = []
    for owner, table, sql, owner_id in checks:
        count = php.intval(scalar(con, 'SELECT COUNT(*) FROM (%s) t WHERE NOT EXISTS (SELECT 1 FROM ai_import_row r'
                                       ' WHERE r.batch_id = %%s AND r.table_name = %%s AND r.row_id = t.id'
                                       ' AND (%%s = 0 OR r.drug_id = %%s))' % sql,
                                  [owner_id, batch_id, table, only, only]))
        if count > 0:
            found.append('%s: %d row(s) in %s' % (owner, count, table))
    return found


def restore_replaced(con, batch_id, drug_id=None):
    """Put back the demo placeholders a batch (or one Drug of it) removed, newest first (decision record 0002, E1):
    a deleted row is inserted again with its own id, a blanked cell gets its old value."""
    only = php.intval(drug_id)
    for r in query(con, 'SELECT r.table_name, r.row_id, r.action, r.old_row FROM ai_import_replaced r'
                        ' WHERE r.batch_id = %s AND (%s = 0 OR r.drug_id = %s)'
                        ' AND NOT EXISTS (SELECT 1 FROM ai_import_drug d WHERE d.batch_id = r.batch_id AND d.drug_id = r.drug_id'
                        ' AND d.undone_at IS NOT NULL) ORDER BY r.id DESC', [batch_id, only, only]):
        table = r['table_name']
        if table not in TABLES:
            raise ImportError_('batch %d lists unexpected table %s' % (batch_id, table))
        old = json.loads(r['old_row'])
        cols = [c for c in old if regex.fullmatch(r'[A-Za-z_][A-Za-z0-9_]*', c)]
        with con.cursor() as cur:
            if r['action'] == 'deleted':
                cur.execute('INSERT INTO `%s` (%s) VALUES (%s)' % (table, ', '.join('`%s`' % c for c in cols),
                                                                 ', '.join(['%s'] * len(cols))), tuple(old[c] for c in cols))
            else:
                cur.execute('UPDATE `%s` SET %s WHERE id = %%s' % (table, ', '.join('`%s` = %%s' % c for c in cols)),
                            tuple(old[c] for c in cols) + (r['row_id'],))


def undo(con, batch_id, drug_id=None):
    """Delete every row a batch (or one Drug of it) inserted, newest first, in one transaction. Returns rows deleted."""
    rows = query(con, 'SELECT undone_at FROM ai_import_batch WHERE id = %s', [batch_id])
    if not rows:
        raise ImportError_('no batch %d' % batch_id)
    if rows[0]['undone_at'] is not None:
        raise ImportError_('batch %d was already undone at %s' % (batch_id, rows[0]['undone_at']))
    what = 'batch %d' % batch_id if drug_id is None else 'Drug %d of batch %d' % (drug_id, batch_id)
    if drug_id is not None:
        drug = query(con, 'SELECT undone_at FROM ai_import_drug WHERE batch_id = %%s AND drug_id = %%s AND outcome IN (%s)'
                     % WRITTEN_OUTCOMES, [batch_id, drug_id])
        if not drug:
            raise ImportError_('batch %d did not import or fill Drug %d' % (batch_id, drug_id))
        if drug[0]['undone_at'] is not None:
            raise ImportError_('%s was already undone at %s' % (what, drug[0]['undone_at']))

    con.begin()
    try:
        deleted = undo_rows(con, batch_id, drug_id)
        con.commit()
        return deleted
    except Exception:
        con.rollback()
        raise


def undo_rows(con, batch_id, drug_id=None):
    """The work of undo(), inside the caller's transaction: refuses when rows the batch did not add hang off what it
    would remove; deletes what it inserted, puts back what it replaced, marks it undone. Returns rows deleted."""
    what = 'batch %d' % batch_id if drug_id is None else 'Drug %d of batch %d' % (drug_id, batch_id)
    # decision record 0003: a later section rerun removed rows this batch wrote; undoing it first puts them back
    only = php.intval(drug_id)
    later = query(con, 'SELECT DISTINCT p.batch_id FROM ai_import_row r JOIN ai_import_replaced p'
                       ' ON p.table_name = r.table_name AND p.row_id = r.row_id AND p.action = %%s AND p.batch_id > r.batch_id'
                       ' JOIN ai_import_drug d ON d.batch_id = p.batch_id AND d.drug_id = p.drug_id AND d.undone_at IS NULL'
                       ' AND d.outcome IN (%s) WHERE r.batch_id = %%s AND (%%s = 0 OR r.drug_id = %%s) ORDER BY p.batch_id'
                  % WRITTEN_OUTCOMES, ['deleted', batch_id, only, only])
    if later:
        raise ImportError_('not undoing %s: %s replaced rows it wrote (a section rerun). Undo %s first.'
                           % (what, ', '.join('batch %s' % r['batch_id'] for r in later),
                              ', '.join('batch %s' % r['batch_id'] for r in reversed(later))))
    foreign = foreign_rows(con, batch_id, drug_id)
    if foreign:
        raise ImportError_('not undoing %s: rows it did not add hang off what it would remove (an admin, another batch%s'
                           ' added them). Remove or keep them deliberately first:\n  %s'
                           % (what, '' if drug_id is None else ' or another Drug of this batch', '\n  '.join(foreign)))
    deleted = 0
    for r in rows_to_undo(con, batch_id, drug_id):
        if r['table_name'] not in TABLES:
            raise ImportError_('batch %d lists unexpected table %s' % (batch_id, r['table_name']))
        with con.cursor() as cur:
            deleted += cur.execute('DELETE FROM `%s` WHERE id = %%s' % r['table_name'], (r['row_id'],))
    restore_replaced(con, batch_id, drug_id)
    only = php.intval(drug_id)
    query(con, 'UPDATE ai_import_drug SET undone_at = NOW() WHERE batch_id = %s AND undone_at IS NULL AND (%s = 0 OR drug_id = %s)',
          [batch_id, only, only])
    # the batch is undone once none of the Drugs it wrote is left
    query(con, 'UPDATE ai_import_batch SET undone_at = NOW() WHERE id = %%s AND NOT EXISTS (SELECT 1 FROM ai_import_drug'
               ' WHERE batch_id = %%s AND outcome IN (%s) AND undone_at IS NULL)' % WRITTEN_OUTCOMES, [batch_id, batch_id])
    return deleted
