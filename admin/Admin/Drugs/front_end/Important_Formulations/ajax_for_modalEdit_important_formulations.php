<!-- edit note on important formulations   -->


<?php 

if(isset($_REQUEST['id_of_table_edited'])){
		 
	INCLUDE '../../../../constant-values.PHP';
    include '../../../../dbConnect.php';
	      $important_formulations_id=$_REQUEST['id_of_table_edited'];
	 

 


//		selecting data from the table notes using prepaid statement
    
$query_select_important_formulation= $con->prepare("SELECT *,(SELECT `drug_Name` FROM `drug___single_drug` WHERE id=drug___important_formulations.single_drug_id) NAME_DRUG FROM `drug___important_formulations`  INNER JOIN notes on notes.ref_id=drug___important_formulations.id  WHERE drug___important_formulations.id=? AND notes.ref_tableName='drug___important_formulations' AND notes.context='IMPORTANT FORMULATION' order by drug___important_formulations.id");
$query_select_important_formulation->bind_param("i", $important_formulations_id);
$query_select_important_formulation->execute();
		$result_important_formulation = $query_select_important_formulation->get_result();
				
            while($row__important_formulation= $result_important_formulation->fetch_assoc()) {
                  
 ?>

<input type="hidden" value="<?php echo $important_formulations_id; ?>" name="important_formulations_id">


<div class="well" style="background-color: #f9fcf9;">
    <div class="row">
        <div class="col-md-12">
            <div><br>
                <label>Formulation Name</label>


                <select id="important_formulation_name" name="important_formulation_name" class="form-control" required>
                    <option><?php echo $row__important_formulation['formulation']; ?></option>
                    <?php
													$for___general=mysqli_query($con, "SELECT DISTINCT name FROM for___general ");
													while($rw2for___general=mysqli_fetch_array($for___general))
													{
														$dosage_form_unde=$rw2for___general['name'];
													?>
                    <option value="<?php echo $dosage_form_unde; ?>"><?php echo $dosage_form_unde; ?></option>
                    <?php } ?>
                </select>



            </div>
        </div>

    </div>
</div>
<div class="well" style="background-color: #f9fcf9;">
    <div class="row">
        <div class="col-md-12">
            <div><br>
                <label>Part Used</label>




                <input type="text" id="important_formulation_part_used" name="important_formulation_part_used"
                    class="form-control" value="<?php echo $row__important_formulation['parts_used']; ?>">

            </div>
        </div>

    </div>
</div>
<div class="well" style="background-color: #f9fcf9;">
    <div class="row">
        <div class="col-md-12">
            <div><br>
                <label>System of Medicine</label>

                <select name="important_formulation_sy_medicine" class="form-control" required>
                    <option value="<?php echo $row__important_formulation['system_of_medicine']; ?>">
                        <?php 
                          if($row__important_formulation['system_of_medicine']==0){
                            echo 'Ayurveda';
                        }else if($row__important_formulation['system_of_medicine']==1){
                            echo 'Homeopathy';
                        }else if($row__important_formulation['system_of_medicine']==2){
                            echo 'Siddha';
                        }else if($row__important_formulation['system_of_medicine']==3){
                            echo 'Unani';
                        }
                        else if($row__important_formulation['system_of_medicine']==4){
                            echo 'Allopathic';
                        }
                        else if($row__important_formulation['system_of_medicine']==5){
                            echo 'Traditional Chinese Medicine';
                        }
                        else if($row__important_formulation['system_of_medicine']==6){
                            echo 'Western Herbal Medicine';
                        }
                        else{
                            echo 'Other';
                        }
                        ?></option>
                    <option value="0">Ayurveda</option>
                    <option value="1">Homeopathy</option>
                    <option value="2">Siddha</option>
                    <option value="3">Unani</option>
                    <option value="4">Allopathic</option>
                    <option value="5">Traditional Chinese Medicine</option>
                    <option value="6">Western Herbal Medicine</option>
                    <option value="7">Other</option>
                </select>




            </div>
        </div>

    </div>
</div>
<div class="well" style="background-color: #f9fcf9;">
    <div class="row">
        <div class="col-md-12">
            <div><br>
                <label>Dosage Form Under</label>




                <input type="text" id="important_formulation_do_form_under" name="important_formulation_do_form_under"
                    class="form-control" list="dosage_form_unde_if"
                    value="<?php echo $row__important_formulation['dosage_form_under']; ?>">
                <datalist id="dosage_form_unde_if">
                    <?php
													$qry2_dosage_form_unde=mysqli_query($con, "SELECT DISTINCT dosage_form_unde	 FROM drug___important_formulations ");
													while($rw2_dosage_form_unde=mysqli_fetch_array($qry2_dosage_form_unde))
													{
														$dosage_form_unde=$rw2_dosage_form_unde['dosage_form_unde'];
													?>
                    <option value="<?php echo $dosage_form_unde; ?>" />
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
                <label>Dosage Form SOM</label>




                <input type="text" id="important_formulation_do_form_SOM" name="important_formulation_do_form_SOM"
                    class="form-control" list="dosage_form_som_if"
                    value="<?php echo $row__important_formulation['dosage_form_som']; ?>">
                <datalist id="dosage_form_som_if">
                    <?php
													$qry2_dosage_form_som=mysqli_query($con, "SELECT DISTINCT dosage_form_som	 FROM drug___important_formulations ");
													while($rw2_dosage_form_som=mysqli_fetch_array($qry2_dosage_form_som))
													{
														$dosage_form_som=$rw2_dosage_form_som['dosage_form_som'];
													?>
                    <option value="<?php echo $dosage_form_som; ?>" />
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




                <input type="text" id="important_formulation_referenece" name="important_formulation_referenece"
                    class="form-control" list="refrence_if"
                    value="<?php echo $row__important_formulation['refrence']; ?>">
                <datalist id="refrence_if">
                    <?php
													$qry2_refrence=mysqli_query($con, "SELECT DISTINCT refrence	 FROM drug___important_formulations ");
													while($rw2_refrence=mysqli_fetch_array($qry2_refrence))
													{
														$refrence=$rw2_refrence['refrence'];
													?>
                    <option value="<?php echo $refrence; ?>" />
                    <?php } ?>
                </datalist>
            </div>
        </div>

    </div>
</div>






<!---------------------	section 	for notes ---------------------------->
<?php include '../modal_edit_without_form.php';  ?>

<?php
echo generate_names_modal($row__important_formulation['heading'],$row__important_formulation['notes'],$row__important_formulation['link'],$row__important_formulation['link_word'],$row__important_formulation['photo'],$row__important_formulation['photo_tag'],$row__important_formulation['ref_id'],$row__important_formulation['id']);
?>

<!---------------------	section 	for notes  end---------------------------->





<?php
            }
}
      ?>