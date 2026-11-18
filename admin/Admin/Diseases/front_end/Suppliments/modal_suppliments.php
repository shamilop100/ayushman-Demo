 <?php

$query_select__Name= $con->prepare("SELECT DISTINCT name,id FROM suppliments___general ");
$query_select__Name->execute();
$result__Name= $query_select__Name->get_result();




// // function for multi select reliablity
// function select_options($selected = array()){

// 	if(!isset($con)){
// 		$con = mysqli_connect(HOST,USER,PASS,DB);
	
// 	}
             
    

    
					  
// 		$query_select_single_drug= $con->prepare("SELECT efficency_indicator,id FROM efficency_set ");
// 		// $query_select_single_drug->bind_param("i", $singleDrug_id);
// 		// $singleDrug_id="49";
// 		$query_select_single_drug->execute();
// 				 $result_single_drug = $query_select_single_drug->get_result();
						
				   
// 					$output = '';
// 					foreach($result_single_drug as $item){
						
// 						$output.= '<option value="' . $item['id'] . '"' . (in_array($item['id'], $selected) ? ' selected' : '') . '>' . $item['efficency_indicator'] . '</option>';
// 					}
// 					return $output;
// 				}

?>


 <!-- modal for add suppliments -->
 <div class="modal fade  " id="modalAdd_supplimets">
     <div class="modal-dialog modal-lg">
         <div class="modal-content">

             <div class="container-fluid">
                 <div class="row">
                     <div class="col-md-12">
                         <div class="card">
                             <div class="card-header" data-background-color="green">
                                 <button type="button" class="close" data-dismiss="modal"
                                     aria-hidden="true">&times;</button>
                                 <h4 class="title"> <b> Add supplement </b></h4>
                             </div>
                             <div class="card-content">
                                 <form method="post" enctype="multipart/form-data"
                                     action="../back_end/backend_suppliments.php">
                                     <div class="well" style="background-color: #f9fcf9;  ">
                                         <div class="row"  >
                                             <div class="col-md-12">
                                                 <label> Diseases </label>
                                                 <input type="text"  class="form-control"
                                                     value="<?php echo $row_single_dis['name']; ?>" readonly>
                                             </div>

                                         </div>
                                     </div>
                                     <div class="well" style="background-color: #f9fcf9;  ">
                                         <div class="row"  >
                                             <div class="col-md-6">
                                                 <label> Condition </label>
                                                 <input type="text" name="suppl_condition" class="form-control">
                                             </div>
                                             <div class="col-md-6">
                                                 <label> Suppliments </label>
                                                 <select name="sup_id"   class="form-control" required="" onchange="change_suppliments(this.value);">
                                                     <option value="">Select Type</option>
                                                     <?php
												
                                                while($result_nme=mysqli_fetch_array($result__Name))
                                                {
                                                    $name=$result_nme['name'];
                                                 ?>

                                                     <option value="<?php echo $result_nme['id']; ?>">
                                                         <?php echo $name; ?>
                                                     </option>
                                                     <?php } ?>


                                                 </select>
                                             </div>

                                         </div>
                                     </div>
                                     <div id="change_section_sippli">
                                     <div class="well" style="background-color: #f9fcf9;  ">
                                         <div class="row" >
                                             <div class="col-md-6">
                                                 <label> Category </label>
                                                 <input type="text"   class="form-control">
                                             </div>
                                             <div class="col-md-6">
                                                 <label> Sub Category</label>
                                                 <input type="text"  class="form-control">
                                             </div>

                                         </div>
                                     </div>
                                 
                                     </div>
                                     <div class="well" style="background-color: #f9fcf9;  ">
                                         <div class="row"  >
                                           
                                             <div class="col-md-6">
                                                 <label> Dosage Form</label>
                                                 <input type="text" name="suppl_dosage" class="form-control">
                                             </div>
                                             <div class="col-md-6">
                                                 <label> ROA </label>
                                                 <input type="text" name="suppl_roa" class="form-control">
                                             </div>

                                         </div>
                                     </div>
                                     <div class="well" style="background-color: #f9fcf9;  ">
                                         <div class="row"  >
                                             <div class="col-md-6">
                                                 <label> Dosage </label>
                                                 <input type="text" name="suppl_usage" class="form-control">
                                             </div>
                                             <div class="col-md-6">
                                                 <div class="form-group label-floating">
                                                     <label class="control-label">
                                                     Reference</label>

                                                     <input type="text" name="suppl_ref" class="form-control">
                                                 </div>
                                             </div>

                                         </div>
                                     </div>
                                     <div class="well" style="background-color: #f9fcf9;  ">
                                         <div class="row"  >
                                            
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
                                     <button type="submit" name="add_suppl" class="btn btn-success pull-right"><i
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















 




<!-- modal for editing the Formulas -->


<div class="modal fade  " id="modalEdit_suppliments">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">

            <div class="container-fluid">
                <div class="row">
                    <div class="col-md-12">
                        <div class="card">
                            <div class="card-header" data-background-color="green">
                                <button type="button" class="close" data-dismiss="modal"
                                    aria-hidden="true">&times;</button>
                                <h4 class="title"> <b> Edit supplement</b></h4>
                            </div>
                            <div class="card-content">
                            <form method="post" enctype="multipart/form-data"
                                    action="../back_end/backend_suppliments.php">
                                <div id="content_edit_result_form_suppli">


                                </div>
                                <button type="submit" name="edit_suppl" class="btn btn-success pull-right"><i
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






