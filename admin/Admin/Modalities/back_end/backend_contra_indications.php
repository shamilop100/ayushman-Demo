<?php
include "../../session_manager.php";
session_validation(array(ADMIN_ROLE_ID));

$modality_id=$_SESSION['modality_id'];
include("php_functions_modality.php");
include("../../../dbConnect.php");

// include("../cosntant-values.php");



include("../../function_logs.php");






// <!-- section for add medical users table -->

if(isset($_POST['add_contra_indication'])){





    $contra_inc_type=$_POST['contra_inc_type'];
    $contra_inc_name=$_POST['contra_inc_name'];
$contra_inc_disease=$_POST['contra_inc_disease'];
$contra_inc_ref=$_POST['contra_inc_ref'];

 
 
 

  
 
  
        
        
    $stmt_main_heading = $con->prepare("INSERT INTO modal___contra_indication (mod_id,type,contra_indication,desease_condition,reference) VALUES (?,?,?, ?, ? )");
    $stmt_main_heading->bind_param("iisss",$modality_id,$contra_inc_type,$contra_inc_name,$contra_inc_disease, $contra_inc_ref);
   
        
        
    $stmt_main_heading->execute();

        
  
   


// 3.1 get last inserted id of drug___medical_users
$last_id_drug___medical_users = $stmt_main_heading->insert_id;
 

 // insert into logs
 if($stmt_main_heading){
    echo logs("MODALITY","CONTRA INDICATIONS","ADD","modal___contra_indication",$last_id_drug___medical_users);

}

    // 7 .add notes
    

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
   move_uploaded_file($file_tmp1,"../images/Contra_Indications/".$file_name1);
   $photo_general="../images/Contra_Indications/".$file_name1;
}
}else{
 $photo_general="../images/No_Image.png";
}

    $note_heading=$_POST['note_heading'];
	$note_description=$_POST['note_description'];
	$note_link=$_POST['note_link'];
	$note_link_word=$_POST['note_link_word'];
	$note_photo_tag=$_POST['note_photo_tag'];
	$ref_id=$last_id_drug___medical_users;
	$ref_table_name = "modal___contra_indication";
	$context = "CONTRA INDICATIONS";
	if($note_link!='' && $note_link_word!=''){
	$prepared_note_description = prepare_notes_with_link($note_description,$note_link_word,$note_link);
	}
	else{
		$prepared_note_description = $note_description;
	}
	$stmt_notes_general = $con->prepare("INSERT INTO modal___notes (heading, notes,link, link_word, photo_tag , ref_id, ref_tableName, context, photo) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)");
	$stmt_notes_general->bind_param("sssssisss", $note_heading,$prepared_note_description,$note_link,$note_link_word,$note_photo_tag,$ref_id,$ref_table_name,$context,$photo_general);
	
$stmt_notes_general->execute();
    
    
$LAST_ID = $stmt_notes_general->insert_id;
 

 // insert into logs
 if($stmt_notes_general){
    echo logs("MODALITY","CONTRA INDICATIONS NOTES","ADD","modal___notes",$LAST_ID);

}


    header('Location: ../front_end/add_modalities.php?id='.$modality_id.'#contra');
                    return;
	
	
}






















// edit  


if(isset($_POST['edit_contra_indication'])){


    $contra_indication_id=$_POST['contra_indication_id'];

    


   


     

    // 3 . update in to  

  
    $contra_inc_type=$_POST['contra_inc_type'];
    $contra_inc_name=$_POST['contra_inc_name'];
$contra_inc_disease=$_POST['contra_inc_disease'];
$contra_inc_ref=$_POST['contra_inc_ref'];

 

$stmt_update_medical_uses = $con->prepare("UPDATE modal___contra_indication SET  type=?,contra_indication=?,desease_condition=?,reference=? WHERE id = ?");
$stmt_update_medical_uses->bind_param("isssi", $contra_inc_type,$contra_inc_name,$contra_inc_disease,$contra_inc_ref,$contra_indication_id);
$stmt_update_medical_uses->execute();

 
 // insert into logs
 if($stmt_update_medical_uses){
    echo logs("MODALITY","CONTRA INDICATIONS","EDIT","modal___contra_indication",$contra_indication_id);

}

    // 6 . update in to notes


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
   move_uploaded_file($file_tmp1,"../images/Contra_Indications/".$file_name1);
   $photo_general="../images/Contra_Indications/".$file_name1;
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
    
    $stmt_update_part_used_notes = $con->prepare("UPDATE modal___notes SET heading = ?,notes = ?,	link = ?,		link_word = ?,		photo = ?,	photo_tag = ? WHERE id = ?");
    $stmt_update_part_used_notes->bind_param("ssssssi", $note_heading,$prepared_note_description,$note_link,$note_link_word,$note_photo_edit,$note_photo_tag,$notes_id);
    $stmt_update_part_used_notes->execute();
    
 // insert into logs
 if($stmt_update_part_used_notes){
    echo logs("MODALITY","CONTRA INDICATIONS NOTES","EDIT","modal___notes",$notes_id);

}


    header('Location: ../front_end/add_modalities.php?id='.$modality_id.'#contra');
    return;
}

?>





<!-- /section for delete detailes of Me -->

<?php
if(isset($_GET['del_id'])){
	
 


// delete from notes
$stmt_delte_natural_content_notes= $con->prepare("DELETE FROM modal___notes WHERE ref_id = ? and ref_tableName=? and context=?");
$stmt_delte_natural_content_notes->bind_param("iss", $_GET['del_id'],$table,$context);

$table="modal___contra_indication";
$context="CONTRA INDICATIONS";
 
$stmt_delte_natural_content_notes->execute();
 // insert into logs
 if($stmt_delte_natural_content_notes){
    echo logs("MODALITY","CONTRA INDICATIONS NOTES","DELETE","modal___notes","");

}

$stmt_delte_natural_content_notes->close();



// delete from drug___medical_users
$stmt_delte_natural_medical_uses= $con->prepare("DELETE FROM modal___contra_indication WHERE id = ?");
$stmt_delte_natural_medical_uses->bind_param("i", $_GET['del_id']);

$stmt_delte_natural_medical_uses->execute();

// insert into logs
if($stmt_delte_natural_medical_uses){
    echo logs("MODALITY","CONTRA INDICATIONS","DELETE","modal___contra_indication",$_GET['del_id']);

}
$stmt_delte_natural_medical_uses->close();
	 
	 header('Location: ../front_end/add_modalities.php?id='.$modality_id.'#contra');
				return;
	
}




 