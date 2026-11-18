<!-- edit note on important formulations   -->


<?php 

if(isset($_REQUEST['id_of_table_edited'])){
		 
	INCLUDE '../../../../constant-values.PHP';
    include '../../../../dbConnect.php';
	      $legal_status_id=$_REQUEST['id_of_table_edited'];
	 

 


//		selecting data from the table notes using prepaid statement
    
$query_select_legal_status= $con->prepare("SELECT * FROM `drug___legal_status`  INNER JOIN notes on notes.ref_id=drug___legal_status.id  WHERE drug___legal_status.id=? AND notes.ref_tableName='drug___legal_status' AND notes.context='LEGAL STATUS'  ");
$query_select_legal_status->bind_param("i", $legal_status_id);
$query_select_legal_status->execute();
		$result_legal_status = $query_select_legal_status->get_result();
				
            while($row__legal_status= $result_legal_status->fetch_assoc()) {
                  
 ?>

<input type="hidden" value="<?php echo $legal_status_id; ?>" name="legal_status_id">
 
<div class="well" style="background-color: #f9fcf9;">
                                        <div class="row">
                                            <div class="col-md-12">
                                                <div><br>
                                                    <label>Legal Status</label>




                                                    <input type="text" 
                                                        name="legal_status_name" class="form-control" list="legal_status_ls" autocomplete="off" value="<?php echo $row__legal_status['legal_status']; ?>">
                                                    <datalist id="legal_status_ls">
                                                        <?php
													$qry2_legal_status=mysqli_query($con, "SELECT DISTINCT legal_status	 FROM drug___legal_status ");
													while($rw2_legal_status=mysqli_fetch_array($qry2_legal_status))
													{
														$legal_status=$rw2_legal_status['legal_status'];
													?>
                                                        <option value="<?php echo $legal_status; ?>" />
                                                        <?php } ?>
                                                    </datalist>
                                                </div>
                                            </div>

                                        </div>
                                    </div>
                                    <div class="well" style="background-color: #f9fcf9;">
                                        <div class="row">
                                            <div class="col-md-12">
                                                <div><br>
                                                    <label>Reference</label>




                                                    <input type="text"  
                                                        name="legal_status_refrence" class="form-control" list="refrence_ls" value="<?php echo $row__legal_status['refrence']; ?>">
                                                    <datalist id="refrence_ls">
                                                        <?php
													$qry2_refrence=mysqli_query($con, "SELECT DISTINCT refrence	 FROM drug___legal_status ");
													while($rw2_srefrence=mysqli_fetch_array($qry2_refrence))
													{
														$refrence=$rw2_srefrence['refrence'];
													?>
                                                        <option value="<?php echo $refrence; ?>" />
                                                        <?php } ?>
                                                    </datalist>
                                                </div>
                                            </div>

                                        </div>
                                    </div>
                                     
                                    <div class="well" style="background-color: #f9fcf9;">
                                        <div class="row">
                                            <div class="col-md-12">
                                                <div><br>
                                                    <label>Part Used</label>




                                                    <input type="text"  
                                                        name="legal_status_part_used" class="form-control" value="<?php echo $row__legal_status['parts_used']; ?>">

                                                </div>
                                            </div>

                                        </div>
                                    </div>
                                   




<!---------------------	section 	for notes ---------------------------->
<?php include '../modal_edit_without_form.php';  ?>

<?php
echo generate_names_modal($row__legal_status['heading'],$row__legal_status['notes'],$row__legal_status['link'],$row__legal_status['link_word'],$row__legal_status['photo'],$row__legal_status['photo_tag'],$row__legal_status['ref_id'],$row__legal_status['id']);
?>

<!---------------------	section 	for notes  end---------------------------->





<?php
            }
}
      ?>