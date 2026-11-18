
<!-- edit note on general drugs on add drugs -->


<?php 

if(isset($_REQUEST['note_id'])){
		 
	
    include '../../dbConnect.php';
        $note_id=$_REQUEST['note_id'];

//		selecting data from the table notes using prepaid statement
    
$query_select_notes= $con->prepare("SELECT * FROM dictionary where id=? ");
$query_select_notes->bind_param("i", $note_id);
$query_select_notes->execute();
		$result_notes = $query_select_notes->get_result();
				
            while($row_notes = $result_notes->fetch_assoc()) {
                  
 ?>

 
<input type="hidden" name="note_id" value="<?php echo $row_notes['id']; ?>">
 
<div class="well" style="background-color: #f9fcf9;">
										<div class="row">
											<div class="col-md-12">
												<div class="form-group label-floating">
													<label class="control-label">Heading</label>
													<input type="text" id="note_heading" name="note_heading" class="form-control" value="<?php echo $row_notes['heading']; ?>">

												</div>
											</div>
										</div>
									</div>
									<div class="well" style="background-color: #f9fcf9;">
										<div class="row">
											<div class="col-md-12">
												<div class="form-group label-floating">
													<label class="control-label">Description</label>
 
													<textarea cols="40" rows="5" id="note_description" name="note_description" class="form-control textarea_tinymce" ><?php echo strip_tags($row_notes['notes'],'<sub><sup><strong><span><em><p>'); ?></textarea>

												</div>
											</div>
										</div>
										<div class="row">
											<div class="col-md-6">
												<div class="form-group label-floating">
													<label class="control-label">Link</label>
													<input type="text" id="note_link" name="note_link" class="form-control" value="<?php echo $row_notes['link']; ?>">
												</div>
											</div>

											<div class="col-md-6">
												<div class="form-group label-floating">
													<label class="control-label">Link Word</label>
													<input type="text" id="note_link_word" name="note_link_word" class="form-control" value="<?php echo $row_notes['link_word']; ?>">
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
													<input type="hidden" name="old_note_image" id="old_note_image" value="<?php echo $row_notes['photo']; ?>">
													<input type="hidden" name="new_note_image"  id="new_note_image" value="<?php echo $row_notes['photo']; ?>">
                                         <img src="<?php echo $row_notes['photo']; ?>" width="100px"  id="edit_img_view">
											 <?php if($row_notes['photo']!=="images/No_Image.png"){?>
											<a onclick="delete_image('edit_img_view','new_note_image','delete_icon_image_note');" id="delete_icon_image_note"><i class='fa fa-trash' style='color:red'></i></a>
											<a onclick="reset_image_fnc('old_note_image','edit_img_view','undo_icon_image_note','delete_icon_image_note','note_photo_edit');" style="display:none;"   id="undo_icon_image_note"><i class='fa fa-undo' style='color:black' ></i></a>

											<?php } ?>
										
												</div>
											</div>
											<div class="col-md-6">
												<div class="form-group label-floating">
													<label class="control-label">Photo Tag</label>
													<input type="text" id="note_photo_tag" name="note_photo_tag" class="form-control"  value="<?php echo $row_notes['photo_tag']; ?>">
												</div>
											</div>
										</div>
									</div>

									

     
 <?php
            }
}
      ?>





<!-- Edit More notes  -->

<?php 

if(isset($_REQUEST['note_id_more'])){
		 
	
    include '../../dbConnect.php';
        $note_id=$_REQUEST['note_id_more'];

//		selecting data from the table notes using prepaid statement
    
$query_select_notes= $con->prepare("SELECT * FROM notes where id=? AND ref_tableName='dictionary' AND  context='DICTIONARY' ");
$query_select_notes->bind_param("i", $note_id);
$query_select_notes->execute();
		$result_notes = $query_select_notes->get_result();
				
            while($row_notes = $result_notes->fetch_assoc()) {
                  
 ?>

 
<input type="hidden" name="note_id" value="<?php echo $row_notes['id']; ?>">
<input type="hidden" name="ref_id" value="<?php echo $row_notes['ref_id']; ?>">
 
 
									<div class="well" style="background-color: #f9fcf9;">
										<div class="row">
											<div class="col-md-12">
												<div class="form-group label-floating">
													<label class="control-label">Description</label>
 
													<textarea cols="40" rows="5" id="note_description" name="note_description" class="form-control textarea_tinymce" ><?php echo strip_tags($row_notes['notes'],'<sub><sup><strong><span><em><p>'); ?></textarea>

												</div>
											</div>
										</div>
										<div class="row">
											<div class="col-md-6">
												<div class="form-group label-floating">
													<label class="control-label">Link</label>
													<input type="text" id="note_link" name="note_link" class="form-control" value="<?php echo $row_notes['link']; ?>">
												</div>
											</div>

											<div class="col-md-6">
												<div class="form-group label-floating">
													<label class="control-label">Link Word</label>
													<input type="text" id="note_link_word" name="note_link_word" class="form-control" value="<?php echo $row_notes['link_word']; ?>">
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
													<input type="hidden" name="old_note_image" id="old_note_image" value="<?php echo $row_notes['photo']; ?>">
													<input type="hidden" name="new_note_image"  id="new_note_image" value="<?php echo $row_notes['photo']; ?>">
                                         <img src="<?php echo $row_notes['photo']; ?>" width="100px"  id="edit_img_view">
											 <?php if($row_notes['photo']!=="images/No_Image.png"){?>
											<a onclick="delete_image('edit_img_view','new_note_image','delete_icon_image_note');" id="delete_icon_image_note"><i class='fa fa-trash' style='color:red'></i></a>
											<a onclick="reset_image_fnc('old_note_image','edit_img_view','undo_icon_image_note','delete_icon_image_note','note_photo_edit');" style="display:none;"   id="undo_icon_image_note"><i class='fa fa-undo' style='color:black' ></i></a>

											<?php } ?>
										
												</div>
											</div>
											<div class="col-md-6">
												<div class="form-group label-floating">
													<label class="control-label">Photo Tag</label>
													<input type="text" id="note_photo_tag" name="note_photo_tag" class="form-control"  value="<?php echo $row_notes['photo_tag']; ?>">
												</div>
											</div>
										</div>
									</div>

									

     
 <?php
            }
}
      ?>







