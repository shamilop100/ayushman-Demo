<!--  ajax section for drug  ---------------------------------------------------------------------->




<?php



if(isset($_REQUEST['drug_names'])){
		 
	
    include '../../../dbConnect.php';
         $drug_names=$_REQUEST['drug_names'];
         $language=$_REQUEST['language'];

      if($language=='common_name'){
        $language_id=0;
      }else if($language=='scientific_name'){
        $language_id=1;
      }else if($language=='Sanskrit_name'){
        $language_id=2;
      }else if($language=='Hindi_name'){
        $language_id=3;
      }else if($language=='Urdu_name'){
        $language_id=4;
      }else if($language=='Tamil_name'){
        $language_id=5;
      }else{
        $language_id=6;
      }


    
      
//		selecting data from the table notes using prepaid statement
    
$query_select_name= $con->prepare("SELECT drug_Name FROM drug___single_drug WHERE id=(SELECT drug_id FROM drug___single_drug_names WHERE NAME=? and language=?)");
$query_select_name->bind_param("si", $drug_names,$language_id);
$query_select_name->execute();
		$result_names = $query_select_name->get_result();
				
            while($row_names = $result_names->fetch_assoc()) {
                  
 ?>


<div class="col-md-12">
    <label> Drug Name </label>
    <input type="text" name="drug_name_drug" class="form-control" value="<?php echo $row_names['drug_Name']; ?>"
        autocomplete="off" readonly>
</div>






<?php
            }
}
    

?>




<!-- ajax for add suppliments --------------------------------------------------------------------->






<?php





 

if(isset($_REQUEST['suppliment_name'])){
		 
	
    include '../../../dbConnect.php';
         $suppliment_name=$_REQUEST['suppliment_name'];
      

      
//		selecting data from the table notes using prepaid statement
    
$query_select_name= $con->prepare("SELECT category,sub_category FROM suppliments___general WHERE name=?");
$query_select_name->bind_param("s", $suppliment_name);
$query_select_name->execute();
		$result_names = $query_select_name->get_result();
				
            while($row_names = $result_names->fetch_assoc()) {
                  
 ?>


<div class="col-md-6">
    <label> Category </label>
    <input type="text" name="Category_suppliments" class="form-control" autocomplete="off"
        value="<?php echo $row_names['category']; ?>" readonly>
</div>
<div class="col-md-6">
    <label> Sub Category </label>
    <input type="text" name="sub_category_suppliments" class="form-control" autocomplete="off"
        value="<?php echo $row_names['sub_category']; ?>" readonly>
</div>





<?php
            }
}
    

?>




<!-- ajax for adding formula -------------------------------------------------------------------------->



<?php





 

if(isset($_REQUEST['formula_name'])){
		 
	
    include '../../../dbConnect.php';
         $formula_name=$_REQUEST['formula_name'];
      

      
//		selecting data from the table notes using prepaid statement
    
$query_select_name= $con->prepare("SELECT category,sub_category FROM for___general WHERE name=?");
$query_select_name->bind_param("s", $formula_name);
$query_select_name->execute();
		$result_names = $query_select_name->get_result();
				
            while($row_names = $result_names->fetch_assoc()) {
                  
 ?>


<div class="col-md-6">
    <label> Category </label>
    <input type="text" name="category_name_formula" class="form-control" autocomplete="off"
        value="<?php echo $row_names['category']; ?>" readonly>
</div>
<div class="col-md-6">
    <label> Sub Category </label>
    <input type="text" name="sub_category_name_formula" class="form-control" autocomplete="off"
        value="<?php echo $row_names['sub_category']; ?>" readonly>
</div>





<?php
            }
}
    

?>




<!-- ajax for legal status setting  ----------------------------------------------------------------------->






<?php





 

if(isset($_REQUEST['type_of_condent'])){
		 
	
    include '../../../dbConnect.php';
         $type_of_condent=$_REQUEST['type_of_condent'];
         $value=$_REQUEST['value'];
         
         $table_name="";

         if($type_of_condent=='formula'){
           


           $stmt_formula = $con->prepare("SELECT id FROM for___general WHERE name=?");
           $stmt_formula->bind_param("s", $value);
           $stmt_formula->execute();
           $stmt_formula->store_result();
          
           $stmt_formula->bind_result($id);
           $stmt_formula->fetch();
           
           $id; //Output:
           $table_name="for___legal_status";
           $type_id="for_id";
          //  $stmt_formula->close();


        


         }
         else if($type_of_condent=='suppliment'){

          $stmt_suppliment = $con->prepare("SELECT id FROM suppliments___general WHERE name=?");
          $stmt_suppliment->bind_param("s", $value);
          $stmt_suppliment->execute();
          $stmt_suppliment->store_result();
         
          $stmt_suppliment->bind_result($id);
          $stmt_suppliment->fetch();
          
          $id; //Output:
      $table_name="suppliments___legal_status";
      $type_id="suppl_id";
         }
         else{


          $stmt_drugs = $con->prepare("SELECT id FROM drug___single_drug WHERE id=(SELECT drug_id FROM drug___single_drug_names WHERE NAME=? )");
          $stmt_drugs->bind_param("s", $value);
          $stmt_drugs->execute();
          $stmt_drugs->store_result();
         
          $stmt_drugs->bind_result($id);
          $stmt_drugs->fetch();
          
          $id; //Output:
      $table_name="drug___legal_status";
        $type_id="single_drug_id";
          
         }
      

      
//		selecting data from the table notes using prepaid statement
    
$query_select_name= $con->prepare("SELECT legal_status,id FROM $table_name WHERE $type_id=?");
$query_select_name->bind_param("i",$id);
$query_select_name->execute();
		$result_names = $query_select_name->get_result();
				
     $numberofrows = $result_names->num_rows; 
                  
 ?>

<label> Legal Status </label>


<?php if($numberofrows!=0)
{

?>


<select name="legalStatus_content" class="form-control">

    <?php   while($row_names = $result_names->fetch_assoc()) { ?>
<option value=""></option>
    <option value="<?php echo $row_names['id']; ?>"><?php echo $row_names['legal_status']; ?></option>
    <?php } ?>

</select>

<?php }else{ ?>
<select name="legalStatus_content" class="form-control">
    <option value="0">No Legal Status</option>
</select>
<?php
    }
            }

    

?>











<!-- ajax for basic name of content in content table, when click other names icon ------------------------------>





<?php





 

if(isset($_REQUEST['type_of_content'])){
		 
	
    include '../../../dbConnect.php';
           $type_of_content=$_REQUEST['type_of_content'];
        
          $content_id=$_REQUEST['content_id'];

//  if type is drugs, show drugs names

if($type_of_content==0){

   
        
      
 
    
$query_select_name_drug= $con->prepare("SELECT name,language FROM drug___single_drug_names WHERE drug_id=? ORDER BY `drug___single_drug_names`.`language` ASC");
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











    <!-- --------------editing the condenet  -->



    <?php


if(isset($_REQUEST['id_content'])){
		 
    // for php functions
    include '../modal_edit_without_form_form.php';
   


  

  include '../../../dbConnect.php';
  $id_content= $_REQUEST['id_content'];
  $content_type= $_REQUEST['content_type'];
  
     





//   <!-- selecting php for data list Drug Names -->
 
  
  // Common Names
  $query_select_common_name= $con->prepare("SELECT DISTINCT name FROM drug___single_drug_names where language=0");
  $query_select_common_name->execute();
  $result_common_name= $query_select_common_name->get_result();
  
  
  // Scientific Names
  $query_select_Scientific_name= $con->prepare("SELECT DISTINCT name FROM drug___single_drug_names where language=1");
  $query_select_Scientific_name->execute();
  $result_Scientific_name= $query_select_Scientific_name->get_result();
  
  
  // Sanskrit  Names
  $query_select_Sanskrit_name= $con->prepare("SELECT DISTINCT name FROM drug___single_drug_names where language=2");
  $query_select_Sanskrit_name->execute();
  $result_Sanskrit_name= $query_select_Sanskrit_name->get_result();
  
  
  // Hindi  Names
  $query_select_Hindi_name= $con->prepare("SELECT DISTINCT name FROM drug___single_drug_names where language=3");
  $query_select_Hindi_name->execute();
  $result_Hindi_name= $query_select_Hindi_name->get_result();
  
  
  // Urdu  Names
  $query_select_Urdu_name= $con->prepare("SELECT DISTINCT name FROM drug___single_drug_names where language=4");
  $query_select_Urdu_name->execute();
  $result_Urdu_name= $query_select_Urdu_name->get_result();
  
  
  // Tamil  Names
  $query_select_Tamil_name= $con->prepare("SELECT DISTINCT name FROM drug___single_drug_names where language=5");
  $query_select_Tamil_name->execute();
  $result_Tamil_name= $query_select_Tamil_name->get_result();
  
  
  // Malayalam  Names
  $query_select_Malayalam_name= $con->prepare("SELECT DISTINCT name FROM drug___single_drug_names where language=6");
  $query_select_Malayalam_name->execute();
  $result_Malayalam_name= $query_select_Malayalam_name->get_result();
  
 
  
//   <!-- selecting php for data list in Suppliments -->
  
 
  
  
//   <!-- // suppliment name -->
  $query_select_suppliment_name= $con->prepare("SELECT DISTINCT name FROM suppliments___general ");
  $query_select_suppliment_name->execute();
  $result_suppliment_name= $query_select_suppliment_name->get_result();
  
 
  
  
//   <!-- selecting php for formula -->
  
  
 
  
  
  // suppliment name
  $query_select_formula_name= $con->prepare("SELECT DISTINCT name FROM for___general ");
  $query_select_formula_name->execute();
  $result_formulat_name= $query_select_formula_name->get_result();
  
 



$query_select_name_content= $con->prepare("SELECT * FROM  for___contents  INNER JOIN for___notes ON for___contents.id=for___notes.ref_id WHERE for___contents.id=? AND for___notes.ref_tableName=? AND for___notes.context=?");
$query_select_name_content->bind_param("iss", $id_content,$for___contents,$context);

$for___contents="for___contents";
$context="CONTENTS FORMULA";

$query_select_name_content->execute();
    $result_names_content = $query_select_name_content->get_result();
    

$hidden_division_drug="display:none;";
$hidden_division_supplimets="display:none;";
$hidden_division_formula="display:none;";


    while($row_names_content = $result_names_content->fetch_assoc()) {
      
      
      if($row_names_content['type_of_contetnts']==0){ 
        
        $hidden_division_drug="display:block;";
      } else if($row_names_content['type_of_contetnts']==0){
        $hidden_division_supplimets="display:block;";
      }else{
        $hidden_division_formula="display:block;";
      }
      
      ?>


<input type="hidden" value="<?php echo $id_content; ?>" name="id_content_edit">

         <div class="well" style="background-color: #f9fcf9;">
            <div class="row">
                <div class="col-md-12">
                    <div><br>
                        <label> Type </label>

                        <select name="type_content_edit" id="type" class="form-control" onchange="getTypeDetails_edit(this.value)"
                            required="">
                            <option value="<?php echo $row_names_content['type_of_contetnts']; ?>">
                                <?php  if($row_names_content['type_of_contetnts']==0){ echo "Single Drug"; } else if($row_names_content['type_of_contetnts']==1){ echo  "Supplement"; } else{ echo "Formula"; } ?>
                            </option>
                            <option value="0">Single Drug</option>
                            <option value="1">Supplement</option>
                            <option value="2">Formula</option>
                        </select>

                    </div>
                </div>

            </div>

        </div>

        <div class="well" style="background-color: #f9fcf9; <?php echo $hidden_division_drug; ?> " id="single_drug_edit">
            <div class="row">


                <!-- common name -->
                <div class="col-md-3">
                    <div><br>
                        <label> Common Name </label>

                        <input type="text" name="common_name_edit" class="form-control" list="name_common"
                            autocomplete="off" id="common_name_edit" onchange="set_drugNames_edit('common_name_edit', this.value);">
                        <datalist id="name_common">
                            <?php
												
                                                while($result_common=mysqli_fetch_array($result_common_name))
                                                {
                                                    $common_name=$result_common['name'];
                                                 ?>

                            <option value="<?php echo $common_name; ?>" />
                            <?php } ?>



                        </datalist>

                    </div>
                </div>

                <!-- Scientific Name  -->

                <div class="col-md-3">
                    <div><br>
                        <label> Scientific Name </label>




                        <input type="text" name="Scientific_name_drug_edit" class="form-control" list="name_Scientific"
                            autocomplete="off" id="Scientific_name_drug_edit"
                            onchange="set_drugNames_edit('Scientific_name_drug_edit', this.value);">
                        <datalist id="name_Scientific">
                            <?php
												
                                                while($result_Scientific=mysqli_fetch_array($result_Scientific_name))
                                                {
                                                    $Scientific=$result_Scientific['name'];
                                                 ?>

                            <option value="<?php echo $Scientific; ?>" />
                            <?php } ?>





                    </div>
                </div>


                <!-- Sanskrit  Name  -->

                <div class="col-md-3">
                    <div><br>
                        <label> Sanskrit Name </label>

                        <input type="text" name="Sanskrit_name_drug_edit" class="form-control" list="name_Sanskrit"
                            autocomplete="off" id="Sanskrit_name_drug_edit"
                            onchange="set_drugNames_edit('Sanskrit_name_drug_edit', this.value);">
                        <datalist id="name_Sanskrit">
                            <?php
												
                                                while($result_Sanskrit=mysqli_fetch_array($result_Sanskrit_name))
                                                {
                                                    $Sanskrit=$result_Sanskrit['name'];
                                                 ?>

                            <option value="<?php echo $Sanskrit; ?>" />
                            <?php } ?>



                        </datalist>

                    </div>
                </div>


                <!-- Hindi   Name  -->

                <div class="col-md-3">
                    <div><br>
                        <label> Hindi Name </label>

                        <input type="text" name="Hindi_name_drug_edit" class="form-control" list="name_Hindi"
                            autocomplete="off" id="Hindi_name_drug_edit" onchange="set_drugNames_edit('Hindi_name_drug_edit', this.value);">
                        <datalist id="name_Hindi">
                            <?php
												
                                                while($result_Hindi=mysqli_fetch_array($result_Hindi_name))
                                                {
                                                    $Hindi=$result_Hindi['name'];
                                                 ?>

                            <option value="<?php echo $Hindi; ?>" />
                            <?php } ?>



                        </datalist>

                    </div>
                </div>


                <!-- Urdu    Name  -->

                <div class="col-md-3">
                    <div><br>
                        <label> Urdu Name </label>

                        <input type="text" name="Urdu_name_drug_edit" class="form-control" list="name_Urdu"
                            autocomplete="off" id="Urdu_name_drug_edit" onchange="set_drugNames_edit('Urdu_name_drug_edit', this.value);">
                        <datalist id="name_Urdu">
                            <?php
												
                                                while($result_Urdu=mysqli_fetch_array($result_Urdu_name))
                                                {
                                                    $Urdu=$result_Urdu['name'];
                                                 ?>

                            <option value="<?php echo $Urdu; ?>" />
                            <?php } ?>



                        </datalist>

                    </div>
                </div>

                <!-- Tamil     Name  -->

                <div class="col-md-3">
                    <div><br>
                        <label> Tamil Name </label>

                        <input type="text" name="Tamil_name_drug_edit" class="form-control" list="name_Tamil"
                            autocomplete="off" id="Tamil_name_drug_edit" onchange="set_drugNames_edit('Tamil_name_drug_edit', this.value);">
                        <datalist id="name_Tamil">
                            <?php
												
                                                while($result_Tamil=mysqli_fetch_array($result_Tamil_name))
                                                {
                                                    $Tamil=$result_Tamil['name'];
                                                 ?>

                            <option value="<?php echo $Tamil; ?>" />
                            <?php } ?>



                        </datalist>

                    </div>
                </div>

                <!-- Malayalam      Name  -->

                <div class="col-md-3">
                    <div><br>
                        <label> Malayalam Name </label>

                        <input type="text" name="Malayalam_name_drug_edit" class="form-control" list="name_Malayalam"
                            autocomplete="off" id="Malayalam_name_drug_edit"
                            onchange="set_drugNames_edit('Malayalam_name_drug_edit', this.value);">
                        <datalist id="name_Malayalam">
                            <?php
												
                                                while($result_Malayalam=mysqli_fetch_array($result_Malayalam_name))
                                                {
                                                    $Malayalam=$result_Malayalam['name'];
                                                 ?>

                            <option value="<?php echo $Malayalam; ?>" />
                            <?php } ?>



                        </datalist>

                    </div>
                </div>

            </div>

            <br>
            <div class="row" id="drug_name_result_edit">
                <div class="col-md-12">
                    <label> Drug Name </label>
                    <input type="text" name="drug_name_drug_edit" class="form-control" autocomplete="off">
                </div>
            </div>
            <br> <br>
            <div class="row">
                <div class="col-md-12">
                    <label> Part Used </label>
                    <input type="text" name="part_used_drug_edit" class="form-control" autocomplete="off" value="<?php echo $row_names_content['part_used_category']; ?>">
                </div>
            </div>

        </div>


        <div class="well" style="background-color: #f9fcf9; <?php echo $hidden_division_supplimets; ?> "
            id="suppliments_edit">
            <div class="row">
                <div class="col-md-12">
                    <label> Suppliment Name </label>


                    <input type="text" name="Suppliment_name_suppliments_edit" class="form-control" list="name_suppliment"
                        autocomplete="off" id="common_name" onchange="change_suppliments_edit(this.value);">
                    <datalist id="name_suppliment">
                        <?php
												
                                                while($result_suppliment=mysqli_fetch_array($result_suppliment_name))
                                                {
                                                    $suppl_name=$result_suppliment['name'];
                                                 ?>

                        <option value="<?php echo $suppl_name; ?>" />
                        <?php } ?>



                    </datalist>


                </div>

            </div>
            <div class="row" id="suppliments_result_edit">
                <div class="col-md-6">
                    <label> Category </label>
                    <input type="text" name="Category_suppliments_edit" class="form-control" autocomplete="off">
                </div>
                <div class="col-md-6">
                    <label> Sub Category </label>
                    <input type="text" name="sub_category_suppliments_edit" class="form-control" autocomplete="off">
                </div>
            </div>
        </div>

        <div class="well" style="background-color: #f9fcf9; <?php echo $hidden_division_formula; ?> " id="Formula_edit">
            <div class="row">
                <div class="col-md-12">
                    <label> Formula Name </label>


                    <input type="text" name="name_formula_edit" class="form-control" list="formula_name" autocomplete="off"
                        id="name_formula" onchange="change_formula_edit(this.value);">
                    <datalist id="formula_name">
                        <?php
												
                                                while($result_formula=mysqli_fetch_array($result_formulat_name))
                                                {
                                                    $formula_name=$result_formula['name'];
                                                 ?>

                        <option value="<?php echo $formula_name; ?>" />
                        <?php } ?>



                    </datalist>

                </div>

            </div>



            <div class="row" id="formula_result_edit">
                <div class="col-md-6">
                    <label>Category </label>
                    <input type="text" name="category_name_formula_edit" class="form-control" autocomplete="off">
                </div>
                <div class="col-md-6">
                    <label>Sub Category </label>
                    <input type="text" name="sub_category_name_formula_edit" class="form-control" autocomplete="off">
                </div>

            </div>

        </div>
        <div class="well" style="background-color: #f9fcf9; ">
            <div class="row">
                <div class="col-md-12">
                    <label> Form Used </label>
                    <input type="text" name="form_used_content_edit" class="form-control" autocomplete="off" value="<?php echo $row_names_content['form_used']; ?>">
                </div>
            </div>
        </div>

        <div class="well" style="background-color: #f9fcf9; ">
            <div class="row">
                <div class="col-md-6">
                    <label> Quantity </label>
                    <input type="text" name="quantity_content_edit" class="form-control" autocomplete="off" value="<?php echo $row_names_content['quantity']; ?>">
                </div>
                <?php  include 'contents_legal_status.php'; ?>
             </div>
            
        </div>

     
        
<!---------------------	section 	for notes ---------------------------->
 

<?php
echo generate_names_modal($row_names_content['heading'],$row_names_content['notes'],$row_names_content['link'],$row_names_content['link_word'],$row_names_content['photo'],$row_names_content['photo_tag'],$row_names_content['ref_id'],$row_names_content['id']);
?>

<!---------------------	section 	for notes  end---------------------------->
  
    <?php }
}
?>











<!-- php for ajax for showing detailes of reference -->



<?php





 

if(isset($_REQUEST['refid'])){
		 
	
    include '../../../dbConnect.php';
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
