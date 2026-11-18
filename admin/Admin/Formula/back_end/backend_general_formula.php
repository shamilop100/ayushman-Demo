<?php 
include "../../session_manager.php";
session_validation(array(ADMIN_ROLE_ID));

include("../../../dbConnect.php");
include("../../../constant-values.php");


include("../../function_logs.php");
// include("utility_function.php");
 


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
$sql_adding_general_suppl = "INSERT INTO for___general (name,category,sub_category,division,dosage_form,dosage_form_under,image,image_tag,strength_of_content,strength_nutrision) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ? , ?)";
	
	
	if($stmt_general_suppl = mysqli_prepare($con, $sql_adding_general_suppl)){
    // Bind variables to the prepared statement as parameters
    mysqli_stmt_bind_param($stmt_general_suppl, "ssssssssss",$form_name,$form_Category,$form_Sub_Category,
    $form_Division,$form_Dosage,$form_Dosage_under,$photo_general,$icon_image_tag,$form_strength_contents,$form_strength_nutrision);
 
		$form_name=$_POST['form_name'];
	  	$form_Category=$_POST['form_Category'];
		$form_Sub_Category=$_POST['form_Sub_Category'];
        $form_Division=$_POST['form_Division'];
        $form_Dosage=$_POST['form_Dosage'];
        $form_Dosage_under=$_POST['form_Dosage_under'];
		$icon_image_tag=$_POST['icon_image_tag'];
		$form_strength_contents=$_POST['form_strength_contents'];
        $form_strength_nutrision=$_POST['form_strength_nutrision'];
		
		
		
			
		 
 		 	// if the insert executed successfully then get the id of the inserted row
		if(mysqli_stmt_execute($stmt_general_suppl))
		{
			$formula_id = mysqli_insert_id($con);
			$_SESSION['formula_id']=$formula_id;


    	  
				echo logs("FORMULA","GENERAL","ADD","for___general",$formula_id);
			
	 

			 header('Location: ../front_end/add_formulas.php?id='.$formula_id.'#general');
				return;
			
			 
		}
			
	}
			
			
		
		  
		}else{
		   print_r($errors);
		}
				
			}
	
	

}







//section for add  names general 

 



if(isset($_POST['other_names'])){
	
	echo $_POST['suppl_generals_name'];
 
    $stmt_names = $con->prepare("INSERT INTO for___other_name (other_names,for_id) VALUES (?, ?)");
$stmt_names->bind_param("si", $_POST['suppl_generals_name'],$_SESSION['formula_id']);
 


$stmt_names->execute();

$LAST_ID = $stmt_names->insert_id;
    	      // insert into logs
			  if($stmt_main_heading){
				echo logs("FORMULA","GENERAL NAMES","ADD","for___other_name",$LAST_ID);
			
			}

header('Location: ../front_end/add_formulas.php?id='.$_SESSION['formula_id'].'#general');        return;
}





//section for delete names from for___general_names 

if(isset($_GET['del_id'])){
	
	 
	 
	$stmt_delte_name = $con->prepare("DELETE FROM for___other_name WHERE id = ?");
$stmt_delte_name->bind_param("i", $_GET['del_id']);
$stmt_delte_name->execute();

   // insert into logs
   if($stmt_main_heading){
	echo logs("FORMULA","GENERAL NAMES","DELETE","for___other_name",$_GET['del_id']);

}

$stmt_delte_name->close();
	 
header('Location: ../front_end/add_formulas.php?id='.$_SESSION['formula_id'].'#general');        return;
				return;
	
}

 




// <!-- delete GENERAL  -->

 


if(isset($_GET['del_id_genformula'])){
	
echo	$del_supplId=$_GET['del_id_genformula'] ;
	 
 

// delete notes from database
	$stmt_delte_name = $con->prepare("DELETE FROM for___general WHERE id = ?");
$stmt_delte_name->bind_param("i", $del_supplId);
$stmt_delte_name->execute();

  // insert into logs
  if($stmt_delte_name){
	echo logs("FORMULA","GENERAL","DELETE","for___general",$del_supplId);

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

$form_name=$_POST['form_name'];
$form_Category=$_POST['form_Category'];
$form_sub_Category=$_POST['form_sub_Category'];
$form_Division=$_POST['form_Division'];
$form_Dosage=$_POST['form_Dosage'];
$form_Dosage_under=$_POST['form_Dosage_under'];
$icon_image_tag=$_POST['icon_image_tag'];
$form_strength_contents=$_POST['form_strength_contents'];
$form_strength_nutrision=$_POST['form_strength_nutrision'];

		$stmt_update_suppliment = $con->prepare("UPDATE for___general SET name=?,category= ? ,sub_category=?,division=?,dosage_form=?,dosage_form_under=?,image=?,image_tag=?,strength_of_content=?,strength_nutrision=? WHERE id = ?");
		$stmt_update_suppliment->bind_param("ssssssssssi",$form_name,$form_Category,$form_sub_Category, $form_Division,$form_Dosage,$form_Dosage_under,$photo_general,$icon_image_tag,$form_strength_contents,$form_strength_nutrision,$_POST['formula_id']);
		$stmt_update_suppliment->execute();

  // insert into logs
  if($stmt_update_suppliment){
	echo logs("FORMULA","GENERAL","EDIT","for___general",$_POST['formula_id']);

}

		header('Location: ../front_end/add_formulas.php?id='.$_SESSION['formula_id'].'#general');        return;
		return;

}