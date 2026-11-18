<!-- php section -->
<?php
 

$query_select_suppliments___dosage_forms_single = $con->prepare("SELECT formula_name,id FROM suppliments___dosage_forms_ where suppl_id=?");
$query_select_suppliments___dosage_forms_single->bind_param("i", $suppliments_id);

 
$query_select_suppliments___dosage_forms_single->execute();
$result_dosage_form= $query_select_suppliments___dosage_forms_single->get_result();
?>

<!-- php section end -->



<div class="card" style="margin-top:-10px">
    <div class="row" style="padding-left:15px; padding-right:15px" id="dosage_formula">
        <div class="card-content col-md-12">
            <h3 class="title"><b>
                    <font color="green">Dosage Form Formulations</font>
                </b></h3>





            <table class="table table-bordered">
                <thead class="text-success" bgcolor="#e0ffe0">
                    <td width="5%" align="center"><b>SLNO</b></td>
                    <th><b>Formula Name</b></th>
                   
                 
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
                        <td><b><?php echo $row_dosage_form['formula_name'];     ?> </b></td>
                  
                      
                     

 
                        <td>
         
                            <a onclick="return confirm('Are you sure?')"
                                href="../back_end/backend_dosage_form_formula.php?del_id=<?php echo $row_dosage_form['id']; ?>">
                                <i class='fa fa-trash' style='color:red; cursor: pointer; font-size:14px;'></i>

                            </a></td>
                    </tr>

                    <?php } ?>
            </table>
        </div>
        <div class="row" style="padding-left:15px; padding-right:65px; float: right; ">
            <div class="card-content col-md-12">

                <a>

                    <button type="submit" data-toggle="modal" data-toggle="modal" data-target="#modalAdd_dosage_formulations"
                        class=" btn btn-success pull-right"><i class="material-icons ">add</i> Add
                        dosage Formulation</button>
                </a>
            </div>
        </div>
    </div>
</div>