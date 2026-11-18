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
		   $photo_general="../images/General/".$file_name1;
			
				// Prepare an insert statement
$sql_adding_general_suppl = "INSERT INTO suppliments___general (name,molecular_mass,category,sub_category,image,image_tag) VALUES (?, ?, ?, ?, ?, ?)";
	
	
	if($stmt_general_suppl = mysqli_prepare($con, $sql_adding_general_suppl)){
    // Bind variables to the prepared statement as parameters
    mysqli_stmt_bind_param($stmt_general_suppl, "ssssss",$Supplements_title,$Supplements_mo_mass,$Supplements_category,$Supplements_Subcategory,$photo_general, $icon_image_tag);
 
		$Supplements_title=$_POST['Supplements_title'];
	  	$Supplements_category=$_POST['Supplements_category'];
		$Supplements_Subcategory=$_POST['Supplements_Subcategory'];
        $Supplements_mo_mass=$_POST['Supplements_mo_mass'];
        $icon_image_tag=$_POST['icon_image_tag'];
		
		
		
			
		 
 		 	// if the insert executed successfully then get the id of the inserted row
		if(mysqli_stmt_execute($stmt_general_suppl))
		{
			$suppliments_id = mysqli_insert_id($con);
			$_SESSION['suppliments_id']=$suppliments_id;

     // insert into logs
	 
		echo logs("SUPPLIMENTS","GENERAL","ADD","suppliments___general",$suppliments_id);
	
 

			 header('Location: ../front_end/add_suppliments.php?id='.$suppliments_id.'#general');
				return;
			
			 
		}
			
	}
			
			
		
		  
		}else{
		   print_r($errors);
		}
				
			}
	
	

}






//section for add  names general 

 



if(isset($_POST['general_suppl_names'])){
	
	
 
    $stmt_names = $con->prepare("INSERT INTO suppliments___general_names (name, name_category,suppl_id) VALUES (?, ?, ?)");
$stmt_names->bind_param("sii", $_POST['suppl_generals_name'], $languages,$_SESSION['suppliments_id']);
$languages=$_POST['languague_id'];


$stmt_names->execute();

$LAST_ID = $stmt_names->insert_id;

// insert into logs
if($stmt_names){
echo logs("SUPPLIMENTS","GENERAL NAMES","ADD","suppliments___general_names",$LAST_ID);

}

header('Location: ../front_end/add_suppliments.php?id='.$_SESSION['suppliments_id'].'#general');        return;
}





//section for delete names from suppliments___general_names 

if(isset($_GET['del_id'])){
	
	 
	 
	$stmt_delte_name = $con->prepare("DELETE FROM suppliments___general_names WHERE id = ?");
$stmt_delte_name->bind_param("i", $_GET['del_id']);
$stmt_delte_name->execute();
// insert into logs
if($stmt_delte_name){
	echo logs("SUPPLIMENTS","GENERAL NAMES","DELETE","suppliments___general_names",$_GET['del_id']);
	
	}

$stmt_delte_name->close();
	 
header('Location: ../front_end/add_suppliments.php?id='.$_SESSION['suppliments_id'].'#general');        return;
				return;
	
}

 




// <!-- delete Suppliments -->

 


if(isset($_GET['del_id_gensuppl'])){
	
	$del_supplId=$_GET['del_id_gensuppl'] ;
	 
 

// delete notes from database
	$stmt_delte_name = $con->prepare("DELETE FROM suppliments___general WHERE id = ?");
$stmt_delte_name->bind_param("i", $del_supplId);
$stmt_delte_name->execute();

// insert into logs
if($stmt_delte_name){
	echo logs("SUPPLIMENTS","GENERAL","DELETE","suppliments___general",$del_supplId);
	
	}

$stmt_delte_name->close();
	 
 

	 header('Location: ../front_end/');
				return;
	
}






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

$Supplements_title=$_POST['Supplements_title'];
$Supplements_category=$_POST['Supplements_category'];
$Supplements_Subcategory=$_POST['Supplements_Subcategory'];
$Supplements_mo_mass=$_POST['Supplements_mo_mass'];
$icon_image_tag=$_POST['icon_image_tag'];

		$stmt_update_suppliment = $con->prepare("UPDATE suppliments___general SET name=?, molecular_mass=?, category=?, sub_category=?, image=?, image_tag=? WHERE id = ?");
		$stmt_update_suppliment->bind_param("ssssssi", $Supplements_title,$Supplements_mo_mass,$Supplements_category,$Supplements_Subcategory,$photo_general,$icon_image_tag,$_POST['suppliments_id']);
		$stmt_update_suppliment->execute();
// insert into logs
if($stmt_update_suppliment){
	echo logs("SUPPLIMENTS","GENERAL","EDIT","suppliments___general",$_POST['suppliments_id']);
	
	}


		header('Location: ../front_end/add_suppliments.php?id='.$_SESSION['suppliments_id'].'#general');        return;
		return;

}
