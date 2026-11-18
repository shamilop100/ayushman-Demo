<div class="row" id="general">
	<div class="col-md-12">
		<div class="card">
			<div class="card-header" data-background-color="green">
		
				<h2 class="title"><b><?php echo $row_single_drug['drug_Name']; ?></b></h2>

			</div>


			<div class="card-content col-md-4">
				<div class="row" style="padding-left:15px; padding-right:15px">
					<div class="col-md-12">
					 
							<img src="<?php echo $row_single_drug['icon_Image']; ?>"  width=100%  />

 

					</div>

				</div>
				<br>
				<div class="row" style="padding-left:15px; padding-right:15px">
					<p>
						<font color="green"><b>Origin </b></font>: <?php  echo $row_single_drug['origin'];
?>
					</p>
					<?php if ($row_single_drug['family_Name'] != "") {?><p>
							<font color="green"><b>Family </b></font>: <?php echo $row_single_drug['family_Name']; ?>
						</p><?php }?>
				</div>
				
				<div align="right">
				<a  style="color:black; cursor: pointer;" data-toggle="modal" data-target="#edit_moadl_common_detalies"  ><b>Edit<i class='fa fa-edit' style=' font-size: 1em;'></i></b></a>

</div>
<hr>
			</div>


			<div class="card-content col-md-8">
				<table class="table" width="100%" cellspacing="0">
					<tbody>

						<!--						row for Common Names-->
						<tr>
							<td><b>
									<font color="green">Common Names</font>
								</b></td>
							<td>:</td>
							<td align="right"><?php
$qry0 = mysqli_query($con, "SELECT name,id FROM drug___single_drug_names WHERE language='0' and drug_id='$singleDrug_id'");
while ($row0 = mysqli_fetch_array($qry0)) {
    if ($row0['name'] != "") {
        echo $row0['name'];
        ?>
										&nbsp;&nbsp;&nbsp;
										<a onclick="return confirm('Are you sure?')" href="../back_end/backend_addGenereal_drugs.php?del_id=<?php echo $row0['id']; ?>" style="text-align: left; " ><i class='fa fa-trash' style='color:red'></i></a> <br />
								<?php

    }
}
?>

							</td>
							<td><a data-toggle="modal" data-target="#modalAddCommon_Names">
									<i class='fa fa-plus' style='color:green ; cursor: pointer;'></i>

								</a></td>
						</tr>
						<!--						row for Scientific Names-->
						<tr>
							<td><b>
									<font color="green">Scientific Names</font>
								</b></td>
							<td>:</td>
							<td align="right"><?php
$qry1 = mysqli_query($con, "SELECT name,id FROM drug___single_drug_names WHERE language='1' and drug_id='$singleDrug_id'");
while ($row1 = mysqli_fetch_array($qry1)) {
    if ($row1['name'] != "") {
        echo $row1['name'];
        ?>
										&nbsp;&nbsp;&nbsp;
										<a onclick="return confirm('Are you sure?')" href="../back_end/backend_addGenereal_drugs.php?del_id=<?php echo $row1['id']; ?>" style="text-align: left;"><i class='fa fa-trash' style='color:red'></i></a> <br />
								<?php

    }
}
?>

							</td>
							<td><a data-toggle="modal" data-target="#modalAddScientific_Names">
									<i class='fa fa-plus' style='color:green; cursor: pointer;'></i>

								</a></td>
						</tr>
						<!--						row for Sanskrit  Names-->
						<tr>
							<td><b>
									<font color="green">Sanskrit Names</font>
								</b></td>
							<td>:</td>
							<td align="right"><?php
$qry1 = mysqli_query($con, "SELECT name,id FROM drug___single_drug_names WHERE language='2' and drug_id='$singleDrug_id'");
while ($row1 = mysqli_fetch_array($qry1)) {
    if ($row1['name'] != "") {
        echo $row1['name'];
        ?>
										&nbsp;&nbsp;&nbsp;
										<a onclick="return confirm('Are you sure?')" href="../back_end/backend_addGenereal_drugs.php?del_id=<?php echo $row1['id']; ?>" style="text-align: left;"><i class='fa fa-trash' style='color:red'></i></a> <br />
								<?php

    }
}
?>

							</td>
							<td><a data-toggle="modal" data-target="#modalAddSanskrit_Names">
									<i class='fa fa-plus' style='color:green; cursor: pointer;'></i>

								</a></td>
						</tr>
						<!--						row for Hindi   Names-->
						<tr>
							<td><b>
									<font color="green">Hindi Names</font>
								</b></td>
							<td>:</td>
							<td align="right"><?php
$qry1 = mysqli_query($con, "SELECT name,id FROM drug___single_drug_names WHERE language='3' and drug_id='$singleDrug_id'");
while ($row1 = mysqli_fetch_array($qry1)) {
    if ($row1['name'] != "") {
        echo $row1['name'];
        ?>
										&nbsp;&nbsp;&nbsp;
										<a onclick="return confirm('Are you sure?')" href="../back_end/backend_addGenereal_drugs.php?del_id=<?php echo $row1['id']; ?>" style="text-align: left;"><i class='fa fa-trash' style='color:red'></i></a> <br />
								<?php

    }
}
?>

							</td>
							<td><a data-toggle="modal" data-target="#modalAddHindi_Names">
									<i class='fa fa-plus' style='color:green; cursor: pointer;'></i>

								</a></td>
						</tr>
						<!--						row for Urdu    Names-->
						<tr>
							<td><b>
									<font color="green">Urdu Names</font>
								</b></td>
							<td>:</td>
							<td align="right"><?php
$qry1 = mysqli_query($con, "SELECT name,id FROM drug___single_drug_names WHERE language='4' and drug_id='$singleDrug_id'");
while ($row1 = mysqli_fetch_array($qry1)) {
    if ($row1['name'] != "") {
        echo $row1['name'];
        ?>
										&nbsp;&nbsp;&nbsp;
										<a onclick="return confirm('Are you sure?')" href="../back_end/backend_addGenereal_drugs.php?del_id=<?php echo $row1['id']; ?>" style="text-align: left;"><i class='fa fa-trash' style='color:red'></i></a> <br />
								<?php

    }
}
?>

							</td>
							<td><a data-toggle="modal" data-target="#modalAddUrdu_Names">
									<i class='fa fa-plus' style='color:green; cursor: pointer;'></i>

								</a></td>
						</tr>
						<!--						row for Tamil     Names-->
						<tr>
							<td><b>
									<font color="green">Tamil Names</font>
								</b></td>
							<td>:</td>
							<td align="right"><?php
$qry1 = mysqli_query($con, "SELECT name,id FROM drug___single_drug_names WHERE language='5' and drug_id='$singleDrug_id'");
while ($row1 = mysqli_fetch_array($qry1)) {
    if ($row1['name'] != "") {
        echo $row1['name'];
        ?>
										&nbsp;&nbsp;&nbsp;
										<a onclick="return confirm('Are you sure?')" href="../back_end/backend_addGenereal_drugs.php?del_id=<?php echo $row1['id']; ?>" style="text-align: left;"><i class='fa fa-trash' style='color:red'></i></a> <br />
								<?php

    }
}
?>

							</td>
							<td><a data-toggle="modal" data-target="#modalAddTamil_Names">
									<i class='fa fa-plus' style='color:green; cursor: pointer;'></i>

								</a></td>
						</tr>
						<!--						row for Tamil     Names-->
						<tr>
							<td><b>
									<font color="green">Malayalam Names</font>
								</b></td>
							<td>:</td>
							<td align="right"><?php
$qry1 = mysqli_query($con, "SELECT name,id FROM drug___single_drug_names WHERE language='6' and drug_id='$singleDrug_id'");
while ($row1 = mysqli_fetch_array($qry1)) {
    if ($row1['name'] != "") {
        echo $row1['name'];
        ?>
										&nbsp;&nbsp;&nbsp;
										<a onclick="return confirm('Are you sure?')" href="../back_end/backend_addGenereal_drugs.php?del_id=<?php echo $row1['id']; ?>" style="text-align: left;"><i class='fa fa-trash' style='color:red'></i></a> <br />
								<?php

    }
}
?>

							</td>
							<td><a data-toggle="modal" data-target="#modalAddMalayalam_Names">
									<i class='fa fa-plus' style='color:green; cursor: pointer;'></i>

								</a></td>
						</tr>
					</tbody>
				</table>
			</div>

			<!--			php for selecting the general notes of drugs-->
			<?php

$stmt_selct_general_notes = $con->prepare("SELECT * FROM notes WHERE ref_tableName=? and ref_id=? and context=? order by heading DESC");
$stmt_selct_general_notes->bind_param("sis", $ref_table_name, $singleDrug_id, $context);

$ref_table_name = "drug___single_drug";
$context = "SINGLE DRUG NOTES";

$stmt_selct_general_notes->execute();
$result_gen_notes = $stmt_selct_general_notes->get_result()
?>
			<!--			php for selecting the general detailes of drugs end-->
			<div class="row" style="padding-left:15px; padding-right:15px">
				<div class="card-content col-md-12">
					<?php 
					$main_heading="";
					while ($row_gen_notes = $result_gen_notes->fetch_assoc()) {
						
															
if( $main_heading !=$row_gen_notes['heading']){

	?>

<h4><b>
<font color="green"><?php echo $row_gen_notes['heading']; ?></font>
</b></h4>

<?php  $main_heading=$row_gen_notes['heading']; }  ?>
				 
					 
						<?php

    $description = $row_gen_notes['notes'];
 
    ?>
						<table class="table" id="dataTable" width="100%" cellspacing="0" >
							<tbody>
								<tr>
									<td width="80%">
										<p align="justify"><?php if ($description != "") {
        echo $description ;
    }?></p>
									</td>
<?php if($row_gen_notes['photo']!="../images/No_Image.png"){ ?>
									<td width="10%">

										<img src="<?php echo $row_gen_notes['photo']; ?>" style="width:100px;" />
										<?php $note_id = $row_gen_notes['id'];?>
									</td>
<?php } ?>
									<td width="10%"><a onclick="edit_note_modal(<?php echo $row_gen_notes['id']; ?>);">
											<i class='fa fa-edit' style='color:green; cursor: pointer;'></i>

										</a>

										<a onclick="return confirm('Are you sure?');" href="../back_end/backend_addGenereal_drugs.php?del_id_notes_genDrugs=<?php echo $row_gen_notes['id']; ?>">
											<i class='fa fa-trash'  style='color:green; color:red '></i>

										</a>
									</td>
								</tr>
							</tbody>
						</table>
						<p><?php }
?></p>


				</div>
			</div>
			<!--			 selecting the general notes of drugs end-->

			<div class="row" style="padding-left:15px; padding-right:65px; float: right; ">
				<div class="card-content col-md-12">

					<a>

						<button type="submit" data-toggle="modal" data-toggle="modal" data-target="#modalAdd_description" class="open-AddBookDialog btn btn-success pull-right"><i class="material-icons ">add</i> Add Description</button>
					</a>
				</div>
			</div>
		</div>




		<div>

		</div>
	</div>



</div>