{#- Converted from admin/Admin/Drugs/front_end/Legal_Status/ajax_for_modalEdit_legal_status.php by tools/port/php2jinja.py. Do not edit: convert again. #}
{% from 'php/Admin/Drugs/front_end/modal_edit_without_form.php.macros' import generate_names_modal with context %}<!-- edit note on important formulations   -->


{% if truthy(isset(_REQUEST['id_of_table_edited'])) %}{% include resolve('../../../../constant-values.PHP', 'Admin/Drugs/front_end/Legal_Status') %}{% include resolve('../../../../dbConnect.php', 'Admin/Drugs/front_end/Legal_Status') %}{% do php.assign('legal_status_id', _REQUEST['id_of_table_edited']) %}{% do php.assign('query_select_legal_status', none) %}{% do php.assign('query_select_legal_status__rows', query('SELECT * FROM `drug___legal_status`  INNER JOIN notes on notes.ref_id=drug___legal_status.id  WHERE drug___legal_status.id=? AND notes.ref_tableName=\'drug___legal_status\' AND notes.context=\'LEGAL STATUS\'  ', [php.legal_status_id], true)) %}{% do php.assign('result_legal_status', php['query_select_legal_status__rows']) %}{% for _ in forever() %}{% if not truthy(php.assign('row__legal_status', fetch(php.result_legal_status))) %}{% break %}{% endif %}
<input type="hidden" value="{{ php.legal_status_id }}" name="legal_status_id">
 
<div class="well" style="background-color: #f9fcf9;">
                                        <div class="row">
                                            <div class="col-md-12">
                                                <div><br>
                                                    <label>Classification Name (IUCN Conservation Status, CITES Trade Regulation, CAMP, Drugs and Cosmetics Rules Schedule E(1) ...)</label>
                                                    <input type="text" name="legal_status_classification_name" class="form-control" value="{{ php.row__legal_status['classification_name'] }}">
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="well" style="background-color: #f9fcf9;">
                                        <div class="row">
                                            <div class="col-md-12">
                                                <div><br>
                                                    <label>Classification Status (two or three words)</label>




                                                    <input type="text" 
                                                        name="legal_status_name" class="form-control" list="legal_status_ls" autocomplete="off" value="{{ php.row__legal_status['legal_status'] }}">
                                                    <datalist id="legal_status_ls">
                                                        {% do php.assign('qry2_legal_status', query('SELECT DISTINCT legal_status	 FROM drug___legal_status ', [])) %}{% for _ in forever() %}{% if not truthy(php.assign('rw2_legal_status', fetch(php.qry2_legal_status))) %}{% break %}{% endif %}{% do php.assign('legal_status', php.rw2_legal_status['legal_status']) %}                                                        <option value="{{ php.legal_status }}" />
                                                        {% endfor %}                                                    </datalist>
                                                </div>
                                            </div>

                                        </div>
                                    </div>
                                    <div class="well" style="background-color: #f9fcf9;">
                                        <div class="row">
                                            <div class="col-md-12">
                                                <div><br>
                                                    <label>Reference (the official list or body, short form)</label>




                                                    <input type="text"  
                                                        name="legal_status_refrence" class="form-control" list="refrence_ls" value="{{ php.row__legal_status['refrence'] }}">
                                                    <datalist id="refrence_ls">
                                                        {% do php.assign('qry2_refrence', query('SELECT DISTINCT refrence	 FROM drug___legal_status ', [])) %}{% for _ in forever() %}{% if not truthy(php.assign('rw2_srefrence', fetch(php.qry2_refrence))) %}{% break %}{% endif %}{% do php.assign('refrence', php.rw2_srefrence['refrence']) %}                                                        <option value="{{ php.refrence }}" />
                                                        {% endfor %}                                                    </datalist>
                                                </div>
                                            </div>

                                        </div>
                                    </div>
                                     
                                    <div class="well" style="background-color: #f9fcf9;">
                                        <div class="row">
                                            <div class="col-md-12">
                                                <div><br>
                                                    <label>Part Used</label>




                                                    <input type="text"  
                                                        name="legal_status_part_used" class="form-control" value="{{ php.row__legal_status['parts_used'] }}">

                                                </div>
                                            </div>

                                        </div>
                                    </div>
                                   




<!---------------------	section 	for notes ---------------------------->
{% include resolve('../modal_edit_without_form.php', 'Admin/Drugs/front_end/Legal_Status') %}
{{ generate_names_modal(php.row__legal_status['heading'], php.row__legal_status['notes'], php.row__legal_status['link'], php.row__legal_status['link_word'], php.row__legal_status['photo'], php.row__legal_status['photo_tag'], php.row__legal_status['ref_id'], php.row__legal_status['id']) }}
<!---------------------	section 	for notes  end---------------------------->





{% endfor %}{% endif %}