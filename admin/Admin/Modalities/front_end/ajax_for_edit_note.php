
<!-- edit supplay note   -->


<?php 

if(isset($_REQUEST['note_id'])){
		 
	
    include '../../../dbConnect.php';
         $note_id=$_REQUEST['note_id'];
         $folder_name=$_REQUEST['folder_name'];
         

//		selecting data from the table notes using prepaid statement
    
$query_select_notes= $con->prepare("SELECT * FROM modal___notes where id=? ");
$query_select_notes->bind_param("i", $note_id);
$query_select_notes->execute();
		$result_notes = $query_select_notes->get_result();
				
            while($row_notes = $result_notes->fetch_assoc()) {
                  
 ?>

 
<input type="hidden" name="note_id" value="<?php echo $row_notes['id']; ?>">
<input type="hidden" name="ref_table_name" value="<?php echo $row_notes['ref_tableName']; ?>">
<input type="hidden" name="image_folderName" value="<?php echo $folder_name; ?>">
<input type="hidden" name="context" value="<?php echo $row_notes['context']; ?>">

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
											 <?php if($row_notes['photo']!=="../images/No_Image.png"){?>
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





<!-- modal for editing    Basic Notes       -->











<?php 


if(isset($_REQUEST['id_of_table_editedmodalEdit_basic_notes'])){
    include '../../../dbConnect.php';
 
                 $used_id=$_REQUEST['id_of_table_editedmodalEdit_basic_notes'];
        

// select for datatlist

$query_select_main_heading = $con->prepare("SELECT DISTINCT main_heading FROM modal___basic_note ");
$query_select_main_heading->execute();
$result_main_heading = $query_select_main_heading->get_result();


//		selecting data from the table notes using prepaid statement
    
$query_select_Experimental_Pharmacology= $con->prepare("SELECT * FROM modal___basic_note INNER JOIN modal___notes ON modal___notes.ref_id=modal___basic_note.id WHERE  modal___basic_note.id=? AND modal___notes.ref_tableName=? AND modal___notes.context=?");
$query_select_Experimental_Pharmacology->bind_param("iss", $used_id,$ref_table___clinical,$context_clinical);
$ref_table___clinical="modal___basic_note";
$context_clinical="BASIC NOTES";
$query_select_Experimental_Pharmacology->execute();
		$result_ep = $query_select_Experimental_Pharmacology->get_result();
				
            while($row_ep = $result_ep->fetch_assoc()) {

	 ?>

<form method="post" enctype="multipart/form-data" action="../back_end/backend_basic_notes.php">


    <input type="hidden" name="edit_id" value="<?php echo $row_ep['ref_id']; ?>">

    <div class="well" style="background-color: #f9fcf9;">
        <div class="row">
            <div class="col-md-12">
                <div class="form-group label-floating">
                    <label class="control-label"> Main Heading</label>
                    <input list='experimental_main_heading' class="form-control" name="main_heading" value="<?php echo $row_ep['main_heading']; ?>">
                    <datalist id="experimental_main_heading">
                        <?php while($row_main_heading= $result_main_heading->fetch_assoc()) {  ?>
                        <option><?php echo $row_main_heading['main_heading'] ; ?></option>

                        <?php } ?>
                        </datalist>




                </div>
            </div>
        </div>
    </div>
    <?php include 'modal_edit_without_form_modality.php';  ?>
    <?php
echo generate_names_modal($row_ep['heading'],$row_ep['notes'],$row_ep['link'],$row_ep['link_word'],$row_ep['photo'],$row_ep['photo_tag'],$row_ep['ref_id'],$row_ep['id']);
?>


    <button type="submit" name="edit_basic_notes" class="btn btn-success pull-right"><i
            class="material-icons ">add</i>
        Update</button>

</form>

<?php
            }
}
?>


 




 

<!-- modal for editing    procedures       -->


<?php 


if(isset($_REQUEST['id_of_table_editedmodalEdit_procedure'])){
    include '../../../dbConnect.php';
 
                 $used_id=$_REQUEST['id_of_table_editedmodalEdit_procedure'];
        

// select for datatlist

$query_select_main_heading = $con->prepare("SELECT DISTINCT main_heading FROM modal___procedure ");
$query_select_main_heading->execute();
$result_main_heading = $query_select_main_heading->get_result();


//		selecting data from the table notes using prepaid statement
    
$query_select_Experimental_Pharmacology= $con->prepare("SELECT * FROM modal___procedure INNER JOIN modal___notes ON modal___notes.ref_id=modal___procedure.id WHERE  modal___procedure.id=? AND modal___notes.ref_tableName=? AND modal___notes.context=?");
$query_select_Experimental_Pharmacology->bind_param("iss", $used_id,$ref_table___clinical,$context_clinical);
$ref_table___clinical="modal___procedure";
$context_clinical="PROCEDURES";
$query_select_Experimental_Pharmacology->execute();
		$result_ep = $query_select_Experimental_Pharmacology->get_result();
				
            while($row_ep = $result_ep->fetch_assoc()) {

	 ?>

<form method="post" enctype="multipart/form-data" action="../back_end/backend_procedures.php">


    <input type="hidden" name="edit_id" value="<?php echo $row_ep['ref_id']; ?>">

    <div class="well" style="background-color: #f9fcf9;">
        <div class="row">
            <div class="col-md-12">
                <div class="form-group label-floating">
                    <label class="control-label"> Main Heading</label>
                    <input list='experimental_main_heading' class="form-control" name="main_heading" value="<?php echo $row_ep['main_heading']; ?>">
                    <datalist id="experimental_main_heading">
                        <?php while($row_main_heading= $result_main_heading->fetch_assoc()) {  ?>
                        <option><?php echo $row_main_heading['main_heading'] ; ?></option>

                        <?php } ?>
                        </datalist>




                </div>
            </div>
        </div>
    </div>
    <?php include 'modal_edit_without_form_modality.php';  ?>
    <?php
echo generate_names_modal($row_ep['heading'],$row_ep['notes'],$row_ep['link'],$row_ep['link_word'],$row_ep['photo'],$row_ep['photo_tag'],$row_ep['ref_id'],$row_ep['id']);
?>


    <button type="submit" name="edit_procedures" class="btn btn-success pull-right"><i
            class="material-icons ">add</i>
        Update</button>

</form>

<?php
            }
}
?>


 