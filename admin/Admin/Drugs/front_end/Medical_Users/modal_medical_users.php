<?php


// selecting datalist data drug___part
$query_select_parts_used = $con->prepare("SELECT DISTINCT part,id FROM drug___part ");
$query_select_parts_used->execute();
$result_parts_used = $query_select_parts_used->get_result();



// selecting datalist data drug___medaical_users
$qry2_diseasess = $con->prepare("SELECT DISTINCT diseases  FROM drug___medical_uses ");
$qry2_diseasess->execute();
$qry2_diseases = $qry2_diseasess->get_result();

function select_options($selected = array()){

	if(!isset($con)){
		$con = mysqli_connect(HOST,USER,PASS,DB);
	
	}
             
    

    
					  
		$query_select_single_drug= $con->prepare("SELECT efficency_indicator,id FROM efficency_set ");
		// $query_select_single_drug->bind_param("i", $singleDrug_id);
		// $singleDrug_id="49";
		$query_select_single_drug->execute();
				 $result_single_drug = $query_select_single_drug->get_result();
						
				   
					$output = '';
					foreach($result_single_drug as $item){
						
						$output.= '<option value="' . $item['id'] . '"' . (in_array($item['id'], $selected) ? ' selected' : '') . '>' . $item['efficency_indicator'] . '</option>';
					}
					return $output;
				}
 

?>


<!-- modal for add medical users table -->

<div class="modal fade modal-drug" id="modalAdd_medical_users">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">

            <div class="container-fluid">
                <div class="row">
                    <div class="col-md-12">
                        <div class="card">
                            <div class="card-header" data-background-color="green">
                                <button type="button" class="close" data-dismiss="modal"
                                    aria-hidden="true">&times;</button>
                                <h4 class="title"> <b> Add Medical Uses </b></h4>
                            </div>
                            <div class="card-content">
                                <form method="post" enctype="multipart/form-data"
                                    action="../back_end/backend_medical_users.php">
                                    <div class="well" style="background-color: #f9fcf9;">
                                        <div class="row">
                                            <div class="col-md-6">
                                                <div class="form-group label-floating">
                                                    <label class="control-label">Type</label>

                                                    <select class="form-control" name="type_medical_users">
                                                        <option>Select Type</option>
                                                        <option value="<?php echo CLASSICAL ?>">Classical</option>
                                                        <option value="<?php echo PHARMACOLOGICAL_STUDY ?>">
                                                            Pharmacological Action</option>
                                                    </select>

                                                </div>
                                            </div>
                                            <div class="col-md-6">
                                                <div class="form-group label-floating">
                                                    <label class="control-label">Type 2</label>

                                                    <select class="form-control" name="type2_medical_users">
                                                        <option>Select Type</option>
                                                        <option value="<?php echo THERAPUTIC_ACTION?>">Theraputic Action
                                                        </option>
                                                        <option value="<?php echo IN_DISEASE?>">In Disease</option>
                                                        <option value="<?php echo IN_SIGNS_AND_SYMPTOMS?>">In Signs &
                                                            Sypmtoms</option>


                                                    </select>
                                                </div>
                                            </div>
                                        </div>


                                        <div class="row">
                                            <div class="col-md-6">
                                                <div class="form-group label-floating">
                                                    <label class="control-label">Diseases</label>

                                                    <input type="text" id="disease_medical_users"
                                                        name="disease_medical_users" class="form-control"
                                                        list="diseases_mu">
                                                    <datalist id="diseases_mu">
                                                        <?php
												
													while($qry2_diseasess=mysqli_fetch_array($qry2_diseases))
													{
														$diseases=$qry2_diseasess['diseases'];
													 ?>

                                                        <option value="<?php echo $diseases; ?>" />
                                                        <?php } ?>
                                                    </datalist>

                                                </div>
                                            </div>
                                            <div class="col-md-6">
                                                <div class="form-group label-floating">
                                                    <label class="control-label">Diseases Condition</label>

                                                    <input type="text" class="form-control"
                                                        name="diseaseCondition_medical_users"></inpu>
                                                </div>
                                            </div>
                                        </div>

                                        <div class="row">
                                            <div class="col-md-6">
                                                <div class="form-group label-floating">
                                                    <label class="control-label">Parts Used</label>

                                                    <input type="text" id="parts_used_medical_users"
                                                        name="parts_used_medical_users" class="form-control"
                                                        list="parts_useds">
                                                    <datalist id="parts_useds">
                                                        <?php
												
                                                while($result_parts_useds=mysqli_fetch_array($result_parts_used))
                                                {
                                                    $part=$result_parts_useds['part'];
                                                 ?>

                                                        <option value="<?php echo $result_parts_useds['id']; ?>" />
                                                        <?php } ?>



                                                    </datalist>

                                                </div>
                                            </div>
                                            <div class="col-md-6">
                                                <div class="form-group label-floating">
                                                    <label class="control-label">R O A</label>

                                                    <input type="text" class="form-control"
                                                        name="roa_medical_users"></input>
                                                </div>
                                            </div>
                                        </div>
                                        <div class="row">
                                            <div class="col-md-6">
                                                <div class="form-group label-floating">
                                                    <label class="control-label">Dosage Form</label>

                                                    <input type="text" class="form-control"
                                                        name="dosage_form_medical_users"></input>

                                                </div>
                                            </div>
                                            <div class="col-md-6">
                                                <div class="form-group label-floating">
                                                    <label class="control-label">Dosage</label>

                                                    <input type="text" class="form-control"
                                                        name="dosage_medical_users"></input>
                                                </div>
                                            </div>
                                        </div>
                                        <div class="row">
                                            <div class="col-md-6">
                                                <div class="form-group label-floating">
                                                    <label class="control-label">Reference</label>

                                                    <input type="text" class="form-control"
                                                        name="Reference_medical_users"></input>

                                                </div>
                                            </div>
                                            <div class="col-md-6">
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

                                    <button type="submit" name="add_medical_users" class="btn btn-success pull-right"><i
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








<div class="modal fade modal-drug" id="modalEdit_medical_usesDetailes">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">

            <div class="container-fluid">
                <div class="row">
                    <div class="col-md-12">
                        <div class="card">
                            <div class="card-header" data-background-color="green">
                                <button type="button" class="close" data-dismiss="modal"
                                    aria-hidden="true">&times;</button>
                                <h4 class="title"> <b> Edit Medical Uses </b></h4>
                            </div>
                            <div class="card-content">
                                <form method="post" enctype="multipart/form-data"
                                    action="../back_end/backend_medical_users.php">

                                    <div id="modalEdit_medical_usesDetailes1">


                                    </div>



                                    <button type="submit" name="edit_medical_uses" class="btn btn-success pull-right"><i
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