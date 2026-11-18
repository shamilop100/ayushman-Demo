<!-- php selecting section -->

<?php

// common name
$qry0 = mysqli_query($con, "SELECT name FROM drug___single_drug_names WHERE language='0' and drug_id='$singleDrug_id'");
$row_count_0 = mysqli_num_rows($qry0); 

// Scientific Names name
$qry1 = mysqli_query($con, "SELECT name FROM drug___single_drug_names WHERE language='1' and drug_id='$singleDrug_id'");
$row_count_1 = mysqli_num_rows($qry1); 

// Sanskrit Names
$qry2 = mysqli_query($con, "SELECT name FROM drug___single_drug_names WHERE language='2' and drug_id='$singleDrug_id'");
$row_count_2 = mysqli_num_rows($qry2);

// Hindi Names
$qry3 = mysqli_query($con, "SELECT name FROM drug___single_drug_names WHERE language='3' and drug_id='$singleDrug_id'");
$row_count_3 = mysqli_num_rows($qry3); 


// Urdu Names
$qry4 = mysqli_query($con, "SELECT name FROM drug___single_drug_names WHERE language='4' and drug_id='$singleDrug_id'");
$row_count_4 = mysqli_num_rows($qry4); 

// Tamil Names
$qry5 = mysqli_query($con, "SELECT name FROM drug___single_drug_names WHERE language='5' and drug_id='$singleDrug_id'");
$row_count_5 = mysqli_num_rows($qry5); 


// Malayalam Names
$qry6 = mysqli_query($con, "SELECT name FROM drug___single_drug_names WHERE language='6' and drug_id='$singleDrug_id'");
$row_count_6 = mysqli_num_rows($qry6);
?>




<div class="row" id="general">
    <div class="col-md-12">
        <div class="card">
            <div class="card-header" data-background-color="green">

                <h2 class="title"><b><?php echo $row_single_drug['drug_Name']; ?></b></h2>
            </div>


            <div class="card-content col-md-4">
                <div class="row" style="padding-left:15px; padding-right:15px">
                    <div class="col-md-12">

                        <img src="<?php echo $ROOT_URI_IMG ?>/<?php echo $row_single_drug['icon_Image']; ?>"
                            width=100% onclick="image_view(this,'<?php echo $row_single_drug['image_tag']; ?>');"/>
							


                    </div>

                </div>
                <br>
                <div class="row" style="padding-left:15px; padding-right:15px">
                    <p>
                        <font color="green"><b>Origin </b></font>: <?php  echo $row_single_drug['origin'];
?>
                    </p>
                    <?php if ($row_single_drug['family_Name'] != "") {?><p>
                        <font color="green"><b>Family </b></font>: <?php echo $row_single_drug['family_Name']; ?>
                    </p><?php }?>
                </div>


                <hr>
            </div>


            <div class="card-content col-md-8">
                <table class="table" width="100%" cellspacing="0">
                    <tbody>

                        <!--						row for Common Names-->

                        <?php  if($row_count_0!=0){  ?>
                        <tr>
                            <td><b>
                                    <font color="green">Common Names</font>
                                </b></td>
                            <td>:</td>
                            <td align="left"><?php

while ($row0 = mysqli_fetch_array($qry0)) {
    if ($row0['name'] != "") {
        echo $row0['name'];
        ?>
                                &nbsp;&nbsp;&nbsp;
                                <br />
                                <?php

    }
}
?>

                            </td>

                        </tr>

                        <?php } ?>
                        <!--	
						<?php  if($row_count_1!=0){  ?>					row for Scientific Names-->
                        <tr>
                            <td><b>
                                    <font color="green">Scientific Names</font>
                                </b></td>
                            <td>:</td>
                            <td align="left"><?php
while ($row1 = mysqli_fetch_array($qry1)) {
    if ($row1['name'] != "") {
        echo $row1['name'];
        ?>
                                &nbsp;&nbsp;&nbsp;
                                <br />
                                <?php

    }
}
?>

                            </td>

                        </tr>
<?php } ?>
                        <!--						row for Sanskrit  Names-->
						<?php  if($row_count_2!=0){  ?>
                        <tr>
                            <td><b>
                                    <font color="green">Sanskrit Names</font>
                                </b></td>
                            <td>:</td>
                            <td align="left"><?php
while ($row1 = mysqli_fetch_array($qry2)) {
    if ($row1['name'] != "") {
        echo $row1['name'];
        ?>
                                &nbsp;&nbsp;&nbsp;
                                <br />
                                <?php

    }
}
?>

                            </td>

                        </tr>
<?php } ?>
                        <!--						row for Hindi   Names-->
						<?php  if($row_count_3!=0){  ?>
                        <tr>
                            <td><b>
                                    <font color="green">Hindi Names</font>
                                </b></td>
                            <td>:</td>
                            <td align="left"><?php
while ($row1 = mysqli_fetch_array($qry3)) {
    if ($row1['name'] != "") {
        echo $row1['name'];
        ?>
                                &nbsp;&nbsp;&nbsp;
                                <br />
                                <?php

    }
}
?>

                            </td>

                        </tr>
<?php } ?>
                        <!--						row for Urdu    Names-->
						<?php  if($row_count_4!=0){  ?>
                        <tr>
                            <td><b>
                                    <font color="green">Urdu Names</font>
                                </b></td>
                            <td>:</td>
                            <td align="left"><?php
while ($row1 = mysqli_fetch_array($qry4)) {
    if ($row1['name'] != "") {
        echo $row1['name'];
        ?>
                                &nbsp;&nbsp;&nbsp;
                                <br />
                                <?php

    }
}
?>

                            </td>

                        </tr>
<?php }?>
                        <!--						row for Tamil     Names-->
						<?php  if($row_count_5!=0){  ?>
                        <tr>
                            <td><b>
                                    <font color="green">Tamil Names</font>
                                </b></td>
                            <td>:</td>
                            <td align="left"><?php
while ($row1 = mysqli_fetch_array($qry5)) {
    if ($row1['name'] != "") {
        echo $row1['name'];
        ?>
                                &nbsp;&nbsp;&nbsp;
                                <br />
                                <?php

    }
}
?>

                            </td>

</tr> <?php } ?>
                        <!--						row for Tamil     Names-->
						<?php  if($row_count_6!=0){  ?>
                        <tr>
                            <td><b>
                                    <font color="green">Malayalam Names</font>
                                </b></td>
                            <td>:</td>
                            <td align="left"><?php
while ($row1 = mysqli_fetch_array($qry6)) {
    if ($row1['name'] != "") {
        echo $row1['name'];
        ?>
                                &nbsp;&nbsp;&nbsp;
                                <br />
                                <?php

    }
}
?>

                            </td>

                        </tr>
<?php } ?>
                    </tbody>
                </table>
            </div>

            <!--			php for selecting the general notes of drugs-->
            <?php

$stmt_selct_general_notes = $con->prepare("SELECT * FROM notes WHERE ref_tableName=? and ref_id=? and context=? order by heading DESC");
$stmt_selct_general_notes->bind_param("sis", $ref_table_name, $singleDrug_id, $context);

$ref_table_name = "drug___single_drug";
$context = "SINGLE DRUG NOTES";

$stmt_selct_general_notes->execute();
$result_gen_notes = $stmt_selct_general_notes->get_result()
?>
            <!--			php for selecting the general detailes of drugs end-->
            <div class="row" style="padding-left:15px; padding-right:15px">
                <div class="card-content col-md-12">
                    <?php $main_heading="";  while ($row_gen_notes = $result_gen_notes->fetch_assoc()) {
                        
                        
                        											
if( $main_heading !=$row_gen_notes['heading']){

	?>

<h4><b>
<font color="green"><?php echo $row_gen_notes['heading']; ?></font>
</b></h4>

<?php  $main_heading=$row_gen_notes['heading']; }  ?> 
                    
                    <?php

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
                                <?php if($row_gen_notes['photo']!=""){ ?>
                              
                                <?php if($row_gen_notes['photo']!="" && $row_gen_notes['photo']!="../images/No_Image.png"){ ?>
                                    <td width="10%">
                                    <img src="<?php echo $ROOT_URI_IMG ?>/<?php echo $row_gen_notes['photo']; ?>"
                                        style="width:100px;" onclick="image_view(this,'<?php echo $row_gen_notes['photo_tag']; ?>');"/>
                                        </td>
                                    	<?php }else{ echo ""; } ?>
                                    <?php $note_id = $row_gen_notes['id'];?>
                             
                                <?php } else{ echo '';}?>
                            
                            </tr>
                        </tbody>
                    </table>
                    <p><?php }
?></p>


                </div>
            </div>
            <!--			 selecting the general notes of drugs end-->
 
        </div>




        <div>

        </div>
    </div>



</div>