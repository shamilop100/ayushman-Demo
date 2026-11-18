<!-------------------------------	MODALS -------------------->

<!--	Modal for general drugs-->



<!-- edit modal for common detales of general drugs---->

<div class="modal fade bs-example-modal-dialog" id="edit_moadl_common_detalies" tabindex="-1" role="dialog"
    aria-labelledby="myLargeModalLabel" data-backdrop="static">
    <div class="modal-dialog modal-lg" role="document">
        <div class="modal-content">
            <!----->

            <div class="container-fluid">
                <div class="card">
                    <div class="card-header" data-background-color="green">
                        <a href="add_Diseases.php?id=<?php echo $Diseases_id ?>" class="close"><i
                                class="material-icons">cancel</i></a>
                        <h4 class="title"><b>+</b>Edit Diseases</h4>

                    </div>
                    <div class="card-content">
                        <form method="post" enctype="multipart/form-data"
                            action="../back_end/backend_addGenereal_Diseases.php">
                            <!--------------------------Common NAME------------------------------------------------------------>



                            <?php
					//		selecting data from the table notes using prepaid statement
						
					$query_select_single_drug= $con->prepare("SELECT * FROM disease___general where id=? ");
					$query_select_single_drug->bind_param("i", $Diseases_id);
					$query_select_single_drug->execute();
							$result_single_drug = $query_select_single_drug->get_result();
									
								while($row_single_drug = $result_single_drug->fetch_assoc()) {
								?>

                            <div class="well" style="background-color: #f9fcf9;">
                                <div class="row">

                                    <input type="hidden" value="<?php echo $Diseases_id; ?>" name="single_Diseases_id">

                                    <label class="control-label">Diseases Title</label>
                                    <input type="text"   autofocus name="Diseases_title" class="form-control"
                                        value="<?php echo $row_single_drug['name']; ?>" required>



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

                                            <img src="<?php echo $row_single_drug['photo']; ?>" width="100"
                                                id='edit_icon_image'>
                                            <input type="hidden" value="<?php echo $row_single_drug['photo']; ?>"
                                                name="old_image_icon_name" id="old_image_icon_name">
                                            <input type="hidden" value="<?php echo $row_single_drug['photo']; ?>"
                                                name="new_image_icon_name" id="new_image_icon_name">
                                            <?php if($row_single_drug['photo']!=="../images/No_Image.png"){?>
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
                                                value="<?php echo $row_single_drug['photo_tag']; ?>" required>


                                        </div>
                                    </div>

                                </div>
                            </div>
                    


                            <?php } ?>


                            <br><br>
                            <a href="add_Diseases.php?id=<?php echo $Diseases_id ?>" class="btn btn-danger pull-left"><i
                                    class="material-icons">cancel</i>CANCEL</a>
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


<!-- edit modal for common detales of general drugs end---->








<!--function for add names-->
<?php
function generate_names_modal($modal_id,$modal_title,$language_id)
{
	return '<div class="modal fade modal-drug" id="'.$modal_id.'">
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
								<form method="post" enctype="multipart/form-data" action="../back_end/backend_addGenereal_Diseases.php">
									<div class="well" style="background-color: #f9fcf9;">
										<div class="row">
											<div class="col-md-12">
												<div><br>
													<label>Add '.$modal_title.'</label>
													<input type="text" name="Diseases_generals_name" class="form-control" required>
												</div>
											</div>

										</div>
										<input type="hidden" value="'.$language_id.'" name="languague_id">
									</div> <button type="submit" name="general_common_names" class="btn btn-success pull-right"><i class="material-icons ">add</i> Add</button>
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


<!--	drug general  add Modern names-->
<?php
echo generate_names_modal('modalAddModern_Names','Modern Names','0');
?>



<!--	drug general  add Ayurvedic  names-->
<?php

echo generate_names_modal('modalAddAyurvedic_Names','Ayurvedic  Names','1');
?>



<!--	drug general  add Unani   names-->
<?php

echo generate_names_modal('modalAddUnani_Names','Unani  Names','2');
?>

<!--	drug general  add Siddha   names-->
<?php

echo generate_names_modal('modalAddSiddha_Names','Siddha  Names','3');
?>




<!-- Modal for add catogory general -->
<div class="modal fade modal-drug" id="modal_forAdd_Category">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">

            <div class="container-fluid">
                <div class="row">
                    <div class="col-md-12">
                        <div class="card">
                            <div class="card-header" data-background-color="green">
                                <button type="button" class="close" data-dismiss="modal"
                                    aria-hidden="true">&times;</button>
                                <h4 class="title"> <b> Add Category</b></h4>
                            </div>
                            <div class="card-content">
                                <form method="post" enctype="multipart/form-data"
                                    action="../back_end/backend_addGenereal_Diseases.php">
                                    <div class="well" style="background-color: #f9fcf9;">
                                        <div class="row">
                                            <div class="col-md-12">
                                                <div><br>
                                                    <label>Add Category</label>
                                                    <input type="text" name="Diseases_category" class="form-control"
                                                        required>
                                                </div>
                                            </div>

                                        </div>

                                    </div> <button type="submit" name="general_category"
                                        class="btn btn-success pull-right"><i class="material-icons ">add</i>
                                        Add</button>
                                </form>
                            </div>

                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>







<!-- Modal for add Body Parts Effected general -->
<div class="modal fade modal-drug" id="modal_forAdd_BODY_PART">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">

            <div class="container-fluid">
                <div class="row">
                    <div class="col-md-12">
                        <div class="card">
                            <div class="card-header" data-background-color="green">
                                <button type="button" class="close" data-dismiss="modal"
                                    aria-hidden="true">&times;</button>
                                <h4 class="title"> <b> Add Body Parts Effected</b></h4>
                            </div>
                            <div class="card-content">
                                <form method="post" enctype="multipart/form-data"
                                    action="../back_end/backend_addGenereal_Diseases.php">
                                    <div class="well" style="background-color: #f9fcf9;">
                                        <div class="row">
                                            <div class="col-md-12">
                                                <div><br>
                                                    <label>Add Body Parts Effected</label>
                                                    <input type="text" name="Diseases_body_part" class="form-control"
                                                        required>
                                                </div>
                                            </div>
                                            <div class="col-md-12">
                                                <div><br>
                                                    <label>Area</label>
                                                    <input type="text" name="Diseases_body_part_area"
                                                        class="form-control">
                                                </div>
                                            </div>

                                        </div>

                                    </div> <button type="submit" name="general_body_part"
                                        class="btn btn-success pull-right"><i class="material-icons ">add</i>
                                        Add</button>
                                </form>
                            </div>

                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>







<!-- Modal for add ICD Code general -->
<div class="modal fade modal-drug" id="modal_forAdd_icd_code">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">

            <div class="container-fluid">
                <div class="row">
                    <div class="col-md-12">
                        <div class="card">
                            <div class="card-header" data-background-color="green">
                                <button type="button" class="close" data-dismiss="modal"
                                    aria-hidden="true">&times;</button>
                                <h4 class="title"> <b> Add Code Category</b></h4>
                            </div>
                            <div class="card-content">
                                <form method="post" enctype="multipart/form-data"
                                    action="../back_end/backend_addGenereal_Diseases.php">
                                    <div class="well" style="background-color: #f9fcf9;">
                                        <div class="row">
                                            <div class="col-md-12">
                                                <div><br>
                                                    <label>Add Code Category</label>
                                                    <input type="text" name="Diseases_icd_code" class="form-control"
                                                        required>
                                                </div>
                                            </div>
                                        </div>
                                        <div class="row">
                                            <div class="col-md-12">
                                                <div><br>
                                                    <label>Diseases</label>
                                                    <input type="text" name="Diseases_Diseases" class="form-control">
                                                </div>
                                            </div>
                                        </div>
                                        <div class="row">
                                            <div class="col-md-12">
                                                <div><br>
                                                    <label>  Code No</label>
                                                    <input type="text" name="Diseases_icd_code_no" class="form-control">
                                                </div>
                                            </div>
                                        </div>

                                    </div>

                            </div> <button type="submit" name="general_body_icd" class="btn btn-success pull-right"><i
                                    class="material-icons ">add</i>
                                Add</button>
                            </form>
                        </div>

                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
</div>





<!-------------------------------	MODALS  end-------------------->