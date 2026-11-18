


<div class="card" style="margin-top:-10px">
    <div class="row" style="padding-left:15px; padding-right:15px" id="sources">
        <div class="card-content col-md-12">
            <h3 class="title"><b>
                    <font color="green">Sources</font>
                </b></h3>





            <table class="table table-bordered data_table_">
                <thead class="text-success" bgcolor="#e0ffe0">
                    <td width="10%" align="center"><b>SLNO</b></td>
                    <th><b>Name</b></th>
                    <th><b>Strength / Serving size</b></th>
                    <th><b>Quantity</b></th>
                   

                    <th width="5%" align="center"><b>Notes</b></th>
              
                </thead>
                <tbody>
                  
                    <?php 
                $ref_data=0;
                $n=1;
                while($row_sources= $result_sources->fetch_assoc()) {  
                    
                ?>
                    <tr>
                        <td><?php echo $n++ ?></td>
                        <td><b><?php echo $row_sources['name'];     ?> </b></td>
                        <td><?php echo $row_sources['strength']; ?></td>
                        <td><?php echo $row_sources['quantity']; ?></td>
                     


                        <td>
                        
                          <?php if( $row_sources['NOTE_EXIST'] ==1 ){ ?>
                        <a onclick="open_notes_modal(<?php echo $row_sources['id']; ?>,'suppliments___note');"><i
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