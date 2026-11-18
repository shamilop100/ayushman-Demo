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



$query_drug___teraputic= $con->prepare("SELECT *
FROM `for___pharmacovigilance`
INNER JOIN for___general ON for___general.id=for___pharmacovigilance.for_id
WHERE for___pharmacovigilance.index_sort in (3,4,5,6)  ");
// $query_drug___medical_uses->bind_param("i", $singleDrug_id);
$query_drug___teraputic->execute();
$result_drug___teraputic = $query_drug___teraputic->get_result();

  
?>


                    <div class="row" id="general">
                        <div class="col-md-12">
                            <div class="card">


                                <div class="row" style="padding:15px;  ">

                                    <div class="col-md-12">
                                        <!--		Slecting Data from  tbale user_profile_data 				-->


                                        <table id="example" class="display table table-striped table-bordered"
                                            style="width:100%;  ">
                                            <h4><b>CONTRA INDICATION & PRECAUTION SEARCH</b></h4>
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
                                                    <th><b>Main Heading</b></th>
                                                    <th><b>Contra indication & Precaution</b></th>
                                                    <th><b>Category</b></th>
                                                    <th><b>Sub Category</b></th>
                                                  <th><b>Division</b></th>
                                                  <th><b>Dosage Form Under</b></th>
                                                  <th><b>Dosage Form SOM</b></th>
                                                    <th><b>Formula name</b></th>

                                                </tr>
                                            </thead>
                                            <tbody>
                                                <?php
                                               while($row_ = $result_drug___teraputic->fetch_assoc()) {  
                                                   ?>
                                                <tr>
                                                    <td><?php echo $row_['main_heading']; ?></td>
                                                    <td><?php echo $row_['sub_heading']; ?></td>
                                                    <td><?php echo $row_['category']; ?></td>
                                                    <td><?php echo $row_['sub_category']; ?></td>
                                                    <td><?php echo $row_['division']; ?></td>
                                                    <td><?php echo $row_['dosage_form_under']; ?></td>
                                                    <td><?php echo $row_['dosage_form']; ?></td>
                                                    <td><a
                                                            href="../../Formulas/front_end/formulas.php?id=<?php echo $row_['for_id']; ?>"><?php echo $row_['name']; ?></a>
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