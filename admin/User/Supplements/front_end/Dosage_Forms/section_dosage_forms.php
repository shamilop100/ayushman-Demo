



<div class="card" style="margin-top:-10px">
    <div class="row" style="padding-left:15px; padding-right:15px" id="dosage_single">
        <div class="card-content col-md-12">
            <h3 class="title"><b>
                    <font color="green">Dosage Forms Single</font>
                </b></h3>





            <table class="table table-bordered data_table_">
                <thead class="text-success" bgcolor="#e0ffe0">
                    <td width="5%" align="center"><b>SLNO</b></td>
                    <th><b>Brand Name</b></th>
                    <th><b>Content Specifications</b></th>
                    <th><b>Company</b></th>
                    <th><b>Dosage Form</b></th>
                    <th><b>Form Used</b></th>
                    <th><b>ROA</b></th>
                    <th><b>Dosage</b></th>

                    <th width="5%" align="center"><b>Notes</b></th>
                  
                </thead>
                <tbody>
                  
                    <?php 
                $ref_data=0;
                $n=1;
                while($row_dosage_form= $result_dosage_form->fetch_assoc()) {  
                    
                ?>
                    <tr>
                        <td><?php echo $n++ ?></td>
                        <td><b><?php echo $row_dosage_form['brand_name'];     ?> </b></td>
                        <td><?php echo $row_dosage_form['content_specifications']; ?></td>
                        <td><?php echo $row_dosage_form['company']; ?></td>
                        <td><?php echo $row_dosage_form['dosage_form']; ?></td>
                        <td><?php echo $row_dosage_form['form_used']; ?></td>
                        <td><?php echo $row_dosage_form['roa']; ?></td>
                        <td><?php echo $row_dosage_form['dosage']; ?></td>
                      
                     


                        <td>
                           <?php if( $row_dosage_form['NOTE_EXIST'] ==1 ){ ?>
                        <a onclick="open_notes_modal(<?php echo $row_dosage_form['id']; ?>,'suppliments___note');"><i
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