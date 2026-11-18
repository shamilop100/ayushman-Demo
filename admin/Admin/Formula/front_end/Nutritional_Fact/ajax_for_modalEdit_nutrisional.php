<!-- edit note on sources  -->


<?php 

if(isset($_REQUEST['id_of_table_edited'])){
		 
	INCLUDE '../../../../constant-values.PHP';
    include '../../../../dbConnect.php';
	       $formula_id=$_REQUEST['id_of_table_edited'];
	 
           $query_select_category= $con->prepare("SELECT DISTINCT category FROM for___nurtitional_fact ");
           $query_select_category->execute();
           $result_category= $query_select_category->get_result();
           
           // dosage_form_under
           $query_select_sub_category= $con->prepare("SELECT DISTINCT sub_category FROM for___nurtitional_fact ");
           $query_select_sub_category->execute();
           $result_sub_category= $query_select_sub_category->get_result();
           
           
           // doasge_form_name
           $query_select_phytochemical= $con->prepare("SELECT DISTINCT	phytochemical FROM for___nurtitional_fact ");
           $query_select_phytochemical->execute();
           $result_phytochemical= $query_select_phytochemical->get_result();
           
           


//		selecting data from the table notes using prepaid statement
    
$query_for___nurtitional_fact= $con->prepare("SELECT * FROM for___nurtitional_fact   INNER JOIN for___notes ON for___nurtitional_fact.id= for___notes.ref_id AND for___notes.ref_tableName=?  AND for___notes.context=? and for___nurtitional_fact.id=?");
$query_for___nurtitional_fact->bind_param("ssi",$for___nurtitional_fact,$SOURCES, $formula_id);
$for___nurtitional_fact="for___nurtitional_fact";
$SOURCES="NUTRITIONAL FACT";
$query_for___nurtitional_fact->execute();
		$result_sources = $query_for___nurtitional_fact->get_result();
				
            while($row_sources = $result_sources->fetch_assoc()) {
                  
 ?>

<input type="hidden" value="<?php echo $formula_id; ?>" name="formula_id">







<div class="well" style="background-color: #f9fcf9;">
                                        <div class="row">
                                            <div class="col-md-12">
                                                <div class="form-group label-floating">
                                                    <label class="control-label">Type</label>

                                                    <select class="form-control" name="type_nutrision">
                                                        <option value="<?php echo $row_sources['type']; ?>"><?php if( $row_sources['type']==0){ echo 'Major Nutrients';}else{ echo '  Major Phyto Chemical';} ?></option>
                                                        <option value="<?php echo MAJOR_NUTRIENTS ?>">Major Nutrients</option>
                                                        <option value="<?php echo MAJOR_PHYTO_CHEMICAL ?>">
                                                        Major Phyto Chemical</option>
                                                    </select>

                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="well" style="background-color: #f9fcf9;">
                                        <div class="row">
                                            <div class="col-md-6">
                                                <div class="form-group label-floating">
                                                    <label class="control-label">Category</label>

                                                    <input type="text"  
                                                        name="category_nutrision" class="form-control"
                                                        list="diseases_mu" value="<?php echo $row_sources['category']; ?>">
                                                    <datalist id="diseases_mu">
                                                        <?php
												
													while($row_category=mysqli_fetch_array($result_category))
													{
														$category=$row_category['category'];
													 ?>

                                                        <option value="<?php echo $category; ?>" />
                                                        <?php } ?>
                                                    </datalist>

                                                </div>
                                            </div>
                                            <div class="col-md-6">
                                                <div class="form-group label-floating">
                                                    <label class="control-label">Sub category</label>

                                                    <input type="text"  
                                                        name="sub_category_nutrision" class="form-control"
                                                        list="diseases_mu" value="<?php echo $row_sources['sub_category']; ?>">
                                                    <datalist id="diseases_mu">
                                                        <?php
												
													while($row_ub_category=mysqli_fetch_array($result_sub_category))
													{
														$sub_category=$row_ub_category['sub_category'];
													 ?>

                                                        <option value="<?php echo $sub_category; ?>" />
                                                        <?php } ?>
                                                    </datalist>

                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="well" style="background-color: #f9fcf9;">
                                        <div class="row">
                                            <div class="col-md-6">
                                                <div class="form-group label-floating">
                                                    <label class="control-label">Nutrient / phytochemical   </label>

                                                    <input type="text"  
                                                        name="phytochem__nutrision" class="form-control"
                                                        list="diseases_mu" value="<?php echo $row_sources['phytochemical']; ?>">
                                                    <datalist id="diseases_mu">
                                                        <?php
												
													while($row_phyto=mysqli_fetch_array($result_phytochemical))
													{
														$phytochemical=$row_phyto['phytochemical'];
													 ?>

                                                        <option value="<?php echo $phytochemical; ?>" />
                                                        <?php } ?>
                                                    </datalist>

                                                </div>
                                            </div>
                                            <div class="col-md-6">
                                                <div class="form-group label-floating">
                                                    <label class="control-label">Range/Value</label>

                                                    <input type="text" class="form-control"
                                                        name="range_nutrision" value="<?php echo $row_sources['value']; ?>"> 
                                                </div>
                                            </div>
                                        </div>
                                    </div>












<!---------------------	section 	for notes ---------------------------->
<?php include '../modal_edit_without_form_form.php';  ?>

<?php
echo generate_names_modal($row_sources['heading'],$row_sources['notes'],$row_sources['link'],$row_sources['link_word'],$row_sources['photo'],$row_sources['photo_tag'],$row_sources['ref_id'],$row_sources['id']);
?>

<!---------------------	section 	for notes  end---------------------------->





<?php
            }
}
      ?>