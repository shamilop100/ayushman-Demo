	<!-- php for selecting -->
	<?php
$query_select_exp= $con->prepare("SELECT * FROM `modal___complications` WHERE `mod_id`=?");
$query_select_exp->bind_param("i", $modality_id);
 
$query_select_exp->execute();
$result_select_exp = $query_select_exp->get_result();

  


?>

	<!-- php for selecting end -->


	<div class="card" style="margin-top:-10px">
	    <div class="row" style="padding-left:15px; padding-right:15px" id="compli">
	        <div class="card-content col-md-12">
	            <h3 class="title"><b>
	                    <font color="green">Complications</font>
	                </b></h3>



	            <?php 
									 $n=1;
									   
									while($row_select_exp = $result_select_exp->fetch_assoc()) { 

										
 
                                        ?>

	            <h4>
	                <?php echo "<b>".$n++."</b>";
echo ")"; ?>
	                <b>
	                    <font color="green"><?php echo $row_select_exp['posiible_complications']; ?></font>
	                </b></h4>



	            <div class="row">
	                <div class="col-md-9">
	                    <p align="justify"><?php echo $row_select_exp['complication_notes']; ?></p>

	                </div>
	                <div class="col-md-2">
	                    <img src="<?php echo $row_select_exp['image']; ?>" style="width:100px;" />
	                </div>
	                <div class="col-md-1">
					<a
                                onclick="edit_note_modalwithout_form(<?php echo $row_select_exp['id']; ?>,'modalEdit_complications','Complications');">
                                <i class='fa fa-edit' style='color:black; cursor: pointer; font-size:12px;'></i>

                            </a>
	                            <a onclick="return confirm('Are you sure?');"
	                                href="../back_end/backend_complications.php?del_id_exp=<?php echo $row_select_exp['id']; ?>">
	                                <i class='fa fa-trash' style='color:green; color:red '></i>

	                            </a>
					</div>

	                </div>
					<?php if($row_select_exp['possible_cause']){ ?>
	                <div class="row">
	                    <div class="col-md-2"><b>Possible Causes </b></div>
	                    <div class="col-md-1"><b>:</b></div>
	                    <div class="col-md-9">
	                        <p align="justify"><?php echo $row_select_exp['possible_cause']; ?></p>
	                    </div>

	                </div>
					<?php } ?>	
					<?php if($row_select_exp['management']){ ?>				
	                <div class="row">
	                    <div class="col-md-2"><b>Management </b></div>
	                    <div class="col-md-1"><b>:</b></div>
	                    <div class="col-md-9">
	                        <p align="justify"><?php echo $row_select_exp['management']; ?></p>
	                    </div>

	                </div>
					<?php } ?>	
	                <hr>

	                <?php
                                    }
										?>

	            </div>
	            <div class="row" style="padding-left:15px; padding-right:65px; float: right; ">
	                <div class="card-content col-md-12">

	                    <a>

	                        <button type="submit" data-toggle="modal" data-toggle="modal"
	                            data-target="#modalAdd_complications"
	                            class="open-AddBookDialog btn btn-success pull-right"><i class="material-icons ">add</i>
	                            Add
	                            Complications</button>
	                    </a>
	                </div>
	            </div>
	        </div>
	    </div>