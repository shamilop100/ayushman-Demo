<!--// this file for backend php function to add genaeral detailes of suppl threads-->

<?php 
include "../../session_manager.php";
session_validation(array(ADMIN_ROLE_ID));

include("../../../dbConnect.php");
include("../../../constant-values.php");

// include("utility_function.php");
 
include("../../function_logs.php");

//<!-- Add General detailes of suppl .. in  -->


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
		 echo  $photo_general="../images/General/".$file_name1;
			
				// Prepare an insert statement
$sql_adding_general_suppl = "INSERT INTO modal___general (name,roa,	icon_image,image_tag) VALUES (?, ?, ?, ?)";
	
	
	if($stmt_general_suppl = mysqli_prepare($con, $sql_adding_general_suppl)){
    // Bind variables to the prepared statement as parameters
    mysqli_stmt_bind_param($stmt_general_suppl, "ssss",$modal_name,$modality_roa,$photo_general, $icon_image_tag);
 
		$modal_name=$_POST['modal_name'];
	  	$modality_roa=$_POST['modality_roa'];
	 
        $icon_image_tag=$_POST['icon_image_tag'];
		
		
		
			
		 
 		 	// if the insert executed successfully then get the id of the inserted row
		if(mysqli_stmt_execute($stmt_general_suppl))
		{
			$modality_id = mysqli_insert_id($con);
			$_SESSION['modality_id']=$modality_id;
 // insert into logs
 if($stmt_main_heading){
	echo logs("MODALITY","GENERAL","ADD","modal___general",$modality_id);

}

			 header('Location: ../front_end/add_modalities.php?id='.$modality_id.'#general');
				return;
			
			 
		}
			
	}
			
			
		
		  
		}else{  
		   print_r($errors);
		}
				
			}
	
	

}









// editing 



// section for edit values of general suppliment detailes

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

$modal_name=$_POST['modal_name'];
$modality_roa=$_POST['modality_roa'];

$icon_image_tag=$_POST['icon_image_tag'];

		$stmt_update_suppliment = $con->prepare("UPDATE modal___general SET name=?, roa=?, icon_image=?, image_tag=? WHERE id = ?");
		$stmt_update_suppliment->bind_param("ssssi", $modal_name,$modality_roa,$photo_general,$icon_image_tag,$_POST['modality_id']);
		$stmt_update_suppliment->execute();
 // insert into logs
 if($stmt_update_suppliment){
	echo logs("MODALITY","GENERAL","EDIT","modal___general",$_POST['modality_id']);

}

		header('Location: ../front_end/add_modalities.php?id='.$_SESSION['modality_id'].'#general');        return;
		return;

}










//section for add  names general 

 



if(isset($_POST['add_system_medicine'])){
	
	
 
    $stmt_names = $con->prepare("INSERT INTO modal___system_of_medicine (system_of_medicine,mod_id) VALUES (?, ?)");
$stmt_names->bind_param("si", $_POST['modal_system_medicine'],  $_SESSION['modality_id']);
 


$stmt_names->execute();

$LAST_ID = $stmt_names->insert_id;


 // insert into logs
 if($stmt_names){
	echo logs("MODALITY","GENERAL SYSTEM OF MEDICINE","ADD","modal___system_of_medicine",$LAST_ID);

}

header('Location: ../front_end/add_modalities.php?id='.$_SESSION['modality_id'].'#general');        return;
}





//section for delete names from system of medicine

if(isset($_GET['del_id_system_medicine'])){
	
	 
	 
	$stmt_delte_name = $con->prepare("DELETE FROM modal___system_of_medicine WHERE id = ?");
$stmt_delte_name->bind_param("i", $_GET['del_id_system_medicine']);
$stmt_delte_name->execute();

 // insert into logs
 if($stmt_delte_name){
	echo logs("MODALITY","GENERAL SYSTEM OF MEDICINE","DELETE","modal___system_of_medicine",$_GET['del_id_system_medicine']);

}

$stmt_delte_name->close();
	 
header('Location: ../front_end/add_modalities.php?id='.$_SESSION['modality_id'].'#general');        return;
				return;
	
}

 





//section for add  System Effected/Body Part Effected 

 



if(isset($_POST['add_part_effected'])){
	
	
 
    $stmt_names = $con->prepare("INSERT INTO modal___part_effected (part_effected,area,mod_id) VALUES (?, ?, ?)");
$stmt_names->bind_param("ssi", $_POST['modal_part_effected'],$_POST['modal_area'],  $_SESSION['modality_id']);
 


$stmt_names->execute();
$LAST_ID = $stmt_names->insert_id;


 // insert into logs
 if($stmt_delte_name){
	echo logs("MODALITY","GENERAL PART EFFECTED","ADD","modal___part_effected",$LAST_ID);

}
header('Location: ../front_end/add_modalities.php?id='.$_SESSION['modality_id'].'#general');        return;
}





//section for delete names from part effected

if(isset($_GET['del_id_part_effect'])){
	
	 
	 
	$stmt_delte_name = $con->prepare("DELETE FROM modal___part_effected WHERE id = ?");
$stmt_delte_name->bind_param("i", $_GET['del_id_part_effect']);
$stmt_delte_name->execute();

 // insert into logs
 if($stmt_delte_name){
	echo logs("MODALITY","GENERAL PART EFFECTED","DELETE","modal___part_effected",$_GET['del_id_part_effect']);

}

$stmt_delte_name->close();
	 
header('Location: ../front_end/add_modalities.php?id='.$_SESSION['modality_id'].'#general');        return;
				return;
	
}









//section for add  NAMES

 



if(isset($_POST['general_modern_names'])){
	
	
 
    $stmt_names = $con->prepare("INSERT INTO modal___names (name,name_type,mod_id) VALUES (?, ?, ?)");
$stmt_names->bind_param("ssi", $_POST['modal_generals_name'],$_POST['name_id'],  $_SESSION['modality_id']);
 


$stmt_names->execute();

$LAST_ID = $stmt_names->insert_id;


// insert into logs
if($stmt_delte_name){
	echo logs("MODALITY","GENERAL NAMES","ADD","modal___names",$LAST_ID);

}
header('Location: ../front_end/add_modalities.php?id='.$_SESSION['modality_id'].'#general');        return;
}



//section for delete names from  names

if(isset($_GET['del_id_names'])){
	
	 
	 
	$stmt_delte_name = $con->prepare("DELETE FROM modal___names WHERE id = ?");
$stmt_delte_name->bind_param("i", $_GET['del_id_names']);
$stmt_delte_name->execute();
// insert into logs
if($stmt_delte_name){
	echo logs("MODALITY","GENERAL NAMES","DELETE","modal___names",$LAST_ID);

}

$stmt_delte_name->close();
	 
header('Location: ../front_end/add_modalities.php?id='.$_SESSION['modality_id'].'#general');        return;
				return;
	
}




// <!-- delete Suppliments -->

 


if(isset($_GET['del_id_genmodalities'])){
	
	$del_supplId=$_GET['del_id_genmodalities'] ;
	 
 

// delete notes from database
	$stmt_delte_name = $con->prepare("DELETE FROM modal___general WHERE id = ?");
$stmt_delte_name->bind_param("i", $del_supplId);
$stmt_delte_name->execute();

// insert into logs
if($stmt_delte_name){
	echo logs("MODALITY","GENERAL","DELETE","modal___general",$del_supplId);

}


$stmt_delte_name->close();
	 
 

	 header('Location: ../front_end/');
				return;
	
}




