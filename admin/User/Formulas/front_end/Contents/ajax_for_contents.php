 










<!-- ajax for basic name of content in content table, when click other names icon ------------------------------>





<?php





 

if(isset($_REQUEST['type_of_content'])){
		 
	
    include '../../../../dbConnect.php';
           $type_of_content=$_REQUEST['type_of_content'];
        
          $content_id=$_REQUEST['content_id'];

//  if type is drugs, show drugs names

if($type_of_content==0){

   
        
      
 
    
$query_select_name_drug= $con->prepare("SELECT name,language FROM drug___single_drug_names WHERE drug_id=? AND drug_id IN (SELECT id FROM drug___single_drug WHERE demo_hidden = 0) ORDER BY `drug___single_drug_names`.`language` ASC");
$query_select_name_drug->bind_param("i", $content_id);
$query_select_name_drug->execute();
		$result_names_drug = $query_select_name_drug->get_result();
        
    
    $ref_name=7;
            while($row_names_drug = $result_names_drug->fetch_assoc()) {
   
              $dot=":";
              if($row_names_drug['language']==0){
                $name="Common Names";
              }else if($row_names_drug['language']==1){
                $name="Scientific Names";
              }else if($row_names_drug['language']==2){
                $name="Sanskrit Names";
              }else if($row_names_drug['language']==3){
                $name="Hindi Names";
              }else if($row_names_drug['language']==4){
                $name="Urdu Names";
              }else if($row_names_drug['language']==5){
                $name="Tamil Names ";
              }else if($row_names_drug['language']==6){
                $name="Malayalam Names ";
              } 
              
              else{
                $name="";
                $dot="";
              }
 ?>
<br>
<div class="row  " align="left">
    <?php if($ref_name!=$row_names_drug['language']){ ?>

    <hr>
    <div class="col-md-5">
        <b><?php echo $name ?></b>
    </div>
    <div class="col-md-1"> <b>
            <?php  if($dot!=""){ echo $dot; } ?></b>
    </div>
    <?php $ref_name=$row_names_drug['language']; }else{ ?>
    <div class="col-md-5">

    </div>
    <div class="col-md-1">

    </div>

    <?php } ?>

    <div class="col-md-6">
        <?php echo $row_names_drug['name']; ?>
    </div>
</div>



<?php
            }
}else if($type_of_content==1){ 
// <!-- if type is suppliments, show suppliments names -->

   
      
 
    
$query_select_name_suppl= $con->prepare("SELECT name,name_category FROM suppliments___general_names WHERE suppl_id=? ORDER BY `suppliments___general_names`.`name_category` ASC");
$query_select_name_suppl->bind_param("i", $content_id);
$query_select_name_suppl->execute();
		$result_names_suppl = $query_select_name_suppl->get_result();
        
    
    $ref_name=7;
            while($row_names_suppl = $result_names_suppl->fetch_assoc()) {
   
              $dot=":";
              if($row_names_suppl['name_category']==0){
                $name="Chemical Names";
              }else if($row_names_suppl['name_category']==1){
                $name="Molecular Names/ Molecular Formula";
              }else if($row_names_suppl['name_category']==2){
                
                $name="Generic Names";
              }
              
              else{
                $name="";
                $dot="";
              }
 ?>
<br>
<div class="row  " align="left">
    <?php if($ref_name!=$row_names_suppl['name_category']){ ?>

    <hr>
    <div class="col-md-5">
        <b><?php echo $name ?></b>
    </div>
    <div class="col-md-1"> <b>
            <?php  if($dot!=""){ echo $dot; } ?></b>
    </div>
    <?php $ref_name=$row_names_suppl['name_category']; }else{ ?>
    <div class="col-md-5">

    </div>
    <div class="col-md-1">

    </div>

    <?php } ?>

    <div class="col-md-6">
        <?php echo $row_names_suppl['name']; ?>
    </div>
</div>

<?php
            }
}else{
?>

<!-- if type is formula, show formula names -->
<?php
    
    $query_select_name_for= $con->prepare("SELECT other_names	 FROM for___other_name WHERE for_id=?  ");
    $query_select_name_for->bind_param("i", $content_id);
    $query_select_name_for->execute();
        $result_names_for = $query_select_name_for->get_result();

        while($row_names_for = $result_names_for->fetch_assoc()) {
?>

<div class="row  " align="left">
    <div class="col-md-5">
        <b>Other Name</b>
    </div>

    <div class="col-md-1"> :</div>
    <div class="col-md-6">
        <?php echo $row_names_for['other_names']; ?>
    </div>

    <?php
        }
}
    
}
?>




<!-- php for ajax for showing detailes of reference -->



<?php





 

if(isset($_REQUEST['refid'])){
		 
	
    include '../../../../dbConnect.php';
         $refid=$_REQUEST['refid'];

//		selecting data from the table notes using prepaid statement
    
$query_select_notes= $con->prepare("SELECT * FROM for___references where id=? ");
$query_select_notes->bind_param("i", $refid);
$query_select_notes->execute();
		$result_notes = $query_select_notes->get_result();
				
            while($row_notes = $result_notes->fetch_assoc()) {
                  
 ?>


<input type="hidden" name="refid" value="<?php echo $row_notes['id']; ?>">


<div class="well" style="background-color: #f9fcf9;">
    <div class="row">

        <div class="col-md-12">


            <h3>
                <?php echo $row_notes['reference']; ?>
            </h3>
            <p align="justify"><?php echo $row_notes['description']; ?></p>
        </div>

    </div>
</div>






<?php
            }
}
    

?>






 