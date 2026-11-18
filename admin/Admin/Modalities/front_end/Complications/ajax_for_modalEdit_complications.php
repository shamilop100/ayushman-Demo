<!-- edit note on general drugs on add drugs -->


<?php 

if(isset($_REQUEST['id_of_table_edited'])){
		 
	INCLUDE '../../../constant-values.PHP';
    include '../../../../dbConnect.php';
	         $medical_use=$_REQUEST['id_of_table_edited'];
	 
  
 
// selecting datalist data 
$qry2_posiible_complications = $con->prepare("SELECT DISTINCT posiible_complications  FROM modal___complications ");
$qry2_posiible_complications->execute();
$posiible_complications = $qry2_posiible_complications->get_result();
 

//		selecting data from the table notes using prepaid statement
    
$query_select_medical_users= $con->prepare("SELECT * FROM `modal___complications` WHERE `id`=?");
$query_select_medical_users->bind_param("i", $medical_use);
$query_select_medical_users->execute();
		$result_medical_users = $query_select_medical_users->get_result();
				
            while($row_complications = $result_medical_users->fetch_assoc()) {
               
                
 
                
 ?>

<input type="hidden" value="<?php echo $medical_use; ?>" name="edit_complication_id">



<div class="well" style="background-color: #f9fcf9;">



    <div class="row">
        <div class="col-md-12">
            <div class="form-group label-floating">


                <label class="control-label">Possible Complication</label>

                <input type="text" name="possible_compination" class="form-control" list="contra_roa"
                    value="<?php echo $row_complications['posiible_complications']; ?>">
                <datalist id="contra_roa">
                    <?php

        while($posiible=mysqli_fetch_array($posiible_complications))
        {
            $posiible_complication=$posiible['posiible_complications'];
        ?>

                    <option value="<?php echo $posiible_complication; ?>" />
                    <?php } ?>
                </datalist>

            </div>
        </div>
    </div>
</div>



<div class="well" style="background-color: #f9fcf9;">
    <b>Complication Notes</b>
    <div class="row">
        <div class="col-md-12">
            <div class="form-group label-floating">
                <label class="control-label">Description</label>
                <textarea cols="40" rows="5" name="description_complication"
                    class="form-control textarea_tinymce"><?php   echo strip_tags($row_complications['complication_notes'],'<sub><sup><strong><span><em><p>')   ; ?></textarea>
            </div>
        </div>
    </div>

</div>
<div class="well" style="background-color: #f9fcf9;">
    <b>Possible Cause</b>
    <div class="row">
        <div class="col-md-12">
            <div class="form-group label-floating">
                <label class="control-label">Description</label>
                <textarea cols="40" rows="5" name="description_possible_cause"
                    class="form-control textarea_tinymce"><?php echo   strip_tags($row_complications['possible_cause'],'<sub><sup><strong><span><em><p>')   ;?></textarea>
            </div>
        </div>
    </div>

</div>
<div class="well" style="background-color: #f9fcf9;">
    <b>Management</b>
    <div class="row">
        <div class="col-md-12">
            <div class="form-group label-floating">
                <label class="control-label">Description</label>
                <textarea cols="40" rows="5" name="description_management"
                    class="form-control textarea_tinymce"><?php echo    strip_tags($row_complications['management'],'<sub><sup><strong><span><em><p>') ?></textarea>
            </div>
        </div>
    </div>

</div>
<div class="well" style="background-color: #f9fcf9;">
    <div class="row">
        <div class="col-md-6">
            <div class="form-group label-floating">
                <label class="control-label">Link</label>
                <input type="text" name="link_complication" class="form-control"
                    value="<?php echo $row_complications['link']; ?>">
            </div>
        </div>

        <div class="col-md-6">
            <div class="form-group label-floating">
                <label class="control-label">Link Word</label>
                <input type="text" name="link_word_complication" class="form-control"
                    value="<?php echo $row_complications['link_word']; ?>">
            </div>
        </div>
    </div>
</div>

<div class="well" style="background-color: #f9fcf9;">
    <div class="row">
        <div class="col-md-6">
            <div><br>
                <label>Select Image</label>
                <input type="file" id="note_photo_edit" name="note_photo_edit"
                    onchange="readURL(this,'edit_img_view','delete_icon_image_note','undo_icon_image_note');">
                <input type="hidden" name="old_note_image" id="old_note_image"
                    value="<?php echo $row_complications['image']; ?>">
                <input type="hidden" name="new_note_image" id="new_note_image"
                    value="<?php echo $row_complications['image']; ?>">
                <img src="<?php echo $row_complications['image']; ?>" width="100px" id="edit_img_view">
                <?php if($row_complications['image']!=="../images/No_Image.png"){?>
                <a onclick="delete_image('edit_img_view','new_note_image','delete_icon_image_note');"
                    id="delete_icon_image_note"><i class='fa fa-trash' style='color:red'></i></a>
                <a onclick="reset_image_fnc('old_note_image','edit_img_view','undo_icon_image_note','delete_icon_image_note','note_photo_edit');"
                    style="display:none;" id="undo_icon_image_note"><i class='fa fa-undo' style='color:black'></i></a>

                <?php } ?>

            </div>
        </div>
        <div class="col-md-6">
            <div class="form-group label-floating">
                <label class="control-label">Photo Tag</label>
                <input type="text" id="note_photo_tag" name="note_photo_tag" class="form-control" value=""
                    value="<?php echo $row_complications['image_tag']; ?>">
            </div>
        </div>
    </div>
</div>



<?php
            }
}
      ?>





<!-- delete image  -->