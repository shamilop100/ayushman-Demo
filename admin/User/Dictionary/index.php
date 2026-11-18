<?php 
 

include '../../header.php'; 

// modal for modal notes view
include 'modal_notes.php';
?>


<script src="../../vendor/jquery/jquery.min.js"></script>
<link href="../../css/datatable_.css" rel="stylesheet">
<link href="../../css/data_table.min.css" rel="stylesheet">
<script src="../../tinymce/tinymce.min.js"
    referrerpolicy="origin"></script>

    <style>
    
     @media print {
	nav * {display: none !important;}
    
    .main-menu{border-right: none !important;}
       a[href]:after {
    content: none !important;
  }
   body * {
    visibility: hidden;
  }
  #section-to-print, #section-to-print * {
    visibility: visible;
  }
  #section-to-print {
    position: absolute;
    left: 0;
    top: 0;
  }
    }</style>
<body background=" ../../assets/img/back.jpg">
    <nav class="navbar navbar-transparent navbar-fixed-top navbar-color-on-scroll">
        <div class="container">
         <a href="../../index.php">
			<div class="navbar-header example2" >
			
				  <h3><img src="../../assets/img/1.png" width="45px" alt="Ayushman Logo">
			 <font color="#ffffff">AYUSHMAN</font>  </h3>
			</div>
				</a>

        

        </div>
    </nav>

    <div class="wrapper">
        <div class="main-panel" style=" width: calc(100% - 10px); padding-right:10px;">
            <div class="content">
                <div class="container-fluid">

                    <!--		Slecting Data from  tbale user_profile_data 				-->




                    <div class="row" id="general">
                        <div class="col-md-12">
                            <div class="card">
                                <div class="card-header" data-background-color="green">

                                    <h2 class="title"><b>Dictionary</b></h2>

                                </div>

                                <div class="row" style="padding:15px;  ">

                                    <div class="col-md-12">
                                        <!--		Slecting Data from  tbale user_profile_data 				-->



                                        <?php
						
						//	using prepare statement when selecting password
		$query_select = $con->prepare("SELECT * FROM dictionary   ");
		
		// binding parameter s-> string  , type of feild
//		$query_select_userData->bind_param("s", $_POST['login_id']);
		$query_select->execute();
		$result = $query_select->get_result();
						
						
					//fetching result would go here, but will be covered later
			if($result->num_rows === 0) {
				
				// function of creating session in session_manager.php
					 
				echo '<div class="alert alert-success m-3" style="align:center">No Dictionary </div>';
			}else{
				
				$n=1;
		
						?>
                                        <table id="examples" class="table table-striped table-bordered"
                                            style="width:100%">
                                            <thead>
                                                <tr>
                                                    <th>Sl No</th>
                                                    <th>Diseases</th>

                                                    <th>Actions</th>

                                                </tr>
                                            </thead>
                                            <tbody>
                                                <?php 		//feching data in loop
			while($row = $result->fetch_assoc()) {
		 
			 
						?>

                                                <tr>
                                                    <td><?php echo $n++; ?></td>
                                                    <td><?php echo $row['heading']; ?></td>


                                                    <td width="10%"> 
                                                    <a onclick="open_notes_modal(<?php echo $row['id']; ?>,'dictionary');"><i
                                    class="fa fa-sticky-note-o" aria-hidden="true"
                                    style='color:blue; cursor: pointer; font-size:15px;'></i>
                            </a>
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


  







    <!--link for datatable-->
    <script src="../../vendor/datatables/jquery.dataTables.min.js"></script>
    <script src="../../vendor/datatables/dataTables.bootstrap4.min.js"></script>
    <!--link for datatable end-->
    <script>
    $(document).ready(function() {


        $('#examples').dataTable({
            "scrollY": "290px",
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

    tinymce.init({
    selector: '.textarea_tinymce',
    plugins: "paste",
    menubar: false,
    toolbar: true,
    paste_as_text: true,
    toolbar: 'bold italic underline | superscript | subscript'
});


 

// function for show notes modal

function open_notes_modal(note_id, tableName) {
 

   
    $.ajax({
        type: "POST",
        url: "modal_notes.php",
        data: "note_id=" + note_id + "&tableName=" + tableName,
        cache: false,

        success: function(response) {
           
            if (response) {
            
                $("#modal_view_notesMain").modal("show");
                $("#note_view_description").html(response);
            }
        }

    });
}

 


 

    </script>
</body>
<?php include '../../footer.php'; ?>