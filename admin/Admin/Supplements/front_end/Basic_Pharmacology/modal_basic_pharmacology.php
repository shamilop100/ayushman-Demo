

<!-- add Experimental Pharmacology -->

<?php 

$main_heading='<select class="form-control" name="main_heading">
<option>Select Heading </option>

<option value=0>General Details</option>
<option  value=1>Therapeutic Category </option>
<option value=2>Dosage </option>
<option value=3>Routes Of Administration </option>
 
 
 


</select>';

echo create_modal_for_pharmacho("modalAdd_basic_Pharmacology",$suppliments_id,"suppliments___basic_pharmacology","BASIC PHARMACOLOGY","btn_add_basic_Pharmacology","backend_basic_pharmacology",$main_heading,"Basic Pharmacology"); ?>