{#- Converted from admin/Admin/Drugs/front_end/General_drugs/ajax_for _drugs.php by tools/port/php2jinja.py. Do not edit: convert again. #}

<!-- edit note on general drugs on add drugs -->


{% if truthy(isset(_REQUEST['note_id'])) %}{% include resolve('../../../../dbConnect.php', 'Admin/Drugs/front_end/General_drugs') %}{% do php.assign('note_id', _REQUEST['note_id']) %}{% do php.assign('query_select_notes', none) %}{% do php.assign('query_select_notes__rows', query('SELECT * FROM notes where id=? ', [php.note_id], true)) %}{% do php.assign('result_notes', php['query_select_notes__rows']) %}{% for _ in forever() %}{% if not truthy(php.assign('row_notes', fetch(php.result_notes))) %}{% break %}{% endif %}
 
<input type="hidden" name="note_id" value="{{ php.row_notes['id'] }}">
<input type="hidden" name="ref_table_name" value="{{ php.row_notes['ref_tableName'] }}">
<input type="hidden" name="context" value="{{ php.row_notes['context'] }}">

<div class="well" style="background-color: #f9fcf9;">
										<div class="row">
											<div class="col-md-12">
												<div class="form-group label-floating">
													<label class="control-label">Heading</label>
													<input type="text" id="note_heading" name="note_heading" class="form-control" value="{{ php.row_notes['heading'] }}">

												</div>
											</div>
										</div>
									</div>
									<div class="well" style="background-color: #f9fcf9;">
										<div class="row">
											<div class="col-md-12">
												<div class="form-group label-floating">
													<label class="control-label">Description</label>
 
													<textarea cols="40" rows="5" id="note_description" name="note_description" class="form-control textarea_tinymce" >{{ strip_tags(php.row_notes['notes'], '<sub><sup><strong><span><em><p>') }}</textarea>

												</div>
											</div>
										</div>
										<div class="row">
											<div class="col-md-6">
												<div class="form-group label-floating">
													<label class="control-label">Link</label>
													<input type="text" id="note_link" name="note_link" class="form-control" value="{{ php.row_notes['link'] }}">
												</div>
											</div>

											<div class="col-md-6">
												<div class="form-group label-floating">
													<label class="control-label">Link Word</label>
													<input type="text" id="note_link_word" name="note_link_word" class="form-control" value="{{ php.row_notes['link_word'] }}">
												</div>
											</div>
										</div>
									</div>
									<div class="well" style="background-color: #f9fcf9;">
										<div class="row">
											<div class="col-md-6">
												<div><br>
													<label>Select Image</label>
													<input type="file" id="note_photo_edit" name="note_photo" onchange="readURL(this,'edit_img_view','delete_icon_image_note','undo_icon_image_note');" >
													<input type="hidden" name="old_note_image" id="old_note_image" value="{{ php.row_notes['photo'] }}">
													<input type="hidden" name="new_note_image"  id="new_note_image" value="{{ php.row_notes['photo'] }}">
                                         <img src="{{ php.row_notes['photo'] }}" width="100px"  id="edit_img_view">
											 {% if truthy(not_same(php.row_notes['photo'], '../images/No_Image.png')) %}											<a onclick="delete_image('edit_img_view','new_note_image','delete_icon_image_note');" id="delete_icon_image_note"><i class='fa fa-trash' style='color:red'></i></a>
											<a onclick="reset_image_fnc('old_note_image','edit_img_view','undo_icon_image_note','delete_icon_image_note','note_photo_edit');" style="display:none;"   id="undo_icon_image_note"><i class='fa fa-undo' style='color:black' ></i></a>

											{% endif %}										
												</div>
											</div>
											<div class="col-md-6">
												<div class="form-group label-floating">
													<label class="control-label">Photo Tag</label>
													<input type="text" id="note_photo_tag" name="note_photo_tag" class="form-control"  value="{{ php.row_notes['photo_tag'] }}">
												</div>
											</div>
										</div>
									</div>

									

     
 {% endfor %}{% endif %}




<!-- delete image  -->




