<!-- php -->
<?php
$query_select_medical_users = $con->prepare("SELECT MCI.id ID,MCI.mod_id MOD_ID,MCI.`type` TYPE, MCI.contra_indication CONTRA_IND,MCI.desease_condition DESES_COND,MCI.reference REF ,MNOTES.ID NOTE_ID,MNOTES.heading NOTE_HEAD,MNOTES.notes NOTES,MNOTES.link LINK, MNOTES.link_word LINK_WORD,MNOTES.photo PHOTO,MNOTES.photo_tag PHOTO_TAG 
FROM modal___contra_indication MCI
INNER JOIN modal___notes MNOTES WHERE MCI.id=MNOTES.ref_id AND MNOTES.ref_tableName='modal___contra_indication' AND MNOTES.context='CONTRA INDICATIONS' AND MCI.mod_id=? order by MCI.TYPE");
$query_select_medical_users->bind_param("i", $modality_id);
$query_select_medical_users->execute();
$result_query_select_medical_users = $query_select_medical_users->get_result();
?>

<!-- php section end -->


<div class="card" style="margin-top:-10px">
    <div class="row" style="padding-left:15px; padding-right:15px" id="contra">
        <div class="card-content col-md-12">
            <h3 class="title"><b>
                    <font color="green">Contra indicated  Diseases </font>
                </b></h3>

            <table class="table table-bordered">
                <thead class="text-success" bgcolor="#e0ffe0">
                    <td width="5%" align="center"><b>SLNO</b></td>
                    <th><b>Contra Indicated Disease</b></th>
                    <th><b>CONDITION</b></th>
                    <th><b>REFERENCE</b></th>


               
                    <th><b>Notes</b></th>
                    <th><b>Actions</b></th>

                </thead>
                <tbody>

                    <tr bgcolor="#e0ffe0">
                        <td colspan=12><b>
                                <font color="green">Classical contra  Indications</font>
                            </b></td>
                    </tr>
                    <?php 
                $ref_data=0;
                $n=1;
                while($row_medical_users= $result_query_select_medical_users->fetch_assoc()) {  
                    
                    if($row_medical_users['TYPE']!=$ref_data){
                         $ref_data=$row_medical_users['TYPE'];
                        $n=1;
                    ?>
                    <tr bgcolor="#e0ffe0">
                        <td colspan=12><b>
                                <font color="green">Other contra  Indications</font>
                            </b></td>
                    </tr>

                    <?php }  ?>
                    <tr>
                        <td><?php echo $n++ ?></td>
                     
                        <td><b><?php echo $row_medical_users['CONTRA_IND']; ?></b></td>
                     




                        <td><?php echo $row_medical_users['DESES_COND']; ?></td>
                        <td><?php echo $row_medical_users['REF']; ?></td>
                        <td><a
                                onclick="open_notes_modal(<?php echo $row_medical_users['NOTE_ID']; ?>,'modal___notes');"><i
                                    class="fa fa-sticky-note-o" aria-hidden="true"
                                    style='color:blue; cursor: pointer; font-size:15px;'></i>
                            </a>
                        </td>
                        <td>
                            <a
                                onclick="edit_note_modalwithout_form(<?php echo $row_medical_users['ID']; ?>,'modalEdit_contra_indication','Contra_Indications');">
                                <i class='fa fa-edit' style='color:black; cursor: pointer; font-size:12px;'></i>

                            </a>
                            <a onclick="return confirm('Are you sure?')"
                                href="../back_end/backend_contra_indications.php?del_id=<?php echo $row_medical_users['ID']; ?>">
                                <i class='fa fa-trash' style='color:red; cursor: pointer; font-size:14px;'></i>

                            </a></td>

                    </tr>
                    <?php } ?>
                </tbody>
            </table>
        </div>
        <div class="row" style="padding-left:15px; padding-right:65px; float: right; ">
            <div class="card-content col-md-12">

                <a>

                    <button type="submit" data-toggle="modal" data-toggle="modal" data-target="#modalAdd_contra_indication"
                        class=" btn btn-success pull-right"><i class="material-icons ">add</i> Add
                        Contra Indications</button>
                </a>
            </div>
        </div>
    </div>
 
 
</div>