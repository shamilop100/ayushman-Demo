<!-- modal for adding doasge -->



<div class="modal fade modal-drug" id="modalAdd_dosage_form">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">

            <div class="container-fluid">
                <div class="row">
                    <div class="col-md-12">
                        <div class="card">
                            <div class="card-header" data-background-color="green">
                                <button type="button" class="close" data-dismiss="modal"
                                    aria-hidden="true">&times;</button>
                                <h4 class="title"> <b> Add dosage Forms </b></h4>
                            </div>
                            <div class="card-content">
                                <form method="post" enctype="multipart/form-data"
                                    action="../back_end/backend_dosage_form.php">



                                    <div class="well" style="background-color: #f9fcf9;">
                                        <div class="row">
                                            <div class="col-md-12">
                                                <div><br>
                                                    <label>Brand Name</label>




                                                    <input type="text" name="dosage_brand_name" class="form-control"
                                                        list="dosage_brand_name">
                                                    <datalist id="dosage_brand_name">
                                                        <?php
													$qry2_name=mysqli_query($con, "SELECT DISTINCT brand_name	 FROM suppliments___dosage_forms_single ");
													while($rw2_name=mysqli_fetch_array($qry2_name))
													{
														$name=$rw2_name['brand_name'];
													?>
                                                        <option value="<?php echo $name; ?>" />
                                                        <?php } ?>
                                                    </datalist>
                                                </div>
                                            </div>

                                        </div>
                                    </div>








                                    <div class="well" style="background-color: #f9fcf9;">
                                        <div class="row">
                                            <div class="col-md-6">
                                                <div><br>
                                                    <label>Content Specifications</label>




                                                    <input type="text" name="dosage_content_sp" class="form-control">

                                                </div>
                                            </div>



                                            <div class="col-md-6">
                                                <div><br>
                                                    <label>Company</label>



                                                    <input type="text" name="dosage_company" class="form-control"
                                                        list="dosage_company">
                                                    <datalist id="dosage_company">
                                                        <?php
													$qry2_company=mysqli_query($con, "SELECT DISTINCT company	 FROM suppliments___dosage_forms_single ");
													while($rw2_company=mysqli_fetch_array($qry2_company))
													{
														$company=$rw2_company['company'];
													?>
                                                        <option value="<?php echo $company; ?>" />
                                                        <?php } ?>
                                                    </datalist>


                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="well" style="background-color: #f9fcf9;">
                                        <div class="row">
                                            <div class="col-md-6">
                                                <div><br>
                                                    <label>Dosage Form</label>


                                                    <input type="text" name="dosage_form" class="form-control"
                                                        list="dosage_form">
                                                    <datalist id="dosage_form">
                                                        <?php
													$qry2_dosage_form=mysqli_query($con, "SELECT DISTINCT dosage_form	 FROM suppliments___dosage_forms_single ");
													while($rw2_dosage_form=mysqli_fetch_array($qry2_dosage_form))
													{
														$dosage_form=$rw2_dosage_form['dosage_form'];
													?>
                                                        <option value="<?php echo $dosage_form; ?>" />
                                                        <?php } ?>
                                                    </datalist>



                                                </div>
                                            </div>



                                            <div class="col-md-6">
                                                <div><br>
                                                    <label>Form Used</label>




                                                    <input type="text" name="dosage_form_used" class="form-control">

                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="well" style="background-color: #f9fcf9;">
                                        <div class="row">
                                            <div class="col-md-6">
                                                <div><br>
                                                    <label>ROA</label>




                                                    <input type="text" name="dosage_roa" class="form-control">

                                                </div>
                                            </div>



                                            <div class="col-md-6">
                                                <div><br>
                                                    <label>Dosage</label>




                                                    <input type="text" name="dosage_dosage" class="form-control">

                                                </div>
                                            </div>
                                        </div>
                                    </div>

                                    <!---------------------	section 	for notes ---------------------------->
                                    <?php include 'modal_without_form_suppliments.php';  ?>

                                    <!---------------------	section 	for notes  end---------------------------->
                            </div>
                        </div>

                        <button type="submit" name="btn_Add_dosage_form" class="btn btn-success pull-right"><i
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










<!-- modal for editing dosage forms detailes -->








<div class="modal fade modal-drug" id="modalEdit_Dosage_Forms">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">

            <div class="container-fluid">
                <div class="row">
                    <div class="col-md-12">
                        <div class="card">
                            <div class="card-header" data-background-color="green">
                                <button type="button" class="close" data-dismiss="modal"
                                    aria-hidden="true">&times;</button>
                                <h4 class="title"> <b> Edit dosage Forms</b></h4>
                            </div>
                            <div class="card-content">
                                <form method="post" enctype="multipart/form-data"
                                    action="../back_end/backend_dosage_form.php">

                                    <div id="modalEdit_Dosage_Forms1">


                                    </div>



                                    <button type="submit" name="edit_dosage_form" class="btn btn-success pull-right"><i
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