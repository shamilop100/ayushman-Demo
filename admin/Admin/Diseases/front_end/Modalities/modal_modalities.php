 <?php

$query_select__Name= $con->prepare("SELECT DISTINCT name,id FROM modal___general ");
$query_select__Name->execute();
$result__Name= $query_select__Name->get_result();




// $query_select__mod_name= $con->prepare("SELECT DISTINCT modality,id FROM disease___modalities ");
// $query_select__mod_name->execute();
// $result__Name_mod= $query_select__mod_name->get_result();



$query_select__mod_singl_drug= $con->prepare("SELECT DISTINCT drug_Name,id FROM drug___single_drug ");
$query_select__mod_singl_drug->execute();
$result__Name_mod_single_= $query_select__mod_singl_drug->get_result();


$query_select__mod_singl_supplim= $con->prepare("SELECT DISTINCT name,id FROM suppliments___general ");
$query_select__mod_singl_supplim->execute();
$result__Name_mod_suppl= $query_select__mod_singl_supplim->get_result();

$query_select__mod_singl_for= $con->prepare("SELECT DISTINCT name,id FROM for___general ");
$query_select__mod_singl_for->execute();
$result__Name_mod_for= $query_select__mod_singl_for->get_result();


?>


 <!-- modal for add Modality -->
 <div class="modal fade  " id="modalAdd_modaliteis">
     <div class="modal-dialog modal-lg">
         <div class="modal-content">

             <div class="container-fluid">
                 <div class="row">
                     <div class="col-md-12">
                         <div class="card">
                             <div class="card-header" data-background-color="green">
                                 <button type="button" class="close" data-dismiss="modal"
                                     aria-hidden="true">&times;</button>
                                 <h4 class="title"> <b> Add Modalities </b></h4>
                             </div>
                             <div class="card-content">
                                 <form method="post" enctype="multipart/form-data"
                                     action="../back_end/backend_modalities.php">
                                     <div class="well" style="background-color: #f9fcf9;  ">
                                         <div class="row">
                                             <div class="col-md-6">
                                                 <label> Diseases </label>
                                                 <input type="text" class="form-control"
                                                     value="<?php echo $row_single_dis['name']; ?>" readonly>
                                             </div>
                                             <div class="col-md-6">
                                                 <label> Condition </label>
                                                 <input type="text" name="mod_condition" class="form-control">
                                             </div>

                                         </div>
                                     </div>
                                     <div class="well" style="background-color: #f9fcf9;  ">
                                         <div class="row">
                                             <div class="col-md-6">

                                                 <input type="button" checked onclick="change_select('input');"
                                                     id="chech_input" value="show">
                                                 <label> Modality [ Direct entry  ] </label>
                                                 <input type="text" name="mod_mod_name" class="form-control"
                                                     id="input_for_mod">
                                             </div>
                                             <div class="col-md-6"> <input type="button" value="show" id="chech_select"
                                                     onclick="change_select('select');">
                                                 <label> Modality [ select from saved ]</label>
                                                 <select class="form-control" onchange="change_modality(this.value);"
                                                     id="select_for_mod" disabled>
                                                     <option value="">Select Type</option>
                                                     <?php
												
                                                while($result_nme=mysqli_fetch_array($result__Name))
                                                {
                                                    $name=$result_nme['name'];
                                                 ?>

                                                     <option value="<?php echo $result_nme['name']; ?>">
                                                         <?php echo $name; ?>
                                                     </option>
                                                     <?php } ?>


                                                 </select>
                                             </div>

                                         </div>
                                     </div>
                                     <div id="change_section_modaltity">
                                         <div class="well" style="background-color: #f9fcf9;  ">

                                             <div class="row">
                                                 <div class="col-md-12">
                                                     <label> Modality Under </label>
                                                     <input type="text" class="form-control" name="mod_under">
                                                 </div>


                                             </div>

                                         </div>

                                     </div>
                                     <div class="well" style="background-color: #f9fcf9;  ">
                                         <div class="row">

                                             <div class="col-md-6">
                                                 <label> Procedures</label>
                                                 <input type="text" name="mod_procedures" class="form-control">
                                             </div>
                                             <div class="col-md-6">
                                                 <label> Reference </label>
                                                 <input type="text" name="mod_reference" class="form-control">
                                             </div>

                                         </div>
                                     </div>

                                     <div class="well" style="background-color: #f9fcf9;  ">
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
                                     <button type="submit" name="add_modality" class="btn btn-success pull-right"><i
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


 <div class="modal fade  " id="modalEdit_modality">
     <div class="modal-dialog modal-lg">
         <div class="modal-content">

             <div class="container-fluid">
                 <div class="row">
                     <div class="col-md-12">
                         <div class="card">
                             <div class="card-header" data-background-color="green">
                                 <button type="button" class="close" data-dismiss="modal"
                                     aria-hidden="true">&times;</button>
                                 <h4 class="title"> <b> Edit Modalities</b></h4>
                             </div>
                             <div class="card-content">
                                 <form method="post" enctype="multipart/form-data"
                                     action="../back_end/backend_modalities.php">
                                     <div id="content_edit_result_form_modal">


                                     </div>
                                     <button type="submit" name="edit_mod" class="btn btn-success pull-right"><i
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





 <!-- modal for add Medicine USed -->
 <div class="modal fade  " id="modalAdd_medicineUsed">
     <div class="modal-dialog modal-lg">
         <div class="modal-content">

             <div class="container-fluid">
                 <div class="row">
                     <div class="col-md-12">
                         <div class="card">
                             <div class="card-header" data-background-color="green">
                                 <button type="button" class="close" data-dismiss="modal"
                                     aria-hidden="true">&times;</button>
                                 <h4 class="title"> <b> Add Medicine Used </b></h4>
                             </div>
                             <div class="card-content">
                                 <form method="post" enctype="multipart/form-data"
                                     action="../back_end/backend_modalities.php">
                                     <div class="well" style="background-color: #f9fcf9;  ">
                                         <div class="row">
                                             <div class="col-md-12">
                                                 <label> Modality </label>
                                                 <input type="text" class="form-control" id="select_for_mod_med_refs">


                                                 <input type="hidden" id="select_for_mod_med_ref"
                                                     name="select_for_mod_med">
                                             </div>


                                         </div>
                                     </div>
                                     <div class="well" style="background-color: #f9fcf9;">
                                         <div class="row">
                                             <div class="col-md-12">
                                                 <div><br>
                                                     <label> Type </label>

                                                     <select name="type_content" id="type" class="form-control"
                                                         onchange="getTypeDetailsss(this.value)" required="">
                                                         <option value="">Select Type</option>
                                                         <option value="0">Single Drug</option>
                                                         <option value="1">Supplement</option>
                                                         <option value="2">Formula</option>
                                                         <option value="3">Other</option>
                                                     </select>

                                                 </div>
                                             </div>

                                         </div>

                                     </div>

                                     <!-- single drug -->
                                     <div class="well" style="background-color: #f9fcf9; display: none;"
                                         id="single_drug">
                                         <div class="row">
                                             <div class="col-md-6">
                                                 <div><br>
                                                     <label> Single Drug </label>

                                                     <select class="form-control" name="select_for_mod_med_single_drug">
                                                         <option value="">Select Single Drug</option>
                                                         <?php
												
                                                while($result_nme=mysqli_fetch_array($result__Name_mod_single_))
                                                {
                                                    $name=$result_nme['drug_Name'];
                                                 ?>

                                                         <option value="<?php echo $result_nme['id']; ?>">
                                                             <?php echo $name; ?>
                                                         </option>
                                                         <?php } ?>


                                                     </select>

                                                 </div>
                                             </div>
                                             <div class="col-md-6">
                                                 <label> Part Used</label>
                                                 <input type="text" class="form-control" name="mod_part_used">
                                             </div>
                                         </div>

                                     </div>

                                     <!-- Suppliments-->
                                     <div class="well" style="background-color: #f9fcf9; display: none;"
                                         id="suppliments">
                                         <div class="row">
                                             <div class="col-md-12">
                                                 <div><br>
                                                     <label>Suppliments</label>

                                                     <select class="form-control" name="select_for_mod_med_suppli">
                                                         <option value="">Select Suppliments</option>
                                                         <?php
												
                                                while($result_nme=mysqli_fetch_array($result__Name_mod_suppl))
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

                                     </div>
                                     <!-- Formulas-->
                                     <div id="Formula" style="  display: none;">
                                         <div class="well" style="background-color: #f9fcf9;  ">
                                             <div class="row">
                                                 <div class="col-md-12">
                                                     <div><br>
                                                         <label>Formulas</label>

                                                         <select class="form-control" name="select_for_mod_med_form"
                                                             onchange="change_formulas(this.value)">
                                                             <option value="">Select Formulas</option>
                                                             <?php
												
                                                while($result_nme=mysqli_fetch_array($result__Name_mod_for))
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

                                         </div>
                                         <div class="well" style="background-color: #f9fcf9;  " id="change_formulasSom">
                                             <div class="row">
                                                 <div class="col-md-12">
                                                     <label> S O M </label>
                                                     <input type="text" class="form-control" name="mod_som">
                                                 </div>
                                             </div>
                                         </div>
                                     </div>

                                     <!-- other -->
                                     <div class="well" style="background-color: #f9fcf9; display: none; "
                                         id="change_other">
                                         <div class="row">
                                             <div class="col-md-12">
                                                 <label>Medicine Used </label>
                                                 <input type="text" class="form-control" name="mod_med_used">
                                             </div>
                                         </div>
                                     </div>
                                     <div class="well" style="background-color: #f9fcf9;  ">
                                         <div class="row">

                                             <div class="col-md-6">
                                                 <label> Dosage Form </label>
                                                 <input type="text" name="mod_dosage_under" class="form-control">
                                             </div>
                                             <div class="col-md-6">
                                                 <label> Dosage </label>
                                                 <input type="text" name="mod_som_dosag" class="form-control">
                                             </div>

                                         </div>
                                     </div>


                                     <!---------------------	section 	for notes ---------------------------->
                                     <?php include 'modal_without_form.php';  ?>

                                     <!---------------------	section 	for notes  end---------------------------->
                                     <button type="submit" name="add_modality_medicine_used"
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










 <!-- modal for Showing Medicine Used -->


 <div class="modal fade  " id="modal_show_medicine">
     <div class="modal-dialog modal-dialog-full-width">
         <div class="modal-content">

             <div class="container-fluid">
                 <div class="row">
                     <div class="col-md-12">
                         <div class="card">
                             <div class="card-header" data-background-color="green">
                                 <button type="button" class="close" data-dismiss="modal"
                                     aria-hidden="true">&times;</button>
                                 <h4 class="title"> <b> Medicine Used</b></h4>
                             </div>
                             <div class="card-content">

                                 <div id="show_medicine_used">


                                 </div>


                             </div>

                         </div>
                     </div>
                 </div>
             </div>
         </div>
     </div>
 </div>




 <!-- modal for  Edit  Medicine Used -->


 <div class="modal fade  " id="modal_edit_medicine_used">
     <div class="modal-dialog modal-lg">
         <div class="modal-content">

             <div class="container-fluid">
                 <div class="row">
                     <div class="col-md-12">
                         <div class="card">
                             <div class="card-header" data-background-color="green">
                                 <button type="button" class="close" data-dismiss="modal"
                                     aria-hidden="true">&times;</button>
                                 <h4 class="title"> <b> Medicine Used</b></h4>
                             </div>
                             <form method="post" enctype="multipart/form-data"
                                 action="../back_end/backend_modalities.php">
                                 <div class="card-content" id="card-content">

                                     <div id="modal_edit_medicine_useds">


                                     </div>


                                 </div>
                                 <button type="submit" name="edit_medicine_used" class="btn btn-success pull-right"><i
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