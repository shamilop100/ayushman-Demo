 
<?php
include "../../session_manager.php";
session_validation(array(ADMIN_ROLE_ID));

$suppliments_id=$_SESSION['suppliments_id'];
include("php_functions_suppliments.php");
include("../../../dbConnect.php");
 
include("../../function_logs.php");

?>






<!-- this section for adding dosage  -->





<?php
 
if(isset($_POST['btn_Add_dosage_form'])){


    // 1. insert into suppliments___dosage_forms_single


    $stmt_insert____dosage_form = $con->prepare("INSERT INTO suppliments___dosage_forms_single ( suppl_id,brand_name,content_specifications,company,dosage_form,form_used,roa,dosage) VALUES (?, ?,?, ?, ?, ?, ? , ?)");
    $stmt_insert____dosage_form->bind_param("isssssss",$suppliments_id,$dosage_brand_name,$dosage_content_sp,$dosage_company,
    $dosage_form,$dosage_form_used,$dosage_roa,$dosage_dosage);


    $dosage_brand_name=$_POST['dosage_brand_name'];
    $dosage_content_sp=$_POST['dosage_content_sp'];
    $dosage_company=$_POST['dosage_company'];
    $dosage_form=$_POST['dosage_form'];
    $dosage_form_used=$_POST['dosage_form_used'];
    $dosage_roa=$_POST['dosage_roa'];
    $dosage_dosage=$_POST['dosage_dosage'];

    
    
 
    
    $stmt_insert____dosage_form->execute();

    // 2. get last inserted id
	 $food_form_insert_id = $stmt_insert____dosage_form->insert_id;
	 
   // insert into logs
   if($stmt_insert____dosage_form){
    echo logs("SUPPLIMENTS","DOSAGE FORM","ADD","suppliments___dosage_forms_single",$food_form_insert_id);
    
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
   move_uploaded_file($file_tmp1,"../images/Dosage_Forms/".$file_name1);
   $photo_general="../images/Dosage_Forms/".$file_name1;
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
	$ref_table_name = "suppliments___dosage_forms_single";
	$context = "DOSAGE FORM SINGLE";
	if($note_link!='' && $note_link_word!=''){
	$prepared_note_description = prepare_notes_with_link($note_description,$note_link_word,$note_link);
	}
	else{
		$prepared_note_description = $note_description;
	}
	$stmt_notes_general = $con->prepare("INSERT INTO suppliments___note (heading, notes,link, link_word, photo_tag , ref_id, ref_tableName, context, photo) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)");
	$stmt_notes_general->bind_param("sssssisss", $note_heading,$prepared_note_description,$note_link,$note_link_word,$note_photo_tag,$ref_id,$ref_table_name,$context,$photo_general);
	
$stmt_notes_general->execute();

$food_form_insert_id = $stmt_notes_general->insert_id;
	 
// insert into logs
if($stmt_notes_general){
 echo logs("SUPPLIMENTS","DOSAGE FORM NOTES","ADD","suppliments___note",$photo_general);
 
 }

header('Location: ../front_end/add_suppliments.php?id='.$suppliments_id.'#dosage_single');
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
   move_uploaded_file($file_tmp1,"../images/Dosage_Forms/".$file_name1);
   $photo_general="../images/Dosage_Forms/".$file_name1;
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


// 4 update in to suppliments___dosage_forms_single
 


$dosage_brand_name=$_POST['dosage_brand_name'];
$dosage_content_sp=$_POST['dosage_content_sp'];
$dosage_company=$_POST['dosage_company'];
$dosage_form=$_POST['dosage_form'];
$dosage_form_used=$_POST['dosage_form_used'];
$dosage_roa=$_POST['dosage_roa'];
$dosage_dosage=$_POST['dosage_dosage'];
$doasage_form_id=$_POST['doasage_form_id'];


$stmt_suppliments___dosage_forms_single = $con->prepare("UPDATE suppliments___dosage_forms_single SET 	brand_name=?, content_specifications=?,company=?,dosage_form=?,form_used=?,roa=?,dosage=? WHERE id = ?");
$stmt_suppliments___dosage_forms_single->bind_param("sssssssi",$dosage_brand_name,$dosage_content_sp, $dosage_company,$dosage_form,$dosage_form_used,$dosage_roa,$dosage_dosage,$doasage_form_id);
$stmt_suppliments___dosage_forms_single->execute();

// insert into logs
if($stmt_suppliments___dosage_forms_single){
	echo logs("SUPPLIMENTS","DOSAGE FORM","EDIT","suppliments___dosage_forms_single",$doasage_form_id);
	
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

$stmt_update_part_used_notes = $con->prepare("UPDATE suppliments___note SET heading = ?,notes = ?,	link = ?,		link_word = ?,		photo = ?,	photo_tag = ? WHERE id = ?");
$stmt_update_part_used_notes->bind_param("ssssssi", $note_heading,$prepared_note_description,$note_link,$note_link_word,$note_photo_edit,$note_photo_tag,$notes_id);
$stmt_update_part_used_notes->execute();

// insert into logs
if($stmt_update_part_used_notes){
	echo logs("SUPPLIMENTS","DOSAGE FORM NOTES","EDIT","suppliments___note",$notes_id);
	
	}

header('Location: ../front_end/add_suppliments.php?id='.$suppliments_id.'#dosage_single');
return;

}

?>



<!-- /section for delete detailes of dosage form -->

<?php
if(isset($_GET['del_id'])){
	
	 
	//  delete from suppliments___dosage_forms_single
	$stmt_delte_suppliments___dosage_forms_single= $con->prepare("DELETE FROM suppliments___dosage_forms_single WHERE id = ?");
$stmt_delte_suppliments___dosage_forms_single->bind_param("i", $_GET['del_id']);
$stmt_delte_suppliments___dosage_forms_single->execute();


// insert into logs
if($stmt_delte_suppliments___dosage_forms_single){
	echo logs("SUPPLIMENTS","DOSAGE FORM","DELETE","suppliments___dosage_forms_single",$_GET['del_id']);
	
	}

$stmt_delte_suppliments___dosage_forms_single->close();


// delete from notes
$stmt_delte_natural_content_notes= $con->prepare("DELETE FROM suppliments___note WHERE ref_id = ? and ref_tableName=? and context=?");
$stmt_delte_natural_content_notes->bind_param("iss", $_GET['del_id'],$table,$context);

$table="suppliments___dosage_forms_single";
$context="DOSAGE FORM SINGLE";
 
$stmt_delte_natural_content_notes->execute();

// insert into logs
if($stmt_delte_natural_content_notes){
	echo logs("SUPPLIMENTS","DOSAGE FORM","DELETE","suppliments___note","");
	
	}

$stmt_delte_natural_content_notes->close();
	 
header('Location: ../front_end/add_suppliments.php?id='.$suppliments_id.'#dosage_single');
				return;
	
}

?>