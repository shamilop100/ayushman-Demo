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



$query_drug___medical_uses= $con->prepare("SELECT *,(SELECT drug_Name FROM drug___single_drug WHERE id=MEDICAL_USES.DMU_SINGLE_DRUG_ID) as DRUG_NAME
FROM(
SELECT DMU.single_drug_id DMU_SINGLE_DRUG_ID,DMU.id DMU_ID,DMU.medical_use_Type DMU_USE_TYPE,DMU.`type` DMU_TYPE,DMU.diseases DMU_DISEASE,DMU.disease_condition DMU_CONDITION,
DMU.part_used_id DMU_PART_USED_ID,DMU.ROA DMU_ROA,DMU.dosage_form DMU_DOSAGE_FORM,DMU.dosage DMU_DOSAGE,DMU.referene DMU_REFRENCE
FROM drug___medical_uses DMU WHERE DMU.single_drug_id IN (SELECT id FROM drug___single_drug WHERE demo_hidden = 0)
 ) AS MEDICAL_USES
 
INNER JOIN drug___part DRUG_PART ON DMU_PART_USED_ID = DRUG_PART.id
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
FROM drug___medical_uses
 ) AND context='MEDICAL USERS' AND ref_tableName='drug___medical_uses') AS efficency_set
GROUP BY ref_id) EFF ON EFF_REF_ID=DMU_ID  order by DMU_USE_TYPE ");
// $query_drug___medical_uses->bind_param("i", $singleDrug_id);
$query_drug___medical_uses->execute();
$result_drug___medical_uses = $query_drug___medical_uses->get_result();

  
?>


                    <div class="row" id="general">
                        <div class="col-md-12">
                            <div class="card">


                                <div class="row" style="padding:15px;  ">

                                    <div class="col-md-12">
                                        <!--		Slecting Data from  tbale user_profile_data 				-->


                                        <table id="example" class="display table table-striped table-bordered"
                                            style="width:100%;  ">
                                            <h4><b>MEDICAL USES SEARCH</b></h4>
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
                                                <th><b>Classical / Phrmacological</b></th>
                                                    <th><b>Type</b></th>
                                                    <th><b>Diseases/Action</b></th>
                                                    <th><b>Diseases Condition</b></th>
                                                    <th><b>Drug Name</b></th>
                                                    <th><b>Parts Used</b></th>
                                                    <th><b>ROA</b></th>
                                                    <th><b>Dosage Form</b></th>
                                                    <th><b>Dosage</b></th>
                                                    <th><b>Reference</b></th>
                                                    <th><b>Reliability</b></th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                                <?php
                                               while($row_medical_users= $result_drug___medical_uses->fetch_assoc()) {  
                                                   ?>
                                                <tr>
                                                <td><?php    
                        if($row_medical_users['DMU_USE_TYPE']==0){
echo "Classical Indications";

                        } else{
                            echo"Pharmacological Action";
                        }



                        ?></td>
                                                    <td><?php    
                        if($row_medical_users['DMU_TYPE']==0){
echo "Theraputic Action";

                        }else if($row_medical_users['DMU_TYPE']==1){
                            echo "In Disease";
                        }else{
                            echo"In Signs &
                            Sypmtoms";
                        }



                        ?>

                                                    </td>
                                                    <td><?php echo $row_medical_users['DMU_DISEASE']; ?></td>
                                                    <td><?php echo $row_medical_users['DMU_CONDITION']; ?></td>
                                                    <td><a
                                                            href="../../drugs/front_end/drugs.php?id=<?php echo $row_medical_users['DMU_SINGLE_DRUG_ID']; ?>"><b><?php echo $row_medical_users['DRUG_NAME']; ?></b></a>
                                                    </td>

                                                    <td><?php echo $row_medical_users['part']; ?></td>
                                                    <td><?php echo $row_medical_users['DMU_ROA']; ?></td>
                                                    <td><?php echo $row_medical_users['DMU_DOSAGE_FORM']; ?></td>
                                                    <td><?php echo $row_medical_users['DMU_DOSAGE']; ?></td>
                                                    <td><?php echo $row_medical_users['DMU_REFRENCE']; ?></td>
                                                    <td><?php echo $row_medical_users['EFF_EFFICENCY']; ?></td>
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