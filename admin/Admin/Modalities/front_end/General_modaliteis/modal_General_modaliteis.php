<!-- edit modal for common detales of general suppliment---->

<div class="modal fade bs-example-modal-dialog" id="edit_moadl_common_detalies" tabindex="-1" role="dialog"
    aria-labelledby="myLargeModalLabel" data-backdrop="static">
    <div class="modal-dialog modal-lg" role="document">
        <div class="modal-content">
            <!----->

            <div class="container-fluid">
                <div class="card">
                    <div class="card-header" data-background-color="green">
                        <a href="add_modalities.php?id=<?php echo $modality_id ?>" class="close"><i
                                class="material-icons">cancel</i></a>
                        <h4 class="title"><b>+</b>Edit Modalities</h4>

                    </div>
                    <div class="card-content">
                        <form method="post" enctype="multipart/form-data"
                            action="../back_end/backend_general_modalities.php">
                            <!--------------------------Common NAME------------------------------------------------------------>



                            <?php
					//		selecting data from the table notes using prepaid statement
						
					$query_select_spll= $con->prepare("SELECT * FROM modal___general where id=? ");
					$query_select_spll->bind_param("i", $modality_id);
					$query_select_spll->execute();
							$result_suppl = $query_select_spll->get_result();
									
								while($row_supplimmt= $result_suppl->fetch_assoc()) {
								?>
								<input type="hidden" name="modality_id"  value="<?php echo $row_supplimmt['id']; ?>" >
                            <div class="well" style="background-color: #f9fcf9;">
                                <div class="row">



                                    <label class="control-label">Modalities Title</label>
                                    <input type="text" autofocus name="modal_name" class="form-control"
                                        value="<?php echo $row_supplimmt['name']; ?>" required>



                                </div>

                            </div>
							<div class="well" style="background-color: #f9fcf9;">
                                    <div class="row">
                                        <div class="col-md-12">
                                            <div><br>
                                                <label>ROA / Modality Under</label>
                                                <input type="text" name="modality_roa" class="form-control"
												value="<?php echo $row_supplimmt['roa']; ?>" required>

                                            </div>
                                        </div>
                                        

                                    </div>
                                </div>
						 


                            <div class="well" style="background-color: #f9fcf9;">
                                <div class="row">
                                    <div class="col-md-6">
                                        <div><br>
                                            <label>Select Icon Image</label>
                                            <input type="file" id="icon_image_file_general" name="icon_image"
                                                accept="image/*"
                                                onchange="readURL(this,'edit_icon_image','delete_icon_image_general','undo_icon_image_general');"
                                                requred>

                                            <img src="<?php echo $row_supplimmt['icon_image']; ?>" width="100"
                                                id='edit_icon_image'>
                                            <input type="hidden" value="<?php echo $row_supplimmt['icon_image']; ?>"
                                                name="old_image_icon_name" id="old_image_icon_name">
                                            <input type="hidden" value="<?php echo $row_supplimmt['icon_image']; ?>"
                                                name="new_image_icon_name" id="new_image_icon_name">
                                            <?php if($row_supplimmt['icon_image']!=="../images/No_Image.png"){?>
                                            <a onclick="delete_image('edit_icon_image','new_image_icon_name','delete_icon_image_general');"
                                                id="delete_icon_image_general"><i class='fa fa-trash'
                                                    style='color:red'></i></a>
                                            <a onclick="reset_image_fnc('old_image_icon_name','edit_icon_image','undo_icon_image_general','delete_icon_image_general','icon_image_file_general');"
                                                style="display:none;" id="undo_icon_image_general"><i class='fa fa-undo'
                                                    style='color:black'></i></a>

                                            <?php } ?>

                                        </div>
                                    </div>
                                    <div class="col-md-6">
                                        <div><br>
                                            <label>Image Tag</label>
                                            <input type="text" id="icon_image_tag" name="icon_image_tag"
                                                accept="image/*" class="form-control"
                                                value="<?php echo $row_supplimmt['image_tag']; ?>" required>


                                        </div>
                                    </div>

                                </div>
                            </div>



                            <?php } ?>


                            <br><br>
                            <a href="add_modalities.php?id=<?php echo $modality_id ?>"
                                class="btn btn-danger pull-left"><i class="material-icons">cancel</i>CANCEL</a>
                            <button type="submit" name="btn_edit_general"
                                class="btn btn-success pull-right">Update</button>
                            <div class="clearfix"></div>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>




<!-- modal for adding system of medicine -->


<div class="modal fade  " id="moal_add_system_medicine">
	<div class="modal-dialog modal-lg">
		<div class="modal-content">

			<div class="container-fluid">
				<div class="row">
					<div class="col-md-12">
						<div class="card">
							<div class="card-header" data-background-color="green">
								<button type="button" class="close" data-dismiss="modal" aria-hidden="true">&times;</button>
								<h4 class="title"> <b> Add  System of Medicine</b></h4>
							</div>
							<div class="card-content">
								<form method="post" enctype="multipart/form-data" action="../back_end/backend_general_modalities.php">
									<div class="well" style="background-color: #f9fcf9;">
										<div class="row">
											<div class="col-md-12">
												<div><br>
													<label>Add System of Medicine</label>
                            
                                                    <input cols="40" rows="5"   name="modal_system_medicine" class="form-control  "  >

												</div>
											</div>

										</div>
									 
									</div> <button type="submit" name="add_system_medicine" class="btn btn-success pull-right"><i class="material-icons ">add</i> Add</button>
								</form>
							</div>

						</div>
					</div>
				</div>
			</div>
		</div>
	</div>
</div>







<!-- modal for adding Body Part Effected -->


<div class="modal fade  " id="moal_add_body_part">
	<div class="modal-dialog modal-lg">
		<div class="modal-content">

			<div class="container-fluid">
				<div class="row">
					<div class="col-md-12">
						<div class="card">
							<div class="card-header" data-background-color="green">
								<button type="button" class="close" data-dismiss="modal" aria-hidden="true">&times;</button>
								<h4 class="title"> <b> Add  System Effected/Body Part Effected</b></h4>
							</div>
							<div class="card-content">
								<form method="post" enctype="multipart/form-data" action="../back_end/backend_general_modalities.php">
									<div class="well" style="background-color: #f9fcf9;">
										<div class="row">
											<div class="col-md-12">
												<div><br>
													<label>Add System Effected/Body Part Effected</label>
                            
                                                    <input cols="40" rows="5"   name="modal_part_effected" class="form-control  "  >

												</div>
											</div>

										</div>
									 
									</div> 
                                    
                                    <div class="well" style="background-color: #f9fcf9;">
										<div class="row">
											<div class="col-md-12">
												<div><br>
													<label>Area</label>
                            
                                                    <input cols="40" rows="5"   name="modal_area" class="form-control  "  >

												</div>
											</div>

										</div>
									 
									</div>
                                    <button type="submit" name="add_part_effected" class="btn btn-success pull-right"><i class="material-icons ">add</i> Add</button>
								</form>
							</div>

						</div>
					</div>
				</div>
			</div>
		</div>
	</div>
</div>


 







<!--function for add names-->
<?php
function generate_names_modal($modal_id,$modal_title,$name_id)
{
	return '<div class="modal fade  " id="'.$modal_id.'">
	<div class="modal-dialog modal-lg">
		<div class="modal-content">

			<div class="container-fluid">
				<div class="row">
					<div class="col-md-12">
						<div class="card">
							<div class="card-header" data-background-color="green">
								<button type="button" class="close" data-dismiss="modal" aria-hidden="true">&times;</button>
								<h4 class="title"> <b> Add '.$modal_title.'</b></h4>
							</div>
							<div class="card-content">
								<form method="post" enctype="multipart/form-data" action="../back_end/backend_general_modalities.php">
									<div class="well" style="background-color: #f9fcf9;">
										<div class="row">
											<div class="col-md-12">
												<div><br>
													<label>Add '.$modal_title.'</label>
                            
                                                    <input cols="40" rows="5"   name="modal_generals_name" class="form-control  "  > 

												</div>
											</div>

										</div>
										<input type="hidden" value="'.$name_id.'" name="name_id">
									</div> <button type="submit" name="general_modern_names" class="btn btn-success pull-right"><i class="material-icons ">add</i> Add</button>
								</form>
							</div>

						</div>
					</div>
				</div>
			</div>
		</div>
	</div>
</div>';
}
 
?>
<!--function for add names end-->



<!--	 general  add Modern Names-->
<?php
echo generate_names_modal('moal_modernName','Modern  Names','0');
?>
 


<!--	 general  add Ayurvedi name-->
<?php
echo generate_names_modal('moal_ayurvedicName','Ayurvedic Names ','1');
?>




<!--	 general  add Unani Names-->
<?php
echo generate_names_modal('moal_unaniName','Unani Names','2');
?>
 


 <!-- homeo name -->

 <?php
echo generate_names_modal('moal_homeoName','Homeo Names','3');
?>
 

 <!-- siddha name -->

 <?php
echo generate_names_modal('moal_siddhaName','Siddha Names','4');
?>
 
 