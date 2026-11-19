<?php
/*
 * NOTES popup image helper.
 * $photo is what the upload code stored in notes.photo, e.g. "../images/Natural_contents/x.jpg"
 * (relative to the section's back_end/front_end folder). The real file lives in
 * admin/Admin/<section>/images/..., so leading "../" is dropped and the rest is looked up there.
 * If the value is empty, unsafe or the file is missing, the "No Image" placeholder URL is returned.
 */
if (!function_exists('notes_popup_img_src')) {
    function notes_popup_img_src($root_uri, $fold, $photo)
    {
        $base        = rtrim($root_uri, '/') . '/Admin/';
        $placeholder = $base . 'Drugs/images/No_Image.png';
        $rel = ltrim(preg_replace('#^(\.\.?/)+#', '', trim((string) $photo)), '/');
        if ($rel === '' || strpos($rel, '..') !== false || strpos($rel, "\0") !== false
            || !is_file(__DIR__ . '/Admin/' . $fold . '/' . $rel)) {
            return $placeholder;
        }
        return $base . $fold . '/' . implode('/', array_map('rawurlencode', explode('/', $rel)));
    }
}
?>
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
	 

 
            include_once __DIR__ . '/constant-values.php';   // DEMO: $ROOT_URI (was a hardcoded XAMPP address)
            $NOTES_PLACEHOLDER = notes_popup_img_src($ROOT_URI, $fold, '');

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
                <img src="<?php echo htmlspecialchars(notes_popup_img_src($ROOT_URI, $fold, $row_natural_notes['photo']), ENT_QUOTES, 'UTF-8'); ?>" width="100%"
                    style="border:solid" onerror="this.onerror=null;this.src='<?php echo htmlspecialchars($NOTES_PLACEHOLDER, ENT_QUOTES, 'UTF-8'); ?>';">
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
	 

 
            include_once __DIR__ . '/constant-values.php';   // DEMO: $ROOT_URI (was a hardcoded XAMPP address)
            $NOTES_PLACEHOLDER = notes_popup_img_src($ROOT_URI, $fold, '');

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
             
                <img src="<?php echo htmlspecialchars(notes_popup_img_src($ROOT_URI, $fold, $row_natural_notes['photo']), ENT_QUOTES, 'UTF-8'); ?>" width="100%"
                    style="border:solid" onerror="this.onerror=null;this.src='<?php echo htmlspecialchars($NOTES_PLACEHOLDER, ENT_QUOTES, 'UTF-8'); ?>';">
             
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