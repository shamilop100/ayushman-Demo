<?php 
 

include '../header.php'; 
  $note_id=$_REQUEST['id'];

 

$stmt_selct_general_notes = $con->prepare("SELECT heading,notes,photo FROM dictionary WHERE id=?");
$stmt_selct_general_notes->bind_param("i", $note_id );

 
$stmt_selct_general_notes->execute();
$stmt_selct_general_notes->store_result();
$stmt_selct_general_notes->bind_result($heading, $notes,$photo);
$stmt_selct_general_notes->fetch();
 
?>

<style>
#scroll{
    overflow-y: scroll;
     height:70vh;
}
</style>

<link href="../../css/datatable_.css" rel="stylesheet">
<link href="../../css/data_table.min.css" rel="stylesheet">
<script src="../../tinymce/tinymce.min.js"
    referrerpolicy="origin"></script>
<body background=" ../../assets/img/back.jpg">
    <nav class="navbar navbar-transparent navbar-fixed-top navbar-color-on-scroll">
        <div class="container">
           	 <a href="index.php">
			<div class="navbar-header example2" >
			
					<h3><img src="../../assets/img/1.png" width="45px" alt="Ayushman Logo">
						<font color="#ffffff">AYUSHMAN</font>
					</h3>
			
			</div>
				</a>

            <div class="collapse navbar-collapse">
                <div align="right ">
                  	<button type="submit"   data-toggle="modal" data-target="#myModal" class="open-AddBookDialog btn btn-success pull-right"><i class="material-icons ">add</i> Add More Notes</button>



                </div>
            </div>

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

                                    <h2 class="title"><b><?php echo $heading; ?></b></h2>

                                </div>

                                <div class="row" style="padding:15px;  " id="scroll">

                                    <div class="col-md-12">
                                        <!--		Slecting Data from  tbale user_profile_data 				-->


			<!--			php for selecting the general detailes of drugs end-->
			<div class="row" style="padding-left:15px; padding-right:15px">
				<div class="card-content col-md-12">
			 	
 
 
 
				 
					 
						<?php

 
 
    ?>
						<table class="table" id="dataTable" width="100%" cellspacing="0" >
							<tbody>
								<tr>
									<td width="80%">
										<p align="justify"><?php if ($notes != "") {
        echo $notes ;
    }?></p>
									</td>
<?php if($photo!="../images/No_Image.png"){ ?>
									<td width="10%">

										<img src="<?php echo $photo; ?>" style="width:100px;" />
									 
									</td>
<?php } ?>
								 
								</tr>
							</tbody>
						</table>
				 


				</div>
			</div>

                                        <?php
						
						//	using prepare statement when selecting password
		$query_select = $con->prepare("SELECT * FROM notes where ref_id=? and ref_tableName=? and context=?   ");
		
	 
        $query_select->bind_param("iss",  $note_id, $ref_table, $context);
         $context='DICTIONARY';
        $ref_table='dictionary';
		$query_select->execute();
		$result = $query_select->get_result();
						
						
					//fetching result would go here, but will be covered later
			if($result->num_rows === 0) {
				
				// function of creating session in session_manager.php
					 
				// echo '<div class="alert alert-success m-3" style="align:center">No Dictionary </div>';
			}else{
				
                $n=1;
                while ($result_ = $result->fetch_assoc()) {
		
						?>
                                  
<h4><b>
<font color="green"><?php echo $result_['heading']; ?></font>
</b></h4>
 
				 
					 
						<?php

    $description = $result_['notes'];
 
    ?>
						<table class="table" id="dataTable" width="100%" cellspacing="0" >
							<tbody>
								<tr>
									<td width="80%">
										<p align="justify"><?php if ($description != "") {
        echo $description ;
        
    }?></p>
									</td>
 
									<td width="10%">

										<img src="<?php echo $result_['photo']; ?>" style="width:100px;" />
									 
									</td>
                                    	<td width="10%"><a onclick="edit_note_modal(<?php echo $result_['id']; ?>);">
											<i class='fa fa-edit' style='color:green; cursor: pointer;'></i>

										</a>

										<a onclick="return confirm('Are you sure?');" href="backend_dictionary.php?del_id_notes=<?php echo $result_['id']; ?>">
											<i class='fa fa-trash'  style='color:green; color:red '></i>

										</a>
									</td>
 
								 
								</tr>
							</tbody>
						</table>       
                                        <?php }  }	?>

                                    </div>
                                </div>
 

                            </div>






                        </div>
                    </div>
                </div>
            </div>

        </div>
    </div>



    <!--	modal for add general form of Diseases-->

    <div class="modal fade bs-example-modal-dialog" id="myModal" tabindex="-1" role="dialog"
        aria-labelledby="myLargeModalLabel" data-backdrop="static">
        <div class="modal-dialog modal-lg" role="document">
            <div class="modal-content">
                <!----->

                <div class="container-fluid">
                    <div class="card">
                        <div class="card-header" data-background-color="green">
                            <a href="" class="close"><i class="material-icons">cancel</i></a>
                            <h4 class="title"><b>+</b>Add More Notes</h4>

                        </div>
                        <div class="card-content">
                            <form method="post" enctype="multipart/form-data"
                                action="backend_dictionary.php">
                                <!--------------------------Common NAME------------------------------------------------------------>

<input type="hidden" value="<?php echo  $note_id ; ?>" name="ref_id">
                        
                                <div class="well" style="background-color: #f9fcf9;">
                                    <div class="row">
                                        <div class="col-md-12">
                                            <div class="form-group label-floating">
                                                <label class="control-label">Description</label>
                                                <textarea cols="40" rows="5" name="note_description"
                                                    class="form-control textarea_tinymce"></textarea>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="row">
                                        <div class="col-md-6">
                                            <div class="form-group label-floating">
                                                <label class="control-label">Link</label>
                                                <input type="text" name="note_link" class="form-control">
                                            </div>
                                        </div>

                                        <div class="col-md-6">
                                            <div class="form-group label-floating">
                                                <label class="control-label">Link Word</label>
                                                <input type="text" name="note_link_word" class="form-control">
                                            </div>
                                        </div>
                                    </div>
                                </div>


                                <div class="well" style="background-color: #f9fcf9;">
										<div class="row">
											<div class="col-md-6">
												<div><br>
													<label>Select Image</label>
													<input type="file"   name="note_photo" accept="image/*">
												</div>
											</div>
											<div class="col-md-6">
												<div class="form-group label-floating">
													<label class="control-label">Photo Tag</label>
													<input type="text"   name="note_photo_tag" class="form-control" value="">
												</div>
											</div>
										</div>
									</div>
											

                                <br><br>
                                <a href="" class="btn btn-danger pull-left"><i
                                        class="material-icons">cancel</i>CANCEL</a>
                                <button type="submit" name="add_more_notes" class="btn btn-success pull-right"><i
                                        class="material-icons">add</i>Next</button>
                                <div class="clearfix"></div>
                            </form>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <!--modal for add general form of Diseases end-->

    
<!-- model edit notes/ description -->

<div class="modal fade modal-drug" id="modalEdit_description">
	<div class="modal-dialog modal-lg">
		<div class="modal-content">

			<div class="container-fluid">
				<div class="row">
					<div class="col-md-12">
						<div class="card">
							<div class="card-header" data-background-color="green">
								<button type="button" class="close" data-dismiss="modal" aria-hidden="true">&times;</button>
								<h4 class="title"> <b> Edit More Notes </b></h4>
							</div>
							<div class="card-content">
								<form method="post" enctype="multipart/form-data" action="backend_dictionary.php">

                <div id="results_edit_note">
									
											
                                    </div>
											 
									
									
									<button type="submit" name="edit_more_notes" class="btn btn-success pull-right"><i class="material-icons ">add</i> Update</button>
								
                                </form></div>
					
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



function edit_note_modal(note_id) {
 
 
    
    $.ajax({
        type: "POST",
        url: "ajax_edit.php",
        data: "note_id_more=" + note_id,
        cache: false,

        success: function(response) {
    
            if (response) {
               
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



// function for deleting the image of table
function delete_image(image_id, new_icon_name_hidden_filed_id, id_of_button_to_hide) {


if (confirm("Are you sure")) {
    //1. set the image src attribute to the 'noimage.png'
    document.getElementById(image_id).setAttribute("src", "images/No_Image.png");
    // 2. set the newimage hidden field to 'noimage' 
    document.getElementById(new_icon_name_hidden_filed_id).setAttribute("value", "images/No_Image.png");

    // hide delete icon when cilck delete

    $("#" + id_of_button_to_hide).attr('style', 'display:none');
}

}




// function for changing image when click change file
function readURL(input, preview_img_id, id_of_button_to_hide, id_of_button_to_show) {

// alert(id_of_button_to_hide);
if (input.files && input.files[0]) {
    var reader = new FileReader();

    reader.onload = function(e) {
        $('#' + preview_img_id).attr('src', e.target.result);
    }

    reader.readAsDataURL(input.files[0]);
}





// hide and show of icons
$("#" + id_of_button_to_hide).attr('style', 'display:none');
$("#" + id_of_button_to_show).attr('style', 'display:block');


}



// function for reset image when click reload icon in edit modal

function reset_image_fnc(old_iamge, id_of_imageTag, id_of_button_to_hide, id_of_button_to_show, id_of_file_input) {
// 1 . get the value of image on database , that stored in text feild as hiiden
var image_path = $('#' + old_iamge).val();

// 2 . set the value to the image tag
$('#' + id_of_imageTag).attr('src', image_path);
// hide and show of icons
$("#" + id_of_button_to_hide).attr('style', 'display:none');
$("#" + id_of_button_to_show).attr('style', 'display:block');

//   alert(id_of_file_input);
document.getElementById(id_of_file_input).value = "";


}


// section for text aera editing option that in tinymce pluggin
tinymce.init({
selector: '.textarea_tinymce',
plugins: "paste",
menubar: false,
toolbar: true,
paste_as_text: true,
toolbar: 'bold italic underline |superscript | subscript'
});



    </script>
</body>
<?php include '../../footer.php'; ?>