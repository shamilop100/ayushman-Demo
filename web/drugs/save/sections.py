"""Save handlers of the Drug sections that are tables with one note per row, one function per PHP file in
``admin/Admin/Drugs/back_end``. Each handles the add form, the edit form and the delete link, in PHP's order.

Where PHP's audit log line checked a variable that is never set in that branch, PHP wrote no audit row; the port
keeps that (marked "PHP wrote no audit row here"), because the comparison tests require the same rows.
"""
from legacy.php import php_eq, php_str

from .common import (add_photo, back_to_drug, delete_notes, edit_photo, execute, find_or_add_part,
                     has_image_extension, insert_note, is_real_image, logs, save_handler, update_note)


def _delete_row_and_notes(save, table, context, module_section, notes_section, row_id, anchor, notes_log=True):
    """The common delete link: delete the row, then its notes, with an audit row for each."""
    execute('DELETE FROM %s WHERE id = ?' % table, 'i', row_id)
    logs(save, 'DRUGS', module_section, 'DELETE', table, row_id)
    delete_notes(row_id, table, context)
    if notes_log:
        logs(save, 'DRUGS', notes_section, 'DELETE', 'notes', '')
    return back_to_drug(save, anchor)


@save_handler
def legal_status(save):
    """backend_legal_status.php. Decision record 0003, section 20: also the Classification Name (NULL when left empty)."""
    p = save.post
    classification_name = php_str(p('legal_status_classification_name')).strip() or None
    if save.posted('btn_Add_legal_status'):
        row_id = execute('INSERT INTO drug___legal_status (single_drug_id,legal_status,refrence,parts_used,'
                         'classification_name) VALUES (?, ?,?, ?, ?)', 'issss',
                         save.drug_id, p('legal_status_name'), p('legal_status_refrence'), p('legal_status_part_used'),
                         classification_name)
        logs(save, 'DRUGS', 'LEGAL STATUS', 'ADD', 'drug___legal_status', row_id)
        note_id = insert_note(save, row_id, 'drug___legal_status', 'LEGAL STATUS', add_photo(save, 'Legal_Status'))
        logs(save, 'DRUGS', 'LEGAL STATUS NOTES', 'ADD', 'notes', note_id)
        return back_to_drug(save, '#schedule')
    if save.posted('edit_legal_status'):
        photo = edit_photo(save, 'Legal_Status')
        execute('UPDATE drug___legal_status SET legal_status = ?,refrence = ?,parts_used = ?,classification_name = ? '
                'WHERE id = ?', 'ssssi',
                p('legal_status_name'), p('legal_status_refrence'), p('legal_status_part_used'), classification_name,
                p('legal_status_id'))
        logs(save, 'DRUGS', 'LEGAL STATUS', 'EDIT', 'drug___legal_status', p('legal_status_id'))
        update_note(save, photo)
        logs(save, 'DRUGS', 'LEGAL STATUS NOTES', 'EDIT', 'notes', p('notes_id'))
        return back_to_drug(save, '#schedule')
    if save.has_get('del_id'):
        return _delete_row_and_notes(save, 'drug___legal_status', 'LEGAL STATUS', 'LEGAL STATUS',
                                     'LEGAL STATUS NOTES', save.get('del_id'), '#schedule')


@save_handler
def food_form_used(save):
    """backend_food_form_used.php"""
    p = save.post
    if save.posted('btn_Add_food_form_used'):
        row_id = execute('INSERT INTO drug___food_form_used (single_drug_id,food_form_used,name_of_product,parts_used,'
                         'company_name) VALUES (?, ?,?, ?, ?)', 'issss',
                         save.drug_id, p('food_form_used_name'), p('food_form_used_name_of_product'),
                         p('food_form_used_part_used'), p('food_form_used_company_name'))
        logs(save, 'DRUGS', 'FOOD FORM USED', 'ADD', 'drug___food_form_used', row_id)
        note_id = insert_note(save, row_id, 'drug___food_form_used', 'FOOD FORM USED',
                              add_photo(save, 'Food_Form_Used'))
        logs(save, 'DRUGS', 'FOOD FORM USED NOTES', 'ADD', 'notes', note_id)
        return back_to_drug(save, '#food')
    if save.posted('edit_food_form_used'):
        photo = edit_photo(save, 'Food_Form_Used')
        execute('UPDATE drug___food_form_used SET food_form_used = ?,name_of_product = ?,parts_used = ?,'
                'company_name = ? WHERE id = ?', 'ssssi',
                p('food_form_used_name'), p('food_form_used_name_of_product'), p('food_form_used_part_used'),
                p('food_form_used_company_name'), p('food_form_id'))
        logs(save, 'DRUGS', 'FOOD FORM USED ', 'EDIT', 'drug___food_form_used', p('food_form_id'))
        update_note(save, photo)
        logs(save, 'DRUGS', 'FOOD FORM USED NOTES ', 'EDIT', 'notes', p('notes_id'))
        return back_to_drug(save, '#food')
    if save.has_get('del_id'):
        return _delete_row_and_notes(save, 'drug___food_form_used', 'FOOD FORM USED', 'FOOD FORM USED  ',
                                     'FOOD FORM USED  NOTES', save.get('del_id'), '#food')


# Decision record 0002, E15.6 (ticket 19): a formulation's classification and, apart from it, its relationship to the
# Drug. Only these values are stored (anything else NULL: not set); the classification source only for Main or Minor.
FORMULATION_CLASSIFICATIONS = ('Main', 'Unclassified', 'Minor')
FORMULATION_UNCLASSIFIED = 'Unclassified'
FORMULATION_RELATIONSHIPS = ('Named after the Drug', 'Contains it as an ingredient')
NO_CLASSIFICATION_SOURCE = ('%s needs the source that states it (decision record 0002, E15.6): enter the '
                            'classification source, or choose Unclassified. Nothing was saved.')


def stated_classification(classification, source):
    """E15.6: a formulation's classification as it may stand: Main or Minor only with a stated source (the stored
    "Label (url)" text), otherwise Unclassified."""
    if classification in FORMULATION_CLASSIFICATIONS and php_str(source).strip() != '':
        return classification
    return FORMULATION_UNCLASSIFIED


def _formulation_classification(save):
    """(classification, classification_source, relationship) from the Admin form."""
    classification = save.post('important_formulation_classification')
    classification = classification if classification in FORMULATION_CLASSIFICATIONS else None
    source = (save.post('important_formulation_classification_source') or '').strip()
    relationship = save.post('important_formulation_relationship')
    stated = stated_classification(classification, source) != FORMULATION_UNCLASSIFIED
    return (classification, source if stated else None,
            relationship if relationship in FORMULATION_RELATIONSHIPS else None)


def _classification_refused(save):
    """E15.6: the message refusing a Main or Minor posted without the source that states it, or None."""
    classification = save.post('important_formulation_classification')
    source = save.post('important_formulation_classification_source')
    stated = stated_classification(classification, source)
    if classification in FORMULATION_CLASSIFICATIONS and stated != classification:
        return NO_CLASSIFICATION_SOURCE % classification
    return None


@save_handler
def important_formulations(save):
    """backen_important_formulations.php; a Main or Minor without its source is refused, nothing saved (E15.6)."""
    p = save.post
    refused = _classification_refused(save)
    if refused:   # only the add and edit forms send a classification
        save.echo(refused)
        return None
    if save.posted('btn_Add_important_formulations'):
        row_id = execute('INSERT INTO drug___important_formulations (single_drug_id,formulation,parts_used,'
                         'system_of_medicine,dosage_form_under,dosage_form_som,refrence,classification,'
                         'classification_source,relationship) VALUES (?, ?,?, ?, ?, ? ,?, ?, ?, ?)',
                         'isssssssss', save.drug_id, p('important_formulation_name'),
                         p('important_formulation_part_used'), p('important_formulation_sy_medicine'),
                         p('important_formulation_do_form_under'), p('important_formulation_do_form_SOM'),
                         p('important_formulation_referenece'), *_formulation_classification(save))
        logs(save, 'DRUGS', 'IMPORTANT FORMULATIONS', 'ADD', 'drug___important_formulations', row_id)
        note_id = insert_note(save, row_id, 'drug___important_formulations', 'IMPORTANT FORMULATION',
                              add_photo(save, 'Important_Formulations'))
        logs(save, 'DRUGS', 'IMPORTANT FORMULATIONS NOTES', 'ADD', 'notes', note_id)
        return back_to_drug(save, '#important')
    if save.posted('edit_important_formulations'):
        photo = edit_photo(save, 'Important_Formulations')
        execute('UPDATE drug___important_formulations SET formulation = ?,parts_used = ?,system_of_medicine = ?,'
                'dosage_form_under = ?,dosage_form_som=?,refrence=?,classification=?,classification_source=?,'
                'relationship=? WHERE id = ?', 'sssssssssi',
                p('important_formulation_name'), p('important_formulation_part_used'),
                p('important_formulation_sy_medicine'), p('important_formulation_do_form_under'),
                p('important_formulation_do_form_SOM'), p('important_formulation_referenece'),
                *_formulation_classification(save), p('important_formulations_id'))
        logs(save, 'DRUGS', 'IMPORTANT FORMULATIONS ', 'EDIT', 'drug___important_formulations',
             p('important_formulations_id'))
        update_note(save, photo)
        logs(save, 'DRUGS', 'IMPORTANT FORMULATIONS NOTES', 'EDIT', 'notes', p('notes_id'))
        return back_to_drug(save, '#important')
    if save.has_get('del_id'):
        return _delete_row_and_notes(save, 'drug___important_formulations', 'IMPORTANT FORMULATION',
                                     'IMPORTANT FORMULATIONS ', 'IMPORTANT FORMULATIONS NOTES', save.get('del_id'),
                                     '#important')


@save_handler
def dosage_form(save):
    """backend_dosage_form.php"""
    p = save.post
    if save.posted('btn_Add_dosage_form'):
        row_id = execute('INSERT INTO drug___dosage_form (`single_drug_id`, `part_used`, `brand_name`, '
                         '`content_specification`, `company`, `dosage_form`, `form_used_inside`, `roa`, `dosage`, '
                         '`uses`) VALUES (?, ?,?, ?, ?, ?, ?, ?, ?,?)', 'isssssssss',
                         save.drug_id, p('dosage_form_part'), p('dosage_form_brand_name'), p('dosage_form_csp'),
                         p('dosage_form_ccompany'), p('dosage_form_dform'), p('dosage_form_fuinside'),
                         p('dosage_form_roa'), p('dosage_form_dosage'), p('dosage_form_usage'))
        logs(save, 'DRUGS', 'DOSAGE FORM', 'ADD', 'drug___dosage_form', row_id)
        note_id = insert_note(save, row_id, 'drug___dosage_form', 'DOSAGE FORM', add_photo(save, 'Dosage_Forms'))
        logs(save, 'DRUGS', 'DOSAGE FORM NOTES', 'ADD', 'notes', note_id)
        return back_to_drug(save, '#dosage')
    if save.posted('edit_dosage_form'):
        photo = edit_photo(save, 'Dosage_Forms')
        row_id = p('drug___dosage_id')
        # PHP's statement sets "dosage" twice (same value)
        execute('UPDATE drug___dosage_form SET part_used=?,brand_name=?,content_specification=?,company=?,'
                'dosage_form=?,form_used_inside=?,roa=?,dosage=?,uses=?,dosage=? WHERE id = ?', 'ssssssssssi',
                p('dosage_form_part'), p('dosage_form_brand_name'), p('dosage_form_csp'), p('dosage_form_ccompany'),
                p('dosage_form_dform'), p('dosage_form_fuinside'), p('dosage_form_roa'), p('dosage_form_dosage'),
                p('dosage_form_usage'), p('dosage_form_dosage'), row_id)
        logs(save, 'DRUGS', 'DOSAGE FORM ', 'EDIT', 'drug___dosage_form', row_id)
        update_note(save, photo)
        logs(save, 'DRUGS', 'DOSAGE FORM NOTES', 'EDIT', 'notes', row_id)   # PHP logs the row id, not the note id
        return back_to_drug(save, '#dosage')
    if save.has_get('del_id'):
        return _delete_row_and_notes(save, 'drug___dosage_form', 'DOSAGE FORM', 'DOSAGE FORM ', 'DOSAGE FORM NOTES',
                                     save.get('del_id'), '#dosage')


LAB_TEST_ORDER = ['Physical Test', 'Chemical Test', 'Heavy Metal Test', 'Microscopic Test', 'Bacteriological Test',
                  'Test for Pesticides', 'Chromatographic Fingerprinting Test']
# Decision record 0003, Lab values: the five Headings, index_sort 8 to 12 (as tools/ai/drugai/export.py LAB_HEADINGS)
LAB_HEADINGS = ['Identity and authentication', 'Physical constants', 'Chemical and phytochemical profiling',
                'Chromatographic and spectroscopic fingerprinting', 'Contaminants and safety']


def _lab_index(test_type):
    """``index_sort`` of a lab test type: its place in LAB_TEST_ORDER, a Heading's 8 to 12, 7 for any other."""
    for index, name in enumerate(LAB_TEST_ORDER):
        if php_eq(test_type, name):
            return index
    for index, name in enumerate(LAB_HEADINGS):
        if php_eq(test_type, name):
            return 8 + index
    return 7


def _lab_new_columns(save):
    """Decision record 0003, Lab values: (sub_heading, phytochemical) from the Admin form, NULL when left empty."""
    values = []
    for field in ('lab_values_sub_heading', 'lab_values_phytochemical'):
        value = php_str(save.post(field)).strip()
        values.append(value if value != '' else None)
    return values


@save_handler
def lab_values(save):
    """backend_lab_values.php"""
    p = save.post
    if save.posted('btn_Add_lab_values'):
        row_id = execute('INSERT INTO drug___lab_values (single_drug_id,type,part_used,test_for,test_name,'
                         'refrence_value,index_sort,sub_heading,phytochemical) VALUES (?, ?,?, ?, ?, ?, ?, ?, ? )',
                         'isssssiss',
                         save.drug_id, p('lab_values_type'), p('lab_values_part_used'), p('lab_values_test_for'),
                         p('lab_values_test_name'), p('lab_values_Reference_Value'), _lab_index(p('lab_values_type')),
                         *_lab_new_columns(save))
        logs(save, 'DRUGS', 'LAB VALUES', 'ADD', 'drug___lab_values', row_id)
        note_id = insert_note(save, row_id, 'drug___lab_values', 'LAB VALUES', add_photo(save, 'Lab_Values'))
        logs(save, 'DRUGS', 'LAB VALUES NOTES', 'ADD', 'notes', note_id)
        return back_to_drug(save, '#heavy')
    if save.posted('edit_lab_values'):
        photo = edit_photo(save, 'Lab_Values')
        execute('UPDATE drug___lab_values SET type = ?,part_used = ?,test_for = ?,test_name = ?,refrence_value=?,'
                'index_sort=?,sub_heading=?,phytochemical=? WHERE id = ?', 'sssssissi',
                p('lab_values_type'), p('lab_values_part_used'), p('lab_values_test_for'), p('lab_values_test_name'),
                p('lab_values_Reference_Value'), _lab_index(p('lab_values_type')), *_lab_new_columns(save),
                p('lab_values_id'))
        logs(save, 'DRUGS', 'LAB VALUES ', 'EDIT', 'drug___lab_values', p('lab_values_id'))
        update_note(save, photo)
        logs(save, 'DRUGS', 'LAB VALUES NOTES', 'EDIT', 'notes', p('notes_id'))
        return back_to_drug(save, '#heavy')
    if save.has_get('del_id'):
        return _delete_row_and_notes(save, 'drug___lab_values', 'LAB VALUES', 'LAB VALUES', 'LAB VALUES NOTES',
                                     save.get('del_id'), '#heavy')


@save_handler
def natural_content(save):
    """backend_natural_content.php (photos must be real images here: natural_content_upload_is_image)."""
    p = save.post
    if save.posted('btn_natural_content_strength'):
        execute('UPDATE drug___single_drug SET strength = ? WHERE id = ?', 'si',
                p('natural_content_strength'), save.drug_id)
        logs(save, 'DRUGS', 'NATURAL CONTENT STRENGTH', 'EDIT', 'drug___single_drug', save.drug_id)
        return back_to_drug(save, '#natural')
    if save.posted('btn_natural_content_detailes'):
        row_id = execute('INSERT INTO drug___natural_content (type,category,sub_category,phyto_chemical,parts_used,'
                         'range_of_value,single_drug_id) VALUES (?, ?,?, ?, ?, ?, ?)', 'isssssi',
                         p('type_naturalContent'), p('category_naturalContent'), p('sub_category_naturalContent'),
                         p('PhytoChemical_naturalContent'), p('parts_used_naturalContent'),
                         p('range_of_naturalContent'), save.drug_id)
        logs(save, 'DRUGS', 'NATURAL CONTENT', 'ADD', 'drug___natural_content', row_id)
        note_id = insert_note(save, row_id, 'drug___natural_content', 'NATURAL CONTENT',
                              add_photo(save, 'Natural_contents', accept=is_real_image))
        logs(save, 'DRUGS', 'NATURAL CONTENT NOTES', 'ADD', 'notes', note_id)
        return back_to_drug(save, '#natural')
    if save.posted('edit_note_detailes_natural_content'):
        photo = edit_photo(save, 'Natural_contents', accept=is_real_image)
        execute('UPDATE drug___natural_content SET type = ?,category = ?,sub_category = ?,phyto_chemical = ?,'
                'parts_used = ?,range_of_value = ? WHERE id = ?', 'isssssi',
                p('type_naturalContent'), p('category_naturalContent'), p('sub_category_naturalContent'),
                p('PhytoChemical_naturalContent'), p('parts_used_naturalContent'), p('range_of_naturalContent'),
                p('natural_content_id'))
        # PHP wrote no audit row here (it checked $stmt_notes_general, unset in this branch)
        update_note(save, photo)
        logs(save, 'DRUGS', 'NATURAL CONTENT NOTES', 'EDIT', 'notes', p('notes_id'))
        return back_to_drug(save, '#natural')
    if save.has_get('del_id'):
        return _delete_row_and_notes(save, 'drug___natural_content', 'NATURAL CONTENT', 'NATURAL CONTENT',
                                     'NATURAL CONTENT NOTES', save.get('del_id'), '#natural')


@save_handler
def parts_used(save):
    """backend_parts_used.php"""
    p = save.post
    if save.posted('add_parts_used'):
        part_id, _added = find_or_add_part(save, p('parts_used'))
        # PHP wrote no audit row for a new part here (it checked $stmt_update_strenth_nc, never set in this file)
        row_id = execute('INSERT INTO drug___part_used (single_drug_id,part_used_id,name_of_partUsed,'
                         'property_partUsed) VALUES (?, ?,?, ?)', 'iiss',
                         save.drug_id, part_id, p('name_parts_used'), p('property_partsUsed'))
        logs(save, 'DRUGS', 'PART USED', 'ADD', 'drug___part_used', row_id)
        file = save.upload('note_photo')
        if file is not None and not has_image_extension(file):
            save.echo('Sorry, only JPG, JPEG, PNG & GIF files are allowed.')
            return None
        note_id = insert_note(save, row_id, 'drug___part_used', 'PARTS USED NOTES', add_photo(save, 'Parts_used'))
        logs(save, 'DRUGS', 'PART USED NOTES', 'ADD', 'notes', note_id)
        return back_to_drug(save, '#parts')
    if save.posted('edit_note_detailes_partUsed'):
        photo = edit_photo(save, 'Parts_used')
        part_id, _added = find_or_add_part(save, p('parts_used'))
        # PHP wrote no audit row for a new part here (it checked $stmt_parts_used_notes, unset in this branch)
        execute('UPDATE drug___part_used SET name_of_partUsed = ?,property_partUsed = ?,part_used_id = ? '
                'WHERE id = ?', 'ssii', p('name_parts_used'), p('property_partsUsed'), part_id, p('part_used_id'))
        logs(save, 'DRUGS', 'PART USED', 'EDIT', 'drug___part_used', p('part_used_id'))
        update_note(save, photo)
        logs(save, 'DRUGS', 'PART USED NOTES', 'EDIT', 'notes', p('notes_id'))
        return back_to_drug(save, '#parts')
    if save.has_get('del_id_parts'):
        return _delete_row_and_notes(save, 'drug___part_used', 'PARTS USED NOTES', 'PART USED', 'PART USED NOTES',
                                     save.get('del_id_parts'), '#parts')
    if save.has_get('del_id_parts_add'):
        delete_notes(save.get('del_id_parts_add'), 'drug___part_used', 'PARTS USED NOTES ADDITIONAL')
        logs(save, 'DRUGS', 'PART USED NOTES MORE', 'DELETE', 'notes', '')
        return back_to_drug(save, '#parts')


@save_handler
def adulterants(save):
    """backend_adulterants.php (decision record 0003, section 7): the Adulterants table under Parts Used, one row and one
    note per adulterant, written like legal_status."""
    p = save.post
    if save.posted('add_adulterant'):
        row_id = execute('INSERT INTO drug___adulterants (single_drug_id,adulterant_name,scientific_name,common_name,'
                         'part_used,adulterant_description) VALUES (?, ?, ?, ?, ?, ?)', 'isssss',
                         save.drug_id, p('adulterant_name'), p('adulterant_scientific_name'), p('adulterant_common_name'),
                         p('adulterant_part_used'), p('adulterant_description'))
        logs(save, 'DRUGS', 'ADULTERANTS', 'ADD', 'drug___adulterants', row_id)
        note_id = insert_note(save, row_id, 'drug___adulterants', 'ADULTERANTS', add_photo(save, 'Parts_used'))
        logs(save, 'DRUGS', 'ADULTERANTS NOTES', 'ADD', 'notes', note_id)
        return back_to_drug(save, '#adulterants')
    if save.posted('edit_adulterant'):
        photo = edit_photo(save, 'Parts_used')
        execute('UPDATE drug___adulterants SET adulterant_name = ?,scientific_name = ?,common_name = ?,part_used = ?,'
                'adulterant_description = ? WHERE id = ?', 'sssssi',
                p('adulterant_name'), p('adulterant_scientific_name'), p('adulterant_common_name'),
                p('adulterant_part_used'), p('adulterant_description'), p('adulterant_id'))
        logs(save, 'DRUGS', 'ADULTERANTS', 'EDIT', 'drug___adulterants', p('adulterant_id'))
        update_note(save, photo)
        logs(save, 'DRUGS', 'ADULTERANTS NOTES', 'EDIT', 'notes', p('notes_id'))
        return back_to_drug(save, '#adulterants')
    if save.has_get('del_id_adulterant'):
        return _delete_row_and_notes(save, 'drug___adulterants', 'ADULTERANTS', 'ADULTERANTS', 'ADULTERANTS NOTES',
                                     save.get('del_id_adulterant'), '#adulterants')


def _efficiency_sets(save, row_id, action):
    """The efficiency sets ticked on the Medical Uses form, one ``efficency_set_map`` row each."""
    chosen = save.post_list('eff_set_select')
    if chosen:
        save.echo(len(chosen))
    for efficiency_id in chosen:
        map_id = execute('INSERT INTO efficency_set_map (ref_id, efficency_id,ref_tableName,context) '
                         'VALUES (?, ?, ?, ?)', 'iiss', row_id, efficiency_id, 'drug___medical_uses', 'MEDICAL USERS')
        logs(save, 'DRUGS', 'MEDICAL USES EFFICENCY SET', action, 'efficency_set_map', map_id)


def _evidence_level(save):
    """The Medical Uses form's Evidence Level (decision record 0003, Medical uses), trimmed; None when empty."""
    value = (save.post('evidence_level_medical_users') or '').strip()
    return value or None


@save_handler
def medical_uses(save):
    """backend_medical_users.php"""
    p = save.post
    if save.posted('add_medical_users'):
        part_id, added = find_or_add_part(save, p('parts_used_medical_users'))
        if added:
            logs(save, 'DRUGS', 'MEDICAL USES PART USED', 'ADD', 'drug___part', part_id)
        # decision record 0003, Medical uses (M6): the Evidence Level, NULL when left empty
        row_id = execute('INSERT INTO drug___medical_uses (single_drug_id, medical_use_Type,type,diseases,'
                         'disease_condition,part_used_id,ROA,dosage_form,dosage,referene,evidence_level) '
                         'VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)', 'iiississsss',
                         save.drug_id, p('type_medical_users'), p('type2_medical_users'), p('disease_medical_users'),
                         p('diseaseCondition_medical_users'), part_id, p('roa_medical_users'),
                         p('dosage_form_medical_users'), p('dosage_medical_users'), p('Reference_medical_users'),
                         _evidence_level(save))
        logs(save, 'DRUGS', 'MEDICAL USES', 'ADD', 'drug___medical_uses', row_id)
        _efficiency_sets(save, row_id, 'ADD')
        note_id = insert_note(save, row_id, 'drug___medical_uses', 'MEDICAL USERS', add_photo(save, 'Medical_Uses'))
        logs(save, 'DRUGS', 'MEDICAL USES NOTES', 'ADD', 'notes', note_id)
        return back_to_drug(save, '#medical')
    if save.posted('edit_medical_uses'):
        row_id = p('medical_users_content_id')
        part_id, added = find_or_add_part(save, p('parts_used_medical_users'))
        if added:
            logs(save, 'DRUGS', 'MEDICAL USES PART USED', 'EDIT', 'drug___part', part_id)
        execute('UPDATE drug___medical_uses SET medical_use_Type = ?,type = ?,diseases = ?,disease_condition = ?,'
                'part_used_id = ?,ROA = ?,dosage_form=?,dosage=?,referene=?,evidence_level=? WHERE id = ?', 'iississsssi',
                p('type_medical_users'), p('type2_medical_users'), p('disease_medical_users'),
                p('diseaseCondition_medical_users'), part_id, p('roa_medical_users'), p('dosage_form_medical_users'),
                p('dosage_medical_users'), p('Reference_medical_users'), _evidence_level(save), row_id)
        if added:   # PHP checked $stmt_insert_part, set only when a new part was added
            logs(save, 'DRUGS', 'MEDICAL USES', 'EDIT', 'drug___medical_uses', row_id)
        execute("DELETE FROM efficency_set_map WHERE ref_id=? AND ref_tableName='drug___medical_uses' "
                "AND context='MEDICAL USERS'", 'i', row_id)
        _efficiency_sets(save, row_id, 'EDIT')
        update_note(save, edit_photo(save, 'Medical_Uses'))
        logs(save, 'DRUGS', 'MEDICAL USES NOTES', 'EDIT', 'notes', p('notes_id'))
        return back_to_drug(save, '#medical')
    if save.has_get('del_id'):
        row_id = save.get('del_id')
        execute('DELETE FROM efficency_set_map WHERE ref_id = ?', 'i', row_id)   # PHP: every context, not only this
        logs(save, 'DRUGS', 'MEDICAL USES EFFICENCY SET', 'DELETE', 'efficency_set_map', row_id)
        delete_notes(row_id, 'drug___medical_uses', 'MEDICAL USERS')
        logs(save, 'DRUGS', 'MEDICAL USES NOTES', 'DELETE', 'notes', '')
        execute('DELETE FROM drug___medical_uses WHERE id = ?', 'i', row_id)
        logs(save, 'DRUGS', 'MEDICAL USES', 'DELETE', 'drug___medical_uses', row_id)
        return back_to_drug(save, '#medical')
