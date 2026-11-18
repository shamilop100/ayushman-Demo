

<!-- -----------ajax for selcting drug names , in edit -->

<?php



if(isset($_REQUEST['drug_names'])){
		 
	
    include '../../../dbConnect.php';
          $drug_names=$_REQUEST['drug_names'];
         $language=$_REQUEST['language'];

      if($language=='common_name_edit'){
        $language_id=0;
      }else if($language=='Scientific_name_drug_edit'){
        $language_id=1;
      }else if($language=='Sanskrit_name_drug_edit'){
        $language_id=2;
      }else if($language=='Hindi_name_drug_edit'){
        $language_id=3;
      }else if($language=='Urdu_name_drug_edit'){
        $language_id=4;
      }else if($language=='Tamil_name_drug_edit'){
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
    <input type="text" name="drug_name_drug_edit" class="form-control" value="<?php echo $row_names['drug_Name']; ?>"
        autocomplete="off">
</div>






<?php
            }
}
    

?>



<!-- ----------- ajax for select suppliment name , in edit  -->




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
    <input type="text" name="Category_suppliments_edit" class="form-control" autocomplete="off"
        value="<?php echo $row_names['category']; ?>">
</div>
<div class="col-md-6">
    <label> Sub Category </label>
    <input type="text" name="sub_category_suppliments_edit" class="form-control" autocomplete="off"
        value="<?php echo $row_names['sub_category']; ?>">
</div>





<?php
            }
}
    

?>



<!-- ----------- change formula name, in edit -->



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
    <input type="text" name="category_name_formula_edit" class="form-control" autocomplete="off"
        value="<?php echo $row_names['category']; ?>">
</div>
<div class="col-md-6">
    <label> Sub Category </label>
    <input type="text" name="sub_category_name_formula_edit" class="form-control" autocomplete="off"
        value="<?php echo $row_names['sub_category']; ?>">
</div>





<?php
            }
}
    

?>





<!-- ajax for legal status edit -->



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


<select name="legalStatus_content_edit" class="form-control">

    <?php   while($row_names = $result_names->fetch_assoc()) { ?>

    <option value="<?php echo $row_names['id']; ?>"><?php echo $row_names['legal_status']; ?></option>
    <?php } ?>

</select>

<?php }else{ ?>
<select name="legalStatus_content_edit" class="form-control">
    <option value="0">No Legal Status</option>
</select>
<?php
    }
            }

    

?>
