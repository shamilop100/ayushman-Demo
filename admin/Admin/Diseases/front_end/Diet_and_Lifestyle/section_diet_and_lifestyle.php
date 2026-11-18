<!-- php section -->
<?php

$query_select_for___lab_values= $con->prepare("SELECT * 
FROM `disease___diet_life_cycle`
INNER JOIN disease___notes ON disease___notes.ref_id=disease___diet_life_cycle.id
WHERE disease___diet_life_cycle.dis_id=? AND disease___notes.ref_tableName=? AND disease___notes.context=?
ORDER BY disease___diet_life_cycle.id     ,disease___notes.ref_id");
 
$query_select_for___lab_values->bind_param("iss", $Diseases_id,$ref_table___labVall,$context_labVall);
$ref_table___labVall="disease___diet_life_cycle";
$context_labVall="DIET AND LIFESTYLE";
$query_select_for___lab_values->execute();
$result_lab_values = $query_select_for___lab_values->get_result();



$query_select_= $con->prepare("SELECT *
FROM(
SELECT DMU.dis_id DMU_DIS_ID,DMU.id DMU_ID,DMU.type DMU_USE_TYPE,DMU.`remedy` DMU_REM,DMU.status DMU_STATS
FROM disease___diet_life_cycle_table DMU
WHERE DMU.dis_id=?) AS DES_DIET
LEFT OUTER
JOIN
(
SELECT disease___notes.ID NOTE_ID,disease___notes.link NOTE_LINK,disease___notes.heading NOTE_HEADING,disease___notes.NOTES NOTE_NOTES,disease___notes.link_word NOTE_LINK_WORD,
disease___notes.photo NOTE_PHOTO, disease___notes.photo_tag NOTE_PHOTO_TAG,disease___notes.ref_id NOTE_REF_ID
FROM disease___notes
WHERE disease___notes.ref_id IN (
SELECT ID
FROM disease___diet_life_cycle_table
WHERE disease___diet_life_cycle_table.dis_id=?) AND disease___notes.context='DIET AND LIFESTYLE TABLE' AND disease___notes.ref_tableName='disease___diet_life_cycle_table'
) AS DIS_NOTES ON DIS_NOTES.NOTE_REF_ID=DES_DIET.DMU_ID
LEFT OUTER
JOIN
(
SELECT REF_ID EFF_REF_ID, GROUP_CONCAT(efficiency SEPARATOR ', ') EFF_EFFICENCY
FROM(
SELECT *,(
SELECT efficency_indicator
FROM efficency_set
WHERE id=efficency_set_map.efficency_id) AS efficiency
FROM efficency_set_map
WHERE ref_id IN (
SELECT ID
FROM disease___diet_life_cycle_table
WHERE disease___diet_life_cycle_table.dis_id=?) AND CONTEXT='DIET AND LIFESTYLE TABLE' AND ref_tableName='disease___diet_life_cycle_table') AS efficency_set
GROUP BY ref_id) EFF ON EFF_REF_ID=DMU_ID ORDER BY DMU_USE_TYPE ASC");

$query_select_->bind_param("iii", $Diseases_id,$Diseases_id,$Diseases_id);
 
$query_select_->execute();
$result = $query_select_->get_result();
?>

<!-- php section end -->



<div class="card" style="margin-top:-10px">
    <div class="row" style="padding-left:15px; padding-right:15px" id="diet">
        <div class="card-content col-md-12">
            <h3 class="title"><b>
                    <font color="green">Diet & Lifestyle</font>
                </b></h3>


            <?php 
									 
									  $main_heading="";
									while($row_select_exp = $result_lab_values->fetch_assoc()) { 

										
if( $main_heading !=$row_select_exp['main_heading']){

                                        ?>

            <h4><b>
                    <font color="green"><?php echo $row_select_exp['main_heading']; ?></font>
                </b></h4>

            <?php  $main_heading=$row_select_exp['main_heading']; }  ?>
            <font color="black"><b><?php echo $row_select_exp['heading']; ?></b></font>
            <table class="table" id="dataTable" width="100%" cellspacing="0">
                <tbody>
                    <tr>
                        <td width="80%">
                            <p align="justify"><?php echo $row_select_exp['notes']; ?></p>
                        </td>

                        <td width="10%">
                            <img src="<?php echo $row_select_exp['photo']; ?>" style="width:100px;" />

                        </td>
                        <td width="10%">


                            <a
                                onclick="edit_notes_with_main_head(<?php echo $row_select_exp['id']; ?>,'modalEdit_diet_and_lyf');">
                                <i class='fa fa-edit' style='color:green; cursor: pointer;'></i>

                            </a>
                            <a onclick="return confirm('Are you sure?');"
                                href="../back_end/backend_diet_and_lifestyle.php?del_id=<?php echo $row_select_exp['ref_id']; ?>">
                                <i class='fa fa-trash' style='color:green; color:red '></i>

                            </a>



                        </td>

                    </tr>

                </tbody>
            </table>
            <?php
                                    }
										?>
        </div>
        <div class="row" style="padding-left:15px; padding-right:65px; float: right; ">
            <div class="card-content col-md-12">

                <a>

                    <button type="submit" data-toggle="modal" data-toggle="modal" data-target="#modalAdd_diet_and_lyf"
                        class="open-AddBookDialog btn btn-success pull-right"><i class="material-icons ">add</i> Add
                        Diet & Lifestyle Notes</button>
                </a>
            </div>
            



        </div>
    </div><br>


    <div class="row" style="padding-left:35px; padding-right:65px; float: right; ">
    <table class="table table-bordered">
                <thead class="text-success" bgcolor="#e0ffe0">
                    <td width="10%" align="center"><b>SLNO</b></td>
                    <th><b></b></th>
                    <th><b>Status</b></th>
                    <th><b>Reliability </b></th>


                    <th width="5%" align="center"><b>Notes</b></th>
                    <th width="5%" align="center"><b>Actions</b></th>
                </thead>
                <tbody>
                <tr bgcolor="#e0ffe0">
                        <td colspan=8><b>
                                <font color="green">Diet </font>
                            </b></td>
                    </tr>

                    <?php 
                 $main_heading="";
                 
              
                $n=1;
                while($row_res= $result->fetch_assoc()) {  
                 
                            if($row_res['DMU_USE_TYPE']!=$main_heading){
                                $main_heading=$row_res['DMU_USE_TYPE'];
                               
                                $n=1;  
                       
                    ?>


                    <tr bgcolor="#e0ffe0">
                        <td colspan=8><b>
                                <font color="green">Lifestyle</font>
                            </b></td>
                    </tr>

                  

                    <?php }?>
                
                    <tr>
                        <td><?php echo $n++ ?></td>
                        <td><?php echo $row_res['DMU_REM']; ?></td>
                        <td><?php echo $row_res['DMU_STATS']; ?></td>
                        <td><?php echo $row_res['EFF_EFFICENCY']; ?></td>


                        <td><a onclick="open_notes_modal(<?php echo $row_res['NOTE_ID']; ?>,'disease___notes');"><i
                                    class="fa fa-sticky-note-o" aria-hidden="true"
                                    style='color:blue; cursor: pointer; font-size:15px;'></i>
                            </a>
                        </td>
                        <td>
                            <a
                                onclick="edit_diet_lifestyle(<?php echo $row_res['NOTE_REF_ID']; ?>);">
                                <i class='fa fa-edit' style='color:black; cursor: pointer; font-size:12px;'></i>

                            </a>
                            <a onclick="return confirm('Are you sure?')"
                                href="../back_end/backend_diet_and_lifestyle.php?del_id_table=<?php echo $row_res['NOTE_REF_ID']; ?>">
                                <i class='fa fa-trash' style='color:red; cursor: pointer; font-size:14px;'></i>

                            </a></td>
                    </tr>

                    <?php } ?>
            </table>
            <div class="row" style="padding-left:15px; padding-right:65px; float: right; ">
            <div class="card-content col-md-12">

                <a>

                    <button type="submit" data-toggle="modal" data-toggle="modal" data-target="#modalAdd_diet_and_lyf_table"
                        class="open-AddBookDialog btn btn-success pull-right"><i class="material-icons ">add</i> Add
                        Diet & Lifestyle</button>
                </a>
            </div>
            



        </div>
            </div>
</div>