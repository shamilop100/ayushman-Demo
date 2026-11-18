<?php



// selecting datalist data 
$qry2_pregnancy_category = $con->prepare("SELECT DISTINCT pregnancy_category  FROM modal___pregnency_conditions ");
$qry2_pregnancy_category->execute();
$pregnancy_category = $qry2_pregnancy_category->get_result();



// selecting datalist data 
$qry2_roa = $con->prepare("SELECT DISTINCT roa  FROM modal___pregnency_conditions ");
$qry2_roa->execute();
$qry2_qry2_roa = $qry2_roa->get_result();
 


// selecting datalist data 
$qry2_reference = $con->prepare("SELECT DISTINCT reference  FROM modal___pregnency_conditions ");
$qry2_reference->execute();
$qry2_qry2_reference = $qry2_reference->get_result();
 
?>


<!-- modal for add medical users table -->

<div class="modal fade modal-drug" id="modalAdd_pregnency">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">

            <div class="container-fluid">
                <div class="row">
                    <div class="col-md-12">
                        <div class="card">
                            <div class="card-header" data-background-color="green">
                                <button type="button" class="close" data-dismiss="modal"
                                    aria-hidden="true">&times;</button>
                                <h4 class="title"> <b> Add Pregnancy </b></h4>
                            </div>
                            <div class="card-content">
                                <form method="post" enctype="multipart/form-data"
                                    action="../back_end/backend_pregnency.php">
                                    <div class="well" style="background-color: #f9fcf9;">
                                        <div class="row">
                                            <div class="col-md-12">
                                                <div class="form-group label-floating">
                                                    <label class="control-label">Pregnancy Category</label>

                                                    <input type="text" name="pregnency_category" class="form-control"
                                                        list="category_preg">
                                                    <datalist id="category_preg">
                                                        <?php
												
													while($qry2_indica=mysqli_fetch_array($pregnancy_category))
													{
														$pregnancy_categor=$qry2_indica['pregnancy_category'];
													 ?>

                                                        <option value="<?php echo $pregnancy_categor; ?>" />
                                                        <?php } ?>
                                                    </datalist>

                                                </div>
                                            </div>


                                        </div>


                                        <div class="row">
                                            <div class="col-md-6">
                                                <div class="form-group label-floating">


                                                    <label class="control-label">R O A</label>

                                                    <input type="text" name="pregnency_roa" class="form-control"
                                                        list="contra_roa">
                                                    <datalist id="contra_roa">
                                                        <?php

                                                while($refer=mysqli_fetch_array($qry2_qry2_roa))
                                                {
                                                    $roa=$refer['roa'];
                                                ?>

                                                        <option value="<?php echo $roa; ?>" />
                                                        <?php } ?>
                                                    </datalist>

                                                </div>
                                            </div>
                                            <div class="col-md-6">
                                                <div class="form-group label-floating">
                                                    <label class="control-label">Reference</label>

                                                    <input type="text" name="pregnency_ref" class="form-control"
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

                                    <button type="submit" name="add_pregnency"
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








<div class="modal fade modal-drug" id="modalEdit_pregnecy">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">

            <div class="container-fluid">
                <div class="row">
                    <div class="col-md-12">
                        <div class="card">
                            <div class="card-header" data-background-color="green">
                                <button type="button" class="close" data-dismiss="modal"
                                    aria-hidden="true">&times;</button>
                                <h4 class="title"> <b> Edit Pregnancy </b></h4>
                            </div>
                            <div class="card-content">
                                <form method="post" enctype="multipart/form-data"
                                    action="../back_end/backend_pregnency.php">

                                    <div id="modalEdit_pregnecy1">


                                    </div>



                                    <button type="submit" name="edit_pregnency"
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