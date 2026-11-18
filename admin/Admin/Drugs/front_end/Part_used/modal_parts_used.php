<!-- modals for add  parts used -->

<!-- php for selecting -->

<?php

$query_select_parts_used = $con->prepare("SELECT * FROM drug___part ");
$query_select_parts_used->execute();
$result_parts_used = $query_select_parts_used->get_result();

?>
<!-- php end -->

<div class="modal fade modal-drug" id="modalAdd_partsUsed">
	<div class="modal-dialog modal-lg">
		<div class="modal-content">

			<div class="container-fluid">
				<div class="row">
					<div class="col-md-12">
						<div class="card">
							<div class="card-header" data-background-color="green">
								<button type="button" class="close" data-dismiss="modal" aria-hidden="true">&times;</button>
								<h4 class="title"> <b> Add Parts Used  </b></h4>
							</div>
							<div class="card-content">
								<form method="post" enctype="multipart/form-data" action="../back_end/backend_parts_used.php">
								<div class="well" style="background-color: #f9fcf9;">
										<div class="row">
											<div class="col-md-12">
												<div class="form-group label-floating">
													<label class="control-label">Parts Used</label>

													<input type="text" id="parts_used" name="parts_used" class="form-control" list="parts_useds">
												<datalist id="parts_useds">
												<?php while($row_parts_used = $result_parts_used->fetch_assoc()) {  $name_of_partUsed=$row_parts_used['part']; ?>

													<option value="<?php echo $name_of_partUsed; ?>"/>
													<?php } ?>
												</datalist>

												</div>
											</div>
										</div>
										<div class="row">
											<div class="col-md-6">
												<div class="form-group label-floating">
													<label class="control-label">Name(Parts Used)</label>
													<input type="text" id="name_parts_used" name="name_parts_used" class="form-control">
												</div>
											</div>

											<div class="col-md-6">
												<div class="form-group label-floating">
													<label class="control-label">Property Of Parts Used</label>
													<input type="text" id="property_partsUsed" name="property_partsUsed" class="form-control">
												</div>
											</div>
										</div>
									</div>
								<!---------------------	section 	for notes ---------------------------->
								<?php include 'modal_without_form.php';  ?>

								<!---------------------	section 	for notes  end---------------------------->
											 
									
									
									<button type="submit" name="add_parts_used" class="btn btn-success pull-right"><i class="material-icons ">add</i> Add</button>
								
                                </form></div>
					
						</div>
					</div>
				</div>
			</div>
		</div>
	</div>
</div>





<!-- modal for editing part used  -->


 

<div class="modal fade modal-drug" id="modalEdit_part_used">
	<div class="modal-dialog modal-lg">
		<div class="modal-content">

			<div class="container-fluid">
				<div class="row">
					<div class="col-md-12">
						<div class="card">
							<div class="card-header" data-background-color="green">
								<button type="button" class="close" data-dismiss="modal" aria-hidden="true">&times;</button>
								<h4 class="title"> <b> Edit Parts Used </b></h4>
							</div>
							<div class="card-content">
								<form method="post" enctype="multipart/form-data" action="../back_end/backend_parts_used.php">

                <div id="modalEdit_part_used1">
									
											
                                    </div>
											 
									
									
									<button type="submit" name="edit_note_detailes_partUsed" class="btn btn-success pull-right"><i class="material-icons ">add</i> Update</button>
								
                                </form></div>
					
						</div>
					</div>
				</div>
			</div>
		</div>
	</div>
</div>












