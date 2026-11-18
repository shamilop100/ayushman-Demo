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

<body background="../../../assets/img/back.jpg" style="zoom: 74%;">
    <nav class="navbar navbar-transparent navbar-fixed-top navbar-color-on-scroll">

    </nav>

    <div class="wrapper">
        <div   style=" width: calc(100% - 20px); padding-left:30px;">
            <div class=" ">
                <div class=" ">

                    <!--		Slecting Data from  tbale user_profile_data 				-->

                    <?php



$query_drug___= $con->prepare("SELECT *,(
    SELECT `name`
    FROM `for___general`
    WHERE id=MEDICAL_USES.DMU_for_id) NAME_FORMULA
FROM(
SELECT DMU.for_id DMU_for_id,DMU.id DMU_ID,DMU.`type` DMU_TYPE,DMU.medical_use_Type as DMU_USE_TYPE, DMU.diseases DMU_DISEASE,DMU.disease_condition DMU_CONDITION,
DMU.ROA DMU_ROA,DMU.dosage DMU_DOSAGE,DMU.referene DMU_REFRENCE
FROM for___medical_uses DMU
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
FROM for___medical_uses
) AND context='MEDICAL USERS FORMULA' AND ref_tableName='for___medical_uses') AS efficency_set
GROUP BY ref_id) EFF ON EFF_REF_ID=DMU_ID
INNER JOIN for___general ON for___general.id=DMU_for_id ");
// $query_drug___medical_uses->bind_param("i", $singleDrug_id);
$query_drug___->execute();
$result_drug__ = $query_drug___->get_result();

  
?>


                    <div class="row" id="general">
                        <div class="col-md-12">
                            <div class="card">


                                <div class="row" style="padding:15px;   height:100%;">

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
                                                <th><b>Type </b></th>
                                                    <th><b>Classical Indication/
                                                    Pharmacological Action</b></th>
                                                  
                                                    <th><b>Disease/Action</b></th>
                                                    <th><b>Disease Condition</b></th>
                                                    <th><b>ROA</b></th>
                                                    <th><b>Dosage</b></th>
                                                    <th><b>Reference</b></th>
                                                    <th><b>Reliability</b></th>
                                                    <th><b>Category</b></th>
                                                    <th><b>Sub Category</b></th>
                                                    <th><b>Division</b></th>
                                                  
                                                    <th><b>Dosage Form SOM</b></th>
                                                    <th><b>Formula Name</b></th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                                <?php
                                               while($row_= $result_drug__->fetch_assoc()) {  

if($row_['DMU_USE_TYPE']==0){
$type="Classical ";
}else{
    $type="Pharmacological Action";
}
                 

if($row_['DMU_TYPE']==0){
    $type1="theraputic_action";
    }else if($row_['DMU_TYPE']==1){
        $type1="In desease";
    }else{
        $type1="In singn and symptoms";
    }
            
                                                   ?>
                                                <tr>
                                                <td><?php echo $type1; ?></td>
                                                    <td><?php echo $type; ?></td>
                                                   
                                                    <td><?php echo $row_['DMU_DISEASE']; ?></td>
                                                    <td><?php echo $row_['DMU_CONDITION']; ?></td>
                                                    <td><?php echo $row_['DMU_ROA']; ?></td>

                                                    <td><?php echo $row_['DMU_DOSAGE']; ?></td>
                                                    <td><?php echo $row_['DMU_REFRENCE']; ?></td>
                                                    <td><?php echo $row_['EFF_EFFICENCY']; ?></td>
                                                    <td><?php echo $row_['category']; ?></td>
                                                    <td><?php echo $row_['sub_category']; ?></td>
                                                    <td><?php echo $row_['division']; ?></td>
                                                
                                                    <td><?php echo $row_['dosage_form']; ?></td>
                                                    <td><a
                                                            href="../../Formulas/front_end/formulas.php?id=<?php echo $row_['DMU_for_id']; ?>"><b><?php echo $row_['NAME_FORMULA']; ?></b></a>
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
            "scrollY": "500px",
            "with": "100%",
            orderCellsTop: true,
            fixedHeader: true
        });
    });
    </script>
</body>
<?php include '../../../footer.php'; ?>