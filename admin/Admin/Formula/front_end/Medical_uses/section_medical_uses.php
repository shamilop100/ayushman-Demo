<!-- php -->
<?php
$query_select_medical_users = $con->prepare("SELECT *
FROM(
SELECT DMU.for_id DMU_for_id,DMU.id DMU_ID,DMU.`type` DMU_TYPE,DMU.medical_use_Type as DMU_USE_TYPE, DMU.diseases DMU_DISEASE,DMU.disease_condition DMU_CONDITION,
DMU.ROA DMU_ROA,DMU.dosage DMU_DOSAGE,DMU.referene DMU_REFRENCE
FROM for___medical_uses DMU
WHERE DMU.for_id=?) AS MEDICAL_USES
LEFT OUTER
JOIN
(
SELECT for___notes.ID NOTES_ID,for___notes.link NOTES_LINK,for___notes.heading NOTES_HEADING,for___notes.notes NOTES_NOTES,for___notes.link_word NOTES_LINK_WORD,
for___notes.photo NOTES_PHOTO, for___notes.photo_tag NOTES_PHOTO_TAG,for___notes.ref_id for___notes_REF_ID
FROM for___notes
WHERE for___notes.REF_ID IN (
SELECT ID
FROM for___medical_uses
WHERE for___medical_uses.for_id=?) AND for___notes.context='MEDICAL USERS FORMULA' AND for___notes.ref_tableName='for___medical_uses') AS MEDICAL_USES_for___notes ON MEDICAL_USES.DMU_ID = MEDICAL_USES_for___notes.for___notes_REF_ID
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
FROM for___medical_uses
WHERE for___medical_uses.for_id=?) AND context='MEDICAL USERS FORMULA' AND ref_tableName='for___medical_uses') AS efficency_set
GROUP BY ref_id) EFF ON EFF_REF_ID=DMU_ID ORDER BY DMU_USE_TYPE 
");
$query_select_medical_users->bind_param("iii", $formula_id,$formula_id,$formula_id);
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
                <thead class="text-success">
                    <td width="5%" align="center"><b>SLNO</b></td>
                    <th><b>Type</b></th>
                    <th><b>Disease/Action</b></th>
                    <th><b>Disease Condition</b></th>
 
                    <th><b>ROA</b></th>
                  
                    <th><b>Dosage</b></th>
                    <th><b>Reference</b></th>
                    <th><b>Reliability</b></th>
                    <th><b>Notes</b></th>
                    <th><b>Actions</b></th>

                </thead>
                <tbody>
                <tr bgcolor="#e0ffe0">
                        <td colspan=12><b>
                                <font color="green">Classical Indications</font>
                            </b></td>
                    </tr>
              
                    <?php 
                $ref_data=0;
                $n=1;
                while($row_medical_users= $result_query_select_medical_users->fetch_assoc()) {  
                    
                    if($row_medical_users['DMU_USE_TYPE']!=$ref_data){
                        $ref_data=$row_medical_users['DMU_USE_TYPE'];
                       $n=1;
                   ?>
                   <tr bgcolor="#e0ffe0">
                       <td colspan=12><b>
                               <font color="green">Pharmacological Action</font>
                           </b></td>
                   </tr>

                   <?php }  ?>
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
                       
                        <td><?php echo $row_medical_users['DMU_DOSAGE']; ?></td>
                        <td><?php echo $row_medical_users['DMU_REFRENCE']; ?></td>
                        <td><?php echo $row_medical_users['EFF_EFFICENCY']; ?></td>
                        <td><a onclick="open_notes_modal(<?php echo $row_medical_users['NOTES_ID']; ?>,'for___notes');"><i
                                    class="fa fa-sticky-note-o" aria-hidden="true"
                                    style='color:blue; cursor: pointer; font-size:15px;'></i>
                            </a>
                        </td>
                        <td>
                            <a
                                onclick="edit_note_modalwithout_form(<?php echo $row_medical_users['for___notes_REF_ID']; ?>,'modalEdit_medical_usesDetailes_for','Medical_uses');">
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

$stmt_selct_general_notes = $con->prepare("SELECT * FROM for___notes WHERE ref_tableName=? and ref_id=? and context=? order by heading");
$stmt_selct_general_notes->bind_param("sis", $ref_table_name, $formula_id, $context);

$ref_table_name = "for___medical_uses";
$context = "MEDICAL USES NOTES FORMULA";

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
                     $main_heading="";
                    while ($row_gen_notes = $result_gen_notes->fetch_assoc()) {
                        if($main_heading!=$row_gen_notes['heading']){
                        ?>
						<font color="green"><b><?php echo $row_gen_notes['heading']; ?> </b></font>
						<?php
  $main_heading=$row_gen_notes['heading']; }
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
									<td width="10%"><a onclick="edit_note_modal(<?php echo $row_gen_notes['id']; ?>,'Medical_Uses');">
											<i class='fa fa-edit' style='color:green; cursor: pointer;'></i>

										</a>

										<a onclick="return confirm('Are you sure?');" href="../back_end/notes_modal_for.php?del_id_notes_gen=<?php echo $row_gen_notes['id']; ?>">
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

                <button type="submit" data-toggle="modal" data-toggle="modal" data-target="#modalAdd_description_medical_formula"
                    class=" btn btn-success pull-right"><i class="material-icons ">add</i> Add
                    Notes</button>
   
            </a>
               <!--	  add Notes / Description   -->
					
						<?php 
				 
                 echo create_modal_code_suppliments("modalAdd_description_medical_formula", $formula_id ,"for___medical_uses","MEDICAL USES NOTES FORMULA","Medical_uses"); ?>

                 <!--	 add Notes / Description end  -->
        </div>
    </div>
</div>