 

 <!-- modal for add single drug -->
 <div class="modal fade  " id="modalAdd_panacea">
     <div class="modal-dialog modal-lg">
         <div class="modal-content">

             <div class="container-fluid">
                 <div class="row">
                     <div class="col-md-12">
                         <div class="card">
                             <div class="card-header" data-background-color="green">
                                 <button type="button" class="close" data-dismiss="modal"
                                     aria-hidden="true">&times;</button>
                                 <h4 class="title"> <b> Add Panacea </b></h4>
                             </div>
                             <div class="card-content">
                                 <form method="post" enctype="multipart/form-data"
                                     action="../back_end/backend_anonymous_formulations.php">
                                     <div class="well" style="background-color: #f9fcf9;  ">
                                         <div class="row" id="suppliments_result">
                                             <div class="col-md-12">
                                                 <label> Anonymous Formulations / Penacea </label>
                                                 <input type="text"  name="penacea_name" class="form-control"
                                                      >
                                             </div>

                                         </div>
                                     </div>
                                     <div class="well" style="background-color: #f9fcf9;  ">
                                         <div class="row" id="suppliments_result">
                                             <div class="col-md-6">
                                                 <label> R O A </label>
                                                 <input type="text" name="penacea_roa" class="form-control">
                                             </div>
                                       
                                             <div class="col-md-6">
                                                 <label> Dosage Form  </label>
                                                 <input type="text"   name="penacea_dos_for" class="form-control">
                                             </div>
                                         </div>
                                     </div>
                                   
                                     <div class="well" style="background-color: #f9fcf9;  ">
                                         <div class="row" id="suppliments_result">
                                             <div class="col-md-6">
                                                 <label> Dosage   </label>
                                                 <input type="text" name="penacea_dos"  class="form-control">
                                             </div>
                                             <div class="col-md-6">
                                                 <label> Reference</label>
                                                 <input type="text" name="penacea_ref" class="form-control">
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
                                     <button type="submit" name="add_formulations" class="btn btn-success pull-right"><i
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


<div class="modal fade  " id="modalEdit_anoo_formula">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">

            <div class="container-fluid">
                <div class="row">
                    <div class="col-md-12">
                        <div class="card">
                            <div class="card-header" data-background-color="green">
                                <button type="button" class="close" data-dismiss="modal"
                                    aria-hidden="true">&times;</button>
                                <h4 class="title"> <b> Edit Panacea</b></h4>
                            </div>
                            <div class="card-content">
                            <form method="post" enctype="multipart/form-data"
                                    action="../back_end/backend_anonymous_formulations.php">
                                <div id="content_anony_form">


                                </div>
                                <button type="submit" name="edit_formulations" class="btn btn-success pull-right"><i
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






