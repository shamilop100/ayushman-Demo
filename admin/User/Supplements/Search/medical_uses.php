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



$query_suppliment= $con->prepare("SELECT *,(
    SELECT name
    FROM suppliments___general
    WHERE id=DMU_suppl_id ) _NAME,(
    SELECT category
    FROM suppliments___general
    WHERE id=DMU_suppl_id ) CATG,(
    SELECT sub_category
    FROM suppliments___general
    WHERE id=DMU_suppl_id ) SUB_CAT
FROM(
SELECT DMU.suppl_id DMU_suppl_id,DMU.id DMU_ID,DMU.`type` DMU_TYPE,DMU.diseases DMU_DISEASE,DMU.disease_condition DMU_CONDITION,
DMU.ROA DMU_ROA,DMU.dosage_form DMU_DOSAGE_FORM,DMU.dosage DMU_DOSAGE,DMU.referene DMU_REFRENCE
FROM suppliments___medical_uses DMU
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
FROM suppliments___medical_uses
) AND context='MEDICAL USERS SUPPLIMENTS' AND ref_tableName='suppliments___medical_uses') AS efficency_set
GROUP BY ref_id) EFF ON EFF_REF_ID=DMU_ID  ");
// $query_drug___medical_uses->bind_param("i", $singleDrug_id);
$query_suppliment->execute();
$result_suppli= $query_suppliment->get_result();

  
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
                                                    <th><b> Type</b></th>
                                                    <th><b>Disease/Action</b></th>
                                                    <th><b>Diseases Condition</b></th>
                                                    <th><b>ROA</b></th>
                                                    <th><b>Dosage Form</b></th>
                                                    <th><b>Dosage</b></th>
                                                    <th><b>Reference</b></th>
                                                    <th><b>Reliability</b></th>
                                                    <th><b>Category</b></th>
                                                    <th><b> Sub Category</b></th>
                                                    <th><b>Supplements name</b></th>

                                                </tr>
                                            </thead>
                                            <tbody>
                                                <?php
                                               while($row_ = $result_suppli->fetch_assoc()) {  
                                                   ?>
                                                <tr>





                                                

                                                    </td>
                                                  
                        <td><?php    
                        if($row_['DMU_TYPE']==0){
echo "Theraputic Action";

                        }else if($row_['DMU_TYPE']==1){
                            echo "In Disease";
                        }else{
                            echo"In Signs &
                            Sypmtoms";
                        }



                        ?>
                        
                        </td>
                                                    <td><b><?php echo $row_['DMU_DISEASE']; ?></b></td>
                                                    <td><?php echo $row_['DMU_CONDITION']; ?></td>

                                                    <td><?php echo $row_['DMU_ROA']; ?></td>
                                                    <td><?php echo $row_['DMU_DOSAGE_FORM']; ?></td>
                                                    <td><?php echo $row_['DMU_DOSAGE']; ?></td>
                                                    <td><?php echo $row_['DMU_REFRENCE']; ?></td>
                                                    <td><?php echo $row_['EFF_EFFICENCY']; ?></td>
                                                    <td><?php echo $row_['CATG']; ?></td>
                                                    <td><?php echo $row_['SUB_CAT']; ?></td>
                                                    <td><a
                                                            href="../../Supplements/front_end/suppliments.php?id=<?php echo $row_['DMU_suppl_id']; ?>"><?php echo $row_['_NAME']; ?></a>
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