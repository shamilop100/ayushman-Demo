<!-- edit note on important formulations   -->


<?php 

if(isset($_REQUEST['id_of_table_edited'])){
		 
	INCLUDE '../../../../constant-values.PHP';
    include '../../../../dbConnect.php';
	       $lab_values_id=$_REQUEST['id_of_table_edited'];
	  

           // selecting datalist data drug___lab_values
           $qry2_drug___lab_values = $con->prepare('SELECT DISTINCT type FROM drug___lab_values WHERE TYPE NOT IN ("Physical Test","Chemical Test","Heavy Metal Test","Microscopic Test","Bacteriological Test","Test for Pesticides","Chromatographic","Fingerprinting Test")');
           $qry2_drug___lab_values->execute();
           $qry2__drug___lab_values = $qry2_drug___lab_values->get_result();
         
 


//		selecting data from the table notes using prepaid statement
    
$query_select_lab_values= $con->prepare("SELECT * FROM `drug___lab_values`  INNER JOIN notes on notes.ref_id=drug___lab_values.id  WHERE drug___lab_values.id=? AND notes.ref_tableName='drug___lab_values' AND notes.context='LAB VALUES'");
$query_select_lab_values->bind_param("i", $lab_values_id);
$query_select_lab_values->execute();
		$result_lab_values = $query_select_lab_values->get_result();
				
            while($row__lab_values= $result_lab_values->fetch_assoc()) {
                  
 ?>

<input type="hidden" value="<?php echo $lab_values_id; ?>" name="lab_values_id">
 

 
                                   
<div class="well" style="background-color: #f9fcf9;">
                                        <div class="row">
                                            <div class="col-md-12">
                                                <div><br>
                                                    <label>Type</label>


                                                    <input type="text"  
                                                        name="lab_values_type" class="form-control" list="type_for_lv" value="<?php echo $row__lab_values['type']; ?>" required>
                                                        <datalist id="type_for_lv"  >
                                                        <option value="Physical Test">Physical Test</option>
														<option value="Chemical Test">Chemical Test</option>
														<option value="Heavy Metal Test">Heavy Metal Test</option>
														<option value="Microscopic Test">Microscopic Test</option>
														<option value="Bacteriological Test">Bacteriological Test</option>
														<option value="Test for Pesticides">Test for Pesticides</option>
														<option value="Chromatographic Fingerprinting Test">Chromatographic Fingerprinting Test</option>
                                                        <?php
												
													while($qry2_lab_values=mysqli_fetch_array($qry2__drug___lab_values))
													{
														$type=$qry2_lab_values['type'];
													 ?>

                                                        <option value="<?php echo $type; ?>" />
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
                                                        name="lab_values_part_used" class="form-control" value="<?php echo $row__lab_values['part_used']; ?>">

                                                </div>
                                            </div>

                                        </div>
                                    </div>
                                    <div class="well" style="background-color: #f9fcf9;">
                                        <div class="row">
                                            <div class="col-md-12">
                                                <div><br>
                                                    <label>Test For</label>




                                          
                                                    <input type="text"  
                                                        name="lab_values_test_for" class="form-control" list="test_for_lv" value="<?php echo $row__lab_values['test_for']; ?>">
                                                    <datalist id="test_for_lv">
                                                        <?php
													$qry2_test_for=mysqli_query($con, "SELECT DISTINCT test_for	 FROM drug___lab_values ");
													while($rw2_test_for=mysqli_fetch_array($qry2_test_for))
													{
														$test_for=$rw2_test_for['test_for'];
													?>
                                                        <option value="<?php echo $test_for; ?>" />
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
                                                    <label>Test Name</label>




                                                    <input type="text"  
                                                        name="lab_values_test_name" class="form-control" list="test_name_lv" value="<?php echo $row__lab_values['test_name']; ?>">
                                                    <datalist id="test_name_lv">
                                                        <?php
													$qry2_test_name=mysqli_query($con, "SELECT DISTINCT test_name	 FROM drug___lab_values ");
													while($rw2_test_name=mysqli_fetch_array($qry2_test_name))
													{
														$test_name=$rw2_test_name['test_name'];
													?>
                                                        <option value="<?php echo $test_name; ?>" />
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
                                                    <label>Reference Value</label>




                                                    <input type="text"  
                                                        name="lab_values_Reference_Value" class="form-control" value="<?php echo $row__lab_values['refrence_value']; ?>">

                                                </div>
                                            </div>

                                        </div>
                                    </div>





<!---------------------	section 	for notes ---------------------------->
<?php include '../modal_edit_without_form.php';  ?>

<?php
echo generate_names_modal($row__lab_values['heading'],$row__lab_values['notes'],$row__lab_values['link'],$row__lab_values['link_word'],$row__lab_values['photo'],$row__lab_values['photo_tag'],$row__lab_values['ref_id'],$row__lab_values['id']);
?>

<!---------------------	section 	for notes  end---------------------------->





<?php
            }
}
      ?>