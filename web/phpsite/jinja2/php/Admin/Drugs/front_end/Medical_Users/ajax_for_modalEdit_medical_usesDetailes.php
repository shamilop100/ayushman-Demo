{#- Converted from admin/Admin/Drugs/front_end/Medical_Users/ajax_for_modalEdit_medical_usesDetailes.php by tools/port/php2jinja.py. Do not edit: convert again. #}
{{ declare_functions('Admin/Drugs/front_end/Medical_Users/ajax_for_modalEdit_medical_usesDetailes.php') }}{% from 'php/Admin/Drugs/front_end/Medical_Users/ajax_for_modalEdit_medical_usesDetailes.php.macros' import select_options with context %}{% from 'php/Admin/Drugs/front_end/modal_edit_without_form.php.macros' import generate_names_modal with context %}<!-- edit note on general drugs on add drugs -->


{% if truthy(isset(_REQUEST['id_of_table_edited'])) %}{% include resolve('../../../../constant-values.PHP', 'Admin/Drugs/front_end/Medical_Users') %}{% include resolve('../../../../dbConnect.php', 'Admin/Drugs/front_end/Medical_Users') %}{% do php.assign('medical_use', _REQUEST['id_of_table_edited']) %}{% do php.assign('query_select_parts_used', none) %}{% do php.assign('query_select_parts_used__rows', query('SELECT DISTINCT part,id FROM drug___part ', [], true)) %}{% do php.assign('result_parts_used', php['query_select_parts_used__rows']) %}{% do php.assign('qry2_diseasess', none) %}{% do php.assign('qry2_diseasess__rows', query('SELECT DISTINCT diseases FROM drug___medical_uses ', [], true)) %}{% do php.assign('qry2_diseases', php['qry2_diseasess__rows']) %}{% do php.assign('query_select_medical_users', none) %}{% do php.assign('query_select_medical_users__rows', query('SELECT *\nFROM(\nSELECT DMU.single_drug_id DMU_SINGLE_DRUG_ID,DMU.id DMU_ID,DMU.medical_use_Type DMU_USE_TYPE,DMU.`type` DMU_TYPE,DMU.diseases DMU_DISEASE,DMU.disease_condition DMU_CONDITION,\nDMU.part_used_id DMU_PART_USED_ID,DMU.ROA DMU_ROA,DMU.dosage_form DMU_DOSAGE_FORM,DMU.dosage DMU_DOSAGE,DMU.referene DMU_REFRENCE,DMU.evidence_level DMU_EVIDENCE_LEVEL\nFROM drug___medical_uses DMU\nWHERE DMU.id=?) AS MEDICAL_USES\nLEFT OUTER\nJOIN\n(\nSELECT notes.ID NOTES_ID,notes.link NOTES_LINK,notes.heading NOTES_HEADING,notes.notes NOTES_NOTES,notes.link_word NOTES_LINK_WORD,\nnotes.photo NOTES_PHOTO, notes.photo_tag NOTES_PHOTO_TAG,notes.ref_id NOTES_REF_ID\nFROM notes\nWHERE notes.REF_ID IN (\nSELECT ID\nFROM drug___medical_uses\nWHERE drug___medical_uses.id=?) AND notes.context=\'MEDICAL USERS\' AND notes.ref_tableName=\'drug___medical_uses\') AS MEDICAL_USES_NOTES ON MEDICAL_USES.DMU_ID = MEDICAL_USES_NOTES.NOTES_REF_ID\nINNER JOIN drug___part DRUG_PART ON DMU_PART_USED_ID = DRUG_PART.id\nLEFT OUTER\nJOIN\n(\nSELECT REF_ID EFF_REF_ID, GROUP_CONCAT(efficiency SEPARATOR \', \') EFF_EFFICENCY\nFROM(\nSELECT *,(\nSELECT efficency_indicator\nFROM efficency_set\nWHERE id=efficency_set_map.efficency_id) AS efficiency\nFROM efficency_set_map\nWHERE ref_id IN (\nSELECT ID\nFROM drug___medical_uses\nWHERE drug___medical_uses.id=?) AND context=\'MEDICAL USERS\' AND ref_tableName=\'drug___medical_uses\') AS efficency_set\nGROUP BY ref_id) EFF ON EFF_REF_ID=DMU_ID', [php.medical_use, php.medical_use, php.medical_use], true)) %}{% do php.assign('result_medical_users', php['query_select_medical_users__rows']) %}{% for _ in forever() %}{% if not truthy(php.assign('row_natural_content', fetch(php.result_medical_users))) %}{% break %}{% endif %}
<input type="hidden" value="{{ php.medical_use }}" name="medical_users_content_id">


<div class="well" style="background-color: #f9fcf9;">
    <div class="row">
        <div class="col-md-6">
            <div class="form-group label-floating">
                <label class="control-label">Type</label>
                {% if truthy(eq(php.row_natural_content['DMU_USE_TYPE'], 0)) %}{% do php.assign('type_mu', 'classic ') %}{% do php.assign('type_mu_val', CLASSICAL) %}{% else %}{% do php.assign('type_mu', 'Pharmacological Action ') %}{% do php.assign('type_mu_val', PHARMACOLOGICAL_STUDY) %}{% endif %}{% if truthy(eq(php.row_natural_content['DMU_TYPE'], 0)) %}{% do php.assign('type', 'Therapeutic action') %}{% do php.assign('type_val', THERAPUTIC_ACTION) %}{% elif truthy(eq(php.row_natural_content['DMU_TYPE'], 1)) %}{% do php.assign('type', 'In diseases') %}{% do php.assign('type_val', IN_DISEASE) %}{% else %}{% do php.assign('type', 'In signs &amp; symptoms') %}{% do php.assign('type_val', IN_SIGNS_AND_SYMPTOMS) %}{% endif %}                <select class="form-control" name="type_medical_users">
                    <option value="{{ php.type_mu_val }}">{{ php.type_mu }}</option>
                    <option value="{{ CLASSICAL }}">Classical</option>
                    <option value="{{ PHARMACOLOGICAL_STUDY }}">Pharmacological Action</option>
                </select>

            </div>
        </div>



        <div class="col-md-6">
            <div class="form-group label-floating">
                <label class="control-label">Type 2</label>

                <select class="form-control" name="type2_medical_users">
                    <option value="{{ php.type_val }}">{{ php.type }}</option>
                    <option value="{{ THERAPUTIC_ACTION }}">Therapeutic action
                    </option>
                    <option value="{{ IN_DISEASE }}">In diseases</option>
                    <option value="{{ IN_SIGNS_AND_SYMPTOMS }}">In signs &amp;
                        symptoms</option>


                </select>
            </div>
        </div>


    </div>

    <div class="row">
        <div class="col-md-6">
            <div class="form-group label-floating">
                <label class="control-label">Diseases</label>

                <input type="text" id="disease_medical_users" name="disease_medical_users" class="form-control"
                    list="diseases_mu" value="{{ php.row_natural_content['DMU_DISEASE'] }}">
                <datalist id="diseases_mu">
                    {% for _ in forever() %}{% if not truthy(php.assign('qry2_diseasess', fetch(php.qry2_diseases))) %}{% break %}{% endif %}{% do php.assign('diseases', php.qry2_diseasess['diseases']) %}
                    <option value="{{ php.diseases }}" />
                    {% endfor %}                </datalist>

            </div>
        </div>
        <div class="col-md-6">
            <div class="form-group label-floating">
                <label class="control-label">Diseases Condition</label>

                <input type="text" class="form-control" name="diseaseCondition_medical_users"
                    value="{{ php.row_natural_content['DMU_CONDITION'] }}"></input>
            </div>
        </div>
    </div>


    <div class="row">
        <div class="col-md-6">
            <div class="form-group label-floating">
                <label class="control-label">Parts Used</label>

                <input type="text" id="parts_used_medical_users" name="parts_used_medical_users" class="form-control"
                    list="parts_useds" value="{{ php.row_natural_content['part'] }}">
                <datalist id="parts_useds">
                    {% for _ in forever() %}{% if not truthy(php.assign('result_parts_useds', fetch(php.result_parts_used))) %}{% break %}{% endif %}{% do php.assign('part', php.result_parts_useds['part']) %}
                    <option value="{{ php.result_parts_useds['id'] }}" />
                    {% endfor %}


                </datalist>

            </div>
        </div>
        <div class="col-md-6">
            <div class="form-group label-floating">
                <label class="control-label">R O A</label>

                <input type="text" class="form-control" name="roa_medical_users"
                    value="{{ php.row_natural_content['DMU_ROA'] }}"></input>
            </div>
        </div>
    </div>


    <div class="row">
        <div class="col-md-6">
            <div class="form-group label-floating">
                <label class="control-label">Dosage Form</label>

                <input type="text" class="form-control" name="dosage_form_medical_users"
                    value="{{ php.row_natural_content['DMU_DOSAGE_FORM'] }}"></input>

            </div>
        </div>
        <div class="col-md-6">
            <div class="form-group label-floating">
                <label class="control-label">Dosage</label>

                <input type="text" class="form-control" name="dosage_medical_users"
                    value="{{ php.row_natural_content['DMU_DOSAGE'] }}"></input>
            </div>
        </div>
    </div>
    <div class="row">
        <div class="col-md-6">
            <div class="form-group label-floating">
                <label class="control-label">SOM-Reference</label>

                <input type="text" class="form-control" name="Reference_medical_users"
                    value="{{ php.row_natural_content['DMU_REFRENCE'] }}"></input>

            </div>
        </div>
        <!-- decision record 0003, Medical uses: "(RCT, Level 1b)", or "Classical" -->
        <div class="col-md-6">
            <div class="form-group label-floating">
                <label class="control-label">Evidence Level</label>

                <input type="text" class="form-control" maxlength="40" name="evidence_level_medical_users"
                    value="{{ php.row_natural_content['DMU_EVIDENCE_LEVEL']|e }}"></input>

            </div>
        </div>
        <div class="col-md-6">
            <div class="form-group label-floating">
                <label class="control-label">Reliability</label>

                <div class="panel-body">
                    <select class="tokenize-sample-demo1 form-group" multiple id="eff_set_select"
                        name="eff_set_select[]">
                        <option></option>

                        {{ select_options() }}                    </select>
                </div>
            </div>
        </div>
    </div>
</div>
<input type="hidden" name="ref_table_name" value="drug___medical_uses" />
<script>
$('.tokenize-sample-demo1').chosen({

    width: "95%"
})
</script>

<!---------------------	section 	for notes ---------------------------->
{% include resolve('../modal_edit_without_form.php', 'Admin/Drugs/front_end/Medical_Users') %}
{{ generate_names_modal(php.row_natural_content['NOTES_HEADING'], php.row_natural_content['NOTES_NOTES'], php.row_natural_content['NOTES_LINK'], php.row_natural_content['NOTES_LINK_WORD'], php.row_natural_content['NOTES_PHOTO'], php.row_natural_content['NOTES_PHOTO_TAG'], php.row_natural_content['NOTES_REF_ID'], php.row_natural_content['NOTES_ID']) }}<!--	drug general names end-->
<!---------------------	section 	for notes  end---------------------------->





{% endfor %}{% endif %}




<!-- delete image  -->