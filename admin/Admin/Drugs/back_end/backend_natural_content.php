<!-- this section for adding strength of natural content in to table drug___single_drug -->


<?php
include "../../session_manager.php";
session_validation(array(ADMIN_ROLE_ID));

include("php_functions_drugs.php");
include("../../../dbConnect.php");
include("../../function_logs.php");

// DEMO: only real images may be uploaded as a note photo (jpg/jpeg/png/gif/webp, content checked).
// A refused upload is ignored: the note is saved without a new image.
function natural_content_upload_is_image($field)
{
    if (empty($_FILES[$field]['name']) || empty($_FILES[$field]['tmp_name'])
        || $_FILES[$field]['error'] !== UPLOAD_ERR_OK || !is_uploaded_file($_FILES[$field]['tmp_name'])) {
        return false;
    }
    $ext = strtolower(pathinfo($_FILES[$field]['name'], PATHINFO_EXTENSION));
    if (!in_array($ext, array('jpg', 'jpeg', 'png', 'gif', 'webp'), true)) {
        return false;
    }
    $info = @getimagesize($_FILES[$field]['tmp_name']);
    return $info !== false && in_array($info[2], array(IMAGETYPE_JPEG, IMAGETYPE_PNG, IMAGETYPE_GIF, IMAGETYPE_WEBP), true);
}
$single_drug_id=$_SESSION['drug_id'];


if(isset($_POST['btn_natural_content_strength'])){


    

    $stmt_update_strenth_nc = $con->prepare("UPDATE drug___single_drug SET strength = ? WHERE id = ?");
$stmt_update_strenth_nc->bind_param("si", $_POST['natural_content_strength'],$single_drug_id);
$stmt_update_strenth_nc->execute();

 

      // insert into logs
	  if($stmt_update_strenth_nc){
		echo logs("DRUGS","NATURAL CONTENT STRENGTH","EDIT","drug___single_drug",$single_drug_id);
	
	} 

header('Location: ../front_end/add_drug.php?id='. $single_drug_id.'#natural');
return;
}

?>






<!-- this section for adding natural content detailes -->





<?php
 
if(isset($_POST['btn_natural_content_detailes'])){


    // 1. insert into drug___natural_content


    $stmt_insert_drug_nat_cont_detailes = $con->prepare("INSERT INTO drug___natural_content (type,category,sub_category,phyto_chemical,parts_used,range_of_value,single_drug_id) VALUES (?, ?,?, ?, ?, ?, ?)");
    $stmt_insert_drug_nat_cont_detailes->bind_param("isssssi", $type_naturalContent,$category_naturalContent,$sub_category_naturalContent,$PhytoChemical_naturalContent,$parts_used_naturalContent,$range_of_naturalContent,$single_drug_id);


    $type_naturalContent=$_POST['type_naturalContent'];
    $category_naturalContent=$_POST['category_naturalContent'];
    $sub_category_naturalContent=$_POST['sub_category_naturalContent'];
    $PhytoChemical_naturalContent=$_POST['PhytoChemical_naturalContent'];
    $range_of_naturalContent=$_POST['range_of_naturalContent'];
    $parts_used_naturalContent=$_POST['parts_used_naturalContent'];
    
    $stmt_insert_drug_nat_cont_detailes->execute();

    // 2. get last inserted id
	 $natural_content_insert_id = $stmt_insert_drug_nat_cont_detailes->insert_id;
	 
 // insert into logs
 if($stmt_insert_drug_nat_cont_detailes){
	echo logs("DRUGS","NATURAL CONTENT","ADD","drug___natural_content",$natural_content_insert_id);

} 

    // 3. insert notes


    if(natural_content_upload_is_image('note_photo'))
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
   move_uploaded_file($file_tmp1,"../images/Natural_contents/".$file_name1);
   $photo_general="../images/Natural_contents/".$file_name1;
}
}else{
 $photo_general="../images/No_Image.png";
}

    $note_heading=$_POST['note_heading'];
	$note_description=$_POST['note_description'];
	$note_link=$_POST['note_link'];
	$note_link_word=$_POST['note_link_word'];
	$note_photo_tag=$_POST['note_photo_tag'];
	$ref_id=$natural_content_insert_id;
	$ref_table_name = "drug___natural_content";
	$context = "NATURAL CONTENT";
	if($note_link!='' && $note_link_word!=''){
	$prepared_note_description = prepare_notes_with_link($note_description,$note_link_word,$note_link);
	}
	else{
		$prepared_note_description = $note_description;
	}
	$stmt_notes_general = $con->prepare("INSERT INTO notes (heading, notes,link, link_word, photo_tag , ref_id, ref_tableName, context, photo) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)");
	$stmt_notes_general->bind_param("sssssisss", $note_heading,$prepared_note_description,$note_link,$note_link_word,$note_photo_tag,$ref_id,$ref_table_name,$context,$photo_general);
	
$stmt_notes_general->execute();

$LAST_ID_NOTES = $stmt_notes_general->insert_id;
	 
// insert into logs
if($stmt_notes_general){
   echo logs("DRUGS","NATURAL CONTENT NOTES","ADD","notes",$LAST_ID_NOTES);

} 

header('Location: ../front_end/add_drug.php?id='. $single_drug_id.'#natural');
return;

    
}

?>







<!-- section for editing the natural contetnt detailes -->




<?php
if(isset($_POST['edit_note_detailes_natural_content'])){
 
    


//    1 . check image is empty or 



//  2 .if file is chenged then get file from input feild
if(natural_content_upload_is_image('note_photo_edit'))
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
   move_uploaded_file($file_tmp1,"../images/Natural_contents/".$file_name1);
   $photo_general="../images/Natural_contents/".$file_name1;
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


// 4 update in to drug___natural_content

 $type_naturalContent=$_POST['type_naturalContent'];
$category_naturalContent=$_POST['category_naturalContent'];
 $sub_category_naturalContent=$_POST['sub_category_naturalContent'];
 $PhytoChemical_naturalContent=$_POST['PhytoChemical_naturalContent'];
 $range_of_naturalContent=$_POST['range_of_naturalContent'];
 $parts_used_naturalContent=$_POST['parts_used_naturalContent'];
 $natural_content_id=$_POST['natural_content_id'];
 


$stmt_update_natural_content = $con->prepare("UPDATE drug___natural_content SET type = ?,category = ?,sub_category = ?,phyto_chemical = ?,parts_used = ?,range_of_value = ? WHERE id = ?");
$stmt_update_natural_content->bind_param("isssssi", $type_naturalContent,$category_naturalContent,$sub_category_naturalContent,$PhytoChemical_naturalContent, $parts_used_naturalContent,$range_of_naturalContent,$natural_content_id);
$stmt_update_natural_content->execute();


// insert into logs
if($stmt_notes_general){
	echo logs("DRUGS","NATURAL CONTENT","EDIT","drug___natural_content",$natural_content_id);
 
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

$stmt_update_part_used_notes = $con->prepare("UPDATE notes SET heading = ?,notes = ?,	link = ?,		link_word = ?,		photo = ?,	photo_tag = ? WHERE id = ?");
$stmt_update_part_used_notes->bind_param("ssssssi", $note_heading,$prepared_note_description,$note_link,$note_link_word,$note_photo_edit,$note_photo_tag,$notes_id);
$stmt_update_part_used_notes->execute();


// insert into logs
if($stmt_update_part_used_notes){
	echo logs("DRUGS","NATURAL CONTENT NOTES","EDIT","notes",$notes_id);
 
 } 

header('Location: ../front_end/add_drug.php?id='. $single_drug_id.'#natural');
return;

}

?>



<!-- /section for delete detailes of natural content -->

<?php
if(isset($_GET['del_id'])){
	
	 
	//  delete from drug___natural_content
	$stmt_delte_natural_content= $con->prepare("DELETE FROM drug___natural_content WHERE id = ?");
$stmt_delte_natural_content->bind_param("i", $_GET['del_id']);
$stmt_delte_natural_content->execute();

// insert into logs
if($stmt_delte_natural_content){
	echo logs("DRUGS","NATURAL CONTENT","DELETE","drug___natural_content",$_GET['del_id']);
 
 } 

$stmt_delte_natural_content->close();


// delete from notes
$stmt_delte_natural_content_notes= $con->prepare("DELETE FROM notes WHERE ref_id = ? and ref_tableName=? and context=?");
$stmt_delte_natural_content_notes->bind_param("iss", $_GET['del_id'],$table,$context);

$table="drug___natural_content";
$context="NATURAL CONTENT";
 
$stmt_delte_natural_content_notes->execute();

// insert into logs
if($stmt_delte_natural_content){
	echo logs("DRUGS","NATURAL CONTENT NOTES","DELETE","notes","");
 
 } 

$stmt_delte_natural_content_notes->close();
	 
	 header('Location: ../front_end/add_drug.php?id='.$single_drug_id.'#natural');
				return;
	
}

?>