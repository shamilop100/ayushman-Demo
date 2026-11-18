<!-- modal for adding Important Formulations -->



<div class="modal fade modal-drug" id="modalAdd_important_formulations">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">

            <div class="container-fluid">
                <div class="row">
                    <div class="col-md-12">
                        <div class="card">
                            <div class="card-header" data-background-color="green">
                                <button type="button" class="close" data-dismiss="modal"
                                    aria-hidden="true">&times;</button>
                                <h4 class="title"> <b> Add Important Formulations </b></h4>
                            </div>
                            <div class="card-content">
                                <form method="post" enctype="multipart/form-data"
                                    action="../back_end/backen_important_formulations.php">



                                    <div class="well" style="background-color: #f9fcf9;">
                                        <div class="row">
                                            <div class="col-md-12">
                                                <div><br>
                                                    <label>Formulation Name</label>




                                                    <select id="important_formulation_name"
                                                        name="important_formulation_name" class="form-control" required>
                                                    <option value=''>Select Formulation</option>
                                                    <?php
													$for___general=mysqli_query($con, "SELECT DISTINCT name FROM for___general ");
													while($rw2for___general=mysqli_fetch_array($for___general))
													{
														$dosage_form_unde=$rw2for___general['name'];
													?>
                                                        <option value="<?php echo $dosage_form_unde; ?>" ><?php echo $dosage_form_unde; ?></option>
                                                        <?php } ?>
                                                    </select  >
                                               

                                                </div>
                                            </div>

                                        </div>
                                    </div>
                                    <div class="well" style="background-color: #f9fcf9;">
                                        <div class="row">
                                            <div class="col-md-12">
                                                <div><br>
                                                    <label>Part Used</label>



                                                    <input type="text" id="important_formulation_part_used"
                                                        name="important_formulation_part_used" class="form-control">

                                                </div>
                                            </div>

                                        </div>
                                    </div>
                                    <div class="well" style="background-color: #f9fcf9;">
                                        <div class="row">
                                            <div class="col-md-12">
                                                <div><br>
                                                    <label>System of Medicine</label>


                                                    <select name="important_formulation_sy_medicine"
                                                        class="form-control" required>
                                                        <option value="">Select System</option>
                                                        <option value="0">Ayurveda</option>
                                                        <option value="1">Homeopathy</option>
                                                        <option value="2">Siddha</option>
                                                        <option value="3">Unani</option>
                                                        <option value="4">Allopathic</option>
                                                        <option value="5">Traditional Chinese Medicine</option>
                                                        <option value="6">Western Herbal Medicine</option>
                                                        <option value="7">Other</option>
                                                    </select>



                                                </div>
                                            </div>

                                        </div>
                                    </div>
                                    <div class="well" style="background-color: #f9fcf9;">
                                        <div class="row">
                                            <div class="col-md-12">
                                                <div><br>
                                                    <label>Dosage Form Under</label>




                                                    <input type="text" id="important_formulation_do_form_under"
                                                        name="important_formulation_do_form_under" class="form-control"
                                                        list="dosage_form_unde_if">
                                                    <datalist id="dosage_form_unde_if">
                                                        <?php
													$qry2_dosage_form_unde=mysqli_query($con, "SELECT DISTINCT dosage_form_under FROM drug___important_formulations ");
													while($rw2_dosage_form_unde=mysqli_fetch_array($qry2_dosage_form_unde))
													{
														$dosage_form_unde=$rw2_dosage_form_unde['dosage_form_under'];
													?>
                                                        <option value="<?php echo $dosage_form_unde; ?>" />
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
                                                    <label>Dosage Form SOM</label>




                                                    <input type="text" id="important_formulation_do_form_SOM"
                                                        name="important_formulation_do_form_SOM" class="form-control"
                                                        list="dosage_form_som_if">
                                                    <datalist id="dosage_form_som_if">
                                                        <?php
													$qry2_dosage_form_som=mysqli_query($con, "SELECT DISTINCT dosage_form_som	 FROM drug___important_formulations ");
													while($rw2_dosage_form_som=mysqli_fetch_array($qry2_dosage_form_som))
													{
														$dosage_form_som=$rw2_dosage_form_som['dosage_form_som'];
													?>
                                                        <option value="<?php echo $dosage_form_som; ?>" />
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
                                                    <label>Reference</label>




                                                    <input type="text" id="important_formulation_referenece"
                                                        name="important_formulation_referenece" class="form-control"
                                                        list="refrence_if">
                                                    <datalist id="refrence_if">
                                                        <?php
													$qry2_refrence=mysqli_query($con, "SELECT DISTINCT refrence	 FROM drug___important_formulations ");
													while($rw2_refrence=mysqli_fetch_array($qry2_refrence))
													{
														$refrence=$rw2_refrence['refrence'];
													?>
                                                        <option value="<?php echo $refrence; ?>" />
                                                        <?php } ?>
                                                    </datalist>
                                                </div>
                                            </div>

                                        </div>
                                    </div>
                                    <!---------------------	section 	for notes ---------------------------->
                                    <?php include 'modal_without_form.php';  ?>

                                    <!---------------------	section 	for notes  end---------------------------->
                            </div>


                            <button type="submit" name="btn_Add_important_formulations"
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








<div class="modal fade modal-drug" id="modalEdit_important_formulations">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">

            <div class="container-fluid">
                <div class="row">
                    <div class="col-md-12">
                        <div class="card">
                            <div class="card-header" data-background-color="green">
                                <button type="button" class="close" data-dismiss="modal"
                                    aria-hidden="true">&times;</button>
                                <h4 class="title"> <b> Edit Important Formulations</b></h4>
                            </div>
                            <div class="card-content">
                                <form method="post" enctype="multipart/form-data"
                                    action="../back_end/backen_important_formulations.php">

                                    <div id="modalEdit_important_formulations1">


                                    </div>



                                    <button type="submit" name="edit_important_formulations"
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