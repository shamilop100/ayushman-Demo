 
<?php
include "../../session_manager.php";
session_validation(array(ADMIN_ROLE_ID));

$formula_id=$_SESSION['formula_id'];
include("php_functions_for.php");
include("../../../dbConnect.php");
 
include("../../function_logs.php");

?>






<!-- this section for adding dosage for -->





<?php
 
if(isset($_POST['btn_Add_dosage_form'])){


    // 1. insert into for___dosage_form


    $stmt_insert____dosage_form = $con->prepare("INSERT INTO for___dosage_form ( for_id,name,company,dosage_form_under,doasge_form_name,roa,dosage) VALUES (?, ?,?, ?, ?, ?, ?)");
    $stmt_insert____dosage_form->bind_param("issssss",$formula_id,$dosage_name,$dosage_company,$dosage_form_under,$dosage_name_som,$dosage_roa,$dosage_dosage);


    $dosage_name=$_POST['dosage_name'];
    $dosage_company=$_POST['dosage_company'];
	$dosage_form_under=$_POST['dosage_form_under'];
	$dosage_name_som=$_POST['dosage_name_som'];
    $dosage_roa=$_POST['dosage_roa'];
    $dosage_dosage=$_POST['dosage_dosage'];
    
 
    
    $stmt_insert____dosage_form->execute();

    // 2. get last inserted id
	 $food_form_insert_id = $stmt_insert____dosage_form->insert_id;
	 
	      // insert into logs
if($stmt_insert____dosage_form){
	echo logs("FORMULA","DOSAGE FORM","ADD","for___dosage_form",$food_form_insert_id);

}
    // 3. insert notes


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
   move_uploaded_file($file_tmp1,"../images/Dosage/".$file_name1);
   $photo_general="../images/Dosage/".$file_name1;
}
}else{
 $photo_general="../images/No_Image.png";
}

    $note_heading=$_POST['note_heading'];
	$note_description=$_POST['note_description'];
	$note_link=$_POST['note_link'];
	$note_link_word=$_POST['note_link_word'];
	$note_photo_tag=$_POST['note_photo_tag'];
	$ref_id=$food_form_insert_id;
	$ref_table_name = "for___dosage_form";
	$context = "DOSAGE FORMS";
	if($note_link!='' && $note_link_word!=''){
	$prepared_note_description = prepare_notes_with_link($note_description,$note_link_word,$note_link);
	}
	else{
		$prepared_note_description = $note_description;
	}
	$stmt_notes_general = $con->prepare("INSERT INTO for___notes (heading, notes,link, link_word, photo_tag , ref_id, ref_tableName, context, photo) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)");
	$stmt_notes_general->bind_param("sssssisss", $note_heading,$prepared_note_description,$note_link,$note_link_word,$note_photo_tag,$ref_id,$ref_table_name,$context,$photo_general);
	
$stmt_notes_general->execute();

$LAST_ID = $stmt_notes_general->insert_id;
	 
// insert into logs
if($stmt_notes_general){
echo logs("FORMULA","DOSAGE FORM NOTES","ADD","for___notes",$LAST_ID);

}

header('Location: ../front_end/add_formulas.php?id='.$formula_id.'#dosage_single');
return;

    
}

?>







<!-- section for editing the dosage form -->




<?php
if(isset($_POST['edit_dosage_form'])){
 
    


//    1 . check image is empty or 



//  2 .if file is chenged then get file from input feild
if(!empty($_FILES['note_photo_edit']['name']))
	{
//get file name from input field
  $file_name1 = $_FILES['note_photo_edit']['name'];
//get file extension
	$imageFileType = strtolower(pathinfo($file_name1,PATHINFO_EXTENSION));
	
//time stamp for appending
 $timeStamp=time();
//		random number for appending
$random_number=rand(1,10000000);

//		appended file name with extension
 $file_name1= $timeStamp.$random_number.".".$imageFileType;
$file_size1 =$_FILES['note_photo_edit']['size'];
$file_tmp1 =$_FILES['note_photo_edit']['tmp_name'];
$file_type1=$_FILES['note_photo_edit']['type'];

if(empty($errors)==true){
	
//			move file to folder
   move_uploaded_file($file_tmp1,"../images/Dosage/".$file_name1);
   $photo_general="../images/Dosage/".$file_name1;
if($_POST['old_note_image']!=="../images/No_Image.png"){
	unlink( $_POST['old_note_image'] ); 
}
   

   
}
}else if($_POST['new_note_image']!=$_POST['old_note_image']){
	// if the image is deleted the new_note_image != old_note_image
	$photo_general=$_POST['new_note_image'];
	// delete the old image from the file sysytem
	unlink( $_POST['old_note_image'] );

}else
{
    // 3 . else continue with old image

	$photo_general=$_POST['new_note_image'];
}


// 4 update in to for___dosage_form
 
$dosage_name=$_POST['dosage_name'];
$dosage_company=$_POST['dosage_company'];
$dosage_form_under=$_POST['dosage_form_under'];
$dosage_name_som=$_POST['dosage_name_som'];
$dosage_roa=$_POST['dosage_roa'];
$dosage_dosage=$_POST['dosage_dosage'];

  $formula_ids=$_POST['formula_id'];


$stmt_for___dosage_form = $con->prepare("UPDATE for___dosage_form SET 	name=?,company=?,dosage_form_under=?,doasge_form_name=?,roa=?,dosage=? WHERE id = ?");
$stmt_for___dosage_form->bind_param("ssssssi", $dosage_name,$dosage_company,$dosage_form_under,$dosage_name_som,$dosage_roa,$dosage_dosage,$formula_id);
$stmt_for___dosage_form->execute();


// insert into logs
if($stmt_for___dosage_form){
	echo logs("FORMULA","DOSAGE FORM","EDIT","for___dosage_form",$formula_ids);
	
	}
	

// 5 . update into notes


$note_heading=$_POST['note_heading'];
$note_description=$_POST['note_description'];
$note_link=$_POST['note_link'];
$note_link_word=$_POST['note_link_word'];
$note_photo_edit=$photo_general;
$note_photo_tag=$_POST['note_photo_tag'];


$notes_id=$_POST['notes_id'];
if($note_link!='' && $note_link_word!=''){
	$prepared_note_description = prepare_notes_with_link($note_description,$note_link_word,$note_link);
	}
else{
		$prepared_note_description = $note_description;
	}

$stmt_update_part_used_notes = $con->prepare("UPDATE for___notes SET heading = ?,notes = ?,	link = ?,		link_word = ?,		photo = ?,	photo_tag = ? WHERE id = ?");
$stmt_update_part_used_notes->bind_param("ssssssi", $note_heading,$prepared_note_description,$note_link,$note_link_word,$note_photo_edit,$note_photo_tag,$notes_id);
$stmt_update_part_used_notes->execute();

// insert into logs
if($stmt_update_part_used_notes){
	echo logs("FORMULA","DOSAGE FORM NOTES","EDIT","for___notes",$notes_id);
	
	}

header('Location: ../front_end/add_formulas.php?id='.$formula_id.'#dosage_single');
return;

}

?>



<!-- /section for delete detailes of dosage form -->

<?php
if(isset($_GET['del_id'])){
	
	 
	//  delete from for___dosage_form
	$stmt_delte_for___dosage_form= $con->prepare("DELETE FROM for___dosage_form WHERE id = ?");
$stmt_delte_for___dosage_form->bind_param("i", $_GET['del_id']);
$stmt_delte_for___dosage_form->execute();

// insert into logs
if($stmt_delte_for___dosage_form){
	echo logs("FORMULA","DOSAGE FORM","DELETE","for___dosage_form",$_GET['del_id']);
	
	}

$stmt_delte_for___dosage_form->close();


// delete from notes
$stmt_delte_natural_content_notes= $con->prepare("DELETE FROM for___notes WHERE ref_id = ? and ref_tableName=? and context=?");
$stmt_delte_natural_content_notes->bind_param("iss", $_GET['del_id'],$table,$context);

$table="for___dosage_form";
$context="DOSAGE FORMS";
 
$stmt_delte_natural_content_notes->execute();

// insert into logs
if($stmt_delte_natural_content_notes){
	echo logs("FORMULA","DOSAGE FORM NOTES","DELETE","for___notes","");
	
	}

$stmt_delte_natural_content_notes->close();
	 
header('Location: ../front_end/add_formulas.php?id='.$formula_id.'#dosage_single');
				return;
	
}

?>