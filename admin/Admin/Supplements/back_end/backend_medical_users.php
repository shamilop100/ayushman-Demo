<?php
include "../../session_manager.php";
session_validation(array(ADMIN_ROLE_ID));

$suppliments_id=$_SESSION['suppliments_id'];
include("../../../dbConnect.php");
include 'php_functions_suppliments.php';

// include("../cosntant-values.php");



include("../../function_logs.php");






// <!-- section for add medical users table -->

if(isset($_POST['add_medical_users'])){




 

// 3. insert into the drug___medical_users

  
 $stmt_drug___medical_users = $con->prepare("INSERT INTO suppliments___medical_uses (suppl_id,type,diseases,disease_condition,ROA,dosage_form,dosage,referene) VALUES (?, ?, ?, ?,  ?, ?, ?, ?)");
$stmt_drug___medical_users->bind_param("iissssss", $_SESSION['suppliments_id'],$type2_medical_users,$disease_medical_users,$diseaseCondition_medical_users, $roa_medical_users,$dosage_form_medical_users,$dosage_medical_users,$Reference_medical_users);
 
    
         
            $type2_medical_users=$_POST['type2_medical_users'];
        $disease_medical_users=$_POST['disease_medical_users'];
        $diseaseCondition_medical_users=$_POST['diseaseCondition_medical_users'];
       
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
    echo logs("SUPPLIMENTS","MEDICAL USES","ADD","suppliments___medical_uses",$last_id_drug___medical_users);
    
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
           
$ref_tableName="suppliments___medical_uses";
$context="MEDICAL USERS SUPPLIMENTS";

$stmt_efficency_set_map->execute();


$last_id_drug___medical_users_EFF = $stmt_efficency_set_map->insert_id;
// insert into logs
if($stmt_efficency_set_map){
    echo logs("SUPPLIMENTS","MEDICAL USES EFFICENCY SET","ADD","efficency_set_map",$last_id_drug___medical_users_EFF);
    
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
	$ref_table_name = "suppliments___medical_uses";
	$context = "MEDICAL USERS";
	if($note_link!='' && $note_link_word!=''){
	$prepared_note_description = prepare_notes_with_link($note_description,$note_link_word,$note_link);
	}
	else{
		$prepared_note_description = $note_description;
	}
	$stmt_notes_general = $con->prepare("INSERT INTO suppliments___note (heading, notes,link, link_word, photo_tag , ref_id, ref_tableName, context, photo) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)");
	$stmt_notes_general->bind_param("sssssisss", $note_heading,$prepared_note_description,$note_link,$note_link_word,$note_photo_tag,$ref_id,$ref_table_name,$context,$photo_general);
	
$stmt_notes_general->execute();
    
    
$last_id_drug___medical_users_NOTES = $stmt_notes_general->insert_id;
// insert into logs
if($stmt_notes_general){
    echo logs("SUPPLIMENTS","MEDICAL USES NOTES","ADD","suppliments___note",$last_id_drug___medical_users_NOTES);
    
    }


header('Location: ../front_end/add_suppliments.php?id='.$suppliments_id.'#medical');
                    return;
	
	
}






















// edit medical Users 


if(isset($_POST['edit_medical_uses'])){


    $medical_users_content_id=$_POST['medical_users_content_id'];


     

    // 3 . update in to drug___medical_users

 
        $type2_medical_users=$_POST['type2_medical_users'];
        $disease_medical_users=$_POST['disease_medical_users'];
        $diseaseCondition_medical_users=$_POST['diseaseCondition_medical_users'];
 
        $roa_medical_users=$_POST['roa_medical_users'];
        $dosage_form_medical_users=$_POST['dosage_form_medical_users'];
        $dosage_medical_users=$_POST['dosage_medical_users'];
        $Reference_medical_users=$_POST['Reference_medical_users'];
        
        

$stmt_update_medical_uses = $con->prepare("UPDATE suppliments___medical_uses SET type = ?,diseases = ?,disease_condition = ?,ROA = ?,dosage_form=?,dosage=?,referene=? WHERE id = ?");
$stmt_update_medical_uses->bind_param("issssssi", $type2_medical_users,$disease_medical_users,$diseaseCondition_medical_users,$roa_medical_users,$dosage_form_medical_users,$dosage_medical_users,$Reference_medical_users,$medical_users_content_id);
$stmt_update_medical_uses->execute();

// insert into logs
if($stmt_update_medical_uses){
    echo logs("SUPPLIMENTS","MEDICAL USES","ADD","suppliments___medical_uses",$medical_users_content_id);
    
    }
    // 4 . delete row of efficency_set_map 

     
    $statement_delete_efficency =$con->prepare("DELETE FROM efficency_set_map WHERE ref_id=?");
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
           
        $ref_tableName="suppliments___medical_uses";
        $context="MEDICAL USERS SUPPLIMENTS";

        $stmt_efficency_set_map->execute();
        $last_id_drug___medical_users_EFF = $stmt_efficency_set_map->insert_id;
        // insert into logs
        if($stmt_efficency_set_map){
            echo logs("SUPPLIMENTS","MEDICAL USES EFFICENCY SET","EDIT","efficency_set_map",$last_id_drug___medical_users_EFF);
            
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
    
    $stmt_update_part_used_notes = $con->prepare("UPDATE suppliments___note SET heading = ?,notes = ?,	link = ?,		link_word = ?,		photo = ?,	photo_tag = ? WHERE id = ?");
    $stmt_update_part_used_notes->bind_param("ssssssi", $note_heading,$prepared_note_description,$note_link,$note_link_word,$note_photo_edit,$note_photo_tag,$notes_id);
    $stmt_update_part_used_notes->execute();
    
 // insert into logs
 if($stmt_efficency_set_map){
    echo logs("SUPPLIMENTS","MEDICAL USES NOTES","EDIT","suppliments___note",$notes_id);
    
    }
    header('Location: ../front_end/add_suppliments.php?id='.$suppliments_id.'#medical');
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
    echo logs("SUPPLIMENTS","MEDICAL USES EFFICENCY SET","DELETE","efficency_set_map","");
    
    }

$stmt_delte_edff_set->close();


// delete from notes
$stmt_delte_natural_content_notes= $con->prepare("DELETE FROM suppliments___note WHERE ref_id = ? and ref_tableName=? and context=?");
$stmt_delte_natural_content_notes->bind_param("iss", $_GET['del_id'],$table,$context);

$table="suppliments___medical_uses";
$context="MEDICAL USES NOTES";
 
$stmt_delte_natural_content_notes->execute();

    // insert into logs
    if($stmt_delte_natural_content_notes){
        echo logs("SUPPLIMENTS","MEDICAL USES NOTES","DELETE","suppliments___note","");
        
        }
$stmt_delte_natural_content_notes->close();



// delete from drug___medical_users
$stmt_delte_natural_medical_uses= $con->prepare("DELETE FROM suppliments___medical_uses WHERE id = ?");
$stmt_delte_natural_medical_uses->bind_param("i", $_GET['del_id']);

$stmt_delte_natural_medical_uses->execute();
 // insert into logs
 if($stmt_delte_natural_medical_uses){
    echo logs("SUPPLIMENTS","MEDICAL USES","DELETE","suppliments___medical_uses",$_GET['del_id']);
    
    }

$stmt_delte_natural_medical_uses->close();
	 
header('Location: ../front_end/add_suppliments.php?id='.$suppliments_id.'#medical');
return;
	
}




 