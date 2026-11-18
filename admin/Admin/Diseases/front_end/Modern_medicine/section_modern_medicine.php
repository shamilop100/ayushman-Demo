<!-- php section -->

<?php
 



// select for 


$query_select_for___contents = $con->prepare("SELECT * 
FROM(
SELECT DMU.dis_id DMU_DIS_ID,DMU.id DMU_ID,DMU.conditions DMU_USE_CONDT,DMU.`category` DMU_CATEG,
	DMU.theraputic_class DMU_THER_CALS,DMU.generic_name DMU_GEN_NAME,DMU.dosage DMU_DOSAGE,DMU.dosage_form DMU_DOSAGE_FRM,DMU.roa DMU_ROA,DMU.legal_status DMU_LEGA_ST
FROM disease___modern_medicine DMU
WHERE DMU.dis_id=?) AS  FORMULA
LEFT OUTER
JOIN
	(
SELECT disease___notes.ID NOTE_ID,disease___notes.link NOTE_LINK,disease___notes.heading NOTE_HEADING,disease___notes.NOTES NOTE_NOTES,disease___notes.link_word NOTE_LINK_WORD,
	disease___notes.photo NOTE_PHOTO, disease___notes.photo_tag NOTE_PHOTO_TAG,disease___notes.ref_id NOTE_REF_ID
FROM disease___notes
WHERE disease___notes.ref_id IN (
SELECT ID
FROM disease___modern_medicine
WHERE disease___modern_medicine.dis_id=?) AND disease___notes.context='MODERN MEDICINE' AND disease___notes.ref_tableName='disease___modern_medicine'
	) AS DIS_NOTES ON DIS_NOTES.NOTE_REF_ID=FORMULA.DMU_ID
 ");
$query_select_for___contents->bind_param("ii",$Diseases_id,$Diseases_id );
 
$query_select_for___contents->execute();
$result_content = $query_select_for___contents->get_result();

 
 

?>


<div class="card" style="margin-top:-10px">
    <div class="row" style="padding-left:15px; padding-right:15px" id="modern">
        <div class="card-content col-md-12">
            <h3 class="title"><b>
                    <font color="green">Modern Medicine</font>
                </b></h3>












            <br>

            <table class="table table-bordered">
                <thead class="text-success" bgcolor="#e0ffe0">
                    <td width="5%" align="center"><b>SLNO</b></td>
              
                    <th><b>Diseases</b></th>
                    <th><b>Diseases Condition</b></th>
                    <th><b> Category </b></th>
                    <th><b> Theraputic Class </b></th>
                    <th><b> Generic Name</b></th>
                     <th><b>Dosage</b></th>
                     <th><b>Dosage Form</b></th>
                     <th><b>R O A</b></th>
                     <th><b>Legal Status</b></th>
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
                        <td><b><?php  echo $row_single_dis['name']; ?> </b></td>

                       
                      
                     
                        <td><?php echo $row_content['DMU_USE_CONDT'];   ?></td>
                        <td><?php echo $row_content['DMU_CATEG'];   ?></td>
                        <td><?php echo $row_content['DMU_THER_CALS'];   ?></td>
                        <td><?php echo $row_content['DMU_GEN_NAME'];   ?></td>
                        <td><?php echo $row_content['DMU_DOSAGE'];   ?></td>
                        <td><?php echo $row_content['DMU_DOSAGE_FRM'];   ?></td>
                        <td><?php echo $row_content['DMU_ROA'];   ?></td>
                        <td><?php echo $row_content['DMU_LEGA_ST'];   ?></td>
                       

                        <td><a onclick="open_notes_modal(<?php echo $row_content['NOTE_ID']; ?>,'disease___notes');"><i
                                    class="fa fa-sticky-note-o" aria-hidden="true"
                                    style='color:blue; cursor: pointer; font-size:15px;'></i>
                            </a>
                        </td>
                        <td>
                            <a onclick="edit_modern_med(<?php echo $row_content['DMU_ID']; ?>);">
                                <i class='fa fa-edit' style='color:black; cursor: pointer; font-size:12px;'></i>

                            </a>
                            <a onclick="return confirm('Are you sure?')"
                                href="../back_end/backend_modern_med.php?del_id=<?php echo $row_content['NOTE_REF_ID']; ?>">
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

                    <button type="submit" data-toggle="modal" data-toggle="modal" data-target="#modalAdd_modern_med"
                        class=" btn btn-success pull-right"><i class="material-icons ">add</i> Add
                        Modern Medicine</button>
                </a>
            </div>
        </div>
    </div>
</div>