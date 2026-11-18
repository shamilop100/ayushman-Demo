 <div class="card" style="margin-top:-10px">
     <div class="row" style="padding-left:15px; padding-right:15px" id="manufacture">
         <div class="card-content col-md-12">
             <h3 class="title"><b>
                     <font color="green">Manufacturing Process</font>
                 </b></h3>

             <?php while ($row_gen_notes = $result_gen_notes_manufacture->fetch_assoc()) {?>
             <font color="green"><b><?php echo $row_gen_notes['heading']; ?> </b></font>
             <?php

    $description = $row_gen_notes['notes'];
 
    ?>
             <table class="table" id="dataTable" width="100%" cellspacing="0">
                 <tbody>
                     <tr>
                         <td width="80%">
                             <p align="justify"><?php if ($description != "") {
        echo $description ;
    }?></p>
                         </td>
                         <?php if($row_gen_notes['photo']!="" && $row_gen_notes['photo']!="../images/No_Image.png"){ ?>

                         <td width="10%">

                             <img src="<?php echo $ROOT_URI_IMG_FORMULA ?>/<?php echo $row_gen_notes['photo']; ?>" style="width:100px;"  onclick="image_view(this,'<?php echo $row_gen_notes['photo_tag']; ?>');"/>
                             <?php $note_id = $row_gen_notes['id'];?>
                         </td>
                         <?php }else{ echo ""; } ?>

                     </tr>
                 </tbody>
             </table>
             <p><?php }
?></p>



         </div>

     </div>
 </div>