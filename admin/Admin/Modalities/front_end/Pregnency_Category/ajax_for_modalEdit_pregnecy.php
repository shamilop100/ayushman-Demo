<!-- edit note on general drugs on add drugs -->


<?php 

if(isset($_REQUEST['id_of_table_edited'])){
		 
	INCLUDE '../../../constant-values.PHP';
    include '../../../../dbConnect.php';
	        $medical_use=$_REQUEST['id_of_table_edited'];
	 
 

// selecting datalist data 
$qry2_pregnancy_category = $con->prepare("SELECT DISTINCT pregnancy_category  FROM modal___pregnency_conditions ");
$qry2_pregnancy_category->execute();
$pregnancy_category = $qry2_pregnancy_category->get_result();



// selecting datalist data 
$qry2_roa = $con->prepare("SELECT DISTINCT roa  FROM modal___pregnency_conditions ");
$qry2_roa->execute();
$qry2_qry2_roa = $qry2_roa->get_result();
 


// selecting datalist data 
$qry2_reference = $con->prepare("SELECT DISTINCT reference  FROM modal___pregnency_conditions ");
$qry2_reference->execute();
$qry2_qry2_reference = $qry2_reference->get_result();
 
 

//		selecting data from the table notes using prepaid statement
    
$query_select_medical_users= $con->prepare("SELECT MCI.id ID,MCI.mod_id MOD_ID,MCI.`pregnancy_category` PREG_CAT, MCI.roa ROA,MCI.reference REF,MNOTES.ID NOTE_ID,MNOTES.heading NOTE_HEAD,MNOTES.notes NOTES,MNOTES.link LINK, MNOTES.link_word LINK_WORD,MNOTES.photo PHOTO,MNOTES.photo_tag PHOTO_TAG
FROM modal___pregnency_conditions MCI
INNER JOIN modal___notes MNOTES
WHERE MCI.id=MNOTES.ref_id AND MNOTES.ref_tableName='modal___pregnency_conditions' AND MNOTES.context='PREGNENCY CONDITION' AND MCI.id=?
ORDER BY MCI.id");
$query_select_medical_users->bind_param("i", $medical_use);
$query_select_medical_users->execute();
		$result_medical_users = $query_select_medical_users->get_result();
				
            while($row_cpregnency = $result_medical_users->fetch_assoc()) {
               
                
 
                
 ?>

<input type="hidden" value="<?php echo $medical_use; ?>" name="pregnency_id">

<div class="well" style="background-color: #f9fcf9;">
                                        <div class="row">
                                            <div class="col-md-12">
                                                <div class="form-group label-floating">
                                                    <label class="control-label">Pregnancy Category</label>

                                                    <input type="text" name="pregnency_category" class="form-control"
                                                        list="category_preg" value="<?php echo $row_cpregnency['PREG_CAT'];  ?>">
                                                    <datalist id="category_preg">
                                                        <?php
												
													while($qry2_indica=mysqli_fetch_array($pregnancy_category))
													{
														$pregnancy_categor=$qry2_indica['pregnancy_category'];
													 ?>

                                                        <option value="<?php echo $pregnancy_categor; ?>" />
                                                        <?php } ?>
                                                    </datalist>

                                                </div>
                                            </div>


                                        </div>


                                        <div class="row">
                                            <div class="col-md-6">
                                                <div class="form-group label-floating">


                                                    <label class="control-label">R O A</label>

                                                    <input type="text" name="pregnency_roa" class="form-control"
                                                        list="contra_roa" value="<?php echo $row_cpregnency['ROA'];  ?>">
                                                    <datalist id="contra_roa">
                                                        <?php

                                                while($refer=mysqli_fetch_array($qry2_qry2_roa))
                                                {
                                                    $roa=$refer['roa'];
                                                ?>

                                                        <option value="<?php echo $roa; ?>" />
                                                        <?php } ?>
                                                    </datalist>

                                                </div>
                                            </div>
                                            <div class="col-md-6">
                                                <div class="form-group label-floating">
                                                    <label class="control-label">Reference</label>

                                                    <input type="text" name="pregnency_ref" class="form-control"
                                                        list="contra_ref" value="<?php echo $row_cpregnency['REF'];  ?>">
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
echo generate_names_modal($row_cpregnency['NOTE_HEAD'],$row_cpregnency['NOTES'],$row_cpregnency['LINK'],$row_cpregnency['LINK_WORD'],$row_cpregnency['PHOTO'],$row_cpregnency['PHOTO_TAG'],$row_cpregnency['ID'],$row_cpregnency['NOTE_ID']);
?>
<!--	drug general names end-->
<!---------------------	section 	for notes  end---------------------------->





<?php
            }
}
      ?>





<!-- delete image  -->