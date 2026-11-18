<!-- php section -->
<?php
 

$query_select_for___dosage_form = $con->prepare("SELECT * FROM for___dosage_form   INNER JOIN for___notes ON for___dosage_form.id= for___notes.ref_id AND for___notes.ref_tableName=?  AND for___notes.context=? AND for___dosage_form.for_id=? order by for___dosage_form.id");
$query_select_for___dosage_form->bind_param("ssi",$for___dosage_form,$SOURCES, $formula_id);

$for___dosage_form="for___dosage_form";
$SOURCES="DOSAGE FORMS";
$query_select_for___dosage_form->execute();
$result_sources = $query_select_for___dosage_form->get_result();
?>

<!-- php section end -->



<div class="card" style="margin-top:-10px">
    <div class="row" style="padding-left:15px; padding-right:15px" id="dosage_single">
        <div class="card-content col-md-12">
            <h3 class="title"><b>
                    <font color="green">Dosage Forms</font>
                </b></h3>





            <table class="table table-bordered">
                <thead class="text-success" bgcolor="#e0ffe0">
                    <td width="5%" align="center"><b>SLNO</b></td>
                    <th><b>Name/Brand Name</b></th>
                    <th><b>Company</b></th>
                    <th><b>Dosage Form Under</b></th>
                    <th><b>Dosage Form SOM</b></th>
                    <th><b> ROA</b></th>
                    <th><b> DOSAGE</b></th>
                    <th width="5%" align="center"><b>Notes</b></th>
                    <th width="5%" align="center"><b>Actions</b></th>
                </thead>
                <tbody>

                    <?php 
           
                $n=1;
                while($row_dosage= $result_sources->fetch_assoc()) {  
                    
                ?>
                    <tr>
                        <td><?php echo $n++ ?></td>
                        <td><b><?php echo $row_dosage['name'];     ?> </b></td>
                        <td><?php echo $row_dosage['company']; ?></td>
                        <td><?php echo $row_dosage['dosage_form_under']; ?></td>
                        <td><?php echo $row_dosage['doasge_form_name']; ?></td>
                        <td><?php echo $row_dosage['roa']; ?></td>
                        <td><?php echo $row_dosage['dosage']; ?></td>


                        <td><a onclick="open_notes_modal(<?php echo $row_dosage['id']; ?>,'for___notes');"><i
                                    class="fa fa-sticky-note-o" aria-hidden="true"
                                    style='color:blue; cursor: pointer; font-size:15px;'></i>
                            </a>
                        </td>
                        <td>
                            <a
                                onclick="edit_note_modalwithout_form(<?php echo $row_dosage['ref_id']; ?>,'modalEdit_dosage','Dosage_Forms');">
                                <i class='fa fa-edit' style='color:black; cursor: pointer; font-size:12px;'></i>

                            </a>
                            <a onclick="return confirm('Are you sure?')"
                                href="../back_end/backend_dosage_form.php?del_id=<?php echo $row_dosage['ref_id']; ?>">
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
                        Dosage Forms</button>
                </a>
            </div>
        </div>
    </div>
</div>