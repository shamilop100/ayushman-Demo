{#- Decision record 0003, section 7: the edit form of one adulterant, loaded into modalEdit_adulterants1. Written like Legal_Status/ajax_for_modalEdit_legal_status.php. #}
{% from 'php/Admin/Drugs/front_end/modal_edit_without_form.php.macros' import generate_names_modal with context %}<!-- edit an adulterant -->


{% if truthy(isset(_REQUEST['id_of_table_edited'])) %}{% include resolve('../../../../constant-values.PHP', 'Admin/Drugs/front_end/Adulterants') %}{% include resolve('../../../../dbConnect.php', 'Admin/Drugs/front_end/Adulterants') %}{% do php.assign('adulterant_id', _REQUEST['id_of_table_edited']) %}{% do php.assign('query_select_adulterant', none) %}{% do php.assign('query_select_adulterant__rows', query('SELECT * FROM `drug___adulterants`  INNER JOIN notes on notes.ref_id=drug___adulterants.id  WHERE drug___adulterants.id=? AND notes.ref_tableName=\'drug___adulterants\' AND notes.context=\'ADULTERANTS\'  ', [php.adulterant_id], true)) %}{% do php.assign('result_adulterant', php['query_select_adulterant__rows']) %}{% for _ in forever() %}{% if not truthy(php.assign('row__adulterant', fetch(php.result_adulterant))) %}{% break %}{% endif %}
<input type="hidden" value="{{ php.adulterant_id }}" name="adulterant_id">

<div class="well" style="background-color: #f9fcf9;">
    <div class="row">
        <div class="col-md-12">
            <div><br>
                <label>Adulterant drug name</label>
                <input type="text" name="adulterant_name" class="form-control" autocomplete="off" value="{{ php.row__adulterant['adulterant_name'] }}">
            </div>
        </div>
    </div>
    <div class="row">
        <div class="col-md-6">
            <div><br>
                <label>Scientific name</label>
                <input type="text" name="adulterant_scientific_name" class="form-control" autocomplete="off" value="{{ php.row__adulterant['scientific_name'] }}">
            </div>
        </div>
        <div class="col-md-6">
            <div><br>
                <label>Common name</label>
                <input type="text" name="adulterant_common_name" class="form-control" autocomplete="off" value="{{ php.row__adulterant['common_name'] }}">
            </div>
        </div>
    </div>
    <div class="row">
        <div class="col-md-12">
            <div><br>
                <label>Part used</label>
                <input type="text" name="adulterant_part_used" class="form-control" autocomplete="off" value="{{ php.row__adulterant['part_used'] }}">
            </div>
        </div>
    </div>
    <div class="row">
        <div class="col-md-12">
            <div><br>
                <label>Description (under 200 words)</label>
                <textarea name="adulterant_description" class="form-control" rows="5">{{ php.row__adulterant['adulterant_description'] }}</textarea>
            </div>
        </div>
    </div>
</div>


<!---------------------	section 	for notes ---------------------------->
{% include resolve('../modal_edit_without_form.php', 'Admin/Drugs/front_end/Adulterants') %}
{{ generate_names_modal(php.row__adulterant['heading'], php.row__adulterant['notes'], php.row__adulterant['link'], php.row__adulterant['link_word'], php.row__adulterant['photo'], php.row__adulterant['photo_tag'], php.row__adulterant['ref_id'], php.row__adulterant['id']) }}
<!---------------------	section 	for notes  end---------------------------->





{% endfor %}{% endif %}
