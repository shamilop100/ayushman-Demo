



<?php
include "../../session_manager.php";
session_validation(array(ADMIN_ROLE_ID));

$formula_id=$_SESSION['formula_id'];
include("php_functions_for.php");
include("../../../dbConnect.php");

include("../../function_logs.php");





// <!-- add Experimental Pharmacology -->
if(isset($_POST['btn_add_basic_Pharmacology'])){

 
    // 1. insert in to for___basic_pharmacology
    $main_heading_index=$_POST['main_heading'];
    if($main_heading_index==0){
        $main_heading="General Details";
    } else if($main_heading_index==1){
        $main_heading="Therapeutic Category";
    } else if($main_heading_index==2){
        $main_heading="Dosage";
    } else {
        $main_heading="Routes Of Administration";
    }  


    $stmt_main_heading = $con->prepare("INSERT INTO for___basic_pharmacology (main__heading,	for_id,index_sort) VALUES (?,?,?)");
    $stmt_main_heading->bind_param("sii", $main_heading,$formula_id,$main_heading_index);
   
        
        
    $stmt_main_heading->execute();


    // 2. get last inserted id
    $LAST_ID = $stmt_main_heading->insert_id;
   

    // insert into logs
if($stmt_main_heading){
	echo logs("FORMULA","BASIC PHARMACOLOGY","ADD","for___basic_pharmacology",$LAST_ID);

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
move_uploaded_file($file_tmp1,"../images/Basic_Pharmacology/".$file_name1);
$photo_general="../images/Basic_Pharmacology/".$file_name1;
               


}
}else{
    $photo_general="../images/No_Image.png";
}




$stmt_EXPE_notes = $con->prepare("INSERT INTO for___notes (heading,notes,link,link_word,photo,photo_tag,ref_tableName,ref_id,context) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)");
$stmt_EXPE_notes->bind_param("sssssssis", $note_heading,$prepared_note_description,$note_link,$note_link_word, $note_photo,$note_photo_tag,$ref_tableName,$ref_id,$context);


$note_heading=$_POST['note_heading'];
$note_description=$_POST['note_description'];
$note_link=$_POST['note_link'];
$note_link_word=$_POST['note_link_word'];
$note_photo=$photo_general;
$note_photo_tag=$_POST['note_photo_tag'];
$ref_tableName="for___basic_pharmacology";
$ref_id=$LAST_ID ;
$context="BASIC PHARMACOLOGY";
if($note_link!='' && $note_link_word!=''){
	$prepared_note_description = prepare_notes_with_link($note_description,$note_link_word,$note_link);
	}
	else{
		$prepared_note_description = $note_description;
	}
 

$stmt_EXPE_notes->execute();
$LAST_ID_NOTES = $stmt_EXPE_notes->insert_id;
   

// insert into logs
if($stmt_EXPE_notes){
echo logs("FORMULA","BASIC PHARMACOLOGY NOTES","ADD","for___notes",$LAST_ID_NOTES);

}

 

header('Location: ../front_end/add_formulas.php?id='.$formula_id.'#basic_phar');
return;

}

















 
// <!-- edit Experimental Pharmacology -->
if(isset($_POST['edit_basic_Pharmacology'])){

     echo $edit_id=$_POST['edit_id'];
   
    // 1 . update  in to for___basic_pharmacology
    $stmt_update_exper = $con->prepare("UPDATE for___basic_pharmacology SET main__heading = ?,index_sort=? WHERE id = ?");
    $stmt_update_exper->bind_param("sii",$main_heading ,$main_heading_index,$edit_id);

    
    $main_heading_index=$_POST['main_heading'];
    if($main_heading_index==0){
        $main_heading="General Details";
    } else if($main_heading_index==1){
        $main_heading="Therapeutic Category";
    } else if($main_heading_index==2){
        $main_heading="Dosage";
    } else {
        $main_heading="Routes Of Administration";
    }  
    
    $stmt_update_exper->execute();
    
    
    // insert into logs
if($stmt_update_exper){
    echo logs("FORMULA","BASIC PHARMACOLOGY","EDIT","for___basic_pharmacology",$edit_id);
    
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
move_uploaded_file($file_tmp1,"../images/Basic_Pharmacology/".$file_name1);
$photo_general="../images/Basic_Pharmacology/".$file_name1;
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
 echo $note_description=$_POST['note_description'];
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
 
 
 $stmt_update_part_used_notes = $con->prepare("UPDATE for___notes SET heading = ?,notes = ?,	link = ?,		link_word = ?,		photo = ?,	photo_tag = ? WHERE id = ?");
 $stmt_update_part_used_notes->bind_param("ssssssi", $note_heading,$prepared_note_description,$note_link,$note_link_word,$note_photo_edit,$note_photo_tag,$notes_id);
 $stmt_update_part_used_notes->execute();

   // insert into logs
if($stmt_update_part_used_notes){
    echo logs("FORMULA","BASIC PHARMACOLOGY NOTES","EDIT","for___notes",$notes_id);
    
    }

 header('Location: ../front_end/add_formulas.php?id='.$formula_id.'#basic_phar');
 return;


}










// <!-- detele   -->



 
if(isset($_GET['del_id_exp'])){
	
	echo $del_id= $_GET['del_id_exp'];
	//  delete from  for___basic_pharmacology
	$stmt_delte_partt= $con->prepare("DELETE FROM for___basic_pharmacology WHERE id = ?");
$stmt_delte_partt->bind_param("i", $del_id);
$stmt_delte_partt->execute();

// insert into logs
if($stmt_delte_partt){
    echo logs("FORMULA","BASIC PHARMACOLOGY","DELETE","for___basic_pharmacology",$del_id);
    
    }

$stmt_delte_partt->close();

 



// delete from notes
$stmt_delte_natural_content_notes= $con->prepare("DELETE FROM for___notes WHERE ref_id = ? and ref_tableName=? and context=? ");
$stmt_delte_natural_content_notes->bind_param("iss", $_GET['del_id_exp'],$table,$context);

$table="for___basic_pharmacology";
$context="BASIC PHARMACOLOGY";
 
 
$stmt_delte_natural_content_notes->execute();


// insert into logs
if($stmt_delte_natural_content_notes){
    echo logs("FORMULA","BASIC PHARMACOLOGY NOTES","DELETE","for___notes","");
    
    }

$stmt_delte_natural_content_notes->close();
	 
header('Location: ../front_end/add_formulas.php?id='.$formula_id.'#basic_phar');
return;
	
}

?>


 