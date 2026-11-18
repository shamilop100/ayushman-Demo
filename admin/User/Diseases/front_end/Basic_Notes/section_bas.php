 <div class="card" style="margin-top:-10px">
     <div class="row" style="padding-left:15px; padding-right:15px" id="basic">
         <div class="card-content col-md-12">
             <h3 class="title"><b>
                     <font color="green">Basic Notes</font>
                 </b></h3>


             <!-- 1 . set $main_heading =""
	2 . through while loop
	 
	3.  if($main_heading="") set  $main_heading =$row_select_exp['main_heading']
	4 . if($main_heading==$POST['main_heading']) {


	}
 -->


             <?php 
									 
									  $main_heading="";
									while($row_select_exp = $result_select__bas_nt->fetch_assoc()) { 

										$src=  $ROOT_URI_IMG_DISEASE  .'/'.   $row_select_exp['photo']; 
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

                         <?php if($row_select_exp['photo']!="" && $row_select_exp['photo']!="../images/No_Image.png"){ ?>

                         <td width="10%">
                             <img src="<?php echo $ROOT_URI_IMG_DISEASE ?>/<?php echo $row_select_exp['photo']; ?>"
                                 style="width:100px;"
                               
                onclick="view_image('<?php echo $src; ?>','<?php echo $row_select_exp['photo_tag']; ?>');"

                                 />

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