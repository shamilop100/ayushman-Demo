

<!-- function for veiwing legal status -->
<?php



 
    
    $table_name="";

    if($row_names_content['type_of_contetnts']==2){
      

      $table_name="for___legal_status";
      $type_id="for_id";
     

    }
    else if($row_names_content['type_of_contetnts']==1){
 
 $table_name="suppliments___legal_status";
 $type_id="suppl_id";
    }
    else{


    
 $table_name="drug___legal_status";
   $type_id="single_drug_id";
     
    }
 

 
//		selecting data from the table notes using prepaid statement

$query_select_name= $con->prepare("SELECT legal_status,id FROM $table_name WHERE $type_id=?");
$query_select_name->bind_param("i",$row_names_content['content_id']);
$query_select_name->execute();
   $result_names = $query_select_name->get_result();
           
 
?>

   <div class="col-md-6" id="legal_status_result_edit">
    <label> Legal Status </label>


    <select name="legalStatus_content_edit" class="form-control">

<?php   while($row_names = $result_names->fetch_assoc()) { ?>
   <option value=""></option>
<option value="<?php echo $row_names['id']; ?>"><?php echo $row_names['legal_status']; ?></option>
<?php } ?>

</select>
</div>
 