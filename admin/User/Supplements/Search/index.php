<?php 
 

include '../../../header.php'; 
?>
<script src="../../../js/jquery-latest.js" type="text/javascript"></script>
<link href="../../../css/bootstrap.min.css" rel="stylesheet">
<link href="../../../css/dataTables.bootstrap.min.css" rel="stylesheet">

<body background="../../../assets/img/back.jpg">
    <nav class="navbar navbar-transparent navbar-fixed-top navbar-color-on-scroll">
        <div class="container">
                <a href="../../index.php">
            <div class="navbar-header example2">
               
                    <h3><img src="../../../assets/img/1.png" width="45px" alt="Ayushman Logo">
                        <font color="#ffffff">AYUSHMAN</font>
                    </h3>
            
            </div>    </a>

            <div class="collapse navbar-collapse"></div>

        </div>
    </nav>
    <style>
    .minHeight {
        min-height: 80px;
        padding: 20px;
    }
    </style>
    <div class="wrapper">
        <div class="main-panel" style=" width: calc(100% - 100px); padding-right:100px;">
            <div class="content">
                <div class="container-fluid">

                    <!--		Slecting Data from  tbale user_profile_data 				-->




                    <div class="row" id="general">
                        <div class="col-md-12">
                            <div class="card">
                                <div class="card-header" data-background-color="green">

                                    <h3 class="title" style="text-align:center;"><b>SUPPLEMENTS SEARCH</b></h3>

                                </div>

                                <div class="row" style="padding:20px;   ">
                                    <div class="col-md-6    ">
                                        <a href="category.php">
                                            <div class="col-md-12    " style="text-align:center;">

                                                <h4>Category search</h4>
                                            </div>
                                        </a>
                                        <a href="sources.php">
                                            <div class="col-md-12    "
                                                style="text-align:center; background-color:#e9f0ec">

                                                <h4>Sources search</h4>
                                            </div>
                                        </a>
                                        <a href="medical_uses.php">
                                            <div class="col-md-12  " style="text-align:center;">

                                                <h4>Medical Uses search</h4>
                                            </div>
                                        </a>

                                        <a href="dosage_form.php">
                                            <div class="col-md-12  "
                                                style="text-align:center; background-color:#e9f0ec">

                                                <h4>Dosage Form search</h4>
                                            </div>
                                        </a>
                                        <a href="site_of_theraputi_action.php">
                                            <div class="col-md-12  " style="text-align:center;">

                                                <h4>Site of Theraputic action </h4>
                                            </div>
                                        </a>
                                        <a href="drug_inraction.php">
                                            <div class="col-md-12    "
                                                style="text-align:center;  background-color:#e9f0ec">

                                                <h4>Drug interaction</h4>
                                            </div>
                                        </a>
                                        <a href="food_interaction.php">
                                            <div class="col-md-12   " style="text-align:center; ">

                                                <h4>Food inter action</h4>
                                            </div>
                                        </a>
                                     
                                     

                                    </div>
                                    <div class="col-md-6    ">
                                    <a href="pregnancy.php">
                                            <div class="col-md-12  "
                                                style="text-align:center; background-color:#e9f0ec">

                                                <h4>Pregnancy</h4>
                                            </div>
                                        </a>
                                    
                                    <a href="breast_feed.php">
                                            <div class="col-md-12  " style="text-align:center;">

                                                <h4>Breast feeding</h4>
                                            </div>
                                        </a>
                                        <a href="cintra_int.php">
                                            <div class="col-md-12  "
                                                style="text-align:center;  background-color:#e9f0ec">

                                                <h4>Contra indication & Precaution </h4>
                                            </div>
                                        </a>

                                        <a href="side_effect.php">
                                            <div class="col-md-12  "
                                                style="text-align:center;  ">

                                                <h4>Side Effects</h4>
                                            </div>
                                        </a>
                                           <a href="other_advice.php">
                                           <div class="col-md-12  "
                                                style="text-align:center; background-color:#e9f0ec  ">

                                                <h4>Other Adverse drug reaction Search</h4>
                                            </div>
                                        </a>
                                     
                                        <a href="lab_values.php">
                                            <div class="col-md-12  " style="text-align:center;  ">

                                                <h4>Lab values</h4>
                                            </div>
                                        </a>
                                        <a href="legal_status.php">
                                            <div class="col-md-12  "
                                                style="text-align:center;  background-color:#e9f0ec ">

                                                <h4>Legal status</h4>
                                            </div>
                                        </a>
                                     
                                       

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


        $('#examples').dataTable({
            "scrollY": "300px",
            "with": "100%",

            //       
        });






    });
    </script>
</body>
<?php include '../../../footer.php'; ?>