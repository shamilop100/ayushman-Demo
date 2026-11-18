<!-- php section -->
<?php

$query_select_for___lab_values= $con->prepare(" SELECT *,(SELECT `name` FROM `for___general` WHERE id=for___lab_values.for_id) NAME_DRUG FROM `for___lab_values`  INNER JOIN for___notes on for___notes.ref_id=for___lab_values.id  WHERE for___lab_values.for_id=? AND for___notes.ref_tableName=? AND for___notes.context=? order by for___lab_values.index_sort,for___lab_values.type");
$ref_table___labVall="for___lab_values";
$query_select_for___lab_values->bind_param("iss", $formula_id,$ref_table___labVall,$context_labVall);
$ref_table___labVall="for___lab_values";
$context_labVall="LAB VALUES";
$query_select_for___lab_values->execute();
$result_lab_values = $query_select_for___lab_values->get_result();
?>

<!-- php section end -->



<div class="card" style="margin-top:-10px">
    <div class="row" style="padding-left:15px; padding-right:15px" id="heavy">
        <div class="card-content col-md-12">
            <h3 class="title"><b>
                    <font color="green">Lab Values</font>
                </b></h3>
           
            <table class="table table-bordered">
                <thead class="text-success" bgcolor="#e0ffe0">
                    <td width="10%" align="center"><b>SLNO</b></td>
                    <th><b>Common Name</b></th>
                  
                    <th><b>Test For</b></th>
                    <th><b>Test Name</b></th>
                    <th><b>Reference Value</b></th>
                    
                    <th width="5%" align="center"><b>Notes</b></th>
                    <th width="5%" align="center"><b>Actions</b></th>
                </thead>
                <tbody>
                 
                    <?php 
                echo $ref_data="";
                $ref_data_check="";
                $n=1;
                while($row_lab_values= $result_lab_values->fetch_assoc()) {  
                    
                  $ref_data=$row_lab_values['type'];
                        if($ref_data_check!=$ref_data){
                            $ref_data_check=$row_lab_values['type'];
                            $n=1;
                       
                    ?>


                    <tr bgcolor="#e0ffe0">
                        <td colspan=8><b>
                                <font color="green"><?php echo $ref_data; ?></font>
                            </b></td>
                    </tr>

                  
                    <?php }?>
                    <tr>
                        <td><?php echo $n++ ?></td>
                        <td><?php echo $row_lab_values['NAME_DRUG']; ?></td>
                       
                        <td><b><?php echo $row_lab_values['test_for']; ?></b></td>
                        <td><b><?php echo $row_lab_values['test_name']; ?></b></td>
                        <td><?php echo $row_lab_values['refrence_value']; ?></td>
                         
                        <td><a onclick="open_notes_modal(<?php echo $row_lab_values['id']; ?>,'for___notes');"><i
                                    class="fa fa-sticky-note-o" aria-hidden="true"
                                    style='color:blue; cursor: pointer; font-size:15px;'></i>
                            </a>
                        </td>
                        <td>
                            <a
                                onclick="edit_note_modalwithout_form(<?php echo $row_lab_values['ref_id']; ?>,'modalEdit_lab_values','Lab_Values');">
                                <i class='fa fa-edit' style='color:black; cursor: pointer; font-size:12px;'></i>

                            </a>
                            <a onclick="return confirm('Are you sure?')"
                                href="../back_end/backend_lab_values.php?del_id=<?php echo $row_lab_values['ref_id']; ?>">
                                <i class='fa fa-trash' style='color:red; cursor: pointer; font-size:14px;'></i>

                            </a></td>
                    </tr>

                    <?php } ?>
            </table>
        </div>
        <div class="row" style="padding-left:15px; padding-right:65px; float: right; ">
            <div class="card-content col-md-12">

                <a>

                    <button type="submit" data-toggle="modal" data-toggle="modal"
                        data-target="#modalAdd_lab_values" class=" btn btn-success pull-right"><i
                            class="material-icons ">add</i> Add
                            Lab Values</button>
                </a>
            </div>
        </div>
    </div>
</div>