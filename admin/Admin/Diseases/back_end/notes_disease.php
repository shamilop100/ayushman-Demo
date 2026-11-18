<!--functions for insert description of general suppliments-->
<?php
// include("php_functions_modality.php");
if(isset($_POST['Add_note_detailes_general'])){
	include("../../../dbConnect.php");


	
	$image_folderName=$_POST['image_folderName'];
	session_start();
	if(!empty($_FILES['note_photo']['name']))
			{
		//get file name from text box
		  $file_name1 = $_FILES['note_photo']['name'];
		//get file extension
			$imageFileType = strtolower(pathinfo($file_name1,PATHINFO_EXTENSION));
			
		//time stamp for appending
	 	$timeStamp=time();
//		random number for appending
		$random_number=rand(1,10000000);
		
//		appended file name with extension
	 	$file_name1= $timeStamp.$random_number.".".$imageFileType;
		$file_size1 =$_FILES['note_photo']['size'];
		$file_tmp1 =$_FILES['note_photo']['tmp_name'];
		$file_type1=$_FILES['note_photo']['type'];
		
		if(empty($errors)==true){
			
//			move file to folder
		   move_uploaded_file($file_tmp1,"../images/".$image_folderName."/".$file_name1);
		   $photo_general="../images/".$image_folderName."/".$file_name1;
		}
	}else{
		$photo_general="";
	}
	
	
	
	$note_heading=$_POST['note_heading'];
	$note_description=$_POST['note_description'];
	$note_link=$_POST['note_link'];
	$note_link_word=$_POST['note_link_word'];
	$note_photo_tag=$_POST['note_photo_tag'];
	$ref_id=$_POST['ref_id'];
	$ref_table_name = $_POST['ref_table_name'];
	$context = $_POST['context'];
	if($note_link!='' && $note_link_word!=''){
	$prepared_note_description = prepare_notes_with_link($note_description,$note_link_word,$note_link);
	}
	else{
		$prepared_note_description = $note_description;
	}
	$stmt_notes_general = $con->prepare("INSERT INTO modal___notes (heading, notes,link, link_word, photo_tag , ref_id, ref_tableName, context, photo) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)");
	$stmt_notes_general->bind_param("sssssisss", $note_heading,$prepared_note_description,$note_link,$note_link_word,$note_photo_tag,$ref_id,$ref_table_name,$context,$photo_general);
	
$stmt_notes_general->execute();

$LAST_INSERTED_ID = $stmt_notes_general->insert_id;

   // insert into logs
   if($stmt_notes_general){
 
	$ref_table_name = $_POST['ref_table_name'];
	$context = $_POST['context'];

    echo logs("MODALITY",$context.' DESCRIPTION',"ADD","modal___notes",$LAST_INSERTED_ID);

}
// checking ref table name for angering id

if($ref_table_name=="suppliments___general"){
	$Anchor_id="#general";

}elseif($ref_table_name=="no_table"){
	$Anchor_id="#basic";
}elseif($ref_table_name=="suppliments___medical_uses"){
	$Anchor_id="#medical";
}else{

}

header('Location: ../front_end/add_modalities.php?id='.$_SESSION['modality_id'].$Anchor_id);
				return;

}

 


function create_modal_code_modality($modal_id,$ref_id,$ref_table_name,$context,$image_folderName)
{
	
	 $modal_code = '<div class="modal fade modal-drug" id="'.$modal_id.'">
	<div class="modal-dialog modal-lg">
		<div class="modal-content">

			<div class="container-fluid">
				<div class="row">
					<div class="col-md-12">
						<div class="card">
							<div class="card-header" data-background-color="green">
								<button type="button" class="close" data-dismiss="modal" aria-hidden="true">&times;</button>
								<h4 class="title"> <b> Add Description </b></h4>
							</div>
							<div class="card-content">
								<form method="post" enctype="multipart/form-data" action="../back_end/notes_modal_modality.php">


									<div class="well" style="background-color: #f9fcf9;">
										<div class="row">
											<div class="col-md-12">
												<div class="form-group label-floating">
													<label class="control-label">Heading</label>
													<input type="text"   name="note_heading" class="form-control"  >

												</div>
											</div>
										</div>
									</div>
									<div class="well" style="background-color: #f9fcf9;">
										<div class="row">
											<div class="col-md-12">
												<div class="form-group label-floating">
													<label class="control-label">Description</label>
													<textarea cols="40" rows="5"   name="note_description" class="form-control textarea_tinymce"></textarea>
												</div>
											</div>
										</div>
										<div class="row">
											<div class="col-md-6">
												<div class="form-group label-floating">
													<label class="control-label">Link</label>
													<input type="text"   name="note_link" class="form-control">
												</div>
											</div>

											<div class="col-md-6">
												<div class="form-group label-floating">
													<label class="control-label">Link Word</label>
													<input type="text"   name="note_link_word" class="form-control">
												</div>
											</div>
										</div>
									</div>
									<div class="well" style="background-color: #f9fcf9;">
										<div class="row">
											<div class="col-md-6">
												<div><br>
													<label>Select Image</label>
													<input type="file"   name="note_photo" accept="image/*">
												</div>
											</div>
											<div class="col-md-6">
												<div class="form-group label-floating">
													<label class="control-label">Photo Tag</label>
													<input type="text"   name="note_photo_tag" class="form-control" value="">
												</div>
											</div>
										</div>
									</div>
											
											<input type="hidden" name="ref_table_name" id="ref_table_name" value="'.$ref_table_name.'" />
											<input type="hidden" name="context" id="context" value="'.$context.'" />
									<input type="hidden" name="ref_id" id="ref_id" value="'.$ref_id.'" />
									<input type="hidden" name="image_folderName"   value="'.$image_folderName.'" />
									
									<button type="submit" name="Add_note_detailes_general" class="btn btn-success pull-right"><i class="material-icons ">add</i> Add</button>
								</form></div>
					
						</div>
					</div>
				</div>
			</div>
		</div>
	</div>
</div>';
		 
		 return $modal_code;
}
?>


<!--functions for insert description of general suppliments end-->







<!--functions for edit description of general suppliments-->
<?php
if(isset($_POST['edit_note_detailes_general'])){
	include("../../../dbConnect.php");
	session_start();

	$image_folderName=$_POST['image_folderName'];
	if(!empty($_FILES['note_photo']['name']))
	{
//get file name from text box
  $file_name1 = $_FILES['note_photo']['name'];
//get file extension
	$imageFileType = strtolower(pathinfo($file_name1,PATHINFO_EXTENSION));
	
//time stamp for appending
 $timeStamp=time();
//		random number for appending
$random_number=rand(1,10000000);

//		appended file name with extension
 $file_name1= $timeStamp.$random_number.".".$imageFileType;
$file_size1 =$_FILES['note_photo']['size'];
$file_tmp1 =$_FILES['note_photo']['tmp_name'];
$file_type1=$_FILES['note_photo']['type'];

if(empty($errors)==true){
	
//			move file to folder
   move_uploaded_file($file_tmp1,"../images/".$image_folderName."/".$file_name1);
   $photo_general="../images/".$image_folderName."/".$file_name1;
   if($_POST['old_note_image']!=="../images/No_Image.png"){
   unlink( $_POST['old_note_image'] ); 
}
}
}else if($_POST['new_note_image']!=$_POST['old_note_image']){
	// if the image is deleted the new_image_icon_name != old_note_image
	$photo_general=$_POST['new_note_image'];
	// delete the old image from the file sysytem

	
	unlink( $_POST['old_note_image'] );
	

}else
{
	$photo_general=$_POST['new_note_image'];
}






	$note_heading=$_POST['note_heading'];
	$note_description=$_POST['note_description'];
	$note_link=$_POST['note_link'];
	$note_link_word=$_POST['note_link_word'];
	$note_photo_tag=$_POST['note_photo_tag'];
	$ref_id=$_POST['note_id'];
 

	if($note_link!='' && $note_link_word!=''){
		$prepared_note_description = prepare_notes_with_link($note_description,$note_link_word,$note_link);
		}
		else{
			$prepared_note_description = $note_description;
		}

	$stmt_update_notes = $con->prepare("UPDATE modal___notes SET heading = ?,notes = ?,link = ?,link_word = ?,photo = ?,photo_tag= ? WHERE id = ?");
$stmt_update_notes->bind_param("ssssssi", $note_heading,$prepared_note_description,$note_link,$note_link_word,$photo_general,$note_photo_tag,$ref_id);
$stmt_update_notes->execute();

  // insert into logs
  if($stmt_update_notes){
 
	$ref_table_name = $_POST['ref_table_name'];
	$context = $_POST['context'];

    echo logs("MODALITY",$context.' DESCRIPTION',"EDIT","modal___notes",$ref_id);

}
echo $ref_table_name = $_POST['ref_table_name'];
// checking ref table name for angering id

// checking ref table name for angering id

if($ref_table_name=="suppliments___general"){
	$Anchor_id="#general";

}elseif($ref_table_name=="no_table"){
	$Anchor_id="#basic";
}elseif($ref_table_name=="suppliments___medical_uses"){
	$Anchor_id="#medical";
}else{

}
 
header('Location: ../front_end/add_modalities.php?id='.$_SESSION['modality_id'].$Anchor_id);
				return;
	
}
	?>


<?php

	// delete notes from general in suppliments


if(isset($_GET['del_id_notes_gen'])){
	session_start();
	include("../../../dbConnect.php");
	$del_not_id=$_GET['del_id_notes_gen'] ;
	 
	$select_photo_notes=mysqli_fetch_array(mysqli_query($con, "SELECT photo,ref_tableName FROM modal___notes WHERE id=$del_not_id"));


	if($select_photo_notes['ref_tableName']=="suppliments___general"){
		$Anchor_id="#general";
	
	}else if($select_photo_notes['ref_tableName']=="no_table"){
		$Anchor_id="#basic";
	}else if($select_photo_notes['ref_tableName']=="suppliments___medical_uses"){
		$Anchor_id="#medical";
	}else{
	
	}
	// delete image file from folder
unlink( $select_photo_notes['photo'] ); 



// delete notes from database
	$stmt_delte_name = $con->prepare("DELETE FROM modal___notes WHERE id = ?");
$stmt_delte_name->bind_param("i", $del_not_id);
$stmt_delte_name->execute();
$stmt_delte_name->close();
	 
 


header('Location: ../front_end/add_modalities.php?id='.$_SESSION['modality_id'].$Anchor_id);
				return;
	
}



?>























<!-- modal section for 
	
	Experimental Pharmacology
	Clinical Pharmacology
	Basic Pharmacology
	Pharmacokinetics
	Pharmacodynamics
	Pharmacovigilance
	 -->




<?php

function create_modal_for_pharmacho($modal_id,$ref_id,$ref_table_name,$context,$btn_name,$backend_file_name,$select_box,$heading,$sub_heading=null)
{
	
	 $modal_code_pharmaco = '<div class="modal fade modal-drug" id="'.$modal_id.'">
	<div class="modal-dialog modal-lg">
		<div class="modal-content">

			<div class="container-fluid">
				<div class="row">
					<div class="col-md-12">
						<div class="card">
							<div class="card-header" data-background-color="green">
								<button type="button" class="close" data-dismiss="modal" aria-hidden="true">&times;</button>
								<h4 class="title"> <b> Add '.$heading.' </b></h4>
							</div>
							<div class="card-content">
								<form method="post" enctype="multipart/form-data" action="../back_end/'.$backend_file_name.'.php">

								<div class="well" style="background-color: #f9fcf9;">
								<div class="row">
									<div class="col-md-12">
										<div class="form-group label-floating">
											<label class="control-label"> Main Heading</label>
											 '.$select_box.';

										</div>
									</div>
								</div>
							</div>

							'.$sub_heading.'
									<div class="well" style="background-color: #f9fcf9;">
										<div class="row">
											<div class="col-md-12">
												<div class="form-group label-floating">
													<label class="control-label">Heading</label>
													<input type="text"   name="note_heading" class="form-control" requred>

												</div>
											</div>
										</div>
									</div>
									<div class="well" style="background-color: #f9fcf9;">
										<div class="row">
											<div class="col-md-12">
												<div class="form-group label-floating">
													<label class="control-label">Description</label>
													<textarea cols="40" rows="5"   name="note_description" class="form-control textarea_tinymce"></textarea>
												</div>
											</div>
										</div>
										<div class="row">
											<div class="col-md-6">
												<div class="form-group label-floating">
													<label class="control-label">Link</label>
													<input type="text"   name="note_link" class="form-control">
												</div>
											</div>

											<div class="col-md-6">
												<div class="form-group label-floating">
													<label class="control-label">Link Word</label>
													<input type="text"   name="note_link_word" class="form-control">
												</div>
											</div>
										</div>
									</div>
									<div class="well" style="background-color: #f9fcf9;">
										<div class="row">
											<div class="col-md-6">
												<div><br>
													<label>Select Image</label>
													<input type="file"   name="note_photo" accept="image/*">
												</div>
											</div>
											<div class="col-md-6">
												<div class="form-group label-floating">
													<label class="control-label">Photo Tag</label>
													<input type="text"   name="note_photo_tag" class="form-control" value="">
												</div>
											</div>
										</div>
									</div>
											
											<input type="hidden" name="ref_table_name" id="ref_table_name" value="'.$ref_table_name.'" />
											<input type="hidden" name="context" id="context" value="'.$context.'" />
									<input type="hidden" name="ref_id" id="ref_id" value="'.$ref_id.'" />
									
									<button type="submit" name="'.$btn_name.'" class="btn btn-success pull-right"><i class="material-icons ">add</i> Add</button>
								</form></div>
					
						</div>
					</div>
				</div>
			</div>
		</div>
	</div>
</div>';
		 
		 return $modal_code_pharmaco;
}




function create_modal_for_pharmacho_discription($modal_id,$ref_id,$ref_table_name,$context,$btn_name,$backend_file_name,$select_box,$heading,$sub_heading=null)
{
	
	 $modal_code_pharmaco = '<div class="modal fade modal-drug" id="'.$modal_id.'">
	<div class="modal-dialog modal-lg">
		<div class="modal-content">

			<div class="container-fluid">
				<div class="row">
					<div class="col-md-12">
						<div class="card">
							<div class="card-header" data-background-color="green">
								<button type="button" class="close" data-dismiss="modal" aria-hidden="true">&times;</button>
								<h4 class="title"> <b> Add '.$heading.' </b></h4>
							</div>
							<div class="card-content">
								<form method="post" enctype="multipart/form-data" action="../back_end/'.$backend_file_name.'.php">

								<div class="well" style="background-color: #f9fcf9;">
								<div class="row">
									<div class="col-md-12">
										<div class="form-group label-floating">
											<label class="control-label"> Main Heading</label>
											 '.$select_box.';

										</div>
									</div>
								</div>
							</div>

							
									<div class="well" style="background-color: #f9fcf9;">
										<div class="row">
											<div class="col-md-12">
												<div class="form-group label-floating">
													<label class="control-label">Heading</label>
													<input type="text"   name="note_heading" class="form-control" requred>

												</div>
											</div>
										</div>
									</div>
									<div class="row">
									<div class="col-md-12">
										<div class="form-group label-floating">
											<label class="control-label">Description</label>
											<textarea cols="40" rows="5"    name="description" class="form-control textarea_tinymce"></textarea>
										</div>
									</div>
								</div>
									<div class="well" style="background-color: #f9fcf9;">
										<div class="row">
											<div class="col-md-12">
												<div class="form-group label-floating">
													<label class="control-label">Notes</label>
													<textarea cols="40" rows="5"   name="note_description" class="form-control textarea_tinymce"></textarea>
												</div>
											</div>
										</div>
										<div class="row">
											<div class="col-md-6">
												<div class="form-group label-floating">
													<label class="control-label">Link</label>
													<input type="text"   name="note_link" class="form-control">
												</div>
											</div>

											<div class="col-md-6">
												<div class="form-group label-floating">
													<label class="control-label">Link Word</label>
													<input type="text"   name="note_link_word" class="form-control">
												</div>
											</div>
										</div>
									</div>
									<div class="well" style="background-color: #f9fcf9;">
										<div class="row">
											<div class="col-md-6">
												<div><br>
													<label>Select Image</label>
													<input type="file"   name="note_photo" accept="image/*">
												</div>
											</div>
											<div class="col-md-6">
												<div class="form-group label-floating">
													<label class="control-label">Photo Tag</label>
													<input type="text"   name="note_photo_tag" class="form-control" value="">
												</div>
											</div>
										</div>
									</div>
											
											<input type="hidden" name="ref_table_name" id="ref_table_name" value="'.$ref_table_name.'" />
											<input type="hidden" name="context" id="context" value="'.$context.'" />
									<input type="hidden" name="ref_id" id="ref_id" value="'.$ref_id.'" />
									
									<button type="submit" name="'.$btn_name.'" class="btn btn-success pull-right"><i class="material-icons ">add</i> Add</button>
								</form></div>
					
						</div>
					</div>
				</div>
			</div>
		</div>
	</div>
</div>';
		 
		 return $modal_code_pharmaco;
}
	 ?>