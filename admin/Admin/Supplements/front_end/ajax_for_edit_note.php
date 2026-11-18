
<!-- edit supplay note   -->


<?php 

if(isset($_REQUEST['note_id'])){
		 
	
    include '../../../dbConnect.php';
         $note_id=$_REQUEST['note_id'];

//		selecting data from the table notes using prepaid statement
    
$query_select_notes= $con->prepare("SELECT * FROM suppliments___note where id=? ");
$query_select_notes->bind_param("i", $note_id);
$query_select_notes->execute();
		$result_notes = $query_select_notes->get_result();
				
            while($row_notes = $result_notes->fetch_assoc()) {
                  
 ?>

 	<input type="hidden" name="image_folderName"   value="<?php echo $_REQUEST['image_folder_name']; ?>" />
<input type="hidden" name="note_id" value="<?php echo $row_notes['id']; ?>">
<input type="hidden" name="ref_table_name" value="<?php echo $row_notes['ref_tableName']; ?>">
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





<!-- modal for editing    // Clinical Pharmacology        -->











<?php 


if(isset($_REQUEST['id_of_table_editedmodalEdit_clinical_Pharmacology'])){
    include '../../../dbConnect.php';
 
               $used_id=$_REQUEST['id_of_table_editedmodalEdit_clinical_Pharmacology'];
        

// select for datatlist

$query_select_main_heading = $con->prepare("SELECT DISTINCT main_heading FROM suppliments___clinical_pharmacology ");
$query_select_main_heading->execute();
$result_main_heading = $query_select_main_heading->get_result();


//		selecting data from the table notes using prepaid statement
    
$query_select_Experimental_Pharmacology= $con->prepare("SELECT * FROM suppliments___clinical_pharmacology INNER JOIN suppliments___note ON suppliments___note.ref_id=suppliments___clinical_pharmacology.id WHERE  suppliments___clinical_pharmacology.id=? AND suppliments___note.ref_tableName=? AND suppliments___note.context=?");
$query_select_Experimental_Pharmacology->bind_param("iss", $used_id,$ref_table___clinical,$context_clinical);
$ref_table___clinical="suppliments___clinical_pharmacology";
$context_clinical="CLINICAL PHARMACOLOGY";
$query_select_Experimental_Pharmacology->execute();
		$result_ep = $query_select_Experimental_Pharmacology->get_result();
				
            while($row_ep = $result_ep->fetch_assoc()) {

	 ?>

<form method="post" enctype="multipart/form-data" action="../back_end/backend_clinical_pharmacology.php">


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
    <?php include 'modal_edit_without_form_suppliments.php';  ?>
    <?php
echo generate_names_modal($row_ep['heading'],$row_ep['notes'],$row_ep['link'],$row_ep['link_word'],$row_ep['photo'],$row_ep['photo_tag'],$row_ep['ref_id'],$row_ep['id']);
?>


    <button type="submit" name="edit_clinical_Pharmacology" class="btn btn-success pull-right"><i
            class="material-icons ">add</i>
        Update</button>

</form>

<?php
            }
}
?>




<!-- !-- modal for editing    // Experimental Pharmacology        --> 


<?php 


if(isset($_REQUEST['id_of_table_editedmodalEdit_Experimental_Pharmacology'])){
    include '../../../dbConnect.php';
 
               $used_id=$_REQUEST['id_of_table_editedmodalEdit_Experimental_Pharmacology'];
        
//		selecting data from the table notes using prepaid statement
    
 

$query_select_main_heading = $con->prepare("SELECT DISTINCT main_heading FROM suppliments___experimental_pharmacology ");
$query_select_main_heading->execute();
$result_main_heading = $query_select_main_heading->get_result();


$query_select_Experimental_Pharmacology= $con->prepare("SELECT * FROM suppliments___experimental_pharmacology INNER JOIN suppliments___note ON suppliments___note.ref_id=suppliments___experimental_pharmacology.id WHERE  suppliments___experimental_pharmacology.id=? AND suppliments___note.ref_tableName=? AND suppliments___note.context=?");
$query_select_Experimental_Pharmacology->bind_param("iss", $used_id,$ref_table___experiment,$context_exp);
$ref_table___experiment="suppliments___experimental_pharmacology";
$context_exp="EXPERIMENTAL PHARMACOLOGY";
$query_select_Experimental_Pharmacology->execute();
		$result_ep = $query_select_Experimental_Pharmacology->get_result();
				
            while($row_ep = $result_ep->fetch_assoc()) {

	 ?>

<form method="post" enctype="multipart/form-data" action="../back_end/backend_experimental_pharmacology.php">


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
    <?php include 'modal_edit_without_form_suppliments.php';  ?>
    <?php
echo generate_names_modal($row_ep['heading'],$row_ep['notes'],$row_ep['link'],$row_ep['link_word'],$row_ep['photo'],$row_ep['photo_tag'],$row_ep['ref_id'],$row_ep['id']);
?>


    <button type="submit" name="edit_Experimental_Pharmacology" class="btn btn-success pull-right"><i
            class="material-icons ">add</i>
        Update</button>

</form>

<?php
            }
}
?>








<!-- modal for editing    // Basic Pharmacology        -->


<?php 


if(isset($_REQUEST['id_of_table_editedmodalEdit_basic_Pharmacology'])){
    include '../../../dbConnect.php';
 
               $used_id=$_REQUEST['id_of_table_editedmodalEdit_basic_Pharmacology'];
        
//		selecting data from the table notes using prepaid statement
    
$query_select_Experimental_Pharmacology= $con->prepare("SELECT * FROM suppliments___basic_pharmacology INNER JOIN suppliments___note ON suppliments___note.ref_id=suppliments___basic_pharmacology.id WHERE  suppliments___basic_pharmacology.id=? AND suppliments___note.ref_tableName=? AND suppliments___note.context=?");
$query_select_Experimental_Pharmacology->bind_param("iss", $used_id,$ref_table___basic,$context_basic);
$ref_table___basic="suppliments___basic_pharmacology";
$context_basic="BASIC PHARMACOLOGY";
$query_select_Experimental_Pharmacology->execute();
		$result_ep = $query_select_Experimental_Pharmacology->get_result();
				
            while($row_ep = $result_ep->fetch_assoc()) {

	 ?>

<form method="post" enctype="multipart/form-data" action="../back_end/backend_basic_pharmacology.php">


    <input type="hidden" name="edit_id" value="<?php echo $row_ep['ref_id']; ?>">

    <div class="well" style="background-color: #f9fcf9;">
        <div class="row">
            <div class="col-md-12">
                <div class="form-group label-floating">
                    <label class="control-label"> Main Heading</label>
                    <select class="form-control" name="main_heading">
                        <option value="<?php echo $row_ep['index_sort']; ?>"><?php echo $row_ep['main__heading']; ?>
                        </option>
                        <option value=0>General Details </option>
                        <option value=1>Therapeutic Category </option>
                        <option value=2>Dosage </option>
                        <option value=3>Routes Of Administration </option>


                    </select>




                </div>
            </div>
        </div>
    </div>
    <?php include 'modal_edit_without_form_suppliments.php';  ?>
    <?php
echo generate_names_modal($row_ep['heading'],$row_ep['notes'],$row_ep['link'],$row_ep['link_word'],$row_ep['photo'],$row_ep['photo_tag'],$row_ep['ref_id'],$row_ep['id']);
?>


    <button type="submit" name="edit_basic_Pharmacology" class="btn btn-success pull-right"><i
            class="material-icons ">add</i>
        Update</button>

</form>

<?php
            }
}
?>




<!-- modal for editing   Pharmacokinetics        -->





<?php 


if(isset($_REQUEST['id_of_table_editedmodalEdit_Pharmacokinetics'])){
    include '../../../dbConnect.php';
 
                $used_id=$_REQUEST['id_of_table_editedmodalEdit_Pharmacokinetics'];
        
//		selecting data from the table notes using prepaid statement
    
$query_select_Experimental_Pharmacology= $con->prepare("SELECT * FROM suppliments___pharmacokinetics INNER JOIN suppliments___note ON suppliments___note.ref_id=suppliments___pharmacokinetics.id WHERE  suppliments___pharmacokinetics.id=? AND suppliments___note.ref_tableName='suppliments___pharmacokinetics' AND suppliments___note.context='PHARMACOKINETICS'");
$query_select_Experimental_Pharmacology->bind_param("i", $used_id);
$query_select_Experimental_Pharmacology->execute();
		$result_ep = $query_select_Experimental_Pharmacology->get_result();
				
            while($row_ep = $result_ep->fetch_assoc()) {

	 ?>

<form method="post" enctype="multipart/form-data" action="../back_end/backend_Pharmacokinetics.php">


    <input type="hidden" name="edit_id" value="<?php echo $row_ep['ref_id']; ?>">

    <div class="well" style="background-color: #f9fcf9;">
        <div class="row">
            <div class="col-md-12">
                <div class="form-group label-floating">
                    <label class="control-label"> Main Heading</label>
                    <select class="form-control" name="main_heading">
                        <option value="<?php echo $row_ep['index_sort']; ?>"><?php echo $row_ep['main_heading']; ?>
                        </option>
                        <option value="0">Absorption</option>
                        <option value="1">Bio Availability</option>
                        <option value="2">Distribution</option>
                        <option value="3">Plasma Protien Binding</option>
                        <option value="4">Biotransformation</option>
                        <option value="5">Effect of First Pass Metabolism</option>
                        <option value="6">Localization/Storage</option>
                        <option value="7">Excertion</option>
                        <option value="8">Drug Clearence</option>
                        <option value="9">Plasma Half Life(t 1/2)</option>


                    </select>




                </div>
            </div>
        </div>
    </div>
    <?php include 'modal_edit_without_form_suppliments.php';  ?>
    <?php
echo generate_names_modal($row_ep['heading'],$row_ep['notes'],$row_ep['link'],$row_ep['link_word'],$row_ep['photo'],$row_ep['photo_tag'],$row_ep['ref_id'],$row_ep['id']);
?>


    <button type="submit" name="edit_Pharmacokinetics" class="btn btn-success pull-right"><i
            class="material-icons ">add</i>
        Update</button>

</form>

<?php
            }
}
?>





<!-- modal for editing   Pharmacodynamics        -->





<?php 


if(isset($_REQUEST['id_of_table_editedmodalEdit_Pharmacodynamics'])){
    include '../../../dbConnect.php';
 
               $used_id=$_REQUEST['id_of_table_editedmodalEdit_Pharmacodynamics'];
        
//		selecting data from the table notes using prepaid statement
    
$query_select_Experimental_Pharmacology= $con->prepare("SELECT * FROM suppliments___pharmacodynamics INNER JOIN suppliments___note ON suppliments___note.ref_id=suppliments___pharmacodynamics.id WHERE  suppliments___pharmacodynamics.id=? AND suppliments___note.ref_tableName=? AND suppliments___note.context=?");
$query_select_Experimental_Pharmacology->bind_param("iss", $used_id,$ref_table___dynamics,$context_dynamics);

$ref_table___dynamics="suppliments___pharmacodynamics";
$context_dynamics="PHARMACODYNAMICS";
$query_select_Experimental_Pharmacology->execute();
		$result_ep = $query_select_Experimental_Pharmacology->get_result();
				
            while($row_ep = $result_ep->fetch_assoc()) {

	 ?>

<form method="post" enctype="multipart/form-data" action="../back_end/backend_Pharmacodynamics.php">


    <input type="hidden" name="edit_id" value="<?php echo $row_ep['ref_id']; ?>">

    <div class="well" style="background-color: #f9fcf9;">
        <div class="row">
            <div class="col-md-12">
                <div class="form-group label-floating">
                    <label class="control-label"> Main Heading</label>
                    <select class="form-control" name="main_heading">
                        <option value="<?php echo $row_ep['index_sort']; ?>"><?php echo $row_ep['main_heading']; ?>
                        </option>
                        <option value="0">Mechanism of Action</option>
                        <option value="1">Site Therapeutic Action</option>
                        <option value="2">Onset of Action</option>
                        <option value="3">Dose-Response Relationship</option>
                        <option value="4">Physiological Effects</option>
                        <option value="5">Relative Efficiency and Potency</option>
                        <option value="6">Drug Interactions</option>
                        <option value="7">Food Interaction</option>
                        <option value="8">Duration of Action</option>
                        <option value="9">Time of Peak Action</option>
                        <option value="10">Frequency of Administration</option>
                        <option value="11">Factors Modifying the Drug Action</option>
                        <option value="12">Duration of Use</option>


                    </select>




                </div>
            </div>
        </div>
    </div>

    <div class="well" style="background-color: #f9fcf9;">
        <div class="row">
            <div class="col-md-12">
                <div><br>
                    <label>Sub Heading</label>




                    <input type="text" name="Sub_heading_experimental_prm" class="form-control"
                        value="<?php echo $row_ep['sub_heading']; ?>">

                </div>
            </div>

        </div>
    </div>
    <?php include 'modal_edit_without_form_suppliments.php';  ?>
    <?php
echo generate_names_modal($row_ep['heading'],$row_ep['notes'],$row_ep['link'],$row_ep['link_word'],$row_ep['photo'],$row_ep['photo_tag'],$row_ep['ref_id'],$row_ep['id']);
?>


    <button type="submit" name="edit_Pharmacodynamics" class="btn btn-success pull-right"><i
            class="material-icons ">add</i>
        Update</button>

</form>

<?php
            }
}
?>




<!-- modal for editing   Pharmacovigilance        -->



<?php 


if(isset($_REQUEST['id_of_table_editedmodalEdit_Pharmacovigilance'])){
    include '../../../dbConnect.php';
 
               $used_id=$_REQUEST['id_of_table_editedmodalEdit_Pharmacovigilance'];
        
//		selecting data from the table notes using prepaid statement
    
$query_select_Experimental_Pharmacology= $con->prepare("SELECT * FROM suppliments___pharmacovigilance INNER JOIN suppliments___note ON suppliments___note.ref_id=suppliments___pharmacovigilance.id WHERE  suppliments___pharmacovigilance.id=? AND suppliments___note.ref_tableName=? AND suppliments___note.context=?");
$query_select_Experimental_Pharmacology->bind_param("iss", $used_id,$ref_table___vigal,$context_vigal);

$ref_table___vigal="suppliments___pharmacovigilance";
$context_vigal="PHARMACOVIGILANCE";
$query_select_Experimental_Pharmacology->execute();
		$result_ep = $query_select_Experimental_Pharmacology->get_result();
				
            while($row_ep = $result_ep->fetch_assoc()) {

	 ?>

<form method="post" enctype="multipart/form-data" action="../back_end/backend_Pharmacovigilance.php">


    <input type="hidden" name="edit_id" value="<?php echo $row_ep['ref_id']; ?>">

    <div class="well" style="background-color: #f9fcf9;">
        <div class="row">
            <div class="col-md-12">
                <div class="form-group label-floating">
                    <label class="control-label"> Main Heading</label>
                    <select class="form-control" name="main_heading" required>
                        <option value="<?php echo $row_ep['index_sort']; ?>"><?php echo $row_ep['main_heading']; ?>
                        </option>
                        <option value="0">Side Effects</option>
                        <option value="1">Other Adverse Drug Reaction(ADR)</option>
                        <option value="2">Toxicity / Over dose</option>
                        <option value="3">Contraindicated in (Diseases or Symptoms)</option>
                        <option value="4">Contraindicated with (Other Medicine)</option>
                        <option value="5">Precautions /Warning (in Diseases)</option>
                        <option value="6">Precautions /Warning (with Other Medicines)</option>
                        <option value="7">Pregnancy Category</option>
                        <option value="8">Breast Feeding Category</option>
                        <option value="9">Elderly/Pediatric Use</option>


                    </select>




                </div>
            </div>
        </div>
    </div>
    <div class="well" style="background-color: #f9fcf9;">
        <div class="row">
            <div class="col-md-12">
                <div><br>
                    <label>Sub Heading</label>




                    <input type="text" name="Sub_heading_pharmacov" class="form-control"
                        value="<?php echo $row_ep['sub_heading']; ?>">

                </div>
            </div>

        </div>
    </div>
    <?php include 'modal_edit_without_form_suppliments.php';  ?>
    <?php
echo generate_names_modal($row_ep['heading'],$row_ep['notes'],$row_ep['link'],$row_ep['link_word'],$row_ep['photo'],$row_ep['photo_tag'],$row_ep['ref_id'],$row_ep['id']);
?>


    <button type="submit" name="edit_Pharmacovigilance" class="btn btn-success pull-right"><i
            class="material-icons ">add</i>
        Update</button>

</form>

<?php
            }
}
?>
 




