

<!-- add pharmokinetics Pharmacology -->

<?php 

$main_heading='<select class="form-control" name="main_heading" required>
 
 
<option value="" selected>Select Heading</option>
<option value="0" >Side Effects</option>
<option value="1" >Other Adverse Drug Reaction(ADR)</option>
<option value="2" >Toxicity / Over dose</option>
<option value="3" >Contraindicated in (Diseases  or  Symptoms)</option>
<option value="4" >Contraindicated with (Other Medicine)</option>
<option value="5" >Precautions /Warning (in Diseases)</option>
<option value="6" >Precautions /Warning (with Other Medicines)</option>
<option value="7" >Pregnancy Category</option>
<option value="8" >Breast Feeding Category</option>
<option value="9" >Elderly/Pediatric Use</option>


</select>';

$sub_heading='   <div class="well" style="background-color: #f9fcf9;">
<div class="row">
    <div class="col-md-12">
        <div><br>
            <label>Sub Heading</label>




            <input type="text"  
                name="Sub_heading_pharmacov" class="form-control" >
           
        </div>
    </div>

</div>
</div>
<!-- decision record 0002, E14.6: the table columns of Side Effects (0), Other ADR (1), Contraindicated in / with (3, 4),
     Precautions (5, 6), Pregnancy (7) and Breast Feeding (8); saved only for those headings. Evidence is the link of the
     note. -->
<div class="well" style="background-color: #f9fcf9;">
<div class="row">
    <div class="col-md-6">
        <div><br>
            <label>Phytochemical or whole drug (Side Effects to Precautions: "Whole drug" or the full name)</label>
            <input type="text" name="pv_phytochemical" class="form-control">
        </div>
    </div>
    <div class="col-md-6">
        <div><br>
            <label>Severity (Side Effects to Precautions)</label>
            <select class="form-control" name="pv_severity">
                        <option value="">Not set</option>
                        <option value="Mild">Mild</option>
                        <option value="Moderate">Moderate</option>
                        <option value="Severe">Severe</option>
                        <option value="Not stated">Not stated</option>
            </select>
        </div>
    </div>
</div>
<div class="row">
    <div class="col-md-6">
        <div><br>
            <label>Advice (Contraindicated, Precautions, Pregnancy and Breast Feeding)</label>
            <select class="form-control" name="pv_advice">
                        <option value="">Not set</option>
                        <option value="Avoid">Avoid</option>
                        <option value="Caution">Caution</option>
                        <option value="Monitor">Monitor</option>
            </select>
        </div>
    </div>
    <div class="col-md-6">
        <div><br>
            <label>Category (Pregnancy and Breast Feeding: only as a source states it)</label>
            <input type="text" name="pv_category" class="form-control">
        </div>
    </div>
</div>
<div class="row">
    <div class="col-md-6">
        <div><br>
            <label>Trimester (Pregnancy)</label>
            <input type="text" name="pv_trimester" class="form-control">
        </div>
    </div>
    <div class="col-md-6">
        <div><br>
            <label>Exposure / preparation (Pregnancy and Breast Feeding)</label>
            <input type="text" name="pv_exposure" class="form-control">
        </div>
    </div>
</div>
</div>';

echo create_modal_for_pharmacho("modalAdd_Pharmacovigilance",$singleDrug_id,"drug___pharmacovigilance","PHARMACOVIGILANCE","btn_add_Pharmacovigilance","backend_Pharmacovigilance",$main_heading,"Pharmacovigilance",$sub_heading); ?>