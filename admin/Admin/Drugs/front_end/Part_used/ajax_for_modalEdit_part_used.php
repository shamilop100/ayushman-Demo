
<!-- edit note on general drugs on add drugs -->


<?php 

if(isset($_REQUEST['id_of_table_edited'])){
		 
	
    include '../../../../dbConnect.php';
	    $part_id=$_REQUEST['id_of_table_edited'];
	 


// selecting datalist data
$query_select_parts_used = $con->prepare("SELECT * FROM drug___part ");
$query_select_parts_used->execute();
$result_parts_used = $query_select_parts_used->get_result();




//		selecting data from the table notes using prepaid statement
    
$query_select_part= $con->prepare("SELECT *,
/*0. get the part using part_id*/
(
SELECT drug___part.part
FROM drug___part
WHERE drug___part.id=sdpu.part_used_id) part
FROM 
/*1. select the parts_used of the choosen single drug*/
(SELECT * FROM  drug___part_used
WHERE drug___part_used.id = ?) sdpu
INNER JOIN 
(
/*2. select the notes that are of the section parts used of every drug*/
SELECT *
FROM notes
WHERE notes.ref_tableName ='drug___part_used' AND notes.context ='PARTS USED NOTES') nts 
/*3. inner join the results of (1.) and (2.) accordingly*/
ON nts.ref_id = sdpu.id");
$query_select_part->bind_param("i", $part_id);
$query_select_part->execute();
		$result_part = $query_select_part->get_result();
				
            while($row_part = $result_part->fetch_assoc()) {
                  
 ?>

 <div class="well" style="background-color: #f9fcf9;">
 <div class="row">
											<div class="col-md-12">
												<div class="form-group label-floating">
													<label class="control-label">Parts Used</label>

													<input type="text" id="parts_used" name="parts_used" class="form-control" list="parts_useds" value="<?php echo $row_part['part']; ?>">
													<datalist id="parts_useds">
												<?php while($row_parts_used = $result_parts_used->fetch_assoc()) {  $name_of_partUsed=$row_parts_used['part']; ?>

													<option value="<?php echo $name_of_partUsed; ?>"/>
													<?php } ?>
												</datalist>

												</div>
											</div>
										</div>
										<div class="row">
											<div class="col-md-6">
												<div class="form-group label-floating">
													<label class="control-label">Name(Parts Used)</label>
													<input type="text" id="name_parts_used" name="name_parts_used" class="form-control" value="<?php echo $row_part['name_of_partUsed']; ?>">
												</div>
											</div>

											<div class="col-md-6">
												<div class="form-group label-floating">
													<label class="control-label">Property Of Parts Used</label>
													<input type="text" id="property_partsUsed" name="property_partsUsed" class="form-control" value="<?php echo $row_part['property_partUsed']; ?>">
												</div>
											</div>
										</div>
									 </div>
								 	<input type="hidden" name="ref_table_name" value="drug___part_used" />
									 	<!---------------------	section 	for notes ---------------------------->
								<?php include '../modal_edit_without_form.php';  ?>
								
<?php
echo generate_names_modal($row_part['heading'],$row_part['notes'],$row_part['link'],$row_part['link_word'],$row_part['photo'],$row_part['photo_tag'],$row_part['ref_id'],$row_part['id']);
?>
<!--	drug general names end-->
<!---------------------	section 	for notes  end---------------------------->
			 
	
 											 

     
 <?php
            }
}
      ?>





<!-- delete image  -->




