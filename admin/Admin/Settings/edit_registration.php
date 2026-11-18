<?php
 
 
include '../header.php';
?>
<script src="../../js/jquery-latest.js" type="text/javascript"></script>
<script src="../../js/sha256.jquery.debug.js" type="text/javascript"></script>
<script src="../../js/user_profile.js"></script>

<body background="../../assets/img/back.jpg">


	<div >


		 <a href="user_detailes.php">
			<div class="navbar-header example2" >
			
					<h3><img src="../../assets/img/1.png" width="45px" alt="Ayushman Logo">
						<font color="#ffffff">AYUSHMAN</font>
					</h3>
			
			</div>
				</a>

		<div class="content">


			<div class="row">

				<div class="container-fluid">
					<div class="card">
						<div class="card-header" data-background-color="green">
							<a href="../Settings/settings.php" class="close"><i class="material-icons">cancel</i></a>
							<h4 class="title"><b>+</b>Edit User</h4>

						</div>
						<div class="card-content">

							<!--		Slecting Data from  tbale login_user_profile_data 				-->

							<?php
						
						
						   $editid=$_GET['user_id'];
						
						//		selecting data from the table login_user_profile_data using prepaid statement
    
   $query_select = $con->prepare("SELECT login_user_credential.id as cred_id,login_user_profile_data.id as user_id,name,adress,place,district,phone_1,phone_2,e_mail,remark,login_id,PASSWORD FROM `login_user_credential` INNER JOIN login_user_profile_data on login_user_credential.user_id=login_user_profile_data.id WHERE `user_id`=? ");
$query_select->bind_param("i", $editid);
$query_select->execute();
		$result = $query_select->get_result();
						//feching data in loop
			while($row = $result->fetch_assoc()) {
				
				$user_profile_id=$row['user_id'];
				$user_credintion_id=$row['cred_id'];

						?>

							<!----->
							<form method="post" action="user_profiles.php" enctype="multipart/form-data">
								<!--------------------------Common NAME------------------------------------------------------------>
								<div class="well" style="background-color: #f9fcf9;">
									<div class="row">
										<input type="hidden" name="hidden_id" value="<?php echo $user_profile_id; ?>">
										<div class="col-md-6">
											<div class="form-group label-floating ">

												<input class="form-control" type="text" id="user_profil_name" name="user_profil_name" required="" placeholder="First Name" value="<?php echo $row['name']; ?>">
											</div>
										</div>

										<div class="col-md-6">
											<div class="form-group label-floating ">
												<input class="form-control" type="text" name="user_profil_adress" value="<?php echo $row['adress']; ?>" placeholder="Adress">
											</div>
										</div>
										<div class="col-md-6">
											<div class="form-group label-floating ">
												<input class="form-control" type="text" name="user_profil_place" placeholder="Enter Place" value="<?php echo $row['place']; ?>">
											</div>
										</div>


										<div class="col-md-6">
											<div class="form-group label-floating ">
												<input class="form-control" type="text" name="user_profil_district" placeholder="Enter District" value="<?php echo $row['district']; ?>">
											</div>
										</div>

										<div class="col-md-6">
											<div class="form-group label-floating ">
												<input class="form-control" type="text" name="user_profil_phone" placeholder="Phone Number" value="<?php echo $row['phone_1']; ?>">
											</div>
										</div>
										<div class="col-md-6">
											<div class="form-group label-floating ">
												<input class="form-control" type="text" name="user_profil_phone1" placeholder="Alternative Number" value="<?php echo $row['phone_2']; ?>">
											</div>
										</div>

										<div class="col-md-6">
											<div class="form-group label-floating ">
												<input class="form-control" type="email" name="user_profil_email" placeholder="Email" value="<?php echo $row['e_mail']; ?>">
												<div id="email_mesg"> </div>
											</div>
										</div>





										<div id="results_checkUsername">
											<div class="col-md-6">
												<div class="form-group label-floating ">
													<input class="form-control" type="text" id="user-name" name="user-name" required="" placeholder="User Name" value="<?php echo $row['login_id']; ?>" disabled>
												</div>
											</div>
										</div>
										<div class="col-md-6">
											<div class="form-group label-floating ">
												<input class="form-control" type="password" id='user_profil_password' name="user_profil_password" placeholder="Password">

											</div>
											<input type="checkbox" onclick="Visible_password();">Show Password
										</div>


										<?php
		 
						
	//		selecting data from the table roles using prepaid statement
    
   $query_select_role = $con->prepare("SELECT * FROM login_roles  ");
//$query_select_role->bind_param("i", $user_credintion_id);
$query_select_role->execute();
		$result_role = $query_select_role->get_result();
				

				?>

										<div class="col-md-6">

											<div class="row p-2">

												<div class="col-md-3"><b> Roles</b></div>
												<div class="col-md-9">
													<div class="row">

														<?php
						while($row_role = $result_role->fetch_assoc()) {
							
							 
							
						 	$role_id= $row_role['id'];
								
												//		selecting data from the table roles using prepaid statement
    
   $query_select_user_role = $con->prepare("SELECT * FROM login_user_role where  role_id=? and user_credential_id=? and status='Active'");
$query_select_user_role->bind_param("ii", $role_id,$user_credintion_id);
$query_select_user_role->execute();
		$result_user_role = $query_select_user_role->get_result();
						
		
						?>

														<div class="col-md-6">
															<?php echo  $row_role['role_name']; ?>
															<input type="checkbox" name="user_profil_checkbox[]" value="<?php echo $row_role['id']; ?>" <?php if($result_user_role->num_rows > 0) { ?> checked <?php }?>>
														</div>

														<?php } ?>
													</div>

												</div>
											</div>



										</div>








										<div class="col-xs-12">
											<button class="btn btn-success" name="btnReg_edit" type="submit" id="submit" style="width:20%; margin-left:280px" onclick="btnAdd_user_profiles();">Update</button>

										</div>
									</div>
								</div>
								<!------------------------------------NOTE------------------------------------------------------------>





								<!------------------------------------------SCIENTIFIC  NAME------------------------------------------------------------>



							</form>
							<?php } ?>
						</div>
					</div>
				</div>
			</div>
		</div>
	</div>

</body>


<?php include '../../footer.php'; ?>