<!-- edit note on food form used   -->


<?php 

if(isset($_REQUEST['id_of_table_edited'])){
		 
	INCLUDE '../../../../constant-values.PHP';
    include '../../../../dbConnect.php';
	      $food_form_id=$_REQUEST['id_of_table_edited'];
	 

 


//		selecting data from the table notes using prepaid statement
    
$query_select_food_form_used= $con->prepare("SELECT *,(SELECT `drug_Name` FROM `drug___single_drug` WHERE id=drug___food_form_used.single_drug_id) NAME_DRUG FROM `drug___food_form_used`  INNER JOIN notes on notes.ref_id=drug___food_form_used.id  WHERE drug___food_form_used.id=? AND notes.ref_tableName='drug___food_form_used' AND notes.context='FOOD FORM USED' order by drug___food_form_used.id");
$query_select_food_form_used->bind_param("i", $food_form_id);
$query_select_food_form_used->execute();
		$result_food_form_used = $query_select_food_form_used->get_result();
				
            while($row__food_form_used = $result_food_form_used->fetch_assoc()) {
                  
 ?>

<input type="hidden" value="<?php echo $food_form_id; ?>" name="food_form_id">
<div class="well" style="background-color: #f9fcf9;">
                                        <div class="row">
                                            <div class="col-md-12">
                                                <div><br>
                                                    <label>Food Form Used</label>




                                                    <input type="text" id="food_form_used_name"
                                                        name="food_form_used_name" class="form-control" list="food_form_used_fu" value="<?php echo $row__food_form_used['food_form_used']; ?>">
                                                    <datalist id="food_form_used_fu">
                                                        <?php
													$qry2_food_form_used=mysqli_query($con, "SELECT DISTINCT food_form_used	 FROM drug___food_form_used ");
													while($rw2_food_form_used=mysqli_fetch_array($qry2_food_form_used))
													{
														$food_form_used=$rw2_food_form_used['food_form_used'];
													?>
                                                        <option value="<?php echo $food_form_used; ?>" />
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
                                                    <label>Name Of Product</label>




                                                    <input type="text" id="food_form_used_name_of_product"
                                                        name="food_form_used_name_of_product" class="form-control" value="<?php echo $row__food_form_used['name_of_product']; ?>">

                                                </div>
                                            </div>

                                        </div>
                                    </div>
                                    <div class="well" style="background-color: #f9fcf9;">
                                        <div class="row">
                                            <div class="col-md-12">
                                                <div><br>
                                                    <label>Part Used</label>




                                                    <input type="text" id="food_form_used_part_used"
                                                        name="food_form_used_part_used" class="form-control" value="<?php echo $row__food_form_used['parts_used']; ?>">

                                                </div>
                                            </div>

                                        </div>
                                    </div>
                                    <div class="well" style="background-color: #f9fcf9;">
                                        <div class="row">
                                            <div class="col-md-12">
                                                <div><br>
                                                    <label>Company Name</label>




                                                    <input type="text" id="food_form_used_company_name"
                                                        name="food_form_used_company_name" class="form-control"
                                                        list="company_name_fu" value="<?php echo $row__food_form_used['company_name']; ?>">
                                                    <datalist id="company_name_fu">
                                                        <?php
													$qry2_company_name=mysqli_query($con, "SELECT DISTINCT company_name	 FROM drug___food_form_used ");
													while($rw2_company_name=mysqli_fetch_array($qry2_company_name))
													{
														$company_name=$rw2_company_name['company_name'];
													?>
                                                        <option value="<?php echo $company_name; ?>" />
                                                        <?php } ?>
                                                    </datalist>
                                                </div>
                                            </div>

                                        </div>
                                    </div>







<!---------------------	section 	for notes ---------------------------->
<?php include '../modal_edit_without_form.php';  ?>

<?php
echo generate_names_modal($row__food_form_used['heading'],$row__food_form_used['notes'],$row__food_form_used['link'],$row__food_form_used['link_word'],$row__food_form_used['photo'],$row__food_form_used['photo_tag'],$row__food_form_used['ref_id'],$row__food_form_used['id']);
?>

<!---------------------	section 	for notes  end---------------------------->





<?php
            }
}
      ?>