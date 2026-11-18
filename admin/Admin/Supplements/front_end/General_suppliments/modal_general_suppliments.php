<!-- edit modal for common detales of general suppliment---->

<div class="modal fade bs-example-modal-dialog" id="edit_moadl_common_detalies" tabindex="-1" role="dialog"
    aria-labelledby="myLargeModalLabel" data-backdrop="static">
    <div class="modal-dialog modal-lg" role="document">
        <div class="modal-content">
            <!----->

            <div class="container-fluid">
                <div class="card">
                    <div class="card-header" data-background-color="green">
                        <a href="add_suppliments.php?id=<?php echo $suppliments_id ?>" class="close"><i
                                class="material-icons">cancel</i></a>
                        <h4 class="title"><b>+</b>Edit Supplements</h4>

                    </div>
                    <div class="card-content">
                        <form method="post" enctype="multipart/form-data"
                            action="../back_end/backend_addGenereal_suppliments.php">
                            <!--------------------------Common NAME------------------------------------------------------------>



                            <?php
					//		selecting data from the table notes using prepaid statement
						
					$query_select_spll= $con->prepare("SELECT * FROM suppliments___general where id=? ");
					$query_select_spll->bind_param("i", $suppliments_id);
					$query_select_spll->execute();
							$result_suppl = $query_select_spll->get_result();
									
								while($row_supplimmt= $result_suppl->fetch_assoc()) {
								?>
								<input type="hidden" name="suppliments_id"  value="<?php echo $row_supplimmt['id']; ?>" >
                            <div class="well" style="background-color: #f9fcf9;">
                                <div class="row">



                                    <label class="control-label">Supplements Title</label>
                                    <input type="text" autofocus name="Supplements_title" class="form-control"
                                        value="<?php echo $row_supplimmt['name']; ?>" required>



                                </div>

                            </div>
							<div class="well" style="background-color: #f9fcf9;">
                                    <div class="row">
                                        <div class="col-md-6">
                                            <div><br>
                                                <label>Category</label>
                                                <input type="text" name="Supplements_category" class="form-control"
												value="<?php echo $row_supplimmt['category']; ?>" required>

                                            </div>
                                        </div>
                                        <div class="col-md-6">
                                            <div><br>
                                                <label>Sub Category</label>
                                                <input type="text" name="Supplements_Subcategory" class="form-control"
												value="<?php echo $row_supplimmt['sub_category']; ?>"  >
                                            </div>
                                        </div>

                                    </div>
                                </div>
								<div class="well" style="background-color: #f9fcf9;">
                                    <div class="row">
                                        <div class="col-md-12">
                                            <div><br>
                                                <label>Molecular Mass</label>
                                                <input type="text" name="Supplements_mo_mass" class="form-control"
												value="<?php echo $row_supplimmt['molecular_mass']; ?>"  >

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

                                            <img src="<?php echo $row_supplimmt['image']; ?>" width="100"
                                                id='edit_icon_image'>
                                            <input type="hidden" value="<?php echo $row_supplimmt['image']; ?>"
                                                name="old_image_icon_name" id="old_image_icon_name">
                                            <input type="hidden" value="<?php echo $row_supplimmt['image']; ?>"
                                                name="new_image_icon_name" id="new_image_icon_name">
                                            <?php if($row_supplimmt['image']!=="../images/No_Image.png"){?>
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
                            <a href="add_suppliments.php?id=<?php echo $suppliments_id ?>"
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


<!-- edit modal for common detales of general supplment end---->







<!--function for add names-->
<?php
function generate_names_modal($modal_id,$modal_title,$language_id)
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
								<form method="post" enctype="multipart/form-data" action="../back_end/backend_addGenereal_suppliments.php">
									<div class="well" style="background-color: #f9fcf9;">
										<div class="row">
											<div class="col-md-12">
												<div><br>
													<label>Add '.$modal_title.'</label>
                            
                                                    <textarea cols="40" rows="5"   name="suppl_generals_name" class="form-control textarea_suppliments_tinymce"  ></textarea>

												</div>
											</div>

										</div>
										<input type="hidden" value="'.$language_id.'" name="languague_id">
									</div> <button type="submit" name="general_suppl_names" class="btn btn-success pull-right"><i class="material-icons ">add</i> Add</button>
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



<!--	 general  add Chemical Names-->
<?php
echo generate_names_modal('modalAddChemical_Names','Chemical Names','0');
?>
<!--	  Chemical names end-->


<!--	 general  add Molecular Names/ Molecular Formula-->
<?php
echo generate_names_modal('modalAddmolecular_name','Molecular Names/ Molecular Formula','1');
?>
<!--	  Molecular Names/ Molecular Formula end-->



<!--	 general  add Generic Names-->
<?php
echo generate_names_modal('modalAddgeneric_Names','Generic Names','2');
?>
<!--	  Generic Names end-->