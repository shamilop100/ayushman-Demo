<!-- edit note on food form used   -->


<?php 

if(isset($_REQUEST['id_of_table_edited'])){
		 
	INCLUDE '../../../../constant-values.PHP';
    include '../../../../dbConnect.php';
	      $drug___dosage_id=$_REQUEST['id_of_table_edited'];
	 

 


//		selecting data from the table notes using prepaid statement
    
$query_drug___dosage_form= $con->prepare("SELECT * FROM `drug___dosage_form`  INNER JOIN notes on notes.ref_id=drug___dosage_form.id  WHERE drug___dosage_form.id=? AND notes.ref_tableName='drug___dosage_form' AND notes.context='DOSAGE FORM' ");
$query_drug___dosage_form->bind_param("i", $drug___dosage_id);
$query_drug___dosage_form->execute();
		$result_drug___dosage_form = $query_drug___dosage_form->get_result();
				
            while($row_drug___dosage_form = $result_drug___dosage_form->fetch_assoc()) {
                  
 ?>

<input type="hidden" value="<?php echo $drug___dosage_id; ?>" name="drug___dosage_id">
 
                                    
<div class="well" style="background-color: #f9fcf9;">
                                        <div class="row">
                                            <div class="col-md-12">
                                                <div><br>
                                                    <label>Part Used</label>




                                                    <input type="text"  
                                                        name="dosage_form_part" class="form-control"   value="<?php echo $row_drug___dosage_form['part_used']; ?>">
                                                    
                                                </div>
                                            </div>

                                        </div>
                                    </div>

                                    <div class="well" style="background-color: #f9fcf9;">
                                        <div class="row">
                                            <div class="col-md-12">
                                                <div><br>
                                                    <label>Brand Name</label>




                                                    <input type="text" 
                                                        name="dosage_form_brand_name" class="form-control" value="<?php echo $row_drug___dosage_form['brand_name']; ?>">

                                                </div>
                                            </div>

                                        </div>
                                    </div>
                                    <div class="well" style="background-color: #f9fcf9;">
                                        <div class="row">
                                            <div class="col-md-12">
                                                <div><br>
                                                    <label>Content Specification</label>




                                                    <input type="text" 
                                                        name="dosage_form_csp" class="form-control" value="<?php echo $row_drug___dosage_form['content_specification']; ?>">

                                                </div>
                                            </div>

                                        </div>
                                    </div>
                                    <div class="well" style="background-color: #f9fcf9;">
                                        <div class="row">
                                            <div class="col-md-12">
                                                <div><br>
                                                    <label>Company</label>




                                                    <input type="text" 
                                                        name="dosage_form_ccompany" class="form-control" list="company_df" value="<?php echo $row_drug___dosage_form['company']; ?>">
                                                    <datalist id="company_df">
                                                        <?php
													$qry2_company=mysqli_query($con, "SELECT DISTINCT company	 FROM drug___dosage_form ");
													while($rw2_company=mysqli_fetch_array($qry2_company))
													{
														$company=$rw2_company['company'];
													?>
                                                        <option value="<?php echo $company; ?>" />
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
                                                    <label>Dosage Form</label>




                                                    <input type="text"  
                                                        name="dosage_form_dform" class="form-control" list="dosage_form_df" value="<?php echo $row_drug___dosage_form['dosage_form']; ?>">
                                                    <datalist id="dosage_form_df">
                                                        <?php
													$qry2_dosage_form=mysqli_query($con, "SELECT DISTINCT dosage_form	 FROM drug___dosage_form ");
													while($rw2_dosage_form=mysqli_fetch_array($qry2_dosage_form))
													{
														$dosage_form=$rw2_dosage_form['dosage_form'];
													?>
                                                        <option value="<?php echo $dosage_form; ?>" />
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
                                                    <label>Form Used Inside</label>




                                                    <input type="text"  
                                                        name="dosage_form_fuinside" class="form-control" list="dosage_form_fuin" value="<?php echo $row_drug___dosage_form['form_used_inside']; ?>">
                                                    <datalist id="dosage_form_fuin">
                                                        <?php
													$qry2_form_used_inside=mysqli_query($con, "SELECT DISTINCT form_used_inside	 FROM drug___dosage_form ");
													while($rw2_form_used_inside=mysqli_fetch_array($qry2_form_used_inside))
													{
														$form_used_inside=$rw2_form_used_inside['form_used_inside'];
													?>
                                                        <option value="<?php echo $form_used_inside; ?>" />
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
                                                    <label>R O A</label>




                                                    <input type="text"  
                                                        name="dosage_form_roa" class="form-control" list="dosage_form_roa" value="<?php echo $row_drug___dosage_form['roa']; ?>">
                                                    <datalist id="dosage_form_roa">
                                                        <?php
													$qry2_roa=mysqli_query($con, "SELECT DISTINCT roa	 FROM drug___dosage_form ");
													while($rw2qry2_roa=mysqli_fetch_array($qry2_roa))
													{
														$roa=$rw2qry2_roa['roa'];
													?>
                                                        <option value="<?php echo $roa; ?>" />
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
                                                    <label>Dosage</label>




                                                    <input type="text" 
                                                        name="dosage_form_dosage" class="form-control" value="<?php echo $row_drug___dosage_form['dosage']; ?>">

                                                </div>
                                            </div>

                                        </div>
                                    </div>    <div class="well" style="background-color: #f9fcf9;">
                                        <div class="row">
                                            <div class="col-md-12">
                                                <div><br>
                                                    <label>Usage</label>




                                                    <input type="text"  
                                                        name="dosage_form_usage" class="form-control" value="<?php echo $row_drug___dosage_form['uses']; ?>">

                                                </div>
                                            </div>

                                        </div>
                                    </div>






<!---------------------	section 	for notes ---------------------------->
<?php include '../modal_edit_without_form.php';  ?>

<?php
echo generate_names_modal($row_drug___dosage_form['heading'],$row_drug___dosage_form['notes'],$row_drug___dosage_form['link'],$row_drug___dosage_form['link_word'],$row_drug___dosage_form['photo'],$row_drug___dosage_form['photo_tag'],$row_drug___dosage_form['ref_id'],$row_drug___dosage_form['id']);
?>

<!---------------------	section 	for notes  end---------------------------->





<?php
            }
}
      ?>