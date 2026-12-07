"""Save handlers of a Drug's General details (``backend_addGenereal_drugs.php``) and of the description pop-up
(``notes_modal.php``), which adds or edits a note of the General, Parts Used or Medical Uses section."""
import re

from legacy.php import php_ne, php_str

from .common import (NOTE_INSERT, NOTE_UPDATE, back_to_drug, delete_image, edit_photo, execute, logs, new_photo,
                     note_text, save_handler, select)

NUMBER = re.compile(r'^\s*[+-]?(\d+(\.\d*)?|\.\d+)([eE][+-]?\d+)?\s*$')


@save_handler
def general(save):
    """backend_addGenereal_drugs.php: add or edit a Drug, add or delete its other names, delete a note, delete the
    Drug. A new Drug is saved only with an icon image (PHP's add form needs one)."""
    p = save.post
    if save.posted('btn_add_general'):
        icon = save.upload('icon_image')
        if icon is not None:
            photo = new_photo(icon, 'General')
            drug_id = execute('INSERT INTO drug___single_drug (drug_Name,icon_Image,origin,family_Name,image_tag) '
                              'VALUES (?, ?, ?, ?, ?)', 'sssss',
                              p('drug_title'), photo, p('drug_origin'), p('drug_family'), p('icon_image_tag'))
            if drug_id:
                save.set_session('drug_id', drug_id)
                logs(save, 'DRUGS', 'GENERAL DETAILES', 'ADD', 'drug___single_drug', drug_id)
                return back_to_drug(save, '#general', drug_id)
        # PHP goes on to the checks below when nothing was saved
    if save.has_get('del_id'):
        execute('DELETE FROM drug___single_drug_names WHERE id = ?', 'i', save.get('del_id'))
        logs(save, 'DRUGS', 'GENERAL NAMES', 'DELETE', 'drug___single_drug_names', save.get('del_id'))
        return back_to_drug(save, '#general')
    if save.posted('general_common_names'):
        name_id = execute('INSERT INTO drug___single_drug_names (name, language,drug_id) VALUES (?, ?, ?)', 'sii',
                          p('drug_generals_name'), p('languague_id'), save.drug_id)
        logs(save, 'DRUGS', 'GENERAL NAMES', 'ADD', 'drug___single_drug_names', name_id)
        return back_to_drug(save, '#general')
    if save.has_get('del_id_notes_genDrugs'):
        note_id = save.get('del_id_notes_genDrugs')
        # PHP pasted the id into "SELECT photo FROM notes WHERE id=<id>": anything but a number was an SQL error
        found = select('SELECT photo FROM notes WHERE id=?', 's', note_id) if NUMBER.match(note_id) else []
        if found:
            delete_image(found[0]['photo'])
        execute('DELETE FROM notes WHERE id = ?', 'i', note_id)
        logs(save, 'DRUGS', 'GENERAL NOTES', 'DELETE', 'notes', note_id)
        return back_to_drug(save, '#general')
    if save.posted('btn_edit_general'):
        photo = edit_photo(save, 'General', field='icon_image', old='old_image_icon_name', new='new_image_icon_name')
        drug_id = p('single_drug_id')
        execute('UPDATE drug___single_drug SET drug_Name = ?,origin = ?,family_Name = ?,icon_Image = ?, image_tag=? '
                'WHERE id = ?', 'sssssi',
                p('drug_title'), p('drug_origin'), p('drug_family'), photo, p('icon_image_tag'), drug_id)
        logs(save, 'DRUGS', 'GENERAL DETAILES', 'EDIT', 'drug___single_drug', drug_id)
        return back_to_drug(save, '#general', drug_id)
    if save.has_get('del_id_genDrugs'):
        drug_id = save.get('del_id_genDrugs')
        execute('DELETE FROM drug___single_drug WHERE id = ?', 'i', drug_id)
        logs(save, 'DRUGS', 'GENERAL DETAILES', 'DELETE', 'drug___single_drug', drug_id)
        return save.redirect('../front_end/')


SECTION_ANCHORS = {'drug___single_drug': '#general', 'drug___part_used': '#parts', 'drug___medical_uses': '#medical',
                   'drug___natural_content': '#natural'}   # the Natural contents general note (0002, E14.2)


def _anchor(ref_table):
    for table, anchor in SECTION_ANCHORS.items():
        if not php_ne(ref_table, table):
            return anchor
    return ''


@save_handler
def notes_modal(save):
    """notes_modal.php: the "Add Description" and edit-description pop-ups. PHP checked no login here; Django
    requires an admin like every Admin page (decision Q18)."""
    p = save.post
    if save.posted('Add_note_detailes_generalDrug'):
        icon = save.upload('note_photo')
        photo = new_photo(icon, 'General') if icon is not None else ''
        context = p('context')
        note_id = execute(NOTE_INSERT, 'sssssisss', p('note_heading'), note_text(save), p('note_link'),
                          p('note_link_word'), p('note_photo_tag'), p('ref_id'), p('ref_table_name'), context, photo)
        logs(save, 'DRUGS', php_str(context) + ' DESCRIPTION', 'ADD', 'notes', note_id)
        return back_to_drug(save, _anchor(p('ref_table_name')))
    if save.posted('edit_note_detailes_generalDrug'):
        photo = edit_photo(save, 'General', field='note_photo')
        note_id = p('note_id')
        execute(NOTE_UPDATE, 'ssssssi', p('note_heading'), note_text(save), p('note_link'), p('note_link_word'),
                photo, p('note_photo_tag'), note_id)
        logs(save, 'DRUGS', php_str(p('context')) + ' DESCRIPTION', 'EDIT', 'notes', note_id)
        return back_to_drug(save, _anchor(p('ref_table_name')))
