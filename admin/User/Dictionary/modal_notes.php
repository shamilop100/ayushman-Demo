<!-- modal for notes -->
<div class="modal fade modal-drug" id="modal_view_notesMain">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">

            <div class="container-fluid">
                <div class="row" id="section-to-print">
                    <div class="col-md-12">
                        <div class="card">
                            <div class="card-header" data-background-color="green">
                                <button type="button" class="close" data-dismiss="modal"
                                    aria-hidden="true">&times;</button>
                                <h4 class="title"> <b> NOTES </b></h4>
                            </div>
                            <div class="card-content">

                                <div id="note_view_description">


                                </div>






                            </div>

                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>



<!-- ajax for modal notes -->


<!-- edit note on general drugs on add drugs -->


<?php 

if(isset($_REQUEST['note_id'])){
		 
	
    include '../../dbConnect.php';
              $note_id=$_REQUEST['note_id'];
        
 
	 

 
            $ROOT_URI = 'http://localhost/FRZ_PROJECTS/7%20.%20AYUSHMAN%20NEW/MRK%2010.1/';
             $ROOT_URI_IMG =  $ROOT_URI.'/Admin/Dictionary';

//		selecting data from the table notes using prepaid statement
$stmt_selct_general_notes = $con->prepare("SELECT heading,notes,photo,photo_tag FROM dictionary WHERE id=?");
$stmt_selct_general_notes->bind_param("i", $note_id );

 
$stmt_selct_general_notes->execute();
$stmt_selct_general_notes->store_result();
$stmt_selct_general_notes->bind_result($heading, $notes,$photo,$photo_tag);
$stmt_selct_general_notes->fetch();
 


    
         
 ?>


<div class="well" style="background-color: #f9fcf9;">
    <div class="row">

        <div class="col-md-12">
            <div class="col-md-6 mt-5" style="margin-top: 30px;">
         
                <?php if($photo!="" && $photo!="images/No_Image.png"){ ?>
                <img src="<?php echo $ROOT_URI_IMG ?>/<?php echo $photo; ?>" width="100%"
                    style="border:solid">
                <?php  } ?>
                <br>
                <p style="text-align:center; font-weight: bold;"><?php echo $photo_tag; ?></p>
            </div>

            <h3>
                <?php echo $heading; ?>
            </h3>
            <p align="justify"><?php echo $notes; ?></p>
        </div>

    </div>
<hr>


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
      $result_['photo'];
 
    ?>
						<table class="table" id="dataTable" width="100%" cellspacing="0" >
							<tbody>
								<tr>
									<td width="80%">
										<p align="justify"><?php if ($description != "") {
        echo $description ;
    }?></p>
									</td>
<?php if($result_['photo']!="images/No_Image.png"){ ?>
									<td width="10%">

										<img src="<?php echo  $ROOT_URI_IMG.'/'.$result_['photo']; ?>" style="width:100px;" />
									 
								 </td>
<?php } ?>
								 
								</tr>
							</tbody>
						</table>       
                                        <?php }  }	?>




</div>

<?php
             
}
      ?>



 