 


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
					<?php if($row_select_exp['image']!="" && $row_select_exp['image']!="../images/No_Image.png"){ ?>

	                <div class="col-md-3">
	                    <img src="<?php echo $ROOT_URI_IMG_MODALITY ?>/<?php echo $row_select_exp['image']; ?>" style="width:100px;" onclick="image_view(this,'<?php echo $row_select_exp['image_tag']; ?>');" />
	                </div>	<?php }else{ echo ""; } ?>
	               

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
	          
	        </div>
	    </div>