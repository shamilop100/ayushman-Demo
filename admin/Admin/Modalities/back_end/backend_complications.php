<?php
include "../../session_manager.php";
session_validation(array(ADMIN_ROLE_ID));

$modality_id=$_SESSION['modality_id'];
include("php_functions_modality.php");
include("../../../dbConnect.php");

// include("../cosntant-values.php");

include("../../function_logs.php");








// <!-- section for add Complication -->

if(isset($_POST['add__complications'])){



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
   move_uploaded_file($file_tmp1,"../images/Complications/".$file_name1);
   $photo_general="../images/Complications/".$file_name1;
}
}else{
$photo_general="../images/No_Image.png";
}




$possible_compination=$_POST['possible_compination'];
$link_complication=$_POST['link_complication'];
$link_word_complication=$_POST['link_word_complication'];
$note_photo_tag=$_POST['note_photo_tag'];



$description_complication=$_POST['description_complication'];
$description_possible_cause=$_POST['description_possible_cause'];
$description_management=$_POST['description_management'];




if($link_complication!='' && $link_word_complication!='' ){
	$prepared_note__complication = prepare_notes_with_link($description_complication,$link_word_complication,$link_complication);
	$prepared_note__possible_cause = prepare_notes_with_link($description_possible_cause,$link_word_complication,$link_complication);
	$prepared_note__management = prepare_notes_with_link($description_management,$link_word_complication,$link_complication);


}
	else{
        $prepared_note__complication = $description_complication;
        $prepared_note__possible_cause = $description_possible_cause;
        $prepared_note__management = $description_management;
	}



    // insert to the modal___complications

        
        
    $stmt_modal___complications = $con->prepare("INSERT INTO modal___complications (mod_id,posiible_complications,complication_notes,possible_cause,management,link,link_word,image,image_tag) VALUES (?,?,?, ?, ?, ?, ?, ?, ?)");
    $stmt_modal___complications->bind_param("issssssss",$modality_id,$possible_compination,$prepared_note__complication,$prepared_note__possible_cause,$prepared_note__management,
    $link_complication,$link_word_complication,$photo_general,$note_photo_tag);
   
        
        
    $stmt_modal___complications->execute();


    $LAST_ID = $stmt_modal___complications->insert_id;

 // insert into logs
 if($stmt_modal___complications){
    echo logs("MODALITY","COMPLICATIONS","ADD","modal___complications",$LAST_ID);

}






    header('Location: ../front_end/add_modalities.php?id='.$modality_id.'#compli');
                    return;
	
	
}






// <!-- section for add Complication -->

if(isset($_POST['edit_complications'])){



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
   move_uploaded_file($file_tmp1,"../images/Complications/".$file_name1);
   $photo_general="../images/Complications/".$file_name1;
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




$possible_compination=$_POST['possible_compination'];
$link_complication=$_POST['link_complication'];
$link_word_complication=$_POST['link_word_complication'];
$note_photo_tag=$_POST['note_photo_tag'];



$description_complication=$_POST['description_complication'];
$description_possible_cause=$_POST['description_possible_cause'];
$description_management=$_POST['description_management'];

$edit_complication_id=$_POST['edit_complication_id'];



if($link_complication!='' && $link_word_complication!='' ){
	$prepared_note__complication = prepare_notes_with_link($description_complication,$link_word_complication,$link_complication);
	$prepared_note__possible_cause = prepare_notes_with_link($description_possible_cause,$link_word_complication,$link_complication);
	$prepared_note__management = prepare_notes_with_link($description_management,$link_word_complication,$link_complication);


}
	else{
        $prepared_note__complication = $description_complication;
        $prepared_note__possible_cause = $description_possible_cause;
        $prepared_note__management = $description_management;
	}


$stmt_update_ = $con->prepare("UPDATE modal___complications SET posiible_complications=?,complication_notes=?,possible_cause=?,management=?,link=?,link_word=?,image=?,image_tag=? WHERE id = ?");
$stmt_update_->bind_param("ssssssssi", $possible_compination,$prepared_note__complication,$prepared_note__possible_cause,$prepared_note__management,$link_complication,$link_word_complication,$photo_general,$note_photo_tag,$edit_complication_id);
$stmt_update_->execute();


// insert into logs
if($stmt_update_){
    echo logs("MODALITY","COMPLICATIONS","EDIT","modal___complications",$edit_complication_id);

}

    header('Location: ../front_end/add_modalities.php?id='.$modality_id.'#compli');
                    return;
	
	
}






if(isset($_GET['del_id_exp'])){
	
 


// delete from  
$stmt_delte_natural_medical_uses= $con->prepare("DELETE FROM modal___complications WHERE id = ?");
$stmt_delte_natural_medical_uses->bind_param("i", $_GET['del_id_exp']);

$stmt_delte_natural_medical_uses->execute();

// insert into logs
if($stmt_delte_natural_medical_uses){
    echo logs("MODALITY","COMPLICATIONS","DELETE","modal___complications",$_GET['del_id_exp']);

}

$stmt_delte_natural_medical_uses->close();
	 
	 header('Location: ../front_end/add_modalities.php?id='.$modality_id.'#compli');
				return;
	
}

?>















 