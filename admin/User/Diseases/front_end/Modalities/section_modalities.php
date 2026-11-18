 

<div class="card" style="margin-top:-10px">
    <div class="row" style="padding-left:15px; padding-right:15px" id="modality">
        <div class="card-content col-md-12">
            <h3 class="title"><b>
                    <font color="green">Modalities</font>
                </b></h3>












            <br>

            <table class="table table-bordered data_table_">
                <thead class="text-success" bgcolor="#e0ffe0">
                    <td width="5%" align="center"><b>SLNO</b></td>
                    <th><b>Diseases</b></th>
                    <th><b>Diseases Condition</b></th>
                    <th><b>Modality</b></th>
                    <th><b> Modality Under </b></th>
                    <th><b> Procedures</b></th>
                    <th><b> Reference</b></th>
                    <th><b>Medicine Used</b></th>


                    <th><b> Reliability</b></th>
                    <th width="5%" align="center"><b>Notes</b></th>
                    
                </thead>
                <tbody>
                    <?php 
           
           $n=1;
           while($row_content= $result_modalities->fetch_assoc()) {  
            
           ?>
                    <tr>
                        <td><?php echo $n++ ?></td>
                        <td> <?php  echo $row_single_dis['name'];  ?> </td>

                        <td><?php echo $row_content['DMU_USE_CONDT']; ?></td>
                        <td>
                            <?php if($row_content['MOD_ID']) {?>
                            <a href="../../Modalities/front_end/modalities.php?id=<?php  echo $row_content['MOD_ID'];  ?>"
                                 ><?php echo $row_content['DMU_SUPPL_MODALITY'];   ?></a>
                            <?php } else {?>
                            <?php echo $row_content['DMU_SUPPL_MODALITY'];  }?>
                        </td>

                        <td><?php echo $row_content['DMU_MOD_UNDER'];   ?></td>
                        <td><?php echo $row_content['DMU_PROCEDURES'];   ?></td>
                        <td><?php echo $row_content['DMU_REF'];   ?></td>
                        <td>
                         <a onclick="show_med_used(<?php echo $row_content['DMU_ID']; ?>);"><i class="fa fa-eye"></i></a> </td>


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
     




<!-- section for add Medicine USed -->

      
           <br>

         
        </div>
    </div>
 