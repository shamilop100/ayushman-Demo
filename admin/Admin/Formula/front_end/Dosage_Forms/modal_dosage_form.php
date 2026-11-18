<!-- modal for adding sources -->


<?php

// selecting datalist data for___dosage_form
// company
$query_select_company= $con->prepare("SELECT DISTINCT company FROM for___dosage_form ");
$query_select_company->execute();
$result_company= $query_select_company->get_result();

// dosage_form_under
$query_select_dosage_form_under= $con->prepare("SELECT DISTINCT dosage_form_under FROM for___dosage_form ");
$query_select_dosage_form_under->execute();
$result_dosage_form_under= $query_select_dosage_form_under->get_result();


// doasge_form_name
$query_select_doasge_form_name= $con->prepare("SELECT DISTINCT doasge_form_name FROM for___dosage_form ");
$query_select_doasge_form_name->execute();
$result_doasge_form_name= $query_select_doasge_form_name->get_result();


// roa	
$query_select_roa	= $con->prepare("SELECT DISTINCT roa	 FROM for___dosage_form ");
$query_select_roa->execute();
$result_doasge_roa= $query_select_roa->get_result();
?>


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
                                <h4 class="title"> <b> Add Dosage Forms </b></h4>
                            </div>
                            <div class="card-content">
                                <form method="post" enctype="multipart/form-data"
                                    action="../back_end/backend_dosage_form.php">


                                    <div class="well" style="background-color: #f9fcf9;">
                                        <div class="row">
                                            <div class="col-md-6">
                                                <div class="form-group label-floating">
                                                    <label class="control-label">Name</label>

                                                    <input type="text" class="form-control" name="dosage_name"></input>
                                                </div>
                                            </div>
                                            <div class="col-md-6">
                                                <div class="form-group label-floating">
                                                    <label class="control-label">Company</label>

                                                    <input type="text" name="dosage_company" class="form-control"
                                                        list="company_dosage">
                                                    <datalist id="company_dosage">
                                                        <?php
												
                                                while($result_companys=mysqli_fetch_array($result_company))
                                                {
                                                    $company=$result_companys['company'];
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
                                                <div class="form-group label-floating">
                                                    <label class="control-label">Dosage Form Under</label>

                                                    <input type="text" name="dosage_form_under" class="form-control"
                                                        list="company_dosage_under">
                                                    <datalist id="company_dosage_under">
                                                        <?php
												
                                                while($result_dosage_form_unders=mysqli_fetch_array($result_dosage_form_under))
                                                {
                                                    $dosage_form_under=$result_dosage_form_unders['dosage_form_under'];
                                                 ?>

                                                        <option value="<?php echo $dosage_form_under; ?>" />
                                                        <?php } ?>



                                                    </datalist>

                                                </div>
                                            </div>
                                            <div class="col-md-6">
                                                <div class="form-group label-floating">
                                                    <label class="control-label">Dosage Form SOM</label>

                                                    <input type="text" name="dosage_name_som" class="form-control"
                                                        list="company_dosage_name">
                                                    <datalist id="company_dosage_name">
                                                        <?php
												
                                                while($result_doasge_form_names=mysqli_fetch_array($result_doasge_form_name))
                                                {
                                                    $doasge_form_name=$result_doasge_form_names['doasge_form_name'];
                                                 ?>

                                                        <option value="<?php echo $doasge_form_name; ?>" />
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
                                                    <label class="control-label">R O A</label>

                                                    <input type="text" name="dosage_roa" class="form-control"
                                                        list="company_roa">
                                                    <datalist id="company_roa">
                                                        <?php
												
                                                while($result_doasge_roaa=mysqli_fetch_array($result_doasge_roa))
                                                {
                                                    $roa=$result_doasge_roaa['roa'];
                                                 ?>

                                                        <option value="<?php echo $roa; ?>" />
                                                        <?php } ?>



                                                    </datalist>

                                                </div>
                                            </div>
                                            <div class="col-md-6">
                                                <div class="form-group label-floating">
                                                    <label class="control-label">Dosage</label>

                                                    <input type="text" class="form-control"
                                                        name="dosage_dosage"></input>
                                                </div>
                                            </div>

                                        </div>

                                    </div>
                                    <!---------------------	section 	for notes ---------------------------->
                                    <?php include 'modal_without_form.php';  ?>

                                    <!---------------------	section 	for notes  end---------------------------->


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
</div>










<!-- modal for editing sources detailes -->








<div class="modal fade modal-drug" id="modalEdit_dosage">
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

                                    <div id="modalEdit_dosage1">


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