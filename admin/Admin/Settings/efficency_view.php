<?php include '../header.php'; ?>

<!--link for datatable-->
<script src='../../assets/js/jquery.min.js'></script>
<link href="../../assets/css/bootstrap.min.css" rel="stylesheet" />
<link href="../../vendor/datatables/dataTables.bootstrap4.min.css" rel="stylesheet">

<!--link for datatable end -->
 
<script src="../../js/user_profile.js"></script>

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
            <a data-toggle="modal" data-target="#modalAddefficency_set" class="btn btn-success">
            Add Eficency	 

								</a>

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
		$query_select_efficency_set = $con->prepare("SELECT * FROM efficency_set ");
		
		// binding parameter s-> string  , type of feild
//		$query_select_userData->bind_param("s", $_POST['login_id']);
		$query_select_efficency_set->execute();
		$result_effiSet = $query_select_efficency_set->get_result();
						
						
					//fetching result would go here, but will be covered later
			if($result_effiSet->num_rows === 0) {
				
				// function of creating session in session_manager.php
					 
				echo '<div class="alert alert-success m-3" style="align:center">No Efficency Set Found </div>';
			}else{
				
				
		
						?>


						<table id="examples" class="table table-striped table-bordered" style="width:100%">
							<thead>
								<tr>
									<th>id</th>
									<th>Efficency Indicator</th>
									<th>Discription</th>
									 <th>Action</th>
								</tr>
							</thead>
							<tbody>
                                <?php 		//feching data in loop
                                $n=1;
			while($row_effiSet = $result_effiSet->fetch_assoc()) {
		 
			 
						?>

								<tr>
                                <td><?php echo $n++; ?></td>
									<td><?php echo $row_effiSet['efficency_indicator']; ?></td>
									<td><?php echo $row_effiSet['description']; ?></td>
								 
								 
									<td>


										<a onclick="edit_efficency_set(<?php echo $row_effiSet['id']; ?>);" class="card-link "><i class="fa fa-edit"></i></a>
										<a onclick="return confirm('Are you sure?')" href="user_profiles.php?delete_id_effSet=<?php echo $row_effiSet['id']; ?>" class="card-link" ><i class="fa fa-trash" style="color:red"></i></a>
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


<!-- modal for adding efficency set -->
<div class="modal fade modal-drug" id="modalAddefficency_set">
	<div class="modal-dialog modal-lg">
		<div class="modal-content">

			<div class="container-fluid">
				<div class="row">
					<div class="col-md-12">
						<div class="card">
							<div class="card-header" data-background-color="green">
								<button type="button" class="close" data-dismiss="modal" aria-hidden="true">&times;</button>
								<h4 class="title"> <b> Add Eficency Set</b></h4>
							</div>
							<div class="card-content">
								<form method="post" enctype="multipart/form-data" action="user_profiles.php">
									<div class="well" style="background-color: #f9fcf9;">
										<div class="row">
											<div class="col-md-12">
												<div><br>
													<label>Add Eficency indicator</label>
													<input type="text" name="Eficency_indicator" class="form-control" required>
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
													<input type="text" name="Eficency_description" class="form-control" required>
												</div>
											</div>

										</div>
										<input type="hidden" value="'.$language_id.'" name="languague_id">
									</div>
                                    
                                     <button type="submit" name="add_efficency_set" class="btn btn-success pull-right"><i class="material-icons ">add</i> Add</button>
								</form>
							</div>

						</div>
					</div>
				</div>
			</div>
		</div>
	</div>
</div>


<!-- modal for editing efficency set -->

<!-- modal for adding efficency set -->
<div class="modal fade modal-drug" id="modaleditefficency_set">
	<div class="modal-dialog modal-lg">
		<div class="modal-content">

			<div class="container-fluid">
				<div class="row">
					<div class="col-md-12">
						<div class="card">
							<div class="card-header" data-background-color="green">
								<button type="button" class="close" data-dismiss="modal" aria-hidden="true">&times;</button>
								<h4 class="title"> <b> Edit Eficency Set</b></h4>
							</div>
							<div class="card-content">
								<form method="post" enctype="multipart/form-data" action="user_profiles.php">
								<div id="results_checkset">
                                </div>
                                    
                                     <button type="submit" name="edit_efficency_set" class="btn btn-success pull-right"><i class="material-icons ">add</i> Update</button>
								</form>
							</div>

						</div>
					</div>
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