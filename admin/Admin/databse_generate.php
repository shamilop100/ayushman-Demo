<?php include '../header.php'; ?>

<!--link for datatable-->
<script src='../../assets/js/jquery.min.js'></script>
<link href="../../assets/css/bootstrap.min.css" rel="stylesheet" />
<link href="../../vendor/datatables/dataTables.bootstrap4.min.css" rel="stylesheet">

<!--link for datatable end -->

<script src="../../js/user_profile.js"></script>

<body background="../../assets/img/back.jpg">
    <nav class="navbar navbar-transparent navbar-fixed-top navbar-color-on-scroll">
        <div class="container">
            <div class="navbar-header">
                <a href="index.php">
                    <h3><img src="../../assets/img/1.png" width="45px" alt="Ayushman Logo">
                        <font color="#ffffff">AYUSHMAN</font>
                    </h3>
                </a>
            </div>

            <div align="right ">


            </div>


        </div>
    </nav>

    <div class="wrapper ">
        <div class="main-panel " style=" width: calc(100% - 100px); padding-right:100px;">
            <div class="content card">
                <div class="container-fluid ">

                    <a  onclick="generate_backup();" class="btn btn-success">
                        Generate Data Base Backup

                    </a>
                    <div class="row   ">

                        <br>
                        <!--		Slecting Data from  tbale user_profile_data 				-->



                        <?php
						
						//	using prepare statement when selecting password
		$query_select_efficency_set = $con->prepare("SELECT * FROM database_backup ");
		
		// binding parameter s-> string  , type of feild
//		$query_select_userData->bind_param("s", $_POST['login_id']);
		$query_select_efficency_set->execute();
		$result_effiSet = $query_select_efficency_set->get_result();
						
						
					//fetching result would go here, but will be covered later
			if($result_effiSet->num_rows === 0) {
				
				// function of creating session in session_manager.php
					 
				echo '<div class="alert alert-success m-3" style="align:center">No Efficency Set Found </div>';
			}else{
				
				
		
						?>


                        <table id="examples" class="table table-striped table-bordered" style="width:100%">
                            <thead>
                                <tr>
                                    <th>id</th>
                                    <th>File</th>
                                    <th>Generated</th>
                                    <th>Action</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php 		//feching data in loop
                                $n=1;
			while($row_effiSet = $result_effiSet->fetch_assoc()) {
		 
			 
						?>

                                <tr>
                                    <td><?php echo $n++; ?></td>
                                    <td><?php echo $row_effiSet['backup_path']; ?></td>
                                    <td><?php echo $row_effiSet['added_on']; ?></td>


                                    <td>


                                        <a onclick="edit_efficency_set(<?php echo $row_effiSet['id']; ?>);"
                                            class="card-link "><i class="fa fa-edit"></i></a>
                                        <a onclick="return confirm('Are you sure?')"
                                            href="user_profiles.php?delete_id_effSet=<?php echo $row_effiSet['id']; ?>"
                                            class="card-link"><i class="fa fa-trash" style="color:red"></i></a>
                                    </td>
                                </tr>
                                <?php } ?>

                            </tbody>

                        </table>
                        <?php
			}
				
				?>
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
    function generate_backup(){
        document.getElementById("spin_image").setAttribute("class", "lds-facebook");
    $.ajax({
        type: "POST",
        url: "ajax_for_edit_note.php",
        data: "note_id=" + note_id,
        cache: false,

        success: function(response) {
            if (response) {
                // alert(response);
                document.getElementById("spin_image").setAttribute("class", "");
                $("#modalEdit_description").modal("show");
                $("#results_edit_note").html(response);
            }
            tinyMCE.remove()
            tinymce.init({
                selector: '.textarea_tinymce',
                plugins: "paste",
                menubar: false,
                toolbar: true,
                paste_as_text: true,
                toolbar: 'bold italic underline |superscript | subscript'
            });


        }

    });
    }
    
    </script>

</body>
<?php include '../../footer.php'; ?>