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



$query_drug__natural= $con->prepare("SELECT *, (
    SELECT drug_Name
    FROM drug___single_drug
    WHERE id=drug___natural_content.single_drug_id) AS DRUG, (
    SELECT family_Name
    FROM drug___single_drug
    WHERE id=drug___natural_content.single_drug_id) AS FAMILY
    FROM `drug___natural_content` WHERE single_drug_id IN (SELECT id FROM drug___single_drug WHERE demo_hidden = 0)");
// $query_drug___medical_uses->bind_param("i", $singleDrug_id);
$query_drug__natural->execute();
$result_drug_natural= $query_drug__natural->get_result();

  
?>


                    <div class="row" id="general">
                        <div class="col-md-12">
                            <div class="card">


                                <div class="row" style="padding:15px;  ">

                                    <div class="col-md-12">
                                        <!--		Slecting Data from  tbale user_profile_data 				-->


                                        <table id="example" class="display table table-striped table-bordered"
                                            style="width:100%;  ">
                                            <h4><b>NATURAL CONTENT SEARCH</b></h4>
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
                                                    <th><b>Type</b></th>
                                                    <th><b>Category  </b></th>

                                                    <th><b>Nutrient / Phytochemical</b></th>
                                                    <th><b>Parts Used</b></th>
                                                    <th><b>Range/Value</b></th>
                                                    <th><b>Family</b></th>
                                                    <th><b>Drug name</b></th>

                                                </tr>
                                            </thead>
                                            <tbody>
                                                <?php
                                               while($row_ = $result_drug_natural->fetch_assoc()) {  
                                                   ?>
                                                <tr>
                                                    <td><?php
                                                if($row_['type']==0){
                                                    echo "Major Nutrients";
                                                }else{
                                                    echo "Major Phyto Chemical";
                                                }
                                                
                                                ?></td>
                                                    <td><?php echo $row_['category']; 
                            if($row_['category'] && $row_['sub_category']!=''){
                                echo "-";
                            }
                        
                        ;
                        if($row_['sub_category']!=''){
                           
                            echo $row_['sub_category'];
                        } 
                        ?>

                                                    </td>
                                                    <td><?php echo $row_['phyto_chemical']; ?></td>
                                                    <td><?php echo $row_['parts_used']; ?></td>
                                                    <td><?php echo $row_['range_of_value']; ?></td>
                                                    <td><?php echo $row_['FAMILY']; ?></td>
                                                    <td><a
                                                            href="../../drugs/front_end/drugs.php?id=<?php echo $row_['single_drug_id']; ?>"><?php echo $row_['DRUG']; ?></a>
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