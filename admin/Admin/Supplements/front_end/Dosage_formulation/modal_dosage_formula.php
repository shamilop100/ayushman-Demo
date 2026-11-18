<!-- modal for adding doasge -->



<div class="modal fade modal-drug" id="modalAdd_dosage_formulations">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">

            <div class="container-fluid">
                <div class="row">
                    <div class="col-md-12">
                        <div class="card">
                            <div class="card-header" data-background-color="green">
                                <button type="button" class="close" data-dismiss="modal"
                                    aria-hidden="true">&times;</button>
                                <h4 class="title"> <b> Add dosage Forms </b></h4>
                            </div>
                            <div class="card-content">
                                <form method="post" enctype="multipart/form-data"
                                    action="../back_end/backend_dosage_form_formula.php">



                                    <div class="well" style="background-color: #f9fcf9;">
                                        <div class="row">
                                            <div class="col-md-12">
                                                <div><br>
                                                    <label>Formulation Name</label>


<select class="form-control" name="formulation_name" required>
<option value="">Select Formula Name</option>
 <?php
													$qry2_name=mysqli_query($con, "SELECT DISTINCT name	 FROM for___general ");
													while($rw2_name=mysqli_fetch_array($qry2_name))
													{
														$name=$rw2_name['name'];
													?>
                                                        <option value="<?php echo $name; ?>" >  <?php echo $name; ?></option>
                                                        <?php } ?>
</select>

                                                  
                                                  
                                                </div>
                                            </div>

                                        </div>
                                    </div>








                                
                            </div>
                        </div>

                        <button type="submit" name="btn_Add_dosage_form" class="btn btn-success pull-right"><i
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









 