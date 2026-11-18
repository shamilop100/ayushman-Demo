<?php 
 

include '../../header.php'; 
?>


<link href="../../../css/datatable_.css" rel="stylesheet">
<link href="../../../css/data_table.min.css" rel="stylesheet">

<body background="../../../assets/img/back.jpg">
    <nav class="navbar navbar-transparent navbar-fixed-top navbar-color-on-scroll">
        <div class="container">
       	  <a href="../../index.php">
			<div class="navbar-header example2" >
			
					<h3><img src="../../../assets/img/1.png" width="45px" alt="Ayushman Logo">
						<font color="#ffffff">AYUSHMAN</font>
					</h3>
			
			</div>
				</a>

            <div class="collapse navbar-collapse"></div>

        </div>
    </nav>

    <div class="wrapper">
        <div class="main-panel" style=" width: calc(100% - 100px); padding-right:100px;">
            <div class="content">
                <div class="container-fluid">

                    <!--		Slecting Data from  tbale user_profile_data 				-->




                    <div class="row" id="general">
                        <div class="col-md-12">
                            <div class="card">
                                <div class="card-header" data-background-color="green">
                                    <div align="right ">
                                        <a class="btn btn-success" data-toggle="modal" data-target="#myModal">Add
                                            Formula</a>



                                    </div>
                                    <h2 class="title"><b>Formula</b></h2>

                                </div>

                                <div class="row" style="padding:15px;  ">

                                    <div class="col-md-12">
                                        <!--		Slecting Data from  tbale user_profile_data 				-->



                                        <?php
						
						//	using prepare statement when selecting password
		$query_select = $con->prepare("SELECT * FROM for___general ");
		
		// binding parameter s-> string  , type of feild
//		$query_select_userData->bind_param("s", $_POST['login_id']);
		$query_select->execute();
		$result = $query_select->get_result();
						
						
					//fetching result would go here, but will be covered later
			if($result->num_rows === 0) {
				
				// function of creating session in session_manager.php
					 
				echo '<div class="alert alert-success m-3" style="align:center">No Formulas </div>';
			}else{
				
				$n=1;
		
						?>
                                        <table id="examples" class="table table-striped table-bordered"
                                            style="width:100%">
                                            <thead>
                                                <tr>
                                                    <th>Sl No</th>
                                                    <th>Frmula</th>
                                                    <th>Category</th>
                                                    <th>Sub-Category </th>
                                                    <th>Actions</th>

                                                </tr>
                                            </thead>
                                            <tbody>
                                                <?php 		//feching data in loop
			while($row = $result->fetch_assoc()) {
		 
			 
						?>

                                                <tr>
                                                    <td><?php echo $n++; ?></td>
                                                    <td><?php echo $row['name']; ?></td>
                                                    <td><?php echo $row['category']; ?></td>
                                                    <td><?php echo $row['sub_category']; ?></td>
                                                    <td><a href="add_formulas.php?id=<?php echo $row['id']; ?>"><i
                                                                class="fa fa-edit"></i></a>
                                                        <a onclick="return confirm('Are you sure?')"
                                                            href="../back_end/backend_general_formula.php?del_id_genformula=<?php echo $row['id']; ?>"
                                                            style="text-align: left;"><i class='fa fa-trash'
                                                                style='color:red'></i></a> <br />

                                                    </td>

                                                </tr>

                                                <?php } ?>
                                            </tbody>

                                        </table>
                                        <?php }  	?>

                                    </div>
                                </div>




                            </div>






                        </div>
                    </div>
                </div>
            </div>

        </div>
    </div>



    <!--	modal for add general form of Formula-->

    <div class="modal fade bs-example-modal-dialog" id="myModal" tabindex="-1" role="dialog"
        aria-labelledby="myLargeModalLabel" data-backdrop="static">
        <div class="modal-dialog modal-lg" role="document">
            <div class="modal-content">
                <!----->

                <div class="container-fluid">
                    <div class="card">
                        <div class="card-header" data-background-color="green">
                            <a href="index.php" class="close"><i class="material-icons">cancel</i></a>
                            <h4 class="title"><b>+</b>Add Formula</h4>

                        </div>
                        <div class="card-content">
                            <form method="post" enctype="multipart/form-data"
                                action="../back_end/backend_general_formula.php">
                                <!--------------------------Common NAME------------------------------------------------------------>
                               
								<div class="well" style="background-color: #f9fcf9;">
                                    <div class="row">

                                        <div class="col-md-6">

                                            <label class="control-label">Formula Title</label>
                                            <input type="text"  autofocus name="form_name"
                                                class="form-control" required>

                                        </div>
                                        <div class="col-md-6">
                                            <label class="control-label">Category</label>
                                            <input type="text"  autofocus name="form_Category"
                                                class="form-control" required>
                                        </div>
                                    </div>

                                </div>
							    <div class="well" style="background-color: #f9fcf9;">
                                    <div class="row">

                                        <div class="col-md-6">

                                            <label class="control-label">Sub-Category/System of Medicine</label>
                                            <input type="text"  autofocus name="form_Sub_Category"
                                                class="form-control" required>

                                        </div>
                                        <div class="col-md-6">
                                            <label class="control-label">Division</label>
                                            <input type="text"   autofocus name="form_Division"
                                                class="form-control" required>
                                        </div>
                                    </div>

                                </div>
								<div class="well" style="background-color: #f9fcf9;">
                                    <div class="row">

                                        <div class="col-md-6">

                                            <label class="control-label">Dosage Form System Of Medicine</label>
                                            <input type="text"  autofocus name="form_Dosage"
                                                class="form-control" required>

                                        </div>
                                        <div class="col-md-6">
                                            <label class="control-label">Dosage Form Under</label>
                                            <input type="text"   autofocus name="form_Dosage_under"
                                                class="form-control" required>
                                        </div>
                                    </div>

                                </div>
                                <div class="well" style="background-color: #f9fcf9;">
                                    <div class="row">

                                        <div class="col-md-6">

                                            <label class="control-label">Strength Of Contents</label>
                                            <input type="text"  autofocus name="form_strength_contents"
                                                class="form-control"  >

                                        </div>
                                        <div class="col-md-6">
                                            <label class="control-label">Strength Of Nutrision</label>
                                            <input type="text"   autofocus name="form_strength_nutrision"
                                                class="form-control"  >
                                        </div>
                                    </div>

                                </div>
							

                                <div class="well" style="background-color: #f9fcf9;">
                                    <div class="row">
                                        <div class="col-md-6">
                                            <div><br>
                                                <label>Select Icon Image</label>
                                                <input type="file"   name="icon_image" accept="image/*"
                                                    required>
                                            </div>
                                        </div>
                                        <div class="col-md-6">
                                            <div><br>
                                                <label>Image Tag</label>
                                                <input type="text"  name="icon_image_tag"
                                                    accept="image/*" class="form-control" required>
                                            </div>
                                        </div>

                                    </div>
                                </div>
                          




                                <br><br>
                                <a href="index.php" class="btn btn-danger pull-left"><i
                                        class="material-icons">cancel</i>CANCEL</a>
                                <button type="submit" name="btn_add_general" class="btn btn-success pull-right"><i
                                        class="material-icons">add</i>Next</button>
                                <div class="clearfix"></div>
                            </form>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <!--modal for add general form of Formula end-->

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

        var a = $('#examples').dataTable();
        console.log(a);
        // var table = $('#example').DataTable();
        // 
        //$('#container').css( 'display', 'block' );
        //table.columns.adjust().draw();




    });
    </script>
</body>
<?php include '../../../footer.php'; ?>