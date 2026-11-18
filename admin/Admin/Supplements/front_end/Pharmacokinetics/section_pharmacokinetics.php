	<!-- php for selecting -->
	<?php
$query_select_exp= $con->prepare("SELECT * FROM suppliments___pharmacokinetics INNER JOIN suppliments___note ON suppliments___note.ref_id=suppliments___pharmacokinetics.id WHERE  suppliments___pharmacokinetics.suppl_id=? AND suppliments___note.ref_tableName=? AND suppliments___note.context=? order by index_sort,suppliments___pharmacokinetics.id");
$query_select_exp->bind_param("iss", $suppliments_id,$ref_table___kinet,$context_kinet);
$ref_table___kinet="suppliments___pharmacokinetics";
$context_kinet="PHARMACOKINETICS";
$query_select_exp->execute();
$result_select_exp = $query_select_exp->get_result();

  


?>

	<!-- php for selecting end -->


	<div class="card" style="margin-top:-10px">
	    <div class="row" style="padding-left:15px; padding-right:15px" id="kinetics">
	        <div class="card-content col-md-12">
			<hr style="  border: 1px solid gray;">
	            <h3 class="title"><b>
	                    <font color="green">Pharmacokinetics</font>
	                </b></h3>
	            <?php 
									  $main_heading="";
									while($row_select_exp = $result_select_exp->fetch_assoc()) { 
                                         
                                       if($main_heading!=$row_select_exp['main_heading']){
                                        ?>
                                        								 
	                <h4><b>
	                        <font color="green"><?php echo $row_select_exp['main_heading']; ?></font>
	                    </b></h4>
									   <?php $main_heading= $row_select_exp['main_heading']; } ?>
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


	                            <a onclick="edit_experimentl_pharmacology(<?php echo $row_select_exp['ref_id']; ?>,'modalEdit_Pharmacokinetics');">
	                                <i class='fa fa-edit' style='color:green; cursor: pointer;'></i>

	                            </a>
	                            <a onclick="return confirm('Are you sure?');"
	                                href="../back_end/backend_Pharmacokinetics.php?del_id_exp=<?php echo $row_select_exp['ref_id']; ?>">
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
	                        data-target="#modalAdd_Pharmacokinetics"
	                        class="open-AddBookDialog btn btn-success pull-right"><i class="material-icons ">add</i> Add
                            Pharmacokinetics</button>
	                </a>
	            </div>
	        </div>
	    </div>
	</div>