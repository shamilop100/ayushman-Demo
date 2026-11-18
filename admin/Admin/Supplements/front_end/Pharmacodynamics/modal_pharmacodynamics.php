

<!-- add pharmokinetics Pharmacology -->

<?php 

$main_heading='<select class="form-control" name="main_heading" required>
 
<option value="" selected>Select Heading</option>
														<option value="0" >Mechanism of Action</option>
														<option value="1" >Site Therapeutic Action</option>
														<option value="2" >Onset of Action</option>
														<option value="3" >Dose-Response Relationship</option>
														<option value="4" >Physiological Effects</option>
														<option value="5" >Relative Efficiency and Potency</option>
														<option value="6" >Drug Interactions</option>
														<option value="7" >Food Interaction</option>
														<option value="8" >Duration of Action</option>
														<option value="9" >Time of Peak Action</option>
														<option value="10" >Frequency of Administration</option>
														<option value="11" >Factors Modifying the Drug Action</option>
														<option value="12" >Duration of Use</option>


</select>';

$sub_heading='   <div class="well" style="background-color: #f9fcf9;">
<div class="row">
    <div class="col-md-12">
        <div><br>
            <label>Sub Heading</label>




            <input type="text"  
                name="Sub_heading_experimental_prm" class="form-control" >
           
        </div>
    </div>

</div>
</div>';

echo create_modal_for_pharmacho("modalAdd_Pharmacodynamics",$suppliments_id,"suppliments___pharmacodynamics","PHARMACODYNAMICS","btn_add_Pharmacodynamics","backend_Pharmacodynamics",$main_heading,"Pharmacodynamics",$sub_heading); ?>