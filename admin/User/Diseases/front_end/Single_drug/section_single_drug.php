 <div class="card" style="margin-top:-10px">
     <div class="row" style="padding-left:15px; padding-right:15px" id="drug">
         <div class="card-content col-md-12">
             <h3 class="title"><b>
                     <font color="green">Single Drug</font>
                 </b></h3>












             <br>

             <table class="table table-bordered data_table_">
                 <thead class="text-success" bgcolor="#e0ffe0">
                     <td width="5%" align="center"><b>SLNO</b></td>
                     <th><b>Diseases</b></th>
                     <th><b>Condition</b></th>
                     <th><b>Common Name</b></th>
                     <th><b> Other Names</b></th>
                     <th><b> Parts Used</b></th>
                     <th><b> Dosage Forms</b></th>
                     <th><b>ROA</b></th>
                     <th><b> Dosage</b></th>
                     <th><b> Usage</b></th>
                     <th><b> Reference</b></th>
                     <th><b> Reliability</b></th>
                     <th width="5%" align="center"><b>Notes</b></th>
                    
                 </thead>
                 <tbody>
                     <?php 
           
           $n=1;
           while($row_content= $result_content_single_drug->fetch_assoc()) {  
            
           ?>
                     <tr>
                         <td><?php echo $n++ ?></td>
                         <td> <?php  echo $row_single_dis['name'];  ?> </td>

                         <td><?php echo $row_content['DMU_USE_CONDT']; ?></td>
                         <td><a href="../../Drugs/front_end/drugs.php?id=<?php  echo $row_content['DMU_DRUG_ID'];  ?>"
                                 ><?php echo $row_content['DRUG_NAME'];   ?></a> </td>
                         <td align="center"><a
                                 onclick="open_notes_names('0',<?php  echo $row_content['DMU_DRUG_ID'];  ?>);"><i
                                     class="fa fa-eye"></i></a></td>
                         <td><?php echo $row_content['DMU_PARTS'];   ?></td>
                         <td><?php echo $row_content['DMU_DOSAGE_F'];   ?></td>
                         <td><?php echo $row_content['DMU_ROA'];   ?></td>
                         <td><?php echo $row_content['DMU_DOSAGE'];   ?></td>
                         <td><?php echo $row_content['DMU_USAGE'];   ?></td>
                         <td><?php echo $row_content['DMU_REF'];   ?></td>
                         <td><?php echo $row_content['EFF_EFFICENCY'];   ?></td>

                         <td>
                           <?php if( $row_content['NOTE_EXIST'] ==1 ){ ?>
                         <a onclick="open_notes_modal(<?php echo $row_content['NOTE_ID']; ?>,'disease___notes');"><i
                                     class="fa fa-sticky-note-o" aria-hidden="true"
                                     style='color:blue; cursor: pointer; font-size:15px;'></i>
                             </a>
                              <?php } ?>
                        </td>
                         </td>
                       
                     </tr>


                     <?php }  
                    ?>




                 </tbody>
             </table>

         </div>
        
     </div>
 </div>