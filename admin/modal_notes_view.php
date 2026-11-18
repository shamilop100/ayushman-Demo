<!-- modal for notes -->
<div class="modal fade modal-drug" id="modal_view_notesMain">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">

            <div class="container-fluid">
                <div class="row">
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
		 
	
    include 'dbConnect.php';
             $note_id=$_REQUEST['note_id'];
            $tableName=$_REQUEST['tableName'];

       if($tableName=="notes"){
           $fold='Drugs';
       }else if($tableName=="suppliments___note"){
        $fold='Supplements';
       }
       else if($tableName=="for___notes"){
        $fold='Formula';
       } else if($tableName=="modal___notes"){
        $fold='Modalities';
       }
       
       else{
        $fold='Diseases';
       }
	 

 
            $ROOT_URI = 'http://localhost/FRZ_PROJECTS/7%20.%20AYUSHMAN%20NEW/MRK%2010.1/';
             $ROOT_URI_IMG =  $ROOT_URI.'/Admin/'.$fold.'/';

//		selecting data from the table notes using prepaid statement
    
$query_select_notes= $con->prepare("SELECT * FROM $tableName where id=?");
$query_select_notes->bind_param("i", $note_id);
$query_select_notes->execute();
		$result_natural_notes = $query_select_notes->get_result();
				
            while($row_natural_notes = $result_natural_notes->fetch_assoc()) {  
                  
 ?>


<div class="well" style="background-color: #f9fcf9;">
    <div class="row">

        <div class="col-md-12">
            <div class="col-md-6 mt-5" style="margin-top: 30px;">
                <?php if($row_natural_notes['photo']!=""){ ?>
                <img src="<?php echo $ROOT_URI_IMG ?>/<?php echo $row_natural_notes['photo']; ?>" width="100%"
                    style="border:solid">
                <?php }else{
                echo ' <img src="'.  $ROOT_URI_IMG .'/images/No_Image.png" width="100%" style="border:solid">';
            } ?>
                <br>
                <p style="text-align:center; font-weight: bold;"><?php echo $row_natural_notes['photo_tag']; ?></p>
            </div>

          <h3>
                <?php echo $row_natural_notes['heading']; ?>
            </h3>
            <p align="justify"><?php echo $row_natural_notes['notes']; ?></p>
        </div>

    </div>
</div>









<?php
            }
}
      ?>





      
<?php 

if(isset($_REQUEST['note_id_user'])){
		 
	
    include 'dbConnect.php';
             $note_id=$_REQUEST['note_id_user'];
           $tableName=$_REQUEST['tableName'];

       if($tableName=="notes"){
           $fold='Drugs';
       }else if($tableName=="suppliments___note"){
        $fold='Supplements';
       }
       else if($tableName=="for___notes"){
        $fold='Formula';
       } else if($tableName=="modal___notes"){
        $fold='Modalities';
       }
       else{
        $fold='Diseases';
       }
	 

 
            $ROOT_URI = 'http://localhost/FRZ_PROJECTS/7%20.%20AYUSHMAN%20NEW/MRK%2010.1/';
             $ROOT_URI_IMG =  $ROOT_URI.'/Admin/'.$fold.'/';

//		selecting data from the table notes using prepaid statement
    
$query_select_notes= $con->prepare("SELECT * FROM $tableName where id=?");
$query_select_notes->bind_param("i", $note_id);
$query_select_notes->execute();
		$result_natural_notes = $query_select_notes->get_result();
				
            while($row_natural_notes = $result_natural_notes->fetch_assoc()) {  
                  
 ?>


<div class="well" style="background-color: #f9fcf9;">
    <div class="row">

        <div class="col-md-12">
        <?php if($row_natural_notes['photo']!=""  && $row_natural_notes['photo']!="../images/No_Image.png"){ ?>
            <div class="col-md-6 mt-5" style="margin-top: 30px;">
             
                <img src="<?php echo $ROOT_URI_IMG ?>/<?php echo $row_natural_notes['photo']; ?>" width="100%"
                    style="border:solid">
             
                <br>
                <p style="text-align:center; font-weight: bold;"><?php echo $row_natural_notes['photo_tag']; ?></p>
            </div>
            <?php }else{
                echo ' ';
            } ?>
            <h3>
                <?php echo $row_natural_notes['heading']; ?>
            </h3>
            <p align="justify"><?php echo $row_natural_notes['notes']; ?></p>
        </div>

    </div>
</div>









<?php
            }
}
      ?>