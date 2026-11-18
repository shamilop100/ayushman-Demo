<!-- add pharmokinetics Pharmacology -->

<?php 

$main_heading='<select class="form-control" name="main_heading">
 
<option value="" selected>Select Heading</option>
														<option value="0" >Absorption</option>
														<option value="1" >Bio Availability</option>
														<option value="2" >Distribution</option>
														<option value="3" >Plasma Protien Binding</option>
														<option value="4" >Biotransformation</option>
														<option value="5" >Effect of First Pass Metabolism</option>
														<option value="6" >Localization/Storage</option>
														<option value="7" >Excertion</option>
														<option value="8" >Drug Clearence</option>
														<option value="9" >Plasma Half Life(t 1/2)</option>


</select>';

echo create_modal_for_pharmacho("modalAdd_Pharmacokinetics",$suppliments_id,"suppliments___pharmacokinetics","PHARMACOKINETICS","btn_add_Pharmacokinetics","backend_Pharmacokinetics",$main_heading,"Pharmacokinetics"); ?>