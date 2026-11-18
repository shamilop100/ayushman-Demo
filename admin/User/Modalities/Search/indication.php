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



$modality= $con->prepare(" SELECT *, (
    SELECT GROUP_CONCAT(system_of_medicine) AS SOM
    FROM modal___system_of_medicine
    WHERE mod_id=DMU_MODA_ID
    GROUP BY mod_id) AS SOM,(
    SELECT NAME
    FROM `modal___general`
    WHERE modal___general.id=DMU_MODA_ID) MOD_NAME,(
    SELECT roa
    FROM `modal___general`
    WHERE modal___general.id=DMU_MODA_ID) ROA
    FROM(
    SELECT DMU.mod_id DMU_MODA_ID,DMU.id DMU_ID,DMU.medical_use_Type DMU_USE_TYPE,DMU.`type` DMU_TYPE,DMU.diseases DMU_DISEASE,DMU.disease_condition DMU_CONDITION,
    DMU.referene DMU_REFRENCE
    FROM modal___indications DMU
   ) AS MEDICAL_USES
    LEFT OUTER
    JOIN
    (
    SELECT REF_ID EFF_REF_ID, GROUP_CONCAT(efficiency SEPARATOR ', ') EFF_EFFICENCY
    FROM(
    SELECT *,(
    SELECT efficency_indicator
    FROM efficency_set
    WHERE id=efficency_set_map.efficency_id) AS efficiency
    FROM efficency_set_map
    WHERE ref_id IN (
    SELECT ID
    FROM modal___indications
    ) AND context='INDICATION MODALITY' AND ref_tableName='modal___indications') AS efficency_set
    GROUP BY ref_id) EFF ON EFF_REF_ID=DMU_ID
    ORDER BY DMU_USE_TYPE ");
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
                                            <h4><b>INDICATION SEARCH</b></h4>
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
                                                    <th><b>Diseases</b></th>
                                                    <th><b>Diseases Condition</b></th>
                                                    <th><b>Classical / Modern</b></th>
                                                    <th><b>Type</b></th>
                                                    <th><b>S O M</b></th>
                                                    <th><b>Modality Under</b></th>
                                                    <th><b>Reference</b></th>
                                                    <th><b>Reliability</b></th>
                                                    <th><b>Modality</b></th>


                                                </tr>
                                            </thead>
                                            <tbody>
                                                <?php
                                               while($row_ = $result->fetch_assoc()) {  

if($row_['DMU_USE_TYPE']==0){
    $indi ="Classical Indications";
}else{
    $indi ="Modern Indications";
}

if($row_['DMU_TYPE']==0){
    $type ="Theraputic Action";
}else if($row_['DMU_TYPE']==1){
    $type ="In Disease";
}else{
    $type ="In Signs & Sypmtoms";
}

                                                   ?>
                                                <tr>
                                                <td><?php echo $row_['DMU_DISEASE']; ?></td>
                                                    <td><?php echo $row_['DMU_CONDITION']; ?></td>
                                                    <td><?php echo $indi; ?></td>
                                                    <td><?php echo $type; ?></td>
                                                    <td><?php echo $row_['SOM']; ?></td>
                                                    <td><?php echo $row_['ROA']; ?></td>
                                                    <td><?php echo $row_['DMU_REFRENCE']; ?></td>
                                                    <td><?php echo $row_['EFF_EFFICENCY']; ?></td>
                                                 
                                                    

                                                    <td><a
                                                            href="../../Modalities/front_end/modalities.php?id=<?php echo $row_['DMU_MODA_ID']; ?>"><?php echo $row_['MOD_NAME']; ?></a>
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