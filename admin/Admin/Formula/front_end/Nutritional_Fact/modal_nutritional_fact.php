<!-- modal for adding sources -->


<?php

// selecting datalist data for___nurtitional_fact
// company
$query_select_category= $con->prepare("SELECT DISTINCT category FROM for___nurtitional_fact ");
$query_select_category->execute();
$result_category= $query_select_category->get_result();

// dosage_form_under
$query_select_sub_category= $con->prepare("SELECT DISTINCT sub_category FROM for___nurtitional_fact ");
$query_select_sub_category->execute();
$result_sub_category= $query_select_sub_category->get_result();


// doasge_form_name
$query_select_phytochemical= $con->prepare("SELECT 	DISTINCT phytochemical FROM for___nurtitional_fact ");
$query_select_phytochemical->execute();
$result_phytochemical= $query_select_phytochemical->get_result();


 
?>


<div class="modal fade modal-drug" id="modalAdd_nutritional_fact">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">

            <div class="container-fluid">
                <div class="row">
                    <div class="col-md-12">
                        <div class="card">
                            <div class="card-header" data-background-color="green">
                                <button type="button" class="close" data-dismiss="modal"
                                    aria-hidden="true">&times;</button>
                                <h4 class="title"> <b> Add Nutritional Fact </b></h4>
                            </div>
                            <div class="card-content">
                                <form method="post" enctype="multipart/form-data"
                                    action="../back_end/backend_nutrision.php">

                                    <div class="well" style="background-color: #f9fcf9;">
                                        <div class="row">
                                            <div class="col-md-12">
                                                <div class="form-group label-floating">
                                                    <label class="control-label">Type</label>

                                                    <select class="form-control" name="type_nutrision">
                                                        <option>Select Type</option>
                                                        <option value="<?php echo MAJOR_NUTRIENTS ?>">Major Nutrients</option>
                                                        <option value="<?php echo MAJOR_PHYTO_CHEMICAL ?>">
                                                        Major Phyto Chemical</option>
                                                    </select>

                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="well" style="background-color: #f9fcf9;">
                                        <div class="row">
                                            <div class="col-md-6">
                                                <div class="form-group label-floating">
                                                    <label class="control-label">Category</label>

                                                    <input type="text"  
                                                        name="category_nutrision" class="form-control"
                                                        list="diseases_mu">
                                                    <datalist id="diseases_mu">
                                                        <?php
												
													while($row_category=mysqli_fetch_array($result_category))
													{
														$category=$row_category['category'];
													 ?>

                                                        <option value="<?php echo $category; ?>" />
                                                        <?php } ?>
                                                    </datalist>

                                                </div>
                                            </div>
                                            <div class="col-md-6">
                                                <div class="form-group label-floating">
                                                    <label class="control-label">Sub category</label>

                                                    <input type="text"  
                                                        name="sub_category_nutrision" class="form-control"
                                                        list="diseases_mu">
                                                    <datalist id="diseases_mu">
                                                        <?php
												
													while($row_ub_category=mysqli_fetch_array($result_sub_category))
													{
														$sub_category=$row_ub_category['sub_category'];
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
                                            <div class="col-md-6">
                                                <div class="form-group label-floating">
                                                    <label class="control-label">Nutrient / phytochemical   </label>

                                                    <input type="text"  
                                                        name="phytochem__nutrision" class="form-control"
                                                        list="diseases_mu">
                                                    <datalist id="diseases_mu">
                                                        <?php
												
													while($row_phyto=mysqli_fetch_array($result_phytochemical))
													{
														$phytochemical=$row_phyto['phytochemical'];
													 ?>

                                                        <option value="<?php echo $phytochemical; ?>" />
                                                        <?php } ?>
                                                    </datalist>

                                                </div>
                                            </div>
                                            <div class="col-md-6">
                                                <div class="form-group label-floating">
                                                    <label class="control-label">Range/Value</label>

                                                    <input type="text" class="form-control"
                                                        name="range_nutrision"></inpu>
                                                </div>
                                            </div>
                                        </div>
                                    </div>

                                    <!---------------------	section 	for notes ---------------------------->
                                    <?php include 'modal_without_form.php';  ?>

                                    <!---------------------	section 	for notes  end---------------------------->


                                    <button type="submit" name="add_nutrisional"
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










<!-- modal for editing sources detailes -->








<div class="modal fade modal-drug" id="modalEdit_nutrisional">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">

            <div class="container-fluid">
                <div class="row">
                    <div class="col-md-12">
                        <div class="card">
                            <div class="card-header" data-background-color="green">
                                <button type="button" class="close" data-dismiss="modal"
                                    aria-hidden="true">&times;</button>
                                <h4 class="title"> <b> Edit Dosage Forms</b></h4>
                            </div>
                            <div class="card-content">
                                <form method="post" enctype="multipart/form-data"
                                    action="../back_end/backend_nutrision.php">

                                    <div id="modalEdit_nutrisional1">


                                    </div>



                                    <button type="submit" name="edit_nutrision" class="btn btn-success pull-right"><i
                                            class="material-icons ">add</i>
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