 <div class="card" style="margin-top:-10px">
     <div class="row" style="padding-left:15px; padding-right:15px" id="food">
         <div class="card-content col-md-12">
             <h3 class="title"><b>
                     <font color="green">Food Form Used</font>
                 </b></h3>





             <table class="table table-bordered data_table_" style="width:100%">
                 <thead class="text-success" bgcolor="#e0ffe0">
                     <td width="10%" align="center"><b>SLNO</b></td>
                     <th><b>Common Name</b></th>
                     <th><b>Food Form Used</b></th>
                     <th><b>Name of Product</b></th>
                     <th><b>Part Used</b></th>
                     <th><b>Company Name</b></th>

                     <th width="5%" align="center"><b>Notes</b></th>

                 </thead>
                 <tbody>

                     <?php 
                $ref_data=0;
                $n=1;
                while($row_food_form_used= $result_food_form_used->fetch_assoc()) {  
                    
                ?>
                     <tr>
                         <td><?php echo $n++ ?></td>
                         <td><?php echo $row_food_form_used['NAME_DRUG'];     ?> </td>
                         <td><b><?php echo $row_food_form_used['food_form_used']; ?></b></td>
                         <td><?php echo $row_food_form_used['name_of_product']; ?></td>
                         <td><?php echo $row_food_form_used['parts_used']; ?></td>
                         <td><?php echo $row_food_form_used['company_name']; ?></td>
                         <td>
                         
                          <?php if( $row_food_form_used['NOTE_EXIST'] ==1 ){ ?>
                         <a onclick="open_notes_modal(<?php echo $row_food_form_used['id']; ?>,'notes');"><i
                                     class="fa fa-sticky-note-o" aria-hidden="true"
                                     style='color:blue; cursor: pointer; font-size:15px;'></i>
                             </a>
                                <?php } ?>
                         </td>

                     </tr>

                     <?php } ?>
             </table>
         </div>

     </div>
 </div>