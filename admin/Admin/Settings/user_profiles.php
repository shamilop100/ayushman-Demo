<!--// this file for backend php function to user profile threads-->

<?php 


include("../dbConnect.php");
include "../session_manager.php";
session_validation(array(ADMIN_ROLE_ID));

?>


<!--// Add user profile-->




<?php
if(isset($_POST['btnReg'])){
	  
		
	
	
	// Prepare an insert statement
$sql_adding_profile = "INSERT INTO login_user_profile_data (name,adress, place, district, phone_1, phone_2,e_mail,status) VALUES (?, ?, ?, ?, ?, ?, ?, ?)";
	
	
	if($stmt = mysqli_prepare($con, $sql_adding_profile)){
    // Bind variables to the prepared statement as parameters
    mysqli_stmt_bind_param($stmt, "ssssssss", $user_profil_name,$user_profil_adress,$user_profil_place,$user_profil_district,$user_profil_phone,$user_profil_phone1,$user_profil_email,$status);
    
    /* Set the parameters values and execute
    the statement again to insert another row */
    
		
		$user_profil_name=$_POST['user_profil_name'];
		$user_profil_adress=$_POST['user_profil_adress'];
		$user_profil_place=$_POST['user_profil_place'];
		$user_profil_district=$_POST['user_profil_district'];
		$user_profil_phone=$_POST['user_profil_phone'];
		$user_profil_phone1=$_POST['user_profil_phone1'];
		$user_profil_email=$_POST['user_profil_email'];
		 
		
		$status='Active';
 

		
		// if the insert executed successfully then get the id of the inserted row
		if(mysqli_stmt_execute($stmt))
		{
			$new_user_profile_data_id = mysqli_insert_id($con);
		}
		
//		$new_user_profile_data_id="63";
		
		
		// Prepare an insert statement to table user_credential ( loginid and password)
		$sql_adding_credintion = "INSERT INTO login_user_credential (user_id, login_id,password,status) VALUES (?, ?, ?, ?)";
	
	
		if($stmt_credintion = mysqli_prepare($con, $sql_adding_credintion)){
		// Bind variables to the prepared statement as parameters
		mysqli_stmt_bind_param($stmt_credintion, "isss", $last_id_user,$user_profil_username,$user_profil_password,$status);

		/* Set the parameters values and execute
		the statement again to insert another row */
    
		
			$last_id_user = $new_user_profile_data_id;
			$user_profil_username=$_POST['user-name'];
			$user_profil_password=$_POST['user_profil_password'];
			$status='Active';
 
			mysqli_stmt_execute($stmt_credintion);
			
		
	 // if the insert executed successfully in to the user_credential then get the id of the inserted row
			$new_user_profile_credintion = $stmt_credintion->insert_id;
	 
		
			
     	//	check the value of check box
			if(isset($_POST['user_profil_checkbox'])){
			
			
 				//count of checked
				$count = count($_POST['user_profil_checkbox']); 
				
		    	for ($i = 0; $i < $count; $i++) {
				
 
				$user_profile_role=  $_POST['user_profil_checkbox'][$i];
		 
		
				// Prepare an insert statement to table login_user_role ( role and last inserted id of user_credential)
					$sql_adding_roles = "INSERT INTO login_user_role (user_credential_id, role_id,status) VALUES (?, ?, ?)";


					if($stmt_roles = mysqli_prepare($con, $sql_adding_roles)){
					// Bind variables to the prepared statement as parameters
					mysqli_stmt_bind_param($stmt_roles, "iis", $last_id_users,$user_profile_role,$status);

					/* Set the parameters values and execute
					the statement again to insert another row */

 
						 $user_profile_role=  $user_profile_role;

						$last_id_users =$new_user_profile_credintion;
	 $status='Active';
			 	
			 	
 
			mysqli_stmt_execute($stmt_roles);
		
	}
				
				
		}}
			

			
		
 
			}  
 
			
	
		
	
		
		
		
		
    	header('Location: user_detailes.php');
				return;
} else{
    echo "ERROR: Could not prepare query: $sql_adding_profile. " . mysqli_error($con);
}
 
	
// Close statement
mysqli_stmt_close($stmt);
	
}

?>



<!--// Add user profile  End-->










<!--// Edit User profile-->


<?php

if(isset($_POST['btnReg_edit'])){
	$user_id=mysqli_real_escape_string($con,$_POST['hidden_id']);
	
// Check admin is master admin
	$sql = "SELECT master FROM login_user_profile_data WHERE id=?"; // SQL with parameters
$stmt = $con->prepare($sql); 
$stmt->bind_param("i", $user_id);
$stmt->execute();
$result = $stmt->get_result(); // get the mysqli result
$user = $result->fetch_assoc(); // fetch data   


if($user['master']===1){
	if($_SESSION['MASTER']!=1){
		return;
	}
}
	  
	
	$update_user = $con->prepare("UPDATE login_user_profile_data SET name = ? , adress= ? , place= ? , district= ? , phone_1= ? , phone_2= ? , e_mail= ?  WHERE id = ?");
	$update_user->bind_param("sssssssi", $user_profil_name, $user_profil_adress, $user_profil_place,$user_profil_district, $user_profil_phone, $user_profil_phone1, $user_profil_email, $user_id);
	
	
	

	 	$user_profil_name=$_POST['user_profil_name'];
		$user_profil_adress=$_POST['user_profil_adress'];
		$user_profil_place=$_POST['user_profil_place'];
		$user_profil_district=$_POST['user_profil_district'];
		$user_profil_phone=$_POST['user_profil_phone'];
		$user_profil_phone1=$_POST['user_profil_phone1'];
		$user_profil_email=$_POST['user_profil_email'];
		 
	
$update_user->execute();
	
	 
	
	
	// Prepare an update statement to table user_credential ( loginid and password)
	//check the password is null or changed
	$user_profil_password=$_POST['user_profil_password'];
	if($user_profil_password!=="")
	{	
		$update_user_credint = $con->prepare("UPDATE login_user_credential SET  password= ?  WHERE user_id = ?");
	$update_user_credint->bind_param("si", $user_profil_password,$user_id);
	
	 
			 
			
	
	
//	 $update_user_credint->execute();
	
	 
	// Prepare an update statement to table login_user_credential ( loginid and password) end
	
		mysqli_stmt_execute($update_user_credint);
			
		
	 // if the insert executed successfully in to the login_user_credential then get the id of the inserted row
			  $new_user_profile_credintion = $update_user_credint->insert_id;
 
	 
	
	}
	
	
	
	
	//update previous roles to edited in tbl role
	
		//	using prepare statement when selecting id of roles in that user
		$query_select_role_id = $con->prepare("SELECT login_user_role.id as role_id FROM login_user_role INNER JOIN login_user_credential ON login_user_role.user_credential_id=login_user_credential.id WHERE login_user_role.user_credential_id=(SELECT id FROM login_user_credential WHERE user_id=?) and login_user_role.`status`='Active'");
		
		// binding parameter s-> string  , type of feild
		$query_select_role_id->bind_param("i", $user_id);
		$query_select_role_id->execute();
		$result_role_id = $query_select_role_id->get_result();
	
		//feching data in loop
			while($row_role_id = $result_role_id->fetch_assoc()) {
				
				  $role_id=$row_role_id['role_id'];
				
				
				
				//delete the role before
			$delete_pre_role = $con->prepare("DELETE FROM login_user_role WHERE id = ?");
			$delete_pre_role->bind_param('i', $role_id);
			$delete_pre_role->execute(); 
 
			}
	
				//delete	 previous roles to edited in tbl role end
	
	
	
	
	
	//select id from user credintion
	
	$stmt_select_credId = $con->prepare("SELECT max(id) as id FROM `login_user_credential` WHERE `user_id`=?");
$stmt_select_credId->bind_param("i", $user_id);
$stmt_select_credId->execute();
$stmt_select_credId->store_result();
	$stmt_select_credId->bind_result($id_userCred);
	$stmt_select_credId->fetch();
	
	//$id_userCred is the id of login_user_credential table 
	 
	
//	
//	
//	 	//	check the value of check box
		
			 
			if(isset($_POST['user_profil_checkbox'])){
			
 				//count of checked
				$count = count($_POST['user_profil_checkbox']); 
				
		    	for ($i = 0; $i < $count; $i++) {
				
 
				$user_profile_role=  $_POST['user_profil_checkbox'][$i];
		 
		
				// Prepare an insert statement to table login_user_role ( role and last inserted id of user_credential)
					$sql_adding_roles = "INSERT INTO login_user_role (user_credential_id, role_id,status) VALUES (?, ?, ?)";


					if($stmt_roles = mysqli_prepare($con, $sql_adding_roles)){
					// Bind variables to the prepared statement as parameters
					mysqli_stmt_bind_param($stmt_roles, "iis", $last_id_users,$user_profile_role,$status);

					/* Set the parameters values and execute
					the statement again to insert another row */

 
						 $user_profile_role= $user_profile_role;

						 $last_id_users =$id_userCred;
						 $status = "Active";
			 	
			 	
 
			mysqli_stmt_execute($stmt_roles);
		
	}
				
				
		}}
//	
	
	
	
	
$update_user->close();
	
	header('Location: user_detailes.php');
				return;
	

	
}
?>

<!--// Edit User Profile End-->










<!--// Dlete User profile-->


<?php

if(isset($_GET['delete_id'])){
	$user_id=$_GET['delete_id'];

// Check admin is master admin
	$sql = "SELECT master FROM login_user_profile_data WHERE id=?"; // SQL with parameters
$stmt = $con->prepare($sql); 
$stmt->bind_param("i", $user_id);
$stmt->execute();
$result = $stmt->get_result(); // get the mysqli result
$user = $result->fetch_assoc(); // fetch data   


if($user['master']===1){
	return;
}
	  
//	update set status as delete in user_profile_data
	
					$update_user = $con->prepare("UPDATE login_user_profile_data SET status = ?  WHERE id = ?");
				$update_user->bind_param("si", $status,$user_id );
	
	
					$status='Delete';
				
					$update_user->execute();
	 
	//	update set status as delete in user_credential
	
					$update_user_crednt = $con->prepare("UPDATE login_user_credential SET status = ?  WHERE user_id = ?");
				$update_user_crednt->bind_param("si", $status,$user_id );
	
	
					$status='Delete';
					
					$update_user_crednt->execute();
	
	//delete role of the user
	 
		
	//update previous roles to edited in tbl role
	
		//	using prepare statement when selecting id of roles in that user
		$query_select_role_id = $con->prepare("SELECT id FROM `login_user_role` WHERE `user_credential_id`=(SELECT id FROM `login_user_credential` WHERE `user_id`=?)");
		
		// binding parameter s-> string  , type of feild
		$query_select_role_id->bind_param("i", $user_id);
		$query_select_role_id->execute();
		$result_role_id = $query_select_role_id->get_result();
	
		//feching data in loop
			while($row_role_id = $result_role_id->fetch_assoc()) {
				
				  $role_id=$row_role_id['id'];
				
				
				
				//delete the role before
			$delete_pre_role = $con->prepare("DELETE FROM login_user_role WHERE id = ?");
			$delete_pre_role->bind_param('i', $role_id);
			$delete_pre_role->execute(); 
 
			}
	
				//delete	 previous roles to edited in tbl role end
	
	
	
	
	
					
$update_user->close();
//	
	header('Location: user_detailes.php');
				return;
	
	
}
?>

<!--// Dlete User Profile End-->







<!-- ----------------------------------sections for efficency set cred---------------------------------------- -->






<!-- add efficency set -->


<?php
if(isset($_POST['add_efficency_set'])){
	  
		
	
	
	// Prepare an insert statement
$sql_adding_efficencySet = "INSERT INTO efficency_set (efficency_indicator,description) VALUES (?, ?)";
	
	
	if($stmt_eff_set = mysqli_prepare($con, $sql_adding_efficencySet)){
    // Bind variables to the prepared statement as parameters
    mysqli_stmt_bind_param($stmt_eff_set, "ss", $Eficency_indicator,$Eficency_description);
    
    /* Set the parameters values and execute
    the statement again to insert another row */
    
		
		$Eficency_indicator=$_POST['Eficency_indicator'];
		$Eficency_description=$_POST['Eficency_description'];
		 
		mysqli_stmt_execute($stmt_eff_set);
		header('Location: efficency_view.php');
				return;
	}}

	?>







<!-- edit efficency set -->


<?php
if(isset($_POST['edit_efficency_set'])){
	  
	$Eficency_id=$_POST['Eficency_id'];



	// delete previous row
	
				//delete the role before
				$delete_pre_eff = $con->prepare("DELETE FROM efficency_set WHERE id = ?");
				$delete_pre_eff->bind_param('i', $Eficency_id);
				$delete_pre_eff->execute(); 
	 
	
	
	// Prepare an insert statement
$sql_adding_efficencySet = "INSERT INTO efficency_set (efficency_indicator,description) VALUES (?, ?)";
	
	
	if($stmt_eff_set = mysqli_prepare($con, $sql_adding_efficencySet)){
    // Bind variables to the prepared statement as parameters
    mysqli_stmt_bind_param($stmt_eff_set, "ss", $Eficency_indicator,$Eficency_description);
    
    /* Set the parameters values and execute
    the statement again to insert another row */
    
		
		$Eficency_indicator=$_POST['Eficency_indicator'];
		$Eficency_description=$_POST['Eficency_description'];
		 
		mysqli_stmt_execute($stmt_eff_set);
		header('Location: efficency_view.php');
				return;
	}}

	?>




	<!-- delete eficenecy set -->


	
<?php

if(isset($_GET['delete_id_effSet'])){
	  
echo	$delete_id_effSet=$_GET['delete_id_effSet'];


 
	
				//delete the role before
				$delete_pre_ef = $con->prepare("DELETE FROM efficency_set WHERE id = ?");
				$delete_pre_ef->bind_param('i', $delete_id_effSet);
				$delete_pre_ef->execute(); 
				header('Location: efficency_view.php');
				return;
}
	?>