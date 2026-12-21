{#- Converted from admin/Admin/Drugs/front_end/ajax_for_editing_notes.php by tools/port/php2jinja.py. Do not edit: convert again. #}
{% from 'php/Admin/Drugs/front_end/modal_edit_without_form.php.macros' import generate_names_modal with context %}<!-- modal for editing    // Experimental Pharmacology        -->


{% if truthy(isset(_REQUEST['id_of_table_editedmodalEdit_Experimental_Pharmacology'])) %}{% include resolve('../../../dbConnect.php', 'Admin/Drugs/front_end') %}{% do php.assign('used_id', _REQUEST['id_of_table_editedmodalEdit_Experimental_Pharmacology']) %}{% do php.assign('query_select_main_heading', none) %}{% do php.assign('query_select_main_heading__rows', query('SELECT DISTINCT main_heading FROM drug___experimental_pharmacology ', [], true)) %}{% do php.assign('result_main_heading', php['query_select_main_heading__rows']) %}{% do php.assign('query_select_Experimental_Pharmacology', none) %}{% do php.assign('query_select_Experimental_Pharmacology__rows', query('SELECT * FROM drug___experimental_pharmacology INNER JOIN notes ON notes.ref_id=drug___experimental_pharmacology.id WHERE  drug___experimental_pharmacology.id=? AND notes.ref_tableName=\'drug___experimental_pharmacology\' AND notes.context=\'EXPERIMENTAL PHARMACOLOGY\'', [php.used_id], true)) %}{% do php.assign('result_ep', php['query_select_Experimental_Pharmacology__rows']) %}{% for _ in forever() %}{% if not truthy(php.assign('row_ep', fetch(php.result_ep))) %}{% break %}{% endif %}
<form method="post" enctype="multipart/form-data" action="../back_end/backend_experimental_pharmacology.php">


    <input type="hidden" name="edit_id" value="{{ php.row_ep['ref_id'] }}">

    <div class="well" style="background-color: #f9fcf9;">
        <div class="row">
            <div class="col-md-12">
                <div class="form-group label-floating">
                    <label class="control-label"> Main Heading</label>
                    <input list='experimental_main_heading' class="form-control" name="main_heading" value="{{ php.row_ep['main_heading'] }}">
                    <datalist id="experimental_main_heading">
                        {% for _ in forever() %}{% if not truthy(php.assign('row_main_heading', fetch(php.result_main_heading))) %}{% break %}{% endif %}                        <option>{{ php.row_main_heading['main_heading'] }}</option>

                        {% endfor %}                        </datalist>

                </div>
            </div>
        </div>
    </div>
<!-- decision record 0003, section 10: the columns of the table this section is. The Main Heading above is the first
     column, the note below the Result / Summary of findings, its link the Reference. -->
<div class="well" style="background-color: #f9fcf9;"><div class="row">
<div class="col-md-6"><div><br><label>Model (in vitro: the cells or tissue; in vivo: the animal and species)</label><input type="text" name="exp_model" class="form-control" value="{{ php.row_ep['model'] }}"></div></div>
<div class="col-md-6"><div><br><label>Preparation (the extract or compound tested)</label><input type="text" name="exp_preparation" class="form-control" value="{{ php.row_ep['preparation'] }}"></div></div>
<div class="col-md-6"><div><br><label>Dose (with its unit; an animal dose in mg/kg)</label><input type="text" name="exp_dose" class="form-control" value="{{ php.row_ep['dose'] }}"></div></div>
<div class="col-md-6"><div><br><label>Evidence level (the OCEBM label, e.g. "(Animal, Level 5)")</label><input type="text" name="exp_evidence_level" class="form-control" value="{{ php.row_ep['evidence_level'] }}"></div></div>
<div class="col-md-6"><div><br><label>Conclusion</label><input type="text" name="exp_conclusion" class="form-control" value="{{ php.row_ep['conclusion'] }}"></div></div>
</div></div>
    {% include resolve('modal_edit_without_form.php', 'Admin/Drugs/front_end') %}    {{ generate_names_modal(php.row_ep['heading'], php.row_ep['notes'], php.row_ep['link'], php.row_ep['link_word'], php.row_ep['photo'], php.row_ep['photo_tag'], php.row_ep['ref_id'], php.row_ep['id']) }}

    <button type="submit" name="edit_Experimental_Pharmacology" class="btn btn-success pull-right"><i
            class="material-icons ">add</i>
        Update</button>

</form>

{% endfor %}{% endif %}






<!-- modal for editing    // Clinical Pharmacology        -->




{% if truthy(isset(_REQUEST['id_of_table_editedmodalEdit_clinical_Pharmacology'])) %}{% include resolve('../../../dbConnect.php', 'Admin/Drugs/front_end') %}{% do php.assign('used_id', _REQUEST['id_of_table_editedmodalEdit_clinical_Pharmacology']) %}{% do php.assign('query_select_main_heading', none) %}{% do php.assign('query_select_main_heading__rows', query('SELECT DISTINCT main_heading FROM drug___clinical_pharmacology ', [], true)) %}{% do php.assign('result_main_heading', php['query_select_main_heading__rows']) %}{% do php.assign('query_select_Experimental_Pharmacology', none) %}{% do php.assign('query_select_Experimental_Pharmacology__rows', query('SELECT * FROM drug___clinical_pharmacology INNER JOIN notes ON notes.ref_id=drug___clinical_pharmacology.id WHERE  drug___clinical_pharmacology.id=? AND notes.ref_tableName=\'drug___clinical_pharmacology\' AND notes.context=\'CLINICAL PHARMACOLOGY\'', [php.used_id], true)) %}{% do php.assign('result_ep', php['query_select_Experimental_Pharmacology__rows']) %}{% for _ in forever() %}{% if not truthy(php.assign('row_ep', fetch(php.result_ep))) %}{% break %}{% endif %}
<form method="post" enctype="multipart/form-data" action="../back_end/backend_clinical_pharmacology.php">


    <input type="hidden" name="edit_id" value="{{ php.row_ep['ref_id'] }}">

    <div class="well" style="background-color: #f9fcf9;">
        <div class="row">
            <div class="col-md-12">
                <div class="form-group label-floating">
                    <label class="control-label"> Main Heading</label>
                    <input list='experimental_main_heading' class="form-control" name="main_heading" value="{{ php.row_ep['main_heading'] }}">
                    <datalist id="experimental_main_heading">
                        {% for _ in forever() %}{% if not truthy(php.assign('row_main_heading', fetch(php.result_main_heading))) %}{% break %}{% endif %}                        <option>{{ php.row_main_heading['main_heading'] }}</option>

                        {% endfor %}                        </datalist>




                </div>
            </div>
        </div>
    </div>
<!-- decision record 0003, section 11: the columns of the table this section is. The Main Heading above is the first
     column, the note below the Result / Summary of findings, its link the Reference. -->
<div class="well" style="background-color: #f9fcf9;"><div class="row">
<div class="col-md-6"><div><br><label>Subject (who was studied)</label><input type="text" name="clin_subject" class="form-control" value="{{ php.row_ep['subject'] }}"></div></div>
<div class="col-md-6"><div><br><label>Preparation</label><input type="text" name="clin_preparation" class="form-control" value="{{ php.row_ep['preparation'] }}"></div></div>
<div class="col-md-6"><div><br><label>Route</label><input type="text" name="clin_route" class="form-control" value="{{ php.row_ep['route'] }}"></div></div>
<div class="col-md-6"><div><br><label>Evidence base (study design and size)</label><input type="text" name="clin_evidence_base" class="form-control" value="{{ php.row_ep['evidence_base'] }}"></div></div>
<div class="col-md-6"><div><br><label>Evidence grade (the OCEBM label, e.g. "(RCT, Level 1b)")</label><input type="text" name="clin_evidence_level" class="form-control" value="{{ php.row_ep['evidence_level'] }}"></div></div>
<div class="col-md-6"><div><br><label>Basis for grade</label><input type="text" name="clin_grade_basis" class="form-control" value="{{ php.row_ep['grade_basis'] }}"></div></div>
<div class="col-md-6"><div><br><label>Conclusion</label><input type="text" name="clin_conclusion" class="form-control" value="{{ php.row_ep['conclusion'] }}"></div></div>
</div></div>
    {% include resolve('modal_edit_without_form.php', 'Admin/Drugs/front_end') %}    {{ generate_names_modal(php.row_ep['heading'], php.row_ep['notes'], php.row_ep['link'], php.row_ep['link_word'], php.row_ep['photo'], php.row_ep['photo_tag'], php.row_ep['ref_id'], php.row_ep['id']) }}

    <button type="submit" name="edit_clinical_Pharmacology" class="btn btn-success pull-right"><i
            class="material-icons ">add</i>
        Update</button>

</form>

{% endfor %}{% endif %}



<!-- modal for editing    // Basic Pharmacology        -->





{% if truthy(isset(_REQUEST['id_of_table_editedmodalEdit_basic_Pharmacology'])) %}{% include resolve('../../../dbConnect.php', 'Admin/Drugs/front_end') %}{% do php.assign('used_id', _REQUEST['id_of_table_editedmodalEdit_basic_Pharmacology']) %}{% do php.assign('query_select_Experimental_Pharmacology', none) %}{% do php.assign('query_select_Experimental_Pharmacology__rows', query('SELECT * FROM drug___basic_pharmacology INNER JOIN notes ON notes.ref_id=drug___basic_pharmacology.id WHERE  drug___basic_pharmacology.id=? AND notes.ref_tableName=\'drug___basic_pharmacology\' AND notes.context=\'BASIC PHARMACOLOGY\'', [php.used_id], true)) %}{% do php.assign('result_ep', php['query_select_Experimental_Pharmacology__rows']) %}{% for _ in forever() %}{% if not truthy(php.assign('row_ep', fetch(php.result_ep))) %}{% break %}{% endif %}
<form method="post" enctype="multipart/form-data" action="../back_end/backend_basic_pharmacology.php">


    <input type="hidden" name="edit_id" value="{{ php.row_ep['ref_id'] }}">

    <div class="well" style="background-color: #f9fcf9;">
        <div class="row">
            <div class="col-md-12">
                <div class="form-group label-floating">
                    <label class="control-label"> Main Heading</label>
                    <select class="form-control" name="main_heading">
                        <option value="{{ php.row_ep['index_sort'] }}">{{ php.row_ep['main__heading'] }}                        </option>
                        <option value=0>General Details </option>
                        <option value=1>Therapeutic Category </option>
                        <option value=2>Dosage </option>
                        <option value=3>Routes Of Administration </option>


                    </select>




                </div>
            </div>
        </div>
    </div>
    {% include resolve('modal_edit_without_form.php', 'Admin/Drugs/front_end') %}    {{ generate_names_modal(php.row_ep['heading'], php.row_ep['notes'], php.row_ep['link'], php.row_ep['link_word'], php.row_ep['photo'], php.row_ep['photo_tag'], php.row_ep['ref_id'], php.row_ep['id']) }}

    <button type="submit" name="edit_basic_Pharmacology" class="btn btn-success pull-right"><i
            class="material-icons ">add</i>
        Update</button>

</form>

{% endfor %}{% endif %}



<!-- modal for editing   Pharmacokinetics        -->





{% if truthy(isset(_REQUEST['id_of_table_editedmodalEdit_Pharmacokinetics'])) %}{% include resolve('../../../dbConnect.php', 'Admin/Drugs/front_end') %}{% do php.assign('used_id', _REQUEST['id_of_table_editedmodalEdit_Pharmacokinetics']) %}{% do php.assign('query_select_Experimental_Pharmacology', none) %}{% do php.assign('query_select_Experimental_Pharmacology__rows', query('SELECT * FROM drug___pharmacokinetics INNER JOIN notes ON notes.ref_id=drug___pharmacokinetics.id WHERE  drug___pharmacokinetics.id=? AND notes.ref_tableName=\'drug___pharmacokinetics\' AND notes.context=\'PHARMACOKINETICS\'', [php.used_id], true)) %}{% do php.assign('result_ep', php['query_select_Experimental_Pharmacology__rows']) %}{% for _ in forever() %}{% if not truthy(php.assign('row_ep', fetch(php.result_ep))) %}{% break %}{% endif %}
<form method="post" enctype="multipart/form-data" action="../back_end/backend_Pharmacokinetics.php">


    <input type="hidden" name="edit_id" value="{{ php.row_ep['ref_id'] }}">

    <div class="well" style="background-color: #f9fcf9;">
        <div class="row">
            <div class="col-md-12">
                <div class="form-group label-floating">
                    <label class="control-label"> Main Heading</label>
                    <select class="form-control" name="main_heading">
                        <option value="{{ php.row_ep['index_sort'] }}">{{ php.row_ep['main_heading'] }}                        </option>
                        <option value="0">Absorption</option>
                        <option value="1">Bio Availability</option>
                        <option value="2">Distribution</option>
                        <option value="3">Plasma Protien Binding</option>
                        <option value="4">Biotransformation</option>
                        <option value="5">Effect of First Pass Metabolism</option>
                        <option value="6">Localization/Storage</option>
                        <option value="7">Excertion</option>
                        <option value="8">Drug Clearence</option>
                        <option value="9">Plasma Half Life(t 1/2)</option>


                    </select>




                </div>
            </div>
        </div>
    </div>
<!-- decision record 0003, section 13: the columns of the one table this section is, saved for every heading.
     Parameter is the Main Heading above, Finding the note, Reference the note's link. -->
<div class="well" style="background-color: #f9fcf9;">
<div class="row">
    <div class="col-md-6">
        <div><br>
            <label>Whole drug or phytochemical ("Whole drug", or the phytochemical in full: "Glycyrrhizin (GZ)")</label>
            <input type="text" name="pk_subject" class="form-control" value="{{ php.row_ep['subject'] }}">
        </div>
    </div>
    <div class="col-md-6">
        <div><br>
            <label>Evidence (the OCEBM label, e.g. "(RCT, Level 1b)")</label>
            <input type="text" name="pk_evidence_level" class="form-control" value="{{ php.row_ep['evidence_level'] }}">
        </div>
    </div>
</div>
</div>
    {% include resolve('modal_edit_without_form.php', 'Admin/Drugs/front_end') %}    {{ generate_names_modal(php.row_ep['heading'], php.row_ep['notes'], php.row_ep['link'], php.row_ep['link_word'], php.row_ep['photo'], php.row_ep['photo_tag'], php.row_ep['ref_id'], php.row_ep['id']) }}

    <button type="submit" name="edit_Pharmacokinetics" class="btn btn-success pull-right"><i
            class="material-icons ">add</i>
        Update</button>

</form>

{% endfor %}{% endif %}



<!-- modal for editing   Pharmacodynamics        -->






{% if truthy(isset(_REQUEST['id_of_table_editedmodalEdit_Pharmacodynamics'])) %}{% include resolve('../../../dbConnect.php', 'Admin/Drugs/front_end') %}{% do php.assign('used_id', _REQUEST['id_of_table_editedmodalEdit_Pharmacodynamics']) %}{% do php.assign('query_select_Experimental_Pharmacology', none) %}{% do php.assign('query_select_Experimental_Pharmacology__rows', query('SELECT * FROM drug___pharmacodynamics INNER JOIN notes ON notes.ref_id=drug___pharmacodynamics.id WHERE  drug___pharmacodynamics.id=? AND notes.ref_tableName=\'drug___pharmacodynamics\' AND notes.context=\'PHARMACODYNAMICS\'', [php.used_id], true)) %}{% do php.assign('result_ep', php['query_select_Experimental_Pharmacology__rows']) %}{% for _ in forever() %}{% if not truthy(php.assign('row_ep', fetch(php.result_ep))) %}{% break %}{% endif %}
<form method="post" enctype="multipart/form-data" action="../back_end/backend_Pharmacodynamics.php">


    <input type="hidden" name="edit_id" value="{{ php.row_ep['ref_id'] }}">

    <div class="well" style="background-color: #f9fcf9;">
        <div class="row">
            <div class="col-md-12">
                <div class="form-group label-floating">
                    <label class="control-label"> Main Heading</label>
                    <select class="form-control" name="main_heading">
                        <option value="{{ php.row_ep['index_sort'] }}">{{ php.row_ep['main_heading'] }}                        </option>
                        <option value="0">Mechanism of Action</option>
                        <option value="1">Site Therapeutic Action</option>
                        <option value="2">Onset of Action</option>
                        <option value="3">Dose-Response Relationship</option>
                        <option value="4">Physiological Effects</option>
                        <option value="5">Relative Efficacy and Potency</option>
                        <option value="6">Drug Interactions</option>
                        <option value="7">Food Interaction</option>
                        <option value="8">Duration of Action</option>
                        <option value="9">Time of Peak Action</option>
                        <option value="10">Frequency of Administration</option>
                        <option value="11">Factors Modifying the Drug Action</option>
                        <option value="12">Duration of Use</option>
                        <option value="13">Preclinical Pharmacological Findings</option>


                    </select>




                </div>
            </div>
        </div>
    </div>

    <div class="well" style="background-color: #f9fcf9;">
        <div class="row">
            <div class="col-md-12">
                <div><br>
                    <label>Sub Heading</label>




                    <input type="text" name="Sub_heading_experimental_prm" class="form-control"
                        value="{{ php.row_ep['sub_heading'] }}">

                </div>
            </div>

        </div>
    </div>
<!-- decision record 0002, E14.6: the table columns of Site Therapeutic Action (1), Drug Interactions (6) and
     Food Interaction (7), and E15.4: Preclinical Pharmacological Findings (13); saved only for those headings.
     Evidence is the link of the note. -->
<div class="well" style="background-color: #f9fcf9;">
<div class="row">
    <div class="col-md-6">
        <div><br>
            <label>Compound / Phytochemical (Site, Drug and Food Interactions: "Whole drug" or the full name; Preclinical Findings: the phytochemical or preparation)</label>
            <input type="text" name="pd_phytochemical" class="form-control" value="{{ php.row_ep['phytochemical'] }}">
        </div>
    </div>
    <div class="col-md-6">
        <div><br>
            <label>Effect (Site Therapeutic Action, Preclinical Findings)</label>
            <input type="text" name="pd_effect" class="form-control" value="{{ php.row_ep['effect'] }}">
        </div>
    </div>
</div>
<div class="row">
    <div class="col-md-6">
        <div><br>
            <label>Mechanism (Drug and Food Interactions)</label>
            <input type="text" name="pd_mechanism" class="form-control" value="{{ php.row_ep['mechanism'] }}">
        </div>
    </div>
    <div class="col-md-6">
        <div><br>
            <label>Severity (Drug and Food Interactions: Avoid, Caution or Monitor, decision record 0003)</label>
            <select class="form-control" name="pd_severity">
                        <option value="{{ php.row_ep['severity'] }}">{{ php.row_ep['severity'] }}</option>
                        <option value="">Not set</option>
                        <option value="Avoid">Avoid</option>
                        <option value="Caution">Caution</option>
                        <option value="Monitor">Monitor</option>
                        <option value="Not stated">Not stated</option>
            </select>
        </div>
    </div>
</div>
<div class="row">
    <div class="col-md-6">
        <div><br>
            <label>Model (Preclinical Findings: in vitro, or the animal and species)</label>
            <input type="text" name="pd_model" class="form-control" value="{{ php.row_ep['model'] }}">
        </div>
    </div>
</div>
</div>
    {% include resolve('modal_edit_without_form.php', 'Admin/Drugs/front_end') %}    {{ generate_names_modal(php.row_ep['heading'], php.row_ep['notes'], php.row_ep['link'], php.row_ep['link_word'], php.row_ep['photo'], php.row_ep['photo_tag'], php.row_ep['ref_id'], php.row_ep['id']) }}

    <button type="submit" name="edit_Pharmacodynamics" class="btn btn-success pull-right"><i
            class="material-icons ">add</i>
        Update</button>

</form>

{% endfor %}{% endif %}



<!-- modal for editing   Pharmacovigilance        -->





{% if truthy(isset(_REQUEST['id_of_table_editedmodalEdit_Pharmacovigilance'])) %}{% include resolve('../../../dbConnect.php', 'Admin/Drugs/front_end') %}{% do php.assign('used_id', _REQUEST['id_of_table_editedmodalEdit_Pharmacovigilance']) %}{% do php.assign('query_select_Experimental_Pharmacology', none) %}{% do php.assign('query_select_Experimental_Pharmacology__rows', query('SELECT * FROM drug___pharmacovigilance INNER JOIN notes ON notes.ref_id=drug___pharmacovigilance.id WHERE  drug___pharmacovigilance.id=? AND notes.ref_tableName=\'drug___pharmacovigilance\' AND notes.context=\'PHARMACOVIGILANCE\'', [php.used_id], true)) %}{% do php.assign('result_ep', php['query_select_Experimental_Pharmacology__rows']) %}{% for _ in forever() %}{% if not truthy(php.assign('row_ep', fetch(php.result_ep))) %}{% break %}{% endif %}
<form method="post" enctype="multipart/form-data" action="../back_end/backend_Pharmacovigilance.php">


    <input type="hidden" name="edit_id" value="{{ php.row_ep['ref_id'] }}">

    <div class="well" style="background-color: #f9fcf9;">
        <div class="row">
            <div class="col-md-12">
                <div class="form-group label-floating">
                    <label class="control-label"> Main Heading</label>
                    <select class="form-control" name="main_heading" required>
                        <option value="{{ php.row_ep['index_sort'] }}">{{ php.row_ep['main_heading'] }}                        </option>
                        <option value="0">Side Effects</option>
                        <option value="1">Other Adverse Drug Reaction(ADR)</option>
                        <option value="2">Toxicity / Over dose</option>
                        <option value="3">Contraindicated in (Diseases or Symptoms)</option>
                        <option value="4">Contraindicated with (Other Medicine)</option>
                        <option value="5">Precautions /Warning (in Diseases)</option>
                        <option value="6">Precautions /Warning (with Other Medicines)</option>
                        <option value="7">Pregnancy Category</option>
                        <option value="8">Breast Feeding Category</option>
                        <option value="9">Elderly/Pediatric Use</option>


                    </select>




                </div>
            </div>
        </div>
    </div>
    <div class="well" style="background-color: #f9fcf9;">
        <div class="row">
            <div class="col-md-12">
                <div><br>
                    <label>Sub Heading</label>




                    <input type="text" name="Sub_heading_pharmacov" class="form-control"
                        value="{{ php.row_ep['sub_heading'] }}">

                </div>
            </div>

        </div>
    </div>
<!-- decision record 0002, E14.6: the table columns of Side Effects (0), Other ADR (1), Contraindicated in / with (3, 4),
     Precautions (5, 6), Pregnancy (7) and Breast Feeding (8); saved only for those headings. Evidence is the link of the
     note. Severity or category: decision record 0003, 0003-context/pharmacovigilance.md, P4. -->
<div class="well" style="background-color: #f9fcf9;">
<div class="row">
    <div class="col-md-6">
        <div><br>
            <label>Phytochemical or whole drug (Side Effects to Precautions: "Whole drug" or the full name)</label>
            <input type="text" name="pv_phytochemical" class="form-control" value="{{ php.row_ep['phytochemical'] }}">
        </div>
    </div>
    <div class="col-md-6">
        <div><br>
            <label>Severity or category (Side Effects to Precautions)</label>
            <select class="form-control" name="pv_severity">
                        <option value="{{ php.row_ep['severity'] }}">{{ php.row_ep['severity'] }}</option>
                        <option value="">Not set</option>
                        <option value="Mild">Mild</option>
                        <option value="Mild to moderate">Mild to moderate</option>
                        <option value="Moderate">Moderate</option>
                        <option value="Moderate to severe">Moderate to severe</option>
                        <option value="Severe">Severe</option>
                        <option value="Contraindicated">Contraindicated</option>
                        <option value="Not recommended">Not recommended</option>
                        <option value="Precaution">Precaution</option>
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
                        <option value="{{ php.row_ep['advice'] }}">{{ php.row_ep['advice'] }}</option>
                        <option value="">Not set</option>
                        <option value="Avoid">Avoid</option>
                        <option value="Caution">Caution</option>
                        <option value="Monitor">Monitor</option>
                        <option value="Not stated">Not stated</option>
            </select>
        </div>
    </div>
    <div class="col-md-6">
        <div><br>
            <label>Category (Pregnancy and Breast Feeding: only as a source states it)</label>
            <input type="text" name="pv_category" class="form-control" value="{{ php.row_ep['category'] }}">
        </div>
    </div>
</div>
<div class="row">
    <div class="col-md-6">
        <div><br>
            <label>Trimester (Pregnancy)</label>
            <input type="text" name="pv_trimester" class="form-control" value="{{ php.row_ep['trimester'] }}">
        </div>
    </div>
    <div class="col-md-6">
        <div><br>
            <label>Exposure / preparation (Pregnancy and Breast Feeding)</label>
            <input type="text" name="pv_exposure" class="form-control" value="{{ php.row_ep['exposure'] }}">
        </div>
    </div>
</div>
</div>
    {% include resolve('modal_edit_without_form.php', 'Admin/Drugs/front_end') %}    {{ generate_names_modal(php.row_ep['heading'], php.row_ep['notes'], php.row_ep['link'], php.row_ep['link_word'], php.row_ep['photo'], php.row_ep['photo_tag'], php.row_ep['ref_id'], php.row_ep['id']) }}

    <button type="submit" name="edit_Pharmacovigilance" class="btn btn-success pull-right"><i
            class="material-icons ">add</i>
        Update</button>

</form>

{% endfor %}{% endif %}