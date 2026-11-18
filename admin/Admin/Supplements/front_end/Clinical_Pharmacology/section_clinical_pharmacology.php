	<!-- php for selecting -->
	<?php
$query_select_exp= $con->prepare("SELECT * FROM suppliments___clinical_pharmacology INNER JOIN suppliments___note ON suppliments___note.ref_id=suppliments___clinical_pharmacology.id WHERE  suppliments___clinical_pharmacology.suppl_id=? AND suppliments___note.ref_tableName=? AND suppliments___note.context=? order by suppliments___clinical_pharmacology.main_heading");
$query_select_exp->bind_param("iss", $suppliments_id,$ref_table___clinical,$context_clinical);
$ref_table___clinical="suppliments___clinical_pharmacology";
$context_clinical="CLINICAL PHARMACOLOGY";
$query_select_exp->execute();
$result_select_exp = $query_select_exp->get_result();

  


?>

	<!-- php for selecting end -->


	<div class="card" style="margin-top:-10px">
	    <div class="row" style="padding-left:15px; padding-right:15px" id="clinical">
	        <div class="card-content col-md-12">
	            <h3 class="title"><b>
	                    <font color="green">Clinical Pharmacology</font>
	                </b></h3>
				<?php 
				$main_heading="";
									  
									while($row_select_exp = $result_select_exp->fetch_assoc()) { 
                                         if($main_heading!=$row_select_exp['main_heading']){
                                       
                                        ?>
                                        								 
	                <h4><b>
	                        <font color="green"><?php echo $row_select_exp['main_heading']; ?></font>
	                    </b></h4>
										 <?php $main_heading=$row_select_exp['main_heading']; } ?>
	            <font color="black"><b><?php echo $row_select_exp['heading']; ?></b></font>
	            <table class="table" id="dataTable" width="100%" cellspacing="0">
	                <tbody>
	                    <tr>
	                        <td width="80%">
	                            <p align="justify"><?php echo $row_select_exp['notes']; ?></p>
	                        </td>

	                        <td width="10%">
	                            <img src="<?php echo $row_select_exp['photo']; ?>" style="width:100px;" />

	                        </td>
	                        <td width="10%">


	                            <a onclick="edit_experimentl_pharmacology(<?php echo $row_select_exp['ref_id']; ?>,'modalEdit_clinical_Pharmacology');">
	                                <i class='fa fa-edit' style='color:green; cursor: pointer;'></i>

	                            </a>
	                            <a onclick="return confirm('Are you sure?');"
	                                href="../back_end/backend_clinical_pharmacology.php?del_id_exp=<?php echo $row_select_exp['ref_id']; ?>">
	                                <i class='fa fa-trash' style='color:green; color:red '></i>

	                            </a>



	                        </td>

	                    </tr>

	                </tbody>
	            </table>
	            <?php
                                    }
										?>

	        </div>
	        <div class="row" style="padding-left:15px; padding-right:65px; float: right; ">
	            <div class="card-content col-md-12">

	                <a>

	                    <button type="submit" data-toggle="modal" data-toggle="modal"
	                        data-target="#modalAdd_clicnical_Pharmacology"
	                        class="open-AddBookDialog btn btn-success pull-right"><i class="material-icons ">add</i> Add
	                        Clinical Pharmacology</button>
	                </a>
	            </div>
	        </div>
	    </div>
	</div>