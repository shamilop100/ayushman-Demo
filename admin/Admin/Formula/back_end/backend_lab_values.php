 


<?php
include "../../session_manager.php";
session_validation(array(ADMIN_ROLE_ID));

$formula_id=$_SESSION['formula_id'];
include("php_functions_for.php");
include("../../../dbConnect.php");
 
include("../../function_logs.php");

?>






<!-- this section for adding natural content detailes -->





<?php
 
if(isset($_POST['btn_Add_lab_values'])){


    // 1. insert into for___lab_values


    $stmt_insert_for___lab_values= $con->prepare("INSERT INTO for___lab_values (	for_id,type,test_for,test_name,refrence_value,index_sort) VALUES (?, ?, ?, ?, ?, ? )");
    $stmt_insert_for___lab_values->bind_param("issssi", $formula_id,$lab_values_type,$lab_values_test_for,$lab_values_test_name,$lab_values_Reference_Value,$index_order);


	$lab_values_type=$_POST['lab_values_type'];
	if($lab_values_type=="Physical Test"){
		$index_order=0;
	}else if($lab_values_type=="Chemical Test"){
		$index_order=1;
	}else if($lab_values_type=="Heavy Metal Test"){
		$index_order=2;
	}else if($lab_values_type=="Microscopic Test"){
		$index_order=3;
	}else if($lab_values_type=="Bacteriological Test"){
		$index_order=4;
	}else if($lab_values_type=="Test for Pesticides"){
		$index_order=5;
	}else if($lab_values_type=="Chromatographic Fingerprinting Test"){
		$index_order=6;
	}else{
		$index_order=7;
	}



   
    $lab_values_test_for=$_POST['lab_values_test_for'];
    $lab_values_test_name=$_POST['lab_values_test_name'];
    $lab_values_Reference_Value=$_POST['lab_values_Reference_Value'];
   
    
    $stmt_insert_for___lab_values->execute();

    // 2. get last inserted id
	 $lab_values_insert_id = $stmt_insert_for___lab_values->insert_id;
	 
	      // insert into logs
		  if($stmt_insert_for___lab_values){
			echo logs("FORMULA","LAB VALUES","ADD","for___lab_values",$lab_values_insert_id);
		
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
   move_uploaded_file($file_tmp1,"../images/Lab_Values/".$file_name1);
   $photo_general="../images/Lab_Values/".$file_name1;
}
}else{
 $photo_general="../images/No_Image.png";
}

    $note_heading=$_POST['note_heading'];
	$note_description=$_POST['note_description'];
	$note_link=$_POST['note_link'];
	$note_link_word=$_POST['note_link_word'];
	$note_photo_tag=$_POST['note_photo_tag'];
	$ref_id=$lab_values_insert_id;
	$ref_table_name = "for___lab_values";
	$context = "LAB VALUES";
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
  echo logs("FORMULA","LAB VALUES NOTES","ADD","for___notes",$LAST_ID);

}

header('Location: ../front_end/add_formulas.php?id='.$formula_id.'#heavy');
return;

    
}

?>







<!-- section for editing the natural contetnt detailes -->




<?php
if(isset($_POST['edit_lab_values'])){
 
    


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
   move_uploaded_file($file_tmp1,"../images/Lab_Values/".$file_name1);
   $photo_general="../images/Lab_Values/".$file_name1;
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


// 4 update in to for___lab_values

$lab_values_type=$_POST['lab_values_type'];


if($lab_values_type=="Physical Test"){
	$index_order=0;
}else if($lab_values_type=="Chemical Test"){
	$index_order=1;
}else if($lab_values_type=="Heavy Metal Test"){
	$index_order=2;
}else if($lab_values_type=="Microscopic Test"){
	$index_order=3;
}else if($lab_values_type=="Bacteriological Test"){
	$index_order=4;
}else if($lab_values_type=="Test for Pesticides"){
	$index_order=5;
}else if($lab_values_type=="Chromatographic Fingerprinting Test"){
	$index_order=6;
}else{
	$index_order=7;
}
 
$lab_values_test_for=$_POST['lab_values_test_for'];
$lab_values_test_name=$_POST['lab_values_test_name'];
$lab_values_Reference_Value=$_POST['lab_values_Reference_Value'];
$lab_values_id=$_POST['lab_values_id'];


$stmt_update_for___lab_values = $con->prepare("UPDATE for___lab_values SET type = ?,test_for = ?,test_name = ?,refrence_value=?,index_sort=? WHERE id = ?");
$stmt_update_for___lab_values->bind_param("ssssii",$lab_values_type,$lab_values_test_for,$lab_values_test_name,$lab_values_Reference_Value,$index_order,$lab_values_id);
$stmt_update_for___lab_values->execute();

// insert into logs
if($stmt_update_for___lab_values){
	echo logs("FORMULA","LAB VALUES","EDIT","for___lab_values",$lab_values_id);
  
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
	echo logs("FORMULA","LAB VALUES NOTES","EDIT","for___notes",$notes_id);
  
  }

header('Location: ../front_end/add_formulas.php?id='.$formula_id.'#heavy');
return;

}

?>



<!-- /section for delete detailes important_formulations -->

<?php
if(isset($_GET['del_id'])){
	
	 
	//  delete from for___lab_values
	$stmt_delte_= $con->prepare("DELETE FROM for___lab_values WHERE id = ?");
$stmt_delte_->bind_param("i", $_GET['del_id']);
$stmt_delte_->execute();

// insert into logs
if($stmt_delte_){
	echo logs("FORMULA","LAB VALUES","DELETE","for___lab_values",$_GET['del_id']);
  
  }

$stmt_delte_->close();


// delete from notes
$stmt_delte_natural_content_notes= $con->prepare("DELETE FROM for___notes WHERE ref_id = ? and ref_tableName=? and context=?");
$stmt_delte_natural_content_notes->bind_param("iss", $_GET['del_id'],$table,$context);

$table="for___lab_values";
$context="LAB VALUES";
 
 
$stmt_delte_natural_content_notes->execute();

// insert into logs
if($stmt_delte_natural_content_notes){
	echo logs("FORMULA","LAB VALUES NOTES","DELETE","for___notes","");
  
  }

$stmt_delte_natural_content_notes->close();
	 
header('Location: ../front_end/add_formulas.php?id='.$formula_id.'#heavy');
return;
	
}

?>