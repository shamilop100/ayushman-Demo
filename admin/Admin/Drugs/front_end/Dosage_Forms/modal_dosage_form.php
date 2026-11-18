<!-- modal for adding dosage form -->



<div class="modal fade modal-drug" id="modalAdd_dosage_forms">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">

            <div class="container-fluid">
                <div class="row">
                    <div class="col-md-12">
                        <div class="card">
                            <div class="card-header" data-background-color="green">
                                <button type="button" class="close" data-dismiss="modal"
                                    aria-hidden="true">&times;</button>
                                <h4 class="title"> <b> Add Dosage Forms </b></h4>
                            </div>
                            <div class="card-content">
                                <form method="post" enctype="multipart/form-data"
                                    action="../back_end/backend_dosage_form.php">


                                    <div class="well" style="background-color: #f9fcf9;">
                                        <div class="row">
                                            <div class="col-md-12">
                                                <div><br>
                                                    <label>Part Used</label>




                                                    <input type="text"  
                                                        name="dosage_form_part" class="form-control" >
                                                   
                                                </div>
                                            </div>

                                        </div>
                                    </div>

                                    <div class="well" style="background-color: #f9fcf9;">
                                        <div class="row">
                                            <div class="col-md-12">
                                                <div><br>
                                                    <label>Brand Name</label>




                                                    <input type="text" 
                                                        name="dosage_form_brand_name" class="form-control">

                                                </div>
                                            </div>

                                        </div>
                                    </div>
                                    <div class="well" style="background-color: #f9fcf9;">
                                        <div class="row">
                                            <div class="col-md-12">
                                                <div><br>
                                                    <label>Content Specification</label>




                                                    <input type="text" 
                                                        name="dosage_form_csp" class="form-control">

                                                </div>
                                            </div>

                                        </div>
                                    </div>
                                    <div class="well" style="background-color: #f9fcf9;">
                                        <div class="row">
                                            <div class="col-md-12">
                                                <div><br>
                                                    <label>Company</label>




                                                    <input type="text" 
                                                        name="dosage_form_ccompany" class="form-control" list="company_df">
                                                    <datalist id="company_df">
                                                        <?php
													$qry2_company=mysqli_query($con, "SELECT DISTINCT company	 FROM drug___dosage_form ");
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
                                            <div class="col-md-12">
                                                <div><br>
                                                    <label>Dosage Form</label>




                                                    <input type="text"  
                                                        name="dosage_form_dform" class="form-control" list="dosage_form_df">
                                                    <datalist id="dosage_form_df">
                                                        <?php
													$qry2_dosage_form=mysqli_query($con, "SELECT DISTINCT dosage_form	 FROM drug___dosage_form ");
													while($rw2_dosage_form=mysqli_fetch_array($qry2_dosage_form))
													{
														$dosage_form=$rw2_dosage_form['dosage_form'];
													?>
                                                        <option value="<?php echo $dosage_form; ?>" />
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
                                                    <label>Form Used Inside</label>




                                                    <input type="text"  
                                                        name="dosage_form_fuinside" class="form-control" list="dosage_form_fuin">
                                                    <datalist id="dosage_form_fuin">
                                                        <?php
													$qry2_form_used_inside=mysqli_query($con, "SELECT DISTINCT form_used_inside	 FROM drug___dosage_form ");
													while($rw2_form_used_inside=mysqli_fetch_array($qry2_form_used_inside))
													{
														$form_used_inside=$rw2_form_used_inside['form_used_inside'];
													?>
                                                        <option value="<?php echo $form_used_inside; ?>" />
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
                                                    <label>R O A</label>




                                                    <input type="text"  
                                                        name="dosage_form_roa" class="form-control" list="dosage_form_roa">
                                                    <datalist id="dosage_form_roa">
                                                        <?php
													$qry2_roa=mysqli_query($con, "SELECT DISTINCT roa	 FROM drug___dosage_form ");
													while($rw2qry2_roa=mysqli_fetch_array($qry2_roa))
													{
														$roa=$rw2qry2_roa['roa'];
													?>
                                                        <option value="<?php echo $roa; ?>" />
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
                                                    <label>Dosage</label>




                                                    <input type="text" 
                                                        name="dosage_form_dosage" class="form-control">

                                                </div>
                                            </div>

                                        </div>
                                    </div>    <div class="well" style="background-color: #f9fcf9;">
                                        <div class="row">
                                            <div class="col-md-12">
                                                <div><br>
                                                    <label>Usage</label>




                                                    <input type="text"  
                                                        name="dosage_form_usage" class="form-control">

                                                </div>
                                            </div>

                                        </div>
                                    </div>
                                    <!---------------------	section 	for notes ---------------------------->
                                    <?php include 'modal_without_form.php';  ?>

                                    <!---------------------	section 	for notes  end---------------------------->
                            </div>


                            <button type="submit" name="btn_Add_dosage_form"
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










<!-- modal for editing food form detailes -->








<div class="modal fade modal-drug" id="modalEdit_dosage_form">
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
                                    action="../back_end/backend_dosage_form.php">

                                    <div id="modalEdit_dosage_form1">


                                    </div>



                                    <button type="submit" name="edit_dosage_form"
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