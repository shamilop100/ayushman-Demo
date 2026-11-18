

<div class="row" id="general">
    <div class="col-md-12">
        <div class="card">
            <div class="card-header" data-background-color="green">

                <h2 class="title"><b><?php echo $row_formula['name']; ?></b></h2>

            </div>


            <div class="card-content col-md-4">
                <div class="row" style="padding-left:15px; padding-right:15px">
                    <div class="col-md-12">

                        <img src="<?php echo $row_formula['image']; ?>" width=100% />



                    </div>

                </div>
                <br>


                <div align="right">
                    <a style="color:black; cursor: pointer;" data-toggle="modal"
                        data-target="#edit_moadl_common_detalies"><b>Edit<i class='fa fa-edit'
                                style=' font-size: 1em;'></i></b></a>

                </div>
                <hr>
            </div>


            <div class="card-content col-md-8">
                <table class="table" width="100%" cellspacing="0">
                    <tbody>

                        <!--						row for Other Names-->
                        <tr>
                            <td width="30%"> <b>
                                    <font color="green">Other Names</font>
                                </b></td>
                            <td>:</td>
                            <td align="right"><?php

 
$qry0 = mysqli_query($con, "SELECT other_names,id FROM for___other_name WHERE  for_id='$formula_id'");
while ($row0 = mysqli_fetch_array($qry0)) {
$name=$row0['other_names'];

   
    if ($name != "") {
        echo $name;
        ?>
                                &nbsp;&nbsp;&nbsp;
                                <a onclick="return confirm('Are you sure?')"
                                    href="../back_end/backend_general_formula.php?del_id=<?php echo $row0['id']; ?>"
                                    style="text-align: left; "><i class='fa fa-trash' style='color:red'></i></a> <br />
                                <?php

    }
}
?>

                            </td>
                            <td><a data-toggle="modal" data-target="#modalAddother_Names">
                                    <i class='fa fa-plus' style='color:green ; cursor: pointer;'></i>

                                </a></td>
                        </tr>


                        <!--						row for Category-->
                        <tr>
                            <td><b>
                                    <font color="green">Category</font>
                                </b></td>
                            <td>:</td>
                            <td align="right"><b><?php echo $row_formula['category']; ?></b>

                            </td>
                            <td> </td>
                        </tr>
                      
                        <!--						row for      Sub-Category/System of Medicine-->
                        <tr>
                            <td><b>
                                    <font color="green">Sub-Category/System of Medicine</font>
                                </b></td>
                            <td>:</td>
                            <td align="right"><b><?php echo $row_formula['sub_category']; ?></b>

                            </td>
                            <td> </td>
                        </tr>
                     
                        <!--						row for      Division-->
                        <tr>
                            <td><b>
                                    <font color="green">Division ( Classical / Proprietary)</font>
                                </b></td>
                            <td>:</td>
                            <td align="right"><b><?php echo $row_formula['division']; ?></b>

                            </td>
                            <td> </td>
                        </tr>
                        <!--						row for      Dosage Form System Of Medicine-->
                        <tr>
                            <td><b>
                                    <font color="green">Dosage Form System Of Medicine</font>
                                </b></td>
                            <td>:</td>
                            <td align="right"><b><?php echo $row_formula['dosage_form']; ?></b>

                            </td>
                            <td> </td>
                        </tr>
                         <!--						row for      Dosage Form Under-->
                         <tr>
                            <td><b>
                                    <font color="green">Dosage Form Under</font>
                                </b></td>
                            <td>:</td>
                            <td align="right"><b><?php echo $row_formula['dosage_form_under']; ?></b>

                            </td>
                            <td> </td>
                        </tr>

                    </tbody>
                </table>
            </div>

            <!--			php for selecting the general notes of supliment-->
            <?php

$stmt_selct_general_notes = $con->prepare("SELECT * FROM for___notes WHERE ref_tableName=? and ref_id=? and context=? order by heading");
$stmt_selct_general_notes->bind_param("sis", $ref_table_name, $formula_id, $context);

$ref_table_name = "for___general";
$context = "GENERAL NOTES";

$stmt_selct_general_notes->execute();
$result_gen_notes = $stmt_selct_general_notes->get_result()
?>
            <!--			php for selecting the general detailes of suppliment end-->
            <div class="row" style="padding-left:15px; padding-right:15px">
                <div class="card-content col-md-12">
                    <?php 
                    $main_heading="";
                    while ($row_gen_notes = $result_gen_notes->fetch_assoc()) {
                        if($main_heading!=$row_gen_notes['heading']){
                        ?>
                    <font color="green"><b><?php echo $row_gen_notes['heading']; ?> </b></font>
                    <?php
  $main_heading=$row_gen_notes['heading']; }  
    $description = $row_gen_notes['notes'];
 
    ?>
                    <table class="table" id="dataTable" width="100%" cellspacing="0">
                        <tbody>
                            <tr>
                                <td width="80%">
                                    <p align="justify"><?php if ($description != "") {
        echo $description ;
    }?></p>
                                </td>

                                <td width="10%">

                                    <img src="<?php echo $row_gen_notes['photo']; ?>" style="width:100px;" />
                                    <?php $note_id = $row_gen_notes['id'];?>
                                </td>

                                <td width="10%"><a onclick="edit_note_modal(<?php echo $row_gen_notes['id']; ?>,'General');">
                                        <i class='fa fa-edit' style='color:green; cursor: pointer;'></i>

                                    </a>

                                    <a onclick="return confirm('Are you sure?');"
                                        href="../back_end/notes_modal_for.php?del_id_notes_gen=<?php echo $row_gen_notes['id']; ?>">
                                        <i class='fa fa-trash' style='color:green; color:red '></i>

                                    </a>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                    <p><?php }
?></p>


                </div>
            </div>
            <!--			 selecting the general notes of supliment end-->

            <div class="row" style="padding-left:15px; padding-right:65px; float: right; ">
                <div class="card-content col-md-12">

                    <a>

                        <button type="submit" data-toggle="modal" data-toggle="modal"
                            data-target="#modalAdd_description" class="open-AddBookDialog btn btn-success pull-right"><i
                                class="material-icons ">add</i> Add Description</button>
                    </a>
                    <!--	  add Notes / Description   -->

                    <?php 
					
					echo create_modal_code_suppliments("modalAdd_description", $formula_id ,"for___general","GENERAL NOTES","General"); ?>

                    <!--	 add Notes / Description end  -->
                </div>
            </div>
        </div>




        <div>

        </div>
    </div>



</div>