<?php



// selecting datalist data 
$qry2_contra_indication = $con->prepare("SELECT DISTINCT contra_indication  FROM modal___contra_indication ");
$qry2_contra_indication->execute();
$qry2_contra_indications = $qry2_contra_indication->get_result();



// selecting datalist data 
$qry2_reference = $con->prepare("SELECT DISTINCT reference  FROM modal___contra_indication ");
$qry2_reference->execute();
$qry2_qry2_reference = $qry2_reference->get_result();
 

?>


<!-- modal for add medical users table -->

<div class="modal fade modal-drug" id="modalAdd_contra_indication">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">

            <div class="container-fluid">
                <div class="row">
                    <div class="col-md-12">
                        <div class="card">
                            <div class="card-header" data-background-color="green">
                                <button type="button" class="close" data-dismiss="modal"
                                    aria-hidden="true">&times;</button>
                                <h4 class="title"> <b> Add Contra Indicated Diseases </b></h4>
                            </div>
                            <div class="card-content">
                                <form method="post" enctype="multipart/form-data"
                                    action="../back_end/backend_contra_indications.php">
                                    <div class="well" style="background-color: #f9fcf9;">
                                        <div class="row">
                                            <div class="col-md-6">
                                                <div class="form-group label-floating">
                                                    <label class="control-label">Type</label>

                                                    <select class="form-control" name="contra_inc_type">
                                                        <option>Select Type</option>
                                                        <option value="<?php echo CLASSICAL ?>">Classical contra Indications</option>
                                                        <option value="<?php echo OTHER  ?>">
                                                            Other contra Indications</option>
                                                    </select>

                                                </div>
                                            </div>
                                          
                                            <div class="col-md-6">
                                                <div class="form-group label-floating">
                                                    <label class="control-label">Contra Indication</label>

                                                    <input type="text" 
                                                        name="contra_inc_name" class="form-control"
                                                        list="contra_name">
                                                    <datalist id="contra_name">
                                                        <?php
												
													while($qry2_indica=mysqli_fetch_array($qry2_contra_indications))
													{
														$contra_indication=$qry2_indica['contra_indication'];
													 ?>

                                                        <option value="<?php echo $contra_indication; ?>" />
                                                        <?php } ?>
                                                    </datalist>

                                                </div>
                                            </div>
                                        </div>


                                        <div class="row">
                                            <div class="col-md-6">
                                                <div class="form-group label-floating">
                                                    <label class="control-label">Diseases Condition</label>

                                                    <input type="text" 
                                                        name="contra_inc_disease" class="form-control"
                                                        list="diseases_mu">
                                                 

                                                </div>
                                            </div>
                                            <div class="col-md-6">
                                                <div class="form-group label-floating">
                                                    <label class="control-label">Reference</label>

                                                    <input type="text" 
                                                        name="contra_inc_ref" class="form-control"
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

                                    <button type="submit" name="add_contra_indication" class="btn btn-success pull-right"><i
                                            class="material-icons ">add</i> Add</button>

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








<div class="modal fade modal-drug" id="modalEdit_contra_indication">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">

            <div class="container-fluid">
                <div class="row">
                    <div class="col-md-12">
                        <div class="card">
                            <div class="card-header" data-background-color="green">
                                <button type="button" class="close" data-dismiss="modal"
                                    aria-hidden="true">&times;</button>
                                <h4 class="title"> <b> Edit Contra Indicated Diseases </b></h4>
                            </div>
                            <div class="card-content">
                                <form method="post" enctype="multipart/form-data"
                                    action="../back_end/backend_contra_indications.php">

                                    <div id="modalEdit_contra_indication1">


                                    </div>



                                    <button type="submit" name="edit_contra_indication" class="btn btn-success pull-right"><i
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