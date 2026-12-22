{#- Converted from admin/Admin/Drugs/front_end/add_drug.php by tools/port/php2jinja.py. Do not edit: convert again. #}
{% include resolve('../../header.php', 'Admin/Drugs/front_end') %}{% do php.assign('singleDrug_id', _GET['id']) %}{% include resolve('modal_for_editing_to_pharmacology.php', 'Admin/Drugs/front_end') %}{% include resolve('../../../modal_notes_view.php', 'Admin/Drugs/front_end') %}{% include resolve('General_drugs/modals_drugs.php', 'Admin/Drugs/front_end') %}{% include resolve('General_drugs/edit_note_modal.php', 'Admin/Drugs/front_end') %}{% include resolve('Part_used/modal_parts_used.php', 'Admin/Drugs/front_end') %}{% include resolve('Adulterants/modal_adulterants.php', 'Admin/Drugs/front_end') %}{% include resolve('Natural_contents/modal_natural_content.php', 'Admin/Drugs/front_end') %}{% include resolve('Medical_Users/modal_medical_users.php', 'Admin/Drugs/front_end') %}{% include resolve('Experimental_Pharmacology/modal_experimental_pharmacology.php', 'Admin/Drugs/front_end') %}{% include resolve('Clinical_Pharmacology/modal_clinical_pharmacology.php', 'Admin/Drugs/front_end') %}{% include resolve('Basic_Pharmacology/modal_basic_pharmacology.php', 'Admin/Drugs/front_end') %}{% include resolve('Pharmacokinetics/modal_pharmacokinetics.php', 'Admin/Drugs/front_end') %}{% include resolve('Pharmacodynamics/modal_pharmacodynamics.php', 'Admin/Drugs/front_end') %}{% include resolve('Pharmacovigilance/modal_pharmacovigilance.php', 'Admin/Drugs/front_end') %}{% include resolve('Dosage_Forms/modal_dosage_form.php', 'Admin/Drugs/front_end') %}{% include resolve('Food_Form_Used/modal_food_form_used.php', 'Admin/Drugs/front_end') %}{% include resolve('Important_Formulations/modal_important_formulations.php', 'Admin/Drugs/front_end') %}{% include resolve('Lab_Values/modal_lab_values.php', 'Admin/Drugs/front_end') %}{% include resolve('Legal_Status/modal_legal_status.php', 'Admin/Drugs/front_end') %}{% do session_set('drug_id', php.singleDrug_id) %}<!--	link for boostrap modal-->

<!------------------------------------------------------------------------------------------------------- 
	link for boostrap modal-->

<link href="../../../css/index.css" rel="stylesheet" />
<link href="../../../select7/select7.css" rel="stylesheet" />

<!-- link for tiny description -->
<script src="../../../tinymce/tinymce.min.js"
    referrerpolicy="origin"></script>
<!-- link for multiselect dropdown -->
<script src="../../../chosen/chosen.jquery.min.js"></script>
<link href="../../../chosen/chosen.min.css" rel="stylesheet" />





<script src="js/general_drugs.js"></script>

<style>
h6 {
    width: 100%;
    text-align: center;
    border-bottom: 1px solid #43a047;
    line-height: 0.1em;
    margin: 15px 0 15px;
}

h6 span {
    background: #fff;
    padding: 0 3px;
}


.lds-facebook {
    display: inline-block;
    position: relative;
    width: 80px;
    height: 80px;
    position: fixed;
    top: 50%;
    left: 50%;
    position: fixed;
    z-index: 10;
}

.lds-facebook div {
    display: inline-block;
    position: absolute;
    left: 8px;
    width: 16px;
    background: #66bb6a;
    animation: lds-facebook 1.2s cubic-bezier(0, 0.5, 0.5, 1) infinite;
}

.lds-facebook div:nth-child(1) {
    left: 8px;
    animation-delay: -0.24s;
}

.lds-facebook div:nth-child(2) {
    left: 32px;
    animation-delay: -0.12s;
}

.lds-facebook div:nth-child(3) {
    left: 56px;
    animation-delay: 0;
}

@keyframes lds-facebook {
    0% {
        top: 8px;
        height: 64px;
    }

    50%,
    100% {
        top: 24px;
        height: 32px;
    }
}
body  {
  background-image: url("../../../assets/img/back.jpg");
  background-repeat: no-repeat;
  background-attachment: fixed;
}
</style>



{% do php.assign('row_single_drug', fetch(query('SELECT * FROM drug___single_drug WHERE id=? ', [php_str(php.singleDrug_id)]))) %}

<body >
    <div class="" id="spin_image">
        <div></div>
        <div></div>
        <div></div>
    </div>
    <div class="centered    "> <img src="" style="margin-top: 25px;"></div>

    <nav class="main-menu navbar-fixed-left navbar-absolute" style="width:250px; position:fixed">
        <ul>
            <li><a href="index.php"><i class="fa fa-home"></i><span class="nav-text">Home</span></a></li>
            <li>
                <hr>
            </li>
            <li>

                <a><i class="fa fa"></i><span class="nav-text" style="color:black";><b>{{ php.row_single_drug['drug_Name'] }}</b></span></a>
                <hr>
            </li>
            <li>

                <a href="#general"><i class="fa fa-folder-open"></i><span class="nav-text">General Details</span></a>
            </li>
            <li>

                <a href="#parts"><i class="fa fa-puzzle-piece"></i><span class="nav-text">Parts Used</span></a>
            </li>
            <li>

                <a href="#natural"><i class="fa fa-ellipsis-h"></i><span class="nav-text">Natural Contents</span></a>
            </li>
            <li>

                <a href="#medical"><i class="fa fa-tasks"></i><span class="nav-text">Medical Uses </span></a>
            </li>
            <li>

                <a href="#exp"><i class="fa fa-plus-square"></i><span class="nav-text">Exp.Pharmacology</span></a>
            </li>
            <li>

                <a href="#clinical"><i class="fa fa-plus-square-o"></i><span class="nav-text">Clinical
                        Pharmacology</span></a>
            </li>
            <li>

                <a href="#basic"><i class="fa fa-check-square"></i><span class="nav-text">Basic Pharmacology</span></a>
            </li>
            <li>

                <a href="#kinetics"><i class="fa fa-share-alt-square"></i><span
                        class="nav-text">Pharmacokinetics</span></a>
            </li>
            <li>

                <a href="#dynamics"><i class="fa fa-share-alt"></i><span class="nav-text">Pharmacodynamics</span></a>
            </li>
            <li>

                <a href="#vigilance"><i class="fa fa-search-plus"></i><span
                        class="nav-text">Pharmacovigilance</span></a>
            </li>
            <li>

                <a href="#dosage"><i class="fa fa-braille"></i><span class="nav-text">Dosage Forms</span></a>
            </li>
            <li>

                <a href="#food"><i class="fa fa-lemon-o"></i><span class="nav-text">Food Forms Used</span></a>
            </li>
            <li>

                <a href="#important"><i class="fa fa-object-group"></i><span class="nav-text">Important
                        Formulations</span></a>
            </li>
            <li>

                <a href="#heavy"><i class="fa fa-tag"></i><span class="nav-text">Lab Values</span></a>
            </li>
            <li>

                <a href="#schedule"><i class="fa fa-calendar-check-o"></i><span class="nav-text">Legal Status</span></a>
            </li>
        </ul>
    </nav>
    <div>
        <div class="main-panel">
            <div class="content" style="margin-top:-5px" id="print_id">
                




                <!-- -------------------	section 	General Drugs ---------------------------->
                {% include resolve('General_drugs/section_general_drugs.php', 'Admin/Drugs/front_end') %}
                <!---------------------	section 	General Drugs  end---------------------------->


                <!---------------------	section 	General Drugs ---------------------------->
                {% include resolve('Part_used/section_part_used.php', 'Admin/Drugs/front_end') %}
                <!---------------------	section 	General Drugs  end---------------------------->
                <!---------------------	section 	Adulterants ---------------------------->
                {% include resolve('Adulterants/section_adulterants.php', 'Admin/Drugs/front_end') %}
                <!---------------------	section 	Adulterants  end---------------------------->
                <!---------------------	section 	Natural Content ---------------------------->
                {% include resolve('Natural_contents/section_natural_content.php', 'Admin/Drugs/front_end') %}
                <!---------------------	section 	Natural Content  end---------------------------->
                <!---------------------	section 	medical users ---------------------------->
                {% include resolve('Medical_Users/section_medical_users.php', 'Admin/Drugs/front_end') %}
                <!---------------------	section 	medical users end---------------------------->

                <!---------------------	section 	Experimental Pharmacology ---------------------------->
                {% include resolve('Experimental_Pharmacology/section_experimental_pharmacology.php', 'Admin/Drugs/front_end') %}
                <!---------------------	section 	Experimental Pharmacology end---------------------------->

                <!---------------------	section 	Clinical Pharmacology ---------------------------->
                {% include resolve('Clinical_Pharmacology/section_clinical_pharmacology.php', 'Admin/Drugs/front_end') %}
                <!---------------------	section 	Clinical Pharmacology end---------------------------->

                <!---------------------	section 	Basic Pharmacology ---------------------------->
                {% include resolve('Basic_Pharmacology/section_basic_pharmacology.php', 'Admin/Drugs/front_end') %}
                <!---------------------	section 	Basic Pharmacology end---------------------------->

                <!---------------------	section 	Pharmacokinetics   ---------------------------->
                {% include resolve('Pharmacokinetics/section_pharmacokinetics.php', 'Admin/Drugs/front_end') %}
                <!---------------------	section 	Pharmacokinetics  end---------------------------->



                <!---------------------	section 	Pharmacodynamics ---------------------------->
                {% include resolve('Pharmacodynamics/section_pharmacodynamics.php', 'Admin/Drugs/front_end') %}
                <!---------------------	section 	Pharmacokinetics  end---------------------------->



                <!---------------------	section 	Food Form Used ---------------------------->
                {% include resolve('Pharmacovigilance/section_pharmacovigilance.php', 'Admin/Drugs/front_end') %}
                <!---------------------	section 	Food Form Used  end-------------------------- -->
                <!---------------------	section 	Dosage_Forms ---------------------------->
                {% include resolve('Dosage_Forms/section_dosage_form.php', 'Admin/Drugs/front_end') %}
                <!---------------------	section 	Dosage_Forms  end-------------------------- -->

                <!---------------------	section 	Food Form Used ---------------------------->
                {% include resolve('Food_Form_Used/section_food_form_used.php', 'Admin/Drugs/front_end') %}
                <!---------------------	section 	Food Form Used  end-------------------------- -->

                <!---------------------	section 	Important Formulations ---------------------------->
                {% include resolve('Important_Formulations/section_Important_formulations.php', 'Admin/Drugs/front_end') %}
                <!---------------------	section 	Important Formulations  end-------------------------- -->

                <!---------------------	section 	Lab Values ---------------------------->
                {% include resolve('Lab_Values/section_lab_values.php', 'Admin/Drugs/front_end') %}
                <!---------------------	section 	Lab Values  end-------------------------- -->

                <!---------------------	section 	Legal Status---------------------------->
                {% include resolve('Legal_Status/section_legal_status.php', 'Admin/Drugs/front_end') %}
                <!---------------------	section Legal Status  end-------------------------- -->



            </div>
        </div>
    </div>

    <script>
    $(document).on("click", ".open-AddBookDialog", function() {

        var myBookId = $(this).data('id');
        // alert(myBookId);
        $("#modalAdd_description_partsUsed #ref_id").val(myBookId);


    });

    // section for multiple select 

    $('.tokenize-sample-demo1').chosen({

        width: "95%"
    })
    // ('multiple_demo');
    </script>



	<script>
	$(window).focus(function() {
  
		   $.ajax({
        type: "POST",
        url: "../../set_session_ajax.php",

        data: "id=" + {{ php.singleDrug_id }}+ "&type=" + 'Drugs',
        cache: false,

        success: function(response) {
            // alert(response);



            // $("#change_section").html(response);





        }

    });
});
	</script>




</body>
{% include resolve('../../../footer.php', 'Admin/Drugs/front_end') %}