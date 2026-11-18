	<!-- php for selecting -->
	<?php
$query_suppliments___notebasic= $con->prepare("SELECT * FROM suppliments___note WHERE ref_tableName=? AND CONTEXT=? AND ref_id=? order by heading ");
$query_suppliments___notebasic->bind_param("ssi", $ref_table_name, $context, $suppliments_id);

$ref_table_name = "no_table";
$context = "Basic Note";

$query_suppliments___notebasic->execute();
$result_suppliments___note_basic = $query_suppliments___notebasic->get_result();

  


?>

	<!-- php for selecting end -->


	<div class="card" style="margin-top:-10px">
	    <div class="row" style="padding-left:15px; padding-right:15px" id="basic">
	        <div class="card-content col-md-12">
	            <h3 class="title"><b>
	                    <font color="green">Basic Note</font>
	                </b></h3>
	            <?php 
									  $main_heading="";
									while($row_select_basicNote = $result_suppliments___note_basic->fetch_assoc()) { 
										if($main_heading!=$row_select_basicNote['heading']){
                                       
                                        ?>



	            <font color="black"><b><?php echo $row_select_basicNote['heading']; ?></b></font>
	            <?php $main_heading=$row_select_basicNote['heading']; } ?>
	            <table class="table" id="dataTable" width="100%" cellspacing="0">
	                <tbody>
	                    <tr>
	                        <td width="80%">
	                            <p align="justify"><?php echo $row_select_basicNote['notes']; ?></p>
	                        </td>

	                        <td width="10%">
	                            <img src="<?php echo $row_select_basicNote['photo']; ?>" style="width:100px;" />

	                        </td>
	                        <td width="10%"><a onclick="edit_note_modal(<?php echo $row_select_basicNote['id']; ?>,'Basic_note');">
	                                <i class='fa fa-edit' style='color:green; cursor: pointer;'></i>

	                            </a>

	                            <a onclick="return confirm('Are you sure?');"
	                                href="../back_end/notes_modal_suppliments.php?del_id_notes_gen=<?php echo $row_select_basicNote['id']; ?>">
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

	                    <button type="submit" data-toggle="modal" data-toggle="modal" data-target="#modalAdd_basic_notes"
	                        class="  btn btn-success pull-right"><i class="material-icons ">add</i> Add
	                        Basic Note</button>
	                </a>
	                <!--	  add Notes / Description   -->

	                <?php 
				 
					echo create_modal_code_suppliments("modalAdd_basic_notes", $suppliments_id ,"no_table","Basic Note","Basic_note"); ?>

	                <!--	 add Notes / Description end  -->
	            </div>
	        </div>
	    </div>
	</div>