<!-- this section for adding strength of natural content in to table drug___single_drug -->


<?php
include "../../session_manager.php";
session_validation(array(ADMIN_ROLE_ID));

$suppliments_id=$_SESSION['suppliments_id'];
include("php_functions_suppliments.php");
include("../../../dbConnect.php");

 
include("../../function_logs.php");
?>






<!-- this section for adding natural content detailes -->





<?php
 
if(isset($_POST['btn_Add_legal_status'])){


    // 1. insert into suppliments___legal_status


    $stmt_insert_suppliments___legal_status = $con->prepare("INSERT INTO suppliments___legal_status (suppl_id,legal_status,refrence) VALUES (?, ?,?)");
    $stmt_insert_suppliments___legal_status->bind_param("iss", $suppliments_id,$legal_status_name,$refrence );


    $legal_status_name=$_POST['legal_status_name'];
    $refrence=$_POST['legal_status_refrence'];
   
  
    
    $stmt_insert_suppliments___legal_status->execute();

    // 2. get last inserted id
	 $legal_status_insert_id = $stmt_insert_suppliments___legal_status->insert_id;
	 

	  // insert into logs
	  if($stmt_insert_suppliments___legal_status){
		echo logs("SUPPLIMENTS","LEGAL STATUS","ADD","suppliments___lab_values",$legal_status_insert_id);
		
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
   move_uploaded_file($file_tmp1,"../images/Legal_Status/".$file_name1);
   $photo_general="../images/Legal_Status/".$file_name1;
}
}else{
  $photo_general="../images/No_Image.png";
}

    $note_heading=$_POST['note_heading'];
	$note_description=$_POST['note_description'];
	$note_link=$_POST['note_link'];
	$note_link_word=$_POST['note_link_word'];
	$note_photo_tag=$_POST['note_photo_tag'];
	$ref_id=$legal_status_insert_id;
	$ref_table_name = "suppliments___legal_status";
	$context = "LEGAL STATUS";
	if($note_link!='' && $note_link_word!=''){
	$prepared_note_description = prepare_notes_with_link($note_description,$note_link_word,$note_link);
	}
	else{
		$prepared_note_description = $note_description;
	}
	$stmt_notes_general = $con->prepare("INSERT INTO suppliments___note (heading, notes,link, link_word, photo_tag , ref_id, ref_tableName, context, photo) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)");
	$stmt_notes_general->bind_param("sssssisss", $note_heading,$prepared_note_description,$note_link,$note_link_word,$note_photo_tag,$ref_id,$ref_table_name,$context,$photo_general);
	
$stmt_notes_general->execute();

$LAST_ID = $stmt_notes_general->insert_id;
	 

// insert into logs
if($stmt_notes_general){
  echo logs("SUPPLIMENTS","LEGAL STATUS NOTES","ADD","suppliments___note",$LAST_ID);
  
  }

header('Location: ../front_end/add_suppliments.php?id='.$suppliments_id.'#schedule');
return;

    
}

?>







<!-- section for editing the natural contetnt detailes -->




<?php
if(isset($_POST['edit_legal_status'])){
 
    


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
   move_uploaded_file($file_tmp1,"../images/Legal_Status/".$file_name1);
   $photo_general="../images/Legal_Status/".$file_name1;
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


// 4 update in to suppliments___legal_status

$legal_status_name=$_POST['legal_status_name'];
$refrence=$_POST['legal_status_refrence'];
 
$legal_status_id=$_POST['legal_status_id'];


$stmt_update_legal = $con->prepare("UPDATE suppliments___legal_status SET legal_status = ?,refrence =?  WHERE id = ?");
$stmt_update_legal->bind_param("ssi",$legal_status_name,$refrence,$legal_status_id);
$stmt_update_legal->execute();
// insert into logs
if($stmt_update_legal){
	echo logs("SUPPLIMENTS","LEGAL STATUS","EDIT","suppliments___legal_status",$legal_status_id);
	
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
	echo logs("SUPPLIMENTS","LEGAL STATUS NOTES","EDIT","suppliments___note",$notes_id);
	
	}

header('Location: ../front_end/add_suppliments.php?id='.$suppliments_id.'#schedule');
return;

}

?>



<!-- /section for delete detailes legal status-->

<?php
if(isset($_GET['del_id'])){
	
	 
	//  delete from suppliments___legal_status
	$stmt_delte_= $con->prepare("DELETE FROM suppliments___legal_status WHERE id = ?");
$stmt_delte_->bind_param("i", $_GET['del_id']);
$stmt_delte_->execute();

// insert into logs
if($stmt_update_part_used_notes){
	echo logs("SUPPLIMENTS","LEGAL STATUS","DELETE","suppliments___legal_status",$_GET['del_id']);
	
	}
$stmt_delte_->close();


// delete from notes
$stmt_delte_natural_content_notes= $con->prepare("DELETE FROM suppliments___note WHERE ref_id = ? and ref_tableName=? and context=?");
$stmt_delte_natural_content_notes->bind_param("iss", $_GET['del_id'],$table,$context);

$table="suppliments___legal_status";
$context="LEGAL STATUS";
 
 
$stmt_delte_natural_content_notes->execute();

// insert into logs
if($stmt_delte_natural_content_notes){
	echo logs("SUPPLIMENTS","LEGAL STATUS NOTES","DELETE","suppliments___note","");
	
	}
$stmt_delte_natural_content_notes->close();
	 
header('Location: ../front_end/add_suppliments.php?id='.$suppliments_id.'#schedule');
				return;
	
}

?>