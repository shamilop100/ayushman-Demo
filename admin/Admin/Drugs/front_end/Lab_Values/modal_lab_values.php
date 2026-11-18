<!-- modal for adding Important Formulations -->

<?php

// selecting datalist data drug___lab_values
$qry2_drug___lab_values = $con->prepare('SELECT DISTINCT type FROM drug___lab_values WHERE TYPE NOT IN ("Physical Test","Chemical Test","Heavy Metal Test","Microscopic Test","Bacteriological Test","Test for Pesticides","Chromatographic","Fingerprinting Test")');
$qry2_drug___lab_values->execute();
$qry2__drug___lab_values = $qry2_drug___lab_values->get_result();
?>

<div class="modal fade modal-drug" id="modalAdd_lab_values">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">

            <div class="container-fluid">
                <div class="row">
                    <div class="col-md-12">
                        <div class="card">
                            <div class="card-header" data-background-color="green">
                                <button type="button" class="close" data-dismiss="modal"
                                    aria-hidden="true">&times;</button>
                                <h4 class="title"> <b> Add Lab Values </b></h4>
                            </div>
                            <div class="card-content">
                                <form method="post" enctype="multipart/form-data"
                                    action="../back_end/backend_lab_values.php">

                                    <div class="well" style="background-color: #f9fcf9;">
                                        <div class="row">
                                            <div class="col-md-12">
                                                <div><br>
                                                    <label>Type</label>

                                                    <input type="text"  
                                                        name="lab_values_type" class="form-control" list="type_for_lv" required>
                                                        <datalist id="type_for_lv">
                                                        <option value="Physical Test">Physical Test</option>
														<option value="Chemical Test">Chemical Test</option>
														<option value="Heavy Metal Test">Heavy Metal Test</option>
														<option value="Microscopic Test">Microscopic Test</option>
														<option value="Bacteriological Test">Bacteriological Test</option>
														<option value="Test for Pesticides">Test for Pesticides</option>
														<option value="Chromatographic Fingerprinting Test">Chromatographic Fingerprinting Test</option>
                                                        <?php
												
													while($qry2_lab_values=mysqli_fetch_array($qry2__drug___lab_values))
													{
														$type=$qry2_lab_values['type'];
													 ?>

                                                        <option value="<?php echo $type; ?>" />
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
                                                    <label>Part Used</label>




                                                    <input type="text"  
                                                        name="lab_values_part_used" class="form-control">

                                                </div>
                                            </div>

                                        </div>
                                    </div>
                                    <div class="well" style="background-color: #f9fcf9;">
                                        <div class="row">
                                            <div class="col-md-12">
                                                <div><br>
                                                    <label>Test For</label>




                                                    <input type="text"  
                                                        name="lab_values_test_for" class="form-control" list="test_for_lv">
                                                    <datalist id="test_for_lv">
                                                        <?php
													$qry2_test_for=mysqli_query($con, "SELECT DISTINCT test_for	 FROM drug___lab_values ");
													while($rw2_test_for=mysqli_fetch_array($qry2_test_for))
													{
														$test_for=$rw2_test_for['test_for'];
													?>
                                                        <option value="<?php echo $test_for; ?>" />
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
                                                    <label>Test Name</label>




                                                    <input type="text"  
                                                        name="lab_values_test_name" class="form-control" list="test_name_lv">
                                                    <datalist id="test_name_lv">
                                                        <?php
													$qry2_test_name=mysqli_query($con, "SELECT DISTINCT test_name	 FROM drug___lab_values ");
													while($rw2_test_name=mysqli_fetch_array($qry2_test_name))
													{
														$test_name=$rw2_test_name['test_name'];
													?>
                                                        <option value="<?php echo $test_name; ?>" />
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
                                                    <label>Reference Value</label>




                                                    <input type="text"  
                                                        name="lab_values_Reference_Value" class="form-control">

                                                </div>
                                            </div>

                                        </div>
                                    </div>















                             
                                 
                                    <!---------------------	section 	for notes ---------------------------->
                                    <?php include 'modal_without_form.php';  ?>

                                    <!---------------------	section 	for notes  end---------------------------->
                            </div>


                            <button type="submit" name="btn_Add_lab_values"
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








<div class="modal fade modal-drug" id="modalEdit_lab_values">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">

            <div class="container-fluid">
                <div class="row">
                    <div class="col-md-12">
                        <div class="card">
                            <div class="card-header" data-background-color="green">
                                <button type="button" class="close" data-dismiss="modal"
                                    aria-hidden="true">&times;</button>
                                <h4 class="title"> <b> Edit Lab Values</b></h4>
                            </div>
                            <div class="card-content">
                                <form method="post" enctype="multipart/form-data"
                                    action="../back_end/backend_lab_values.php">

                                    <div id="modalEdit_lab_values1">


                                    </div>



                                    <button type="submit" name="edit_lab_values"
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