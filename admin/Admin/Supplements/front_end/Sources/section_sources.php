<!-- php section -->
<?php
 

$query_select_suppliments___sources = $con->prepare("SELECT * FROM suppliments___sources   INNER JOIN suppliments___note ON suppliments___sources.id= suppliments___note.ref_id AND suppliments___note.ref_tableName=?  AND suppliments___note.context=? AND suppliments___sources.suppl_id=? order by suppliments___sources.id");
$query_select_suppliments___sources->bind_param("ssi",$suppliments___sources,$SOURCES, $suppliments_id);

$suppliments___sources="suppliments___sources";
$SOURCES="SOURCES";
$query_select_suppliments___sources->execute();
$result_sources = $query_select_suppliments___sources->get_result();
?>

<!-- php section end -->



<div class="card" style="margin-top:-10px">
    <div class="row" style="padding-left:15px; padding-right:15px" id="sources">
        <div class="card-content col-md-12">
            <h3 class="title"><b>
                    <font color="green">Sources</font>
                </b></h3>





            <table class="table table-bordered">
                <thead class="text-success" bgcolor="#e0ffe0">
                    <td width="5%" align="center"><b>SLNO</b></td>
                    <th><b>Name</b></th>
                    <th><b>Strength / Serving size</b></th>
                    <th><b>Quantity</b></th>
                   

                    <th width="5%" align="center"><b>Notes</b></th>
                    <th width="5%" align="center"><b>Actions</b></th>
                </thead>
                <tbody>
                  
                    <?php 
                $ref_data=0;
                $n=1;
                while($row_sources= $result_sources->fetch_assoc()) {  
                    
                ?>
                    <tr>
                        <td><?php echo $n++ ?></td>
                        <td><b><?php echo $row_sources['name'];     ?> </b></td>
                        <td><?php echo $row_sources['strength']; ?></td>
                        <td><?php echo $row_sources['quantity']; ?></td>
                     


                        <td><a onclick="open_notes_modal(<?php echo $row_sources['id']; ?>,'suppliments___note');"><i
                                    class="fa fa-sticky-note-o" aria-hidden="true"
                                    style='color:blue; cursor: pointer; font-size:15px;'></i>
                            </a>
                        </td>
                        <td>
                            <a
                                onclick="edit_note_modalwithout_form(<?php echo $row_sources['ref_id']; ?>,'modalEdit_sources','Sources');">
                                <i class='fa fa-edit' style='color:black; cursor: pointer; font-size:12px;'></i>

                            </a>
                            <a onclick="return confirm('Are you sure?')"
                                href="../back_end/backend_sources.php?del_id=<?php echo $row_sources['ref_id']; ?>">
                                <i class='fa fa-trash' style='color:red; cursor: pointer; font-size:14px;'></i>

                            </a></td>
                    </tr>

                    <?php } ?>
            </table>
        </div>
        <div class="row" style="padding-left:15px; padding-right:65px; float: right; ">
            <div class="card-content col-md-12">

                <a>

                    <button type="submit" data-toggle="modal" data-toggle="modal" data-target="#modalAdd_sources"
                        class=" btn btn-success pull-right"><i class="material-icons ">add</i> Add
                        Source</button>
                </a>
            </div>
        </div>
    </div>
</div>