<?php
include "../../session_manager.php";
session_validation(array(ADMIN_ROLE_ID));

$modality_id=$_SESSION['modality_id'];
include("php_functions_modality.php");
include("../../../dbConnect.php");

// include("../cosntant-values.php");



include("../../function_logs.php");






// <!-- section for add medical users table -->

if(isset($_POST['add_medicine_used'])){





    $medicine_used_name=$_POST['medicine_used_name'];
    $medicine_used_sysm_med=$_POST['medicine_used_sysm_med'];
$medicine_used_roa=$_POST['medicine_used_roa'];
$medicine_used_dosage_form=$_POST['medicine_used_dosage_form'];
$medicine_used_dosage_form_som=$_POST['medicine_used_dosage_form_som'];
$medicine_used_dosage=$_POST['medicine_used_dosage'];
$medicine_used_reference=$_POST['medicine_used_reference'];
 

  
 
  
        
        
    $stmt_main_heading = $con->prepare("INSERT INTO modal___medicine_used (mod_id,medicine_used	,system_of_medicine,roa,dosage_form,dosage_from_som,dosage,reference) VALUES (?,?,?, ?, ?,?, ?, ?)");
    $stmt_main_heading->bind_param("isssssss", $modality_id,$medicine_used_name,$medicine_used_sysm_med,$medicine_used_roa,$medicine_used_dosage_form,
    $medicine_used_dosage_form_som,$medicine_used_dosage,$medicine_used_reference);
   
        
        
    $stmt_main_heading->execute();

        
  
   


// 3.1 get last inserted id of drug___medical_users
$last_id_drug___medical_users = $stmt_main_heading->insert_id;

 // insert into logs
 if($stmt_main_heading){
    echo logs("MODALITY","MEDICINE USED","ADD","modal___medicine_used",$last_id_drug___medical_users);

}
 

    // 4. check efficency set is not empty
    if($_POST['eff_set_select']){

        // 5. get count of efficeny set array
        echo   $count_essSet=count($_POST['eff_set_select']);

        // 6. insert efficency to efficency_set_map
         for($i=0; $i<$count_essSet; $i++){
             $efficency_set=$_POST['eff_set_select'][$i];


          $stmt_efficency_set_map = $con->prepare("INSERT INTO efficency_set_map (ref_id, efficency_id,ref_tableName,context) VALUES (?, ?, ?, ?)");
          $stmt_efficency_set_map->bind_param("iiss", $last_id_drug___medical_users,$efficency_set,$ref_tableName,$context);
           
$ref_tableName="modal___medicine_used";
$context="MEDICINE USED MODALITY";

$stmt_efficency_set_map->execute();

$LAST_ID_EFF_ = $stmt_efficency_set_map->insert_id;

 // insert into logs
 if($stmt_efficency_set_map){
    echo logs("MODALITY","MEDICINE USED EFFICENCY SET","ADD","efficency_set_map",$LAST_ID_EFF_);

}
 

         }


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
   move_uploaded_file($file_tmp1,"../images/Medicine_used/".$file_name1);
   $photo_general="../images/Medicine_used/".$file_name1;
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
	$ref_table_name = "modal___medicine_used";
	$context = "MEDICINE USED";
	if($note_link!='' && $note_link_word!=''){
	$prepared_note_description = prepare_notes_with_link($note_description,$note_link_word,$note_link);
	}
	else{
		$prepared_note_description = $note_description;
	}
	$stmt_notes_general = $con->prepare("INSERT INTO modal___notes (heading, notes,link, link_word, photo_tag , ref_id, ref_tableName, context, photo) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)");
	$stmt_notes_general->bind_param("sssssisss", $note_heading,$prepared_note_description,$note_link,$note_link_word,$note_photo_tag,$ref_id,$ref_table_name,$context,$photo_general);
	
$stmt_notes_general->execute();
    
    
$LAST_ID_NOTES = $stmt_notes_general->insert_id;

 // insert into logs
 if($stmt_notes_general){
    echo logs("MODALITY","MEDICINE USED NOTES","ADD","modal___notes",$LAST_ID_NOTES);

}
 

    header('Location: ../front_end/add_modalities.php?id='.$modality_id.'#medicine');
                    return;
	
	
}






















// edi 


if(isset($_POST['edit_medicine_uses'])){


    $medicine_uses_content_id=$_POST['medicine_uses_content_id'];

    // 1 . check part is alredy there in drug___part


   


     

    // 3 . update in to  


    $medicine_used_name=$_POST['medicine_used_name'];
    $medicine_used_sysm_med=$_POST['medicine_used_sysm_med'];
$medicine_used_roa=$_POST['medicine_used_roa'];
$medicine_used_dosage_form=$_POST['medicine_used_dosage_form'];
$medicine_used_dosage_form_som=$_POST['medicine_used_dosage_form_som'];
$medicine_used_dosage=$_POST['medicine_used_dosage'];
$medicine_used_reference=$_POST['medicine_used_reference'];
 

$stmt_update_medical_uses = $con->prepare("UPDATE modal___medicine_used SET 	medicine_used=?,system_of_medicine=?,roa=?,dosage_form=?,dosage_from_som=?,dosage=?,reference=? WHERE id = ?");
$stmt_update_medical_uses->bind_param("sssssssi",$medicine_used_name,$medicine_used_sysm_med,$medicine_used_roa,$medicine_used_dosage_form,
$medicine_used_dosage_form_som,$medicine_used_dosage,$medicine_used_reference,$medicine_uses_content_id);
$stmt_update_medical_uses->execute();


 // insert into logs
 if($stmt_update_medical_uses){
    echo logs("MODALITY","MEDICINE USED","EDIT","modal___medicine_used",$medicine_uses_content_id);

}
    // 4 . delete row of efficency_set_map 

     
    $statement_delete_efficency =$con->prepare("DELETE FROM efficency_set_map WHERE ref_id=?");
    $statement_delete_efficency->bind_param("i", $medicine_uses_content_id);
    $statement_delete_efficency->execute();
    $statement_delete_efficency->close();

    // 5 . insert into efficency_set_map



    if($_POST['eff_set_select']){

        // 5. get count of efficeny set array
        echo   $count_essSet=count($_POST['eff_set_select']);

        // 6. insert efficency to efficency_set_map
         for($i=0; $i<$count_essSet; $i++){
             $efficency_set=$_POST['eff_set_select'][$i];


          $stmt_efficency_set_map = $con->prepare("INSERT INTO efficency_set_map (ref_id, efficency_id,ref_tableName,context) VALUES (?, ?, ?, ?)");
          $stmt_efficency_set_map->bind_param("iiss", $medicine_uses_content_id,$efficency_set,$ref_tableName,$context);
           
        $ref_tableName="modal___medicine_used";
        $context="MEDICINE USED MODALITY";

        $stmt_efficency_set_map->execute();

        $LAST_ID_EFF_ = $stmt_efficency_set_map->insert_id;

 // insert into logs
 if($stmt_efficency_set_map){
    echo logs("MODALITY","MEDICINE USED EFFICENCY SET","EDIT","efficency_set_map",$LAST_ID_EFF_);

}

         }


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
   move_uploaded_file($file_tmp1,"../images/Medicine_used/".$file_name1);
   $photo_general="../images/Medicine_used/".$file_name1;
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
    echo logs("MODALITY","MEDICINE USED NOTES","EDIT","modal___notes",$notes_id);

}

    header('Location: ../front_end/add_modalities.php?id='.$modality_id.'#medicine');
    return;
}

?>





<!-- /section for delete detailes of Me -->

<?php
if(isset($_GET['del_id'])){
	
	 
	//  delete from efficency_set_map
	$stmt_delte_edff_set= $con->prepare("DELETE FROM efficency_set_map WHERE ref_id = ?");
$stmt_delte_edff_set->bind_param("i", $_GET['del_id']);
$stmt_delte_edff_set->execute();

    // insert into logs
    if($stmt_delte_edff_set){
        echo logs("MODALITY","MEDICINE USED EFFICENCY SET","DELETE","efficency_set_map","");
    
    }

$stmt_delte_edff_set->close();


// delete from notes
$stmt_delte_natural_content_notes= $con->prepare("DELETE FROM modal___notes WHERE ref_id = ? and ref_tableName=? and context=?");
$stmt_delte_natural_content_notes->bind_param("iss", $_GET['del_id'],$table,$context);

$table="modal___medicine_used";
$context="MEDICINE USED";
 
$stmt_delte_natural_content_notes->execute();
 // insert into logs
 if($stmt_delte_natural_content_notes){
    echo logs("MODALITY","MEDICINE USED NOTES","DELETE","modal___notes","");

}


$stmt_delte_natural_content_notes->close();



// delete from drug___medical_users
$stmt_delte_natural_medical_uses= $con->prepare("DELETE FROM modal___medicine_used WHERE id = ?");
$stmt_delte_natural_medical_uses->bind_param("i", $_GET['del_id']);

$stmt_delte_natural_medical_uses->execute();
 // insert into logs
 if($stmt_delte_natural_medical_uses){
    echo logs("MODALITY","MEDICINE USED","DELETE","modal___medicine_used",$_GET['del_id']);

}

$stmt_delte_natural_medical_uses->close();
	 
	 header('Location: ../front_end/add_modalities.php?id='.$modality_id.'#medicine');
				return;
	
}




 