<?php
 
 $qry0 = mysqli_query($con, "SELECT other_names,id FROM for___other_name WHERE  for_id='$formula_id'");
 $numb_rows=mysqli_num_rows ( $qry0 );
?>
<div class="row" id="general">
    <div class="col-md-12">
        <div class="card">
            <div class="card-header" data-background-color="green">

                <h2 class="title"><b><?php echo $row_formula['name']; ?></b></h2>

            </div>


            <div class="card-content col-md-4">
                <div class="row" style="padding-left:15px; padding-right:15px">
                    <div class="col-md-12">

                        <img src="<?php echo $ROOT_URI_IMG_FORMULA ?>/<?php echo $row_formula['image']; ?>" width=100%
                            onclick="image_view(this,'<?php echo $row_formula['image_tag']; ?>');" />



                    </div>

                </div>
                <br>



                <hr>
            </div>


            <div class="card-content col-md-8">
                <table class="table" width="100%" cellspacing="0">
                    <tbody>

                        <?php     if ($numb_rows != 0) { ?>
                        <!--						row for Other Names-->
                        <tr>
                            <td width="30%"> <b>
                                    <font color="green">Other Names</font>
                                </b></td>
                            <td>:</td>
                            <td align="left"><?php


while ($row0 = mysqli_fetch_array($qry0)) {
$name=$row0['other_names'];

   

        echo $name;
        ?>
                                &nbsp;&nbsp;&nbsp;

                                <?php

    }

?>

                            </td>

                        </tr>
                        <?php }?>

                        <!--						row for Category-->
                        <tr>
                            <td><b>
                                    <font color="green">Category</font>
                                </b></td>
                            <td>:</td>
                            <td align="left"><b><?php echo $row_formula['category']; ?></b>

                            </td>
                            <td> </td>
                        </tr>

                        <!--						row for      Sub-Category/System of Medicine-->
                        <tr>
                            <td><b>
                                    <font color="green">Sub-Category/System of Medicine</font>
                                </b></td>
                            <td>:</td>
                            <td align="left"><b><?php echo $row_formula['sub_category']; ?></b>

                            </td>
                            <td> </td>
                        </tr>

                        <!--						row for      Division-->
                        <tr>
                            <td><b>
                                    <font color="green">Division ( Classical / Proprietary)</font>
                                </b></td>
                            <td>:</td>
                            <td align="left"><b><?php echo $row_formula['division']; ?></b>

                            </td>
                            <td> </td>
                        </tr>
                        <!--						row for      Dosage Form System Of Medicine-->
                        <tr>
                            <td><b>
                                    <font color="green">Dosage Form System Of Medicine</font>
                                </b></td>
                            <td>:</td>
                            <td align="left"><b><?php echo $row_formula['dosage_form']; ?></b>

                            </td>
                            <td> </td>
                        </tr>
                        <!--						row for      Dosage Form Under-->
                        <tr>
                            <td><b>
                                    <font color="green">Dosage Form Under</font>
                                </b></td>
                            <td>:</td>
                            <td align="left"><b><?php echo $row_formula['dosage_form_under']; ?></b>

                            </td>
                            <td> </td>
                        </tr>

                    </tbody>
                </table>
            </div>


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
                                <?php if($row_gen_notes['photo']!="" && $row_gen_notes['photo']!="../images/No_Image.png"){ ?>

                                <td width="10%">

                                    <img src="<?php echo $ROOT_URI_IMG_FORMULA ?>/<?php echo $row_gen_notes['photo']; ?>"
                                        style="width:100px;"
                                        onclick="image_view(this,'<?php echo $row_gen_notes['photo_tag']; ?>');" />
                                    <?php $note_id = $row_gen_notes['id'];?>
                                </td>

                                <?php }else{ echo ""; } ?>
                            </tr>
                        </tbody>
                    </table>
                    <p><?php }
?></p>


                </div>
            </div>
            <!--			 selecting the general notes of supliment end-->


        </div>




        <div>

        </div>
    </div>



</div>