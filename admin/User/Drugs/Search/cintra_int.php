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



$query_drug___teraputic= $con->prepare("SELECT main_heading,sub_heading,single_drug_id,(
    SELECT drug_Name
    FROM drug___single_drug
    WHERE id=single_drug_id) DRUG_NAME FROM `drug___pharmacovigilance` WHERE single_drug_id IN (SELECT id FROM drug___single_drug WHERE demo_hidden = 0) AND `index_sort` in (3,4,5,6)  ");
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
                                                    <th><b>Contra indicated / Precaution /Contraindicated Medicine</b></th>
                                                    <th><b>Drug name</b></th>

                                                </tr>
                                            </thead>
                                            <tbody>
                                                <?php
                                               while($row_ = $result_drug___teraputic->fetch_assoc()) {  
                                                   ?>
                                                <tr>
                                                    <td><?php echo $row_['main_heading']; ?></td>
                                                    <td><?php echo $row_['sub_heading']; ?></td>
                                                    <td><a
                                                            href="../../drugs/front_end/drugs.php?id=<?php echo $row_['single_drug_id']; ?>"><?php echo $row_['DRUG_NAME']; ?></a>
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