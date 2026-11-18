<?php
include "../../session_manager.php";
session_validation(array(ADMIN_ROLE_ID));

include("../../../dbConnect.php");
include("php_functions_disease.php");
$Diseases_id=$_SESSION['Diseases_id'];

include("../../function_logs.php");




// <!-- add modern -->
if(isset($_POST['add_modern'])){

 
    // 1. insert in to disease___modern

      $modern_dis_con=$_POST['modern_dis_con'];
     $modern_cat=$_POST['modern_cat'];
          $modern_ther=$_POST['modern_ther'];
     $modern_genme=$_POST['modern_genme'];
     $modern_dosag=$_POST['modern_dosag'];
     $modern_dos_form=$_POST['modern_dos_form'];
     $modern_roa=$_POST['modern_roa'];
     $modern_legal_sta=$_POST['modern_legal_sta'];
     
     

 



    //  $stmt_main_heading = $con->prepare("INSERT INTO disease___modern (dis_id,drug_id,conditions) VALUES (?,?,?)");
    //  $stmt_main_heading->bind_param("iis",  $Diseases_id,$dis_drug,$dis_condition);
    
        


    $stmt_main_heading = $con->prepare("INSERT INTO disease___modern_medicine (dis_id,conditions,category,theraputic_class,generic_name,dosage,dosage_form,roa,legal_status) VALUES (?,?,?,?,?,?,?,?,?)");
    $stmt_main_heading->bind_param("issssssss",  $Diseases_id,$modern_dis_con,$modern_cat,$modern_ther,$modern_genme,$modern_dosag,$modern_dos_form,$modern_roa,$modern_legal_sta);
   
        
        
    $stmt_main_heading->execute();


    // 2. get last inserted id
    $LAST_ID = $stmt_main_heading->insert_id;

     // insert into logs
	 if($stmt_main_heading){
		echo logs("DISEASES","MODERN MEDICINE","ADD","disease___modern_medicine",$LAST_ID);
	
    } 
    
 
   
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
move_uploaded_file($file_tmp1,"../images/Modern_med/".$file_name1);
$photo_general="../images/Modern_med/".$file_name1;
               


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
$ref_tableName="disease___modern_medicine";
$ref_id=$LAST_ID ;
$context="MODERN MEDICINE";
if($note_link!='' && $note_link_word!=''){
	$prepared_note_description = prepare_notes_with_link($note_description,$note_link_word,$note_link);
	}
	else{
		$prepared_note_description = $note_description;
	}
 

$stmt_EXPE_notes->execute();
$LAST_ID_NOTE = $stmt_EXPE_notes->insert_id;

 // insert into logs
 if($stmt_main_heading){
    echo logs("DISEASES","MODERN MEDICINE NOTES","ADD","disease___notes",$LAST_ID_NOTE);

} 

header('Location: ../front_end/add_diseases.php?id='. $Diseases_id.'#modern');
return;

}

















 
// // <!-- edit modern -->
if(isset($_POST['edit_mode'])){

       $edit_id=$_POST['edit_id'];
   
       $modern_dis_con=$_POST['modern_dis_con'];
       $modern_cat=$_POST['modern_cat'];
            $modern_ther=$_POST['modern_ther'];
       $modern_genme=$_POST['modern_genme'];
       $modern_dosag=$_POST['modern_dosag'];
       $modern_dos_form=$_POST['modern_dos_form'];
       $modern_roa=$_POST['modern_roa'];
       $modern_legal_sta=$_POST['modern_legal_sta'];
       
       
    
     
  
    // 1 . update  in to disease___modern
    $stmt_update_exper = $con->prepare("UPDATE disease___modern_medicine SET conditions=?,category=?,theraputic_class=?,generic_name=?,dosage=?,dosage_form=?,roa=?,legal_status=? WHERE id = ?");
    $stmt_update_exper->bind_param("ssssssssi",$modern_dis_con,$modern_cat,$modern_ther,$modern_genme,$modern_dosag,$modern_dos_form,$modern_roa,$modern_legal_sta,$edit_id);



  

   
    
    $stmt_update_exper->execute();
    

     // insert into logs
 if($stmt_update_exper){
    echo logs("DISEASES","MODERN MEDICINE","EDIT","disease___modern_medicine",$edit_id);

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
move_uploaded_file($file_tmp1,"../images/Modern_med/".$file_name1);
$photo_general="../images/Modern_med/".$file_name1;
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
        echo logs("DISEASES","MODERN MEDICINE NOTES","EDIT","disease___notes",$notes_id);
    
    } 
 header('Location: ../front_end/add_diseases.php?id='.$Diseases_id.'#modern');
 return;


}










// // <!-- detele   -->



 
if(isset($_GET['del_id'])){
	
	echo $del_id= $_GET['del_id'];
	//  delete from  drug___part_used
	$stmt_delte_partt= $con->prepare("DELETE FROM disease___modern_medicine WHERE id = ?");
$stmt_delte_partt->bind_param("i", $del_id);
$stmt_delte_partt->execute();


 
   // insert into logs
   if($stmt_delte_partt){
    echo logs("DISEASES","MODERN MEDICINE","DELETE","disease___modern_medicine",$del_id);

} 

$stmt_delte_partt->close();

// delete from notes
$stmt_delte_natural_content_notes= $con->prepare("DELETE FROM disease___notes WHERE ref_id = ? and ref_tableName=? and context=? ");
$stmt_delte_natural_content_notes->bind_param("iss", $_GET['del_id_exp'],$table,$context);

$table="disease___modern_medicine";
$context="MODERN MEDICINE";
 
 
$stmt_delte_natural_content_notes->execute();
 // insert into logs
 if($stmt_delte_partt){
    echo logs("DISEASES","MODERN MEDICINE NOTES","DELETE","disease___notes","");

} ;
	 
	 header('Location: ../front_end/add_diseases.php?id='.$Diseases_id.'#modern');
				return;
	
}

  ?>