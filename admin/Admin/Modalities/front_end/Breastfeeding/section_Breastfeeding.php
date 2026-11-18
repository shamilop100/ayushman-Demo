<!-- php -->
<?php
$query_select_medical_users = $con->prepare("SELECT MCI.id ID,MCI.mod_id MOD_ID,MCI.`breastfeeding_category` PREG_CAT, MCI.roa ROA,MCI.reference REF,MNOTES.ID NOTE_ID,MNOTES.heading NOTE_HEAD,MNOTES.notes NOTES,MNOTES.link LINK, MNOTES.link_word LINK_WORD,MNOTES.photo PHOTO,MNOTES.photo_tag PHOTO_TAG
FROM modal___breastfeeding MCI
INNER JOIN modal___notes MNOTES
WHERE MCI.id=MNOTES.ref_id AND MNOTES.ref_tableName='modal___breastfeeding' AND MNOTES.context='BREASTFEEDING' AND MCI.mod_id=?
ORDER BY MCI.id");
$query_select_medical_users->bind_param("i", $modality_id);
$query_select_medical_users->execute();
$result_query_select_medical_users = $query_select_medical_users->get_result();
?>

<!-- php section end -->


<div class="card" style="margin-top:-10px">
    <div class="row" style="padding-left:15px; padding-right:15px" id="breadfeed">
        <div class="card-content col-md-12">
            <h3 class="title"><b>
                    <font color="green"> Breastfeeding</font>
                </b></h3>

            <table class="table table-bordered">
                <thead class="text-success" bgcolor="#e0ffe0">
                    <td width="5%" align="center"><b>SLNO</b></td>
                    <th><b>Breastfeeding Category</b></th>
                    <th><b>ROA</b></th>
                    <th><b>Reference</b></th>


               
                    <th><b>Notes</b></th>
                    <th><b>Actions</b></th>

                </thead>
                <tbody>

                    
                    <?php 
                ;
                $n=1;
                while($row_medical_users= $result_query_select_medical_users->fetch_assoc()) {  
                    
                 ?>
                    <tr>
                        <td><?php echo $n++ ?></td>
                     
                        <td><b><?php echo $row_medical_users['PREG_CAT']; ?></b></td>
                     




                        <td><?php echo $row_medical_users['ROA']; ?></td>
                        <td><?php echo $row_medical_users['REF']; ?></td>
                        <td><a
                                onclick="open_notes_modal(<?php echo $row_medical_users['NOTE_ID']; ?>,'modal___notes');"><i
                                    class="fa fa-sticky-note-o" aria-hidden="true"
                                    style='color:blue; cursor: pointer; font-size:15px;'></i>
                            </a>
                        </td>
                        <td>
                            <a
                                onclick="edit_note_modalwithout_form(<?php echo $row_medical_users['ID']; ?>,'modalEdit_Breastfeeding','Breastfeeding');">
                                <i class='fa fa-edit' style='color:black; cursor: pointer; font-size:12px;'></i>

                            </a>
                            <a onclick="return confirm('Are you sure?')"
                                href="../back_end/backend_breastfeeding.php?del_id=<?php echo $row_medical_users['ID']; ?>">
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

                    <button type="submit" data-toggle="modal" data-toggle="modal" data-target="#modalAdd_Breastfeeding"
                        class=" btn btn-success pull-right"><i class="material-icons ">add</i> Add
                        Breastfeeding</button>
                </a>
            </div>
        </div>
    </div>
 
 
</div>