



<?php
include "../../session_manager.php";
session_validation(array(ADMIN_ROLE_ID));

include("../../../dbConnect.php");
include("php_functions_drugs.php");
echo $single_drug_id=$_SESSION['drug_id'];


include("../../function_logs.php");

// Decision record 0002, E14.6: Side Effects (0), Other ADR (1), Contraindicated in / with (3, 4), Precautions (5, 6),
// Pregnancy (7) and Breast Feeding (8) are tables with their own columns, filled from the form's pv_* fields; every
// other heading stores NULL in them. Severity and Advice are fixed values (anything else NULL). Same as
// web/drugs/save/pharmacology.py.
function pv_table_values($index)
{
    $item = array('phytochemical','severity');
    $advice = array('phytochemical','severity','advice');
    $columns = array('0'=>$item, '1'=>$item, '3'=>$advice, '4'=>$advice, '5'=>$advice, '6'=>$advice,
                     '7'=>array('category','trimester','advice','exposure'), '8'=>array('category','advice','exposure'));
    $values = array('phytochemical'=>null, 'severity'=>null, 'advice'=>null, 'category'=>null, 'trimester'=>null,
                    'exposure'=>null);
    if(isset($columns[$index])){
        foreach($columns[$index] as $column){
            $values[$column] = isset($_POST['pv_'.$column]) ? $_POST['pv_'.$column] : null;
        }
    }
    if(!in_array($values['severity'], array('Mild','Moderate','Severe','Not stated'), true)){
        $values['severity'] = null;
    }
    if(!in_array($values['advice'], array('Avoid','Caution','Monitor'), true)){
        $values['advice'] = null;
    }
    return $values;
}



// <!-- add Pharmacokinetics  -->
if(isset($_POST['btn_add_Pharmacovigilance'])){

 
    // 1. insert in to drug___pharmacovigilance

    $main_heading_index=$_POST['main_heading'];
    if($main_heading_index==0){
        $main_heading="Side Effects";
    } else if($main_heading_index==1){
        $main_heading="Other Adverse Drug Reaction(ADR)";
    } else if($main_heading_index==2){
        $main_heading="Toxicity / Over dose";
    } else if($main_heading_index==3){
        $main_heading="Contraindicated in (Diseases or Symptoms)";
    } else if($main_heading_index==4){
        $main_heading="Contraindicated with (Other Medicine)";
    } else if($main_heading_index==5){
        $main_heading="Precautions /Warning (in Diseases)";
    }else if($main_heading_index==6){
        $main_heading="Precautions /Warning (with Other Medicines)";
    }else if($main_heading_index==7){
        $main_heading="Pregnancy Category";
    }else if($main_heading_index==8){
        $main_heading="Breast Feeding Category";
    }
    else{
        $main_heading="Elderly/Pediatric Use";
    }

    $Sub_heading_pharmacov=$_POST['Sub_heading_pharmacov'];
    
    $pv = pv_table_values($main_heading_index);
    $stmt_main_heading = $con->prepare("INSERT INTO drug___pharmacovigilance (	main_heading,single_drug_id,index_sort,sub_heading,phytochemical,severity,advice,category,trimester,exposure) VALUES (?,?,?,?,?,?,?,?,?,?)");
    $stmt_main_heading->bind_param("siisssssss", $main_heading,$single_drug_id, $main_heading_index,$Sub_heading_pharmacov,$pv['phytochemical'],$pv['severity'],$pv['advice'],$pv['category'],$pv['trimester'],$pv['exposure']);
   
        
        
    $stmt_main_heading->execute();


    // 2. get last inserted id
    $LAST_INSERTED_ID = $stmt_main_heading->insert_id;

    // insert into logs
  if($stmt_main_heading){
    echo logs("DRUGS","PHARMACO VIGILANCE","ADD","drug___pharmacovigilance",$LAST_INSERTED_ID);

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
move_uploaded_file($file_tmp1,"../images/Pharmacovigilance/".$file_name1);
$photo_general="../images/Pharmacovigilance/".$file_name1;
               


}
}else{
    $photo_general="../images/No_Image.png";
}




$stmt_EXPE_notes = $con->prepare("INSERT INTO notes (heading,notes,link,link_word,photo,photo_tag,ref_tableName,ref_id,context) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)");
$stmt_EXPE_notes->bind_param("sssssssis", $note_heading,$prepared_note_description,$note_link,$note_link_word, $note_photo,$note_photo_tag,$ref_tableName,$ref_id,$context);


$note_heading=$_POST['note_heading'];
$note_description=$_POST['note_description'];
$note_link=$_POST['note_link'];
$note_link_word=$_POST['note_link_word'];
$note_photo=$photo_general;
$note_photo_tag=$_POST['note_photo_tag'];
$ref_tableName="drug___pharmacovigilance";
$ref_id=$LAST_INSERTED_ID ;
$context="PHARMACOVIGILANCE";

if($note_link!='' && $note_link_word!=''){
	$prepared_note_description = prepare_notes_with_link($note_description,$note_link_word,$note_link);
	}
	else{
		$prepared_note_description = $note_description;
	}
 

$stmt_EXPE_notes->execute();

$LAST_INSERTED_ID_NOTES = $stmt_EXPE_notes->insert_id;

// insert into logs
if($stmt_EXPE_notes){
echo logs("DRUGS","PHARMACO VIGILANCE NOTES","ADD","notes",$LAST_INSERTED_ID_NOTES);

}

header('Location: ../front_end/add_drug.php?id='. $single_drug_id.'#vigilance');
return;

}

















 
// <!-- edit Experimental Pharmacology -->
if(isset($_POST['edit_Pharmacovigilance'])){

     $edit_id=$_POST['edit_id'];
     $Sub_heading_pharmacov=$_POST['Sub_heading_pharmacov'];

     
    // 1 . update  in to drug___pharmacovigilance
    $stmt_update_exper = $con->prepare("UPDATE drug___pharmacovigilance SET 	main_heading = ?,index_sort=?,sub_heading=?, phytochemical=?, severity=?, advice=?, category=?, trimester=?, exposure=? WHERE id = ?");
    $stmt_update_exper->bind_param("sisssssssi",$main_heading,$main_heading_index ,$Sub_heading_pharmacov,$pv_phytochemical,$pv_severity,$pv_advice,$pv_category,$pv_trimester,$pv_exposure,$edit_id);
 
    
    $main_heading_index=$_POST['main_heading'];
    $pv = pv_table_values($main_heading_index);
    $pv_phytochemical=$pv['phytochemical'];
    $pv_severity=$pv['severity'];
    $pv_advice=$pv['advice'];
    $pv_category=$pv['category'];
    $pv_trimester=$pv['trimester'];
    $pv_exposure=$pv['exposure'];
    if($main_heading_index==0){
        $main_heading="Side Effects";
    } else if($main_heading_index==1){
        $main_heading="Other Adverse Drug Reaction(ADR)";
    } else if($main_heading_index==2){
        $main_heading="Toxicity / Over dose";
    } else if($main_heading_index==3){
        $main_heading="Contraindicated in (Diseases or Symptoms)";
    } else if($main_heading_index==4){
        $main_heading="Contraindicated with (Other Medicine)";
    } else if($main_heading_index==5){
        $main_heading="Precautions /Warning (in Diseases)";
    }else if($main_heading_index==6){
        $main_heading="Precautions /Warning (with Other Medicines)";
    }else if($main_heading_index==7){
        $main_heading="Pregnancy Category";
    }else if($main_heading_index==8){
        $main_heading="Breast Feeding Category";
    }
    else{
        $main_heading="Elderly/Pediatric Use";
    }
    
    $stmt_update_exper->execute();
    
    

    // insert into logs
if($stmt_EXPE_notes){
    echo logs("DRUGS","PHARMACO VIGILANCE","EDIT","drug___pharmacovigilance",$edit_id);
    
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
move_uploaded_file($file_tmp1,"../images/Pharmacovigilance/".$file_name1);
$photo_general="../images/Pharmacovigilance/".$file_name1;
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
 
 
 $stmt_update_part_used_notes = $con->prepare("UPDATE notes SET heading = ?,notes = ?,	link = ?,		link_word = ?,		photo = ?,	photo_tag = ? WHERE id = ?");
 $stmt_update_part_used_notes->bind_param("ssssssi", $note_heading,$prepared_note_description,$note_link,$note_link_word,$note_photo_edit,$note_photo_tag,$notes_id);
 $stmt_update_part_used_notes->execute();
 

   // insert into logs
if($stmt_update_part_used_notes){
    echo logs("DRUGS","PHARMACO VIGILANCE NOTES","EDIT","notes",$notes_id);
    
    }
 
 header('Location: ../front_end/add_drug.php?id='.$single_drug_id.'#vigilance');
 return;


}










// <!-- detele   -->



 
if(isset($_GET['del_id_exp'])){
	
	echo $del_id= $_GET['del_id_exp'];
	//  delete from  drug___pharmacovigilance
	$stmt_delte_partt= $con->prepare("DELETE FROM drug___pharmacovigilance WHERE id = ?");
$stmt_delte_partt->bind_param("i", $del_id);
$stmt_delte_partt->execute();


   // insert into logs
   if($stmt_delte_partt){
    echo logs("DRUGS","PHARMACO VIGILANCE","DELETE","drug___pharmacovigilance",$del_id);
    
    }

$stmt_delte_partt->close();

 



// delete from notes
$stmt_delte_natural_content_notes= $con->prepare("DELETE FROM notes WHERE ref_id = ? and ref_tableName=? and context=? ");
$stmt_delte_natural_content_notes->bind_param("iss", $_GET['del_id_exp'],$table,$context);

$table="drug___pharmacovigilance";
$context="PHARMACOVIGILANCE";
 
 
$stmt_delte_natural_content_notes->execute();
   // insert into logs
   if($stmt_delte_natural_content_notes){
    echo logs("DRUGS","PHARMACO VIGILANCE NOTES","DELETE","notes","");
    
    }

$stmt_delte_natural_content_notes->close();
	 
	 header('Location: ../front_end/add_drug.php?id='.$single_drug_id.'#vigilance');
				return;
	
}

?>


 