 


<div class="card" style="margin-top:-10px">
    <div class="row" style="padding-left:15px; padding-right:15px" id="breadfeed">
        <div class="card-content col-md-12">
            <h3 class="title"><b>
                    <font color="green"> Breastfeeding</font>
                </b></h3>

            <table class="table table-bordered data_table_">
                <thead class="text-success" bgcolor="#e0ffe0">
                    <td width="5%" align="center"><b>SLNO</b></td>
                    <th><b>Breastfeeding Category</b></th>
                    <th><b>ROA</b></th>
                    <th><b>Reference</b></th>


               
                    <th><b>Notes</b></th>
             

                </thead>
                <tbody>

                    
                    <?php 
                ;
                $n=1;
                while($row_breastfeed= $result_query_breestfeed->fetch_assoc()) {  
                    
                 ?>
                    <tr>
                        <td><?php echo $n++ ?></td>
                     
                        <td><b><?php echo $row_breastfeed['PREG_CAT']; ?></b></td>
                     




                        <td><?php echo $row_breastfeed['ROA']; ?></td>
                        <td><?php echo $row_breastfeed['REF']; ?></td>
                        <td>
                            <?php if( $row_breastfeed['NOTE_EXIST'] ==1 ){ ?>
                        <a
                                onclick="open_notes_modal(<?php echo $row_breastfeed['NOTE_ID']; ?>,'modal___notes');"><i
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