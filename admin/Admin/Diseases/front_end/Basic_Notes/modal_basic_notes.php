

<!-- add Experimental Pharmacology -->

<?php 

$query_select_main_heading = $con->prepare("SELECT DISTINCT main_heading FROM disease___classic ");
$query_select_main_heading->execute();
$result_main_heading = $query_select_main_heading->get_result();
$main_heading='<input list=\'experimental_main_heading\' class="form-control" name="main_heading" ><datalist id="experimental_main_heading">';
 while($row_main_heading= $result_main_heading->fetch_assoc()) { 

 $option = '<option>'. $row_main_heading['main_heading'].'</option>';
 $main_heading = $main_heading.$option;

 }
$main_heading = $main_heading.'</datalist>'; 



echo create_modal_for_pharmacho("modalAdd_basic_notes",$Diseases_id,"disease___basic_notes","BASIC NOTES","btn_add_basic","backend_basic_notes",$main_heading,"Basic_notes"); ?>