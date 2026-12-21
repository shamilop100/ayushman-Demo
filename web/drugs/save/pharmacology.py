"""Save handlers of the six pharmacology sections (``backend_*_pharmacology.php``, ``backend_Pharmaco*.php``).

Each row is a main heading (picked from a fixed list by its number, or typed) with one note. The add form accepts
only JPG, JPEG, PNG and GIF photos: anything else stops with PHP's message after the row is already saved.
Where PHP's audit log line checked a variable that is never set in that branch, PHP wrote no audit row; so here.
"""
from .common import (NO_IMAGE, back_to_drug, delete_notes, edit_photo, execute, has_image_extension, logs,
                     new_photo, note_text, php_heading, save_handler, update_note)

# the note insert of these files lists its columns in another order than common.NOTE_INSERT (same row)
NOTE_INSERT = ('INSERT INTO notes (heading,notes,link,link_word,photo,photo_tag,ref_tableName,ref_id,context) '
               'VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)')

BASIC_HEADINGS = ['General Details', 'Therapeutic Category', 'Dosage']
DYNAMICS_HEADINGS = ['Mechanism of Action', 'Site Therapeutic Action', 'Onset of Action', 'Dose-Response Relationship',
                     'Physiological Effects', 'Relative Efficiency and Potency', 'Drug Interactions',
                     'Food Interaction', 'Duration of Action', 'Time of Peak Action', 'Frequency of Administration',
                     'Factors Modifying the Drug Action', 'Duration of Use',
                     # decision record 0002, E15.4 (ticket 17); any other number still stores 'Duration of Use'
                     'Preclinical Pharmacological Findings']
KINETICS_HEADINGS = ['Absorption', 'Bio Availability', 'Distribution', 'Plasma Protien Binding', 'Biotransformation',
                     'Effect of First Pass Metabolism', 'Localization/Storage', 'Excertion', 'Drug Clearence']
VIGILANCE_HEADINGS = ['Side Effects', 'Other Adverse Drug Reaction(ADR)', 'Toxicity / Over dose',
                      'Contraindicated in (Diseases or Symptoms)', 'Contraindicated with (Other Medicine)',
                      'Precautions /Warning (in Diseases)', 'Precautions /Warning (with Other Medicines)',
                      'Pregnancy Category', 'Breast Feeding Category']


def _add_note(save, row_id, table, context, folder):
    """The photo and note of an add form. Returns the note id, or None when PHP stopped on a non-image photo."""
    file = save.upload('note_photo')
    if file is not None:
        if not has_image_extension(file):
            save.echo('Sorry, only JPG, JPEG, PNG & GIF files are allowed.')
            return None
        photo = new_photo(file, folder)
    else:
        photo = NO_IMAGE
    p = save.post
    return execute(NOTE_INSERT, 'sssssssis', p('note_heading'), note_text(save), p('note_link'), p('note_link_word'),
                   photo, p('note_photo_tag'), table, row_id, context)


@save_handler
def basic(save):
    """backend_basic_pharmacology.php"""
    p = save.post
    save.echo(save.drug_id)
    table, context, folder = 'drug___basic_pharmacology', 'BASIC PHARMACOLOGY', 'Basic_Pharmacology'
    if save.posted('btn_add_basic_Pharmacology'):
        index = p('main_heading')
        row_id = execute('INSERT INTO drug___basic_pharmacology (main__heading,single_drug_id,index_sort) '
                         'VALUES (?,?,?)', 'sii',
                         php_heading(index, BASIC_HEADINGS, 'Routes Of Administration'), save.drug_id, index)
        logs(save, 'DRUGS', 'BASIC PHARMACOLOGY', 'ADD', table, row_id)
        note_id = _add_note(save, row_id, table, context, folder)
        if note_id is None:
            return None
        logs(save, 'DRUGS', 'BASIC PHARMACOLOGY NOTES', 'ADD', 'notes', note_id)
        return back_to_drug(save, '#basic')
    if save.posted('edit_basic_Pharmacology'):
        edit_id, index = p('edit_id'), p('main_heading')
        execute('UPDATE drug___basic_pharmacology SET main__heading = ?,index_sort=? WHERE id = ?', 'sii',
                php_heading(index, BASIC_HEADINGS, 'Routes Of Administration'), index, edit_id)
        logs(save, 'DRUGS', 'BASIC PHARMACOLOGY ', 'EDIT', table, edit_id)
        update_note(save, edit_photo(save, folder))
        logs(save, 'DRUGS', 'BASIC PHARMACOLOGY NOTES ', 'EDIT', table, edit_id)   # PHP logs the row, not the note
        return back_to_drug(save, '#basic')
    if save.has_get('del_id_exp'):
        row_id = save.get('del_id_exp')
        execute('DELETE FROM drug___basic_pharmacology WHERE id = ?', 'i', row_id)
        logs(save, 'DRUGS', 'BASIC PHARMACOLOGY  ', 'DELETE', table, row_id)
        delete_notes(row_id, table, context)
        logs(save, 'DRUGS', 'BASIC PHARMACOLOGY  NOTES', 'DELETE', 'notes', '')
        return back_to_drug(save, '#basic')


# Decision record 0003, sections 10 and 11 (0003-context/experimental_pharmacology.md, clinical_pharmacology.md): the two
# sections are tables, so a row also saves its columns from the form's exp_* / clin_* fields (NULL when left empty, as
# the Admin's own rows keep them).
EXPERIMENTAL_COLUMNS = ('model', 'preparation', 'dose', 'evidence_level', 'conclusion')
CLINICAL_COLUMNS = ('subject', 'preparation', 'route', 'evidence_base', 'evidence_level', 'grade_basis', 'conclusion')


def _table_columns(save, prefix, columns):
    """The values of the form's ``<prefix>_<column>`` fields, in ``columns`` order; None for an empty one."""
    values = []
    for column in columns:
        value = str(save.post(prefix + '_' + column) or '').strip()
        values.append(value if value != '' else None)
    return values


@save_handler
def clinical(save):
    """backend_clinical_pharmacology.php"""
    p = save.post
    save.echo(save.drug_id)
    table, context, folder = 'drug___clinical_pharmacology', 'CLINICAL PHARMACOLOGY', 'Clinical_Pharmacology'
    if save.posted('btn_add_clinical_Pharmacology'):
        row_id = execute('INSERT INTO drug___clinical_pharmacology (main_heading,single_drug_id,%s) VALUES (?,?,%s)'
                         % (','.join(CLINICAL_COLUMNS), ','.join('?' * len(CLINICAL_COLUMNS))),
                         'si' + 's' * len(CLINICAL_COLUMNS), p('main_heading'), save.drug_id,
                         *_table_columns(save, 'clin', CLINICAL_COLUMNS))
        logs(save, 'DRUGS', 'CLINICAL PHARMACOLOGY', 'ADD', table, row_id)
        note_id = _add_note(save, row_id, table, context, folder)
        if note_id is None:
            return None
        logs(save, 'DRUGS', 'CLINICAL PHARMACOLOGY NOTES', 'ADD', 'notes', note_id)
        return back_to_drug(save, '#clinical')
    if save.posted('edit_clinical_Pharmacology'):
        edit_id = p('edit_id')
        execute('UPDATE drug___clinical_pharmacology SET main_heading = ?,%s WHERE id = ?'
                % ','.join(c + '=?' for c in CLINICAL_COLUMNS), 's' + 's' * len(CLINICAL_COLUMNS) + 'i',
                p('main_heading'), *_table_columns(save, 'clin', CLINICAL_COLUMNS), edit_id)
        logs(save, 'DRUGS', 'CLINICAL PHARMACOLOGY ', 'EDIT', table, edit_id)
        update_note(save, edit_photo(save, folder))
        logs(save, 'DRUGS', 'CLINICAL PHARMACOLOGY NOTES', 'EDIT', 'notes', p('notes_id'))
        return back_to_drug(save, '#clinical')
    if save.has_get('del_id_exp'):
        row_id = save.get('del_id_exp')
        execute('DELETE FROM drug___clinical_pharmacology WHERE id = ?', 'i', row_id)
        logs(save, 'DRUGS', 'CLINICAL PHARMACOLOGY ', 'DELETE', table, row_id)
        delete_notes(row_id, table, context)
        logs(save, 'DRUGS', 'CLINICAL PHARMACOLOGY NOTES', 'DELETE', 'notes', '')
        return back_to_drug(save, '#clinical')


@save_handler
def experimental(save):
    """backend_experimental_pharmacology.php"""
    p = save.post
    table, context, folder = 'drug___experimental_pharmacology', 'EXPERIMENTAL PHARMACOLOGY', 'Experimental_Pharmacology'
    if save.posted('btn_add_Experimental_Pharmacology'):
        row_id = execute('INSERT INTO drug___experimental_pharmacology (main_heading,single_drug_id,%s) VALUES (?,?,%s)'
                         % (','.join(EXPERIMENTAL_COLUMNS), ','.join('?' * len(EXPERIMENTAL_COLUMNS))),
                         'ss' + 's' * len(EXPERIMENTAL_COLUMNS), p('main_heading'), save.drug_id,
                         *_table_columns(save, 'exp', EXPERIMENTAL_COLUMNS))
        logs(save, 'DRUGS', 'EXPERIMENTAL PHARMACOLOGY', 'ADD', table, row_id)
        note_id = _add_note(save, row_id, table, context, folder)
        if note_id is None:
            return None
        logs(save, 'DRUGS', 'EXPERIMENTAL PHARMACOLOGY NOTES', 'ADD', 'notes', note_id)
        return back_to_drug(save, '#exp')
    if save.posted('edit_Experimental_Pharmacology'):
        edit_id = p('edit_id')
        execute('UPDATE drug___experimental_pharmacology SET main_heading = ?,%s WHERE id = ?'
                % ','.join(c + '=?' for c in EXPERIMENTAL_COLUMNS), 's' + 's' * len(EXPERIMENTAL_COLUMNS) + 'i',
                p('main_heading'), *_table_columns(save, 'exp', EXPERIMENTAL_COLUMNS), edit_id)
        # PHP wrote no audit row here (it checked $stmt_main_heading, unset in this branch)
        update_note(save, edit_photo(save, folder))
        logs(save, 'DRUGS', 'EXPERIMENTAL PHARMACOLOGY NOTES', 'EDIT', 'notes', p('notes_id'))
        return back_to_drug(save, '#exp')
    if save.has_get('del_id_exp'):
        row_id = save.get('del_id_exp')
        execute('DELETE FROM drug___experimental_pharmacology WHERE id = ?', 'i', row_id)
        logs(save, 'DRUGS', 'EXPERIMENTAL PHARMACOLOGY ', 'DELETE', table, row_id)
        delete_notes(row_id, table, context)
        logs(save, 'DRUGS', 'EXPERIMENTAL PHARMACOLOGY NOTES', 'DELETE', 'notes', '')
        return back_to_drug(save, '#exp')


# Decision record 0002, E14.6: Site Therapeutic Action (1), Drug Interactions (6) and Food Interaction (7) are tables
# with their own columns, filled from the form's pd_* fields; every other heading stores NULL in them. Severity is one
# of the fixed values (anything else NULL). Keys are the posted heading as PHP's array keys match it.
# E15.4 (ticket 17): Preclinical Pharmacological Findings (13): Phytochemical or preparation, Model, Effect.
DYNAMICS_SAVED_COLUMNS = {'1': ('phytochemical', 'effect'), '6': ('phytochemical', 'mechanism', 'severity'),
                          '7': ('phytochemical', 'mechanism', 'severity'), '13': ('phytochemical', 'model', 'effect')}
DYNAMICS_COLUMNS = ('phytochemical', 'effect', 'mechanism', 'severity', 'model')
SEVERITIES = ('Mild', 'Moderate', 'Severe', 'Not stated')
# decision record 0003, pharmacodynamics P5: the form offers Avoid, Caution, Monitor and Not stated for an interaction;
# an older Mild, Moderate or Severe comes back from the edit form's first option and is kept, so editing another field
# does not blank it (the Admin fixes list asks for a new value)
INTERACTION_SEVERITIES = ('Avoid', 'Caution', 'Monitor', 'Not stated')
DYNAMICS_SEVERITIES = INTERACTION_SEVERITIES + SEVERITIES[:3]


def _dynamics_table_values(save, index):
    """``pd_table_values()`` of backend_Pharmacodynamics.php: the column values, in DYNAMICS_COLUMNS order."""
    own = DYNAMICS_SAVED_COLUMNS.get(index if isinstance(index, str) else '', ())
    values = {c: save.post('pd_' + c) if c in own else None for c in DYNAMICS_COLUMNS}
    if values['severity'] not in DYNAMICS_SEVERITIES:
        values['severity'] = None
    return [values[c] for c in DYNAMICS_COLUMNS]


# The same for Pharmacovigilance (decision record 0002, E14.6, ticket 05): Side Effects (0), Other ADR (1), Contraindicated in / with (3, 4),
# Precautions (5, 6), Pregnancy (7) and Breast Feeding (8), from the form's pv_* fields. Advice is Avoid, Caution,
# Monitor or Not stated (E15.2; anything else NULL). Toxicity (2) and Elderly/Pediatric Use (9) store NULL in them.
_VIGILANCE_ITEM = ('phytochemical', 'severity')
_VIGILANCE_ADVICE = ('phytochemical', 'severity', 'advice')
VIGILANCE_SAVED_COLUMNS = {'0': _VIGILANCE_ITEM, '1': _VIGILANCE_ITEM, '3': _VIGILANCE_ADVICE, '4': _VIGILANCE_ADVICE,
                           '5': _VIGILANCE_ADVICE, '6': _VIGILANCE_ADVICE,
                           '7': ('category', 'trimester', 'advice', 'exposure'),
                           '8': ('category', 'advice', 'exposure')}
VIGILANCE_COLUMNS = ('phytochemical', 'severity', 'advice', 'category', 'trimester', 'exposure')
ADVICE = ('Avoid', 'Caution', 'Monitor', 'Not stated')
# Decision record 0003, 0003-context/pharmacovigilance.md, P4: the pharmacovigilance tables' "Severity or category"
# (pharmacodynamics keeps SEVERITIES); as drugai.export.PV_SEVERITIES
PV_SEVERITIES = ('Mild', 'Mild to moderate', 'Moderate', 'Moderate to severe', 'Severe', 'Contraindicated',
                 'Not recommended', 'Precaution', 'Not stated')


def _vigilance_table_values(save, index):
    """``pv_table_values()`` of backend_Pharmacovigilance.php: the six column values, in VIGILANCE_COLUMNS order."""
    own = VIGILANCE_SAVED_COLUMNS.get(index if isinstance(index, str) else '', ())
    values = {c: save.post('pv_' + c) if c in own else None for c in VIGILANCE_COLUMNS}
    if values['severity'] not in PV_SEVERITIES:
        values['severity'] = None
    if values['advice'] not in ADVICE:
        values['advice'] = None
    return [values[c] for c in VIGILANCE_COLUMNS]


# Decision record 0003, section 13 (ai_research/decisions/0003-context/pharmacokinetics.md, replacing E14.15): the
# whole section is one table, so every heading saves the same two columns from the form's pk_* fields.
KINETICS_COLUMNS = ('subject', 'evidence_level')


def _kinetics_table_values(save, index):
    """The pharmacokinetics column values, in KINETICS_COLUMNS order (every heading has them)."""
    return [save.post('pk_' + c) for c in KINETICS_COLUMNS]


def _pharmaco(save, kind):
    """backend_Pharmacodynamics.php, backend_Pharmacokinetics.php and backend_Pharmacovigilance.php: the same file
    with other headings, table, a sub-heading field (not in Kinetics) and different missing audit rows."""
    p = save.post
    save.echo(save.drug_id)
    k = PHARMACO[kind]
    table, context, folder, section, anchor = k['table'], k['context'], k['folder'], k['section'], k['anchor']
    sub_field = k['sub_heading']
    if save.posted('btn_add_' + kind):
        index = p('main_heading')
        heading = php_heading(index, k['headings'], k['last'])
        if k.get('table_columns') == 'dynamics':
            row_id = execute('INSERT INTO %s (main_heading,single_drug_id,index_sort,sub_heading,phytochemical,effect,'
                             'mechanism,severity,model) VALUES (?,?,?,?,?,?,?,?,?)' % table, 'siissssss', heading,
                             save.drug_id, index, p(sub_field), *_dynamics_table_values(save, index))
        elif k.get('table_columns') == 'vigilance':
            row_id = execute('INSERT INTO %s (main_heading,single_drug_id,index_sort,sub_heading,phytochemical,severity,'
                             'advice,category,trimester,exposure) VALUES (?,?,?,?,?,?,?,?,?,?)' % table, 'siisssssss',
                             heading, save.drug_id, index, p(sub_field), *_vigilance_table_values(save, index))
        elif k.get('table_columns') == 'kinetics':
            row_id = execute('INSERT INTO %s (main_heading,single_drug_id,index_sort,subject,evidence_level) '
                             'VALUES (?,?,?,?,?)' % table, 'siiss', heading, save.drug_id, index,
                             *_kinetics_table_values(save, index))
        elif sub_field:
            row_id = execute('INSERT INTO %s (main_heading,single_drug_id,index_sort,sub_heading) VALUES (?,?,?,?)'
                             % table, 'siis', heading, save.drug_id, index, p(sub_field))
        else:
            row_id = execute('INSERT INTO %s (main_heading,single_drug_id,index_sort) VALUES (?,?,?)' % table, 'sii',
                             heading, save.drug_id, index)
        logs(save, 'DRUGS', section, 'ADD', table, row_id)
        note_id = _add_note(save, row_id, table, context, folder)
        if note_id is None:
            return None
        logs(save, 'DRUGS', section + ' NOTES', 'ADD', 'notes', note_id)
        return back_to_drug(save, anchor)
    if save.posted('edit_' + kind):
        edit_id, index = p('edit_id'), p('main_heading')
        heading = php_heading(index, k['headings'], k['last'])
        if k.get('table_columns') == 'dynamics':
            execute('UPDATE %s SET main_heading = ?,index_sort=? , sub_heading=?, phytochemical=?, effect=?, '
                    'mechanism=?, severity=?, model=? WHERE id = ?' % table, 'sissssssi',
                    heading, index, p(sub_field), *_dynamics_table_values(save, index), edit_id)
        elif k.get('table_columns') == 'vigilance':
            execute('UPDATE %s SET main_heading = ?,index_sort=?,sub_heading=?, phytochemical=?, severity=?, advice=?, '
                    'category=?, trimester=?, exposure=? WHERE id = ?' % table, 'sisssssssi',
                    heading, index, p(sub_field), *_vigilance_table_values(save, index), edit_id)
        elif k.get('table_columns') == 'kinetics':
            execute('UPDATE %s SET main_heading = ?,index_sort=?, subject=?, evidence_level=? WHERE id = ?' % table,
                    'sissi', heading, index, *_kinetics_table_values(save, index), edit_id)
        elif sub_field:
            execute('UPDATE %s SET main_heading = ?,index_sort=? , sub_heading=? WHERE id = ?' % table, 'sisi',
                    heading, index, p(sub_field), edit_id)
        else:
            execute('UPDATE %s SET main_heading = ?,index_sort=? WHERE id = ?' % table, 'sii', heading, index, edit_id)
        if k['edit_row_log']:
            logs(save, 'DRUGS', section, 'EDIT', table, edit_id)
        update_note(save, edit_photo(save, folder))
        if k['edit_note_log']:
            logs(save, 'DRUGS', section + ' NOTES', 'EDIT', 'notes', p('notes_id'))
        return back_to_drug(save, anchor)
    if save.has_get('del_id_exp'):
        row_id = save.get('del_id_exp')
        save.echo(row_id)
        execute('DELETE FROM %s WHERE id = ?' % table, 'i', row_id)
        if k['delete_row_log']:
            logs(save, 'DRUGS', section, 'DELETE', table, row_id)
        delete_notes(row_id, table, context)
        logs(save, 'DRUGS', section + ' NOTES', 'DELETE', 'notes', '')
        return back_to_drug(save, anchor)


# The three files differ only in these. "*_log": False where PHP checked $stmt_EXPE_notes, which is set only by
# the add branch, so PHP wrote no audit row there.
PHARMACO = {
    'Pharmacodynamics': dict(table='drug___pharmacodynamics', context='PHARMACODYNAMICS', folder='Pharmacodynamics',
                             section='PHARMACO DYNAMICS', anchor='#dynamics', headings=DYNAMICS_HEADINGS,
                             last='Duration of Use', sub_heading='Sub_heading_experimental_prm',
                             edit_row_log=False, edit_note_log=False, delete_row_log=False, table_columns='dynamics'),
    'Pharmacokinetics': dict(table='drug___pharmacokinetics', context='PHARMACOKINETICS', folder='Pharmacokinetics',
                             section='PHARMACO KINETICS', anchor='#kinetics', headings=KINETICS_HEADINGS,
                             last='Plasma Half Life(t 1/2)', sub_heading=None,
                             edit_row_log=True, edit_note_log=True, delete_row_log=True, table_columns='kinetics'),
    'Pharmacovigilance': dict(table='drug___pharmacovigilance', context='PHARMACOVIGILANCE',
                              folder='Pharmacovigilance', section='PHARMACO VIGILANCE', anchor='#vigilance',
                              headings=VIGILANCE_HEADINGS, last='Elderly/Pediatric Use',
                              sub_heading='Sub_heading_pharmacov',
                              edit_row_log=False, edit_note_log=True, delete_row_log=True, table_columns='vigilance'),
}


@save_handler
def pharmacodynamics(save):
    return _pharmaco(save, 'Pharmacodynamics')


@save_handler
def pharmacokinetics(save):
    return _pharmaco(save, 'Pharmacokinetics')


@save_handler
def pharmacovigilance(save):
    return _pharmaco(save, 'Pharmacovigilance')
