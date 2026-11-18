<?php
include "../../session_manager.php";
session_validation(array(ADMIN_ROLE_ID));

include("../../../dbConnect.php");
include("php_functions_disease.php");
$Diseases_id=$_SESSION['Diseases_id'];

include("../../function_logs.php");




// <!-- add formulation -->
if(isset($_POST['add_formulations'])){

 
    // 1. insert in to disease___formulation

      $for_condition=$_POST['for_condition'];
     $for_id=$_POST['for_id'];
          $for_dosage=$_POST['for_dosage'];
     $for_roa=$_POST['for_roa'];
     $for_company=$_POST['for_company'];
   
     
     

 



    //  $stmt_main_heading = $con->prepare("INSERT INTO disease___formulation (dis_id,drug_id,conditions) VALUES (?,?,?)");
    //  $stmt_main_heading->bind_param("iis",  $Diseases_id,$dis_drug,$dis_condition);
    
        


    $stmt_main_heading = $con->prepare("INSERT INTO disease___formulations (dis_id,conditions,formula_id,roa,dosage,company) VALUES (?,?,?,?,?,?)");
    $stmt_main_heading->bind_param("isisss",  $Diseases_id,$for_condition,$for_id,$for_dosage,$for_roa,$for_company);
   
        
        
    $stmt_main_heading->execute();


    // 2. get last inserted id
    $LAST_ID = $stmt_main_heading->insert_id;

     // insert into logs
	 if($stmt_main_heading){
		echo logs("DISEASES","FORMULATIONS","ADD","disease___formulations",$LAST_ID);
	
    } 
    
    // 4. check efficency set is not empty
    if($_POST['eff_set_select']){

        // 5. get count of efficeny set array
        echo   $count_essSet=count($_POST['eff_set_select']);

        // 6. insert efficency to efficency_set_map
         for($i=0; $i<$count_essSet; $i++){
             $efficency_set=$_POST['eff_set_select'][$i];


          $stmt_efficency_set_map = $con->prepare("INSERT INTO efficency_set_map (ref_id, efficency_id,ref_tableName,context) VALUES (?, ?, ?, ?)");
          $stmt_efficency_set_map->bind_param("iiss", $LAST_ID,$efficency_set,$ref_tableName,$context);
           
$ref_tableName="disease___formulations";
$context="FORMULATIONS";

$stmt_efficency_set_map->execute();

$LAST_ID_EFF = $stmt_efficency_set_map->insert_id;
   // insert into logs
   if($stmt_efficency_set_map){
    echo logs("DRUGS","FORMULATIONS EFFICENCY SET","ADD","efficency_set_map",$LAST_ID_EFF);

} 

         }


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
move_uploaded_file($file_tmp1,"../images/Formulations/".$file_name1);
$photo_general="../images/Formulations/".$file_name1;
               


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
$ref_tableName="disease___formulations";
$ref_id=$LAST_ID ;
$context="FORMULATIONS";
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
    echo logs("DISEASES","FORMULATIONS NOTES","ADD","disease___notes",$LAST_ID_NOTE);

} 

header('Location: ../front_end/add_diseases.php?id='. $Diseases_id.'#formulation');
return;

}

















 
// // <!-- edit formulation -->
if(isset($_POST['edit_formulations'])){

       $edit_id=$_POST['edit_id'];
     $for_condition=$_POST['for_condition'];
     $for_id=$_POST['for_id'];
          $for_dosage=$_POST['for_dosage'];
     $for_roa=$_POST['for_roa'];
     $for_company=$_POST['for_company'];
    
     
  
    // 1 . update  in to disease___formulation
    $stmt_update_exper = $con->prepare("UPDATE disease___formulations SET conditions=?,formula_id=?,roa=?,dosage=?,company=? WHERE id = ?");
    $stmt_update_exper->bind_param("sisssi",$for_condition,$for_id,$for_roa,$for_dosage,$for_company,$edit_id);



  

   
    
    $stmt_update_exper->execute();
    

     // insert into logs
 if($stmt_update_exper){
    echo logs("DISEASES","FORMULATIONS","EDIT","disease___formulations",$edit_id);

} 
    




// delete row of efficency_set_map 

     
$statement_delete_efficency =$con->prepare("DELETE FROM efficency_set_map WHERE ref_id=? AND ref_tableName='disease___formulations' AND context='FORMULATIONS'");
$statement_delete_efficency->bind_param("i", $edit_id);
$statement_delete_efficency->execute();
// $statement_delete_efficency->close();

// 5 . insert into efficency_set_map



if($_POST['eff_set_select']){

    // 5. get count of efficeny set array
    echo   $count_essSet=count($_POST['eff_set_select']);

    // 6. insert efficency to efficency_set_map
     for($i=0; $i<$count_essSet; $i++){
         $efficency_set=$_POST['eff_set_select'][$i];


      $stmt_efficency_set_map = $con->prepare("INSERT INTO efficency_set_map (ref_id, efficency_id,ref_tableName,context) VALUES (?, ?, ?, ?)");
      $stmt_efficency_set_map->bind_param("iiss", $edit_id,$efficency_set,$ref_tableName,$context);
       
    $ref_tableName="disease___formulations";
    $context="FORMULATIONS";

    $stmt_efficency_set_map->execute();

    $LAST_ID_EFF = $stmt_efficency_set_map->insert_id;

// insert into logs
if($stmt_efficency_set_map){
    echo logs("DISEASES","FORMULATIONS EFFICENCY SET","EDIT","efficency_set_map",$LAST_ID_EFF);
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
move_uploaded_file($file_tmp1,"../images/Formulations/".$file_name1);
$photo_general="../images/Formulations/".$file_name1;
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
        echo logs("DISEASES","FORMULATIONS NOTES","EDIT","disease___notes",$notes_id);
    
    } 
 header('Location: ../front_end/add_diseases.php?id='.$Diseases_id.'#formulation');
 return;


}










// // <!-- detele   -->



 
if(isset($_GET['del_id'])){
	
	echo $del_id= $_GET['del_id'];
	//  delete from  drug___part_used
	$stmt_delte_partt= $con->prepare("DELETE FROM disease___formulations WHERE id = ?");
$stmt_delte_partt->bind_param("i", $del_id);
$stmt_delte_partt->execute();


 
   // insert into logs
   if($stmt_delte_partt){
    echo logs("DISEASES","FORMULATIONS","DELETE","disease___formulations",$del_id);

} 

$stmt_delte_partt->close();

// delete from notes
$stmt_delte_natural_content_notes= $con->prepare("DELETE FROM disease___notes WHERE ref_id = ? and ref_tableName=? and context=? ");
$stmt_delte_natural_content_notes->bind_param("iss", $_GET['del_id_exp'],$table,$context);

$table="disease___formulations";
$context="FORMULATIONS";
 
 
$stmt_delte_natural_content_notes->execute();
 // insert into logs
 if($stmt_delte_partt){
    echo logs("DISEASES","FORMULATIONS NOTES","DELETE","disease___notes","");

} ;
	 
	 header('Location: ../front_end/add_diseases.php?id='.$Diseases_id.'#formulation');
				return;
	
}

  ?>