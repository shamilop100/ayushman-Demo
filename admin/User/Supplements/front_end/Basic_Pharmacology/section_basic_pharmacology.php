


	<div class="card" style="margin-top:-10px">
	    <div class="row" style="padding-left:15px; padding-right:15px" id="basic_phar">
	        <div class="card-content col-md-12">
	            <h3 class="title"><b>
	                    <font color="green">Basic Pharmacology</font>
	                </b></h3>
	            <?php 
									  $main_heading="";
									while($row_select_exp = $result_basic_pharmacology->fetch_assoc()) { 
                                         if($main_heading!=$row_select_exp['main__heading']){
                                       
                                        ?>
                                        		<hr style="  border: 1px solid gray;">							 
	                <h4><b>
	                        <font color="green"><?php echo $row_select_exp['main__heading']; ?></font>
	                    </b></h4>
										 <?php $main_heading=$row_select_exp['main__heading']; } ?>
	            <font color="black"><b><?php echo $row_select_exp['heading']; ?></b></font>
	            <table class="table" id="dataTable" width="100%" cellspacing="0">
	                <tbody>
	                    <tr>
	                        <td width="80%">
	                            <p align="justify"><?php echo $row_select_exp['notes']; ?></p>
	                        </td>
							<?php if($row_select_exp['photo']!="" && $row_select_exp['photo']!="../images/No_Image.png"){ ?>
	                        <td width="10%">
 							
                        <img src="<?php echo $ROOT_URI_IMG_SUPPL ?>/<?php echo $row_select_exp['photo']; ?>" width=100%   onclick="image_view(this,'<?php echo $row_select_exp['photo_tag']; ?>');"/>
                      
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