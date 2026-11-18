<!-- php -->
<?php
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);
$query_select_medical_users = $con->prepare("SELECT MCI.id ID,MCI.mod_id MOD_ID,MCI.`legals_status` LEGAL_STATUS, MCI.reference REFERENCE,MNOTES.ID NOTE_ID,MNOTES.heading NOTE_HEAD,MNOTES.notes NOTES,MNOTES.link LINK, MNOTES.link_word LINK_WORD,MNOTES.photo PHOTO,MNOTES.photo_tag PHOTO_TAG
FROM modal___legal_status MCI
INNER JOIN modal___notes MNOTES
WHERE MCI.id=MNOTES.ref_id AND MNOTES.ref_tableName='modal___legal_status' AND MNOTES.context='LEGAL STATUS' AND MCI.mod_id=?
ORDER BY MCI.id");
$query_select_medical_users->bind_param("i", $modality_id);
$query_select_medical_users->execute();
$result_query_select_medical_users = $query_select_medical_users->get_result();
?>

<!-- php section end -->


<div class="card" style="margin-top:-10px">
    <div class="row" style="padding-left:15px; padding-right:15px" id="legalsStatus">
        <div class="card-content col-md-12">
            <h3 class="title"><b>
                    <font color="green"> Legal Status</font>
                </b></h3>

            <table class="table table-bordered">
                <thead class="text-success" bgcolor="#e0ffe0">
                    <td width="5%" align="center"><b>SLNO</b></td>
                    <th><b>Legal Status</b></th>

                    <th><b>Reference</b></th>



                    <th><b>Notes</b></th>
                    <th width="10%"><b>Actions</b></th>

                </thead>
                <tbody>


                    <?php 
                ;
                $n=1;
                while($legal_status_modality= $result_query_select_medical_users->fetch_assoc()) {  
                    
                 ?>
                    <tr>
                        <td><?php echo $n++ ?></td>

                        <td><b><?php echo $legal_status_modality['LEGAL_STATUS']; ?></b></td>





                        
                        <td><?php echo $legal_status_modality['REFERENCE']; ?></td>
                        <td><a
                                onclick="open_notes_modal(<?php echo $legal_status_modality['NOTE_ID']; ?>,'modal___notes');"><i
                                    class="fa fa-sticky-note-o" aria-hidden="true"
                                    style='color:blue; cursor: pointer; font-size:15px;'></i>
                            </a>
                        </td>
                        <td>
                            <a
                                onclick="edit_note_modalwithout_form(<?php echo $legal_status_modality['ID']; ?>,'modalEdit_Legal_status','Legal_status');">
                                <i class='fa fa-edit' style='color:black; cursor: pointer; font-size:12px;'></i>

                            </a>
                            <a onclick="return confirm('Are you sure?')"
                                href="../back_end/backend_legal_status.php?del_id=<?php echo $legal_status_modality['ID']; ?>">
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

                    <button type="submit" data-toggle="modal" data-toggle="modal" data-target="#modalAdd_legal_status"
                        class=" btn btn-success pull-right"><i class="material-icons ">add</i> Add
                        Breastfeeding</button>
                </a>
            </div>
        </div>
    </div>


</div>