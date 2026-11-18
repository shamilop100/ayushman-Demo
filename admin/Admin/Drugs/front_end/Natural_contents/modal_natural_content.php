<!-- php section for seletng -->


<!-- modal for adding strength in to drug___single_drug -->

<div class="modal fade modal-drug" id="modalAdd_strength_ntContent">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">

            <div class="container-fluid">
                <div class="row">
                    <div class="col-md-12">
                        <div class="card">
                            <div class="card-header" data-background-color="green">
                                <button type="button" class="close" data-dismiss="modal"
                                    aria-hidden="true">&times;</button>
                                <h4 class="title"> <b> Add Strength </b></h4>
                            </div>
                            <div class="card-content">
                                <form method="post" enctype="multipart/form-data"
                                    action="../back_end/backend_natural_content.php">
                                    <div class="well" style="background-color: #f9fcf9;">
                                        <div class="row">
                                            <div class="col-md-12">
                                                <div><br>
                                                    <label>Add Strength </label>
                                                    <input type="text" name="natural_content_strength"
                                                        class="form-control" required>
                                                </div>
                                            </div>

                                        </div>
                                        <input type="hidden" value="'.$language_id.'" name="languague_id">
                                    </div> <button type="submit" name="btn_natural_content_strength"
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







<!-- modal for adding natural content detailes  -->



<div class="modal fade modal-drug" id="modalAdd_natural_content">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">

            <div class="container-fluid">
                <div class="row">
                    <div class="col-md-12">
                        <div class="card">
                            <div class="card-header" data-background-color="green">
                                <button type="button" class="close" data-dismiss="modal"
                                    aria-hidden="true">&times;</button>
                                <h4 class="title"> <b> Add Natural Contents </b></h4>
                            </div>
                            <div class="card-content">
                                <form method="post" enctype="multipart/form-data"
                                    action="../back_end/backend_natural_content.php">
                                    <div class="well" style="background-color: #f9fcf9;">
                                        <div class="row">
                                            <div class="col-md-12">
                                                <div><br>
                                                    <label>Type </label>
                                                    <select class="form-control" name="type_naturalContent">
                                                        <option>Select Type</option>
                                                        <option value="<?PHP ECHO MAJOR_NUTRIENTS?>">Major Nutrients / Chemicals</option>
                                                        <option value="<?PHP ECHO MAJOR_PHYTO_CHEMICAL?>">Major Phyto Chemical</option>
                                                    </select>
                                                </div>
                                            </div>

                                        </div>
                                    </div>

                                    <div class="well" style="background-color: #f9fcf9;">
                                        <div class="row">
                                            <div class="col-md-12">
                                                <div><br>
                                                    <label>Category</label>




                                                    <input type="text" id="category_naturalContent"
                                                        name="category_naturalContent" class="form-control"
                                                        list="category_nc">
                                                    <datalist id="category_nc">
                                                        <?php
													$qry2_nc_category=mysqli_query($con, "SELECT DISTINCT category	 FROM drug___natural_content ");
													while($rw2_nc_category=mysqli_fetch_array($qry2_nc_category))
													{
														$category=$rw2_nc_category['category'];
													?>
                                                        <option value="<?php echo $category; ?>" />
                                                        <?php } ?>
                                                    </datalist>
                                                </div>
                                            </div>

                                        </div>
                                    </div>
                                    <div class="well" style="background-color: #f9fcf9;">
                                        <div class="row">
                                            <div class="col-md-12">
                                                <div><br>
                                                    <label>Sub Category</label>




                                                    <input type="text" id="sub_category_naturalContent"
                                                        name="sub_category_naturalContent" class="form-control"
                                                        list="sub_category_nc">
                                                    <datalist id="sub_category_nc">
                                                        <?php
													$qry2_nc_sub__category=mysqli_query($con, "SELECT DISTINCT sub_category	 FROM drug___natural_content ");
													while($rw2_ncsub__category=mysqli_fetch_array($qry2_nc_sub__category))
													{
														$sub_category=$rw2_ncsub__category['sub_category'];
													?>
                                                        <option value="<?php echo $sub_category; ?>" />
                                                        <?php } ?>
                                                    </datalist>
                                                </div>
                                            </div>

                                        </div>
                                    </div>
                                    <div class="well" style="background-color: #f9fcf9;">
                                        <div class="row">
                                            <div class="col-md-12">
                                                <div><br>
                                                    <label>Nutrient / Phytochemical </label>




                                                    <input type="text" id="PhytoChemical_naturalContent"
                                                        name="PhytoChemical_naturalContent" class="form-control">

                                                </div>
                                            </div>

                                        </div>
                                    </div>
                                    <div class="well" style="background-color: #f9fcf9;">
                                        <div class="row">
                                            <div class="col-md-12">
                                                <div><br>
                                                    <label>Range of Value</label>




                                                    <input type="text" id="range_of_naturalContent"
                                                        name="range_of_naturalContent" class="form-control">

                                                </div>
                                            </div>

                                        </div>
                                    </div>
                                    <div class="well" style="background-color: #f9fcf9;">
                                        <div class="row">
                                            <div class="col-md-12">
                                                <div><br>
                                                    <label>Pats Used</label>




                                                    <input type="text" id="parts_used_naturalContent"
                                                        name="parts_used_naturalContent" class="form-control">

                                                </div>
                                            </div>

                                        </div>
                                    </div>
                                    <!---------------------	section 	for notes ---------------------------->
                                    <?php include 'modal_without_form.php';  ?>

                                    <!---------------------	section 	for notes  end---------------------------->
                            </div>


                            <button type="submit" name="btn_natural_content_detailes"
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






<!-- modal for editing natural contents detailes -->








<div class="modal fade modal-drug" id="modalEdit_natural_contentDetailes">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">

            <div class="container-fluid">
                <div class="row">
                    <div class="col-md-12">
                        <div class="card">
                            <div class="card-header" data-background-color="green">
                                <button type="button" class="close" data-dismiss="modal"
                                    aria-hidden="true">&times;</button>
                                <h4 class="title"> <b> Edit Natural Contents </b></h4>
                            </div>
                            <div class="card-content">
                                <form method="post" enctype="multipart/form-data"
                                    action="../back_end/backend_natural_content.php">

                                    <div id="modalEdit_natural_contentDetailes1">


                                    </div>



                                    <button type="submit" name="edit_note_detailes_natural_content"
                                        class="btn btn-success pull-right"><i class="material-icons ">add</i>
                                        Update</button>

                                </form>
                            </div>

                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>