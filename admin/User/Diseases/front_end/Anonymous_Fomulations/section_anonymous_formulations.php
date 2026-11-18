 
<div class="card" style="margin-top:-10px">
    <div class="row" style="padding-left:15px; padding-right:15px" id="formulation">
        <div class="card-content col-md-12">
            <h3 class="title"><b>
                    <font color="green">Anonymous Formulations / Panacea</font>
                </b></h3>












            <br>

             <table class="table table-bordered data_table_">
           
                <thead class="text-success" bgcolor="#e0ffe0">
                    <td width="5%" align="center"><b>SLNO</b></td>
              
                    <th><b>Anonymous Formulations / Panacea</b></th>
                    <th><b>R O A</b></th>
                    <th><b> Dosage Form  </b></th>
                    <th><b> Dosage </b></th>
                    <th><b> Reference</b></th>
                  
                

                    <th><b> Reliability</b></th>
                    <th width="5%" align="center"><b>Notes</b></th>
                    
                </thead>
                <tbody>
                    <?php 
           
           $n=1;
           while($row_content= $result____Panacea->fetch_assoc()) {  
            
           ?>
                    <tr>
                        <td><?php echo $n++ ?></td>
                        <td> <?php  echo $row_content['DMU_USE_PENA'];  ?>  </td>

                        <td><?php echo $row_content['DMU_ROA']; ?></td>
                      
                     
                        <td><?php echo $row_content['DMU_DOSA_F'];   ?></td>
                        <td><?php echo $row_content['DMU_DOSAGE'];   ?></td>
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
                    
                    </tr>


                    <?php }  
                    ?>




                </tbody>
            </table>

        </div>
        
    </div>
</div>