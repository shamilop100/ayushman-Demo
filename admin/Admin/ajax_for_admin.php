 <!-- ajax for check name of username when adding the user -->
 
 
 <?php 
 include "../session_manager.php";
session_validation(array(ADMIN_ROLE_ID));

if(isset($_REQUEST['username'])){
		 
	
    include '../dbConnect.php';
      $username=$_REQUEST['username'];
 

    	$checkitem=mysqli_num_rows(mysqli_query($con,"SELECT login_id FROM login_user_credential  WHERE login_id='$username' and status='Active'"));
   if($checkitem>0)
   {
        

   ?>

 
 		<font color="red">Name Already Exist</font>
  
 <div class="col-md-6">
										<div class="form-group label-floating ">
								   <input class="form-control"  onchange="check_username(this.value);" type="text" id="user-name" name="user-name" required="" placeholder="User Name" >
								   </div>
									</div>
 <?php }else{?>

 <div id="results_checkUsername">
 <div class="col-md-6">
										<div class="form-group label-floating ">
								   <input class="form-control"  onchange="check_username(this.value);" type="text" id="user-name" name="user-name" required="" placeholder="User Name" value="<?php echo $username; ?>" >
								   </div>
									</div>
 </div>

 <?php
}}
?>





<!-- ajax for editing efficency set -->


<?php 

if(isset($_REQUEST['set_id'])){
		 
	
    include '../dbConnect.php';
       $set_id=$_REQUEST['set_id'];
 
				//	using prepare statement when selecting password
				$query_select_efficency_set = $con->prepare("SELECT * FROM efficency_set where id=? ");
		
				// binding parameter s-> string  , type of feild
				$query_select_efficency_set->bind_param("i", $set_id);
				$query_select_efficency_set->execute();
				$result_effiSet = $query_select_efficency_set->get_result();
				if($result_effiSet->num_rows > 0) {
					while($row_effiSet = $result_effiSet->fetch_assoc()) {

   ?>
	<div class="well" style="background-color: #f9fcf9;">
										<div class="row">
											<div class="col-md-12">
												<div><br>
													<label>  Eficency indicator</label>
													<input type="text" name="Eficency_indicator" class="form-control" value="<?php echo $row_effiSet['efficency_indicator']; ?> " required>
												</div>
											</div>

										</div>
										<input type="hidden" value="'.$language_id.'" name="languague_id">
									</div>
                                    <div class="well" style="background-color: #f9fcf9;">
										<div class="row">
											<div class="col-md-12">
												<div><br>
													<label>Description</label>
													<input type="text" name="Eficency_description" class="form-control" value="<?php echo $row_effiSet['description']; ?> " required>
												</div>
											</div>

										</div>
									 <input type="hidden" value="<?php echo $row_effiSet['id']; ?> " name="Eficency_id" >
									</div>
 
 		

 <?php
}}}
?>
