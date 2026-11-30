<?php 
 

include '../../../header.php'; 
?>
<script src="../../../js/jquery-latest.js" type="text/javascript"></script>
<link href="../../../css/bootstrap.min.css" rel="stylesheet">
<link href="../../../css/dataTables.bootstrap.min.css" rel="stylesheet">

<style>
thead input {
    width: 100%;
}
</style>

<body background="../../../assets/img/back.jpg">
    <nav class="navbar navbar-transparent navbar-fixed-top navbar-color-on-scroll">

    </nav>

    <div class="wrapper">
    <div class="main-panel" style=" width: calc(100% - 10px); padding-right:10px;">
            <div class=" ">
                <div class=" ">

                    <!--		Slecting Data from  tbale user_profile_data 				-->

                    <?php



$modality= $con->prepare(" SELECT single_drug_id AS _id,diseases,disease_condition,'0' AS TempField,(
    SELECT drug_Name
    FROM drug___single_drug
    WHERE id=drug___medical_uses.single_drug_id) AS MAIN
    FROM `drug___medical_uses` WHERE single_drug_id IN (SELECT id FROM drug___single_drug WHERE demo_hidden = 0) UNION
    SELECT for_id,diseases,disease_condition,'1' AS TempField,(
    SELECT name
    FROM for___general
    WHERE id=for___medical_uses.for_id) AS MAIN
    FROM `for___medical_uses` UNION
    SELECT suppl_id,diseases,disease_condition,'2' AS TempField,(
    SELECT name
    FROM suppliments___general
    WHERE id=suppliments___medical_uses.suppl_id) AS MAIN
    FROM `suppliments___medical_uses` UNION
    SELECT mod_id,diseases,disease_condition,'3' AS TempField,(
    SELECT name
    FROM modal___general
    WHERE id=modal___indications.mod_id) AS MAIN
    FROM `modal___indications`");
// $query_drug___medical_uses->bind_param("i", $singleDrug_id);
$modality->execute();
$result = $modality->get_result();

  
?>


                    <div class="row" id="general">
                        <div class="col-md-12">
                            <div class="card">


                                <div class="row" style="padding:15px;  ">

                                    <div class="col-md-12">
                                        <!--		Slecting Data from  tbale user_profile_data 				-->


                                        <table id="example" class="display table table-striped table-bordered"
                                            style="width:100%;  ">
                                            <h4><b>DISEASE TREATMENT SEARCH</b></h4>
                                            <p class="text-right  " style="margin-top:-40px;">
                                                <a href="./">
                                                    <button type="submit" class="  btn btn-success pull-right"><i
                                                            class="material-icons ">close</i> Close
                                                    </button></a></p>
                                            <p class="text-right  " style="margin-right:140px; margin-top:10px;">
                                                <a href=""> <button type="submit" class="  btn btn-success  "> Clear
                                                    </button></a></p>
                                            <thead>

                                                <hr>
                                                <tr>
                                                    <th><b>Diseases / Therapeutic Actions</b></th>
                                                    <th><b>Diseases  Condition</b></th>
                                                    <th><b>Single Drug</b></th>
                                                    <th><b>Formulation</b></th>
                                                    <th><b>Suppliment</b></th>
                                                    <th><b>Modality</b></th>


                                                </tr>
                                            </thead>
                                            <tbody>
                                                <?php
                                               while($row_ = $result->fetch_assoc()) {  


                                                    if($row_['TempField']==0){
                                                        $single_dru=$row_['MAIN'];
                                                        $formula='';
                                                        $suppliment='';
                                                        $modality='';
                                                    }else if($row_['TempField']==1){
                                                        $single_dru='';
                                                        $formula=$row_['MAIN'];
                                                        $suppliment='';
                                                        $modality='';
                                                    }else if($row_['TempField']==2){
                                                        $single_dru='';
                                                        $formula='';
                                                        $suppliment=$row_['MAIN'];
                                                        $modality='';
                                                    }else{
                                                        $single_dru='';
                                                        $formula='';
                                                        $suppliment='';
                                                        $modality=$row_['MAIN'];
                                                    }


                                                   ?>
                                                <tr>
                                                <td><?php echo $row_['diseases']; ?></td>
                                                <td><?php echo $row_['disease_condition']; ?></td>
                                                
                                                    <td><a
                                                            href="../../drugs/front_end/drugs.php?id=<?php echo $row_['_id']; ?>"><?php echo  $single_dru; ?></a>
                                                    </td>
                                                    <td><a
                                                            href="../../Formulas/front_end/formulas.php?id=<?php echo $row_['_id']; ?>"><?php echo $formula; ?></a>
                                                    </td>
                                                    <td><a
                                                            href="../../Supplements/front_end/suppliments.php?id=<?php echo $row_['_id']; ?>"><?php echo $suppliment; ?></a>
                                                    </td>
                                                    <td><a
                                                            href="../../Modalities/front_end/modalities.php?id=<?php echo $row_['_id']; ?>"><?php echo $modality; ?></a>
                                                    </td>
                                                </tr>
                                                <?php } ?>

                                            </tbody>

                                        </table>


                                    </div>
                                </div>




                            </div>






                        </div>
                    </div>
                </div>
            </div>

        </div>
    </div>




    <!--link for datatable-->
    <script src="../../../vendor/datatables/jquery.dataTables.min.js"></script>
    <script src="../../../vendor/datatables/dataTables.bootstrap4.min.js"></script>
    <!--link for datatable end-->
    <script>
    $(document).ready(function() {
        // Setup - add a text input to each footer cell
        $('#example thead tr').clone(true).appendTo('#example thead');
        $('#example thead tr:eq(1) th').each(function(i) {
            var title = $(this).text();
            $(this).html('<input type="text" />');

            $('input', this).on('keyup change', function() {
                if (table.column(i).search() !== this.value) {
                    table
                        .column(i)
                        .search(this.value)
                        .draw();
                }
            });
        });

        var table = $('#example').DataTable({
            "scrollY": "300px",
            "with": "100%",
            orderCellsTop: true,
            fixedHeader: true
        });
    });
    </script>
</body>
<?php include '../../../footer.php'; ?>