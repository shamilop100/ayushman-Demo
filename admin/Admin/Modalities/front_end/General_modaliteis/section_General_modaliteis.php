 <div class="row" id="general">
     <div class="col-md-12">
         <div class="card">
             <div class="card-header" data-background-color="green">

                 <h2 class="title"><b><?php echo $row_modality['name']; ?></b></h2>

             </div>
 

             <div class="card-content col-md-4">
                 <div class="row" style="padding-left:15px; padding-right:15px">
                     <div class="col-md-12">

                         <img src="<?php echo $row_modality['icon_image']; ?>" width=100% />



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

                         <!--						row for System of Medicine-->
                         <tr>
                             <td width="30%"> <b>
                                     <font color="green">System of Medicine</font>
                                 </b></td>
                             <td>:</td>
                             <td align="right"><?php

 
$qry0 = mysqli_query($con, "SELECT DISTINCT system_of_medicine,id FROM modal___system_of_medicine WHERE mod_id='$modality_id'  ");
while ($row0 = mysqli_fetch_array($qry0)) {
$name=$row0['system_of_medicine'];

  
    if ($name != "") {
        echo $name;
        ?>
                                 &nbsp;&nbsp;&nbsp;
                                 <a onclick="return confirm('Are you sure?')"
                                     href="../back_end/backend_general_modalities.php?del_id_system_medicine=<?php echo $row0['id']; ?>"
                                     style="text-align: left; "><i class='fa fa-trash' style='color:red'></i></a> <br />
                                 <?php

    }
}
?>

                             </td>
                             <td><a data-toggle="modal" data-target="#moal_add_system_medicine">
                                     <i class='fa fa-plus' style='color:green ; cursor: pointer;'></i>

                                 </a></td>
                         </tr>
                         <!--						row for Under Modality/Administration/ROA-->
                         <tr>
                             <td width="30%"> <b>
                                     <font color="green"> ROA / Modality Under</font>
                                 </b></td>
                             <td>:</td>
                             <td align="right"><?php   echo $row_modality['roa']; ?>


                             </td>

                         </tr>

                         <!--						row for System Effected/Body Part Effected-->
                         <tr>
                             <td width="30%"> <b>
                                     <font color="green">System Effected/Body Part Effected</font>
                                 </b></td>
                             <td>:</td>
                             <td align="right"><?php

 
$qry0 = mysqli_query($con, "SELECT DISTINCT part_effected,id,area FROM modal___part_effected WHERE mod_id='$modality_id'  ");
while ($row0 = mysqli_fetch_array($qry0)) {
 

  
     
    echo "<b>".$row0['part_effected']. "</b>";
        echo " - ";
      echo   $area=$row0['area'];
        ?>
                                 &nbsp;&nbsp;&nbsp;
                                 <a onclick="return confirm('Are you sure?')"
                                     href="../back_end/backend_general_modalities.php?del_id_part_effect=<?php echo $row0['id']; ?>"
                                     style="text-align: left; "><i class='fa fa-trash' style='color:red'></i></a> <br />
                                 <?php

     
}
?>

                             </td>
                             <td><a data-toggle="modal" data-target="#moal_add_body_part">
                                     <i class='fa fa-plus' style='color:green ; cursor: pointer;'></i>

                                 </a></td>
                         </tr>


                         <!--						row for Mordern name-->
                         <tr>
                             <td width="30%"> <b>
                                     <font color="green">Modern Name</font>
                                 </b></td>
                             <td>:</td>
                             <td align="right"><?php

 
$qry0 = mysqli_query($con, "SELECT DISTINCT name,id FROM modal___names WHERE mod_id='$modality_id'  AND name_type=0 ");
while ($row0 = mysqli_fetch_array($qry0)) {
 

  
     
        echo $row0['name'] ;
         
        ?>
                                 &nbsp;&nbsp;&nbsp;
                                 <a onclick="return confirm('Are you sure?')"
                                     href="../back_end/backend_general_modalities.php?del_id_names=<?php echo $row0['id']; ?>"
                                     style="text-align: left; "><i class='fa fa-trash' style='color:red'></i></a> <br />
                                 <?php

     
}
?>

                             </td>
                             <td><a data-toggle="modal" data-target="#moal_modernName">
                                     <i class='fa fa-plus' style='color:green ; cursor: pointer;'></i>

                                 </a></td>
                         </tr>

                         <!--						row for Ayurvedic  name-->
                         <tr>
                             <td width="30%"> <b>
                                     <font color="green">Ayurvedic Name</font>
                                 </b></td>
                             <td>:</td>
                             <td align="right"><?php

 
$qry0 = mysqli_query($con, "SELECT DISTINCT name,id FROM modal___names WHERE mod_id='$modality_id'  AND name_type=1 ");
while ($row0 = mysqli_fetch_array($qry0)) {
 

  
     
        echo $row0['name'] ;
         
        ?>
                                 &nbsp;&nbsp;&nbsp;
                                 <a onclick="return confirm('Are you sure?')"
                                     href="../back_end/backend_general_modalities.php?del_id_names=<?php echo $row0['id']; ?>"
                                     style="text-align: left; "><i class='fa fa-trash' style='color:red'></i></a> <br />
                                 <?php

     
}
?>

                             </td>
                             <td><a data-toggle="modal" data-target="#moal_ayurvedicName">
                                     <i class='fa fa-plus' style='color:green ; cursor: pointer;'></i>

                                 </a></td>
                         </tr>

                         <!--						row for Unani  name-->
                         <tr>
                             <td width="30%"> <b>
                                     <font color="green">Unani Name</font>
                                 </b></td>
                             <td>:</td>
                             <td align="right"><?php

 
$qry0 = mysqli_query($con, "SELECT DISTINCT name,id FROM modal___names WHERE mod_id='$modality_id'  AND name_type=2 ");
while ($row0 = mysqli_fetch_array($qry0)) {
 

  
     
        echo $row0['name'] ;
         
        ?>
                                 &nbsp;&nbsp;&nbsp;
                                 <a onclick="return confirm('Are you sure?')"
                                     href="../back_end/backend_general_modalities.php?del_id_names=<?php echo $row0['id']; ?>"
                                     style="text-align: left; "><i class='fa fa-trash' style='color:red'></i></a> <br />
                                 <?php

     
}
?>

                             </td>
                             <td><a data-toggle="modal" data-target="#moal_unaniName">
                                     <i class='fa fa-plus' style='color:green ; cursor: pointer;'></i>

                                 </a></td>
                         </tr>


                         <!--						row for Siddha  name-->
                         <tr>
                             <td width="30%"> <b>
                                     <font color="green">Siddha Name</font>
                                 </b></td>
                             <td>:</td>
                             <td align="right"><?php

 
$qry0 = mysqli_query($con, "SELECT DISTINCT name,id FROM modal___names WHERE mod_id='$modality_id'  AND name_type=4 ");
while ($row0 = mysqli_fetch_array($qry0)) {
 

  
     
        echo $row0['name'] ;
         
        ?>
                                 &nbsp;&nbsp;&nbsp;
                                 <a onclick="return confirm('Are you sure?')"
                                     href="../back_end/backend_general_modalities.php?del_id_names=<?php echo $row0['id']; ?>"
                                     style="text-align: left; "><i class='fa fa-trash' style='color:red'></i></a> <br />
                                 <?php

     
}
?>

                             </td>
                             <td><a data-toggle="modal" data-target="#moal_siddhaName">
                                     <i class='fa fa-plus' style='color:green ; cursor: pointer;'></i>

                                 </a></td>
                         </tr>
                     </tbody>
                 </table>
             </div>

             <!--			php for selecting the general notes of modal-->
             <?php

$stmt_selct_general_notes = $con->prepare("SELECT * FROM modal___notes WHERE ref_tableName=? and ref_id=? and context=?   order by heading");
$stmt_selct_general_notes->bind_param("sis", $ref_table_name, $modality_id, $context);

$ref_table_name = "modal___general";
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

                                     <img src="<?php echo $row_gen_notes['photo']; ?>" style="width:100px;" />
                                     <?php $note_id = $row_gen_notes['id'];?>
                                 </td>

                                 <td width="10%"><a
                                         onclick="edit_note_modal(<?php echo $row_gen_notes['id']; ?>,'General');">
                                         <i class='fa fa-edit' style='color:green; cursor: pointer;'></i>

                                     </a>

                                     <a onclick="return confirm('Are you sure?');"
                                         href="../back_end/notes_modal_modality.php?del_id_notes_gen=<?php echo $row_gen_notes['id']; ?>">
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
             <!--			 selecting the general notes of modal end-->

             <div class="row" style="padding-left:15px; padding-right:65px; float: right; ">
                 <div class="card-content col-md-12">

                     <a>

                         <button type="submit" data-toggle="modal" data-toggle="modal"
                             data-target="#modalAdd_description"
                             class="open-AddBookDialog btn btn-success pull-right"><i class="material-icons ">add</i>
                             Add Description</button>
                     </a>
                     <!--	  add Notes / Description   -->

                     <?php 
					
					echo create_modal_code_modality("modalAdd_description", $modality_id ,"modal___general","GENERAL NOTES","General"); ?>

                     <!--	 add Notes / Description end  -->
                 </div>
             </div>
         </div>




         <div>

         </div>
     </div>



 </div>