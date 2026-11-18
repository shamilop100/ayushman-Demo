 

<div class="card" style="margin-top:-10px">
    <div class="row" style="padding-left:15px; padding-right:15px" id="preg_cond">
        <div class="card-content col-md-12">
            <h3 class="title"><b>
                    <font color="green"> Pregnancy</font>
                </b></h3>

            <table class="table table-bordered data_table_">
                <thead class="text-success" bgcolor="#e0ffe0">
                    <td width="5%" align="center"><b>SLNO</b></td>
                    <th><b>Pregnancy Category</b></th>
                    <th><b>ROA</b></th>
                    <th><b>Reference</b></th>


               
                    <th><b>Notes</b></th>
                    

                </thead>
                <tbody>

                    
                    <?php 
                ;
                $n=1;
                while($row_pregnency_cat= $result_query_select_preg->fetch_assoc()) {  
                    
                 ?>
                    <tr>
                        <td><?php echo $n++ ?></td>
                     
                        <td><b><?php echo $row_pregnency_cat['PREG_CAT']; ?></b></td>
                     




                        <td><?php echo $row_pregnency_cat['ROA']; ?></td>
                        <td><?php echo $row_pregnency_cat['REF']; ?></td>
                        <td>
                           <?php if( $row_pregnency_cat['NOTE_EXIST'] ==1 ){ ?>
                        <a
                                onclick="open_notes_modal(<?php echo $row_pregnency_cat['NOTE_ID']; ?>,'modal___notes');"><i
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