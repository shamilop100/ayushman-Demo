<!-- edit note on general drugs on add drugs -->


<?php 

if(isset($_REQUEST['id_of_table_edited'])){
		 
	INCLUDE '../../../constant-values.PHP';
    include '../../../../dbConnect.php';
	        $medical_use=$_REQUEST['id_of_table_edited'];
	 
 
 

// selecting datalist data 
$qry2_legals_status= $con->prepare("SELECT DISTINCT legals_status  FROM modal___legal_status ");
$qry2_legals_status->execute();
$row_legals_status = $qry2_legals_status->get_result();
 


// selecting datalist data 
$qry2_reference = $con->prepare("SELECT DISTINCT reference  FROM modal___legal_status ");
$qry2_reference->execute();
$qry2_qry2_reference = $qry2_reference->get_result();
 

//		selecting data from the table notes using prepaid statement
    
$query_select_medical_users= $con->prepare("SELECT MCI.id ID,MCI.mod_id MOD_ID,MCI.`legals_status` LEGAL_STATUS, MCI.reference REFERENCE,MNOTES.ID NOTE_ID,MNOTES.heading NOTE_HEAD,MNOTES.notes NOTES,MNOTES.link LINK, MNOTES.link_word LINK_WORD,MNOTES.photo PHOTO,MNOTES.photo_tag PHOTO_TAG
FROM modal___legal_status MCI
INNER JOIN modal___notes MNOTES
WHERE MCI.id=MNOTES.ref_id AND MNOTES.ref_tableName='modal___legal_status' AND MNOTES.context='LEGAL STATUS' AND MCI.id=?
ORDER BY MCI.id");
$query_select_medical_users->bind_param("i", $medical_use);
$query_select_medical_users->execute();
		$result_medical_users = $query_select_medical_users->get_result();
				
            while($row_legal_status = $result_medical_users->fetch_assoc()) {
               
                
 
                
 ?>

<input type="hidden" value="<?php echo $medical_use; ?>" name="edit_legalStatus_id">
<div class="well" style="background-color: #f9fcf9;">
                                        <div class="row">
                                            <div class="col-md-12">
                                                <div class="form-group label-floating">
                                                    <label class="control-label">legal Status</label>

                                                    <input type="text" name="legal_status" class="form-control"
                                                        list="category_preg"  value="<?php echo $row_legal_status['LEGAL_STATUS']; ?>">
                                                    <datalist id="category_preg">
                                                        <?php
												
													while($legals_status=mysqli_fetch_array($row_legals_status))
													{
														$legals_status=$legals_status['legals_status'];
													 ?>

                                                        <option value="<?php echo $legals_status; ?>" />
                                                        <?php } ?>
                                                    </datalist>

                                                </div>
                                            </div>


                                        </div>


                                        <div class="row">
                                      
                                            <div class="col-md-12">
                                                <div class="form-group label-floating">
                                                    <label class="control-label">Reference</label>

                                                    <input type="text" name="reference" class="form-control"
                                                        list="contra_ref" value="<?php echo $row_legal_status['REFERENCE']; ?>">
                                                    <datalist id="contra_ref">
                                                        <?php
												
													while($refer=mysqli_fetch_array($qry2_qry2_reference))
													{
														$reference=$refer['reference'];
													 ?>

                                                        <option value="<?php echo $reference; ?>" />
                                                        <?php } ?>
                                                    </datalist>

                                                </div>
                                            </div>
                                        </div>





                                    </div>
<input type="hidden" name="ref_table_name" value="drug___medical_uses" />
<script>
$('.tokenize-sample-demo1').chosen({

    width: "95%"
})
</script>

<!---------------------	section 	for notes ---------------------------->
<?php include '../modal_edit_without_form_modality.php';  ?>

<?php
echo generate_names_modal($row_legal_status['NOTE_HEAD'],$row_legal_status['NOTES'],$row_legal_status['LINK'],$row_legal_status['LINK_WORD'],$row_legal_status['PHOTO'],$row_legal_status['PHOTO_TAG'],$row_legal_status['ID'],$row_legal_status['NOTE_ID']);
?>
<!--	drug general names end-->
<!---------------------	section 	for notes  end---------------------------->





<?php
            }
}
      ?>





<!-- delete image  -->