{#- Converted from admin/Admin/Drugs/front_end/Medical_Users/section_medical_users.php by tools/port/php2jinja.py. Do not edit: convert again. #}
<!-- php -->
{% do php.assign('query_select_medical_users', none) %}{% do php.assign('query_select_medical_users__rows', query('SELECT *\nFROM(\nSELECT DMU.single_drug_id DMU_SINGLE_DRUG_ID,DMU.id DMU_ID,DMU.medical_use_Type DMU_USE_TYPE,DMU.`type` DMU_TYPE,DMU.diseases DMU_DISEASE,DMU.disease_condition DMU_CONDITION,\nDMU.part_used_id DMU_PART_USED_ID,DMU.ROA DMU_ROA,DMU.dosage_form DMU_DOSAGE_FORM,DMU.dosage DMU_DOSAGE,DMU.referene DMU_REFRENCE,DMU.evidence_level DMU_EVIDENCE_LEVEL\nFROM drug___medical_uses DMU\nWHERE DMU.single_drug_id=?) AS MEDICAL_USES\nLEFT OUTER\nJOIN\n(\nSELECT notes.ID NOTES_ID,notes.link NOTES_LINK,notes.heading NOTES_HEADING,notes.notes NOTES_NOTES,notes.link_word NOTES_LINK_WORD,\nnotes.photo NOTES_PHOTO, notes.photo_tag NOTES_PHOTO_TAG,notes.ref_id NOTES_REF_ID\nFROM notes\nWHERE notes.REF_ID IN (\nSELECT ID\nFROM drug___medical_uses\nWHERE drug___medical_uses.single_drug_id=?) AND notes.context=\'MEDICAL USERS\' AND notes.ref_tableName=\'drug___medical_uses\') AS MEDICAL_USES_NOTES ON MEDICAL_USES.DMU_ID = MEDICAL_USES_NOTES.NOTES_REF_ID\nINNER JOIN drug___part DRUG_PART ON DMU_PART_USED_ID = DRUG_PART.id\nLEFT OUTER\nJOIN\n(\nSELECT REF_ID EFF_REF_ID, GROUP_CONCAT(efficiency SEPARATOR \', \') EFF_EFFICENCY\nFROM(\nSELECT *,(\nSELECT efficency_indicator\nFROM efficency_set\nWHERE id=efficency_set_map.efficency_id) AS efficiency\nFROM efficency_set_map\nWHERE ref_id IN (\nSELECT ID\nFROM drug___medical_uses\nWHERE drug___medical_uses.single_drug_id=?) AND context=\'MEDICAL USERS\' AND ref_tableName=\'drug___medical_uses\') AS efficency_set\nGROUP BY ref_id) EFF ON EFF_REF_ID=DMU_ID  order by DMU_USE_TYPE', [php.singleDrug_id, php.singleDrug_id, php.singleDrug_id], true)) %}{% do php.assign('result_query_select_medical_users', php['query_select_medical_users__rows']) %}
<!-- php section end -->


<div class="card" style="margin-top:-10px">
    <div class="row" style="padding-left:15px; padding-right:15px" id="medical">
        <div class="card-content col-md-12">
            <h3 class="title"><b>
                    <font color="green">Medical Uses</font>
                </b></h3>

            <table class="table table-bordered">
                <thead class="text-success" bgcolor="#e0ffe0">
                    <td width="5%" align="center"><b>SLNO</b></td>
                    <th><b>Type</b></th>
                    <th><b>Diseases/Action</b></th>
                    <th><b>Disease Condition</b></th>
                    <th><b>Part Used</b></th>
                    <th><b>Route of Administration</b></th>
                    <th><b>Dosage Form</b></th>
                    <th><b>Dosage</b></th>
                    <th><b>SOM-Reference</b></th>
                    <th><b>Evidence Level</b></th>
                    <th><b>Reliability</b></th>
                    <th><b>Notes</b></th>
                    <th><b>Actions</b></th>

                </thead>
                <tbody>

                    <tr bgcolor="#e0ffe0">
                        <td colspan=13><b>
                                <font color="green">Classical Indications</font>
                            </b></td>
                    </tr>
                    {% do php.assign('ref_data', 0) %}{% do php.assign('n', 1) %}{% for _ in forever() %}{% if not truthy(php.assign('row_medical_users', fetch(php.result_query_select_medical_users))) %}{% break %}{% endif %}{% if truthy(ne(php.row_medical_users['DMU_USE_TYPE'], php.ref_data)) %}{% do php.assign('ref_data', php.row_medical_users['DMU_USE_TYPE']) %}{% do php.assign('n', 1) %}                    <tr bgcolor="#e0ffe0">
                        <td colspan=13><b>
                                <font color="green">Pharmacological Action</font>
                            </b></td>
                    </tr>

                    {% endif %}                    <tr>
                        <td>{{ post_inc(php, 'n') }}</td>
                        <td>{% if truthy(eq(php.row_medical_users['DMU_TYPE'], 0)) %}{{ 'Therapeutic action' }}{% elif truthy(eq(php.row_medical_users['DMU_TYPE'], 1)) %}{{ 'In diseases' }}{% else %}{{ 'In signs & symptoms' }}{% endif %}                        
                        </td>
                        <td><b>{{ php.row_medical_users['DMU_DISEASE'] }}</b></td>
                        <td>{{ php.row_medical_users['DMU_CONDITION'] }}</td>
                        <td>{{ php.row_medical_users['part'] }}</td>
                        <td>{{ php.row_medical_users['DMU_ROA'] }}</td>
                        <td>{{ php.row_medical_users['DMU_DOSAGE_FORM'] }}</td>
                        <td>{{ php.row_medical_users['DMU_DOSAGE'] }}</td>
                        <td>{{ php.row_medical_users['DMU_REFRENCE'] }}</td>
                        <td>{{ php.row_medical_users['DMU_EVIDENCE_LEVEL'] }}</td>
                        <td>{{ php.row_medical_users['EFF_EFFICENCY'] }}</td>
                        <td><a onclick="open_notes_modal({{ php.row_medical_users['NOTES_ID'] }},'notes');"><i
                                    class="fa fa-sticky-note-o" aria-hidden="true"
                                    style='color:blue; cursor: pointer; font-size:15px;'></i>
                            </a>
                        </td>
                        <td>
                            <a
                                onclick="edit_note_modalwithout_form({{ php.row_medical_users['NOTES_REF_ID'] }},'modalEdit_medical_usesDetailes','Medical_Users');">
                                <i class='fa fa-edit' style='color:black; cursor: pointer; font-size:12px;'></i>

                            </a>
                            <a onclick="return confirm('Are you sure?')"
                                href="../back_end/backend_medical_users.php?del_id={{ php.row_medical_users['DMU_ID'] }}">
                                <i class='fa fa-trash' style='color:red; cursor: pointer; font-size:14px;'></i>

                            </a></td>

                    </tr>
                    {% endfor %}                </tbody>
            </table>
        </div>
        <div class="row" style="padding-left:15px; padding-right:65px; float: right; ">
            <div class="card-content col-md-12">

                <a>

                    <button type="submit" data-toggle="modal" data-toggle="modal" data-target="#modalAdd_medical_users"
                        class=" btn btn-success pull-right"><i class="material-icons ">add</i> Add
                        Medical Uses</button>
                </a>
            </div>
        </div>
    </div>
	<!--			php for selecting the MEDICAL USES notes of drugs-->
    
    {% do php.assign('stmt_selct_general_notes', none) %}{% do php.assign('ref_table_name', 'drug___medical_uses') %}{% do php.assign('context', 'MEDICAL USES NOTES') %}{% do php.assign('stmt_selct_general_notes__rows', query('SELECT * FROM notes WHERE ref_tableName=? and ref_id=? and context=? order by heading DESC', [php.ref_table_name, php.singleDrug_id, php.context], true)) %}{% do php.assign('result_gen_notes', php['stmt_selct_general_notes__rows']) %}{% do php.assign('numberofrows', num_rows(php.result_gen_notes)) %}			<!--			php for selecting the MEDICAL USES notes of drugs end-->
			<div class="row" style="padding-left:15px; padding-right:15px">
            
				<div class="card-content col-md-12">
                {% if truthy(ne(php.numberofrows, 0)) %}                <h3 class="title"><b>
                    <font color="green">Medical Uses Notes</font>
                </b></h3>
                {% endif %}                    {% do php.assign('main_heading', '') %}{% for _ in forever() %}{% if not truthy(php.assign('row_gen_notes', fetch(php.result_gen_notes))) %}{% break %}{% endif %}{% if truthy(ne(php.main_heading, php.row_gen_notes['heading'])) %}                        
                        <h4><b>
                        <font color="green">{{ php.row_gen_notes['heading'] }}</font>
                        </b></h4>
                        
                        {% do php.assign('main_heading', php.row_gen_notes['heading']) %}{% endif %}				 
						{% do php.assign('description', php.row_gen_notes['notes']) %}						<table class="table" id="dataTable" width="100%" cellspacing="0" >
							<tbody>
								<tr>
									<td width="80%">
										<p align="justify">{% if truthy(ne(php.description, '')) %}{{ php.description }}{% endif %}</p>
									</td>
{% if truthy(ne(php.row_gen_notes['photo'], '../images/No_Image.png')) %}									<td width="10%">

										<img src="{{ php.row_gen_notes['photo'] }}" style="width:100px;" />
										{% do php.assign('note_id', php.row_gen_notes['id']) %}									</td>
{% endif %}									<td width="10%"><a onclick="edit_note_modal({{ php.row_gen_notes['id'] }});">
											<i class='fa fa-edit' style='color:green; cursor: pointer;'></i>

										</a>

										<a onclick="return confirm('Are you sure?');" href="../back_end/backend_addGenereal_drugs.php?del_id_notes_genDrugs={{ php.row_gen_notes['id'] }}">
											<i class='fa fa-trash'  style='color:green; color:red '></i>

										</a>
									</td>
								</tr>
							</tbody>
						</table>
						<p>{% endfor %}</p>


				</div>
			</div>
			<!--			 selecting the general notes of drugs end-->
    <div class="row" style="padding-left:15px; padding-right:65px; float: right; ">
        <div class="card-content col-md-12">

            <a>

                <button type="submit" data-toggle="modal" data-toggle="modal" data-target="#modalAdd_description_medical_uses"
                    class=" btn btn-success pull-right"><i class="material-icons ">add</i> Add
                    Notes</button>
   
            </a>
        </div>
    </div>
</div>