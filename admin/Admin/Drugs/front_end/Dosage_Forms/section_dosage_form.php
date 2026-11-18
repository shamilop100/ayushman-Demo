<!-- php section -->
<?php
 

$query_select_food_form_used = $con->prepare(" SELECT *,(SELECT `drug_Name` FROM `drug___single_drug` WHERE id=drug___dosage_form.single_drug_id) NAME_DRUG FROM `drug___dosage_form`  INNER JOIN notes on notes.ref_id=drug___dosage_form.id  WHERE drug___dosage_form.single_drug_id=? AND notes.ref_tableName='drug___dosage_form' AND notes.context='DOSAGE FORM' order by drug___dosage_form.id");
$query_select_food_form_used->bind_param("i", $singleDrug_id);
$query_select_food_form_used->execute();
$result_food_form_used = $query_select_food_form_used->get_result();
?>

<!-- php section end -->



<div class="card" style="margin-top:-10px">
    <div class="row" style="padding-left:15px; padding-right:15px" id="dosage">
        <div class="card-content col-md-12">
            <h3 class="title"><b>
                    <font color="green">Dosage Forms</font>
                </b></h3>





            <table class="table table-bordered">
                <thead class="text-success" bgcolor="#e0ffe0">
                    <td width="5%" align="center"><b>SLNO</b></td>
                    <th><b>Common Name</b></th>
                    <th><b>Part Used</b></th>
                    <th><b>Brand Name</b></th>
                    <th><b>Content Specification</b></th>
                    <th><b>Company</b></th>
                    <th><b>Dosage Form</b></th>
                    <th><b>Form Used Inside</b></th>
                    <th><b>ROA</b></th>
                    <th><b>Dosage</b></th>
                    <th><b>Uses</b></th>

                    <th width="5%" align="center"><b>Notes</b></th>
                    <th width="5%" align="center"><b>Actions</b></th>
                </thead>
                <tbody>
                  
                    <?php 
                $ref_data=0;
                $n=1;
                while($row_food_form_used= $result_food_form_used->fetch_assoc()) {  
                    
                ?>
                    <tr>
                        <td><?php echo $n++ ?></td>
                        <td><?php echo $row_food_form_used['NAME_DRUG'];     ?> </td>
                        <td><?php echo $row_food_form_used['part_used']; ?></td>
                        <td><?php echo $row_food_form_used['brand_name']; ?></td>
                        <td><?php echo $row_food_form_used['content_specification']; ?></td>
                        <td><?php echo $row_food_form_used['company']; ?></td>
                        <td><b><?php echo $row_food_form_used['dosage_form'];     ?></b> </td>
                        <td><?php echo $row_food_form_used['form_used_inside']; ?></td>
                        <td><?php echo $row_food_form_used['roa']; ?></td>
                        <td><?php echo $row_food_form_used['dosage']; ?></td>
                        <td><?php echo $row_food_form_used['uses']; ?></td>


                        <td><a onclick="open_notes_modal(<?php echo $row_food_form_used['id']; ?>,'notes');"><i
                                    class="fa fa-sticky-note-o" aria-hidden="true"
                                    style='color:blue; cursor: pointer; font-size:15px;'></i>
                            </a>
                        </td>
                        <td>
                            <a
                                onclick="edit_note_modalwithout_form(<?php echo $row_food_form_used['ref_id']; ?>,'modalEdit_dosage_form','Dosage_Forms');">
                                <i class='fa fa-edit' style='color:black; cursor: pointer; font-size:12px;'></i>

                            </a>
                            <a onclick="return confirm('Are you sure?')"
                                href="../back_end/backend_dosage_form.php?del_id=<?php echo $row_food_form_used['ref_id']; ?>">
                                <i class='fa fa-trash' style='color:red; cursor: pointer; font-size:14px;'></i>

                            </a></td>
                    </tr>

                    <?php } ?>
            </table>
        </div>
        <div class="row" style="padding-left:15px; padding-right:65px; float: right; ">
            <div class="card-content col-md-12">

                <a>

                    <button type="submit" data-toggle="modal" data-toggle="modal" data-target="#modalAdd_dosage_forms"
                        class=" btn btn-success pull-right"><i class="material-icons ">add</i> Add
                        Dosage Forms</button>
                </a>
            </div>
        </div>
    </div>
</div>