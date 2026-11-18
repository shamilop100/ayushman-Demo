<!-- php -->
<?php
$query_select_medical_users = $con->prepare("SELECT *
FROM(
SELECT DMU.mod_id DMU_MODA_ID,DMU.id DMU_ID,DMU.medicine_used MED_USED, DMU.system_of_medicine SYSTEM_OF_MEDICINE, DMU.roa ROA, DMU.dosage_form DOASGE_FORM, DMU.dosage_from_som DOSAGE_SOM,DMU.dosage DOSAGE, DMU.reference REFERENCE
FROM modal___medicine_used DMU
WHERE DMU.mod_id=?) AS MEDICAL_USES
LEFT OUTER
JOIN
(
SELECT modal___notes.ID modal___notes_ID,modal___notes.link modal___notes_LINK,modal___notes.heading modal___notes_HEADING,modal___notes.notes modal___notes_modal___notes,modal___notes.link_word modal___notes_LINK_WORD,
modal___notes.photo modal___notes_PHOTO, modal___notes.photo_tag modal___notes_PHOTO_TAG,modal___notes.ref_id modal___notes_REF_ID
FROM modal___notes
WHERE modal___notes.REF_ID IN (
SELECT ID
FROM modal___medicine_used
WHERE modal___medicine_used.mod_id=?) AND modal___notes.context='MEDICINE USED' AND modal___notes.ref_tableName='modal___medicine_used') AS MEDICAL_USES_modal___notes ON MEDICAL_USES.DMU_ID = MEDICAL_USES_modal___notes.modal___notes_REF_ID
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
FROM modal___medicine_used
WHERE modal___medicine_used.mod_id=?) AND context='MEDICINE USED MODALITY' AND ref_tableName='modal___medicine_used') AS efficency_set
GROUP BY ref_id) EFF ON EFF_REF_ID=DMU_ID  ORDER BY SYSTEM_OF_MEDICINE DESC
 ");
$query_select_medical_users->bind_param("iii", $modality_id,$modality_id,$modality_id);
$query_select_medical_users->execute();
$result_query_select_medical_users = $query_select_medical_users->get_result();
?>

<!-- php section end -->


<div class="card" style="margin-top:-10px">
    <div class="row" style="padding-left:15px; padding-right:15px" id="medicine">
        <div class="card-content col-md-12">
            <h3 class="title"><b>
                    <font color="green">Medicine Used</font>
                </b></h3>

            <table class="table table-bordered">
                <thead class="text-success" bgcolor="#e0ffe0">
                    <td width="5%" align="center"><b>SLNO</b></td>
                    <th><b>Medicine Used</b></th>
                    <th><b>System of Medicine</b></th>
                    <th><b>ROA</b></th>


                    <th><b>Dosage Form</b></th>
                    <th><b>Dosage From SOM</b></th>
                    <th><b>Dosage</b></th>
                    <th><b>Reference</b></th>
                    <th><b>Efficiency Set</b></th>
                    <th><b>Notes</b></th>
                    <th><b>Actions</b></th>

                </thead>
                <tbody>


                    <?php 
       
                $n=1;
                while($row_medical_users= $result_query_select_medical_users->fetch_assoc()) {  
                    
               ?>
                    <tr>
                        <td><?php echo $n++ ?></td>
                        <td><b><?php echo $row_medical_users['MED_USED']; ?></b>

                        </td>
                        <td><?php echo $row_medical_users['SYSTEM_OF_MEDICINE']; ?></td>
                        <td><?php echo $row_medical_users['ROA']; ?></td>


                        <td><?php echo $row_medical_users['DOASGE_FORM']; ?></td>
                        <td><?php echo $row_medical_users['DOSAGE_SOM']; ?></td>
                        <td><?php echo $row_medical_users['DOSAGE']; ?></td>
                        <td><?php echo $row_medical_users['REFERENCE']; ?></td>
                        <td><?php echo $row_medical_users['EFF_EFFICENCY']; ?></td>
                        <td><a
                                onclick="open_notes_modal(<?php echo $row_medical_users['modal___notes_ID']; ?>,'modal___notes');"><i
                                    class="fa fa-sticky-note-o" aria-hidden="true"
                                    style='color:blue; cursor: pointer; font-size:15px;'></i>
                            </a>
                        </td>
                        <td>
                            <a
                                onclick="edit_note_modalwithout_form(<?php echo $row_medical_users['modal___notes_REF_ID']; ?>,'modalEdit_medicine_used','Medicines_Used');">
                                <i class='fa fa-edit' style='color:black; cursor: pointer; font-size:12px;'></i>

                            </a>
                            <a onclick="return confirm('Are you sure?')"
                                href="../back_end/backend_medicine_used.php?del_id=<?php echo $row_medical_users['DMU_ID']; ?>">
                                <i class='fa fa-trash' style='color:red; cursor: pointer; font-size:14px;'></i>

                            </a></td>

                    </tr>
                    <?php } ?>
                </tbody>
            </table>
        </div>
        <div class="row" style="padding-left:15px; padding-right:65px; float: right; ">
            <div class="card-content col-md-12">

                <a>

                    <button type="submit" data-toggle="modal" data-toggle="modal" data-target="#modalAdd_medicine_users"
                        class=" btn btn-success pull-right"><i class="material-icons ">add</i> Add
                        Medicine Used</button>
                </a>
            </div>
        </div>
    </div>

</div>