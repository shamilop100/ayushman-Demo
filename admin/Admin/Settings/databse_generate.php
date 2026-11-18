<?php include '../header.php'; ?>

<!--link for datatable-->
<script src='../../assets/js/jquery.min.js'></script>
<link href="../../assets/css/bootstrap.min.css" rel="stylesheet" />
<link href="../../vendor/datatables/dataTables.bootstrap4.min.css" rel="stylesheet">

<!--link for datatable end -->

<script src="../../js/user_profile.js"></script>

<style>
h6 {
    width: 100%;
    text-align: center;
    border-bottom: 1px solid #43a047;
    line-height: 0.1em;
    margin: 15px 0 15px;
}

h6 span {
    background: #fff;
    padding: 0 3px;
}


.lds-facebook {
    display: inline-block;
    position: relative;
    width: 80px;
    height: 80px;
    position: fixed;
    top: 50%;
    left: 50%;
    position: fixed;
    z-index: 10;
}

.lds-facebook div {
    display: inline-block;
    position: absolute;
    left: 8px;
    width: 16px;
    background: #66bb6a;
    animation: lds-facebook 1.2s cubic-bezier(0, 0.5, 0.5, 1) infinite;
}

.lds-facebook div:nth-child(1) {
    left: 8px;
    animation-delay: -0.24s;
}

.lds-facebook div:nth-child(2) {
    left: 32px;
    animation-delay: -0.12s;
}

.lds-facebook div:nth-child(3) {
    left: 56px;
    animation-delay: 0;
}

@keyframes lds-facebook {
    0% {
        top: 8px;
        height: 64px;
    }

    50%,
    100% {
        top: 24px;
        height: 32px;
    }
}

body {
    background-image: url("../../assets/img/back.jpg");
    background-repeat: no-repeat;
    background-attachment: fixed;
}
</style>

<body>
    <div class="" id="spin_image">
        <div></div>
        <div></div>
        <div></div>
    </div>
    <nav class="navbar navbar-transparent navbar-fixed-top navbar-color-on-scroll">
        <div class="container">
           	 <a href="settings.php">
			<div class="navbar-header example2" >
			
					<h3><img src="../../assets/img/1.png" width="45px" alt="Ayushman Logo">
						<font color="#ffffff">AYUSHMAN</font>
					</h3>
			
			</div>
				</a>

            <div align="right ">


            </div>


        </div>
    </nav>

    <div class="wrapper ">
        <div class="main-panel " style=" width: calc(100% - 100px); padding-right:100px;">
            <div class="content card">
                <div class="container-fluid ">

                    <a onclick="generate_backup();" class="btn btn-success">
                        Generate Data Base Backup

                    </a>
                    <div class="row   ">

                        <br>
                        <!--		Slecting Data from  tbale user_profile_data 				-->



                        <?php
					 
                     $dir = "myBackups/";
                     $iterator = new FilesystemIterator($dir, FilesystemIterator::SKIP_DOTS);
                     $count = iterator_count($iterator);
                     if($count>0)
                     {
						?>


                        <table id="examples" class="table table-striped table-bordered" style="width:100%">
                            <thead>
                                <tr>
                                    <th>id</th>
                                    <th>File</th>
                                    <th>Generated</th>
                                    <th width="25%">Action</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php 
                          
                          $n=1;
                          foreach($iterator  as $fileInfo){
                          if($fileInfo->isFile()){
                            $cTime = new DateTime();
                            $cTime->setTimestamp($fileInfo->getCTime());
                            $file_name=$fileInfo->getFileName();
                            $file_time=$cTime->format('Y-m-d');
                            $ext = substr($file_name, -3);
                            if($ext=="sql"){
                                echo "<tr>";
                                echo "<td>".$n++."</td>";
                                echo "<td>".$file_name."</td>";
                                echo "<td>".date_format(date_create($file_time),"d M, Y")."</td>";
                                echo "<td align='center'>";
                                ?>
















                                <?php  echo '	<a download="'. $file_name.' .sql"  href="myBackups/'.$file_name.' "><i class=\'fa fa-download\'>Download</i> </a>  &nbsp;&nbsp;';
                       ?> <a onclick="restore_databse('<?php echo $file_name; ?>')"> <i class='fa fa-upload' style="color:black"> Restore</i> </a> &nbsp;&nbsp;
                                <a onclick="return confirm('Are you sure?');" href='backend_for_database.php?remove_file=<?php echo $file_name; ?>'> <i class='fa fa-trash' style="color:red"> Delete</i> </a>






                                <?php
                             echo '</td>';
                            }
                            }
                     }
                          ?>


                            </tbody>

                        </table>
                        <?php }else{ echo '<div class="alert alert-success m-3" style="align:center">No Backup Found </div>'; } ?>

                    </div>
                </div>
            </div>
        </div>
    </div>





    <!--link for datatable-->
    <script src="../../vendor/datatables/jquery.dataTables.min.js"></script>
    <script src="../../vendor/datatables/dataTables.bootstrap4.min.js"></script>
    <!--link for datatable end-->
    <script>
    $(document).ready(function() {


        $('#examples').dataTable({
            "scrollY": "300px",
            "with": "100%",

            //       
        });

        var a = $('#examples').dataTable();
        console.log(a);
        // var table = $('#example').DataTable();
        // 
        //$('#container').css( 'display', 'block' );
        //table.columns.adjust().draw();




    });
    </script>
    <script>
    // script for generate database
    function generate_backup() {
        document.getElementById("spin_image").setAttribute("class", "lds-facebook");
        $.ajax({
            type: "POST",
            url: "backend_for_database.php",
            data: "database=" + "database",
            cache: false,

            success: function(response) {
                if (response) {
                    alert("Backup Generated Sucessfully");
                    document.getElementById("spin_image").setAttribute("class", "");
                    location.reload()
                    // $("#results_edit_note").html(response);
                }



            }

        });
    }


    // script for restore database
    function restore_databse(file_name){
 var confrm = confirm("Are you Sure");
  
  if(confrm!=true){
      return;
  }
 
        document.getElementById("spin_image").setAttribute("class", "lds-facebook");
        $.ajax({
            type: "POST",
            url: "backend_for_database.php",
            data: "file_name=" + file_name,
            cache: false,

            success: function(response) {
                if (response) {
                    alert(response);
                    document.getElementById("spin_image").setAttribute("class", "");
                    // location.reload()
                    // $("#results_edit_note").html(response);
                }



            }

        });
    }
    </script>

</body>
<?php include '../../footer.php'; ?>