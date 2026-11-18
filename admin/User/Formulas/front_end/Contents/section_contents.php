 <div class="card" style="margin-top:-10px">
     <div class="row" style="padding-left:15px; padding-right:15px" id="Contents">
         <div class="card-content col-md-12">
             <h3 class="title"><b>
                     <font color="green">Contents of <b><?php echo $row_formula['name']; ?></b></font>
                 </b></h3>
                 <div align="right"><b>Strength </b> : <?php echo $row_formula['strength_of_content']; ?></div>
            
             <br>
             <table>
                 <tr bgcolor="#e0ffe0">
                     <td colspan=12><b>
                             <font color="black">Reference</font>
                         </b></td>
                 </tr>
             </table>
             <table class="table table-bordered  ">

                 <thead class="text-success" bgcolor="#e0ffe0">
                     <td width="5%" align="center"><b>SLNO</b></td>
                     <th><b>Name</b></th>
                     <th><b>Note</b></th>



                 </thead>
                 <tbody>


                     <?php  $n=1; while($row_ref= $result_reference->fetch_assoc()) {   ?>
                     <tr>
                         <td><?php echo $n++ ?></td>
                         <td> <?php echo $row_ref['reference']; ?></td>
                         <td> <a onclick="open_moal_show_ref(<?php echo $row_ref['id']; ?>);"><i
                                     class="fa fa-sticky-note-o" aria-hidden="true"
                                     style='color:blue; cursor: pointer; font-size:15px;'></i>
                             </a></td>

                     </tr>
                     <?php } ?>
                 </tbody>
             </table>

 




             <br>

             <table class="table table-bordered data_table_">
                 <thead class="text-success" bgcolor="#e0ffe0">
                     <td width="5%" align="center"><b>SLNO</b></td>
                     <th><b>Common Name</b></th>
                     <th><b>Other Names</b></th>
                     <th><b>Parts Used/Category</b></th>
                     <th><b> Forms Used</b></th>
                     <th><b> Quantity</b></th>
                     <th><b> Legal Status</b></th>
                     <th width="5%" align="center"><b>Notes</b></th>

                 </thead>
                 <tbody>
                     <?php 
           
           $n=1;
           while($row_content= $result_content->fetch_assoc()) {  
               
           ?>
                     <tr>
                         <td><?php echo $n++ ?></td>
                         <td><b><?php  echo $row_content['DRUG_NAME'];  ?> </b></td>
                         <td align="center"><a
                                 onclick="open_notes_names(<?php  echo $row_content['type_of_contetnts'];  ?>,<?php  echo $row_content['content_id'];  ?>);"><i
                                     class="fa fa-eye"></i></a></td>
                         <td><?php echo $row_content['part_used_category']; ?></td>
                         <td><?php echo $row_content['form_used']; ?></td>
                         <td><?php echo $row_content['quantity']; ?></td>
                         <td><?php echo $row_content['LEGAL_STATUS'];   ?></td>


                         <td>
                           <?php if( $row_content['NOTE_EXIST'] ==1 ){ ?>
                         <a onclick="open_notes_modal(<?php echo $row_content['id']; ?>,'for___notes');"><i
                                     class="fa fa-sticky-note-o" aria-hidden="true"
                                     style='color:blue; cursor: pointer; font-size:15px;'></i>
                             </a>
                               <?php } ?>
                         </td>

                     </tr>


                     <?php }  
                    
                    while($row_content_suppl= $result_content_suppl->fetch_assoc()) {  
                    ?>

                     <tr>
                         <td><?php echo $n++ ?></td>
                         <td><b><?php  echo $row_content_suppl['SUPPLIMENT_NAME'];  ?> </b></td>
                         <td align="center"><a
                                 onclick="open_notes_names(<?php  echo $row_content_suppl['type_of_contetnts'];  ?>,<?php  echo $row_content_suppl['content_id'];  ?>);"><i
                                     class="fa fa-eye"></i></a></td>
                         <td><?php echo $row_content_suppl['part_used_category']; ?></td>
                         <td><?php echo $row_content_suppl['form_used']; ?></td>
                         <td><?php echo $row_content_suppl['quantity']; ?></td>
                         <td><?php echo $row_content_suppl['LEGAL_STATUS'];   ?></td>


                         <td>
                           <?php if( $row_content_suppl['NOTE_EXIST'] ==1 ){ ?>
                         <a onclick="open_notes_modal(<?php echo $row_content_suppl['id']; ?>,'for___notes');"><i
                                     class="fa fa-sticky-note-o" aria-hidden="true"
                                     style='color:blue; cursor: pointer; font-size:15px;'></i>
                             </a>
                              <?php } ?>
                         </td>

                     </tr>


                     <?php }    while($row_content_formula= $result_content_formula->fetch_assoc()) { ?>

                     <tr>
                         <td><?php echo $n++ ?></td>
                         <td><b><?php  echo $row_content_formula['FORMULA_NAME'];  ?> </b></td>
                         <td align="center"><a
                                 onclick="open_notes_names(<?php  echo $row_content_formula['type_of_contetnts'];  ?>,<?php  echo $row_content_formula['content_id'];  ?>);"><i
                                     class="fa fa-eye"></i></a></td>
                         <td><?php echo $row_content_formula['part_used_category']; ?></td>
                         <td><?php echo $row_content_formula['form_used']; ?></td>
                         <td><?php echo $row_content_formula['quantity']; ?></td>
                         <td><?php echo $row_content_formula['LEGAL_STATUS'];   ?></td>


                         <td>
                           <?php if( $row_content_formula['NOTE_EXIST'] ==1 ){ ?>
                         <a onclick="open_notes_modal(<?php echo $row_content_formula['id']; ?>,'for___notes');"><i
                                     class="fa fa-sticky-note-o" aria-hidden="true"
                                     style='color:blue; cursor: pointer; font-size:15px;'></i>
                             </a>
                               <?php } ?>
                         </td>

                     </tr>

                     <?php } ?>
                 </tbody>
             </table>

         </div>

     </div>
 </div>