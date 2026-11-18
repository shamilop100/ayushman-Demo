<!-- php section -->
<?php
 

$query_select_suppliments___dosage_forms_single = $con->prepare("SELECT * FROM suppliments___dosage_forms_single   INNER JOIN suppliments___note ON suppliments___dosage_forms_single.id= suppliments___note.ref_id AND suppliments___note.ref_tableName=?  AND suppliments___note.context=? AND suppliments___dosage_forms_single.suppl_id=? order by suppliments___dosage_forms_single.id");
$query_select_suppliments___dosage_forms_single->bind_param("ssi",$suppliments___dosage_forms_single,$SOURCES, $suppliments_id);

$suppliments___dosage_forms_single="suppliments___dosage_forms_single";
$SOURCES="DOSAGE FORM SINGLE";
$query_select_suppliments___dosage_forms_single->execute();
$result_dosage_form= $query_select_suppliments___dosage_forms_single->get_result();
?>

<!-- php section end -->



<div class="card" style="margin-top:-10px">
    <div class="row" style="padding-left:15px; padding-right:15px" id="dosage_single">
        <div class="card-content col-md-12">
            <h3 class="title"><b>
                    <font color="green">Dosage Forms Single</font>
                </b></h3>





            <table class="table table-bordered">
                <thead class="text-success" bgcolor="#e0ffe0">
                    <td width="5%" align="center"><b>SLNO</b></td>
                    <th><b>Brand Name</b></th>
                    <th><b>Content Specifications</b></th>
                    <th><b>Company</b></th>
                    <th><b>Dosage Form</b></th>
                    <th><b>Form Used</b></th>
                    <th><b>ROA</b></th>
                    <th><b>Dosage</b></th>

                    <th width="5%" align="center"><b>Notes</b></th>
                    <th width="5%" align="center"><b>Actions</b></th>
                </thead>
                <tbody>
                  
                    <?php 
                $ref_data=0;
                $n=1;
                while($row_dosage_form= $result_dosage_form->fetch_assoc()) {  
                    
                ?>
                    <tr>
                        <td><?php echo $n++ ?></td>
                        <td><b><?php echo $row_dosage_form['brand_name'];     ?> </b></td>
                        <td><?php echo $row_dosage_form['content_specifications']; ?></td>
                        <td><?php echo $row_dosage_form['company']; ?></td>
                        <td><?php echo $row_dosage_form['dosage_form']; ?></td>
                        <td><?php echo $row_dosage_form['form_used']; ?></td>
                        <td><?php echo $row_dosage_form['roa']; ?></td>
                        <td><?php echo $row_dosage_form['dosage']; ?></td>
                      
                     


                        <td><a onclick="open_notes_modal(<?php echo $row_dosage_form['id']; ?>,'suppliments___note');"><i
                                    class="fa fa-sticky-note-o" aria-hidden="true"
                                    style='color:blue; cursor: pointer; font-size:15px;'></i>
                            </a>
                        </td>
                        <td>
                            <a
                                onclick="edit_note_modalwithout_form(<?php echo $row_dosage_form['ref_id']; ?>,'modalEdit_Dosage_Forms','Dosage_Forms');">
                                <i class='fa fa-edit' style='color:black; cursor: pointer; font-size:12px;'></i>

                            </a>
                            <a onclick="return confirm('Are you sure?')"
                                href="../back_end/backend_dosage_form.php?del_id=<?php echo $row_dosage_form['ref_id']; ?>">
                                <i class='fa fa-trash' style='color:red; cursor: pointer; font-size:14px;'></i>

                            </a></td>
                    </tr>

                    <?php } ?>
            </table>
        </div>
        <div class="row" style="padding-left:15px; padding-right:65px; float: right; ">
            <div class="card-content col-md-12">

                <a>

                    <button type="submit" data-toggle="modal" data-toggle="modal" data-target="#modalAdd_dosage_form"
                        class=" btn btn-success pull-right"><i class="material-icons ">add</i> Add
                        dosage Forms</button>
                </a>
            </div>
        </div>
    </div>
</div>