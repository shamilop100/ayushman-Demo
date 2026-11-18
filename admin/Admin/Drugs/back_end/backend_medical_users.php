<?php
include "../../session_manager.php";
session_validation(array(ADMIN_ROLE_ID));

$single_drug_id=$_SESSION['drug_id'];
include("../../../dbConnect.php");
include 'php_functions_drugs.php';

include("../../function_logs.php");










// <!-- section for add medical users table -->

if(isset($_POST['add_medical_users'])){





// 1 .check part used is alredy exist or not and set to variable

$select_drug___part = $con->prepare("SELECT part,id FROM drug___part WHERE part = ? ");
		
// binding parameter s-> string  , type of feild
$select_drug___part->bind_param("s",  $_POST['parts_used_medical_users']);
$select_drug___part->execute();
$result_select_part = $select_drug___part->get_result();

//fetching result would go here, but will be covered later
    if($result_select_part->num_rows === 0) {

       $stmt_insert_part = $con->prepare("INSERT INTO drug___part (part) VALUES (?)");
     $stmt_insert_part->bind_param("s", $_POST['parts_used_medical_users']);

     $stmt_insert_part->execute();




// 2. get the last id fo inserted   as part_used_id in drug___part

         $new_part_used = $stmt_insert_part->insert_id;

          // insert into logs
 if($stmt_insert_part){
	echo logs("DRUGS","MEDICAL USES PART USED","ADD","drug___part",$new_part_used);

} 


    }else{
    $row = $result_select_part->fetch_assoc();
     $new_part_used=$row['id'];
  
    }


// 3. insert into the drug___medical_users

  
 $stmt_drug___medical_users = $con->prepare("INSERT INTO drug___medical_uses (single_drug_id, medical_use_Type,type,diseases,disease_condition,part_used_id,ROA,dosage_form,dosage,referene) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
$stmt_drug___medical_users->bind_param("iiississss", $_SESSION['drug_id'],$type_medical_users,$type2_medical_users,$disease_medical_users,$diseaseCondition_medical_users,$parts_used_medical_users, $roa_medical_users,$dosage_form_medical_users,$dosage_medical_users,$Reference_medical_users);
 
    
        $type_medical_users=$_POST['type_medical_users'];
            $type2_medical_users=$_POST['type2_medical_users'];
        $disease_medical_users=$_POST['disease_medical_users'];
        $diseaseCondition_medical_users=$_POST['diseaseCondition_medical_users'];
        $parts_used_medical_users=$new_part_used;
        $roa_medical_users=$_POST['roa_medical_users'];
        $dosage_form_medical_users=$_POST['dosage_form_medical_users'];
        $dosage_medical_users=$_POST['dosage_medical_users'];
        $Reference_medical_users=$_POST['Reference_medical_users'];
        // $eff_set_select=$_POST['eff_set_select'];
        
        
    $stmt_drug___medical_users->execute();
   


// 3.1 get last inserted id of drug___medical_users
$last_id_drug___medical_users = $stmt_drug___medical_users->insert_id;

          // insert into logs
          if($stmt_drug___medical_users){
            echo logs("DRUGS","MEDICAL USES","ADD","drug___medical_uses",$last_id_drug___medical_users);
        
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
           
$ref_tableName="drug___medical_uses";
$context="MEDICAL USERS";

$stmt_efficency_set_map->execute();

$LAST_ID_EFF = $stmt_efficency_set_map->insert_id;
   // insert into logs
   if($stmt_efficency_set_map){
    echo logs("DRUGS","MEDICAL USES EFFICENCY SET","ADD","efficency_set_map",$LAST_ID_EFF);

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
   move_uploaded_file($file_tmp1,"../images/Medical_Uses/".$file_name1);
   $photo_general="../images/Medical_Uses/".$file_name1;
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
	$ref_table_name = "drug___medical_uses";
	$context = "MEDICAL USERS";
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
    echo logs("DRUGS","MEDICAL USES NOTES","ADD","notes",$LAST_ID_NOTES);

} 
    


    header('Location: ../front_end/add_drug.php?id='.$single_drug_id.'#medical');
                    return;
	
	
}






















// edit medical Users 


if(isset($_POST['edit_medical_uses'])){


    $medical_users_content_id=$_POST['medical_users_content_id'];

    // 1 . check part is alredy there in drug___part


    $select_drug___part = $con->prepare("SELECT part,id FROM drug___part WHERE part = ? ");
		
    // binding parameter s-> string  , type of feild
    $select_drug___part->bind_param("s",  $_POST['parts_used_medical_users']);
    $select_drug___part->execute();
    $result_select_part = $select_drug___part->get_result();
    
    //fetching result would go here, but will be covered later
        if($result_select_part->num_rows === 0) {
    
           $stmt_insert_part = $con->prepare("INSERT INTO drug___part (part) VALUES (?)");
         $stmt_insert_part->bind_param("s", $_POST['parts_used_medical_users']);
    
         $stmt_insert_part->execute();
    

    
    
    // 2. get the last id fo inserted   as part_used_id in drug___part
    
             $new_part_used = $stmt_insert_part->insert_id;

                 
 // insert into logs
 if($stmt_insert_part){
    echo logs("DRUGS","MEDICAL USES PART USED","EDIT","drug___part",$new_part_used);

} 
    
        }else{
        $row = $result_select_part->fetch_assoc();
         $new_part_used=$row['id'];
      
        }


     

    // 3 . update in to drug___medical_users

        $type_medical_users=$_POST['type_medical_users'];
        $type2_medical_users=$_POST['type2_medical_users'];
        $disease_medical_users=$_POST['disease_medical_users'];
        $diseaseCondition_medical_users=$_POST['diseaseCondition_medical_users'];
        $parts_used_medical_users=$new_part_used;
        $roa_medical_users=$_POST['roa_medical_users'];
        $dosage_form_medical_users=$_POST['dosage_form_medical_users'];
        $dosage_medical_users=$_POST['dosage_medical_users'];
        $Reference_medical_users=$_POST['Reference_medical_users'];
        
        

$stmt_update_medical_uses = $con->prepare("UPDATE drug___medical_uses SET medical_use_Type = ?,type = ?,diseases = ?,disease_condition = ?,part_used_id = ?,ROA = ?,dosage_form=?,dosage=?,referene=? WHERE id = ?");
$stmt_update_medical_uses->bind_param("iississssi", $type_medical_users,$type2_medical_users,$disease_medical_users,$diseaseCondition_medical_users,$parts_used_medical_users,$roa_medical_users,$dosage_form_medical_users,$dosage_medical_users,$Reference_medical_users,$medical_users_content_id);
$stmt_update_medical_uses->execute();


 // insert into logs
 if($stmt_insert_part){
    echo logs("DRUGS","MEDICAL USES","EDIT","drug___medical_uses",$medical_users_content_id);

}

    // 4 . delete row of efficency_set_map 

     
    $statement_delete_efficency =$con->prepare("DELETE FROM efficency_set_map WHERE ref_id=? AND ref_tableName='drug___medical_uses' AND context='MEDICAL USERS'");
    $statement_delete_efficency->bind_param("i", $medical_users_content_id);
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
          $stmt_efficency_set_map->bind_param("iiss", $medical_users_content_id,$efficency_set,$ref_tableName,$context);
           
        $ref_tableName="drug___medical_uses";
        $context="MEDICAL USERS";

        $stmt_efficency_set_map->execute();

        $LAST_ID_EFF = $stmt_efficency_set_map->insert_id;

 // insert into logs
 if($stmt_efficency_set_map){
    echo logs("DRUGS","MEDICAL USES EFFICENCY SET","EDIT","efficency_set_map",$LAST_ID_EFF);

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
   move_uploaded_file($file_tmp1,"../images/Medical_Uses/".$file_name1);
   $photo_general="../images/Medical_Uses/".$file_name1;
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
    
    $stmt_update_part_used_notes = $con->prepare("UPDATE notes SET heading = ?,notes = ?,	link = ?,		link_word = ?,		photo = ?,	photo_tag = ? WHERE id = ?");
    $stmt_update_part_used_notes->bind_param("ssssssi", $note_heading,$prepared_note_description,$note_link,$note_link_word,$note_photo_edit,$note_photo_tag,$notes_id);
    $stmt_update_part_used_notes->execute();
    

     // insert into logs
 if($stmt_update_part_used_notes){
    echo logs("DRUGS","MEDICAL USES NOTES","EDIT","notes",$notes_id);

}

    header('Location: ../front_end/add_drug.php?id='.$single_drug_id.'#medical');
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
        echo logs("DRUGS","MEDICAL USES EFFICENCY SET","DELETE","efficency_set_map",$_GET['del_id']);
    
    }




// delete from notes
$stmt_delte_natural_content_notes= $con->prepare("DELETE FROM notes WHERE ref_id = ? and ref_tableName=? and context=?");
$stmt_delte_natural_content_notes->bind_param("iss", $_GET['del_id'],$table,$context);

$table="drug___medical_uses";
$context="MEDICAL USERS";
 
$stmt_delte_natural_content_notes->execute();
 // insert into logs
 if($stmt_delte_natural_content_notes){
    echo logs("DRUGS","MEDICAL USES NOTES","DELETE","notes","");

}

$stmt_delte_natural_content_notes->close();



// delete from drug___medical_users
$stmt_delte_natural_medical_uses= $con->prepare("DELETE FROM drug___medical_uses WHERE id = ?");
$stmt_delte_natural_medical_uses->bind_param("i", $_GET['del_id']);

$stmt_delte_natural_medical_uses->execute();

 // insert into logs
 if($stmt_delte_natural_medical_uses){
    echo logs("DRUGS","MEDICAL USES","DELETE","drug___medical_uses",$_GET['del_id']);

}

$stmt_delte_natural_medical_uses->close();


	 
	 header('Location: ../front_end/add_drug.php?id='.$single_drug_id.'#medical');
				return;
	
}




 