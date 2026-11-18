

<!--  -->
<?php

// function for removing the p tag of names of suppliments general


function replace_tagsof_names($names){


	$notes_withopen =str_replace('<p>','',$names);
    return	$notes = str_replace('</p>','',$notes_withopen);

 
}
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
                        <img src="<?php echo $ROOT_URI_IMG_SUPPL ?>/<?php echo $row_suppliment['image']; ?>" width=100%   onclick="image_view(this,'<?php echo $row_suppliment['image_tag']; ?>');"/>


                    </div>

                </div>
                <br>

 
                <hr>
            </div>


            <div class="card-content col-md-8">
                <table class="table" width="100%" cellspacing="0">
                    <tbody>

                        <!--						row for Chemical Names-->
                        <tr>
                            <td width="30%"><b>
                                    <font color="green">Chemical Names</font>
                                </b></td>
                            <td>:</td>
                            <td align="left"><?php
$qry0 = mysqli_query($con, "SELECT name,id FROM suppliments___general_names WHERE name_category='0' and suppl_id='$suppliments_id'");
while ($row0 = mysqli_fetch_array($qry0)) {
    $name=$row0['name'];
    $names=replace_tagsof_names($name);
    if ($names != "") {
        echo $names;
        ?>
                             
                              <br />
                                <?php

    }
}
?>

                            </td>
                           
                        </tr>
                        <!--						row for Molecular Names-->
                        <tr>
                            <td><b>
                                    <font color="green">Molecular Names/ Molecular Formula</font>
                                </b></td>
                            <td>:</td>
                            <td align="left"><?php
$qry1 = mysqli_query($con, "SELECT name,id FROM suppliments___general_names WHERE name_category='1' and suppl_id='$suppliments_id'");
while ($row1 = mysqli_fetch_array($qry1)) {
    $name1=$row1['name'];
    $names=replace_tagsof_names($name1);
    if ($names != "") {
        echo $names;
        ?>
                             <br />
                                <?php

    }
}
?>

                            </td>
         
                        </tr>
                        <!--						row for Molecular  Mass-->
                        <tr>
                            <td><b>
                                    <font color="green">Molecular Mass</font>
                                </b></td>
                            <td>:</td>
                            <td align="left"> <b><?php echo $row_suppliment['molecular_mass']; ?></b>

                            </td>
                            <td> </td>
                        </tr>
                        <!--						row for Generic   Names-->
                        <tr>
                            <td><b>
                                    <font color="green">Generic Names</font>
                                </b></td>
                            <td>:</td>
                            <td align="left"><?php
$qry1 = mysqli_query($con, "SELECT name,id FROM suppliments___general_names WHERE name_category='2' and suppl_id='$suppliments_id'");
while ($row1 = mysqli_fetch_array($qry1)) {
    $name2=$row1['name'];
    $names=replace_tagsof_names($name2);
    if ($names != "") {
        echo $names;
        ?>
                              <br />
                                <?php

    }
}
?>

                            </td>
                        
                        </tr>
                        <!--						row for Category-->
                        <tr>
                            <td><b>
                                    <font color="green">Category</font>
                                </b></td>
                            <td>:</td>
                            <td align="left"><b><?php echo $row_suppliment['category']; ?></b>

                            </td>
                            <td> </td>
                        </tr>
                        <!--						row for      Sub-Category-->
                        <tr>
                            <td><b>
                                    <font color="green">Sub Category</font>
                                </b></td>
                            <td>:</td>
                            <td align="left"><b><?php echo $row_suppliment['sub_category']; ?></b>

                            </td>
                            <td> </td>
                        </tr>


                    </tbody>
                </table>
            </div>

         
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
                                <?php if($row_gen_notes['photo']!="" && $row_gen_notes['photo']!="../images/No_Image.png"){ ?>

                                <td width="10%">

                                   
                        <img src="<?php echo $ROOT_URI_IMG_SUPPL ?>/<?php echo $row_gen_notes['photo']; ?>" width=100%   onclick="image_view(this,'<?php echo $row_gen_notes['photo_tag']; ?>');"/>
                    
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