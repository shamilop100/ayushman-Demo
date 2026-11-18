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
 
if(isset($_POST['add_nutrisional'])){


    // 1. insert into for___nurtitional_fact


    $stmt_insert____nutrisional = $con->prepare("INSERT INTO for___nurtitional_fact ( for_id,type,category ,sub_category ,phytochemical,value) VALUES (?, ?,?, ?, ?, ?)");
    $stmt_insert____nutrisional->bind_param("iissss",$formula_id,$nutrisional_type,$nutrisional_category,$nutrisional_sub_category,$nutrisional_phytochemical,$nutrisional_value);


    $nutrisional_type=$_POST['type_nutrision'];
    $nutrisional_category=$_POST['category_nutrision'];
	$nutrisional_sub_category=$_POST['sub_category_nutrision'];
	$nutrisional_phytochemical=$_POST['phytochem__nutrision'];
    $nutrisional_value=$_POST['range_nutrision'];
    
    
 
    
    $stmt_insert____nutrisional->execute();

    // 2. get last inserted id
	 $food_form_insert_id = $stmt_insert____nutrisional->insert_id;
	 
	   // insert into logs
	   if($stmt_insert____nutrisional){
		echo logs("FORMULA","NUTRISION","ADD","for___nurtitional_fact",$food_form_insert_id);
	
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
   move_uploaded_file($file_tmp1,"../images/Nutritional_Fact/".$file_name1);
   $photo_general="../images/Nutritional_Fact/".$file_name1;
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
	$ref_table_name = "for___nurtitional_fact";
	$context = "NUTRITIONAL FACT";
	if($note_link!='' && $note_link_word!=''){
	$prepared_note_description = prepare_notes_with_link($note_description,$note_link_word,$note_link);
	}
	else{
		$prepared_note_description = $note_description;
	}
	$stmt_notes_general = $con->prepare("INSERT INTO for___notes (heading, notes,link, link_word, photo_tag , ref_id, ref_tableName, context, photo) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)");
	$stmt_notes_general->bind_param("sssssisss", $note_heading,$prepared_note_description,$note_link,$note_link_word,$note_photo_tag,$ref_id,$ref_table_name,$context,$photo_general);
	
$stmt_notes_general->execute();

$food_form_insert_id_NOTES = $stmt_notes_general->insert_id;
	 
// insert into logs
if($stmt_notes_general){
 echo logs("FORMULA","NUTRISION NOTES","ADD","for___notes",$food_form_insert_id_NOTES);

}

header('Location: ../front_end/add_formulas.php?id='.$formula_id.'#Nutrision');
return;

    
}

?>







 <!-- section for editing the dosage form -->




 <?php
if(isset($_POST['edit_nutrision'])){
 
    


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
   move_uploaded_file($file_tmp1,"../images/Nutritional_Fact/".$file_name1);
   $photo_general="../images/Nutritional_Fact/".$file_name1;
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


// 4 update in to for___nurtitional_fact
 

$nutrisional_type=$_POST['type_nutrision'];
$nutrisional_category=$_POST['category_nutrision'];
$nutrisional_sub_category=$_POST['sub_category_nutrision'];
$nutrisional_phytochemical=$_POST['phytochem__nutrision'];
$nutrisional_value=$_POST['range_nutrision'];

  $formula_ids=$_POST['formula_id'];


$stmt_for___nurtitional_fact = $con->prepare("UPDATE for___nurtitional_fact SET 	type=?,category=?,sub_category=?,phytochemical=?,value=? WHERE id = ?");
$stmt_for___nurtitional_fact->bind_param("sssssi",$nutrisional_type,$nutrisional_category,$nutrisional_sub_category,$nutrisional_phytochemical,$nutrisional_value,$formula_ids);
$stmt_for___nurtitional_fact->execute();


// insert into logs
if($stmt_for___nurtitional_fact){
	echo logs("FORMULA","NUTRISION","EDIT","for___nurtitional_fact",$formula_ids);
   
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
	echo logs("FORMULA","NUTRISION NOTES","EDIT","for___notes",$notes_id);
   
   }

header('Location: ../front_end/add_formulas.php?id='.$formula_id.'#Nutrision');
return;

}

?>



 <!-- /section for delete detailes of dosage form -->

 <?php
if(isset($_GET['del_id'])){
	
	 
	//  delete from for___nurtitional_fact
	$stmt_delte_for___nurtitional_fact= $con->prepare("DELETE FROM for___nurtitional_fact WHERE id = ?");
$stmt_delte_for___nurtitional_fact->bind_param("i", $_GET['del_id']);
$stmt_delte_for___nurtitional_fact->execute();

// insert into logs
if($stmt_delte_for___nurtitional_fact){
	echo logs("FORMULA","NUTRISION","DELETE","for___nurtitional_fact",$_GET['del_id']);
   
   }

$stmt_delte_for___nurtitional_fact->close();


// delete from notes 
$stmt_delte_natural_content_notes= $con->prepare("DELETE FROM for___notes WHERE ref_id = ? and ref_tableName=? and context=?");
$stmt_delte_natural_content_notes->bind_param("iss", $_GET['del_id'],$table,$context);

$table="for___nurtitional_fact";
$context="NUTRITIONAL FACT";
 
$stmt_delte_natural_content_notes->execute();

 

// insert into logs
if($stmt_delte_natural_content_notes){
	echo logs("FORMULA","NUTRITIONAL FACT NOTES","DELETE","for___notes","");
   
   }

$stmt_delte_natural_content_notes->close();
	 
header('Location: ../front_end/add_formulas.php?id='.$formula_id.'#Nutrision');
				return;
	
}

?>