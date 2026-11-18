<!-- php -->
<?php
$query_select_medical_users = $con->prepare("SELECT *
FROM(
SELECT DMU.suppl_id DMU_suppl_id,DMU.id DMU_ID,DMU.`type` DMU_TYPE,DMU.diseases DMU_DISEASE,DMU.disease_condition DMU_CONDITION,
DMU.ROA DMU_ROA,DMU.dosage_form DMU_DOSAGE_FORM,DMU.dosage DMU_DOSAGE,DMU.referene DMU_REFRENCE
FROM suppliments___medical_uses DMU
WHERE DMU.suppl_id=?) AS MEDICAL_USES
LEFT OUTER
JOIN
(
SELECT suppliments___note.ID NOTES_ID,suppliments___note.link NOTES_LINK,suppliments___note.heading NOTES_HEADING,suppliments___note.notes NOTES_NOTES,suppliments___note.link_word NOTES_LINK_WORD,
suppliments___note.photo NOTES_PHOTO, suppliments___note.photo_tag NOTES_PHOTO_TAG,suppliments___note.ref_id suppliments___note_REF_ID
FROM suppliments___note
WHERE suppliments___note.REF_ID IN (
SELECT ID
FROM suppliments___medical_uses
WHERE suppliments___medical_uses.suppl_id=?) AND suppliments___note.context='MEDICAL USERS' AND suppliments___note.ref_tableName='suppliments___medical_uses') AS MEDICAL_USES_suppliments___note ON MEDICAL_USES.DMU_ID = MEDICAL_USES_suppliments___note.suppliments___note_REF_ID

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
FROM suppliments___medical_uses
WHERE suppliments___medical_uses.suppl_id=?) AND context='MEDICAL USERS SUPPLIMENTS' AND ref_tableName='suppliments___medical_uses') AS efficency_set
GROUP BY ref_id) EFF ON EFF_REF_ID=DMU_ID
");
$query_select_medical_users->bind_param("iii", $suppliments_id,$suppliments_id,$suppliments_id);
$query_select_medical_users->execute();
$result_query_select_medical_users = $query_select_medical_users->get_result();
?>

<!-- php section end -->


<div class="card" style="margin-top:-10px">
    <div class="row" style="padding-left:15px; padding-right:15px" id="medical">
        <div class="card-content col-md-12">
            <h3 class="title"><b>
                    <font color="green">Medical Uses</font>
                </b></h3>

            <table class="table table-bordered">
                <thead class="text-success" bgcolor="#e0ffe0">
                    <td width="5%" align="center"><b>SLNO</b></td>
                    <th><b>Type</b></th>
                    <th><b>Disease/Action</b></th>
                    <th><b>Disease Condition</b></th>
 
                    <th><b>ROA</b></th>
                    <th><b>Dosage Form</b></th>
                    <th><b>Dosage</b></th>
                    <th><b>Reference</b></th>
                    <th><b>Reliability</b></th>
                    <th><b>Notes</b></th>
                    <th><b>Actions</b></th>

                </thead>
                <tbody>

              
                    <?php 
                $ref_data=0;
                $n=1;
                while($row_medical_users= $result_query_select_medical_users->fetch_assoc()) {  
                    
                  ?>
                    <tr>
                        <td><?php echo $n++ ?></td>
                        <td><?php    
                        if($row_medical_users['DMU_TYPE']==0){
echo "Theraputic Action";

                        }else if($row_medical_users['DMU_TYPE']==1){
                            echo "In Disease";
                        }else{
                            echo"In Signs &
                            Sypmtoms";
                        }



                        ?>
                        
                        </td>
                        <td><b><?php echo $row_medical_users['DMU_DISEASE']; ?></b></td>
                        <td><?php echo $row_medical_users['DMU_CONDITION']; ?></td>
                     
                        <td><?php echo $row_medical_users['DMU_ROA']; ?></td>
                        <td><?php echo $row_medical_users['DMU_DOSAGE_FORM']; ?></td>
                        <td><?php echo $row_medical_users['DMU_DOSAGE']; ?></td>
                        <td><?php echo $row_medical_users['DMU_REFRENCE']; ?></td>
                        <td><?php echo $row_medical_users['EFF_EFFICENCY']; ?></td>
                        <td><a onclick="open_notes_modal(<?php echo $row_medical_users['NOTES_ID']; ?>,'suppliments___note');"><i
                                    class="fa fa-sticky-note-o" aria-hidden="true"
                                    style='color:blue; cursor: pointer; font-size:15px;'></i>
                            </a>
                        </td>
                        <td>
                            <a
                                onclick="edit_note_modalwithout_form(<?php echo $row_medical_users['suppliments___note_REF_ID']; ?>,'modalEdit_medical_usesDetailes','Medical_uses');">
                                <i class='fa fa-edit' style='color:black; cursor: pointer; font-size:12px;'></i>

                            </a>
                            <a onclick="return confirm('Are you sure?')"
                                href="../back_end/backend_medical_users.php?del_id=<?php echo $row_medical_users['DMU_ID']; ?>">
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

                    <button type="submit" data-toggle="modal" data-toggle="modal" data-target="#modalAdd_medical_users"
                        class=" btn btn-success pull-right"><i class="material-icons ">add</i> Add
                        Medical Uses</button>
                </a>
            </div>
        </div>
    </div>
	<!--			php for selecting the MEDICAL USES notes of sulliments-->
    
    <?php

$stmt_selct_general_notes = $con->prepare("SELECT * FROM suppliments___note WHERE ref_tableName=? and ref_id=? and context=? order by heading");
$stmt_selct_general_notes->bind_param("sis", $ref_table_name, $suppliments_id, $context);

$ref_table_name = "suppliments___medical_uses";
$context = "MEDICAL USES NOTES";

$stmt_selct_general_notes->execute();
$result_gen_notes = $stmt_selct_general_notes->get_result();
  $numberofrows = $result_gen_notes->num_rows;
?>
			<!--			php for selecting the MEDICAL USES notes of sulliments end-->
			<div class="row" style="padding-left:15px; padding-right:15px">
            
				<div class="card-content col-md-12">
                <?php if($numberofrows!=0){ ?>
                <h3 class="title"><b>
                    <font color="green">Medical Uses Notes</font>
                </b></h3>
                <?php } ?>
                    <?php 
                    $hedaing='';
                    while ($row_gen_notes = $result_gen_notes->fetch_assoc()) {
                        if($hedaing!=$row_gen_notes['heading']){
                        ?>
						<font color="green"><b><?php echo $row_gen_notes['heading']; ?> </b></font>
						<?php
                         $hedaing=$row_gen_notes['heading'];
                    }
    $description = $row_gen_notes['notes'];
 
    
    ?>
						<table class="table" id="dataTable" width="100%" cellspacing="0" >
							<tbody>
								<tr>
									<td width="80%">
										<p align="justify"><?php if ($description != "") {
        echo $description ;
    }?></p>
									</td>
<?php if($row_gen_notes['photo']!="../images/No_Image.png"){ ?>
									<td width="10%">

										<img src="<?php echo $row_gen_notes['photo']; ?>" style="width:100px;" />
										<?php $note_id = $row_gen_notes['id'];?>
									</td>
<?php } ?>
									<td width="10%"><a onclick="edit_note_modal(<?php echo $row_gen_notes['id']; ?>,'General');">
											<i class='fa fa-edit' style='color:green; cursor: pointer;'></i>

										</a>

										<a onclick="return confirm('Are you sure?');" href="../back_end/notes_modal_suppliments.php?del_id_notes_gen=<?php echo $row_gen_notes['id']; ?>">
											<i class='fa fa-trash'  style='color:green; color:red '></i>

										</a>
									</td>
								</tr>
							</tbody>
						</table>
						<p><?php }
?></p>


				</div>
			</div>
			<!--			 selecting the general notes of sulliments end-->
    <div class="row" style="padding-left:15px; padding-right:65px; float: right; ">
        <div class="card-content col-md-12">

            <a>

                <button type="submit" data-toggle="modal" data-toggle="modal" data-target="#modalAdd_description_medical_uses"
                    class=" btn btn-success pull-right"><i class="material-icons ">add</i> Add
                    Notes</button>
   
            </a>
               <!--	  add Notes / Description   -->
					
						<?php 
				 
                 echo create_modal_code_suppliments("modalAdd_description_medical_uses", $suppliments_id ,"suppliments___medical_uses","MEDICAL USES NOTES","Medical_uses"); ?>

                 <!--	 add Notes / Description end  -->
        </div>
    </div>
</div>