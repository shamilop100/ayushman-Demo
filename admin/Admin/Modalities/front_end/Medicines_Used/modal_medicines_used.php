<?php



// selecting datalist data  system_of_medicine
$qry2_system_of_medicine = $con->prepare("SELECT DISTINCT system_of_medicine  FROM modal___medicine_used ");
$qry2_system_of_medicine->execute();
$qry2_qry2_system_of_medicines = $qry2_system_of_medicine->get_result();

// selecting datalist data  roa
$qry2_roa = $con->prepare("SELECT DISTINCT roa  FROM modal___medicine_used ");
$qry2_roa->execute();
$qry2_qry2_roas = $qry2_roa->get_result();
 

// selecting datalist data  dosage_form
$qry2_dosage_form= $con->prepare("SELECT DISTINCT dosage_form  FROM modal___medicine_used ");
$qry2_dosage_form->execute();
$qry2_qry2_dosage_form = $qry2_dosage_form->get_result();

// selecting datalist data  dosage_form
$qry2_dosage_from_som= $con->prepare("SELECT DISTINCT dosage_from_som  FROM modal___medicine_used ");
$qry2_dosage_from_som->execute();
$qry2_qry2_dosage_from_som = $qry2_dosage_from_som->get_result();

// selecting datalist data  reference
$qry2_reference= $con->prepare("SELECT DISTINCT reference  FROM modal___medicine_used ");
$qry2_reference->execute();
$qry2_qry2_reference = $qry2_reference->get_result();



?>


<!-- modal for add medicine users table -->

<div class="modal fade modal-drug" id="modalAdd_medicine_users">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">

            <div class="container-fluid">
                <div class="row">
                    <div class="col-md-12">
                        <div class="card">
                            <div class="card-header" data-background-color="green">
                                <button type="button" class="close" data-dismiss="modal"
                                    aria-hidden="true">&times;</button>
                                <h4 class="title"> <b> Add Medicines Used </b></h4>
                            </div>
                            <div class="card-content">
                                <form method="post" enctype="multipart/form-data"
                                    action="../back_end/backend_medicine_used.php">
                                    <div class="well" style="background-color: #f9fcf9;">
                                        <div class="row">
                                            <div class="col-md-12">
                                                <div class="form-group label-floating">
                                                    <label class="control-label">Medicine Used</label>

                                                    <input type="text" class="form-control"
                                                        name="medicine_used_name"></input>

                                                </div>
                                            </div>

                                        </div>

                                        <div class="row">
                                            <div class="col-md-6">
                                                <div class="form-group label-floating">
                                                    <label class="control-label">System Of Medicine</label>


                                                    <input type="text" name="medicine_used_sysm_med"
                                                        class="form-control" list="system_medince">
                                                    <datalist id="system_medince">
                                                        <?php
												
													while($system_of_medicines=mysqli_fetch_array($qry2_qry2_system_of_medicines))
													{
														$system_of_medicine=$system_of_medicines['system_of_medicine'];
													 ?>

                                                        <option value="<?php echo $system_of_medicine; ?>" />
                                                        <?php } ?>
                                                    </datalist>

                                                </div>
                                            </div>
                                            <div class="col-md-6">
                                                <div class="form-group label-floating">
                                                    <label class="control-label">R O A</label>


                                                    <input type="text" name="medicine_used_roa" class="form-control"
                                                        list="roa">
                                                    <datalist id="roa">
                                                        <?php
												
													while($qry2_roa=mysqli_fetch_array($qry2_qry2_roas))
													{
														$roa=$qry2_roa['roa'];
													 ?>

                                                        <option value="<?php echo $roa; ?>" />
                                                        <?php } ?>
                                                    </datalist>
                                                </div>
                                            </div>

                                        </div>
                                        <div class="row">
                                            <div class="col-md-6">
                                                <div class="form-group label-floating">
                                                    <label class="control-label">Dosage Form</label>


                                                    <input type="text" name="medicine_used_dosage_form"
                                                        class="form-control" list="dosag_form">
                                                    <datalist id="dosag_form">
                                                        <?php
												
													while($dosage_form=mysqli_fetch_array($qry2_qry2_dosage_form))
													{
														$dosage_form=$dosage_form['dosage_form'];
													 ?>

                                                        <option value="<?php echo $dosage_form; ?>" />
                                                        <?php } ?>
                                                    </datalist>
                                                </div>
                                            </div>
                                            <div class="col-md-6">
                                                <div class="form-group label-floating">
                                                    <label class="control-label">Dosage Form SOM</label>

                                                    <input type="text" name="medicine_used_dosage_form_som"
                                                        class="form-control" list="dosage_som">
                                                    <datalist id="dosage_som">
                                                        <?php
												
													while($qry2_dosage_from_som=mysqli_fetch_array($qry2_qry2_dosage_from_som))
													{
														$dosage_from_som=$qry2_dosage_from_som['dosage_from_som'];
													 ?>

                                                        <option value="<?php echo $dosage_from_som; ?>" />
                                                        <?php } ?>
                                                    </datalist>
                                                </div>
                                            </div>

                                        </div>
                                        <div class="row">
                                            <div class="col-md-6">
                                                <div class="form-group label-floating">
                                                    <label class="control-label">Medicine Dosage</label>

                                                    <input type="text" class="form-control"
                                                        name="medicine_used_dosage"></input>

                                                </div>
                                            </div>
                                            <div class="col-md-6">
                                                <div class="form-group label-floating">
                                                    <label class="control-label">Reference</label>
 
                                                        <input type="text" name="medicine_used_reference"
                                                        class="form-control" list="refernce">
                                                    <datalist id="refernce">
                                                        <?php
												
													while($qry2_reference=mysqli_fetch_array($qry2_qry2_reference))
													{
														$reference=$qry2_reference['reference'];
													 ?>

                                                        <option value="<?php echo $reference; ?>" />
                                                        <?php } ?>
                                                    </datalist>
                                                </div>
                                            </div>

                                        </div>

                                        <div class="row">

                                            <div class="col-md-12">
                                                <div class="form-group label-floating">
                                                    <label class="control-label">
                                                        Reliability</label>

                                                    <div class="panel-body">
                                                        <select class="tokenize-sample-demo1 form-group" multiple
                                                            id="eff_set_select" name="eff_set_select[]">

                                                            <?php echo select_options() ?>
                                                        </select>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>

                                    </div>

                                    <!---------------------	section 	for notes ---------------------------->
                                    <?php include 'modal_without_form.php';  ?>

                                    <!---------------------	section 	for notes  end---------------------------->

                                    <button type="submit" name="add_medicine_used" class="btn btn-success pull-right"><i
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







<!-- modal for editing Medical Users detailes -->








<div class="modal fade modal-drug" id="modalEdit_medicine_used">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">

            <div class="container-fluid">
                <div class="row">
                    <div class="col-md-12">
                        <div class="card">
                            <div class="card-header" data-background-color="green">
                                <button type="button" class="close" data-dismiss="modal"
                                    aria-hidden="true">&times;</button>
                                <h4 class="title"> <b> Edit Medicine Used </b></h4>
                            </div>
                            <div class="card-content">
                                <form method="post" enctype="multipart/form-data"
                                    action="../back_end/backend_medicine_used.php">

                                    <div id="modalEdit_medicine_used1">


                                    </div>



                                    <button type="submit" name="edit_medicine_uses" class="btn btn-success pull-right"><i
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