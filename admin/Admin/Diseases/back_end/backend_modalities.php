<?php
include "../../session_manager.php";
session_validation(array(ADMIN_ROLE_ID));

include("../../../dbConnect.php");
include("php_functions_disease.php");
$Diseases_id=$_SESSION['Diseases_id'];

include("../../function_logs.php");




// <!-- add modality -->
if(isset($_POST['add_modality'])){

 
    // 1. insert in to disease___modality

      $mod_condition=$_POST['mod_condition'];
     $mod_mod_name=$_POST['mod_mod_name'];
          $mod_under=$_POST['mod_under'];
     $mod_procedures=$_POST['mod_procedures'];
     $mod_reference=$_POST['mod_reference'];
      
     
 


    $stmt_main_heading = $con->prepare("INSERT INTO disease___modalities (dis_id,conditions,modality,modality_under,procedures,reference) VALUES (?,?,?,?,?,?)");
    $stmt_main_heading->bind_param("isssss",  $Diseases_id,$mod_condition,$mod_mod_name,$mod_under,$mod_procedures,$mod_reference);
   
        
        
    $stmt_main_heading->execute();


    // 2. get last inserted id
    $LAST_ID = $stmt_main_heading->insert_id;

     // insert into logs
	 if($stmt_main_heading){
		echo logs("DISEASES","MODALITY","ADD","disease___modalities",$LAST_ID);
	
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
           
$ref_tableName="disease___modalities";
$context="MODALITY";

$stmt_efficency_set_map->execute();

$LAST_ID_EFF = $stmt_efficency_set_map->insert_id;
   // insert into logs
   if($stmt_efficency_set_map){
    echo logs("DRUGS","MODALITY EFFICENCY SET","ADD","efficency_set_map",$LAST_ID_EFF);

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
move_uploaded_file($file_tmp1,"../images/Modality /".$file_name1);
$photo_general="../images/Modality /".$file_name1;
               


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
$ref_tableName="disease___modalities";
$ref_id=$LAST_ID ;
$context="MODALITY";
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
    echo logs("DISEASES","MODALITY NOTES","ADD","disease___notes",$LAST_ID_NOTE);

} 

header('Location: ../front_end/add_diseases.php?id='. $Diseases_id.'#modality');
return;

}

















 
// // <!-- edit modality -->
if(isset($_POST['edit_mod'])){

      echo  $edit_id=$_POST['edit_id'];
       $mod_condition=$_POST['mod_condition'];
    
            $mod_under=$_POST['mod_under'];
       $mod_procedures=$_POST['mod_procedures'];
       $mod_reference=$_POST['mod_reference'];
      
       if(isset($_POST['mod_mod_name'])){

        $mod_mod_name=$_POST['mod_mod_name'];
       }else{
        $mod_mod_name=$_POST['mod_hoodden'];
        
       }
    
     
  
    // 1 . update  in to disease___modality
    $stmt_update_exper = $con->prepare("UPDATE disease___modalities SET conditions=?,modality=?,modality_under=?,procedures=?,reference=? WHERE id = ?");
    $stmt_update_exper->bind_param("sssssi",$mod_condition,$mod_mod_name,$mod_under,$mod_procedures,$mod_reference,$edit_id);



  

   
    
    $stmt_update_exper->execute();
    

     // insert into logs
 if($stmt_update_exper){
    echo logs("DISEASES","MODALITY","EDIT","disease___modalities",$edit_id);

} 
    




// delete row of efficency_set_map 

     
$statement_delete_efficency =$con->prepare("DELETE FROM efficency_set_map WHERE ref_id=? AND ref_tableName='disease___modalities' AND context='MODALITY'");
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
       
    $ref_tableName="disease___modalities";
    $context="MODALITY";

    $stmt_efficency_set_map->execute();

    $LAST_ID_EFF = $stmt_efficency_set_map->insert_id;

// insert into logs
if($stmt_efficency_set_map){
    echo logs("DISEASES","MODALITY EFFICENCY SET","EDIT","efficency_set_map",$LAST_ID_EFF);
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
move_uploaded_file($file_tmp1,"../images/Modality /".$file_name1);
$photo_general="../images/Modality /".$file_name1;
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
        echo logs("DISEASES","MODALITY NOTES","EDIT","disease___notes",$notes_id);
    
    } 
 header('Location: ../front_end/add_diseases.php?id='.$Diseases_id.'#modality');
 return;


}










// // <!-- detele   -->

if(isset($_GET['del_id'])){
	
	echo $del_id= $_GET['del_id'];
	//  delete from  drug___part_used
	$stmt_delte_partt= $con->prepare("DELETE FROM disease___modalities WHERE id = ?");
$stmt_delte_partt->bind_param("i", $del_id);
$stmt_delte_partt->execute();


 
   // insert into logs
   if($stmt_delte_partt){
    echo logs("DISEASES","MODALITY","DELETE","disease___modalities",$del_id);

} 

$stmt_delte_partt->close();

// delete from notes
$stmt_delte_natural_content_notes= $con->prepare("DELETE FROM disease___notes WHERE ref_id = ? and ref_tableName=? and context=? ");
$stmt_delte_natural_content_notes->bind_param("iss", $_GET['del_id_exp'],$table,$context);

$table="disease___modalities";
$context="MODALITY";
 
 
$stmt_delte_natural_content_notes->execute();
 // insert into logs
 if($stmt_delte_partt){
    echo logs("DISEASES","MODALITY NOTES","DELETE","disease___notes","");

} ;
	 
	 header('Location: ../front_end/add_diseases.php?id='.$Diseases_id.'#modality');
				return;
	
}





// add medicine Used
 
if(isset($_POST['add_modality_medicine_used'])){




     $select_for_mod_med=$_POST['select_for_mod_med'];
    $type=$_POST['type_content'];
    

    // 1. if type id 0 , then its single drug
    // 2. if type id 0 , then its suppliments
    //  else its formula


    if($type==0){
      ECHO  $type_id=$_POST['select_for_mod_med_single_drug'];
      ECHO  $part_used_or_som=$_POST['mod_part_used'];
    }else if($type==1){
        $type_id=$_POST['select_for_mod_med_suppli'];
        $part_used_or_som="";
    }else if($type==2){
        $type_id=$_POST['select_for_mod_med_form'];
        $part_used_or_som=$_POST['mod_som'];
    }else{
        $mod_med_used=$_POST['mod_med_used'];

        // insert into disease___modalities_medicin_used_names
        $stmt_main_heading_name = $con->prepare("INSERT INTO disease___modalities_medicin_used_names (name) VALUES (?)");
        $stmt_main_heading_name->bind_param("s", $mod_med_used );
       $stmt_main_heading_name->execute();

       //  get last inserted id
    $LAST_ID_names = $stmt_main_heading_name->insert_id;

    $type_id=$LAST_ID_names;
    $part_used_or_som="";

    }

    $mod_dosage_under=$_POST['mod_dosage_under'];
    $mod_som_dosag=$_POST['mod_som_dosag'];

 
 


    $stmt_main_heading = $con->prepare("INSERT INTO disease___modalities_medicin_used (dis_id,mod_id,type,type_id,som_partused,dosage_under,dosage_som) VALUES (?,?,?,?,?,?,?)");
    $stmt_main_heading->bind_param("iiiisss",  $Diseases_id,$select_for_mod_med,$type,$type_id,$part_used_or_som,$mod_dosage_under,$mod_som_dosag);
   
        
        
    $stmt_main_heading->execute();


    // 2. get last inserted id
    $LAST_ID = $stmt_main_heading->insert_id;

     // insert into logs
	 if($stmt_main_heading){
		echo logs("DISEASES","MODALITY MEDICINE USED","ADD","disease___modalities_medicin_used",$LAST_ID);
	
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
move_uploaded_file($file_tmp1,"../images/Modality/".$file_name1);
$photo_general="../images/Modality/".$file_name1;
               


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
$ref_tableName="disease___modalities_medicin_used";
$ref_id=$LAST_ID ;
$context="MODALITY MEDICINE USED";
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
    echo logs("DISEASES","MODALITY MEDICINE USED NOTES","ADD","disease___notes",$LAST_ID_NOTE);

} 

header('Location: ../front_end/add_diseases.php?id='. $Diseases_id.'#modality');
return;

}






// edit medicine used
 
if(isset($_POST['edit_medicine_used'])){

    $edit_id=$_POST['edit_id'];



    $query_select_for___contents = $con->prepare("SELECT type,type_id,som_partused FROM `disease___modalities_medicin_used` WHERE id=?");
    $query_select_for___contents->bind_param("i",$edit_id);
     
    $query_select_for___contents->execute();
    $result_content = $query_select_for___contents->get_result();
    
    while($row_content= $result_content->fetch_assoc()) {  
 echo $type_id_older=$row_content['type_id'];
 $part_used_old=$row_content['som_partused'];

    }
 
  
       $type_content_edit=$_POST['type_content_edit'];
    
    // single drug 
    if($type_content_edit==0){
        // assign type id in to variable
        $type_id=$_POST['select_for_mod_med_single_drug_edit'];

        // check type id is null
        if($type_id===" "){
            $type_id=$type_id_older;
        }     

        // assign part used in to variable
        $part_used_som=$_POST['mod_part_used_edit'];
        // check prt used is null
        if($part_used_som==" "){
            $part_used_som= $part_used_old;
           
        }
        

    }else if($type_content_edit==1){
       // assign type id in to variable
       $type_id=$_POST['select_for_mod_med_suppli_edit'];
        // check type id is null
        if($type_id==" "){
            $type_id=$type_id_older;
        }   
        $part_used_som="";
    }else if($type_content_edit==2){
         // assign type id in to variable
       $type_id=$_POST['select_for_mod_med_form_edit'];
       // check type id is null
       if($type_id==" "){
           $type_id=$type_id_older;
       }   

        // assign part used in to variable
        $part_used_som=$_POST['mod_som'];
        // check prt used is null
        if($part_used_som==""){
            $part_used_som= $part_used_old;
           
        }
      
    }else{
        
        // assign type id in to variable
        $type_name=$_POST['mod_med_used_edit'];
        // check type id is null
        if($type_name==""){
            $type_id=$type_id_older;
        }   else{

             // insert into disease___modalities_medicin_used_names
          $stmt_main_heading_name = $con->prepare("INSERT INTO disease___modalities_medicin_used_names (name) VALUES (?)");
          $stmt_main_heading_name->bind_param("s", $type_name );
         $stmt_main_heading_name->execute();
  
         //  get last inserted id
      $LAST_ID_names = $stmt_main_heading_name->insert_id;
      $type_id=$LAST_ID_names;

        }
         
        $part_used_som="";
    }
 
       $mod_dosage_under_edit=$_POST['mod_dosage_under_edit'];
      $mod_som_dosag_edit=$_POST['mod_som_dosag_edit'];


  $stmt_update_exper = $con->prepare("UPDATE disease___modalities_medicin_used SET type=?, type_id=?,som_partused=?,dosage_under=?,dosage_som=? WHERE id = ?");
  $stmt_update_exper->bind_param("iisssi",$type_content_edit,$type_id,$part_used_som,$mod_dosage_under_edit,$mod_som_dosag_edit,$edit_id);
    $stmt_update_exper->execute();

 
//    // insert into logs
if($stmt_update_exper){
  echo logs("DISEASES","MODALITY MEDICINE USED","EDIT","disease___modalities_medicin_used",$edit_id);

} 
  

 
// // 6 . update in to notes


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
move_uploaded_file($file_tmp1,"../images/Modality/".$file_name1);
$photo_general="../images/Modality/".$file_name1;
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
      echo logs("DISEASES","MODALITY MEDICINE USED NOTES","EDIT","disease___notes",$notes_id);
  
  } 
header('Location: ../front_end/add_diseases.php?id='.$Diseases_id.'#modality');
return;


}














// delete medicine used

if(isset($_GET['del_id_med_sed'])){
	
	echo $del_id= $_GET['del_id_med_sed'];
	//  delete from  drug___part_used
	$stmt_delte_partt= $con->prepare("DELETE FROM disease___modalities_medicin_used WHERE id = ?");
$stmt_delte_partt->bind_param("i", $del_id);
$stmt_delte_partt->execute();


 
   // insert into logs
   if($stmt_delte_partt){
    echo logs("DISEASES","MODALITY MEDICINE USED","DELETE","disease___modalities_medicin_used",$del_id);

} 

$stmt_delte_partt->close();

// delete from notes
$stmt_delte_natural_content_notes= $con->prepare("DELETE FROM disease___notes WHERE ref_id = ? and ref_tableName=? and context=? ");
$stmt_delte_natural_content_notes->bind_param("iss", $_GET['del_id_exp'],$table,$context);

$table="disease___modalities_medicin_used";
$context="MODALITY MEDICINE USED";
 
 
$stmt_delte_natural_content_notes->execute();
 // insert into logs
 if($stmt_delte_partt){
    echo logs("DISEASES","MODALITY MEDICINE USED NOTES","DELETE","disease___notes","");

} ;
	 
	 header('Location: ../front_end/add_diseases.php?id='.$Diseases_id.'#modality');
				return;
	
}





  ?>