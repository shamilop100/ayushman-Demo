<!-- edit modal for common detales of general suppliment---->

<div class="modal fade bs-example-modal-dialog" id="edit_moadl_common_detalies" tabindex="-1" role="dialog"
    aria-labelledby="myLargeModalLabel" data-backdrop="static">
    <div class="modal-dialog modal-lg" role="document">
        <div class="modal-content">
            <!----->

            <div class="container-fluid">
                <div class="card">
                    <div class="card-header" data-background-color="green">
                        <a href="add_formulas.php?id=<?php echo $formula_id ?>" class="close"><i
                                class="material-icons">cancel</i></a>
                        <h4 class="title"><b>+</b>Edit Formulas</h4>

                    </div>
                    <div class="card-content">
                        <form method="post" enctype="multipart/form-data"
                            action="../back_end/backend_general_formula.php">
                            <!--------------------------Common NAME------------------------------------------------------------>



                            <?php
					//		selecting data from the table notes using prepaid statement
						
					$query_select_spll= $con->prepare("SELECT * FROM for___general where id=? ");
					$query_select_spll->bind_param("i", $formula_id);
					$query_select_spll->execute();
							$result_suppl = $query_select_spll->get_result();
									
								while($row_formula= $result_suppl->fetch_assoc()) {
								?>
                            <input type="hidden" name="formula_id" value="<?php echo $row_formula['id']; ?>">
                            <div class="well" style="background-color: #f9fcf9;">
                                <div class="row">

                                    <div class="col-md-6">

                                        <label class="control-label">Formula Title</label>
                                        <input type="text" autofocus name="form_name" class="form-control"
                                            value="<?php echo $row_formula['name']; ?>" required>
                                    </div>
                                    <div class="col-md-6">

                                        <label>Category</label>
                                        <input type="text" name="form_Category" class="form-control"
                                            value="<?php echo $row_formula['category']; ?>" required>


                                    </div>

                                </div>

                            </div>
                            <div class="well" style="background-color: #f9fcf9;">
                                <div class="row">
                                    <div class="col-md-6">
                                        <div><br>
                                            <label>Sub Category</label>
                                            <input type="text" name="form_sub_Category" class="form-control"
                                                value="<?php echo $row_formula['sub_category']; ?>" required>
                                        </div>
                                    </div>
                                    <div class="col-md-6">
                                        <div><br>
                                            <label>Division</label>
                                            <input type="text" name="form_Division" class="form-control"
                                                value="<?php echo $row_formula['division']; ?>" required>
                                        </div>
                                    </div>

                                </div>
                            </div>
                            <div class="well" style="background-color: #f9fcf9;">
                                <div class="row">
                                    <div class="col-md-6">
                                        <br>
                                        <label>Dosage Form System Of Medicine</label>
                                        <input type="text" name="form_Dosage" class="form-control"
                                            value="<?php echo $row_formula['dosage_form']; ?>" required>

                                    </div>




                                    <div class="col-md-6">
                                        <br>
                                        <label>Dosage Form Under</label>
                                        <input type="text" name="form_Dosage_under" class="form-control"
                                            value="<?php echo $row_formula['dosage_form_under']; ?>" required>


                                    </div>


                                </div>
                            </div>

                            <div class="well" style="background-color: #f9fcf9;">
                                <div class="row">

                                    <div class="col-md-6">

                                        <label class="control-label">Strength Of Contents</label>
                                        <input type="text" autofocus name="form_strength_contents" class="form-control"
                                            value="<?php echo $row_formula['strength_of_content']; ?>">

                                    </div>
                                    <div class="col-md-6">
                                        <label class="control-label">Strength Of Nutrision</label>
                                        <input type="text" autofocus name="form_strength_nutrision" class="form-control"
                                            value="<?php echo $row_formula['strength_nutrision']; ?>">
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

                                            <img src="<?php echo $row_formula['image']; ?>" width="100"
                                                id='edit_icon_image'>
                                            <input type="hidden" value="<?php echo $row_formula['image']; ?>"
                                                name="old_image_icon_name" id="old_image_icon_name">
                                            <input type="hidden" value="<?php echo $row_formula['image']; ?>"
                                                name="new_image_icon_name" id="new_image_icon_name">
                                            <?php if($row_formula['image']!=="../images/No_Image.png"){?>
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
                                                value="<?php echo $row_formula['image_tag']; ?>" required>


                                        </div>
                                    </div>

                                </div>
                            </div>



                            <?php } ?>


                            <br><br>
                            <a href="add_formulas.php?id=<?php echo $formula_id ?>" class="btn btn-danger pull-left"><i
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


<!-- edit modal for common detales of general supplment end---->







<!--function for add names-->
<?php
function generate_names_modal($modal_id,$modal_title)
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
								<form method="post" enctype="multipart/form-data" action="../back_end/backend_general_formula.php">
									<div class="well" style="background-color: #f9fcf9;">
										<div class="row">
											<div class="col-md-12">
												<div><br>
													<label>Add '.$modal_title.'</label>
                            
                                                    <input type="text"  name="suppl_generals_name" class="form-control "  ></input>

												</div>
											</div>

										</div>
									 
									</div> <button type="submit" name="other_names" class="btn btn-success pull-right"><i class="material-icons ">add</i> Add</button>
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
echo generate_names_modal('modalAddother_Names','Other Names','0');
?>
<!--	  Chemical names end-->