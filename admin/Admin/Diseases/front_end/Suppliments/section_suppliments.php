<!-- php section -->

<?php
 



// select for contents detailes of drugs


$query_select_for___contents = $con->prepare("SELECT *,(
    SELECT category
    FROM suppliments___general
    WHERE id= FORMULA.DMU_SUPPL_ID) CATEGORY,(
    SELECT sub_category
    FROM suppliments___general
    WHERE id= FORMULA.DMU_SUPPL_ID) SUB_CATEGORY  ,
    (
    SELECT name
    FROM suppliments___general
    WHERE id= FORMULA.DMU_SUPPL_ID) NAME  
FROM(
SELECT DMU.dis_id DMU_DIS_ID,DMU.id DMU_ID,DMU.conditions DMU_USE_CONDT,DMU.`suppl_id` DMU_SUPPL_ID,
	DMU.roa DMU_ROA,DMU.dosage DMU_DOSAGE,DMU.reference DMU_REF,DMU.dosage_form DMU_USAGE
FROM disease___suppliments DMU
WHERE DMU.dis_id=?) AS  FORMULA
LEFT OUTER
JOIN
	(
SELECT disease___notes.ID NOTE_ID,disease___notes.link NOTE_LINK,disease___notes.heading NOTE_HEADING,disease___notes.NOTES NOTE_NOTES,disease___notes.link_word NOTE_LINK_WORD,
	disease___notes.photo NOTE_PHOTO, disease___notes.photo_tag NOTE_PHOTO_TAG,disease___notes.ref_id NOTE_REF_ID
FROM disease___notes
WHERE disease___notes.ref_id IN (
SELECT ID
FROM disease___suppliments
WHERE disease___suppliments.dis_id=?) AND disease___notes.context='SUPPLIMENTS' AND disease___notes.ref_tableName='disease___suppliments'
	) AS DIS_NOTES ON DIS_NOTES.NOTE_REF_ID=FORMULA.DMU_ID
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
FROM disease___suppliments
WHERE disease___suppliments.dis_id=?) AND CONTEXT='SUPPLIMENTS' AND ref_tableName='disease___suppliments') AS efficency_set
GROUP BY ref_id) EFF ON EFF_REF_ID=DMU_ID");
$query_select_for___contents->bind_param("iii",$Diseases_id,$Diseases_id, $Diseases_id);
 
$query_select_for___contents->execute();
$result_content = $query_select_for___contents->get_result();

 
 

?>


<div class="card" style="margin-top:-10px">
    <div class="row" style="padding-left:15px; padding-right:15px" id="suppli">
        <div class="card-content col-md-12">
            <h3 class="title"><b>
                    <font color="green">Supplement</font>
                </b></h3>












            <br>

            <table class="table table-bordered">
                <thead class="text-success" bgcolor="#e0ffe0">
                    <td width="5%" align="center"><b>SLNO</b></td>
                    <th><b>Diseases</b></th>
                    <th><b>Diseases Condition</b></th>
                    <th><b>Supplement</b></th>
                    <th><b> Category </b></th>
                    <th><b> Sub category</b></th>
                    <th><b> ROA</b></th>
                    <th><b>Dosage Form</b></th>
                    <th><b> Dosage</b></th>
                    <th><b> Reference</b></th>

                    <th><b> Reliability </b></th>
                    <th width="5%" align="center"><b>Notes</b></th>
                    <th width="5%" align="center"><b>Actions</b></th>
                </thead>
                <tbody>
                    <?php 
           
           $n=1;
           while($row_content= $result_content->fetch_assoc()) {  
            
           ?>
                    <tr>
                        <td><?php echo $n++ ?></td>
                        <td><?php  echo $row_single_dis['name'];  ?> </td>

                        <td><?php echo $row_content['DMU_USE_CONDT']; ?></td>
                        <td><a  
                                target="_blank"><?php echo $row_content['NAME'];   ?></a> </td>
                   
                        <td><?php echo $row_content['CATEGORY'];   ?></td>
                        <td><?php echo $row_content['SUB_CATEGORY'];   ?></td>
                        <td><?php echo $row_content['DMU_ROA'];   ?></td>
                        <td><?php echo $row_content['DMU_DOSAGE'];   ?></td>
                        <td><?php echo $row_content['DMU_USAGE'];   ?></td>
                        <td><?php echo $row_content['DMU_REF'];   ?></td>
                        
                        <td><?php echo $row_content['EFF_EFFICENCY'];   ?></td>

                        <td><a onclick="open_notes_modal(<?php echo $row_content['NOTE_ID']; ?>,'disease___notes');"><i
                                    class="fa fa-sticky-note-o" aria-hidden="true"
                                    style='color:blue; cursor: pointer; font-size:15px;'></i>
                            </a>
                        </td>
                        <td>
                            <a onclick="edit_suppliments(<?php echo $row_content['NOTE_REF_ID']; ?>);">
                                <i class='fa fa-edit' style='color:black; cursor: pointer; font-size:12px;'></i>

                            </a>
                            <a onclick="return confirm('Are you sure?')"
                                href="../back_end/backend_suppliments.php?del_id=<?php echo $row_content['NOTE_REF_ID']; ?>">
                                <i class='fa fa-trash' style='color:red; cursor: pointer; font-size:14px;'></i>

                            </a></td>
                    </tr>


                    <?php }  
                    ?>




                </tbody>
            </table>

        </div>
        <div class="row" style="padding-left:15px; padding-right:65px; float: right; ">
            <div class="card-content col-md-12">

                <a>

                    <button type="submit" data-toggle="modal" data-toggle="modal" data-target="#modalAdd_supplimets"
                        class=" btn btn-success pull-right"><i class="material-icons ">add</i> Add
                        supplement</button>
                </a>
            </div>
        </div>
    </div>
</div>