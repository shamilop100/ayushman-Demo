<?php



 

// selecting datalist data 
$qry2_legals_status= $con->prepare("SELECT DISTINCT legals_status  FROM modal___legal_status ");
$qry2_legals_status->execute();
$row_legals_status = $qry2_legals_status->get_result();
 


// selecting datalist data 
$qry2_reference = $con->prepare("SELECT DISTINCT reference  FROM modal___legal_status ");
$qry2_reference->execute();
$qry2_qry2_reference = $qry2_reference->get_result();
 
?>


<!-- modal for add medical users table -->

<div class="modal fade modal-drug" id="modalAdd_legal_status">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">

            <div class="container-fluid">
                <div class="row">
                    <div class="col-md-12">
                        <div class="card">
                            <div class="card-header" data-background-color="green">
                                <button type="button" class="close" data-dismiss="modal"
                                    aria-hidden="true">&times;</button>
                                <h4 class="title"> <b> Add   Legal Status </b></h4>
                            </div>
                            <div class="card-content">
                                <form method="post" enctype="multipart/form-data"
                                    action="../back_end/backend_legal_status.php">
                                    <div class="well" style="background-color: #f9fcf9;">
                                        <div class="row">
                                            <div class="col-md-12">
                                                <div class="form-group label-floating">
                                                    <label class="control-label">legal Status</label>

                                                    <input type="text" name="legal_status" class="form-control"
                                                        list="category_preg">
                                                    <datalist id="category_preg">
                                                        <?php
												
													while($legals_status=mysqli_fetch_array($row_legals_status))
													{
														$legals_status=$legals_status['legals_status'];
													 ?>

                                                        <option value="<?php echo $legals_status; ?>" />
                                                        <?php } ?>
                                                    </datalist>

                                                </div>
                                            </div>


                                        </div>


                                        <div class="row">
                                      
                                            <div class="col-md-12">
                                                <div class="form-group label-floating">
                                                    <label class="control-label">Reference</label>

                                                    <input type="text" name="reference" class="form-control"
                                                        list="contra_ref">
                                                    <datalist id="contra_ref">
                                                        <?php
												
													while($refer=mysqli_fetch_array($qry2_qry2_reference))
													{
														$reference=$refer['reference'];
													 ?>

                                                        <option value="<?php echo $reference; ?>" />
                                                        <?php } ?>
                                                    </datalist>

                                                </div>
                                            </div>
                                        </div>





                                    </div>

                                    <!---------------------	section 	for notes ---------------------------->
                                    <?php include 'modal_without_form.php';  ?>

                                    <!---------------------	section 	for notes  end---------------------------->

                                    <button type="submit" name="add_legal_status"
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







<!-- modal for editing Medical Users detailes -->








<div class="modal fade modal-drug" id="modalEdit_Legal_status">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">

            <div class="container-fluid">
                <div class="row">
                    <div class="col-md-12">
                        <div class="card">
                            <div class="card-header" data-background-color="green">
                                <button type="button" class="close" data-dismiss="modal"
                                    aria-hidden="true">&times;</button>
                                <h4 class="title"> <b> Edit Legal Status </b></h4>
                            </div>
                            <div class="card-content">
                                <form method="post" enctype="multipart/form-data"
                                    action="../back_end/backend_legal_status.php">

                                    <div id="modalEdit_Legal_status1">


                                    </div>



                                    <button type="submit" name="edit_legal_status"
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