<!-- section for add parts used -->




<?php
include "../../session_manager.php";
session_validation(array(ADMIN_ROLE_ID));

include("../../../dbConnect.php");
include 'php_functions_drugs.php';
 
include("../../function_logs.php");
$single_drug_id=$_SESSION['drug_id'];
if(isset($_POST['add_parts_used'])){

	
    
    // 1. insert part_used into table drug___part

                     
                    
                   $select_drug___part = $con->prepare("SELECT part,id FROM drug___part WHERE part = ? ");
		
                   // binding parameter s-> string  , type of feild
                   $select_drug___part->bind_param("s",  $_POST['parts_used']);
                   $select_drug___part->execute();
                   $result_select_part = $select_drug___part->get_result();
                   
                   //fetching result would go here, but will be covered later
                       if($result_select_part->num_rows === 0) {

                          $stmt_insert_part = $con->prepare("INSERT INTO drug___part (part) VALUES (?)");
                        $stmt_insert_part->bind_param("s", $_POST['parts_used']);
        
                        $stmt_insert_part->execute();
 



                          // 2. get the last id fo inserted   as part_used_id in drug___part

                            $new_part_used = $stmt_insert_part->insert_id;

                             // insert into logs
	  if($stmt_update_strenth_nc){
      echo logs("DRUGS","PART USED PART","ADD","drug___part",$new_part_used);
    
    } 

                       }else{
                       $row = $result_select_part->fetch_assoc();
                        $new_part_used=$row['id'];
                     
                       }
                        



            


  
    // 3. insert name_of_partUsed,property_partUsed, part_used_id into table drug___part_used

                $stmt_insert_drug___part_used = $con->prepare("INSERT INTO drug___part_used (single_drug_id,part_used_id,name_of_partUsed,property_partUsed) VALUES (?, ?,?, ?)");
                $stmt_insert_drug___part_used->bind_param("iiss", $single_drug_id,$part_used_id,$name_of_partUsed,$property_of_partUsed);


                $single_drug_id=$_SESSION['drug_id'];
                $part_used_id=$new_part_used;
                $name_of_partUsed=$_POST['name_parts_used'];
                $property_of_partUsed=$_POST['property_partsUsed'];

                $stmt_insert_drug___part_used->execute();
    // 4 . get the last id fo inserted   as ref_id in drug___single_drug
                
                $id_drug___part_used = $stmt_insert_drug___part_used->insert_id;

                                          // insert into logs
	  if($stmt_insert_drug___part_used){
      echo logs("DRUGS","PART USED","ADD","drug___part_used",$id_drug___part_used);
    
    } 

    // 5 . insert in to notes , ref_id and daetailes



            // check image
            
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
                    move_uploaded_file($file_tmp1,"../images/Parts_used/".$file_name1);
                    $photo_general="../images/Parts_used/".$file_name1;
                                   

                    
                    }
                    }else{
                        $photo_general="../images/No_Image.png";
                    }




                $stmt_parts_used_notes = $con->prepare("INSERT INTO notes (heading,notes,link,link_word,photo,photo_tag,ref_tableName,ref_id,context) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)");
                $stmt_parts_used_notes->bind_param("sssssssis", $note_heading,$prepared_note_description,$note_link,$note_link_word, $note_photo,$note_photo_tag,$ref_tableName,$ref_id,$context);


                $note_heading=$_POST['note_heading'];
                $note_description=$_POST['note_description'];
                $note_link=$_POST['note_link'];
                $note_link_word=$_POST['note_link_word'];
                $note_photo=$photo_general;
                $note_photo_tag=$_POST['note_photo_tag'];
                $ref_tableName="drug___part_used";
                $ref_id=$id_drug___part_used;
                $context="PARTS USED NOTES";
                if($note_link!='' && $note_link_word!=''){
                  $prepared_note_description = prepare_notes_with_link($note_description,$note_link_word,$note_link);
                  }
                  else{
                    $prepared_note_description = $note_description;
                  }
                

                $stmt_parts_used_notes->execute();

                $LAST_ID_NOTES = $stmt_parts_used_notes->insert_id;

                // insert into logs
if($stmt_parts_used_notes){
echo logs("DRUGS","PART USED NOTES","ADD","notes",$LAST_ID_NOTES);

} 

                header('Location: ../front_end/add_drug.php?id='. $single_drug_id.'#parts');
                return;
    
}


?>




<!-- section for edit parts used -->


<?php
if(isset($_POST['edit_note_detailes_partUsed'])){
 
    


//    1 . check image is empty or 



//  2 .if file is chenged then get file from input feild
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
   move_uploaded_file($file_tmp1,"../images/Parts_used/".$file_name1);
   $photo_general="../images/Parts_used/".$file_name1;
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
    // 3 . else contineu with old image

	$photo_general=$_POST['new_note_image'];
}




// 3.1. check part is alredy exist , if not then add to table_part

$select_drug___part = $con->prepare("SELECT part,id FROM drug___part WHERE part = ? ");
		
// binding parameter s-> string  , type of feild
$select_drug___part->bind_param("s",  $_POST['parts_used']);
$select_drug___part->execute();
$result_select_part = $select_drug___part->get_result();

//fetching result would go here, but will be covered later
    if($result_select_part->num_rows === 0) {

       $stmt_insert_part = $con->prepare("INSERT INTO drug___part (part) VALUES (?)");
     $stmt_insert_part->bind_param("s", $_POST['parts_used']);

     $stmt_insert_part->execute();




       // . get the last id fo inserted   as part_used_id in drug___part

         $new_part_used = $stmt_insert_part->insert_id;

                     // insert into logs
if($stmt_parts_used_notes){
  echo logs("DRUGS","PART USED PART","EDIT","drug___part",$new_part_used);
  
  } 

    }else{
    $row = $result_select_part->fetch_assoc();
     $new_part_used=$row['id'];
  
    }


// 4 . update drug___part_used

$part_used_id=$_POST['part_used_id'];
$parts_used=$new_part_used;
$name_parts_used=$_POST['name_parts_used'];
echo $property_partsUsed=$_POST['property_partsUsed'];


$stmt_update_part_used = $con->prepare("UPDATE drug___part_used SET name_of_partUsed = ?,property_partUsed = ?,part_used_id = ? WHERE id = ?");
$stmt_update_part_used->bind_param("ssii", $name_parts_used,$property_partsUsed,$parts_used,$part_used_id);
$stmt_update_part_used->execute();

               // insert into logs
               if($stmt_update_part_used){
                echo logs("DRUGS","PART USED","EDIT","drug___part_used",$part_used_id);
                
                } 

// 5. update into notes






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
  if($stmt_update_part_used){
    echo logs("DRUGS","PART USED NOTES","EDIT","notes",$notes_id);
    
    } 

header('Location: ../front_end/add_drug.php?id='. $single_drug_id.'#parts');
return;

}



?>






<!-- detele parts used when main parts used -->



<?php
if(isset($_GET['del_id_parts'])){
	
	echo $del_id= $_GET['del_id_parts'];
	//  delete from  drug___part_used
	$stmt_delte_partt= $con->prepare("DELETE FROM drug___part_used WHERE id = ?");
$stmt_delte_partt->bind_param("i", $del_id);
$stmt_delte_partt->execute();
 // insert into logs
 if($stmt_delte_partt){
  echo logs("DRUGS","PART USED","DELETE","drug___part_used",$del_id);
  
  } 

$stmt_delte_partt->close();

 



// delete from notes
$stmt_delte_natural_content_notes= $con->prepare("DELETE FROM notes WHERE ref_id = ? and ref_tableName=? and context=? ");
$stmt_delte_natural_content_notes->bind_param("iss", $_GET['del_id_parts'],$table,$context);

$table="drug___part_used";
$context="PARTS USED NOTES";
 
 
$stmt_delte_natural_content_notes->execute();
 // insert into logs
 if($stmt_delte_natural_content_notes){
  echo logs("DRUGS","PART USED NOTES","DELETE","notes","");
  
  } 

$stmt_delte_natural_content_notes->close();
	 
	 header('Location: ../front_end/add_drug.php?id='.$single_drug_id.'#parts');
				return;
	
}

?>







<!-- Detele parts used when add additional-->



<?php
if(isset($_GET['del_id_parts_add'])){
	
	 



// delete from notes
$stmt_delte_natural_content_notes= $con->prepare("DELETE FROM notes WHERE ref_id = ? and ref_tableName=? and context=? ");
$stmt_delte_natural_content_notes->bind_param("iss", $_GET['del_id_parts_add'],$table,$context);

$table="drug___part_used";
$context="PARTS USED NOTES ADDITIONAL";
 
 
$stmt_delte_natural_content_notes->execute();

// insert into logs
if($stmt_delte_natural_content_notes){
  echo logs("DRUGS","PART USED NOTES MORE","DELETE","notes","");
  
  } 

$stmt_delte_natural_content_notes->close();
	 
	 header('Location: ../front_end/add_drug.php?id='.$single_drug_id.'#parts');
				return;
	
}

?>