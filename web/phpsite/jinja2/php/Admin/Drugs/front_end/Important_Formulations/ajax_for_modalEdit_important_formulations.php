{#- Converted from admin/Admin/Drugs/front_end/Important_Formulations/ajax_for_modalEdit_important_formulations.php by tools/port/php2jinja.py. Do not edit: convert again. #}
{% from 'php/Admin/Drugs/front_end/modal_edit_without_form.php.macros' import generate_names_modal with context %}<!-- edit note on important formulations   -->


{% if truthy(isset(_REQUEST['id_of_table_edited'])) %}{% include resolve('../../../../constant-values.PHP', 'Admin/Drugs/front_end/Important_Formulations') %}{% include resolve('../../../../dbConnect.php', 'Admin/Drugs/front_end/Important_Formulations') %}{% do php.assign('important_formulations_id', _REQUEST['id_of_table_edited']) %}{% do php.assign('query_select_important_formulation', none) %}{% do php.assign('query_select_important_formulation__rows', query('SELECT *,(SELECT `drug_Name` FROM `drug___single_drug` WHERE id=drug___important_formulations.single_drug_id) NAME_DRUG FROM `drug___important_formulations`  INNER JOIN notes on notes.ref_id=drug___important_formulations.id  WHERE drug___important_formulations.id=? AND notes.ref_tableName=\'drug___important_formulations\' AND notes.context=\'IMPORTANT FORMULATION\' order by drug___important_formulations.id', [php.important_formulations_id], true)) %}{% do php.assign('result_important_formulation', php['query_select_important_formulation__rows']) %}{% for _ in forever() %}{% if not truthy(php.assign('row__important_formulation', fetch(php.result_important_formulation))) %}{% break %}{% endif %}
<input type="hidden" value="{{ php.important_formulations_id }}" name="important_formulations_id">


<div class="well" style="background-color: #f9fcf9;">
    <div class="row">
        <div class="col-md-12">
            <div><br>
                <label>Formulation Name</label>


                <select id="important_formulation_name" name="important_formulation_name" class="form-control" required>
                    <option>{{ php.row__important_formulation['formulation'] }}</option>
                    {% do php.assign('for___general', query('SELECT DISTINCT name FROM for___general ', [])) %}{% for _ in forever() %}{% if not truthy(php.assign('rw2for___general', fetch(php.for___general))) %}{% break %}{% endif %}{% do php.assign('dosage_form_unde', php.rw2for___general['name']) %}                    <option value="{{ php.dosage_form_unde }}">{{ php.dosage_form_unde }}</option>
                    {% endfor %}                </select>



            </div>
        </div>

    </div>
</div>
<div class="well" style="background-color: #f9fcf9;">
    <div class="row">
        <div class="col-md-12">
            <div><br>
                <label>Part Used</label>




                <input type="text" id="important_formulation_part_used" name="important_formulation_part_used"
                    class="form-control" value="{{ php.row__important_formulation['parts_used'] }}">

            </div>
        </div>

    </div>
</div>
<div class="well" style="background-color: #f9fcf9;">
    <div class="row">
        <div class="col-md-12">
            <div><br>
                <label>System of Medicine</label>

                <select name="important_formulation_sy_medicine" class="form-control" required>
                    <option value="{{ php.row__important_formulation['system_of_medicine'] }}">
                        {% if truthy(eq(php.row__important_formulation['system_of_medicine'], 0)) %}{{ 'Ayurveda' }}{% elif truthy(eq(php.row__important_formulation['system_of_medicine'], 1)) %}{{ 'Homeopathy' }}{% elif truthy(eq(php.row__important_formulation['system_of_medicine'], 2)) %}{{ 'Siddha' }}{% elif truthy(eq(php.row__important_formulation['system_of_medicine'], 3)) %}{{ 'Unani' }}{% elif truthy(eq(php.row__important_formulation['system_of_medicine'], 4)) %}{{ 'Allopathic' }}{% elif truthy(eq(php.row__important_formulation['system_of_medicine'], 5)) %}{{ 'Traditional Chinese Medicine' }}{% elif truthy(eq(php.row__important_formulation['system_of_medicine'], 6)) %}{{ 'Western Herbal Medicine' }}{% elif truthy(eq(php.row__important_formulation['system_of_medicine'], 8)) %}{{ 'Sowa-Rigpa' }}{% else %}{{ 'Other' }}{% endif %}</option>
                    <option value="0">Ayurveda</option>
                    <option value="1">Homeopathy</option>
                    <option value="2">Siddha</option>
                    <option value="3">Unani</option>
                    <option value="4">Allopathic</option>
                    <option value="5">Traditional Chinese Medicine</option>
                    <option value="6">Western Herbal Medicine</option>
                    <option value="7">Other</option>
                    <option value="8">Sowa-Rigpa</option>
                </select>




            </div>
        </div>

    </div>
</div>
<div class="well" style="background-color: #f9fcf9;">
    <div class="row">
        <div class="col-md-12">
            <div><br>
                <label>Dosage Form Under</label>




                <input type="text" id="important_formulation_do_form_under" name="important_formulation_do_form_under"
                    class="form-control" list="dosage_form_unde_if"
                    value="{{ php.row__important_formulation['dosage_form_under'] }}">
                <datalist id="dosage_form_unde_if">
                    {% do php.assign('qry2_dosage_form_unde', query('SELECT DISTINCT dosage_form_unde	 FROM drug___important_formulations ', [])) %}{% for _ in forever() %}{% if not truthy(php.assign('rw2_dosage_form_unde', fetch(php.qry2_dosage_form_unde))) %}{% break %}{% endif %}{% do php.assign('dosage_form_unde', php.rw2_dosage_form_unde['dosage_form_unde']) %}                    <option value="{{ php.dosage_form_unde }}" />
                    {% endfor %}                </datalist>
            </div>
        </div>

    </div>
</div>
<div class="well" style="background-color: #f9fcf9;">
    <div class="row">
        <div class="col-md-12">
            <div><br>
                <label>Dosage Form Described in System of Medicine</label>




                <input type="text" id="important_formulation_do_form_SOM" name="important_formulation_do_form_SOM"
                    class="form-control" list="dosage_form_som_if"
                    value="{{ php.row__important_formulation['dosage_form_som'] }}">
                <datalist id="dosage_form_som_if">
                    {% do php.assign('qry2_dosage_form_som', query('SELECT DISTINCT dosage_form_som	 FROM drug___important_formulations ', [])) %}{% for _ in forever() %}{% if not truthy(php.assign('rw2_dosage_form_som', fetch(php.qry2_dosage_form_som))) %}{% break %}{% endif %}{% do php.assign('dosage_form_som', php.rw2_dosage_form_som['dosage_form_som']) %}                    <option value="{{ php.dosage_form_som }}" />
                    {% endfor %}                </datalist>
            </div>
        </div>

    </div>
</div>
<div class="well" style="background-color: #f9fcf9;">
    <div class="row">
        <div class="col-md-12">
            <div><br>
                <label>Reference</label>




                <input type="text" id="important_formulation_referenece" name="important_formulation_referenece"
                    class="form-control" list="refrence_if"
                    value="{{ php.row__important_formulation['refrence'] }}">
                <datalist id="refrence_if">
                    {% do php.assign('qry2_refrence', query('SELECT DISTINCT refrence	 FROM drug___important_formulations ', [])) %}{% for _ in forever() %}{% if not truthy(php.assign('rw2_refrence', fetch(php.qry2_refrence))) %}{% break %}{% endif %}{% do php.assign('refrence', php.rw2_refrence['refrence']) %}                    <option value="{{ php.refrence }}" />
                    {% endfor %}                </datalist>
            </div>
        </div>

    </div>
</div>






<!-- decision record 0002, E15.6 (ticket 19): Main or Minor only when a source states it (its "Label (url)" below),
     otherwise Unclassified; and, apart from that, the relationship -->
<div class="well" style="background-color: #f9fcf9;">
    <div class="row">
        <div class="col-md-6">
            <div><br>
                <label>Classification (Main or Minor only when a source states it)</label>
                <select name="important_formulation_classification" class="form-control">
                    <option value="">Not set</option>
                    <option value="Main"{% if eq(php.row__important_formulation['classification'], 'Main') %} selected{% endif %}>Main</option>
                    <option value="Unclassified"{% if eq(php.row__important_formulation['classification'], 'Unclassified') %} selected{% endif %}>Unclassified</option>
                    <option value="Minor"{% if eq(php.row__important_formulation['classification'], 'Minor') %} selected{% endif %}>Minor</option>
                </select>
            </div>
        </div>
        <div class="col-md-6">
            <div><br>
                <label>Relationship to the Drug</label>
                <select name="important_formulation_relationship" class="form-control">
                    <option value="">Not set</option>
                    <option value="Named after the Drug"{% if eq(php.row__important_formulation['relationship'], 'Named after the Drug') %} selected{% endif %}>Named after the Drug</option>
                    <option value="Contains it as an ingredient"{% if eq(php.row__important_formulation['relationship'], 'Contains it as an ingredient') %} selected{% endif %}>Contains it as an ingredient</option>
                </select>
            </div>
        </div>
    </div>
    <div class="row">
        <div class="col-md-12">
            <div><br>
                <label>Classification source (the source that states Main or Minor: "Label (url)")</label>
                <input type="text" name="important_formulation_classification_source" class="form-control" value="{{ php.row__important_formulation['classification_source'] }}">
            </div>
        </div>
    </div>
</div>
<!---------------------	section 	for notes ---------------------------->
{% include resolve('../modal_edit_without_form.php', 'Admin/Drugs/front_end/Important_Formulations') %}
{{ generate_names_modal(php.row__important_formulation['heading'], php.row__important_formulation['notes'], php.row__important_formulation['link'], php.row__important_formulation['link_word'], php.row__important_formulation['photo'], php.row__important_formulation['photo_tag'], php.row__important_formulation['ref_id'], php.row__important_formulation['id']) }}
<!---------------------	section 	for notes  end---------------------------->





{% endfor %}{% endif %}