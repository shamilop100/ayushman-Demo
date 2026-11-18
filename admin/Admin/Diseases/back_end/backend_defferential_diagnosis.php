



<?php
include "../../session_manager.php";
session_validation(array(ADMIN_ROLE_ID));

include("../../../dbConnect.php");
include("php_functions_disease.php");
$Diseases_id=$_SESSION['Diseases_id'];

include("../../function_logs.php");




// <!-- add  -->
if(isset($_POST['btn_add_deff'])){

 
    // 1. insert in to disease___differential_diagnosis

     $main_heading=$_POST['main_heading'];
     $description=$_POST['description'];

// check main heading alredy add or new
 $query_select_check_head= $con->prepare("SELECT   id,main_heading FROM disease___differential_diagnosis where main_heading=?  and dis_id=?");
 $query_select_check_head->bind_param("si", $main_heading,$Diseases_id );
 $query_select_check_head->execute();

 $result_check_head = $query_select_check_head->get_result();

 while($row_select_exp = $result_check_head->fetch_assoc()) { 
      $last_id_prev=$row_select_exp['id'];
 }

  $numberofrows___check_head = $result_check_head->num_rows;
 

  if($numberofrows___check_head==0){
     
    $stmt_main_heading = $con->prepare("INSERT INTO disease___differential_diagnosis (main_heading,description,dis_id) VALUES (?,?,?)");
    $stmt_main_heading->bind_param("ssi", $main_heading,$description,$Diseases_id);
   
        
        
    $stmt_main_heading->execute();


    // 2. get last inserted id
    $LAST_ID = $stmt_main_heading->insert_id;
}else{
    $LAST_ID =$last_id_prev;
}

     // insert into logs
	 
		echo logs("DISEASES","DEFFERENTIAL DIAGNOSIS","ADD","disease___differential_diagnosis",$LAST_ID);
	
 
    // insert description in to disease___sign_symptoms_description

    $stmt_main_description = $con->prepare("INSERT INTO disease___differential_diagnosis_description (dis_id,sign_id,description) VALUES (?,?,?)");
    $stmt_main_description->bind_param("iis", $Diseases_id ,$LAST_ID,$description);
   
        
        
    $stmt_main_description->execute();
  // 2. get last inserted id
  $LAST_ID_desc = $stmt_main_description->insert_id;
   
    // 3 . insert notes

    if(!empty($_FILES['note_photo']['name']))
    {
//get file name from input field
$file_name1 = $_FILES['note_photo']['name'];
//get file extension
    $imageFileType = strtolower(pathinfo($file_name1,PATHINFO_EXTENSION));
    

                        // Allow certain file formats
if($imageFileType != "jpg" && $imageFileType != "png" && $imageFileType != "jpeg"
&& $imageFileType != "gif" ) {
    echo "Sorry, only JPG, JPEG, PNG & GIF files are allowed.";
    return;
}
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
move_uploaded_file($file_tmp1,"../images/Defferential_diagnosis/".$file_name1);
$photo_general="../images/Defferential_diagnosis/".$file_name1;
               


}
}else{
    $photo_general="../images/No_Image.png";
}




$stmt_EXPE_notes = $con->prepare("INSERT INTO disease___notes (heading,notes,link,link_word,photo,photo_tag,ref_tableName,ref_id,context) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)");
$stmt_EXPE_notes->bind_param("sssssssis", $note_heading,$prepared_note_description,$note_link,$note_link_word, $note_photo,$note_photo_tag,$ref_tableName,$ref_id,$context);


$note_heading=$_POST['note_heading'];
$note_description=$_POST['note_description'];
$note_link=$_POST['note_link'];
$note_link_word=$_POST['note_link_word'];
$note_photo=$photo_general;
$note_photo_tag=$_POST['note_photo_tag'];
$ref_tableName="disease___differential_diagnosis";
$ref_id=$LAST_ID_desc ;
$context="DEFFERENTIAL DIAGNOSIS";
if($note_link!='' && $note_link_word!=''){
	$prepared_note_description = prepare_notes_with_link($note_description,$note_link_word,$note_link);
	}
	else{
		$prepared_note_description = $note_description;
	}
 

$stmt_EXPE_notes->execute();
$LAST_ID_NOTE = $stmt_EXPE_notes->insert_id;

 // insert into logs
 
    echo logs("DISEASES","DEFFERENTIAL DIAGNOSIS NOTES","ADD","disease___notes",$LAST_ID_NOTE);

 

header('Location: ../front_end/add_diseases.php?id='. $Diseases_id.'#differential');
return;

}

















 
// // <!-- edit Classic -->
if(isset($_POST['edit_deffer'])){

     $edit_id=$_POST['edit_id'];
   
     echo  $main_heading=$_POST['main_heading'];
     $description=$_POST['description']; 
  
     
// check main heading alredy add or new
 $query_select_check_head= $con->prepare("SELECT   id,main_heading FROM disease___differential_diagnosis where main_heading=? ");
 $query_select_check_head->bind_param("s", $main_heading );
 $query_select_check_head->execute();

 $result_check_head = $query_select_check_head->get_result();

 while($row_select_exp = $result_check_head->fetch_assoc()) { 
      $last_id_prev=$row_select_exp['id'];
 }

  $numberofrows___check_head = $result_check_head->num_rows;
 

  if($numberofrows___check_head==0){
    // 1 . update  in to disease___differential_diagnosis
    // $stmt_update_exper = $con->prepare("UPDATE disease___differential_diagnosis SET main_heading = ? ,description=? WHERE id = ?");
    // $stmt_update_exper->bind_param("ssi",$main_heading, $description,$edit_id);
    // $stmt_update_exper->execute();
    $stmt_main_heading = $con->prepare("INSERT INTO disease___differential_diagnosis (main_heading,description,dis_id) VALUES (?,?,?)");
    $stmt_main_heading->bind_param("ssi", $main_heading,$description,$Diseases_id);
   
        
        
    $stmt_main_heading->execute();


    // 2. get last inserted id
    $LAST_ID = $stmt_main_heading->insert_id;
    
}else{
    $LAST_ID=$edit_id ;
}
     // insert into logs
  
    echo logs("DISEASES","DEFFERENTIAL DIAGNOSIS ","EDIT","disease___differential_diagnosis",$edit_id);

 // update intto disease___sign_symptoms_description
 $stmtdescription = $con->prepare("UPDATE disease___differential_diagnosis_description SET description = ?,sign_id=?  WHERE id = ?");
 $stmtdescription->bind_param("sii",$description,$last_id_prev,  $LAST_ID);
 $stmtdescription->execute();
 
    

    // 2. update to notes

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
move_uploaded_file($file_tmp1,"../images/Defferential_diagnosis/".$file_name1);
$photo_general="../images/Defferential_diagnosis/".$file_name1;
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
 
 $stmt_update_part_used_notes = $con->prepare("UPDATE disease___notes SET heading = ?,notes = ?,	link = ?,		link_word = ?,		photo = ?,	photo_tag = ? WHERE id = ?");
 $stmt_update_part_used_notes->bind_param("ssssssi", $note_heading,$prepared_note_description,$note_link,$note_link_word,$note_photo_edit,$note_photo_tag,$notes_id);
 $stmt_update_part_used_notes->execute();
 
     // insert into logs
     if($stmt_update_part_used_notes){
        echo logs("DISEASES","DEFFERENTIAL DIAGNOSIS NOTES","EDIT","disease___notes",$notes_id);
    
    } 
 header('Location: ../front_end/add_diseases.php?id='.$Diseases_id.'#differential');
 return;


}










// // <!-- detele   -->



 
if(isset($_GET['del_id'])){
	
	echo $del_id= $_GET['del_id'];
	//  delete from  drug___part_used
	$stmt_delte_partt= $con->prepare("DELETE FROM disease___differential_diagnosis_description WHERE id = ?");
$stmt_delte_partt->bind_param("i", $del_id);
$stmt_delte_partt->execute();


 
   // insert into logs
   if($stmt_delte_partt){
    echo logs("DISEASES","DEFFERENTIAL DIAGNOSIS ","DELETE","disease___differential_diagnosis_description",$del_id);

} 

$stmt_delte_partt->close();

// delete from notes
$stmt_delte_natural_content_notes= $con->prepare("DELETE FROM disease___notes WHERE ref_id = ? and ref_tableName=? and context=? ");
$stmt_delte_natural_content_notes->bind_param("iss", $_GET['del_id_exp'],$table,$context);

$table="disease___differential_diagnosis";
$context="DEFFERENTIAL DIAGNOSIS";
 
 
$stmt_delte_natural_content_notes->execute();
 // insert into logs
 if($stmt_delte_partt){
    echo logs("DISEASES","DEFFERENTIAL DIAGNOSIS NOTES","DELETE","disease___notes","");

} ;
	 
	 header('Location: ../front_end/add_diseases.php?id='.$Diseases_id.'#differential');
				return;
	
}

  ?>


 