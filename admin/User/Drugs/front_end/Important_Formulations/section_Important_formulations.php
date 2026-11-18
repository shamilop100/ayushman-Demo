<div class="card" style="margin-top:-10px">
    <div class="row" style="padding-left:15px; padding-right:15px" id="important">
        <div class="card-content col-md-12">
            <h3 class="title"><b>
                    <font color="green">Important Formulations</font>
                </b></h3>





            <table class="table table-bordered data_table_" style="width:100%">
                <thead class="text-success" bgcolor="#e0ffe0">
                    <td width="5%" align="center"><b>SLNO</b></td>
                    <th><b>Formulation Name</b></th>
                    <th><b>Common Name</b></th>
                    <th><b>Part Used</b></th>
                    <th><b>System of Medicine</b></th>
                    <th><b>Dosage Form Under</b></th>
                    <th><b> Dosage Form SOM</b></th>
                    <th><b>Reference</b></th>


                    <th width="5%" align="center"><b>Notes</b></th>

                </thead>
                <tbody>

                    <?php 
                $ref_data=0;
                $n=1;
                while($row_important_formulations= $result_important_formulations->fetch_assoc()) {  
                  echo  $formul_name=$row_important_formulations['formulation'];
                    $formula_id = mysqli_fetch_array(mysqli_query($con, "SELECT id FROM `for___general` WHERE `name`= '$formul_name'"));
                ?>
                    <tr>
                        <td><?php echo $n++ ?></td>
                        <td>
                        <a href="../../Formulas/front_end/formulas.php?id=<?php echo $formula_id['id']; ?>">
                        <font color="green"><?php echo $row_important_formulations['formulation'];     ?></font></a>
  
                        
                        <b>
                             
                            </b> </td>
                        <td><?php echo $row_important_formulations['NAME_DRUG']; ?></td>
                        <td><?php echo $row_important_formulations['parts_used']; ?></td>
                        <td><?php 
                        
                        if($row_important_formulations['system_of_medicine']==0){
                            echo '<font color="green">Ayurveda</font>';
                        }else if($row_important_formulations['system_of_medicine']==1){
                            echo '<font color="#6e613c">Homeopathy</font>';
                        }else if($row_important_formulations['system_of_medicine']==2){
                            echo '<font color="black">Siddha</font>';
                        }else if($row_important_formulations['system_of_medicine']==3){
                            echo '<font color="#39364d">Unani</font>';
                        }
                        else if($row_important_formulations['system_of_medicine']==4){
                            echo '<font color="#919cbf">Allopathic</font>';
                        }
                        else if($row_important_formulations['system_of_medicine']==5){
                            echo '<font color="#7dd49b">Traditional Chinese Medicine</font>';
                        }
                        else if($row_important_formulations['system_of_medicine']==6){
                            echo '<font color="#0af25a">Western Herbal Medicine</font>';
                        }
                        else{
                            echo '<font color="#e08dce">Other</font>';
                        }
                        
                        ?></td>
                        <td><?php echo $row_important_formulations['dosage_form_under']; ?></td>
                        <td><?php echo $row_important_formulations['dosage_form_som']; ?></td>
                        <td><?php echo $row_important_formulations['refrence']; ?></td>
                        <td>
                         <?php if( $row_important_formulations['NOTE_EXIST'] ==1 ){ ?>
                        <a onclick="open_notes_modal(<?php echo $row_important_formulations['id']; ?>,'notes');"><i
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