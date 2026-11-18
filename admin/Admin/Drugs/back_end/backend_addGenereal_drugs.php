<!--// this file for backend php function to add genaeral detailes of drugs threads-->

<?php 
include "../../session_manager.php";
session_validation(array(ADMIN_ROLE_ID));

include("../../../dbConnect.php");
include("../../../constant-values.php");
include("../../function_logs.php");
 


//<!-- Add General detailes of drugs .. in [ drug.php ] -->


if(isset($_POST['btn_add_general'])){
	
	
	
	
	if(!empty($_FILES['icon_image']['name']))
			{

			//get file name from text box
		  $file_name1 = $_FILES['icon_image']['name'];
		//get file extension
			$imageFileType = strtolower(pathinfo($file_name1,PATHINFO_EXTENSION));
			
		//time stamp for appending
	 	$timeStamp=time();
//		random number for appending
		$random_number=rand(1,10000000);
		
//		appended file name with extension
	 	$file_name1= $timeStamp.$random_number.".".$imageFileType;
		$file_size1 =$_FILES['icon_image']['size'];
		$file_tmp1 =$_FILES['icon_image']['tmp_name'];
		$file_type1=$_FILES['icon_image']['type'];
		
		
		if(empty($errors)==true){
			
//			move file to folder
		   move_uploaded_file($file_tmp1,"../images/General/".$file_name1);
		   $photo_general="../images/General/".$file_name1;
			
				// Prepare an insert statement
$sql_adding_general_drugs = "INSERT INTO drug___single_drug (drug_Name,icon_Image,origin,family_Name,image_tag) VALUES (?, ?, ?, ?, ?)";
	
	
	if($stmt_general_drug = mysqli_prepare($con, $sql_adding_general_drugs)){
    // Bind variables to the prepared statement as parameters
    mysqli_stmt_bind_param($stmt_general_drug, "sssss", $drug_title,$photo_general,$drug_origin,$drug_family,$icon_image_tag);
 
		$drug_title=$_POST['drug_title'];
	  	$drug_origin=$_POST['drug_origin'];
		$drug_family=$_POST['drug_family'];
		$icon_image_tag=$_POST['icon_image_tag'];
		
		
		
			
		 
 		 	// if the insert executed successfully then get the id of the inserted row
		if(mysqli_stmt_execute($stmt_general_drug))
		{
			$single_drug_id = mysqli_insert_id($con);
			$_SESSION['drug_id']=$single_drug_id;

 
	echo logs("DRUGS","GENERAL DETAILES","ADD","drug___single_drug",$single_drug_id);

 
 


			 header('Location: ../front_end/add_drug.php?id='.$single_drug_id.'#general');
				return;
			
			 
		}
			
	}
			
			
		
		  
		}else{
		   print_r($errors);
		}
				
			}
	
	

}








//section for delete names from drug___single_drug_names in add drug


if(isset($_GET['del_id'])){
	
	 
	 
	$stmt_delte_name = $con->prepare("DELETE FROM drug___single_drug_names WHERE id = ?");
$stmt_delte_name->bind_param("i", $_GET['del_id']);
$stmt_delte_name->execute();
$stmt_delte_name->close();
	 
// insert into logs
if($stmt_delte_name){
	echo logs("DRUGS","GENERAL NAMES","DELETE","drug___single_drug_names",$_GET['del_id']);

} 
 

	 header('Location: ../front_end/add_drug.php?id='.$_SESSION['drug_id'].'#general');
				return;
	
}




//section for add  names general drugs

 



if(isset($_POST['general_common_names'])){
	
	
			$stmt_names = $con->prepare("INSERT INTO drug___single_drug_names (name, language,drug_id) VALUES (?, ?, ?)");
$stmt_names->bind_param("sii", $_POST['drug_generals_name'], $languages,$_SESSION['drug_id']);
	$languages=$_POST['languague_id'];
	
	
$stmt_names->execute();

$last_id = $stmt_names->insert_id;


// insert into logs
if($stmt_names){
	echo logs("DRUGS","GENERAL NAMES","ADD","drug___single_drug_names",$last_id);

} 
 
 

header('Location: ../front_end/add_drug.php?id='.$_SESSION['drug_id'].'#general');
				return;
}






 
// delete notes from general in drugs


if(isset($_GET['del_id_notes_genDrugs'])){
	
	$del_not_id=$_GET['del_id_notes_genDrugs'] ;
	 
	$select_photo_notes=mysqli_fetch_array(mysqli_query($con, "SELECT photo FROM notes WHERE id=$del_not_id"));
// delete image file from folder
unlink( $select_photo_notes['photo'] ); 

// delete notes from database
	$stmt_delte_name = $con->prepare("DELETE FROM notes WHERE id = ?");
$stmt_delte_name->bind_param("i", $del_not_id);
$stmt_delte_name->execute();
$stmt_delte_name->close();
	 

// insert into logs
if($stmt_delte_name){
	echo logs("DRUGS","GENERAL NOTES","DELETE","notes",$del_not_id);

} 
 

	 header('Location: ../front_end/add_drug.php?id='.$_SESSION['drug_id'].'#general');
				return;
	
}




// section for edit values of general drug detailes

if(isset($_POST['btn_edit_general'])){
	
	

	if(!empty($_FILES['icon_image']['name']))
	{
//get file name from input field
  $file_name1 = $_FILES['icon_image']['name'];
//get file extension
	$imageFileType = strtolower(pathinfo($file_name1,PATHINFO_EXTENSION));
	
//time stamp for appending
 $timeStamp=time();
//		random number for appending
$random_number=rand(1,10000000);

//		appended file name with extension
 $file_name1= $timeStamp.$random_number.".".$imageFileType;
$file_size1 =$_FILES['icon_image']['size'];
$file_tmp1 =$_FILES['icon_image']['tmp_name'];
$file_type1=$_FILES['icon_image']['type'];

if(empty($errors)==true){
	
//			move file to folder
   move_uploaded_file($file_tmp1,"../images/General/".$file_name1);
   $photo_general="../images/General/".$file_name1;
if($_POST['old_image_icon_name']!=="../images/No_Image.png"){
	unlink( $_POST['old_image_icon_name'] ); 
}
   

   
}
}else if($_POST['new_image_icon_name']!=$_POST['old_image_icon_name']){
	// if the image is deleted the new_image_icon_name != old_image_icon_name
	$photo_general=$_POST['new_image_icon_name'];
	// delete the old image from the file sysytem
	unlink( $_POST['old_image_icon_name'] );

}else
{
	$photo_general=$_POST['new_image_icon_name'];
}

	$drug_title=$_POST['drug_title'];
	   	$drug_origin=$_POST['drug_origin'];
		$drug_family=$_POST['drug_family'];
		$icon_image_tag=$_POST['icon_image_tag'];
		

		$stmt_update_single_drug_id = $con->prepare("UPDATE drug___single_drug SET drug_Name = ?,origin = ?,family_Name = ?,icon_Image = ?, image_tag=? WHERE id = ?");
		$stmt_update_single_drug_id->bind_param("sssssi", $drug_title,$drug_origin,$drug_family,$photo_general,$icon_image_tag,$_POST['single_drug_id']);
		$stmt_update_single_drug_id->execute();

 

// insert into logs
if($stmt_update_single_drug_id){
	echo logs("DRUGS","GENERAL DETAILES","EDIT","drug___single_drug",$_POST['single_drug_id']);

} 
		header('Location: ../front_end/add_drug.php?id='.$_POST['single_drug_id'].'#general');
						return;

}

?>






<!-- delete drugs -->



<?php

if(isset($_GET['del_id_genDrugs'])){
	
	$del_drugId=$_GET['del_id_genDrugs'] ;
	 
 

// delete notes from database
	$stmt_delte_name = $con->prepare("DELETE FROM drug___single_drug WHERE id = ?");
$stmt_delte_name->bind_param("i", $del_drugId);
$stmt_delte_name->execute();
$stmt_delte_name->close();
	 
 // insert into logs
if($stmt_delte_name){
	echo logs("DRUGS","GENERAL DETAILES","DELETE","drug___single_drug",$del_drugId);

} 
 
	 header('Location: ../front_end/');
				return;
	
}
?>