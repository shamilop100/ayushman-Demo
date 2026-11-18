 <div class="card" style="margin-top:-10px">
     <div class="row" style="padding-left:15px; padding-right:15px" id="medical">
         <div class="card-content col-md-12">
             <h3 class="title"><b>
                     <font color="green">Medical Uses</font>
                 </b></h3>
<?php  if($numberofrows__class!=0) { ?>
             <table class="table table-bordered data_table_">
                 <thead class="text-success" bgcolor="#e0ffe0">
                     <td width="5%" align="center"><b>SLNO</b></td>
                     <th><b>Type</b></th>
                     <th><b>Disease/Action</b></th>
                     <th><b>Disease Condition</b></th>

                     <th><b>ROA</b></th>

                     <th><b>Dosage</b></th>
                     <th><b>Reference</b></th>
                     <th><b>Reliability</b></th>
                     <th><b>Notes</b></th>
                     <tr bgcolor="#e0ffe0">
                         <td colspan=12><b>
                                 <font color="green">Classical Indications</font>
                             </b></td>
                     </tr>

                 </thead>
                 <tbody>


                     <?php 
                
                $n=1;
                while($row_medical_users= $result_query_select_medical_users->fetch_assoc()) {  
                    
                 
                    ?>
                     <tr>
                         <td><?php echo $n++ ?></td>
                         <td><?php    
                        if($row_medical_users['DMU_TYPE']==0){
echo "Theraputic Action";

                        }else if($row_medical_users['DMU_TYPE']==1){
                            echo "In Disease";
                        }else{
                            echo"In Signs &
                            Sypmtoms";
                        }



                        ?>

                         </td>
                         <td><b><?php echo $row_medical_users['DMU_DISEASE']; ?></b></td>
                         <td><?php echo $row_medical_users['DMU_CONDITION']; ?></td>

                         <td><?php echo $row_medical_users['DMU_ROA']; ?></td>

                         <td><?php echo $row_medical_users['DMU_DOSAGE']; ?></td>
                         <td><?php echo $row_medical_users['DMU_REFRENCE']; ?></td>
                         <td><?php echo $row_medical_users['EFF_EFFICENCY']; ?></td>
                         <td>
                         <?php if( $row_medical_users['NOTE_EXIST'] ==1 ){ ?>
                         <a onclick="open_notes_modal(<?php echo $row_medical_users['NOTES_ID']; ?>,'for___notes');"><i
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
             <?php if($numberofrows__pharmaco!=0){ ?>
             <table class="table table-bordered data_table_">
                 <thead class="text-success" bgcolor="#e0ffe0">
                     <td width="5%" align="center"><b>SLNO</b></td>
                     <th><b>Type</b></th>
                     <th><b>Disease/Action</b></th>
                     <th><b>Disease Condition</b></th>

                     <th><b>ROA</b></th>

                     <th><b>Dosage</b></th>
                     <th><b>Reference</b></th>
                     <th><b>Reliability</b></th>
                     <th><b>Notes</b></th>
                     <tr bgcolor="#e0ffe0">
                         <td colspan=12><b>
                                 <font color="green">Pharmacological Action</font>
                             </b></td>
                     </tr>

                 </thead>
                 <tbody>


                     <?php 
                
                $n=1;
                while($row_medical_users= $result_query_select_medical_users_pharmao->fetch_assoc()) {  
                    
                 
                    ?>
                     <tr>
                         <td><?php echo $n++ ?></td>
                         <td><?php    
                        if($row_medical_users['DMU_TYPE']==0){
echo "Theraputic Action";

                        }else if($row_medical_users['DMU_TYPE']==1){
                            echo "In Disease";
                        }else{
                            echo"In Signs &
                            Sypmtoms";
                        }



                        ?>

                         </td>
                         <td><b><?php echo $row_medical_users['DMU_DISEASE']; ?></b></td>
                         <td><?php echo $row_medical_users['DMU_CONDITION']; ?></td>

                         <td><?php echo $row_medical_users['DMU_ROA']; ?></td>

                         <td><?php echo $row_medical_users['DMU_DOSAGE']; ?></td>
                         <td><?php echo $row_medical_users['DMU_REFRENCE']; ?></td>
                         <td><?php echo $row_medical_users['EFF_EFFICENCY']; ?></td>
                         <td>
                          <?php if( $row_medical_users['NOTE_EXIST'] ==1 ){ ?>
                         <a onclick="open_notes_modal(<?php echo $row_medical_users['NOTES_ID']; ?>,'for___notes');"><i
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
     <!--			php for selecting the MEDICAL USES notes of formula-->

     <?php

  $numberofrows = $result_gen_medical->num_rows;
?>
     <!--			php for selecting the MEDICAL USES notes of formula end-->
     <div class="row" style="padding-left:15px; padding-right:15px">

         <div class="card-content col-md-12">
             <?php if($numberofrows!=0){ ?>
             <h3 class="title"><b>
                     <font color="green">Medical Uses Notes</font>
                 </b></h3>
             <?php } ?>
             <?php
             $main_heading="";
             while ($row_gen_notes = $result_gen_medical->fetch_assoc()) {
                if($main_heading!=$row_gen_notes['heading']){
                 ?>
             <font color="green"><b><?php echo $row_gen_notes['heading']; ?> </b></font>
             <?php
  $main_heading=$row_gen_notes['heading']; }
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