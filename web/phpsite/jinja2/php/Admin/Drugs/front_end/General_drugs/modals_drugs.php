{#- Converted from admin/Admin/Drugs/front_end/General_drugs/modals_drugs.php by tools/port/php2jinja.py. Do not edit: convert again. #}
{{ declare_functions('Admin/Drugs/front_end/General_drugs/modals_drugs.php') }}{% from 'php/Admin/Drugs/front_end/General_drugs/modals_drugs.php.macros' import generate_names_modal with context %}{% from 'php/Admin/Drugs/back_end/notes_modal.php.macros' import create_modal_code with context %}<!-------------------------------	MODALS -------------------->

<!--	Modal for general drugs-->
{% include resolve('../back_end/notes_modal.php', 'Admin/Drugs/front_end/General_drugs') %}

 <!-- edit modal for common detales of general drugs---->

 <div class="modal fade bs-example-modal-dialog" id="edit_moadl_common_detalies" tabindex="-1" role="dialog" aria-labelledby="myLargeModalLabel" data-backdrop="static">
		<div class="modal-dialog modal-lg" role="document">
			<div class="modal-content">
				<!----->
 
				<div class="container-fluid">
					<div class="card">
						<div class="card-header" data-background-color="green">
							<a href="add_drug.php?id={{ php.singleDrug_id }}" class="close"><i class="material-icons">cancel</i></a>
							<h4 class="title"><b>+</b>Edit  Drug</h4>

						</div>
						<div class="card-content">
							<form method="post" enctype="multipart/form-data" action="../back_end/backend_addGenereal_drugs.php">
								<!--------------------------Common NAME------------------------------------------------------------>
								
								
								
													{% do php.assign('query_select_single_drug', none) %}{% do php.assign('query_select_single_drug__rows', query('SELECT * FROM drug___single_drug where id=? ', [php.singleDrug_id], true)) %}{% do php.assign('result_single_drug', php['query_select_single_drug__rows']) %}{% for _ in forever() %}{% if not truthy(php.assign('row_single_drug', fetch(php.result_single_drug))) %}{% break %}{% endif %}								
								<div class="well" style="background-color: #f9fcf9;">
									<div class="row">

									<input type="hidden" value="{{ php.singleDrug_id }}" name="single_drug_id">

										<label class="control-label">Drug Title</label>
										<input type="text" id="drug_title" autofocus name="drug_title" class="form-control"  value="{{ php.row_single_drug['drug_Name'] }}" required>



									</div>

								</div>

								<div class="well" style="background-color: #f9fcf9;">
									<div class="row">
										<div class="col-md-6">
											<div><br>
												<label>Select Icon Image</label>
												<input type="file" id="icon_image_file_general" name="icon_image" accept="image/*" onchange="readURL(this,'edit_icon_image','delete_icon_image_general','undo_icon_image_general');" requred>
											
											<img src="{{ php.row_single_drug['icon_Image'] }}" width="100" id='edit_icon_image' >
											<input type="hidden" value="{{ php.row_single_drug['icon_Image'] }}" name="old_image_icon_name" id="old_image_icon_name">
											<input type="hidden" value="{{ php.row_single_drug['icon_Image'] }}" name="new_image_icon_name" id="new_image_icon_name">
											{% if truthy(not_same(php.row_single_drug['icon_Image'], '../images/No_Image.png')) %}											<a onclick="delete_image('edit_icon_image','new_image_icon_name','delete_icon_image_general');" id="delete_icon_image_general"><i class='fa fa-trash' style='color:red'></i></a>
											<a onclick="reset_image_fnc('old_image_icon_name','edit_icon_image','undo_icon_image_general','delete_icon_image_general','icon_image_file_general');" style="display:none;" id="undo_icon_image_general"><i class='fa fa-undo' style='color:black' ></i></a>

											{% endif %}										
											</div>
										</div>
										<div class="col-md-6">
											<div><br>
												<label>Image Tag</label>
												<input type="text" id="icon_image_tag" name="icon_image_tag" accept="image/*" class="form-control" value="{{ php.row_single_drug['image_tag'] }}" required>
												
											
											</div>
										</div>

									</div>
								</div>
								<div class="well" style="background-color: #f9fcf9;">
									<div class="row">
										<div class="col-md-6">
											<div><br>
												<label>Origin</label>
												
												<input type="text" id="drug_origin" name="drug_origin" class="form-control" list="origine" value="{{ php.row_single_drug['origin'] }}">
												<datalist id="origine">
													{% do php.assign('qry2', query('SELECT DISTINCT origin FROM drug___single_drug ', [])) %}{% for _ in forever() %}{% if not truthy(php.assign('rw2', fetch(php.qry2))) %}{% break %}{% endif %}{% do php.assign('family', php.rw2['origin']) %}													<option value="{{ php.family }}"/>
													{% endfor %}												</datalist>
												
													 
											</div>
										</div>
										<div class="col-md-6">
											<div><br>
												<label>Family</label>
												 
												
												
													<input type="text" id="drug_family" name="drug_family" class="form-control" list="flist" value="{{ php.row_single_drug['family_Name'] }}">
												<datalist id="flist">
													{% do php.assign('qry2', query('SELECT DISTINCT family_Name FROM drug___single_drug ', [])) %}{% for _ in forever() %}{% if not truthy(php.assign('rw2', fetch(php.qry2))) %}{% break %}{% endif %}{% do php.assign('family', php.rw2['family_Name']) %}													<option value="{{ php.family }}"/>
													{% endfor %}												</datalist>
											</div>
										</div>
										

									</div>
								</div>


													{% endfor %}

								<br><br>
								<a href="add_drug.php?id={{ php.singleDrug_id }}" class="btn btn-danger pull-left"><i class="material-icons">cancel</i>CANCEL</a>
								<button type="submit" name="btn_edit_general" class="btn btn-success pull-right">Update</button>
								<div class="clearfix"></div>
							</form>
						</div>
					</div>
				</div>
			</div>
		</div>
	</div>


 <!-- edit modal for common detales of general drugs end---->








<!--function for add names-->
<!--function for add names end-->


<!--	drug general  add common names-->
{{ generate_names_modal('modalAddCommon_Names', 'Common Names', '0') }}<!--	drug general names end-->


<!--	drug general  add Scientific names-->
{{ generate_names_modal('modalAddScientific_Names', 'Scientific Names', '1') }}
<!--	drug general Scientific end-->

<!--	drug general  add Sanskrit  names-->
{{ generate_names_modal('modalAddSanskrit_Names', 'Sanskrit Names', '2') }}
<!--	drug general Sanskrit  end-->
<!--	drug general  add Hindi  names-->
{{ generate_names_modal('modalAddHindi_Names', 'Hindi Names', '3') }}
<!--	drug general Hindi  end-->
<!--	drug general  add Urdu  names-->
{{ generate_names_modal('modalAddUrdu_Names', 'Urdu Names', '4') }}

<!--	drug general Urdu  end-->
<!--	drug general  add Tamil  names-->
{{ generate_names_modal('modalAddTamil_Names', 'Tamil Names', '5') }}
<!--	drug general Tamil  end-->
<!--	drug general  add Tamil  names-->
{{ generate_names_modal('modalAddMalayalam_Names', 'Malayalam Names', '6') }}
<!--	drug general Tamil  end-->



<!--	drug general  add Notes / Description   -->
{{ create_modal_code('modalAdd_description', php.singleDrug_id, 'drug___single_drug', 'SINGLE DRUG NOTES') }}
<!--	drug general  add Notes / Description end  -->

 

 <!--	drug   add Notes / Description   of medical uses-->
{{ create_modal_code('modalAdd_description_medical_uses', php.singleDrug_id, 'drug___medical_uses', 'MEDICAL USES NOTES') }}{{ create_modal_code('modalAdd_description_natural_content', php.singleDrug_id, 'drug___natural_content', 'NATURAL CONTENT NOTES') }}
<!--	drug   add Notes / Description medical uses- end  -->






<!-------------------------------	MODALS  end-------------------->