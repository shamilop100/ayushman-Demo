 <!-- modal for add modern med -->
 <div class="modal fade  " id="modalAdd_modern_med">
     <div class="modal-dialog modal-lg">
         <div class="modal-content">

             <div class="container-fluid">
                 <div class="row">
                     <div class="col-md-12">
                         <div class="card">
                             <div class="card-header" data-background-color="green">
                                 <button type="button" class="close" data-dismiss="modal"
                                     aria-hidden="true">&times;</button>
                                 <h4 class="title"> <b> Add Modern Medicine </b></h4>
                             </div>
                             <div class="card-content">
                                 <form method="post" enctype="multipart/form-data"
                                     action="../back_end/backend_modern_med.php">
                                     <div class="well" style="background-color: #f9fcf9;  ">
                                         <div class="row" id="suppliments_result">
                                             <div class="col-md-12">
                                                 <label> Diseases </label>
                                                 <input type="text" class="form-control"
                                                     value="<?php echo $row_single_dis['name']; ?>" readonly>
                                             </div>

                                         </div>
                                     </div>
                                     <div class="well" style="background-color: #f9fcf9;  ">
                                         <div class="row">
                                             <div class="col-md-6">
                                                 <label> Diseases Condition </label>
                                                 <input type="text" name="modern_dis_con" class="form-control">
                                             </div>
                                             <div class="col-md-6">
                                                 <label> Category </label>
                                                 <input type="text" name="modern_cat" class="form-control">
                                             </div>


                                         </div>
                                     </div>
                                     <div class="well" style="background-color: #f9fcf9;  ">
                                         <div class="row">
                                             <div class="col-md-6">
                                                 <label> Theraputic Class </label>
                                                 <input type="text" name="modern_ther" class="form-control">
                                             </div>

                                             <div class="col-md-6">
                                                 <label> Generic Name </label>
                                                 <input type="text" name="modern_genme" class="form-control">
                                             </div>
                                         </div>
                                     </div>

                                     <div class="well" style="background-color: #f9fcf9;  ">
                                         <div class="row">
                                             <div class="col-md-6">
                                                 <label> Dosage </label>
                                                 <input type="text" name="modern_dosag" class="form-control">
                                             </div>
                                             <div class="col-md-6">
                                                 <label> Dosage Form</label>
                                                 <input type="text" name="modern_dos_form" class="form-control">
                                             </div>

                                         </div>
                                     </div>


                                     <div class="well" style="background-color: #f9fcf9;  ">
                                         <div class="row">
                                             <div class="col-md-6">
                                                 <label> R O A </label>
                                                 <input type="text" name="modern_roa" class="form-control">
                                             </div>
                                             <div class="col-md-6">
                                                 <label> Legal Status</label>
                                                 <input type="text" name="modern_legal_sta" class="form-control">
                                             </div>

                                         </div>
                                     </div>


                                     <!---------------------	section 	for notes ---------------------------->
                                     <?php include 'modal_without_form.php';  ?>

                                     <!---------------------	section 	for notes  end---------------------------->
                                     <button type="submit" name="add_modern" class="btn btn-success pull-right"><i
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


 <div class="modal fade  " id="modalEdit_modern_med">
     <div class="modal-dialog modal-lg">
         <div class="modal-content">

             <div class="container-fluid">
                 <div class="row">
                     <div class="col-md-12">
                         <div class="card">
                             <div class="card-header" data-background-color="green">
                                 <button type="button" class="close" data-dismiss="modal"
                                     aria-hidden="true">&times;</button>
                                 <h4 class="title"> <b> Edit Modern Medicine</b></h4>
                             </div>
                             <div class="card-content">
                                 <form method="post" enctype="multipart/form-data"
                                     action="../back_end/backend_modern_med.php">
                                     <div id="modalEdit_modern_med_result">


                                     </div>
                                     <button type="submit" name="edit_mode"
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