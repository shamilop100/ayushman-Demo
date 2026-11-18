



<div class="card" style="margin-top:-10px">
    <div class="row" style="padding-left:15px; padding-right:15px" id="schedule">
        <div class="card-content col-md-12">
            <h3 class="title"><b>
                    <font color="green">Legal Status</font>
                </b></h3>





            <table class="table table-bordered data_table_">
                <thead class="text-success" bgcolor="#e0ffe0">
                    <td width="10%" align="center"><b>SLNO</b></td>
                    <th><b>Legal Status</b></th>
                    <th><b>Reference</b></th>
                    <th><b>Supplements Name</b></th>
                
                 

                    <th width="5%" align="center"><b>Notes</b></th>
                   
                </thead>
                <tbody>
                  
                    <?php 
                $ref_data=0;
                $n=1;
                while($row_LEGAL_STATUS= $result_LEGAL_STATUS->fetch_assoc()) {  
                    
                ?>
                    <tr>
                        <td><?php echo $n++ ?></td>
                        <td><b><?php echo $row_LEGAL_STATUS['legal_status'];     ?></b> </td>
                        <td><?php echo $row_LEGAL_STATUS['refrence']; ?></td>
                        <td><?php echo $row_LEGAL_STATUS['NAME_DRUG']; ?></td>
                       
                   
                        <td>
                         <?php if( $row_LEGAL_STATUS['NOTE_EXIST'] ==1 ){ ?>
                        <a onclick="open_notes_modal(<?php echo $row_LEGAL_STATUS['id']; ?>,'suppliments___note');"><i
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