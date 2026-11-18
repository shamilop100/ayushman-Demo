<!-- // add Reference   -->
<?php
include "../../session_manager.php";
session_validation(array(ADMIN_ROLE_ID));

$formula_id=$_SESSION['formula_id'];
include("../../../dbConnect.php");
include("php_functions_for.php");


include("../../function_logs.php");


if(isset($_POST['add_reference'])){


 
    

    $stmt__referenece = $con->prepare("INSERT INTO for___references (for_id,reference,description) VALUES (?,?,?)");
    $stmt__referenece->bind_param("iss", $formula_id,$reference,$ref_descrition);
   
   echo  $reference=$_POST['reference'];
    $ref_descrition=$_POST['ref_descrition'];
        
    $stmt__referenece->execute();
    $last_insert_id = $stmt__referenece->insert_id;
    
        // insert into logs
if($stmt_main_heading){
	echo logs("FORMULA","CONTENTS REFERENCE","ADD","for___references",$last_insert_id);

}
  
    header('Location: ../front_end/add_formulas.php?id='.$formula_id.'#Contents');


}









// <!-- detele   REFERENCE-->



 
if(isset($_GET['del_id'])){
	
	echo $del_id= $_GET['del_id'];
	//  delete from  for___clinical_pharmacology
	$stmt_delte_partt= $con->prepare("DELETE FROM for___references WHERE id = ?");
$stmt_delte_partt->bind_param("i", $del_id);
$stmt_delte_partt->execute();

     // insert into logs
     if($stmt_delte_partt){
        echo logs("FORMULA","CONTENTS REFERENCE","DELETE","for___references",$del_id);
    
    }

$stmt_delte_partt->close();

 


 
	 
header('Location: ../front_end/add_formulas.php?id='.$formula_id.'#Contents');
				return;
	
}

?>










<!-- add condents table -->



<?php

if(isset($_POST['add_contents'])){


    
     $type_content=$_POST['type_content'];


    //  SECTION FOR CONDENT_ID
     $content_id="";
     if($type_content==0){
         $drug_name=$_POST['drug_name_drug'];

         $stmt_drugs = $con->prepare("SELECT id FROM drug___single_drug WHERE drug_Name=? ");
         $stmt_drugs->bind_param("s", $drug_name);
         $stmt_drugs->execute();
         $stmt_drugs->store_result();
        
         $stmt_drugs->bind_result($content_id);
         $stmt_drugs->fetch();
 
     }else if($type_content==1){
        $suppli_name=$_POST['Suppliment_name_suppliments'];

        $stmt_suppliment = $con->prepare("SELECT id FROM suppliments___general WHERE name=?");
        $stmt_suppliment->bind_param("s", $suppli_name);
        $stmt_suppliment->execute();
        $stmt_suppliment->store_result();
       
        $stmt_suppliment->bind_result($content_id);
        $stmt_suppliment->fetch();
     }else{
        $formula_name=$_POST['name_formula'];

        $stmt_formula = $con->prepare("SELECT id FROM for___general WHERE name=?");
        $stmt_formula->bind_param("s", $formula_name);
        $stmt_formula->execute();
        $stmt_formula->store_result();
       
        $stmt_formula->bind_result($content_id);
        $stmt_formula->fetch();
     }

     


    //  SECTION FOR PART_USED OR CATEGORY


    if($type_content==0){

        $part_or_category=$_POST['part_used_drug'];

    }else if($type_content==1){
        $part_or_category=$_POST['Category_suppliments'];

    }else{
        $part_or_category=$_POST['category_name_formula'];
        
    }


    $form_used_content=$_POST['form_used_content'];
    $quantity_content=$_POST['quantity_content'];
  

     
        $legalStatus_content=$_POST['legalStatus_content'];
   
    

    $stmt__contents= $con->prepare("INSERT INTO for___contents (for_id,type_of_contetnts,content_id,part_used_category,form_used,quantity,legal_status_id) VALUES (?,?,?,?,?,?,?)");
    $stmt__contents->bind_param("iiisssi", $formula_id,$type_content,$content_id,$part_or_category,$form_used_content,$quantity_content,$legalStatus_content);
   

    
        
    $stmt__contents->execute();


        //  get last inserted id
        $last_insert_id = $stmt__contents->insert_id;

          // insert into logs
     if($stmt__contents){
        echo logs("FORMULA","CONTENTS","ADD","for___contents",$last_insert_id);
    
    }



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
       move_uploaded_file($file_tmp1,"../images/Contents/".$file_name1);
       $photo_general="../images/Contents/".$file_name1;
    }
    }else{
   $photo_general="../images/No_Image.png";
    }
    
        $note_heading=$_POST['note_heading'];
        $note_description=$_POST['note_description'];
        $note_link=$_POST['note_link'];
        $note_link_word=$_POST['note_link_word'];
        $note_photo_tag=$_POST['note_photo_tag'];
        $ref_id=$last_insert_id;
        $ref_table_name = "for___contents";
        $context = "CONTENTS FORMULA";
        if($note_link!='' && $note_link_word!=''){
        $prepared_note_description = prepare_notes_with_link($note_description,$note_link_word,$note_link);
        }
        else{
            $prepared_note_description = $note_description;
        }
        $stmt_notes_general = $con->prepare("INSERT INTO for___notes (heading, notes,link, link_word, photo_tag , ref_id, ref_tableName, context, photo) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)");
        $stmt_notes_general->bind_param("sssssisss", $note_heading,$prepared_note_description,$note_link,$note_link_word,$note_photo_tag,$ref_id,$ref_table_name,$context,$photo_general);
        
    $stmt_notes_general->execute();

    $last_insert_id_NOTES = $stmt_notes_general->insert_id;

    // insert into logs
if($stmt_notes_general){
  echo logs("FORMULA","CONTENTS NOTES","ADD","for___notes",$last_insert_id_NOTES);

}

    header('Location: ../front_end/add_formulas.php?id='.$formula_id.'#Contents');


}
?>






<!-- edit contents -->


<?php

if(isset($_POST['edit_contents_form'])){


    

    $id_content_edit=$_POST['id_content_edit'];


// get content_id of for___contents

$stmt_content_id = $con->prepare("SELECT content_id FROM for___contents WHERE id=? ");
$stmt_content_id->bind_param("i", $id_content_edit);
$stmt_content_id->execute();
$stmt_content_id->store_result();

$stmt_content_id->bind_result($content_id_table);
$stmt_content_id->fetch();










    $type_content=$_POST['type_content_edit'];

       //  SECTION FOR CONDENT_ID
       
       if($type_content==0){
           
           $drug_name=$_POST['drug_name_drug_edit'];

           $part_or_category=$_POST['part_used_drug_edit'];


// if drug name is null then, assign same content id , if not same assign value from form
           if($drug_name==''){
            $content_id=$content_id_table;
           }else{
            $stmt_drugs = $con->prepare("SELECT id FROM drug___single_drug WHERE drug_Name=? ");
            $stmt_drugs->bind_param("s", $drug_name);
            $stmt_drugs->execute();
            $stmt_drugs->store_result();
           
            $stmt_drugs->bind_result($content_id);
            $stmt_drugs->fetch();
    



           }
  
          
       }else if($type_content==1){
          $suppli_name=$_POST['Suppliment_name_suppliments_edit'];

          $part_or_category=$_POST['Category_suppliments_edit'];
  
          if($suppli_name==''){
            $content_id=$content_id_table;
          }else{
            $stmt_suppliment = $con->prepare("SELECT id FROM suppliments___general WHERE name=?");
            $stmt_suppliment->bind_param("s", $suppli_name);
            $stmt_suppliment->execute();
            $stmt_suppliment->store_result();
           
            $stmt_suppliment->bind_result($content_id);
            $stmt_suppliment->fetch();

          }
        
       }else{
          $formula_name=$_POST['name_formula_edit'];
          $part_or_category=$_POST['category_name_formula_edit'];

          if($formula_name==''){
            $content_id=$content_id_table;
          }else{
          $stmt_formula = $con->prepare("SELECT id FROM for___general WHERE name=?");
          $stmt_formula->bind_param("s", $formula_name);
          $stmt_formula->execute();
          $stmt_formula->store_result();
         
          $stmt_formula->bind_result($content_id);
          $stmt_formula->fetch();
       }


}



$form_used_content=$_POST['form_used_content_edit'];
$quantity_content=$_POST['quantity_content_edit'];


 
    $legalStatus_content=$_POST['legalStatus_content_edit'];


     
    
 
$stmt_for___content_update = $con->prepare("UPDATE for___contents SET 	type_of_contetnts=?,part_used_category=?,form_used=?,quantity=?,legal_status_id=?,content_id=? WHERE id = ?");
$stmt_for___content_update->bind_param("isssiii",$type_content,$part_or_category,$form_used_content,$quantity_content,$legalStatus_content,$content_id,$id_content_edit );
$stmt_for___content_update->execute();



    // insert into logs
    if($stmt_for___content_update){
        echo logs("FORMULA","CONTENTS","EDIT","for___contents",$id_content_edit);
      
      }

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
   move_uploaded_file($file_tmp1,"../images/Dosage/".$file_name1);
   $photo_general="../images/Dosage/".$file_name1;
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



// 5 . update into notes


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

$stmt_update_part_used_notes = $con->prepare("UPDATE for___notes SET heading = ?,notes = ?,	link = ?,		link_word = ?,		photo = ?,	photo_tag = ? WHERE id = ?");
$stmt_update_part_used_notes->bind_param("ssssssi", $note_heading,$prepared_note_description,$note_link,$note_link_word,$note_photo_edit,$note_photo_tag,$notes_id);
$stmt_update_part_used_notes->execute();

 // insert into logs
 if($stmt_for___content_update){
    echo logs("FORMULA","CONTENTS NOTES","EDIT","for___notes",$notes_id);
  
  }

header('Location: ../front_end/add_formulas.php?id='.$formula_id.'#Contents');
return;

}
?>






<!-- /section for delete detailes of contents-->

<?php
if(isset($_GET['del_id_contents'])){
	
	 
	//  delete from for___dosage_form
	$stmt_delte_for___dosage_form= $con->prepare("DELETE FROM for___contents WHERE id = ?");
$stmt_delte_for___dosage_form->bind_param("i", $_GET['del_id_contents']);
$stmt_delte_for___dosage_form->execute();
 // insert into logs
 if($stmt_delte_for___dosage_form){
    echo logs("FORMULA","CONTENTS","DELETE","for___contents",$_GET['del_id_contents']);
  
  }

$stmt_delte_for___dosage_form->close();


// delete from notes
$stmt_delte_natural_content_notes= $con->prepare("DELETE FROM for___notes WHERE ref_id = ? and ref_tableName=? and context=?");
$stmt_delte_natural_content_notes->bind_param("iss", $_GET['del_id_contents'],$table,$context);

$table="for___contents";
$context="CONTENTS FORMULA";
 
$stmt_delte_natural_content_notes->execute();
// insert into logs
if($stmt_delte_natural_content_notes){
    echo logs("FORMULA","CONTENTS NOTES","DELETE","for___notes","");
  
  }

$stmt_delte_natural_content_notes->close();
	 
header('Location: ../front_end/add_formulas.php?id='.$formula_id.'#Contents');
				return;
	
}

?>