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
    <div class="main-panel" style=" width: calc(100% - 10px); padding-right:10px;">
            <div class="content">
                <div class="container-fluid">

                    <!--		Slecting Data from  tbale user_profile_data 				-->




                    <div class="row" id="general">
                        <div class="col-md-12">
                            <div class="card">
                                <div class="card-header" data-background-color="green">

                                    <h3 class="title" style="text-align:center;"><b>MODALITY SEARCH</b></h3>

                                </div>

                                <div class="row" style="padding:20px;   ">
                                    <div class="col-md-6    ">
                                        <a href="name.php">
                                            <div class="col-md-12    " style="text-align:center;">

                                                <h4>Name search</h4>
                                            </div>
                                        </a>
                                        <a href="modality_under.php">
                                            <div class="col-md-12    "
                                                style="text-align:center; background-color:#e9f0ec">

                                                <h4>Modality Under search</h4>
                                            </div>
                                        </a>

                                        <a href="body_part.php">
                                            <div class="col-md-12  "
                                                style="text-align:center; ">

                                                <h4>Body Part Effected search</h4>
                                            </div>
                                        </a>
                                        <a href="indication.php">
                                            <div class="col-md-12  " style="text-align:center; background-color:#e9f0ec">

                                                <h4>Indication search </h4>
                                            </div>
                                        </a>

                                        <a href="contra_indication.php">
                                            <div class="col-md-12    "
                                                style="text-align:center;  ">

                                                <h4>Contra Indication </h4>
                                            </div>
                                        </a>

                                    </div>
                                    <div class="col-md-6    ">
                                       
                                        <a href="complication.php">
                                            <div class="col-md-12   " style="text-align:center; ">

                                                <h4>Complication search</h4>
                                            </div>
                                        </a>

                                        <a href="pregnency.php">
                                            <div class="col-md-12  "
                                                style="text-align:center; background-color:#e9f0ec">

                                                <h4>Pregnancy</h4>
                                            </div>
                                        </a>

                                        <a href="breest_feed.php">
                                            <div class="col-md-12  " style="text-align:center;">

                                                <h4>Breast feeding</h4>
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