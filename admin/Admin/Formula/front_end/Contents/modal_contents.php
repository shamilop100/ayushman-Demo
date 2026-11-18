<!-- modal for add reference -->

<div class="modal fade  " id="modal_addRef">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">

            <div class="container-fluid">
                <div class="row">
                    <div class="col-md-12">
                        <div class="card">
                            <div class="card-header" data-background-color="green">
                                <button type="button" class="close" data-dismiss="modal"
                                    aria-hidden="true">&times;</button>
                                <h4 class="title"> <b> Add Reference </b></h4>
                            </div>
                            <div class="card-content">
                                <form method="post" enctype="multipart/form-data"
                                    action="../back_end/backend_contents.php">
                                    <div class="well" style="background-color: #f9fcf9;">
                                        <div class="row">
                                            <div class="col-md-12">
                                                <div><br>
                                                    <label> Reference </label>

                                                    <input type="text" name="reference" class="form-control "></input>

                                                </div>
                                            </div>

                                        </div>

                                    </div>

                                    <div class="well" style="background-color: #f9fcf9;">
                                        <div class="row">
                                            <div class="col-md-12">
                                                <div><br>
                                                    <label> Description </label>

                                                    <textarea type="text" name="ref_descrition"
                                                        class="form-control "></textarea>

                                                </div>
                                            </div>

                                        </div>

                                    </div>
                                    <button type="submit" name="add_reference" class="btn btn-success pull-right"><i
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




<!-- modal for show reference -->




<div class="modal fade modal-drug" id="modal_show_referenece">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">

            <div class="container-fluid">
                <div class="row">
                    <div class="col-md-12">
                        <div class="card">
                            <div class="card-header" data-background-color="green">
                                <button type="button" class="close" data-dismiss="modal"
                                    aria-hidden="true">&times;</button>
                                <h4 class="title"> <b> Referenece </b></h4>
                            </div>
                            <div class="card-content">

                                <div id="content_result">


                                </div>






                            </div>

                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>








<!-- modal for add Condentes -->



<!-- selecting php for data list Drug Names -->

<?php

// Common Names
$query_select_common_name= $con->prepare("SELECT DISTINCT name FROM drug___single_drug_names where language=0");
$query_select_common_name->execute();
$result_common_name= $query_select_common_name->get_result();


// Scientific Names
$query_select_Scientific_name= $con->prepare("SELECT DISTINCT name FROM drug___single_drug_names where language=1");
$query_select_Scientific_name->execute();
$result_Scientific_name= $query_select_Scientific_name->get_result();


// Sanskrit  Names
$query_select_Sanskrit_name= $con->prepare("SELECT DISTINCT name FROM drug___single_drug_names where language=2");
$query_select_Sanskrit_name->execute();
$result_Sanskrit_name= $query_select_Sanskrit_name->get_result();


// Hindi  Names
$query_select_Hindi_name= $con->prepare("SELECT DISTINCT name FROM drug___single_drug_names where language=3");
$query_select_Hindi_name->execute();
$result_Hindi_name= $query_select_Hindi_name->get_result();


// Urdu  Names
$query_select_Urdu_name= $con->prepare("SELECT DISTINCT name FROM drug___single_drug_names where language=4");
$query_select_Urdu_name->execute();
$result_Urdu_name= $query_select_Urdu_name->get_result();


// Tamil  Names
$query_select_Tamil_name= $con->prepare("SELECT DISTINCT name FROM drug___single_drug_names where language=5");
$query_select_Tamil_name->execute();
$result_Tamil_name= $query_select_Tamil_name->get_result();


// Malayalam  Names
$query_select_Malayalam_name= $con->prepare("SELECT DISTINCT name FROM drug___single_drug_names where language=6");
$query_select_Malayalam_name->execute();
$result_Malayalam_name= $query_select_Malayalam_name->get_result();

?>

<!-- selecting php for data list in Suppliments -->

<?php


// suppliment name
$query_select_suppliment_name= $con->prepare("SELECT DISTINCT name FROM suppliments___general ");
$query_select_suppliment_name->execute();
$result_suppliment_name= $query_select_suppliment_name->get_result();

?>


<!-- selecting php for formula -->


<?php


// suppliment name
$query_select_formula_name= $con->prepare("SELECT DISTINCT name FROM for___general ");
$query_select_formula_name->execute();
$result_formulat_name= $query_select_formula_name->get_result();

?>



<div class="modal fade  " id="modalAdd_condent">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">

            <div class="container-fluid">
                <div class="row">
                    <div class="col-md-12">
                        <div class="card">
                            <div class="card-header" data-background-color="green">
                                <button type="button" class="close" data-dismiss="modal"
                                    aria-hidden="true">&times;</button>
                                <h4 class="title"> <b> Add Contents </b></h4>
                            </div>
                            <div class="card-content">
                                <form method="post" enctype="multipart/form-data"
                                    action="../back_end/backend_contents.php">
                                    <div class="well" style="background-color: #f9fcf9;">
                                        <div class="row">
                                            <div class="col-md-12">
                                                <div><br>
                                                    <label> Type </label>

                                                    <select name="type_content" id="type" class="form-control"
                                                        onchange="getTypeDetails(this.value)" required="">
                                                        <option value="">Select Type</option>
                                                        <option value="0">Single Drug</option>
                                                        <option value="1">Supplement</option>
                                                        <option value="2">Formula</option>
                                                    </select>

                                                </div>
                                            </div>

                                        </div>

                                    </div>


                                    <!-- single drug  -->
                                    <div class="well" style="background-color: #f9fcf9; display: none;"
                                        id="single_drug">
                                        <div class="row">


                                            <!-- common name -->
                                            <div class="col-md-3">
                                                <div><br>
                                                    <label> Common Name </label>

                                                    <input type="text" name="common_name_drug" class="form-control"
                                                        list="name_common" autocomplete="off" id="common_name"
                                                        onchange="set_drugNames('common_name', this.value);">
                                                    <datalist id="name_common">
                                                        <?php
												
                                                while($result_common=mysqli_fetch_array($result_common_name))
                                                {
                                                    $common_name=$result_common['name'];
                                                 ?>

                                                        <option value="<?php echo $common_name; ?>" />
                                                        <?php } ?>



                                                    </datalist>

                                                </div>
                                            </div>

                                            <!-- Scientific Name  -->

                                            <div class="col-md-3">
                                                <div><br>
                                                    <label> Scientific Name </label>




                                                    <input type="text" name="Scientific_name_drug" class="form-control"
                                                        list="name_Scientific" autocomplete="off" id="scientific_name"
                                                        onchange="set_drugNames('scientific_name', this.value);">
                                                    <datalist id="name_Scientific">
                                                        <?php
												
                                                while($result_Scientific=mysqli_fetch_array($result_Scientific_name))
                                                {
                                                    $Scientific=$result_Scientific['name'];
                                                 ?>

                                                        <option value="<?php echo $Scientific; ?>" />
                                                        <?php } ?>





                                                </div>
                                            </div>


                                            <!-- Sanskrit  Name  -->

                                            <div class="col-md-3">
                                                <div><br>
                                                    <label> Sanskrit Name </label>

                                                    <input type="text" name="Sanskrit_name_drug" class="form-control"
                                                        list="name_Sanskrit" autocomplete="off" id="Sanskrit_name"
                                                        onchange="set_drugNames('Sanskrit_name', this.value);">
                                                    <datalist id="name_Sanskrit">
                                                        <?php
												
                                                while($result_Sanskrit=mysqli_fetch_array($result_Sanskrit_name))
                                                {
                                                    $Sanskrit=$result_Sanskrit['name'];
                                                 ?>

                                                        <option value="<?php echo $Sanskrit; ?>" />
                                                        <?php } ?>



                                                    </datalist>

                                                </div>
                                            </div>


                                            <!-- Hindi   Name  -->

                                            <div class="col-md-3">
                                                <div><br>
                                                    <label> Hindi Name </label>

                                                    <input type="text" name="Hindi_name_drug" class="form-control"
                                                        list="name_Hindi" autocomplete="off" id="Hindi_name"
                                                        onchange="set_drugNames('Hindi_name', this.value);">
                                                    <datalist id="name_Hindi">
                                                        <?php
												
                                                while($result_Hindi=mysqli_fetch_array($result_Hindi_name))
                                                {
                                                    $Hindi=$result_Hindi['name'];
                                                 ?>

                                                        <option value="<?php echo $Hindi; ?>" />
                                                        <?php } ?>



                                                    </datalist>

                                                </div>
                                            </div>


                                            <!-- Urdu    Name  -->

                                            <div class="col-md-3">
                                                <div><br>
                                                    <label> Urdu Name </label>

                                                    <input type="text" name="Urdu_name_drug" class="form-control"
                                                        list="name_Urdu" autocomplete="off" id="Urdu_name"
                                                        onchange="set_drugNames('Urdu_name', this.value);">
                                                    <datalist id="name_Urdu">
                                                        <?php
												
                                                while($result_Urdu=mysqli_fetch_array($result_Urdu_name))
                                                {
                                                    $Urdu=$result_Urdu['name'];
                                                 ?>

                                                        <option value="<?php echo $Urdu; ?>" />
                                                        <?php } ?>



                                                    </datalist>

                                                </div>
                                            </div>

                                            <!-- Tamil     Name  -->

                                            <div class="col-md-3">
                                                <div><br>
                                                    <label> Tamil Name </label>

                                                    <input type="text" name="Tamil_name_drug" class="form-control"
                                                        list="name_Tamil" autocomplete="off" id="Tamil_name"
                                                        onchange="set_drugNames('Tamil_name', this.value);">
                                                    <datalist id="name_Tamil">
                                                        <?php
												
                                                while($result_Tamil=mysqli_fetch_array($result_Tamil_name))
                                                {
                                                    $Tamil=$result_Tamil['name'];
                                                 ?>

                                                        <option value="<?php echo $Tamil; ?>" />
                                                        <?php } ?>



                                                    </datalist>

                                                </div>
                                            </div>

                                            <!-- Malayalam      Name  -->

                                            <div class="col-md-3">
                                                <div><br>
                                                    <label> Malayalam Name </label>

                                                    <input type="text" name="Malayalam_name_drug" class="form-control"
                                                        list="name_Malayalam" autocomplete="off" id="Malayalam_name"
                                                        onchange="set_drugNames('Malayalam_name', this.value);">
                                                    <datalist id="name_Malayalam">
                                                        <?php
												
                                                while($result_Malayalam=mysqli_fetch_array($result_Malayalam_name))
                                                {
                                                    $Malayalam=$result_Malayalam['name'];
                                                 ?>

                                                        <option value="<?php echo $Malayalam; ?>" />
                                                        <?php } ?>



                                                    </datalist>

                                                </div>
                                            </div>

                                        </div>

                                        <br>
                                        <div class="row" id="drug_name_result">
                                            <div class="col-md-12">
                                                <label> Drug Name </label>
                                                <input type="text" name="drug_name_drug" class="form-control"
                                                    autocomplete="off" readonly>
                                            </div>
                                        </div>
                                        <br> <br>
                                        <div class="row">
                                            <div class="col-md-12">
                                                <label> Part Used </label>
                                                <input type="text" name="part_used_drug" class="form-control"
                                                     >
                                            </div>
                                        </div>



                                    </div>
                                    <div class="well" style="background-color: #f9fcf9; display: none;"
                                        id="suppliments">
                                        <div class="row">
                                            <div class="col-md-12">
                                                <label> Suppliment Name </label>


                                                <input type="text" name="Suppliment_name_suppliments"
                                                    class="form-control" list="name_suppliment" autocomplete="off"
                                                    id="common_name" onchange="change_suppliments(this.value);">
                                                <datalist id="name_suppliment">
                                                    <?php
												
                                                while($result_suppliment=mysqli_fetch_array($result_suppliment_name))
                                                {
                                                    $suppl_name=$result_suppliment['name'];
                                                 ?>

                                                    <option value="<?php echo $suppl_name; ?>" />
                                                    <?php } ?>



                                                </datalist>


                                            </div>

                                        </div>
                                        <div class="row" id="suppliments_result">
                                            <div class="col-md-6">
                                                <label> Category </label>
                                                <input type="text" name="Category_suppliments" class="form-control"
                                                    autocomplete="off" readonly>
                                            </div>
                                            <div class="col-md-6">
                                                <label> Sub Category </label>
                                                <input type="text" name="sub_category_suppliments" class="form-control"
                                                    autocomplete="off" readonly>
                                            </div>
                                        </div>
                                    </div>


                                    <div class="well" style="background-color: #f9fcf9; display: none;" id="Formula">
                                        <div class="row">
                                            <div class="col-md-12">
                                                <label> Formula Name </label>


                                                <input type="text" name="name_formula" class="form-control"
                                                    list="formula_name" autocomplete="off" id="name_formula"
                                                    onchange="change_formula(this.value);">
                                                <datalist id="formula_name">
                                                    <?php
												
                                                while($result_formula=mysqli_fetch_array($result_formulat_name))
                                                {
                                                    $formula_name=$result_formula['name'];
                                                 ?>

                                                    <option value="<?php echo $formula_name; ?>" />
                                                    <?php } ?>



                                                </datalist>

                                            </div>

                                        </div>



                                        <div class="row" id="formula_result">
                                            <div class="col-md-6">
                                                <label>Category </label>
                                                <input type="text" name="category_name_formula" class="form-control"
                                                    autocomplete="off" readonly>
                                            </div>
                                            <div class="col-md-6">
                                                <label>Sub Category </label>
                                                <input type="text" name="sub_category_name_formula" class="form-control"
                                                    autocomplete="off" readonly>
                                            </div>

                                        </div>

                                    </div>

                                    <div class="well" style="background-color: #f9fcf9; ">
                                        <div class="row">
                                            <div class="col-md-12">
                                                <label> Form Used </label>
                                                <input type="text" name="form_used_content" class="form-control"
                                                     >
                                            </div>
                                        </div>
                                    </div>

                                    <div class="well" style="background-color: #f9fcf9; ">
                                        <div class="row">
                                            <div class="col-md-6">
                                                <label> Quantity </label>
                                                <input type="text" name="quantity_content" class="form-control"
                                                   >
                                            </div>
                                            <div class="col-md-6" id="legal_status_result">
                                                <label> Legal Status </label>


                                                <select name="legalStatus_content" class="form-control"
                                                    id="legalStatus_content">
                                                    <option value="0">No Legal Status</option>
                                                </select>
                                            </div>
                                        </div>
                                    </div>
                                    <!---------------------	section 	for notes ---------------------------->
                                    <?php include 'modal_without_form.php';  ?>

                                    <!---------------------	section 	for notes  end---------------------------->
                                    <button type="submit" name="add_contents" class="btn btn-success pull-right"><i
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










<!-- modal for editing the content -->


<div class="modal fade  " id="modalEdit_condent">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">

            <div class="container-fluid">
                <div class="row">
                    <div class="col-md-12">
                        <div class="card">
                            <div class="card-header" data-background-color="green">
                                <button type="button" class="close" data-dismiss="modal"
                                    aria-hidden="true">&times;</button>
                                <h4 class="title"> <b> Edit Contents </b></h4>
                            </div>
                            <div class="card-content">
                            <form method="post" enctype="multipart/form-data"
                                    action="../back_end/backend_contents.php">
                                <div id="content_edit_result">


                                </div>
                                <button type="submit" name="edit_contents_form" class="btn btn-success pull-right"><i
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