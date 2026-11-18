<?php include '../header.php'; ?>

<!--link for datatable-->
<script src='../../assets/js/jquery.min.js'></script>
<link href="../../assets/css/bootstrap.min.css" rel="stylesheet" />
<link href="../../vendor/datatables/dataTables.bootstrap4.min.css" rel="stylesheet">

<!--link for datatable end -->
 
<script src="js/user_profile.js"></script>

<body background="../../assets/img/back.jpg">
	<nav class="navbar navbar-transparent navbar-fixed-top navbar-color-on-scroll">
		<div class="container">
		 <a href="settings.php">
			<div class="navbar-header example2" >
			
					<h3><img src="../../assets/img/1.png" width="45px" alt="Ayushman Logo">
						<font color="#ffffff">AYUSHMAN</font>
					</h3>
			
			</div>
				</a>
			<div align="right ">
				<a href="registration.php" class="btn btn-success">Add User</a>



			</div>


		</div>
	</nav>

	<div class="wrapper ">
		<div class="main-panel " style=" width: calc(100% - 100px); padding-right:100px;">
			<div class="content card">
				<div class="container-fluid ">


					<div class="row  ">


						<!--		Slecting Data from  tbale user_profile_data 				-->



						<?php
						
					 
						//	using prepare statement when selecting password
		$query_select_userData = $con->prepare("SELECT * FROM login_user_profile_data where status='Active' ");
		
		// binding parameter s-> string  , type of feild
//		$query_select_userData->bind_param("s", $_POST['login_id']);
		$query_select_userData->execute();
		$result = $query_select_userData->get_result();
						
						
					//fetching result would go here, but will be covered later
			if($result->num_rows === 0) {
				
				// function of creating session in session_manager.php
					 
				echo '<div class="alert alert-success m-3" style="align:center">No User Profiles </div>';
			}else{
				
				
		
						?>


						<table id="examples" class="table table-striped table-bordered" style="width:100%">
							<thead>
								<tr>
									<th>Name</th>
									<th>Adress</th>
									<th>Place</th>
									<th>District </th>
									<th>Phone-1</th>
									<th>Phone-2</th>
									<th>e_mail</th>
									<th>Actions</th>
								</tr>
							</thead>
							<tbody>
								<?php 		//feching data in loop
			while($row = $result->fetch_assoc()) {
		 
			 
						?>

								<tr>
									<td><?php echo $row['name']; ?></td>
									<td><?php echo $row['adress']; ?></td>
									<td><?php echo $row['place']; ?></td>
									<td><?php echo $row['district']; ?></td>
									<td><?php echo $row['phone_1']; ?></td>
									<td><?php echo $row['phone_2']; ?></td>
									<td><?php echo $row['e_mail']; ?></td>
									<td>

<!-- Check master Admin or not -->
<?php

if(  $row['master']===1){
	// Check logged user prevelage
	if($_SESSION['MASTER']){
		?>
		<a href="edit_registration.php?user_id=<?php echo $row['id']; ?>" class="card-link "><i class="fa fa-edit"></i></a>

		<?php
	}

}else{
	?>
<a href="edit_registration.php?user_id=<?php echo $row['id']; ?>" class="card-link "><i class="fa fa-edit"></i></a>
<a href="user_profiles.php?delete_id=<?php echo $row['id']; ?> " class="card-link" onclick="return confirm('Are you sure?'); deleteItem(<?php  echo $row['id']; ?>)"><i class="fa fa-trash" style="color:red"></i></a>

	<?php
}
?>




 
									</td>
								</tr>
								<?php } ?>

							</tbody>

						</table>
						<?php
			}
				
				?>
					</div>
				</div>
			</div>
		</div>
	</div>

	<!--link for datatable-->
	<script src="../../vendor/datatables/jquery.dataTables.min.js"></script>
	<script src="../../vendor/datatables/dataTables.bootstrap4.min.js"></script>
	<!--link for datatable end-->
	<script>
		$(document).ready(function() {


			$('#examples').dataTable({
				"scrollY": "300px",
				"with": "100%",

				//       
			});

			var a = $('#examples').dataTable();
			console.log(a);
			// var table = $('#example').DataTable();
			// 
			//$('#container').css( 'display', 'block' );
			//table.columns.adjust().draw();




		});
	</script>
</body>
<?php include '../../footer.php'; ?>