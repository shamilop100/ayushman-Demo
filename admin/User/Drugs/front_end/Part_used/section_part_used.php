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
                             <?php if($row_part_used['photo']!="" && $row_part_used['photo']!="../images/No_Image.png"){?>

                             <td width="10%">
                                 <img src="<?php echo $ROOT_URI_IMG ?>/<?php echo $row_part_used['photo']; ?>"
                                     style="width:100px;"
                                     onclick="image_view(this,'<?php echo $row_part_used['photo_tag']; ?>');" />
                             </td>

                             <?php } else{ echo ""; }?>

                         </tr>

                     </tbody>
                 </table>



             </div>
             <?php } ?>
         </div>

     </div>
 </div>