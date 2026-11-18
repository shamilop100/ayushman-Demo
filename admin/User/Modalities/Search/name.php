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



$query_= $con->prepare(" SELECT mod_id, GROUP_CONCAT(NAME SEPARATOR ', ') AS name, name_type,(
    SELECT name
    FROM modal___general
    WHERE id=mod_id) MOD_NAME
    FROM modal___names
    GROUP BY mod_id, name_type
    
");
// $query_drug___medical_uses->bind_param("i", $singleDrug_id);
$query_->execute();
$result_  = $query_->get_result();

  
?>


                    <div class="row" id="general">
                        <div class="col-md-12">
                            <div class="card">


                                <div class="row" style="padding:15px;  ">

                                    <div class="col-md-12">
                                        <!--		Slecting Data from  tbale user_profile_data 				-->


                                        <table id="example" class="display table table-striped table-bordered"
                                            style="width:100%;  ">
                                            <h4><b>NAME SEARCH</b></h4>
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
                                                    <th><b>Mordern Name</b></th>
                                                    <th><b>Ayurveda Name</b></th>
                                                    <th><b>Unani Name</b></th>
                                                    <th><b>Siddha Name</b></th>

                                                    <th><b>Modality Name</b></th>


                                                </tr>
                                            </thead>
                                            <tbody>
                                                <?php
                                                // Set Drug id variable as null
                                                $mod_id='';

                                                $mordern_name="";
                                                $ayurveda="";
                                                $unani="";
                                                $siddha="";
                                            
                                               while($row_ = $result_->fetch_assoc()) { 
                                                
                                              
                                                //if drug is null or drug id same
                                                if($mod_id=='' || $mod_id==$row_['mod_id'])    {

                                                    //check   and  Store all languages in to sperate variables 
                                                    if($row_['name_type']==0){
                                                        $mordern_name=$row_['name'];
                                                    }else if($row_['name_type']==1){
                                                        $ayurveda =$row_['name'];
                                                    }else if($row_['name_type']==2){
                                                        $unani =$row_['name'];
                                                    }else  {
                                                        $siddha =$row_['name'];
                                                    }
                                                    $MOD_NAME=$row_['MOD_NAME'];
                                                    
                                                }
                                                // else, drug id changed : then 
                                                //  renter row  
                                                else{
                                                    echo "<tr>";
                                                    echo "<td>".$mordern_name."</td>";
                                                    echo "<td>".$ayurveda."</td>";
                                                    echo "<td>".$unani."</td>";
                                                    echo "<td>".$siddha."</td>";
                                                    
                                                    echo "<td><b><a href='../../Modalities/front_end/modalities.php?id=".$mod_id."'>".$MOD_NAME."</b></a></td>";                                               
                                                    echo "</tr>";
                                                
                                                // and  clear all variable
                                                $mordern_name="";
                                                $ayurveda="";
                                                $unani="";
                                                $siddha="";

                                                if($row_['name_type']==0){
                                                    $mordern_name=$row_['name'];
                                                }else if($row_['name_type']==1){
                                                    $ayurveda =$row_['name'];
                                                }else if($row_['name_type']==2){
                                                    $unani =$row_['name'];
                                                }else  {
                                                    $siddha =$row_['name'];
                                                }


                                                }
                                                


                                                   ?>

                                                <?php
                                               $mod_id=$row_['mod_id'];
                                            } 
                                            
                                            echo "<tr>";
                                            echo "<td>".$mordern_name."</td>";
                                                    echo "<td>".$ayurveda."</td>";
                                                    echo "<td>".$unani."</td>";
                                                    echo "<td>".$siddha."</td>";
                                            echo "<td><b><a href='../../Modalities/front_end/modalities.php?id=".$mod_id."'>".$MOD_NAME."</b></a></td>";                                               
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