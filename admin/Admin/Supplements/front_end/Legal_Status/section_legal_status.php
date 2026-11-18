<!-- php section -->
<?php
 

$query_select_LEGAL_STATUS = $con->prepare(" SELECT *,(SELECT `name` FROM `suppliments___general` WHERE id=suppliments___legal_status.suppl_id) NAME_DRUG FROM `suppliments___legal_status`  INNER JOIN suppliments___note on suppliments___note.ref_id=suppliments___legal_status.id  WHERE suppliments___legal_status.suppl_id=? AND suppliments___note.ref_tableName=? AND suppliments___note.context=? order by suppliments___legal_status.id");
$query_select_LEGAL_STATUS->bind_param("iss", $suppliments_id,$ref_table___legal,$context_legal);
$ref_table___legal="suppliments___legal_status";
$context_legal="LEGAL STATUS";
$query_select_LEGAL_STATUS->execute();
$result_LEGAL_STATUS = $query_select_LEGAL_STATUS->get_result();
?>

<!-- php section end -->



<div class="card" style="margin-top:-10px">
    <div class="row" style="padding-left:15px; padding-right:15px" id="schedule">
        <div class="card-content col-md-12">
            <h3 class="title"><b>
                    <font color="green">Legal Status</font>
                </b></h3>





            <table class="table table-bordered">
                <thead class="text-success" bgcolor="#e0ffe0">
                    <td width="10%" align="center"><b>SLNO</b></td>
                    <th><b>Legal Status</b></th>
                    <th><b>Reference</b></th>
                    <th><b>Supplements Name</b></th>
                
                 

                    <th width="5%" align="center"><b>Notes</b></th>
                    <th width="5%" align="center"><b>Actions</b></th>
                </thead>
                <tbody>
                  
                    <?php 
                $ref_data=0;
                $n=1;
                while($row_LEGAL_STATUS= $result_LEGAL_STATUS->fetch_assoc()) {  
                    
                ?>
                    <tr>
                        <td><?php echo $n++ ?></td>
                        <td><b><?php echo $row_LEGAL_STATUS['legal_status'];     ?></b> </td>
                        <td><?php echo $row_LEGAL_STATUS['refrence']; ?></td>
                        <td><?php echo $row_LEGAL_STATUS['NAME_DRUG']; ?></td>
                       
                   
                        <td><a onclick="open_notes_modal(<?php echo $row_LEGAL_STATUS['id']; ?>,'suppliments___note');"><i
                                    class="fa fa-sticky-note-o" aria-hidden="true"
                                    style='color:blue; cursor: pointer; font-size:15px;'></i>
                            </a>
                        </td>
                        <td>
                            <a
                                onclick="edit_note_modalwithout_form(<?php echo $row_LEGAL_STATUS['ref_id']; ?>,'modalEdit_legal_status','Legal_Status');">
                                <i class='fa fa-edit' style='color:black; cursor: pointer; font-size:12px;'></i>

                            </a>
                            <a onclick="return confirm('Are you sure?')"
                                href="../back_end/backend_legal_status.php?del_id=<?php echo $row_LEGAL_STATUS['ref_id']; ?>">
                                <i class='fa fa-trash' style='color:red; cursor: pointer; font-size:14px;'></i>

                            </a></td>
                    </tr>

                    <?php } ?>
            </table>
        </div>
        <div class="row" style="padding-left:15px; padding-right:65px; float: right; ">
            <div class="card-content col-md-12">

                <a>

                    <button type="submit" data-toggle="modal" data-toggle="modal" data-target="#modalAdd_legal_status"
                        class=" btn btn-success pull-right"><i class="material-icons ">add</i> Add
                        Legal Status</button>
                </a>
            </div>
        </div>
    </div>
</div>