	<!-- php for selecting -->
	<?php
$query_select_parts_used = $con->prepare("
SELECT *,
/*0. get the part using part_id*/
(
SELECT drug___part.part
FROM drug___part
WHERE drug___part.id=sdpu.part_used_id) part
FROM 
/*1. select the parts_used of the choosen single drug*/
(SELECT * FROM  drug___part_used
WHERE drug___part_used.single_drug_id = ?) sdpu
INNER JOIN 
(
/*2. select the notes that are of the section parts used of every drug*/
SELECT *
FROM notes
WHERE notes.ref_tableName ='drug___part_used' AND notes.context ='PARTS USED NOTES' OR notes.context = 'PARTS USED NOTES ADDITIONAL') nts 
/*3. inner join the results of (1.) and (2.) accordingly*/
ON nts.ref_id = sdpu.id
ORDER BY nts.ref_id, nts.context");
$query_select_parts_used->bind_param("s", $singleDrug_id);
$query_select_parts_used->execute();
$result_parts_used = $query_select_parts_used->get_result();

  


?>

	<!-- php for selecting end -->



	<div class="card" style="margin-top:-10px">
	    <div class="row" style="padding-left:15px; padding-right:15px" id="parts">
	        <div class="card-content col-md-12">
	            <h3 class="title"><b>
	                    <font color="green">Parts Used</font>
	                </b></h3>

	            <?php 
									  $ref_ref_id=0;
									while($row_part_used = $result_parts_used->fetch_assoc()) { 
										 
										
										?>
	            <div id="part_used_detailes">

	                <?php 
										 
										 
										 
												if($row_part_used['ref_id']!=$ref_ref_id){
													 
												 	$ref_ref_id=$row_part_used['ref_id'];

													?>
	                <h4><b>
	                        <font color="green"><?php echo $row_part_used['part']; ?></font>
	                    </b>

<?php if($row_part_used['part']!=" " && $row_part_used['name_of_partUsed']!=" " ){ ?>
	                    -
<?php } ?>


	                    <?php echo $row_part_used['name_of_partUsed']; ?></h4>


	                <b>
	                    <font color="green"><?php echo $row_part_used['property_partUsed']; ?></font>
	                </b>
	                <div align="right ">
	                    <button type="submit" data-toggle="modal" data-toggle="modal"
	                        data-target="#modalAdd_description_partsUsed" data-id="<?php echo $row_part_used['ref_id']; ?>"
	                        class="open-AddBookDialog btn btn-primary btn-sm pull-right"><i
	                            class="material-icons ">add</i>Add more Notes</button>
	                    <!--	parts used  add Notes / Description   -->
	                    <?php echo create_modal_code("modalAdd_description_partsUsed", $ref_ref_id ,"drug___part_used","PARTS USED NOTES ADDITIONAL"); ?>

	                    <!--	parts used  add Notes / Description end  -->

	                </div>
	                <?php
												}
											 ?>
	                <font color="black"><b><?php echo $row_part_used['heading']; ?></b></font>
	                <table class="table" id="dataTable" width="100%" cellspacing="0">
	                    <tbody>
	                        <tr>
	                            <td width="80%">
	                                <p align="justify"><?php echo $row_part_used['notes']; ?></p>
	                            </td>

	                            <td width="10%">
	                                <img src="<?php echo $row_part_used['photo']; ?>" style="width:100px;" />

	                            </td>
	                            <td width="10%">

	                                <?php
	if($row_part_used['context']=='PARTS USED NOTES'){
?>

	                                <a
	                                    onclick="edit_note_modalwithout_form(<?php echo $row_part_used['ref_id']; ?>,'modalEdit_part_used','part_Used');">
	                                    <i class='fa fa-edit' style='color:green; cursor: pointer;'></i>

	                                </a>
	                                <a onclick="return confirm('Are you sure?');"
	                                    href="../back_end/backend_parts_used.php?del_id_parts=<?php echo $row_part_used['ref_id']; ?>">
	                                    <i class='fa fa-trash' style='color:green; color:red '></i>

	                                </a>

	                                <?php }else{ ?>
	                                <a onclick="edit_note_modal(<?php echo $row_part_used['id']; ?>);">
	                                    <i class='fa fa-edit' style='color:green; cursor: pointer;'></i>

	                                </a>
	                                <a onclick="return confirm('Are you sure?');"
	                                    href="../back_end/backend_parts_used.php?del_id_parts_add=<?php echo $row_part_used['ref_id']; ?>">
	                                    <i class='fa fa-trash' style='color:green; color:red '></i>

	                                </a>
	                                <?php }?>



	                            </td>

	                        </tr>

	                    </tbody>
	                </table>



	            </div>
	            <?php } ?>
	        </div>
	        <div class="row" style="padding-left:15px; padding-right:65px; float: right; ">
	            <div class="card-content col-md-12">

	                <a>

	                    <button type="submit" data-toggle="modal" data-toggle="modal" data-target="#modalAdd_partsUsed"
	                        class="open-AddBookDialog btn btn-success pull-right"><i class="material-icons ">add</i> Add
	                        Parts Used</button>
	                </a>
	            </div>
	        </div>
	    </div>
	</div>