



<?php
include "../../session_manager.php";
session_validation(array(ADMIN_ROLE_ID));

include("../../../dbConnect.php");
include("php_functions_disease.php");
$Diseases_id=$_SESSION['Diseases_id'];

include("../../function_logs.php");




// <!-- add  -->
if(isset($_POST['btn_add_diet'])){

 
    // 1. insert in to disease___diet_life_cycle

     $main_heading=$_POST['main_heading'];
   
     $query_select_check_head= $con->prepare("SELECT   id,main_heading FROM disease___diet_life_cycle where main_heading=? and dis_id=? ");
     $query_select_check_head->bind_param("si", $main_heading,$Diseases_id );
     $query_select_check_head->execute();
 
     $result_check_head = $query_select_check_head->get_result();
 
     while($row_select_exp = $result_check_head->fetch_assoc()) { 
          $last_id_prev=$row_select_exp['id'];
     }
 
      $numberofrows___check_head = $result_check_head->num_rows;
     
 
      if($numberofrows___check_head==0){

     
    $stmt_main_heading = $con->prepare("INSERT INTO disease___diet_life_cycle (main_heading,dis_id) VALUES (?,?)");
    $stmt_main_heading->bind_param("si", $main_heading, $Diseases_id);
   
        
        
    $stmt_main_heading->execute();


    // 2. get last inserted id
    $LAST_ID = $stmt_main_heading->insert_id;

}else{
    $LAST_ID =$last_id_prev;
}
     // insert into logs
 
		echo logs("DISEASES","DIET AND LIFESTYLE","ADD","disease___diet_life_cycle",$LAST_ID);
	
	 
   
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
move_uploaded_file($file_tmp1,"../images/Diet_and_Lifestyle/".$file_name1);
$photo_general="../images/Diet_and_Lifestyle/".$file_name1;
               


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
$ref_tableName="disease___diet_life_cycle";
$ref_id=$LAST_ID ;
$context="DIET AND LIFESTYLE";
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
    echo logs("DISEASES","DIET AND LIFESTYLE NOTES","ADD","disease___notes",$LAST_ID_NOTE);

} 

header('Location: ../front_end/add_diseases.php?id='. $Diseases_id.'#diet');
return;

}

















 
// // <!-- edit Classic -->
if(isset($_POST['edit_diet'])){

     $edit_id=$_POST['edit_id'];
   
        $main_heading=$_POST['main_heading'];
 
        // check main heading alredy add or new
        $query_select_check_head= $con->prepare("SELECT   id,main_heading FROM disease___diet_life_cycle where main_heading=? ");
        $query_select_check_head->bind_param("s", $main_heading );
        $query_select_check_head->execute();
    
        $result_check_head = $query_select_check_head->get_result();
   
        while($row_select_exp = $result_check_head->fetch_assoc()) { 
             $last_id_prev=$row_select_exp['id'];
        }
   
         $numberofrows___check_head = $result_check_head->num_rows;
        
   
         if($numberofrows___check_head==0){
  
    // 1 . update  in to disease___diet_life_cycle
    $stmt_update_exper = $con->prepare("UPDATE disease___diet_life_cycle SET main_heading = ?  WHERE id = ?");
    $stmt_update_exper->bind_param("si",$main_heading,  $edit_id);



   
    
    $stmt_update_exper->execute();
}else{
    $edit_id= $last_id_prev;
  }
    

     // insert into logs
 
    echo logs("DISEASES","DIET AND LIFESTYLE","EDIT","disease___diet_life_cycle",$edit_id);

 
    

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
move_uploaded_file($file_tmp1,"../images/Diet_and_Lifestyle/".$file_name1);
$photo_general="../images/Diet_and_Lifestyle/".$file_name1;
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
 
 $stmt_update_part_used_notes = $con->prepare("UPDATE disease___notes SET heading = ?,notes = ?,	link = ?,		link_word = ?,		photo = ?,	photo_tag = ?, ref_id=? WHERE id = ?");
 $stmt_update_part_used_notes->bind_param("ssssssii", $note_heading,$prepared_note_description,$note_link,$note_link_word,$note_photo_edit,$note_photo_tag,$edit_id,$notes_id);
 $stmt_update_part_used_notes->execute();
 
     // insert into logs
     if($stmt_update_part_used_notes){
        echo logs("DISEASES","DIET AND LIFESTYLE NOTES","EDIT","disease___notes",$notes_id);
    
    } 
 header('Location: ../front_end/add_diseases.php?id='.$Diseases_id.'#diet');
 return;


}










// // <!-- detele   -->



 
if(isset($_GET['del_id'])){
	
	echo $del_id= $_GET['del_id'];
	//  delete from  drug___part_used
	$stmt_delte_partt= $con->prepare("DELETE FROM disease___diet_life_cycle WHERE id = ?");
$stmt_delte_partt->bind_param("i", $del_id);
$stmt_delte_partt->execute();


 
   // insert into logs
   if($stmt_delte_partt){
    echo logs("DISEASES","DIET AND LIFESTYLE","DELETE","disease___diet_life_cycle",$del_id);

} 

$stmt_delte_partt->close();

// delete from notes
$stmt_delte_natural_content_notes= $con->prepare("DELETE FROM disease___notes WHERE ref_id = ? and ref_tableName=? and context=? ");
$stmt_delte_natural_content_notes->bind_param("iss", $_GET['del_id_exp'],$table,$context);

$table="disease___diet_life_cycle";
$context="DIET AND LIFESTYLE";
 
 
$stmt_delte_natural_content_notes->execute();
 // insert into logs
 if($stmt_delte_partt){
    echo logs("DISEASES","DIET AND LIFESTYLE NOTES","DELETE","disease___notes","");

} ;
	 
	 header('Location: ../front_end/add_diseases.php?id='.$Diseases_id.'#diet');
				return;
	
}

   

 

//  <!-- add diet in table -->
 
if(isset($_POST['add_diet_table'])){

 
    // 1. insert in to disease___diet_life_cycle

     $life_type=$_POST['life_type'];
     $life_remedy=$_POST['life_remedy'];
     $life_status=$_POST['life_status'];
   
   


     
    $stmt_main_heading = $con->prepare("INSERT INTO disease___diet_life_cycle_table (dis_id,type,remedy,status) VALUES (?,?,?,?)");
    $stmt_main_heading->bind_param("iiss",  $Diseases_id,$life_type,$life_remedy,$life_status);
   
        
        
    $stmt_main_heading->execute();


    // 2. get last inserted id
    $LAST_ID = $stmt_main_heading->insert_id;

     // insert into logs
	 if($stmt_main_heading){
		echo logs("DISEASES","DIET AND LIFESTYLE TABLE","ADD","disease___diet_life_cycle_table",$LAST_ID);
	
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
           
$ref_tableName="disease___diet_life_cycle_table";
$context="DIET AND LIFESTYLE TABLE";

$stmt_efficency_set_map->execute();

$LAST_ID_EFF = $stmt_efficency_set_map->insert_id;
   // insert into logs
   if($stmt_efficency_set_map){
    echo logs("DRUGS","DIET AND LIFESTYLE TABLE EFFICENCY SET","ADD","efficency_set_map",$LAST_ID_EFF);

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
move_uploaded_file($file_tmp1,"../images/Diet_and_Lifestyle/".$file_name1);
$photo_general="../images/Diet_and_Lifestyle/".$file_name1;
               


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
$ref_tableName="disease___diet_life_cycle_table";
$ref_id=$LAST_ID ;
$context="DIET AND LIFESTYLE TABLE";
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
    echo logs("DISEASES","DIET AND LIFESTYLE TABLE NOTES","ADD","disease___notes",$LAST_ID_NOTE);

} 

header('Location: ../front_end/add_diseases.php?id='. $Diseases_id.'#diet');
return;

}







// edit diet table
 
if(isset($_POST['edit_deit_table'])){

     $edit_id=$_POST['edit_id'];

    $life_type=$_POST['life_type'];
    $life_remedy=$_POST['life_remedy'];
    $life_status=$_POST['life_status'];
 
   // 1 . update  in to disease___diet_life_cycle
   $stmt_update_exper = $con->prepare("UPDATE disease___diet_life_cycle_table SET type=?,remedy=?,status=?  WHERE id = ?");
   $stmt_update_exper->bind_param("issi",$life_type,  $life_remedy, $life_status,$edit_id );



  
   
   $stmt_update_exper->execute();
   

    // insert into logs
if($stmt_update_exper){
   echo logs("DISEASES","DIET AND LIFESTYLE TABLE","EDIT","disease___diet_life_cycle",$edit_id);

} 
   


// delete row of efficency_set_map 

     
$statement_delete_efficency =$con->prepare("DELETE FROM efficency_set_map WHERE ref_id=? AND ref_tableName='disease___diet_life_cycle_table' AND context='DIET AND LIFESTYLE TABLE'");
$statement_delete_efficency->bind_param("i", $edit_id);
$statement_delete_efficency->execute();
 

// 5 . insert into efficency_set_map


   // 4. check efficency set is not empty
   if($_POST['eff_set_select']){

    // 5. get count of efficeny set array
    echo   $count_essSet=count($_POST['eff_set_select']);

    // 6. insert efficency to efficency_set_map
     for($i=0; $i<$count_essSet; $i++){
         $efficency_set=$_POST['eff_set_select'][$i];


      $stmt_efficency_set_map = $con->prepare("INSERT INTO efficency_set_map (ref_id, efficency_id,ref_tableName,context) VALUES (?, ?, ?, ?)");
      $stmt_efficency_set_map->bind_param("iiss", $edit_id,$efficency_set,$ref_tableName,$context);
       
$ref_tableName="disease___diet_life_cycle_table";
$context="DIET AND LIFESTYLE TABLE";

$stmt_efficency_set_map->execute();

$LAST_ID_EFF = $stmt_efficency_set_map->insert_id;
// insert into logs
if($stmt_efficency_set_map){
echo logs("DRUGS","DIET AND LIFESTYLE TABLE EFFICENCY SET","ADD","efficency_set_map",$LAST_ID_EFF);

} 

     }


}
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
move_uploaded_file($file_tmp1,"../images/Diet_and_Lifestyle/".$file_name1);
$photo_general="../images/Diet_and_Lifestyle/".$file_name1;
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
       echo logs("DISEASES","DIET AND LIFESTYLE TABLE NOTES","EDIT","disease___notes",$notes_id);
   
   } 
header('Location: ../front_end/add_diseases.php?id='.$Diseases_id.'#diet');
return;


}





//  delete table
if(isset($_GET['del_id_table'])){
	
	echo $del_id= $_GET['del_id_table'];
	//  delete from  drug___part_used
	$stmt_delte_partt= $con->prepare("DELETE FROM disease___diet_life_cycle_table WHERE id = ?");
$stmt_delte_partt->bind_param("i", $del_id);
$stmt_delte_partt->execute();


 
   // insert into logs
   if($stmt_delte_partt){
    echo logs("DISEASES","DIET AND LIFESTYLE TABLE","DELETE","disease___diet_life_cycle_table",$del_id);

} 

$stmt_delte_partt->close();

// delete from notes
$stmt_delte_natural_content_notes= $con->prepare("DELETE FROM disease___notes WHERE ref_id = ? and ref_tableName=? and context=? ");
$stmt_delte_natural_content_notes->bind_param("iss", $_GET['del_id_exp'],$table,$context);

$table="disease___diet_life_cycle_table";
$context="DIET AND LIFESTYLE TABLE";
 
 
$stmt_delte_natural_content_notes->execute();
 // insert into logs
 if($stmt_delte_partt){
    echo logs("DISEASES","DIET AND LIFESTYLE TABLE NOTES","DELETE","disease___notes","");

} ;
	 
	 header('Location: ../front_end/add_diseases.php?id='.$Diseases_id.'#diet');
				return;
	
}
