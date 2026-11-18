 


<div class="card" style="margin-top:-10px">
    <div class="row" style="padding-left:15px; padding-right:15px" id="medicine">
        <div class="card-content col-md-12">
            <h3 class="title"><b>
                    <font color="green">Medicine Used</font>
                </b></h3>

            <table class="table table-bordered data_table_">
                <thead class="text-success" bgcolor="#e0ffe0">
                    <td width="10%" align="center"><b>SLNO</b></td>
                    <th><b>Medicine Used</b></th>
                    <th><b>System of Medicine</b></th>
                    <th><b>ROA</b></th>


                    <th><b>Dosage Form</b></th>
                    <th><b>Dosage From SOM</b></th>
                    <th><b>Dosage</b></th>
                    <th><b>Reference</b></th>
                    <th><b>Efficiency Set</b></th>
                    <th><b>Notes</b></th>
                     

                </thead>
                <tbody>


                    <?php 
       
                $n=1;
                while($row_medicine_used= $result_query_medicine_used->fetch_assoc()) {  
                    
               ?>
                    <tr>
                        <td><?php echo $n++ ?></td>
                        <td><b><?php echo $row_medicine_used['MED_USED']; ?></b>

                        </td>
                        <td><?php echo $row_medicine_used['SYSTEM_OF_MEDICINE']; ?></td>
                        <td><?php echo $row_medicine_used['ROA']; ?></td>


                        <td><?php echo $row_medicine_used['DOASGE_FORM']; ?></td>
                        <td><?php echo $row_medicine_used['DOSAGE_SOM']; ?></td>
                        <td><?php echo $row_medicine_used['DOSAGE']; ?></td>
                        <td><?php echo $row_medicine_used['REFERENCE']; ?></td>
                        <td><?php echo $row_medicine_used['EFF_EFFICENCY']; ?></td>
                        <td>
                           <?php if( $row_medicine_used['NOTE_EXIST'] ==1 ){ ?>
                        <a
                                onclick="open_notes_modal(<?php echo $row_medicine_used['modal___notes_ID']; ?>,'modal___notes');"><i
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