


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
							<?php if($row_select_basicNote['photo']!="" && $row_select_basicNote['photo']!="../images/No_Image.png"){ ?>

	                        <td width="10%">
                        <img src="<?php echo $ROOT_URI_IMG_SUPPL ?>/<?php echo $row_select_basicNote['photo']; ?>" width=100%   onclick="image_view(this,'<?php echo $row_select_basicNote['photo_tag']; ?>');"/>
	                        </td>
							<?php }else{ echo ""; } ?>


	                    </tr>

	                </tbody>
	            </table>
	            <?php
                                    }
										?>

	        </div>
	    
	    </div>
	</div>