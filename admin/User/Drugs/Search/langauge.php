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



$query_drug___languag= $con->prepare("SELECT drug_id, GROUP_CONCAT(NAME SEPARATOR ', ') AS name, LANGUAGE,(
    SELECT drug_Name
    FROM drug___single_drug
    WHERE id=drug_id) DRUG_NAME
    FROM drug___single_drug_names WHERE drug_id IN (SELECT id FROM drug___single_drug WHERE demo_hidden = 0)
    GROUP BY drug_id, LANGUAGE
    
");
// $query_drug___medical_uses->bind_param("i", $singleDrug_id);
$query_drug___languag->execute();
$result_drug___languag = $query_drug___languag->get_result();

  
?>


                    <div class="row" id="general">
                        <div class="col-md-12">
                            <div class="card">


                                <div class="row" style="padding:15px;  ">

                                    <div class="col-md-12">
                                        <!--		Slecting Data from  tbale user_profile_data 				-->


                                        <table id="example" class="display table table-striped table-bordered"
                                            style="width:100%;  ">
                                            <h4><b>LANGAUGE SEARCH</b></h4>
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
                                                    <th><b>Scientific Name</b></th>
                                                    <th><b>Sanskrit Name</b></th>
                                                    <th><b>Hindi Name</b></th>
                                                    <th><b>Urudu Name</b></th>
                                                    <th><b>Tamil Name</b></th>
                                                    <th><b>Malayalam Name</b></th>
                                                    <th><b>Drug Name</b></th>


                                                </tr>
                                            </thead>
                                            <tbody>
                                                <?php
                                                // Set Drug id variable as null
                                                $drug_id='';

                                                $common_name="";
                                                $Scientific="";
                                                $Sanskrit="";
                                                $Hindi="";
                                                $Urdu="";
                                                $Tamil="";
                                                $Malayalam="";
                                               while($row_ = $result_drug___languag->fetch_assoc()) { 
                                                
                                              
                                                //if drug is null or drug id same
                                                if($drug_id=='' || $drug_id==$row_['drug_id'])    {

                                                    //check   and  Store all languages in to sperate variables 
                                                    if($row_['LANGUAGE']==0){
                                                        $common_name=$row_['name'];
                                                    }else if($row_['LANGUAGE']==1){
                                                        $Scientific =$row_['name'];
                                                    }else if($row_['LANGUAGE']==2){
                                                        $Sanskrit =$row_['name'];
                                                    }else if($row_['LANGUAGE']==3){
                                                        $Hindi =$row_['name'];
                                                    }else if($row_['LANGUAGE']==4){
                                                        $Urdu =$row_['name'];
                                                    }else if($row_['LANGUAGE']==5){
                                                        $Tamil =$row_['name'];
                                                    }else{
                                                        $Malayalam =$row_['name'];
                                                    }
                                                    $DRUG_NAME=$row_['DRUG_NAME'];
                                                    
                                                }
                                                // else, drug id changed : then 
                                                //  renter row  
                                                else{
                                                    echo "<tr>";
                                                    echo "<td>".$common_name."</td>";
                                                    echo "<td>".$Scientific."</td>";
                                                    echo "<td>".$Sanskrit."</td>";
                                                    echo "<td>".$Hindi."</td>";
                                                    echo "<td>".$Urdu."</td>";
                                                    echo "<td>".$Tamil."</td>";      
                                                    echo "<td>".$Malayalam."</td>";    
                                                    echo "<td><b><a href='../../drugs/front_end/drugs.php?id=".$drug_id."'>".$DRUG_NAME."</b></a></td>";                                               
                                                    echo "</tr>";
                                                
                                                // and  clear all variable
                                                $common_name="";
                                                $Scientific="";
                                                $Sanskrit="";
                                                $Hindi="";
                                                $Urdu="";
                                                $Tamil="";
                                                $Malayalam="";

                                                if($row_['LANGUAGE']==0){
                                                    $common_name=$row_['name'];
                                                }else if($row_['LANGUAGE']==1){
                                                    $Scientific =$row_['name'];
                                                }else if($row_['LANGUAGE']==2){
                                                    $Sanskrit =$row_['name'];
                                                }else if($row_['LANGUAGE']==3){
                                                    $Hindi =$row_['name'];
                                                }else if($row_['LANGUAGE']==4){
                                                    $Urdu =$row_['name'];
                                                }else if($row_['LANGUAGE']==5){
                                                    $Tamil =$row_['name'];
                                                }else{
                                                    $Malayalam =$row_['name'];
                                                }


                                                }
                                                


                                                   ?>

                                                <?php
                                               $drug_id=$row_['drug_id'];
                                            } 
                                            
                                            echo "<tr>";
                                            echo "<td>".$common_name."</td>";
                                            echo "<td>".$Scientific."</td>";
                                            echo "<td>".$Sanskrit."</td>";
                                            echo "<td>".$Hindi."</td>";
                                            echo "<td>".$Urdu."</td>";
                                            echo "<td>".$Tamil."</td>";      
                                            echo "<td>".$Malayalam."</td>";    
                                            echo "<td><b><a href='../../drugs/front_end/drugs.php?id=".$drug_id."'>".$DRUG_NAME."</b></a></td>";                                               
                                            echo "</tr>";
                                            ?>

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