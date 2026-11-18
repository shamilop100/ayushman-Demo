 <?php $count=mysqli_fetch_array(mysqli_query($con, "SELECT count(*) as count FROM `modal___contra_indication` WHERE `mod_id`=$modality_id and type=0 ")); ?>
 <?php $count1=mysqli_fetch_array(mysqli_query($con, "SELECT count(*) as count FROM `modal___contra_indication` WHERE `mod_id`=$modality_id and type=1 ")); ?>

 <div class="card" style="margin-top:-10px">
     <div class="row" style="padding-left:15px; padding-right:15px" id="contra">
         <div class="card-content col-md-12">
             <h3 class="title"><b>
                     <font color="green">Contra indicated Diseases</font>
                 </b></h3>

<?php if( $count['count']!=0) { ?>
             <table class="table table-bordered data_table_">
                 <thead class="text-success" bgcolor="#e0ffe0">
                     <td width="10%" align="center"><b>SLNO</b></td>
                     <th><b>Contra Indicated Disease</b></th>
                     <th><b>CONDITION</b></th>
                     <th><b>REFERENCE</b></th>



                     <th><b>Notes</b></th>

                     <tr bgcolor="#e0ffe0">
                         <td colspan=12><b>
                                 <font color="green">Classical contra Indications</font>
                             </b></td>
                     </tr>
                 </thead>
                 <tbody>


                     <?php 
             
                $n=1;
                while($row_contra_indication= $result_contra_indication->fetch_assoc()) {  
                    
                   
                    ?>

                     <tr>
                         <td><?php echo $n++ ?></td>

                         <td><b><?php echo $row_contra_indication['CONTRA_IND']; ?></b></td>





                         <td><?php echo $row_contra_indication['DESES_COND']; ?></td>
                         <td><?php echo $row_contra_indication['REF']; ?></td>
                         <td>
                           <?php if( $row_contra_indication['NOTE_EXIST'] ==1 ){ ?>
                         <a
                                 onclick="open_notes_modal(<?php echo $row_contra_indication['NOTE_ID']; ?>,'modal___notes');"><i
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
             <br>
             <?php if( $count1['count']!=0) { ?>
             <table class="table table-bordered data_table_">
                 <thead class="text-success" bgcolor="#e0ffe0">
                     <td width="10%" align="center"><b>SLNO</b></td>
                     <th><b>Contra Indicated Disease</b></th>
                     <th><b>CONDITION</b></th>
                     <th><b>REFERENCE</b></th>



                     <th><b>Notes</b></th>

                     <tr bgcolor="#e0ffe0">
                         <td colspan=12><b>
                                 <font color="green">Other contra Indications</font>
                             </b></td>
                     </tr>
                 </thead>
                 <tbody>


                     <?php 
               
                $n=1;
                while($row_contra_indication_other= $result_contra_other->fetch_assoc()) {  
                    
                   
                    ?>

                     <tr>
                         <td><?php echo $n++ ?></td>

                         <td><b><?php echo $row_contra_indication_other['CONTRA_IND']; ?></b></td>





                         <td><?php echo $row_contra_indication_other['DESES_COND']; ?></td>
                         <td><?php echo $row_contra_indication_other['REF']; ?></td>
                         <td>
                          <?php if( $row_contra_indication_other['NOTE_EXIST'] ==1 ){ ?>
                         <a
                                 onclick="open_notes_modal(<?php echo $row_contra_indication_other['NOTE_ID']; ?>,'modal___notes');"><i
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


 </div>