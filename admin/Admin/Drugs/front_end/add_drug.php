<?php
include '../../header.php'; 


$singleDrug_id=$_GET['id'];
// INCLUDE '../../../constant-values.PHP';


// sql query file



// modal for modal editing 
// Experimental Pharmacology
// Clinical Pharmacology
// Basic Pharmacology
// Pharmacokinetics
// Pharmacodynamics
// Pharmacovigilance
include 'modal_for_editing_to_pharmacology.php';

// modal for modal notes view
include '../../../modal_notes_view.php';
  
// general section
include 'General_drugs/modals_drugs.php';
include 'General_drugs/edit_note_modal.php';

// parts used section
include 'Part_used/modal_parts_used.php';

// natural content section
include 'Natural_contents/modal_natural_content.php';
 

// medical users section
include 'Medical_Users/modal_medical_users.php';


// Experimental Pharmacology section
include 'Experimental_Pharmacology/modal_experimental_pharmacology.php';
 

// Clinical Pharmacology section
include 'Clinical_Pharmacology/modal_clinical_pharmacology.php';


// Basic Pharmacology section
include 'Basic_Pharmacology/modal_basic_pharmacology.php';



// Pharmacokinetics section
include 'Pharmacokinetics/modal_pharmacokinetics.php';


// Pharmacodynamics section
include 'Pharmacodynamics/modal_pharmacodynamics.php';


// Pharmacovigilance section
include 'Pharmacovigilance/modal_pharmacovigilance.php';



// Dosage Forms section
include 'Dosage_Forms/modal_dosage_form.php';



// Food Form Used section
include 'Food_Form_Used/modal_food_form_used.php';


  // Important Formulations section
include 'Important_Formulations/modal_important_formulations.php';


  // Lab Values section
  include 'Lab_Values/modal_lab_values.php';


 // Legal Status section
 include 'Legal_Status/modal_legal_status.php';

  



  $_SESSION['drug_id']=$singleDrug_id;



?>
<!--	link for boostrap modal-->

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



<?php
	
$row_single_drug=mysqli_fetch_array(mysqli_query($con, "SELECT * FROM drug___single_drug WHERE id='$singleDrug_id' ")); 
	
	?>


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

                <a><i class="fa fa"></i><span class="nav-text" style="color:black";><b><?php echo $row_single_drug['drug_Name']; ?></b></span></a>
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
                <?php


    
//		selecting data from the table notes using prepaid statement

	   
		   

?>





                <!-- -------------------	section 	General Drugs ---------------------------->
                <?php include 'General_drugs/section_general_drugs.php';  ?>

                <!---------------------	section 	General Drugs  end---------------------------->


                <!---------------------	section 	General Drugs ---------------------------->
                <?php include 'Part_used/section_part_used.php';  ?>

                <!---------------------	section 	General Drugs  end---------------------------->
                <!---------------------	section 	Natural Content ---------------------------->
                <?php include 'Natural_contents/section_natural_content.php';  ?>

                <!---------------------	section 	Natural Content  end---------------------------->
                <!---------------------	section 	medical users ---------------------------->
                <?php include 'Medical_Users/section_medical_users.php';  ?>

                <!---------------------	section 	medical users end---------------------------->

                <!---------------------	section 	Experimental Pharmacology ---------------------------->
                <?php include 'Experimental_Pharmacology/section_experimental_pharmacology.php';  ?>

                <!---------------------	section 	Experimental Pharmacology end---------------------------->

                <!---------------------	section 	Clinical Pharmacology ---------------------------->
                <?php include 'Clinical_Pharmacology/section_clinical_pharmacology.php';  ?>

                <!---------------------	section 	Clinical Pharmacology end---------------------------->

                <!---------------------	section 	Basic Pharmacology ---------------------------->
                <?php include 'Basic_Pharmacology/section_basic_pharmacology.php';  ?>

                <!---------------------	section 	Basic Pharmacology end---------------------------->

                <!---------------------	section 	Pharmacokinetics   ---------------------------->
                <?php include 'Pharmacokinetics/section_pharmacokinetics.php';  ?>

                <!---------------------	section 	Pharmacokinetics  end---------------------------->



                <!---------------------	section 	Pharmacodynamics ---------------------------->
                <?php include 'Pharmacodynamics/section_pharmacodynamics.php';  ?>

                <!---------------------	section 	Pharmacokinetics  end---------------------------->



                <!---------------------	section 	Food Form Used ---------------------------->
                <?php include 'Pharmacovigilance/section_pharmacovigilance.php';  ?>

                <!---------------------	section 	Food Form Used  end-------------------------- -->
                <!---------------------	section 	Dosage_Forms ---------------------------->
                <?php include 'Dosage_Forms/section_dosage_form.php';  ?>

                <!---------------------	section 	Dosage_Forms  end-------------------------- -->

                <!---------------------	section 	Food Form Used ---------------------------->
                <?php include 'Food_Form_Used/section_food_form_used.php';  ?>

                <!---------------------	section 	Food Form Used  end-------------------------- -->

                <!---------------------	section 	Important Formulations ---------------------------->
                <?php include 'Important_Formulations/section_Important_formulations.php';  ?>

                <!---------------------	section 	Important Formulations  end-------------------------- -->

                <!---------------------	section 	Lab Values ---------------------------->
                <?php include 'Lab_Values/section_lab_values.php';  ?>

                <!---------------------	section 	Lab Values  end-------------------------- -->

                <!---------------------	section 	Legal Status---------------------------->
                <?php include 'Legal_Status/section_legal_status.php';  ?>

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

        data: "id=" + <?php echo $singleDrug_id; ?>+ "&type=" + 'Drugs',
        cache: false,

        success: function(response) {
            // alert(response);



            // $("#change_section").html(response);





        }

    });
});
	</script>




</body>
<?php include '../../../footer.php'; ?>