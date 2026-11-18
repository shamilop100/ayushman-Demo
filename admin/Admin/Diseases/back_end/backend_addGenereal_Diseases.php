<!--// this file for backend php function to add genaeral detailes of Diseasess threads-->

<?php 

session_start();
include("../../../dbConnect.php");
include("../../../constant-values.php");
include("../../function_logs.php");
include "../../session_manager.php";
session_validation(array(ADMIN_ROLE_ID));
 


//<!-- Add General detailes of Diseasess .. in [ Diseases.php ] -->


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
$sql_adding_general_Diseasess = "INSERT INTO disease___general (name,photo,photo_tag) VALUES (?, ?, ?)";
	
	
	if($stmt_general_Diseases = mysqli_prepare($con, $sql_adding_general_Diseasess)){
    // Bind variables to the prepared statement as parameters
    mysqli_stmt_bind_param($stmt_general_Diseases, "sss", $Diseases_title,$photo_general,$icon_image_tag);
 
		$Diseases_title=$_POST['Diseases_title'];
	   
		$icon_image_tag=$_POST['icon_image_tag'];
		
		
		
			
		 
 		 	// if the insert executed successfully then get the id of the inserted row
		if(mysqli_stmt_execute($stmt_general_Diseases))
		{
			$single_Diseases_id = mysqli_insert_id($con);
			$_SESSION['Diseases_id']=$single_Diseases_id;

 
	echo logs("DISEASES","GENERAL DETAILES","ADD","disease___general",$single_Diseases_id);

 
 


			 header('Location: ../front_end/add_diseases.php?id='.$single_Diseases_id.'#general');
				return;
			
			 
		}
			
	}
			
			
		
		  
		}else{
		   print_r($errors);
		}
				
			}
	
	

}



















// //section for add  names general Diseasess

if(isset($_POST['general_common_names'])){
	
	
			$stmt_names = $con->prepare("INSERT INTO disease___names (name, type,dis_id ) VALUES (?, ?, ?)");
$stmt_names->bind_param("sii", $_POST['Diseases_generals_name'], $languages,$_SESSION['Diseases_id']);
echo	$languages=$_POST['languague_id'];
	
	
$stmt_names->execute();

echo $last_id = $stmt_names->insert_id;


// insert into logs
if($stmt_names){
	echo logs("DISEASES","GENERAL NAMES","ADD","disease___names",$last_id);

} 
 
 

header('Location: ../front_end/add_diseases.php?id='.$_SESSION['Diseases_id'].'#general');
				return;
}









// section for add catogory in general 

if(isset($_POST['general_category'])){
	
	
	$stmt_category = $con->prepare("INSERT INTO disease___category (category ,dis_id ) VALUES (?, ? )");
$stmt_category->bind_param("si", $_POST['Diseases_category'],  $_SESSION['Diseases_id']);
 


$stmt_category->execute();

  $last_id = $stmt_category->insert_id;


// insert into logs
if($stmt_category){
  logs("DISEASES","GENERAL CATEGORY","ADD","disease___category",$last_id);

} 



header('Location: ../front_end/add_diseases.php?id='.$_SESSION['Diseases_id'].'#general');
		return;
}






// section for add Body Parts Effected in general 
if(isset($_POST['general_body_part'])){
	
	
	$stmt_parts_effected = $con->prepare("INSERT INTO disease___parts_effected (part_effected ,area,dis_id ) VALUES (?, ?, ? )");
$stmt_parts_effected->bind_param("ssi", $_POST['Diseases_body_part'],$_POST['Diseases_body_part_area'],  $_SESSION['Diseases_id']);
 


$stmt_parts_effected->execute();

  $last_id = $stmt_parts_effected->insert_id;


// insert into logs
if($stmt_parts_effected){
  logs("DISEASES","GENERAL PARTS EFFECTED","ADD","disease___parts_effected",$last_id);

} 



header('Location: ../front_end/add_diseases.php?id='.$_SESSION['Diseases_id'].'#general');
		return;
}






// section for add iCD code
if(isset($_POST['general_body_icd'])){
	
	
	$stmt_parts_ICD_CODE = $con->prepare("INSERT INTO disease___icd_code (icd_code ,diseases,code_no,dis_id ) VALUES (?, ?, ?, ? )");
$stmt_parts_ICD_CODE->bind_param("sssi", $_POST['Diseases_icd_code'],$_POST['Diseases_Diseases'],$_POST['Diseases_icd_code_no'],  $_SESSION['Diseases_id']);
 


$stmt_parts_ICD_CODE->execute();

  $last_id = $stmt_parts_ICD_CODE->insert_id;


// insert into logs
if($stmt_parts_ICD_CODE){
  logs("DISEASES","GENERAL ICD CODE","ADD","disease___icd_code",$last_id);

} 



header('Location: ../front_end/add_diseases.php?id='.$_SESSION['Diseases_id'].'#general');
		return;
}







// //section for delete names from disease___names  

if(isset($_GET['del_id'])){
	
	 
	 
	$stmt_delte_name = $con->prepare("DELETE FROM disease___names WHERE id = ?");
$stmt_delte_name->bind_param("i", $_GET['del_id']);
$stmt_delte_name->execute();
$stmt_delte_name->close();
	 
// insert into logs
if($stmt_delte_name){
	echo logs("DISEASES","GENERAL NAMES","DELETE","disease___names",$_GET['del_id']);

} 
 

	 header('Location: ../front_end/add_diseases.php?id='.$_SESSION['Diseases_id'].'#general');
				return;
	
}

 










// //section for delete category from disease___names  

if(isset($_GET['del_id_cat'])){
	
	$stmt_delte_name = $con->prepare("DELETE FROM disease___category WHERE id = ?");
$stmt_delte_name->bind_param("i", $_GET['del_id_cat']);
$stmt_delte_name->execute();
$stmt_delte_name->close();
	 
// insert into logs
if($stmt_delte_name){
	echo logs("DISEASES","GENERAL CATEGORY","DELETE","disease___category",$_GET['del_id_cat']);

} 
 

	 header('Location: ../front_end/add_diseases.php?id='.$_SESSION['Diseases_id'].'#general');
				return;
	
}







// //section for delete Body Parts Effected from disease___parts_effected  

if(isset($_GET['del_id_part'])){
	
	$stmt_delte_name = $con->prepare("DELETE FROM disease___parts_effected WHERE id = ?");
$stmt_delte_name->bind_param("i", $_GET['del_id_part']);
$stmt_delte_name->execute();
$stmt_delte_name->close();
	 
// insert into logs
if($stmt_delte_name){
	echo logs("DISEASES","GENERAL PARTS EFFECTED","DELETE","disease___parts_effected",$_GET['del_id_part']);

} 
 

	 header('Location: ../front_end/add_diseases.php?id='.$_SESSION['Diseases_id'].'#general');
				return;
	
}




// //section for delete ICD Code from disease___icd_code  

if(isset($_GET['del_id_icd'])){
	
	$stmt_delte_name = $con->prepare("DELETE FROM disease___icd_code WHERE id = ?");
$stmt_delte_name->bind_param("i", $_GET['del_id_icd']);
$stmt_delte_name->execute();
$stmt_delte_name->close();
	 
// insert into logs
if($stmt_delte_name){
	echo logs("DISEASES","GENERAL ICD CODE","DELETE","disease___icd_code",$_GET['del_id_icd']);

} 
 

	 header('Location: ../front_end/add_diseases.php?id='.$_SESSION['Diseases_id'].'#general');
				return;
	
}

 


// delete notes from general in Diseasess


if(isset($_GET['del_id_notes_genDiseasess'])){
	
	$del_not_id=$_GET['del_id_notes_genDiseasess'] ;
	 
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
	echo logs("DiseasesS","GENERAL NOTES","DELETE","notes",$del_not_id);

} 
 

	 header('Location: ../front_end/add_diseases.php?id='.$_SESSION['Diseases_id'].'#general');
				return;
	
}




// // section for edit values of general Diseases detailes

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

$Diseases_title=$_POST['Diseases_title'];
	 
		$icon_image_tag=$_POST['icon_image_tag'];
		

		$stmt_update_single_Diseases_id = $con->prepare("UPDATE disease___general SET name = ?,photo = ?, photo_tag=? WHERE id = ?");
		$stmt_update_single_Diseases_id->bind_param("sssi", $Diseases_title,$photo_general,$icon_image_tag,$_POST['single_Diseases_id']);
		$stmt_update_single_Diseases_id->execute();

 

// insert into logs
if($stmt_update_single_Diseases_id){
	echo logs("DISEASES","GENERAL DETAILES","EDIT","disease___general",$_POST['single_Diseases_id']);

} 
		header('Location: ../front_end/add_diseases.php?id='.$_POST['single_Diseases_id'].'#general');
						return;

}

?>






//
<!-- delete Diseasess -->



  <?php

if(isset($_GET['del_id_genDiseases'])){
	
	$del_DiseasesId=$_GET['del_id_genDiseases'] ;
	 
 

// delete notes from database
	$stmt_delte_name = $con->prepare("DELETE FROM disease___general WHERE id = ?");
$stmt_delte_name->bind_param("i", $del_DiseasesId);
$stmt_delte_name->execute();
$stmt_delte_name->close();
	 
 // insert into logs
if($stmt_delte_name){
	echo logs("DiseasesS","GENERAL DETAILES","DELETE","disease___general",$del_DiseasesId);

} 
 
	 header('Location: ../front_end/');
				return;
	
}
?>