 

<div class="card" style="margin-top:-10px">
    <div class="row" style="padding-left:15px; padding-right:15px" id="indications">
        <div class="card-content col-md-12">
            <h3 class="title"><b>
                    <font color="green">Indications</font>
                </b></h3>
                <?php if( $numberofrows____with_classification_ind!=0) { ?>
            <table class="table table-bordered data_table_">
                <thead class="text-success" bgcolor="#e0ffe0">
                <tr>
                    <td width="10%" align="center"><b>SLNO</b></td>
                    <th><b>Type</b></th>
                    <th><b>Diseases/Action</b></th>
                    <th><b>Diseases Condition</b></th>
                    <th><b>Procedure</b></th>

                    <th><b>Reference</b></th>
                    <th><b>Reliability</b></th>
                    <th><b>Notes</b></th>
                    </tr>
                    <tr bgcolor="#e0ffe0">
                        <td colspan=12><b>
                                <font color="green">Classical Indications</font>
                            </b></td>
                    </tr>
                </thead>
                <tbody>

                
                    <?php 
                $ref_data=0;
                $n=1;
                while($row_medical_users= $result_query_select_medical_users->fetch_assoc()) {  
                    
                     
                    ?>
                  

                  
                    <tr>
                        <td><?php echo $n++ ?></td>
                        <td><?php    
                        if($row_medical_users['DMU_TYPE']==0){
echo "Theraputic Action";

                        }else if($row_medical_users['DMU_TYPE']==1){
                            echo "In Disease";
                        }else{
                            echo"In Signs &
                            Sypmtoms";
                        }



                        ?>

                        </td>
                        <td><b><?php echo $row_medical_users['DMU_DISEASE']; ?></b></td>
                        <td><?php echo $row_medical_users['DMU_CONDITION']; ?></td>


                        <td><?php echo $row_medical_users['DMU_PROC']; ?></td>
                        
                        <td><?php echo $row_medical_users['DMU_REFRENCE']; ?></td>
                        <td><?php echo $row_medical_users['EFF_EFFICENCY']; ?></td>
                        <td>
                           <?php if( $row_medical_users['NOTE_EXIST'] ==1 ){ ?>
                        <a
                                onclick="open_notes_modal(<?php echo $row_medical_users['modal___notes_ID']; ?>,'modal___notes');"><i
                                    class="fa fa-sticky-note-o" aria-hidden="true"
                                    style='color:blue; cursor: pointer; font-size:15px;'></i>
                            </a>
                            <?php } ?>
                        </td>
                      

                    </tr>
                    <?php } ?>
                </tbody>
            </table>
            <?php } ?>
            <br>
            <?php if( $numberofrows____with_other_ind!=0) { ?>
            <table class="table table-bordered data_table_">
                <thead class="text-success" bgcolor="#e0ffe0">
                <tr>
                    <td width="10%" align="center"><b>SLNO</b></td>
                    <th><b>Type</b></th>
                    <th><b>Diseases/Action</b></th>
                    <th><b>Diseases Condition</b></th>

                    <th><b>Procedure</b></th>
                    <th><b>Reference</b></th>
                    <th><b>Reliability</b></th>
                    <th><b>Notes</b></th>
                    </tr>
                    <tr bgcolor="#e0ffe0">
                        <td colspan=12><b>
                                <font color="green">Modern  Indications</font>
                            </b></td>
                    </tr>
                </thead>
                <tbody>

                
                    <?php 
                $ref_data=0;
                $n=1;
                while($row_medical_users_other= $result_query_select_other->fetch_assoc()) {  
                    
                     
                    ?>
                  

                  
                    <tr>
                        <td><?php echo $n++ ?></td>
                        <td><?php    
                        if($row_medical_users_other['DMU_TYPE']==0){
echo "Theraputic Action";

                        }else if($row_medical_users_other['DMU_TYPE']==1){
                            echo "In Disease";
                        }else{
                            echo"In Signs &
                            Sypmtoms";
                        }



                        ?>

                        </td>
                        <td><b><?php echo $row_medical_users_other['DMU_DISEASE']; ?></b></td>
                        <td><?php echo $row_medical_users_other['DMU_CONDITION']; ?></td>


                        <td><?php echo $row_medical_users_other['DMU_PROC']; ?></td>

                        <td><?php echo $row_medical_users_other['DMU_REFRENCE']; ?></td>
                        <td><?php echo $row_medical_users_other['EFF_EFFICENCY']; ?></td>
                        <td>
                         <?php if( $row_medical_users_other['NOTE_EXIST'] ==1 ){ ?>
                        <a
                                onclick="open_notes_modal(<?php echo $row_medical_users_other['modal___notes_ID']; ?>,'modal___notes');"><i
                                    class="fa fa-sticky-note-o" aria-hidden="true"
                                    style='color:blue; cursor: pointer; font-size:15px;'></i>
                            </a>
                             <?php } ?>
                        </td>
                      

                    </tr>
                    <?php } ?>
                </tbody>
            </table>
            <?php } ?>
        </div>
      
    </div>
    

  
  
    <div class="row" style="padding-left:15px; padding-right:15px">

        <div class="card-content col-md-12">
            <?php if($numberofrows____notes_ind!=0){ ?>
            <h3 class="title"><b>
                    <font color="green">Indications Notes</font>
                </b></h3>
            <?php } ?>
            <?php 
            $heading='';
            while ($row_gen_notes = $result_medicine_used->fetch_assoc()) {
                if($heading!=$row_gen_notes['heading']){
                ?>
            <font color="green"><b><?php echo $row_gen_notes['heading']; ?> </b></font>
                <?php $heading=$row_gen_notes['heading']; }

    $description = $row_gen_notes['notes'];
 
    
    ?>
            <table class="table" id="dataTable" width="100%" cellspacing="0">
                <tbody>
                    <tr>
                        <td width="80%">
                            <p align="justify"><?php if ($description != "") {
        echo $description ;
    }?></p>
                        </td>
                        <?php if($row_gen_notes['photo']!="" && $row_gen_notes['photo']!="../images/No_Image.png"){ ?>

                        <td width="10%">

                            <img src="<?php echo $ROOT_URI_IMG_MODALITY ?>/<?php echo $row_gen_notes['photo']; ?>" style="width:100px;" onclick="image_view(this,'<?php echo $row_gen_notes['photo_tag']; ?>');"/>
                            <?php $note_id = $row_gen_notes['id'];?>
                        </td>
                        <?php }else{ echo ""; } ?>
                      
                    </tr>
                </tbody>
            </table>
            <p><?php }
?></p>


        </div>
    </div>
 
</div>