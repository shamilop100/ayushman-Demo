
<!-- edit note on natural drugs   -->


<?php 

if(isset($_REQUEST['id_of_table_edited'])){
		 
	INCLUDE '../../../../constant-values.PHP';
    include '../../../../dbConnect.php';
	      $part_id=$_REQUEST['id_of_table_edited'];
	 

 


//		selecting data from the table notes using prepaid statement
    
$query_select_natural_content= $con->prepare("SELECT * FROM `drug___natural_content`  INNER JOIN notes on notes.ref_id=drug___natural_content.id  WHERE drug___natural_content.id=? AND notes.ref_tableName='drug___natural_content' AND notes.context='NATURAL CONTENT'  order by drug___natural_content.type");
$query_select_natural_content->bind_param("i", $part_id);
$query_select_natural_content->execute();
		$result_natural_content = $query_select_natural_content->get_result();
				
            while($row_natural_content = $result_natural_content->fetch_assoc()) {
                  
 ?>

<input type="hidden"  value="<?php echo $part_id; ?>" name="natural_content_id">
<div class="well" style="background-color: #f9fcf9;">
                                        <div class="row">
                                            <div class="col-md-12">
                                                <div><br>
                                                    <label>Type </label>
                                                    <select class="form-control" name="type_naturalContent" >
                                                        <option value="<?php echo $row_natural_content['type']; ?>">
                                                        
                                                        
                                                        <?php if($row_natural_content['type']==0){ echo "Major Nutrients"; }else{ echo "Major Phyto Chemical"; }  ?></option>
                                                        <option value="<?PHP ECHO MAJOR_NUTRIENTS?>">Major Nutrients / Chemicals</option>
                                                        <option value="<?PHP ECHO MAJOR_PHYTO_CHEMICAL?>">Major Phyto Chemical</option>
                                                    </select>
                                                </div>
                                            </div>

                                        </div>
                                    </div>

                                    <div class="well" style="background-color: #f9fcf9;">
                                        <div class="row">
                                            <div class="col-md-12">
                                                <div><br>
                                                    <label>Category</label>




                                                    <input type="text" id="category_naturalContent"
                                                        name="category_naturalContent" class="form-control"
                                                        list="category_nc"  value="<?php echo $row_natural_content['category']; ?>">
                                                    <datalist id="category_nc">
                                                        <?php
													$qry2_nc_category=mysqli_query($con, "SELECT DISTINCT category	 FROM drug___natural_content ");
													while($rw2_nc_category=mysqli_fetch_array($qry2_nc_category))
													{
														$category=$rw2_nc_category['category'];
													?>
                                                        <option value="<?php echo $category; ?>" />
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
                                                    <label>Sub Category</label>




                                                    <input type="text" id="sub_category_naturalContent"
                                                        name="sub_category_naturalContent" class="form-control"
                                                        list="sub_category_nc"  value="<?php echo $row_natural_content['sub_category']; ?>">
                                                    <datalist id="sub_category_nc">
                                                        <?php
													$qry2_nc_sub__category=mysqli_query($con, "SELECT DISTINCT sub_category	 FROM drug___natural_content ");
													while($rw2_ncsub__category=mysqli_fetch_array($qry2_nc_sub__category))
													{
														$sub_category=$rw2_ncsub__category['sub_category'];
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
                                            <div class="col-md-12">
                                                <div><br>
                                                    <label>Nutrient / Phytochemical </label>




                                                    <input type="text" id="PhytoChemical_naturalContent"
                                                        name="PhytoChemical_naturalContent" class="form-control" value="<?php echo $row_natural_content['phyto_chemical']; ?>">

                                                </div>
                                            </div>

                                        </div>
                                    </div>
                                    <div class="well" style="background-color: #f9fcf9;">
                                        <div class="row">
                                            <div class="col-md-12">
                                                <div><br>
                                                    <label>Range of Value</label>




                                                    <input type="text" id="range_of_naturalContent"
                                                        name="range_of_naturalContent" class="form-control" value="<?php echo $row_natural_content['range_of_value']; ?>">

                                                </div>
                                            </div>

                                        </div>
                                    </div>
                                    <div class="well" style="background-color: #f9fcf9;">
                                        <div class="row">
                                            <div class="col-md-12">
                                                <div><br>
                                                    <label>Pats Used</label>




                                                    <input type="text" id="parts_used_naturalContent"
                                                        name="parts_used_naturalContent" class="form-control"  value="<?php echo $row_natural_content['parts_used']; ?>">

                                                </div>
                                            </div>

                                        </div>
                                    </div>
                                    <input type="hidden" name="ref_table_name" value="drug___natural_content" />
									 	<!---------------------	section 	for notes ---------------------------->
								<?php include '../modal_edit_without_form.php';  ?>
								
<?php
echo generate_names_modal($row_natural_content['heading'],$row_natural_content['notes'],$row_natural_content['link'],$row_natural_content['link_word'],$row_natural_content['photo'],$row_natural_content['photo_tag'],$row_natural_content['ref_id'],$row_natural_content['id']);
?>
 
<!---------------------	section 	for notes  end---------------------------->
			 
	
 											 

     
 <?php
            }
}
      ?>





 




