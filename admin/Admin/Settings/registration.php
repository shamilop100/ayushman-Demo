

<?php
 
 
include '../header.php';
?>
<script src="../../js/jquery-latest.js" type="text/javascript"></script>
	<script src="../../js/sha256.jquery.debug.js" type="text/javascript"></script>
<script src="../../js/user_profile.js"></script>
<body background="../../assets/img/back.jpg">
  
       
        <div    >
        
	 <a href="user_detailes.php">
			<div class="navbar-header example2" >
			
					<h3><img src="../../assets/img/1.png" width="45px" alt="Ayushman Logo">
						<font color="#ffffff">AYUSHMAN</font>
					</h3>
			
			</div>
				</a>
            <div class="content mt">

 		<?php

						$query_select_roles = $con->prepare("SELECT * FROM login_roles ");
		
		// binding parameter s-> string  , type of feild
//		$query_select_userData->bind_param("s", $_POST['login_id']);
		$query_select_roles->execute();
		$result_roles = $query_select_roles->get_result();

						?>
 
			<!----->
				<div class="row">
			
			<div class="container-fluid ">
                <div class="card ">
                    <div class="card-header" data-background-color="green">
						<a href="settings.php" class="close"><i class="material-icons">cancel</i></a>
                        <h4 class="title"><b>+</b>Add User</h4>
                        
                    </div>
					<div class="card-content">
						<form method="post" action="user_profiles.php" enctype="multipart/form-data">
							<!--------------------------Common NAME------------------------------------------------------------>
						    <div class="well" style="background-color: #f9fcf9;">
								<div class="row">
									<div class="col-md-6">
										<div class="form-group label-floating ">
											
										<input class="form-control"  type="text" id="user_profil_name" name="user_profil_name" required="" placeholder="First Name"  > 
										</div>
									</div>

										<div class="col-md-6">
										<div class="form-group label-floating ">
							   <input class="form-control"  type="text" name="user_profil_adress"  placeholder="Adress">
								   </div>
									</div>
									<div class="col-md-6">
										<div class="form-group label-floating ">
							   <input class="form-control"  type="text" name="user_profil_place"  placeholder="Enter Place">
								   </div>
									</div>
									
									
									<div class="col-md-6">
										<div class="form-group label-floating ">
							   <input class="form-control"  type="text" name="user_profil_district"  placeholder="Enter District">
								   </div>
									</div>
									
										<div class="col-md-6">
										<div class="form-group label-floating ">
									  <input class="form-control"  type="text" name="user_profil_phone"  placeholder="Phone Number"  > 
									  </div>
									</div>
									<div class="col-md-6">
										<div class="form-group label-floating ">
								  <input class="form-control"  type="text" name="user_profil_phone1"  placeholder="Alternative Number"> 
								   </div>
									</div>
									
										<div class="col-md-6">
										<div class="form-group label-floating ">
  <input class="form-control"  type="email" name="user_profil_email"  placeholder="Email" > 
                                    <div  id="email_mesg"> </div>
									</div>
									</div> 
									
									
									
									
									
									<div id="results_checkUsername">
									<div class="col-md-6">
										<div class="form-group label-floating ">
								   <input class="form-control"  onchange="check_username(this.value);" type="text" id="user-name" name="user-name" required="" placeholder="User Name" >
								   </div>
									</div>
									</div>
									<div class="col-md-6">
										<div class="form-group label-floating ">
								 <input class="form-control" type="password" id= 'user_profil_password' name="user_profil_password" required="" placeholder="Password"  > 
                                
								   </div>
										<input type="checkbox" onclick="Visible_password();">Show Password
									</div>  
									 
								
								
									
								<div class="col-md-6">
									
									<div class="row p-2">
									
									<div class="col-md-3"><b> Roles</b></div>
										<div class="col-md-9">
										<div class="row">
											<?php 		//feching data in loop
													while($row_roles = $result_roles->fetch_assoc()) {

													 
																?>
											<div class="col-md-6">
											<?php echo  $row_roles['role_name']; ?>
											<input type="checkbox"   name="user_profil_checkbox[]" value="<?php echo $row_roles['id']; ?>">
											</div>
											<?php } ?>
										 
											</div>
										
										</div>
									</div>
									
									
										 
									</div>  	
									
									
									
									
									
									
									
							 
									<div class="col-xs-12">
										<button class="btn btn-success" name="btnReg" type="submit" id="submit"  style="width:20%; margin-left:280px" onclick="btnAdd_user_profiles();">Register</button>

									</div>
								</div>	
							</div>
							<!------------------------------------NOTE------------------------------------------------------------>
             
        
        			
							
							
							<!------------------------------------------SCIENTIFIC  NAME------------------------------------------------------------>
							
						
							
                        </form>
                    </div>
                </div>
            </div>
					</div>
			</div>
		</div>
 
</body>
  

<?php include '../../footer.php'; ?>




 
















	
