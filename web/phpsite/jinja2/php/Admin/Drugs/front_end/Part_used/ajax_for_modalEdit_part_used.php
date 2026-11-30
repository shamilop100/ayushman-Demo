{#- Converted from admin/Admin/Drugs/front_end/Part_used/ajax_for_modalEdit_part_used.php by tools/port/php2jinja.py. Do not edit: convert again. #}
{% from 'php/Admin/Drugs/front_end/modal_edit_without_form.php.macros' import generate_names_modal with context %}
<!-- edit note on general drugs on add drugs -->


{% if truthy(isset(_REQUEST['id_of_table_edited'])) %}{% include resolve('../../../../dbConnect.php', 'Admin/Drugs/front_end/Part_used') %}{% do php.assign('part_id', _REQUEST['id_of_table_edited']) %}{% do php.assign('query_select_parts_used', none) %}{% do php.assign('query_select_parts_used__rows', query('SELECT * FROM drug___part ', [], true)) %}{% do php.assign('result_parts_used', php['query_select_parts_used__rows']) %}{% do php.assign('query_select_part', none) %}{% do php.assign('query_select_part__rows', query('SELECT *,\n/*0. get the part using part_id*/\n(\nSELECT drug___part.part\nFROM drug___part\nWHERE drug___part.id=sdpu.part_used_id) part\nFROM \n/*1. select the parts_used of the choosen single drug*/\n(SELECT * FROM  drug___part_used\nWHERE drug___part_used.id = ?) sdpu\nINNER JOIN \n(\n/*2. select the notes that are of the section parts used of every drug*/\nSELECT *\nFROM notes\nWHERE notes.ref_tableName =\'drug___part_used\' AND notes.context =\'PARTS USED NOTES\') nts \n/*3. inner join the results of (1.) and (2.) accordingly*/\nON nts.ref_id = sdpu.id', [php.part_id], true)) %}{% do php.assign('result_part', php['query_select_part__rows']) %}{% for _ in forever() %}{% if not truthy(php.assign('row_part', fetch(php.result_part))) %}{% break %}{% endif %}
 <div class="well" style="background-color: #f9fcf9;">
 <div class="row">
											<div class="col-md-12">
												<div class="form-group label-floating">
													<label class="control-label">Parts Used</label>

													<input type="text" id="parts_used" name="parts_used" class="form-control" list="parts_useds" value="{{ php.row_part['part'] }}">
													<datalist id="parts_useds">
												{% for _ in forever() %}{% if not truthy(php.assign('row_parts_used', fetch(php.result_parts_used))) %}{% break %}{% endif %}{% do php.assign('name_of_partUsed', php.row_parts_used['part']) %}
													<option value="{{ php.name_of_partUsed }}"/>
													{% endfor %}												</datalist>

												</div>
											</div>
										</div>
										<div class="row">
											<div class="col-md-6">
												<div class="form-group label-floating">
													<label class="control-label">Name(Parts Used)</label>
													<input type="text" id="name_parts_used" name="name_parts_used" class="form-control" value="{{ php.row_part['name_of_partUsed'] }}">
												</div>
											</div>

											<div class="col-md-6">
												<div class="form-group label-floating">
													<label class="control-label">Property Of Parts Used</label>
													<input type="text" id="property_partsUsed" name="property_partsUsed" class="form-control" value="{{ php.row_part['property_partUsed'] }}">
												</div>
											</div>
										</div>
									 </div>
								 	<input type="hidden" name="ref_table_name" value="drug___part_used" />
									 	<!---------------------	section 	for notes ---------------------------->
								{% include resolve('../modal_edit_without_form.php', 'Admin/Drugs/front_end/Part_used') %}								
{{ generate_names_modal(php.row_part['heading'], php.row_part['notes'], php.row_part['link'], php.row_part['link_word'], php.row_part['photo'], php.row_part['photo_tag'], php.row_part['ref_id'], php.row_part['id']) }}<!--	drug general names end-->
<!---------------------	section 	for notes  end---------------------------->
			 
	
 											 

     
 {% endfor %}{% endif %}




<!-- delete image  -->




