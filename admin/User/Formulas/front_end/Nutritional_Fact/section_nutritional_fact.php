 <div class="card" style="margin-top:-10px">
     <div class="row" style="padding-left:15px; padding-right:15px" id="Nutrision">
         <div class="card-content col-md-12">
             <h3 class="title"><b>
                     <font color="green">Nutritional Fact</font>
                 </b></h3>
                 <div align="right"><b>Strength </b> : <?php echo $row_formula['strength_nutrision']; ?></div>
                 <br>

                 <?php if( $nutrision_count!=0){ ?>
             <table class="table table-bordered data_table_">
                 <thead class="text-success" bgcolor="#e0ffe0">
                     <td width="5%" align="center"><b>SLNO</b></td>
                     <th><b>Category - Subcategory</b></th>
                     <th><b>Nutrient / phytochemical  </b></th>
                     <th><b>Range/Value</b></th>

                     <th><b>Notes</b></th>
                     <tr bgcolor="#e0ffe0">
                         <td colspan=12><b>
                                 <font color="green">Major Nutrients</font>
                             </b></td>
                     </tr>

                 </thead>
                 <tbody>


                     <?php 
                $ref_data=0;
                $n=1;
                
                while($row_nutrition= $result_nutritional->fetch_assoc()) {  
                   
                   ?>
                     <tr>
                         <td><?php echo $n++ ?></td>

                         <td><b><?php echo $row_nutrition['category']; if($row_nutrition['sub_category'])echo "-"; echo $row_nutrition['sub_category']; ?></b></td>
                         <td><?php echo $row_nutrition['phytochemical']; ?></td>
                         <td><?php echo $row_nutrition['value']; ?></td>

                         <td>
                          <?php if( $row_nutrition['NOTE_EXIST'] ==1 ){ ?>
                         <a onclick="open_notes_modal(<?php echo $row_nutrition['id']; ?>,'for___notes');"><i
                                     class="fa fa-sticky-note-o" aria-hidden="true"
                                     style='color:blue; cursor: pointer; font-size:15px;'></i>
                             </a>
                               <?php } ?>
                         </td>


                     </tr>
                     <?php } ?>
                 </tbody>
             </table>


             <hr>
                <?php } ?>
             <br>

<?php if($nutrision_phyto_count!=0){ ?>
             <table class="table table-bordered data_table_">
                 <thead class="text-success" bgcolor="#e0ffe0">
                     <td width="5%" align="center"><b>SLNO</b></td>
                     <th><b>Category - Subcategory</b></th>
                     <th><b>Nutrient / phytochemical  </b></th>
                     <th><b>Range/Value</b></th>

                     <th><b>Notes</b></th>
                     <tr bgcolor="#e0ffe0">
                         <td colspan=12><b>
                                 <font color="green">  Major Phyto Chemical</font>
                             </b></td>
                     </tr>

                 </thead>
                 <tbody>


                     <?php 
                $ref_data=0;
                $n=1;
                
                while($row_nutrition= $result_nutritional_phyto->fetch_assoc()) {  
                   
                   ?>
                     <tr>
                         <td><?php echo $n++ ?></td>

                         <td><b><?php echo $row_nutrition['category']; if($row_nutrition['sub_category'])echo "-"; echo $row_nutrition['sub_category']; ?></b></td>
                         <td><?php echo $row_nutrition['phytochemical']; ?></td>
                         <td><?php echo $row_nutrition['value']; ?></td>

                         <td>
                          <?php if( $row_nutrition['NOTE_EXIST'] ==1 ){ ?>
                         <a onclick="open_notes_modal(<?php echo $row_nutrition['id']; ?>,'for___notes');"><i
                                     class="fa fa-sticky-note-o" aria-hidden="true"
                                     style='color:blue; cursor: pointer; font-size:15px;'></i>
                             </a>
                             <?php } ?>
                         </td>


                     </tr>
                     <?php } ?>
                 </tbody>
             </table>
                <?php } ?>

         </div>

     </div>


     <?php
 $numberofrows = $result_gen_nutrision->num_rows;
?>

     <div class="row" style="padding-left:15px; padding-right:15px">

         <div class="card-content col-md-12">
             <?php if($numberofrows!=0){ ?>
             <h3 class="title"><b>
                     <font color="green">Nutritional Fact Notes</font>
                 </b></h3>
             <?php } ?>
             <?php while ($row_gen_notes = $result_gen_nutrision->fetch_assoc()) {?>
             <font color="green"><b><?php echo $row_gen_notes['heading']; ?> </b></font>
             <?php

    $description = $row_gen_notes['notes'];
 
    
    ?>
             <table class="table" id="dataTable" width="100%" cellspacing="0">
                 <tbody>
                     <tr>
                         <td  >
                             <p align="justify"><?php if ($description != "") {
        echo $description ;
    }?></p>
                         </td>
                         <?php if($row_gen_notes['photo']!="../images/No_Image.png"){ ?>
                         <td  >

                             <img src="<?php echo $ROOT_URI_IMG_FORMULA ?>/<?php echo $row_gen_notes['photo']; ?>" style="width:100px;"  onclick="image_view(this,'<?php echo $row_gen_notes['photo_tag']; ?>');"/>
                             <?php $note_id = $row_gen_notes['id'];?>
                         </td>
                         <?php } ?>


                     </tr>
                 </tbody>
             </table>
             <p><?php }
?></p>


         </div>
     </div>

 </div>