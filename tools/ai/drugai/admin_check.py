"""Decision record 0002, E11: the Admin check. An existing Drug's admin rows are judged like AI rows.
 - claims(raw): the admin rows of one Drug as validator claims, each with the database row it came from (`db`);
 - actions(claims, verdicts): what the importer does with them: remove an unsupported row, note or name, blank an
   unsupported cell, cut unsupported phrases from a note; and the rows that stay but have no source ("no source found").
Pure functions: raw rows in (demo_read.load_raw), plain data out; the importer applies the actions.
"""
from . import admin_rows
from . import export
from . import php
from . import validation

VERDICTS = ('supported', 'partly_supported', 'unsupported', 'unreachable', 'no_source_found')

# JSON section key -> its table and notes contexts (as export.assemble reads them)
TABLES = {
    'parts_used': ('drug___part_used', 'PARTS USED NOTES'),
    'adulterants': ('drug___adulterants', 'ADULTERANTS'),
    'natural_content': ('drug___natural_content', 'NATURAL CONTENT'),
    'medical_uses': ('drug___medical_uses', 'MEDICAL USERS'),
    'experimental_pharmacology': ('drug___experimental_pharmacology', 'EXPERIMENTAL PHARMACOLOGY'),
    'basic_pharmacology': ('drug___basic_pharmacology', 'BASIC PHARMACOLOGY'),
    'clinical_pharmacology': ('drug___clinical_pharmacology', 'CLINICAL PHARMACOLOGY'),
    'pharmacokinetics': ('drug___pharmacokinetics', 'PHARMACOKINETICS'),
    'pharmacodynamics': ('drug___pharmacodynamics', 'PHARMACODYNAMICS'),
    'pharmacovigilance': ('drug___pharmacovigilance', 'PHARMACOVIGILANCE'),
    'dosage_forms': ('drug___dosage_form', 'DOSAGE FORM'),
    'food_forms': ('drug___food_form_used', 'FOOD FORM USED'),
    'important_formulations': ('drug___important_formulations', 'IMPORTANT FORMULATION'),
    'lab_values': ('drug___lab_values', 'LAB VALUES'),
    'legal_status': ('drug___legal_status', 'LEGAL STATUS'),
}
# a row's text fields outside its core that a partly supported verdict may blank: JSON field -> table column
FIELD_COLUMNS = {
    'parts_used': {'name': 'name_of_partUsed', 'property_html': 'property_partUsed'},
    'adulterants': {'scientific_name': 'scientific_name', 'common_name': 'common_name', 'part_used': 'part_used',
                    'description_html': 'adulterant_description'},
    'natural_content': {'category': 'category', 'sub_category': 'sub_category', 'range_of_value': 'range_of_value'},
    'medical_uses': {'disease_condition': 'disease_condition', 'roa': 'ROA', 'dosage_form': 'dosage_form', 'dosage': 'dosage'},
    'dosage_forms': {'content_specification': 'content_specification', 'form_used_inside': 'form_used_inside',
                     'roa': 'roa', 'dosage': 'dosage', 'uses_html': 'uses', 'part_used': 'part_used'},
    'food_forms': {'parts_used': 'parts_used'},
    'important_formulations': {'parts_used': 'parts_used', 'dosage_form_under': 'dosage_form_under',
                               'dosage_form_som': 'dosage_form_som'},
    'lab_values': {'part_used': 'part_used'},
    'legal_status': {'parts_used': 'parts_used'},
}


def _note_ids(raw, ref_table, ref_id, context):
    """The ids of the notes export.notes_for() returns, in the same order."""
    return [n['id'] for n in raw['notes'] if n['ref_tableName'] == ref_table
            and php.intval(n['ref_id']) == php.intval(ref_id) and n['context'] == context]


def db_refs(raw):
    """Claim path -> {'table', 'id'} for every row, note and name of a Drug, in export.assemble()'s order."""
    refs = {}
    drug_id = php.intval(raw['drug']['id'])
    by_language = {}
    for n in raw['names']:
        by_language.setdefault(php.intval(n['language']), []).append(n['id'])
    for lang in export.NAME_LANGUAGES:
        for i, row_id in enumerate(by_language.get(lang, [])):
            refs['names.%d[%d]' % (lang, i)] = {'table': 'drug___single_drug_names', 'id': row_id}
    for key, ref_table, context in (('description', 'drug___single_drug', 'SINGLE DRUG NOTES'),
                                    ('natural_content_notes', 'drug___natural_content', 'NATURAL CONTENT NOTES'),
                                    ('medical_uses_notes', 'drug___medical_uses', 'MEDICAL USES NOTES')):
        for i, note_id in enumerate(_note_ids(raw, ref_table, drug_id, context)):
            refs['%s[%d]' % (key, i)] = {'table': 'notes', 'id': note_id}
    for key, (table, context) in TABLES.items():
        for r, row in enumerate(raw['rows'].get(table, [])):
            refs['%s[%d]' % (key, r)] = {'table': table, 'id': row['id']}
            for i, note_id in enumerate(_note_ids(raw, table, row['id'], context)):
                refs['%s[%d].notes[%d]' % (key, r, i)] = {'table': 'notes', 'id': note_id}
            if key == 'parts_used':
                for i, note_id in enumerate(_note_ids(raw, table, row['id'], 'PARTS USED NOTES ADDITIONAL')):
                    refs['%s[%d].additional_notes[%d]' % (key, r, i)] = {'table': 'notes', 'id': note_id}
    return refs


def claims(raw):
    """The admin rows of one existing Drug as claims (validation.claims), each with `db`; placeholders and the Drug's
    own fields are left out (placeholders go anyway, E1; the Drug's header is never changed)."""
    doc = export.assemble(raw)
    refs = db_refs(raw)
    placeholder_paths = {p['path'] for p in admin_rows.placeholders(doc)}
    out = []
    for c in validation.claims(doc):
        if c['path'] in ('drug', 'drug.family') or c['path'] not in refs:
            continue
        if any(c['path'] == p or c['path'].startswith(p + '.') for p in placeholder_paths):
            continue
        if not validation.is_note_path(c['path']) and php.trim(c['text'].split(': ', 1)[-1]) == '':
            continue
        c['db'] = refs[c['path']]
        out.append(c)
    return out, doc


def actions(claim_list, verdicts, doc):
    """(actions, no_source): what the importer does with the Admin check's verdicts (E11).
    An action is {'path', 'table', 'id', 'do': delete | blank | cut, 'columns' | 'phrases', 'reason'}."""
    by_claim = {}
    for v in php.values(verdicts):
        if isinstance(v, dict) and v.get('path') is not None:
            by_claim.setdefault(php.strval(v['path']), []).append(v)
    acts = []
    no_source = []
    for c in claim_list:
        vs = by_claim.get(c['path'], [])
        kinds = [php.strval(v.get('verdict')) for v in vs]
        reason = '; '.join(php.strval(v.get('reason')) for v in vs if php.trim(php.strval(v.get('reason'))) != '')
        if not vs or all(k in ('unreachable', 'no_source_found') or k not in VERDICTS for k in kinds):
            no_source.append({'path': c['path'], 'text': c['text'], 'reason': reason or 'not judged'})
            continue
        if 'supported' in kinds:
            continue
        partly = [v for v in vs if v.get('verdict') == 'partly_supported']
        if partly:
            checked = [validation.partly(doc, c['path'], v, {'verdict': 'partly_supported', 'reason': reason}) for v in partly]
            if all(x['verdict'] == 'partly_supported' for x in checked):
                if 'fields' in checked[0]:
                    fields = set(checked[0]['fields'])
                    for x in checked[1:]:
                        fields &= set(x['fields'])
                    key = c['path'].split('[')[0]
                    columns = [FIELD_COLUMNS.get(key, {})[f] for f in sorted(fields) if f in FIELD_COLUMNS.get(key, {})]
                    if columns:
                        acts.append(dict(c['db'], path=c['path'], do='blank', columns=columns, reason=reason))
                else:
                    phrases = [p for p in checked[0]['phrases']
                               if all(any(p in q or q in p for q in x['phrases']) for x in checked[1:])]
                    if phrases:
                        acts.append(dict(c['db'], path=c['path'], do='cut', phrases=phrases, reason=reason))
                continue
        if 'unsupported' in kinds:
            acts.append(dict(c['db'], path=c['path'], do='delete', reason=reason))
        else:
            no_source.append({'path': c['path'], 'text': c['text'], 'reason': reason})
    # a row whose content is its notes goes when all its notes go
    deleted = {a['path'] for a in acts if a['do'] == 'delete'}
    for c in claim_list:
        key = c['path'].split('[')[0]
        if c['path'] in deleted or validation.is_note_path(c['path']) or key not in validation.NOTE_CONTENT_SECTIONS:
            continue
        notes = [x['path'] for x in claim_list if x['path'].startswith(c['path'] + '.notes[')]
        if notes and all(p in deleted for p in notes):
            acts.append(dict(c['db'], path=c['path'], do='delete', reason='all its notes were unsupported'))
    return acts, no_source
