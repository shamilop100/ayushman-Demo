<!-- edit note on sources  -->


<?php 

if(isset($_REQUEST['id_of_table_edited'])){
		 
	INCLUDE '../../../../constant-values.PHP';
    include '../../../../dbConnect.php';
	       $doasage_form_id=$_REQUEST['id_of_table_edited'];
	 

 


//		selecting data from the table notes using prepaid statement
    
$query_suppliments___dosage_forms_single= $con->prepare("SELECT * FROM suppliments___dosage_forms_single   INNER JOIN suppliments___note ON suppliments___dosage_forms_single.id= suppliments___note.ref_id AND suppliments___note.ref_tableName=?  AND suppliments___note.context=? and suppliments___dosage_forms_single.id=?");
$query_suppliments___dosage_forms_single->bind_param("ssi",$suppliments___dosage_forms_single,$SOURCES, $doasage_form_id);
$suppliments___dosage_forms_single="suppliments___dosage_forms_single";
$SOURCES="DOSAGE FORM SINGLE";
$query_suppliments___dosage_forms_single->execute();
		$result_sources = $query_suppliments___dosage_forms_single->get_result();
				
            while($row_dosage_form = $result_sources->fetch_assoc()) {
                  
 ?>

<input type="hidden" value="<?php echo $doasage_form_id; ?>" name="doasage_form_id">
 
 
 
                               
    
                                
                                   
                                
<div class="well" style="background-color: #f9fcf9;">
                                        <div class="row">
                                            <div class="col-md-12">
                                                <div><br>
                                                    <label>Brand Name</label>




                                                    <input type="text" name="dosage_brand_name" class="form-control"
                                                        list="dosage_brand_name" value="<?php echo $row_dosage_form['brand_name']; ?>">
                                                    <datalist id="dosage_brand_name">
                                                        <?php
													$qry2_name=mysqli_query($con, "SELECT DISTINCT brand_name	 FROM suppliments___dosage_forms_single ");
													while($rw2_name=mysqli_fetch_array($qry2_name))
													{
														$name=$rw2_name['name'];
													?>
                                                        <option value="<?php echo $name; ?>" />
                                                        <?php } ?>
                                                    </datalist>
                                                </div>
                                            </div>

                                        </div>
                                    </div>








                                    <div class="well" style="background-color: #f9fcf9;">
                                        <div class="row">
                                            <div class="col-md-6">
                                                <div><br>
                                                    <label>Content Specifications</label>




                                                    <input type="text" name="dosage_content_sp" class="form-control" value="<?php echo $row_dosage_form['content_specifications']; ?>">

                                                </div>
                                            </div>



                                            <div class="col-md-6">
                                                <div><br>
                                                    <label>Company</label>



                                                    <input type="text" name="dosage_company" class="form-control"
                                                        list="dosage_company" value="<?php echo $row_dosage_form['company']; ?>">
                                                    <datalist id="dosage_company">
                                                        <?php
													$qry2_company=mysqli_query($con, "SELECT DISTINCT company	 FROM suppliments___dosage_forms_single ");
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
                                            <div class="col-md-6">
                                                <div><br>
                                                    <label>Dosage Form</label>


                                                    <input type="text" name="dosage_form" class="form-control"
                                                        list="dosage_form" value="<?php echo $row_dosage_form['dosage_form']; ?>">
                                                    <datalist id="dosage_form">
                                                        <?php
													$qry2_dosage_form=mysqli_query($con, "SELECT DISTINCT dosage_form	 FROM suppliments___dosage_forms_single ");
													while($rw2_dosage_form=mysqli_fetch_array($qry2_dosage_form))
													{
														$dosage_form=$rw2_dosage_form['dosage_form'];
													?>
                                                        <option value="<?php echo $dosage_form; ?>" />
                                                        <?php } ?>
                                                    </datalist>



                                                </div>
                                            </div>



                                            <div class="col-md-6">
                                                <div><br>
                                                    <label>Form Used</label>




                                                    <input type="text" name="dosage_form_used" class="form-control" value="<?php echo $row_dosage_form['form_used']; ?>">

                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="well" style="background-color: #f9fcf9;">
                                        <div class="row">
                                            <div class="col-md-6">
                                                <div><br>
                                                    <label>ROA</label>




                                                    <input type="text" name="dosage_roa" class="form-control" value="<?php echo $row_dosage_form['roa']; ?>">

                                                </div>
                                            </div>



                                            <div class="col-md-6">
                                                <div><br>
                                                    <label>Dosage</label>




                                                    <input type="text" name="dosage_dosage" class="form-control" value="<?php echo $row_dosage_form['dosage']; ?>">

                                                </div>
                                            </div>
                                        </div>
                                    </div>    
                              
                                 
                                 
                            





<!---------------------	section 	for notes ---------------------------->
<?php include '../modal_edit_without_form_suppliments.php';  ?>

<?php
echo generate_names_modal($row_dosage_form['heading'],$row_dosage_form['notes'],$row_dosage_form['link'],$row_dosage_form['link_word'],$row_dosage_form['photo'],$row_dosage_form['photo_tag'],$row_dosage_form['ref_id'],$row_dosage_form['id']);
?>

<!---------------------	section 	for notes  end---------------------------->





<?php
            }
}
      ?>