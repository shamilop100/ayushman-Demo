<!-- add Experimental Pharmacology -->

<?php 

$query_select_main_heading = $con->prepare("SELECT DISTINCT main_heading FROM disease___diet_life_cycle ");
$query_select_main_heading->execute();
$result_main_heading = $query_select_main_heading->get_result();
$main_heading='<input list=\'experimental_main_heading\' class="form-control" name="main_heading" ><datalist id="experimental_main_heading">';
 while($row_main_heading= $result_main_heading->fetch_assoc()) { 

 $option = '<option>'. $row_main_heading['main_heading'].'</option>';
 $main_heading = $main_heading.$option;

 }
$main_heading = $main_heading.'</datalist>'; 

 

echo create_modal_for_pharmacho("modalAdd_diet_and_lyf",$Diseases_id,"disease___diet_life_cycle","DIET AND LIFESTYLE","btn_add_diet","backend_diet_and_lifestyle",$main_heading,"Diet & Lifestyle Notes"); ?>



 



<!-- modal for showing other names or general names on content table in icon click -->


<div class="modal fade modal-drug" id="modalAdd_diet_and_lyf_table">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">

            <div class="container-fluid">
                <div class="row">
                    <div class="col-md-12">
                        <div class="card">
                            <div class="card-header" data-background-color="green">
                                <button type="button" class="close" data-dismiss="modal"
                                    aria-hidden="true">&times;</button>
                                <h4 class="title"> <b> Diet & Lifestyle </b></h4>
                            </div>
                            <div class="card-content">
                            <form method="post" enctype="multipart/form-data"
                                     action="../back_end/backend_diet_and_lifestyle.php">
                                <div class="well" style="background-color: #f9fcf9;">
                                    <div class="row">
                                        <div class="col-md-12">
                                            <div class="form-group">
                                                <label class="control-label">Type</label>
                                                <select id="type" name="life_type" class="form-control">
                                                    <option value="">Select Type</option>
                                                    <option value="0">Diet</option>
                                                    <option value="1">Lifestyle</option>
                                                </select>
                                                <span class="material-input"></span></div>
                                        </div>
                                    </div>
                                </div>

                                <div class="well" style="background-color: #f9fcf9;">
                                    <div class="row">
                                        <div class="col-md-12">
                                            <div class="form-group">
                                                <label class="control-label">Home Remedy</label>
                                                <input type="text" name="life_remedy" class="form-control">
                                                </span></div>
                                        </div>
                                    </div>
                                </div>

                                <div class="well" style="background-color: #f9fcf9;">
                                    <div class="row">
                                        <div class="col-md-12">
                                            <div class="form-group">
                                                <label class="control-label">Status</label>
                                                <input type="text" name="life_status" class="form-control">
                                                </span></div>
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
                                <button type="submit" name="add_diet_table" class="btn btn-success pull-right"><i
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





<!-- modal for editing the Diet & Lifestyle -->


<div class="modal fade  " id="modalEdit_diet">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">

            <div class="container-fluid">
                <div class="row">
                    <div class="col-md-12">
                        <div class="card">
                            <div class="card-header" data-background-color="green">
                                <button type="button" class="close" data-dismiss="modal"
                                    aria-hidden="true">&times;</button>
                                <h4 class="title"> <b> Edit Diet & Lifestyle </b></h4>
                            </div>
                            <div class="card-content">
                            <form method="post" enctype="multipart/form-data"
                                    action="../back_end/backend_diet_and_lifestyle.php">
                                <div id="modalEdit_diet_res">


                                </div>
                                <button type="submit" name="edit_deit_table" class="btn btn-success pull-right"><i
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
