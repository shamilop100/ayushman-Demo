{#- Converted from admin/Admin/Drugs/front_end/index.php by tools/port/php2jinja.py. Do not edit: convert again. #}
{% include resolve('../../header.php', 'Admin/Drugs/front_end') %} 
 

		<link href="css/datatable_.css" rel="stylesheet">
<link href="css/data_table.min.css" rel="stylesheet">

<body background="../../../assets/img/back.jpg">
	<nav class="navbar navbar-transparent navbar-fixed-top navbar-color-on-scroll">
		<div class="container">
		  <a href="../../index.php">
			<div class="navbar-header example2" >
			
					<h3><img src="../../../assets/img/1.png" width="45px" alt="Ayushman Logo">
						<font color="#ffffff">AYUSHMAN</font>
					</h3>
			
			</div>
				</a>

			<div class="collapse navbar-collapse"></div>

		</div>
	</nav>

	<div class="wrapper">
		<div class="main-panel" style=" width: calc(100% - 100px); padding-right:100px;">
			<div class="content">
				<div class="container-fluid">

					<!--		Slecting Data from  tbale user_profile_data 				-->




					<div class="row" id="general">
						<div class="col-md-12">
							<div class="card">
								<div class="card-header" data-background-color="green">
									<div align="right ">
										<a class="btn btn-success" data-toggle="modal" data-target="#myModal">Add Drugs</a>



									</div>
									<h2 class="title"><b>Drugs</b></h2>

								</div>

								<div class="row" style="padding:15px;  ">

									<div class="col-md-12">
										<!--		Slecting Data from  tbale user_profile_data 				-->



										{% do php.assign('query_select', none) %}{% do php.assign('query_select__rows', query('SELECT * FROM drug___single_drug ', [], true)) %}{% do php.assign('result', php['query_select__rows']) %}{% if truthy(same(num_rows(php.result), 0)) %}{{ '<div class="alert alert-success m-3" style="align:center">No Drugs </div>' }}{% else %}{% do php.assign('n', 1) %}										<table id="examples" class="table table-striped table-bordered" style="width:100%">
											<thead>
												<tr>
													<th>Sl No</th>
													<th>Drugs</th>
													<th>Family Name</th>
													<th>Origin </th>
													<th>Actions</th>

												</tr>
											</thead>
											<tbody>
												{% for _ in forever() %}{% if not truthy(php.assign('row', fetch(php.result))) %}{% break %}{% endif %}
												<tr>
													<td>{{ post_inc(php, 'n') }}</td>
													<td>{{ php.row['drug_Name'] }}</td>
													<td>{{ php.row['family_Name'] }}</td>
													<td>{{ php.row['origin'] }}</td>
<td><a href="add_drug.php?id={{ php.row['id'] }}"><i class="fa fa-edit"  ></i></a>
<a onclick="return confirm('Are you sure?')" href="../back_end/backend_addGenereal_drugs.php?del_id_genDrugs={{ php.row['id'] }}" style="text-align: left;"><i class='fa fa-trash' style='color:red'></i></a> <br />

</td>
												
												</tr>

												{% endfor %}											</tbody>

										</table>
										{% endif %}
									</div>
								</div>




							</div>






						</div>
					</div>
				</div>
			</div>

		</div>
	</div>



	<!--	modal for add general form of drugs-->

	<div class="modal fade bs-example-modal-dialog" id="myModal" tabindex="-1" role="dialog" aria-labelledby="myLargeModalLabel" data-backdrop="static">
		<div class="modal-dialog modal-lg" role="document">
			<div class="modal-content">
				<!----->

				<div class="container-fluid">
					<div class="card">
						<div class="card-header" data-background-color="green">
							<a href="index.php" class="close"><i class="material-icons">cancel</i></a>
							<h4 class="title"><b>+</b>Add Drug</h4>

						</div>
						<div class="card-content">
							<form method="post" enctype="multipart/form-data" action="../back_end/backend_addGenereal_drugs.php">
								<!--------------------------Common NAME------------------------------------------------------------>
								<div class="well" style="background-color: #f9fcf9;">
									<div class="row">



										<label class="control-label">Drug Title</label>
										<input type="text" id="drug_title" autofocus name="drug_title" class="form-control" required>



									</div>

								</div>

								<div class="well" style="background-color: #f9fcf9;">
									<div class="row">
										<div class="col-md-6">
											<div><br>
												<label>Select Icon Image</label>
												<input type="file" id="icon_image" name="icon_image" accept="image/*" required>
											</div>
										</div>
										<div class="col-md-6">
											<div><br>
												<label>Image Tag</label>
												<input type="text" id="icon_image_tag" name="icon_image_tag" accept="image/*" class="form-control" required>
											</div>
										</div>

									</div>
								</div>
								<div class="well" style="background-color: #f9fcf9;">
									<div class="row">
										<div class="col-md-6">
											<div><br>
												<label>Origin</label>
											 

												<input type="text" id="drug_origin" name="drug_origin" class="form-control" list="origine">
												<datalist id="origine">
													{% do php.assign('qry2', query('SELECT DISTINCT origin FROM drug___single_drug ', [])) %}{% for _ in forever() %}{% if not truthy(php.assign('rw2', fetch(php.qry2))) %}{% break %}{% endif %}{% do php.assign('family', php.rw2['origin']) %}													<option value="{{ php.family }}"/>
													{% endfor %}												</datalist>
												
													 
											</div>
										</div>
										<div class="col-md-6">
											<div><br>
												<label>Family</label>
												 
												
												
													<input type="text" id="drug_family" name="drug_family" class="form-control" list="flist">
												<datalist id="flist">
													{% do php.assign('qry2', query('SELECT family_Name FROM drug___single_drug ', [])) %}{% for _ in forever() %}{% if not truthy(php.assign('rw2', fetch(php.qry2))) %}{% break %}{% endif %}{% do php.assign('family', php.rw2['family_Name']) %}													<option value="{{ php.family }}"/>
													{% endfor %}												</datalist>
											</div>
										</div>
										

									</div>
								</div>





								<br><br>
								<a href="index.php" class="btn btn-danger pull-left"><i class="material-icons">cancel</i>CANCEL</a>
								<button type="submit" name="btn_add_general" class="btn btn-success pull-right"><i class="material-icons">add</i>Next</button>
								<div class="clearfix"></div>
							</form>
						</div>
					</div>
				</div>
			</div>
		</div>
	</div>
	<!--modal for add general form of drugs end-->

	<!--link for datatable-->
	<script src="../../../vendor/datatables/jquery.dataTables.min.js"></script>
	<script src="../../../vendor/datatables/dataTables.bootstrap4.min.js"></script>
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
{% include resolve('../../../footer.php', 'Admin/Drugs/front_end') %}