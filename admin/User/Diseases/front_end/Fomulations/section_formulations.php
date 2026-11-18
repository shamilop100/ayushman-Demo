 <div class="card" style="margin-top:-10px">
     <div class="row" style="padding-left:15px; padding-right:15px" id="formulation">
         <div class="card-content col-md-12">
             <h3 class="title"><b>
                     <font color="green">Formulations</font>
                 </b></h3>












             <br>

             <table class="table table-bordered data_table_">
                 <thead class="text-success" bgcolor="#e0ffe0">
                     <td width="5%" align="center"><b>SLNO</b></td>
                     <th><b>Diseases</b></th>
                     <th><b>Diseases Condition</b></th>
                     <th><b>Formulations</b></th>
                     <th><b> Dosage Form Under </b></th>
                     <th><b> Dosage Form SOM</b></th>
                     <th><b> ROA</b></th>
                     <th><b>Dosage</b></th>
                     <th><b> Division</b></th>
                     <th><b> Company</b></th>

                     <th><b> Reliability</b></th>
                     <th width="5%" align="center"><b>Notes</b></th>
                    
                 </thead>
                 <tbody>
                     <?php 
           
           $n=1;
           while($row_content= $result_formulation->fetch_assoc()) {  
            
           ?>
                     <tr>
                         <td><?php echo $n++ ?></td>
                         <td> <?php  echo $row_single_dis['name'];  ?>  </td>

                         <td><?php echo $row_content['DMU_USE_CONDT']; ?></td>
                         <td><a href="../../Formulas/front_end/formulas.php?id=<?php  echo $row_content['DMU_FORM_ID'];  ?>"
                                 ><?php echo $row_content['FORMULA_NAME'];   ?></a> </td>

                         <td><?php echo $row_content['DOSAGE_FORM_UNDER'];   ?></td>
                         <td><?php echo $row_content['DOSAGE_FORM'];   ?></td>
                         <td><?php echo $row_content['DMU_ROA'];   ?></td>
                         <td><?php echo $row_content['DMU_DOSAGE'];   ?></td>
                         <td><?php echo $row_content['DIVISION'];   ?></td>
                         <td><?php echo $row_content['DMU_COMPANY'];   ?></td>

                         <td><?php echo $row_content['EFF_EFFICENCY'];   ?></td>

                         <td>
                           <?php if( $row_content['NOTE_EXIST'] ==1 ){ ?>
                         <a onclick="open_notes_modal(<?php echo $row_content['NOTE_ID']; ?>,'disease___notes');"><i
                                     class="fa fa-sticky-note-o" aria-hidden="true"
                                     style='color:blue; cursor: pointer; font-size:15px;'></i>
                             </a>
                              <?php } ?>
                         </td>
                       
                     </tr>


                     <?php }  
                    ?>




                 </tbody>
             </table>

         </div>
        
     </div>
 </div>