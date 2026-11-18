<?php
include '../../header.php'; 


$Diseases_id=$_GET['id'];
	
$row_single_dis=mysqli_fetch_array(mysqli_query($con, "SELECT * FROM disease___general WHERE id='$Diseases_id' ")); 
// INCLUDE '../../../constant-values.PHP';


// sql query file

//  note modal for adding 
include "../back_end/notes_disease.php";

// modal for modal editing  section with main heading
include 'modal_for_editing_with_main_heading.php';

// modal for modal notes view
include '../../../modal_notes_view.php';
  
// // general section
include 'General_drugs/modals_diseases.php';
// include 'General_drugs/edit_note_modal.php';

// //  classic section
include 'Classic/modal_classic.php';

// // Basic Notes section
include 'Basic_Notes/modal_basic_notes.php';
 

// // Ethiology section
include 'Ethiology/modal_ethiology.php';


// Signs & Symptoms section
include 'Sign_symptoms/modal_sign_symptoms.php';


//Defferential_diagnosissection
include 'Defferential_diagnosis/modal_defferential_diagnosis.php';

// //Lab_imaging
include 'Lab_imaging/modal_lab_imaging.php';
 



// Treatment Aim/Protocol section
  include 'Treatment_aim/modal_treatment_aim.php';



// // Single_drug section
include 'Single_drug/modal_single_drug.php';


// // Fomulations section
include 'Fomulations/modal_formulations.php';


// // Anonymous_Fomulations section
include 'Anonymous_Fomulations/modal_anonymous_formulations.php';



// // Supplimnets section
include 'Suppliments/modal_suppliments.php';



// // Modern Medicine section
include 'Modern_medicine/modal_modern_medicine.php';


//   modalities section
  include 'Modalities/modal_modalities.php';


//   // diet_and_lifestyle
  include 'Diet_and_Lifestyle/modal_diet_and_lifestyle.php';


//  //  research_papers section
 include 'Research_Papers/modal_research_papers.php';

  //  //  Prognosis section
 include 'Prognosis/modal_prognosis.php';




  $_SESSION['Diseases_id']=$Diseases_id;



?>
<!--	link for boostrap modal-->

<!------------------------------------------------------------------------------------------------------- 
	link for boostrap modal-->

<link href="../../../css/index.css" rel="stylesheet" />
<link href="../../../select7/select7.css" rel="stylesheet" />

<!-- link for tiny description -->
<script src="../../../tinymce/tinymce.min.js" referrerpolicy="origin"></script>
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

body {
    background-image: url("../../../assets/img/back.jpg");
    background-repeat: no-repeat;
    background-attachment: fixed;
}
.modal-dialog-full-width {
        width: 100% !important;
        height: 100% !important;
        margin: 0 !important;
        padding: 0 !important;
        max-width:none !important;

    }

    #card-content{
        overflow: scroll;
        height: 80vh;
        
    }
 
</style>






<body>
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

                <a><i class="fa fa"></i><span class="nav-text" style="color:black"
                        ;><b><?php echo $row_single_dis['name']; ?></b></span></a>
                <hr>
            </li>
            <li>
                <a href="#general"><i class="fa fa-bars"></i><span class="nav-text">Identity</span></a>
            </li>
            <li>
                <a href="#classic"><i class="fa fa-circle"></i><span class="nav-text">Classic</span></a></li>
            <li>
                <a href="#basic"><i class="fa fa-clipboard"></i><span class="nav-text">Basic Notes</span></a>
            </li>
            <li>
                <a href="#etio_patho"><i class="fa fa-leaf"></i><span class="nav-text">Etiology/Pathology</span></a>
            </li>
            <li>
                <a href="#signs"><i class="fa fa-terminal"></i><span class="nav-text">Signs & Symptoms</span></a>
            </li>
            <li>
            </li>
            <li>
                <a href="#differential"><i class="fa fa-book"></i><span class="nav-text">Differential
                        Diagnosis</span></a>
            </li>
            <li>
                <a href="#lab"><i class="fa fa-flask"></i><span class="nav-text">Lab / Imaging</span></a>
            </li>

            <li style="margin-top:-15px">
                <hr>
            </li>
            <li style="margin-top:-15px">
                <a href="#aim"><i class="fa fa-comment-o"></i><span class="nav-text">Treatment Aim/Guidelines</span></a>
            </li>
            <li>
                <a href="#drug"><i class="fa fa-plus-square"></i><span class="nav-text">Single Drug</span></a>
            </li>

            <li>
                <a href="#formulation"><i class="fa fa-unlink"></i><span class="nav-text">Formulation</span></a>
            </li>

            <li>
                <a href="#suppli"><i class="fa fa-map-pin"></i><span class="nav-text">Supplements</span></a>
            </li>

            <li>
                <a href="#modern"><i class="fa fa-heartbeat"></i><span class="nav-text">Modern Medicine</span></a>
            </li>

            <li>
                <a href="#modality"><i class="fa fa-user-md"></i><span class="nav-text">Modalities</span></a>
            </li>
            <li>
                <a href="#diet"><i class="fa fa-cutlery"></i><span class="nav-text">Diet & Lifestyle</span></a>
            </li>
            <li style="margin-top:-15px">
                <hr>
            </li>
            <!--<li>
							</li>-->
            <li style="margin-top:-15px">
                <a href="#research"><i class="fa fa-copy"></i><span class="nav-text">Research Papers</span></a>
            </li>
            <li>
                <a href="#prognosis"><i class="fa fa-check-square"></i><span class="nav-text">Complication / Prognosis</span></a>
            </li>
        </ul>
    </nav>
    <div>
        <div class="main-panel">
            <div class="content" style="margin-top:-5px" id="print_id">
                <?php


    
//		selecting data from the table notes using prepaid statement

	   
		   

?>





                <!-- -------------------	section 	General   ---------------------------->
                <?php include 'General_drugs/section_general_drugs.php';  ?>

                <!---------------------	section 	General    end---------------------------->
                <!-- -------------------	section 	Classic   ---------------------------->
                <?php include 'Classic/section_classic.php';  ?>

                <!---------------------	section 	Classic    end---------------------------->
                <!-- -------------------	section 	Basic Notes   ---------------------------->
                <?php include 'Basic_Notes/section_classic.php';  ?>

                <!---------------------	section 	Basic Notes    end---------------------------->
                <!-- -------------------	section Ethiology  ---------------------------->
                <?php include 'Ethiology/section_ethiology.php';  ?>

                <!---------------------	section 	Ethiology   end---------------------------->

                <!-- -------------------	section 	Signs & Symptoms  ---------------------------->
                <?php include 'Sign_symptoms/section_sign_symptoms.php';  ?>

                <!---------------------	section 	Signs & Symptoms   end---------------------------->
                <!-- -------------------	section 	Signs & Symptoms  ---------------------------->
                <?php include 'Defferential_diagnosis/section_defferential_diagnosis.php';  ?>

                <!---------------------	section 	Signs & Symptoms   end---------------------------->

                <!-- -------------------	section Lab / Imaging  ---------------------------->
                <?php include 'Lab_imaging/section_lab_imaging.php';  ?>

                <!---------------------	section 	 Lab / Imaging    end---------------------------->
                <!-- -------------------	section Treatment  ---------------------------->
                <?php include 'Treatment_aim/section_treatment_aim.php';  ?>

                <!---------------------	section 	 Treatment   end---------------------------->


                <!-- -------------------	section Single Drug  ---------------------------->
                <?php include 'Single_drug/section_single_drug.php';  ?>

                <!---------------------	section 	Single drug    end---------------------------->

                <!-- -------------------	section Formulations  ---------------------------->
                <?php include 'Fomulations/section_formulations.php';  ?>

                <!---------------------	section 	 Formulations    end---------------------------->
                <!-- -------------------	section Anonymous Formulations  ---------------------------->
                <?php include 'Anonymous_Fomulations/section_anonymous_formulations.php';  ?>

                <!---------------------	section 	Anonymous Formulations    end---------------------------->
                <!-- -------------------	section Suppliments ---------------------------->
                <?php include 'Suppliments/section_suppliments.php';  ?>

                <!---------------------	section 	Suppliments    end---------------------------->

                <!-- -------------------	section Modern Medicine ---------------------------->
                <?php include 'Modern_medicine/section_modern_medicine.php';  ?>

                <!---------------------	section 	Modern Medicine    end---------------------------->

                <!-- -------------------	section Modalities ---------------------------->
                <?php include 'Modalities/section_modalities.php';  ?>

                <!---------------------	section 	Modalities   end---------------------------->

                <!-- -------------------	section Diet_and_Lifestyle ---------------------------->
                <?php include 'Diet_and_Lifestyle/section_diet_and_lifestyle.php';  ?>

                <!---------------------	section 	Diet_and_Lifestyle   end---------------------------->
                <!-- -------------------	section Research_Papers ---------------------------->
                <?php include 'Research_Papers/section_research_papers.php';  ?>

                <!---------------------	section 	Research_Papers   end---------------------------->
                <!-- -------------------	section Research_Papers ---------------------------->
                <?php include 'Prognosis/section_prognosis.php';  ?>

                <!---------------------	section 	Research_Papers   end---------------------------->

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

        data: "id=" + <?php echo $Diseases_id; ?>+ "&type=" + 'Disease',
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