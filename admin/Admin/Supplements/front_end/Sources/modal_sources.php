<!-- modal for adding sources -->



<div class="modal fade modal-drug" id="modalAdd_sources">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">

            <div class="container-fluid">
                <div class="row">
                    <div class="col-md-12">
                        <div class="card">
                            <div class="card-header" data-background-color="green">
                                <button type="button" class="close" data-dismiss="modal"
                                    aria-hidden="true">&times;</button>
                                <h4 class="title"> <b> Add  Source </b></h4>
                            </div>
                            <div class="card-content">
                                <form method="post" enctype="multipart/form-data"
                                    action="../back_end/backend_sources.php">



                                    <div class="well" style="background-color: #f9fcf9;">
                                    <div class="row">
                                            <div class="col-md-12">
                                                <div><br>
                                                    <label>Name</label>




                                                    <input type="text" 
                                                        name="sources_name" class="form-control" list="sources_name">
                                                    <datalist id="sources_name">
                                                        <?php
													$qry2_name=mysqli_query($con, "SELECT DISTINCT name	 FROM suppliments___sources ");
													while($rw2_name=mysqli_fetch_array($qry2_name))
													{
														$name=$rw2_name['name'];
													?>
                                                        <option value="<?php echo $name; ?>" />
                                                        <?php } ?>
                                                    </datalist>
                                                </div>
                                            </div>

                                        </div>
</div>
 

                                
                                   
                                    
                              
                                 
                                 
                                    <div class="well" style="background-color: #f9fcf9;">
                                        <div class="row">
                                            <div class="col-md-6">
                                                <div><br>
                                                    <label>Strength / Serving size</label>




                                                    <input type="text"  
                                                        name="sources_strength" class="form-control">

                                                </div>
                                            </div>

                                     
                                      
                                            <div class="col-md-6">
                                                <div><br>
                                                    <label>Quantity</label>




                                                    <input type="text"  
                                                        name="sources_quantity" class="form-control">

                                                </div>
                                            </div>
                                            </div>
                                        </div>
                                  
                                    <!---------------------	section 	for notes ---------------------------->
                                    <?php include 'modal_without_form_suppliments.php';  ?>

                                    <!---------------------	section 	for notes  end---------------------------->
                            </div>
                            </div>

                            <button type="submit" name="btn_Add_sources"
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










<!-- modal for editing sources detailes -->








<div class="modal fade modal-drug" id="modalEdit_sources">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">

            <div class="container-fluid">
                <div class="row">
                    <div class="col-md-12">
                        <div class="card">
                            <div class="card-header" data-background-color="green">
                                <button type="button" class="close" data-dismiss="modal"
                                    aria-hidden="true">&times;</button>
                                <h4 class="title"> <b> Edit Sources</b></h4>
                            </div>
                            <div class="card-content">
                                <form method="post" enctype="multipart/form-data"
                                    action="../back_end/backend_sources.php">

                                    <div id="modalEdit_sources1">


                                    </div>



                                    <button type="submit" name="edit_sources"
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