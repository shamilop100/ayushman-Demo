"""Read one Drug's raw rows from the demo database, in the shape export.assemble() takes (SELECT only).
Shared by export_drugs.py and the importer (decision record 0002, E3: the Admin fixes list of an existing Drug).
"""
from . import db
from . import php

# Section tables of a Drug, each read with SELECT * WHERE single_drug_id = ? ORDER BY id.
SECTION_TABLES = ('drug___part_used', 'drug___adulterants', 'drug___natural_content', 'drug___medical_uses',
                  'drug___experimental_pharmacology', 'drug___basic_pharmacology', 'drug___clinical_pharmacology',
                  'drug___pharmacokinetics', 'drug___pharmacodynamics', 'drug___pharmacovigilance', 'drug___dosage_form',
                  'drug___food_form_used', 'drug___important_formulations', 'drug___lab_values', 'drug___legal_status')


# Tables a database may not have yet (db/ai_import.sql creates them): read as no rows until it does
OPTIONAL_TABLES = ('drug___adulterants',)


def has_table(con, table):
    return bool(db.select(con, 'SELECT table_name FROM information_schema.tables'
                               ' WHERE table_schema = DATABASE() AND table_name = %s', [table]))


def marks(ids):
    return ','.join(['%s'] * len(ids))


def parts(con):
    """drug___part: id => part name."""
    return {php.intval(p['id']): p['part'] for p in db.select(con, 'SELECT id, part FROM drug___part')}


def load_raw(con, drug_id, parts):
    """Raw rows for one Drug, in the shape export.assemble() takes; None when the Drug does not exist."""
    drug = db.select(con, 'SELECT * FROM drug___single_drug WHERE id = %s', [drug_id])
    if not drug:
        return None
    raw = {
        'drug': drug[0],
        'names': db.select(con, 'SELECT * FROM drug___single_drug_names WHERE drug_id = %s ORDER BY language, id', [drug_id]),
        'parts': parts,
        'efficacy': {},
        'rows': {},
        'notes': db.select(con,
                           "SELECT * FROM notes WHERE ref_id = %s AND ((ref_tableName = 'drug___single_drug' AND context = 'SINGLE DRUG NOTES')"
                           " OR (ref_tableName = 'drug___natural_content' AND context = 'NATURAL CONTENT NOTES')"
                           " OR (ref_tableName = 'drug___medical_uses' AND context = 'MEDICAL USES NOTES')) ORDER BY id", [drug_id]),
    }
    for table in SECTION_TABLES:
        if table in OPTIONAL_TABLES and not has_table(con, table):
            raw['rows'][table] = []
            continue
        rows = db.select(con, 'SELECT * FROM `%s` WHERE single_drug_id = %%s ORDER BY id' % table, [drug_id])
        raw['rows'][table] = rows
        if not rows:
            continue
        ids = [r['id'] for r in rows]
        raw['notes'] += db.select(con, 'SELECT * FROM notes WHERE ref_tableName = %%s AND ref_id IN (%s)'
                                        " AND context NOT IN ('MEDICAL USES NOTES', 'NATURAL CONTENT NOTES') ORDER BY id" % marks(ids), [table] + ids)
        if table == 'drug___medical_uses':
            for e in db.select(con, 'SELECT m.ref_id, s.efficency_indicator FROM efficency_set_map m JOIN efficency_set s ON s.id = m.efficency_id'
                                    ' WHERE m.ref_tableName = %%s AND m.context = %%s AND m.ref_id IN (%s) ORDER BY m.id' % marks(ids),
                               ['drug___medical_uses', 'MEDICAL USERS'] + ids):
                raw['efficacy'].setdefault(php.intval(e['ref_id']), []).append(e['efficency_indicator'])
    further_sources(con, raw['notes'])
    return raw


def further_sources(con, notes):
    """Ticket 13: give each notes row its further sources from ai_note_source, in order, as n['further_sources']
    ([{'url', 'label'}]; the first source is the note's link / link_word). A database without the table gives none."""
    for n in notes:
        n['further_sources'] = []
    ids = [n['id'] for n in notes]
    if not ids or not db.select(con, "SELECT table_name FROM information_schema.tables"
                                     " WHERE table_schema = DATABASE() AND table_name = 'ai_note_source'"):
        return
    by_note = {}
    for r in db.select(con, 'SELECT note_id, url, label FROM ai_note_source WHERE note_id IN (%s) ORDER BY note_id, position, id'
                            % marks(ids), ids):
        by_note.setdefault(php.intval(r['note_id']), []).append({'url': r['url'], 'label': r['label']})
    for n in notes:
        n['further_sources'] = by_note.get(php.intval(n['id']), [])
