<!--  -->
<?php

// function for removing the p tag of names of suppliments general


function replace_tagsof_names($names){


	$notes_withopen =str_replace('<p>','',$names);
    return	$notes = str_replace('</p>','',$notes_withopen);

 
}

  $_SESSION['suppliments_id'];
?>


<div class="row" id="general">

    <div class="col-md-12">
        <div class="card">
            <div class="card-header" data-background-color="green">

                <h2 class="title"><b><?php echo $row_suppliment['name']; ?></b></h2>

            </div>


            <div class="card-content col-md-4">
                <div class="row" style="padding-left:15px; padding-right:15px">
                    <div class="col-md-12">

                        <img src="<?php echo $row_suppliment['image']; ?>" width=100% />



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

                        <!--						row for Chemical Names-->
                        <tr>
                            <td width="30%"> <b>
                                    <font color="green">Chemical Names</font>
                                </b></td>
                            <td>:</td>
                            <td align="right"><?php

 
$qry0 = mysqli_query($con, "SELECT DISTINCT name,id FROM suppliments___general_names WHERE name_category='0' and suppl_id='$suppliments_id'");
while ($row0 = mysqli_fetch_array($qry0)) {
$name=$row0['name'];

    $names=replace_tagsof_names($name);
    if ($names != "") {
        echo $names;
        ?>
                                &nbsp;&nbsp;&nbsp;
                                <a onclick="return confirm('Are you sure?')"
                                    href="../back_end/backend_addGenereal_suppliments.php?del_id=<?php echo $row0['id']; ?>"
                                    style="text-align: left; "><i class='fa fa-trash' style='color:red'></i></a> <br />
                                <?php

    }
}
?>

                            </td>
                            <td><a data-toggle="modal" data-target="#modalAddChemical_Names">
                                    <i class='fa fa-plus' style='color:green ; cursor: pointer;'></i>

                                </a></td>
                        </tr>
                        <!--						row for Molecular Names-->
                        <tr>
                            <td><b>
                                    <font color="green">Molecular Names/ Molecular Formula</font>
                                </b></td>
                            <td>:</td>
                            <td align="right"><?php
$qry1 = mysqli_query($con, "SELECT DISTINCT name,id FROM suppliments___general_names WHERE name_category='1' and suppl_id='$suppliments_id'");
while ($row1 = mysqli_fetch_array($qry1)) {
    $name=$row1['name'];
    $names=replace_tagsof_names($name);
    if ($names != "") {
        echo $names;
        ?>
                                &nbsp;&nbsp;&nbsp;
                                <a onclick="return confirm('Are you sure?')"
                                    href="../back_end/backend_addGenereal_suppliments.php?del_id=<?php echo $row1['id']; ?>"
                                    style="text-align: left;"><i class='fa fa-trash' style='color:red'></i></a> <br />
                                <?php

    }
}
?>

                            </td>
                            <td><a data-toggle="modal" data-target="#modalAddmolecular_name">
                                    <i class='fa fa-plus' style='color:green; cursor: pointer;'></i>

                                </a></td>
                        </tr>
                        <!--						row for Molecular  Mass-->
                        <tr>
                            <td><b>
                                    <font color="green">Molecular Mass</font>
                                </b></td>
                            <td>:</td>
                            <td align="right"> <b><?php echo $row_suppliment['molecular_mass']; ?></b>

                            </td>
                            <td> </td>
                        </tr>
                        <!--						row for Generic   Names-->
                        <tr>
                            <td><b>
                                    <font color="green">Generic Names</font>
                                </b></td>
                            <td>:</td>
                            <td align="right"><?php
$qry1 = mysqli_query($con, "SELECT DISTINCT name,id FROM suppliments___general_names WHERE name_category='2' and suppl_id='$suppliments_id'");
while ($row1 = mysqli_fetch_array($qry1)) {
    $name=$row1['name'];
    $names=replace_tagsof_names($name);
    if ($names != "") {
        echo $names;
        ?>
                                &nbsp;&nbsp;&nbsp;
                                <a onclick="return confirm('Are you sure?')"
                                    href="../back_end/backend_addGenereal_suppliments.php?del_id=<?php echo $row1['id']; ?>"
                                    style="text-align: left;"><i class='fa fa-trash' style='color:red'></i></a> <br />
                                <?php

    }
}
?>

                            </td>
                            <td><a data-toggle="modal" data-target="#modalAddgeneric_Names">
                                    <i class='fa fa-plus' style='color:green; cursor: pointer;'></i>

                                </a></td>
                        </tr>
                        <!--						row for Category-->
                        <tr>
                            <td><b>
                                    <font color="green">Category</font>
                                </b></td>
                            <td>:</td>
                            <td align="right"><b><?php echo $row_suppliment['category']; ?></b>

                            </td>
                            <td> </td>
                        </tr>
                        <!--						row for      Sub-Category-->
                        <tr>
                            <td><b>
                                    <font color="green">Sub Category</font>
                                </b></td>
                            <td>:</td>
                            <td align="right"><b><?php echo $row_suppliment['sub_category']; ?></b>

                            </td>
                            <td> </td>
                        </tr>


                    </tbody>
                </table>
            </div>

            <!--			php for selecting the general notes of supliment-->
            <?php

$stmt_selct_general_notes = $con->prepare("SELECT * FROM suppliments___note WHERE ref_tableName=? and ref_id=? and context=? ORDER BY  heading asc");
$stmt_selct_general_notes->bind_param("sis", $ref_table_name, $suppliments_id, $context);

$ref_table_name = "suppliments___general";
$context = "GENERAL NOTES";

$stmt_selct_general_notes->execute();
$result_gen_notes = $stmt_selct_general_notes->get_result()
?>
            <!--			php for selecting the general detailes of suppliment end-->
            <div class="row" style="padding-left:15px; padding-right:15px">
                <div class="card-content col-md-12">
                    <?php 
                    $heading='';
                    while ($row_gen_notes = $result_gen_notes->fetch_assoc()) {
                        if($heading!=$row_gen_notes['heading']){
                        ?>
                    <font color="green"><b><?php echo $row_gen_notes['heading']; ?> </b></font>
                    <?php $heading=$row_gen_notes['heading']; }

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
                                        href="../back_end/notes_modal_suppliments.php?del_id_notes_gen=<?php echo $row_gen_notes['id']; ?>">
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
					
					echo create_modal_code_suppliments("modalAdd_description", $suppliments_id ,"suppliments___general","GENERAL NOTES","General"); ?>

                    <!--	 add Notes / Description end  -->
                </div>
            </div>
        </div>




        <div>

        </div>
    </div>



</div>