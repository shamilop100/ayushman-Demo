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



$query_drug___= $con->prepare("SELECT type_of_contetnts,content_id,for_id,category,sub_category,division,dosage_form,dosage_form_under,part_used_category,form_used,quantity,NAME, CASE WHEN type_of_contetnts=0 THEN (
SELECT drug_Name
FROM drug___single_drug
WHERE id=content_id) WHEN type_of_contetnts=1 THEN (
SELECT name
FROM suppliments___general
WHERE id=content_id) WHEN type_of_contetnts=2 THEN (
SELECT name
FROM for___general
WHERE id=content_id) END AS COMMON_NAME
FROM for___contents
INNER JOIN for___general ON for___general.id=for___contents.for_id WHERE (NOT (type_of_contetnts <=> 0) OR content_id IN (SELECT id FROM drug___single_drug WHERE demo_hidden = 0))
    
     ");
// $query_drug___medical_uses->bind_param("i", $singleDrug_id);
$query_drug___->execute();
$result_drug__ = $query_drug___->get_result();

  
?>


                    <div class="row" id="general">
                        <div class="col-md-12">
                            <div class="card">


                                <div class="row" style="padding:15px;  ">

                                    <div class="col-md-12">
                                        <!--		Slecting Data from  tbale user_profile_data 				-->


                                        <table id="example" class="display table table-striped table-bordered"
                                            style="width:100%;  ">
                                            <h4><b>SINGLE DRUG-FORMULA SEARCH</b></h4>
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
                                                    <th><b>Common Name</b></th>
                                                 
                                                    <th><b>Parts Used/Category</b></th>
                                                    <th><b>Forms Used</b></th>
                                                    <th><b>Quantity</b></th>
                                                    <th><b>Category</b></th>
                                                    <th><b>Sub Category</b></th>
                                                    <th><b>Division</b></th>
                                                    <th><b>Dosage Form Under</b></th>
                                                    <th><b>Dosage Form SOM</b></th>
                                                    <th><b>Formula-name</b></th>

                                                </tr>
                                            </thead>
                                            <tbody>
                                                <?php
                                               while($row_= $result_drug__->fetch_assoc()) {  
 
                                                       

                                                   ?>
                                                <tr>
                                                
                                                    <td><?php echo  $row_['COMMON_NAME']; ?></td>
                                                    <td><?php echo $row_['part_used_category']; ?></td>
                                                    <td><?php echo $row_['form_used']; ?></td>
                                                    <td><?php echo $row_['quantity']; ?></td>
                                                    <td><?php echo $row_['category']; ?></td>
                                                    <td><?php echo $row_['sub_category']; ?></td>
                                                    <td><?php echo $row_['division']; ?></td>
                                                    <td><?php echo $row_['dosage_form_under']; ?></td>
                                                    <td><?php echo $row_['dosage_form']; ?></td>


                                                    <td><a
                                                            href="../../Formulas/front_end/formulas.php?id=<?php echo $row_['for_id']; ?>"><b><?php echo $row_['NAME']; ?></b></a>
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