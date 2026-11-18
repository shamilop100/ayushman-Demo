

<!-- add Experimental Pharmacology -->

<?php 

$query_select_main_heading = $con->prepare("SELECT DISTINCT main_heading FROM disease___prognosis ");
$query_select_main_heading->execute();
$result_main_heading = $query_select_main_heading->get_result();
$main_heading='<input list=\'prognosis_main_head\' class="form-control" name="main_heading" autocomplete="off"><datalist id="prognosis_main_head">';
 while($row_main_heading= $result_main_heading->fetch_assoc()) { 

 $option = '<option>'. $row_main_heading['main_heading'].'</option>';
 $main_heading = $main_heading.$option;

 }
$main_heading = $main_heading.'</datalist>'; 



echo create_modal_for_pharmacho("modalAdd_Prognosis",$Diseases_id,"disease___prognosis","PROGNOSIS","btn_add_prognosis","backend_prognosis",$main_heading,"Prognosis"); ?>