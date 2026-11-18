 <?php

$query_select_drug_Name= $con->prepare("SELECT DISTINCT drug_Name,id FROM drug___single_drug ");
$query_select_drug_Name->execute();
$result_drug_Name= $query_select_drug_Name->get_result();




// function for multi select reliablity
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


 <!-- modal for add single drug -->
 <div class="modal fade  " id="modalAdd_single_drug">
     <div class="modal-dialog modal-lg">
         <div class="modal-content">

             <div class="container-fluid">
                 <div class="row">
                     <div class="col-md-12">
                         <div class="card">
                             <div class="card-header" data-background-color="green">
                                 <button type="button" class="close" data-dismiss="modal"
                                     aria-hidden="true">&times;</button>
                                 <h4 class="title"> <b> Add Single Drug </b></h4>
                             </div>
                             <div class="card-content">
                                 <form method="post" enctype="multipart/form-data"
                                     action="../back_end/backend_single_drug.php">
                                     <div class="well" style="background-color: #f9fcf9;  ">
                                         <div class="row" id="suppliments_result">
                                             <div class="col-md-12">
                                                 <label> Diseases </label>
                                                 <input type="text"  class="form-control"
                                                     value="<?php echo $row_single_dis['name']; ?>" readonly>
                                             </div>

                                         </div>
                                     </div>
                                     <div class="well" style="background-color: #f9fcf9;  ">
                                         <div class="row" id="suppliments_result">
                                             <div class="col-md-6">
                                                 <label> Condition </label>
                                                 <input type="text" name="dis_condition" class="form-control">
                                             </div>
                                             <div class="col-md-6">
                                                 <label> Single Drug </label>
                                                 <select name="dis_drug"   class="form-control" required="">
                                                     <option value="">Select Type</option>
                                                     <?php
												
                                                while($result_drug=mysqli_fetch_array($result_drug_Name))
                                                {
                                                    $name=$result_drug['drug_Name'];
                                                 ?>

                                                     <option value="<?php echo $result_drug['id']; ?>">
                                                         <?php echo $name; ?>
                                                     </option>
                                                     <?php } ?>


                                                 </select>
                                             </div>

                                         </div>
                                     </div>
                                     <div class="well" style="background-color: #f9fcf9;  ">
                                         <div class="row" id="suppliments_result">
                                             <div class="col-md-6">
                                                 <label> Parts Used </label>
                                                 <input type="text" name="dis_part_used" class="form-control">
                                             </div>
                                             <div class="col-md-6">
                                                 <label> Dosage Forms</label>
                                                 <input type="text" name="dis_dosage_form" class="form-control">
                                             </div>

                                         </div>
                                     </div>
                                     <div class="well" style="background-color: #f9fcf9;  ">
                                         <div class="row" id="suppliments_result">
                                             <div class="col-md-6">
                                                 <label>ROA</label>
                                                 <input type="text" name="dis_roa" class="form-control">
                                             </div>
                                             <div class="col-md-6">
                                                 <label> Dosage</label>
                                                 <input type="text" name="dis_dosage" class="form-control">
                                             </div>

                                         </div>
                                     </div>
                                     <div class="well" style="background-color: #f9fcf9;  ">
                                         <div class="row" id="suppliments_result">
                                             <div class="col-md-6">
                                                 <label> Usage </label>
                                                 <input type="text" name="dis_usage" class="form-control">
                                             </div>
                                             <div class="col-md-6">
                                                 <div class="form-group label-floating">
                                                     <label class="control-label">
                                                     Reference</label>

                                                     <input type="text" name="dis_reference" class="form-control">
                                                 </div>
                                             </div>

                                         </div>
                                     </div>
                                     <div class="well" style="background-color: #f9fcf9;  ">
                                         <div class="row" id="suppliments_result">
                                            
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
                                     <button type="submit" name="add_single_drug" class="btn btn-success pull-right"><i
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
















 


<!-- modal for showing other names or general names on content table in icon click -->


<div class="modal fade modal-drug" id="modal_show_names">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">

            <div class="container-fluid">
                <div class="row">
                    <div class="col-md-12">
                        <div class="card">
                            <div class="card-header" data-background-color="green">
                                <button type="button" class="close" data-dismiss="modal"
                                    aria-hidden="true">&times;</button>
                                <h4 class="title"> <b> Other Names </b></h4>
                            </div>
                            <div class="card-content">

                                <div id="content_result_names">


                                </div>






                            </div>

                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>






<!-- modal for editing the single drug -->


<div class="modal fade  " id="modalEdit_drug">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">

            <div class="container-fluid">
                <div class="row">
                    <div class="col-md-12">
                        <div class="card">
                            <div class="card-header" data-background-color="green">
                                <button type="button" class="close" data-dismiss="modal"
                                    aria-hidden="true">&times;</button>
                                <h4 class="title"> <b> Edit Single Drug </b></h4>
                            </div>
                            <div class="card-content">
                            <form method="post" enctype="multipart/form-data"
                                    action="../back_end/backend_single_drug.php">
                                <div id="content_edit_result">


                                </div>
                                <button type="submit" name="edit_single_drug" class="btn btn-success pull-right"><i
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






