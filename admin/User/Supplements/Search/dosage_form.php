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



$query_suppliment= $con->prepare("SELECT dosage_form,suppl_id,company,roa,brand_name,content_specifications,dosage,(
    SELECT name
    FROM suppliments___general
    WHERE id=suppl_id) _NAME,(
    SELECT category
    FROM suppliments___general
    WHERE id=suppl_id) CAT,(
    SELECT sub_category
    FROM suppliments___general
    WHERE id=suppl_id) SUB_CAT
    FROM `suppliments___dosage_forms_single`  ");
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
                                            <h4><b>DOSAGE FORM SEARCH</b></h4>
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
                                                    <th><b> Brand Name</b></th>
                                                    <th><b> Content Specification</b></th>
                                                    <th><b>Company</b></th>
                                                    <th><b> Dosage Form</b></th>
                                                    <th><b>R O A</b></th>
                                                    <th><b>Dosage</b></th>
                                                    <th><b>Category</b></th>
                                                    <th><b>Sub Category</b></th>
                                                    <th><b>Supplements name</b></th>

                                                </tr>
                                            </thead>
                                            <tbody>
                                                <?php
                                               while($row_ = $result_suppli->fetch_assoc()) {  
                                                   ?>
                                                <tr>

                                                    <td><?php echo $row_['brand_name']; ?></td>
                                                    <td><?php echo $row_['content_specifications']; ?></td>
                                                    <td><?php echo $row_['company']; ?></td>
                                                    <td><?php echo $row_['dosage_form']; ?></td>
                                                    <td><?php echo $row_['roa']; ?></td>
                                                    <td><?php echo $row_['dosage']; ?></td>
                                                    <td><?php echo $row_['CAT']; ?></td>
                                                    <td><?php echo $row_['SUB_CAT']; ?></td>
                                                    <td><a
                                                            href="../../Supplements/front_end/suppliments.php?id=<?php echo $row_['suppl_id']; ?>"><?php echo $row_['_NAME']; ?></a>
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