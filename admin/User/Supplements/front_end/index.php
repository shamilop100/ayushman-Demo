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
			<div class="navbar-header example2" >
			
				  <h3><img src="../../../assets/img/1.png" width="45px" alt="Ayushman Logo">
			 <font color="#ffffff">AYUSHMAN</font>  </h3>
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

                                    <h2 class="title"><b>Supplements</b></h2>

                                </div>

                                <div class="row" style="padding:15px;  ">

                                    <div class="col-md-12">
                                        <!--		Slecting Data from  tbale user_profile_data 				-->



                                        <?php
						
						//	using prepare statement when selecting password
		$query_select = $con->prepare("SELECT * FROM suppliments___general ");
		
		// binding parameter s-> string  , type of feild
//		$query_select_userData->bind_param("s", $_POST['login_id']);
		$query_select->execute();
		$result = $query_select->get_result();
						
						
					//fetching result would go here, but will be covered later
			if($result->num_rows === 0) {
				
				// function of creating session in session_manager.php
					 
				echo '<div class="alert alert-success m-3" style="align:center">No Supplements </div>';
			}else{
				
				$n=1;
		
						?>
                                        <table id="examples" class="table table-striped table-bordered"
                                            style="width:100%">
                                            <thead>
                                            <tr>
                                                    <th>Sl No</th>
                                                    <th>supplements</th>
                                                    <th>Category</th>
                                                    <th>Sub Category </th>
													<th>Molecular Mass </th>
                                                  

                                                </tr>
                                            </thead>
                                            <tbody>
                                                <?php 		//feching data in loop
			while($row = $result->fetch_assoc()) {
		 
			 
						?>
   <tr>
                                                    <td><?php echo $n++; ?></td>
                                                    <td>
                                                        <a
                                                            href="suppliments.php?id=<?php echo $row['id']; ?>"><?php echo $row['name']; ?></a>

                                                    </td>
                                                  
                                                    <td><?php echo $row['category']; ?></td>
                                                    <td><?php echo $row['sub_category']; ?></td>
													<td><?php echo $row['molecular_mass']; ?></td>	
                                                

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