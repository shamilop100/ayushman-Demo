	<!-- php for selecting -->
	<?php
$query_select_exp= $con->prepare("SELECT * FROM modal___procedure INNER JOIN modal___notes ON modal___notes.ref_id=modal___procedure.id WHERE  modal___procedure.mod_id=? AND modal___notes.ref_tableName=? AND modal___notes.context=? order by modal___procedure.main_heading");
$query_select_exp->bind_param("iss", $modality_id,$ref_table___experiment,$context_exp);

$ref_table___experiment="modal___procedure";
$context_exp="PROCEDURES";
$query_select_exp->execute();
$result_select_exp = $query_select_exp->get_result();

  


?>

	<!-- php for selecting end -->


	<div class="card" style="margin-top:-10px">
	    <div class="row" style="padding-left:15px; padding-right:15px" id="Procedures">
	        <div class="card-content col-md-12">
	            <h3 class="title"><b>
	                    <font color="green">Procedure</font>
	                </b></h3>


	            <!-- 1 . set $main_heading =""
	2 . through while loop
	 
	3.  if($main_heading="") set  $main_heading =$row_select_exp['main_heading']
	4 . if($main_heading==$POST['main_heading']) {


	}
 -->


	            <?php 
									 
									  $main_heading="";
									while($row_select_exp = $result_select_exp->fetch_assoc()) { 

										
if( $main_heading !=$row_select_exp['main_heading']){

                                        ?>

	            <h4><b>
	                    <font color="green"><?php echo $row_select_exp['main_heading']; ?></font>
	                </b></h4>

	            <?php  $main_heading=$row_select_exp['main_heading']; }  ?>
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


	                            <a
	                                onclick="edit_with_heading(<?php echo $row_select_exp['ref_id']; ?>,'modalEdit_procedure');">
	                                <i class='fa fa-edit' style='color:green; cursor: pointer;'></i>

	                            </a>
	                            <a onclick="return confirm('Are you sure?');"
	                                href="../back_end/backend_procedures.php?del_id_exp=<?php echo $row_select_exp['ref_id']; ?>">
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
	                        data-target="#modalAdd_procedure"
	                        class="open-AddBookDialog btn btn-success pull-right"><i class="material-icons ">add</i> Add
	                        Procedure</button>
	                </a>
	            </div>
	        </div>
	    </div>
	</div>