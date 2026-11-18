<!-- php section -->
<?php
 

$query_select_suppliments___dosage_forms_single = $con->prepare("SELECT formula_name,id,(
    SELECT id
    FROM for___general
    WHERE NAME=suppliments___dosage_forms_.formula_name) AS FOR_ID
    FROM suppliments___dosage_forms_
    WHERE suppl_id=?");
$query_select_suppliments___dosage_forms_single->bind_param("i", $suppliments_id);

 
$query_select_suppliments___dosage_forms_single->execute();
$result_dosage_form= $query_select_suppliments___dosage_forms_single->get_result();
?>

<!-- php section end -->



<div class="card" style="margin-top:-10px">
    <div class="row" style="padding-left:15px; padding-right:15px" id="dosage_formulation">
        <div class="card-content col-md-12">
            <h3 class="title"><b>
                    <font color="green">Dosage Form Formulations</font>
                </b></h3>





            <table class="table table-bordered data_table_">
                <thead class="text-success" bgcolor="#e0ffe0">
                    <td width="5%" align="center"><b>SLNO</b></td>
                    <th><b>Formula Name</b></th>



                </thead>
                <tbody>

                    <?php 
                $ref_data=0;
                $n=1;
                while($row_dosage_form= $result_dosage_form->fetch_assoc()) {  
                    
                ?>
                    <tr>
                        <td><?php echo $n++ ?></td>
                        <td><b><a href="../../Formulas/front_end/formulas.php?id=<?php echo $row_dosage_form['FOR_ID'];  ?> "><?php echo $row_dosage_form['formula_name'];     ?> </a></b></td>






                    </tr>

                    <?php } ?>
            </table>
        </div>

    </div>
</div>