<!--php section for selecting  -->
<?php

$system_of_medicine = mysqli_query($con, "SELECT DISTINCT system_of_medicine,id FROM modal___system_of_medicine WHERE mod_id='$modality_id'  ");
$row_count_system_of_medicine=mysqli_num_rows ( $system_of_medicine );
$part_effected = mysqli_query($con, "SELECT DISTINCT part_effected,id,area FROM modal___part_effected WHERE mod_id='$modality_id'  ");
$row_count_part_effected=mysqli_num_rows ( $part_effected );
$Modern = mysqli_query($con, "SELECT DISTINCT name,id FROM modal___names WHERE mod_id='$modality_id'  AND name_type=0 ");
$row_count_Modern=mysqli_num_rows ( $Modern );
$Ayurvedic = mysqli_query($con, "SELECT DISTINCT name,id FROM modal___names WHERE mod_id='$modality_id'  AND name_type=1 ");
$row_count_Ayurvedic=mysqli_num_rows ( $Ayurvedic );
$Unani = mysqli_query($con, "SELECT DISTINCT name,id FROM modal___names WHERE mod_id='$modality_id'  AND name_type=2 ");
$row_count_Unani=mysqli_num_rows ( $Unani );
 
$Siddha = mysqli_query($con, "SELECT DISTINCT name,id FROM modal___names WHERE mod_id='$modality_id'  AND name_type=4 ");
$row_count_Siddha=mysqli_num_rows ( $Siddha );
 ?>
<div class="row" id="general">
    <div class="col-md-12">
        <div class="card">
            <div class="card-header" data-background-color="green">

                <h2 class="title"><b><?php echo $row_modality['name']; ?></b></h2>

            </div>


            <div class="card-content col-md-4">
                <div class="row" style="padding-left:15px; padding-right:15px">
                    <div class="col-md-12">

                        <img src="<?php echo $ROOT_URI_IMG_MODALITY ?>/<?php echo $row_modality['icon_image']; ?>"
                            width=100% onclick="image_view(this,'<?php echo $row_modality['image_tag']; ?>');" />



                    </div>

                </div>
                <br>


                <hr>
            </div>


            <div class="card-content col-md-8">
                <table class="table" width="100%" cellspacing="0">
                    <tbody>

                        <!--						row for System of Medicine-->
                        <?php if($row_count_system_of_medicine) { ?>
                        <tr>
                            <td width="30%"> <b>
                                    <font color="green">System of Medicine</font>
                                </b></td>
                            <td>:</td>
                            <td align="left"><?php

 
 while ($row0 = mysqli_fetch_array($system_of_medicine)) {
$name=$row0['system_of_medicine'];

  
    if ($name != "") {
        echo $name;
        ?>
                                &nbsp;&nbsp;&nbsp;
                                <br />
                                <?php

    }
}
?>

                            </td>

                        </tr>
                        <?php }   ?>
                        <!--						row for Under Modality/Administration/ROA-->
                        <tr>
                            <td width="30%"> <b>
                                    <font color="green"> ROA / Modality Under</font>
                                </b></td>
                            <td>:</td>
                            <td align="left"><?php   echo $row_modality['roa']; ?>


                            </td>

                        </tr>

                        <!--						row for System Effected/Body Part Effected-->
                        <?php   if($row_count_part_effected) { ?>
                        <tr>
                            <td width="30%"> <b>
                                    <font color="green">System Effected/Body Part Effected</font>
                                </b></td>
                            <td>:</td>
                            <td align="left"><?php

 
 while ($row0 = mysqli_fetch_array($part_effected)) {
 

  
     
    echo "<b>".$row0['part_effected']. "</b>";
        echo " - ";
      echo   $area=$row0['area'];
        ?>
                                &nbsp;&nbsp;&nbsp;
                                <br />
                                <?php

     
}
?>

                            </td>

                        </tr>

                        <?php } if($row_count_Modern) { ?>
                        <!--						row for Mordern name-->
                        <tr>
                            <td width="30%"> <b>
                                    <font color="green">Modern Name</font>
                                </b></td>
                            <td>:</td>
                            <td align="left"><?php

 
 while ($row0 = mysqli_fetch_array($Modern)) {
 

  
     
        echo $row0['name'] ;
         
        ?>
                                &nbsp;&nbsp;&nbsp;
                                <br />
                                <?php

     
}
?>

                            </td>

                        </tr>
                        <?php } if($row_count_Ayurvedic) { ?>
                        <!--						row for Ayurvedic  name-->
                        <tr>
                            <td width="30%"> <b>
                                    <font color="green">Ayurvedic Name</font>
                                </b></td>
                            <td>:</td>
                            <td align="left"><?php

 
 while ($row0 = mysqli_fetch_array($Ayurvedic)) {
 

  
     
        echo $row0['name'] ;
         
        ?>
                                &nbsp;&nbsp;&nbsp;
                                <br />
                                <?php

     
}
?>

                            </td>

                        </tr> <?php } if($row_count_Unani) { ?>

                        <!--						row for Unani  name-->
                        <tr>
                            <td width="30%"> <b>
                                    <font color="green">Unani Name</font>
                                </b></td>
                            <td>:</td>
                            <td align="left"><?php

 
 while ($row0 = mysqli_fetch_array($Unani)) {
 

  
     
        echo $row0['name'] ;
         
        ?>
                                &nbsp;&nbsp;&nbsp;
                                <br />
                                <?php

     
}
?>

                            </td>

                        </tr>
                     
                        <!--						row for Siddha  name-->
                        <?php } if($row_count_Siddha) { ?>
                        <tr>
                            <td width="30%"> <b>
                                    <font color="green">Siddha Name</font>
                                </b></td>
                            <td>:</td>
                            <td align="left"><?php

 
 while ($row0 = mysqli_fetch_array($Siddha)) {
 

  
     
        echo $row0['name'] ;
         
        ?>
                                &nbsp;&nbsp;&nbsp;
                                <br />
                                <?php

     
}
?>

                            </td>

                        </tr>
                        <?php } ?>
                    </tbody>
                </table>
            </div>


            <div class="row" style="padding-left:15px; padding-right:15px">
                <div class="card-content col-md-12">
                    <?php
                       $main_heading="";
                     while ($row_gen_notes = $result_gen_notes->fetch_assoc()) {
                         
                        if( $main_heading !=$row_gen_notes['heading']){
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

                                    <img src="<?php echo $ROOT_URI_IMG_MODALITY ?>/<?php echo $row_gen_notes['photo']; ?>" style="width:100px;"
                                        onclick="image_view(this,'<?php echo $row_gen_notes['photo_tag']; ?>');" />
                                    <?php $note_id = $row_gen_notes['id'];?>
                                </td>


                            </tr>
                        </tbody>
                    </table>
                    <p><?php }
?></p>


                </div>
            </div>



        </div>




        <div>

        </div>
    </div>



</div>