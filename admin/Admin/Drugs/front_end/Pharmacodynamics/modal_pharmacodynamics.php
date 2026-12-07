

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
</div>
<!-- decision record 0002, E14.6: the table columns of Site Therapeutic Action (1), Drug Interactions (6) and
     Food Interaction (7); saved only for those headings. Evidence is the link of the note. -->
<div class="well" style="background-color: #f9fcf9;">
<div class="row">
    <div class="col-md-6">
        <div><br>
            <label>Compound / Phytochemical (Site, Drug and Food Interactions: "Whole drug" or the full name)</label>
            <input type="text" name="pd_phytochemical" class="form-control">
        </div>
    </div>
    <div class="col-md-6">
        <div><br>
            <label>Effect (Site Therapeutic Action)</label>
            <input type="text" name="pd_effect" class="form-control">
        </div>
    </div>
</div>
<div class="row">
    <div class="col-md-6">
        <div><br>
            <label>Mechanism (Drug and Food Interactions)</label>
            <input type="text" name="pd_mechanism" class="form-control">
        </div>
    </div>
    <div class="col-md-6">
        <div><br>
            <label>Severity (Drug and Food Interactions)</label>
            <select class="form-control" name="pd_severity">
                        <option value="">Not set</option>
                        <option value="Mild">Mild</option>
                        <option value="Moderate">Moderate</option>
                        <option value="Severe">Severe</option>
                        <option value="Not stated">Not stated</option>
            </select>
        </div>
    </div>
</div>
</div>';

echo create_modal_for_pharmacho("modalAdd_Pharmacodynamics",$singleDrug_id,"drug___pharmacodynamics","PHARMACODYNAMICS","btn_add_Pharmacodynamics","backend_Pharmacodynamics",$main_heading,"Pharmacodynamics",$sub_heading); ?>