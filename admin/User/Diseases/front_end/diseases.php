<?php
include '../../../header.php'; 


$Diseases_id=$_GET['id'];
// INCLUDE '../constant-values.PHP';

// modal for view image
include '../../../modal_for_image_view_dis.php'; 


  // modal for modal notes view
include '../../../modal_notes_view.php';

// sql query file
include '../../../sql_querys_disease.php';

// $_SESSION['Diseases_id']=$Diseases_id;



// modal for show other names in single drug
include 'Single_drug/modal_single_drug.php'; 

// modal for show   names in modalities
include 'Modalities/modal_modalities.php'; 

?>
<!--	link for boostrap modal-->

<!------------------------------------------------------------------------------------------------------- 
	link for boostrap modal-->

<link href="css/index.css" rel="stylesheet" />


<!-- link for tiny description -->

<!-- link for multiselect dropdown -->
<!-- <script src="../../../chosen/chosen.jquery.min.js"></script> -->
<link href="../../../chosen/chosen.min.css" rel="stylesheet" />
<!-- 
<link href="css/main.css" rel="stylesheet" /> -->



<script src="js/general_diseasess.js"></script>









<script src="../../../js/jquery-latest.js" type="text/javascript"></script>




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
    @media print {
	nav * {display: none !important;}
    
    .main-menu{border-right: none !important;}
       a[href]:after {
    content: none !important;
  }
    }
</style>



<?php
	
$row_single_dis=mysqli_fetch_array(mysqli_query($con, "SELECT * FROM disease___general WHERE id='$Diseases_id' ")); 
	
	?>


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
            <?php if($numberofrows_class!==0){ ?>
            <li>
                <a href="#classic"><i class="fa fa-circle"></i><span class="nav-text">Classic</span></a></li>
            <?php } 
         if($numberofrows_bas_nt!==0){ ?>
            <li>
                <a href="#basic"><i class="fa fa-clipboard"></i><span class="nav-text">Basic Notes</span></a>
            </li>
            <?php } 
         if($numberofrows_eth!==0){ ?>
            <li>
                <a href="#etio_patho"><i class="fa fa-leaf"></i><span class="nav-text">Etiology/Pathology</span></a>
            </li>
            <?php } 
         if($numberofrows_sign!==0){ ?>
            <li>
                <a href="#signs"><i class="fa fa-terminal"></i><span class="nav-text">Signs & Symptoms</span></a>
            </li>
           <?php }  ?>
          
            <?php 
         if($numberofrows_diffre!==0){ ?>
            <li>
                <a href="#differential"><i class="fa fa-book"></i><span class="nav-text">Differential
                        Diagnosis</span></a>
            </li>
            <?php } 
         if($numberofrows_imaging!==0){ ?>
            <li>
                <a href="#lab"><i class="fa fa-flask"></i><span class="nav-text">Lab / Imaging</span></a>
            </li>

      
            <?php } ?>
            <li style="margin-top:-15px">
                <hr>
            </li>
            <?php
         if($numberofrows_treatment!==0){ ?>
            <li  >
                <a href="#aim"><i class="fa fa-comment-o"></i><span class="nav-text">Treatment Aim/Guidelines</span></a>
            </li>
            <?php } 
         if($numberofrows_single_drug!==0){ ?>
            <li>
                <a href="#drug"><i class="fa fa-plus-square"></i><span class="nav-text">Single Drug</span></a>
            </li>
            <?php } 
         if($numberofrows_formulation!==0){ ?>
            <li>
                <a href="#formulation"><i class="fa fa-unlink"></i><span class="nav-text">Formulation</span></a>
            </li>
            <?php } 
         if($numberofrows_suppliments!==0){ ?>
            <li>
                <a href="#suppli"><i class="fa fa-map-pin"></i><span class="nav-text">Supplements</span></a>
            </li>
            <?php } 
         if($numberofrows_modern!==0){ ?>
            <li>
                <a href="#modern"><i class="fa fa-heartbeat"></i><span class="nav-text">Modern Medicine</span></a>
            </li>
            <?php } 
         if($numberofrows_modalities!==0){ ?>
            <li>
                <a href="#modality"><i class="fa fa-user-md"></i><span class="nav-text">Modalities</span></a>
            </li>
            <?php } 
         if($numberofrows_dietand!==0 ||     $numberofrows__life!==0){ ?>
            <li>
                <a href="#diet"><i class="fa fa-cutlery"></i><span class="nav-text">Diet & Lifestyle</span></a>
            </li>
            <?php }  ?>
            <li style="margin-top:-15px">
                <hr>
            </li>
            <?php 
         if($numberofrows__reserch!==0){ ?>
            <li style="margin-top:-15px">
                <a href="#research"><i class="fa fa-copy"></i><span class="nav-text">Research Papers</span></a>
            </li>
            <?php } 
         if($numberofrows__Prognosis!==0){ ?>
            <li>
                <a href="#prognosis"><i class="fa fa-check-square"></i><span class="nav-text">Complication / Prognosis</span></a>
            </li>
            <?php } ?>
        </ul>
    </nav>
    <div>
        <div class="main-panel">
            <div class="content" style="margin-top:-5px" id="print_id">

          
 
	<a  href="#popup1" id="show_popup" > </a>
 


 
                <!-- -------------------	section 	General diseasess ---------------------------->
                <?php include 'General_dis/section_diseases.php';  ?>

                <!---------------------	section 	General diseasess  end---------------------------->

                <!-- -------------------	section 	Classic   ---------------------------->
                <?php  if($numberofrows_class!==0)include 'Classic/section_classic.php';  ?>

                <!---------------------	section 	Classic    end---------------------------->
                <!-- -------------------	section 	Basic Notes   ---------------------------->
                <?php  if($numberofrows_bas_nt!==0)include 'Basic_Notes/section_bas.php';  ?>

                <!---------------------	section 	Basic Notes    end---------------------------->
                <!-- -------------------	section Ethiology  ---------------------------->
                <?php  if($numberofrows_eth!==0)include 'Ethiology/section_ethiology.php';  ?>

                <!---------------------	section 	Ethiology   end---------------------------->

                <!-- -------------------	section 	Signs & Symptoms  ---------------------------->
                <?php  if($numberofrows_sign!==0)include 'Sign_symptoms/section_sign_symptoms.php';  ?>

                <!---------------------	section 	Signs & Symptoms   end---------------------------->
                <!-- -------------------	section 	Signs & Symptoms  ---------------------------->
                <?php  if($numberofrows_diffre!==0)include 'Defferential_diagnosis/section_defferential_diagnosis.php';  ?>

                <!---------------------	section 	Signs & Symptoms   end---------------------------->

                <!-- -------------------	section Lab / Imaging  ---------------------------->
                <?php  if($numberofrows_imaging!==0)include 'Lab_imaging/section_lab_imaging.php';  ?>

                <!---------------------	section 	 Lab / Imaging    end---------------------------->
                <!-- -------------------	section Treatment  ---------------------------->
                <?php  if($numberofrows_treatment!==0)include 'Treatment_aim/section_treatment_aim.php';  ?>

                <!---------------------	section 	 Treatment   end---------------------------->


                <!-- -------------------	section Single Drug  ---------------------------->
                <?php  if($numberofrows_single_drug!==0)include 'Single_drug/section_single_drug.php';  ?>

                <!---------------------	section 	Single drug    end---------------------------->

                <!-- -------------------	section Formulations  ---------------------------->
                <?php  if($numberofrows_formulation!==0)include 'Fomulations/section_formulations.php';  ?>

                <!---------------------	section 	 Formulations    end---------------------------->
                <!-- -------------------	section Anonymous Formulations  ---------------------------->
                <?php  if($numberofrows_Panacea!==0)include 'Anonymous_Fomulations/section_anonymous_formulations.php';  ?>

                <!---------------------	section 	Anonymous Formulations    end---------------------------->
                <!-- -------------------	section Suppliments ---------------------------->
                <?php  if($numberofrows_suppliments!==0)include 'Suppliments/section_suppliments.php';  ?>

                <!---------------------	section 	Suppliments    end---------------------------->

                <!-- -------------------	section Modern Medicine ---------------------------->
                <?php  if($numberofrows_modern!==0)include 'Modern_medicine/section_modern_medicine.php';  ?>

                <!---------------------	section 	Modern Medicine    end---------------------------->

                <!-- -------------------	section Modalities ---------------------------->
                <?php  if($numberofrows_modalities!==0)include 'Modalities/section_modalities.php';  ?>

                <!---------------------	section 	Modalities   end---------------------------->

                <!-- -------------------	section Diet_and_Lifestyle ---------------------------->
                <?php  if($numberofrows_dietand!==0 || $numberofrows__life!==0)include 'Diet_and_Lifestyle/section_diet_and_lifestyle.php';  ?>

                <!---------------------	section 	Diet_and_Lifestyle   end---------------------------->
                <!-- -------------------	section Research_Papers ---------------------------->
                <?php  if($numberofrows__reserch!==0)include 'Research_Papers/section_research_papers.php';  ?>

                <!---------------------	section 	Research_Papers   end---------------------------->
                <!-- -------------------	section Research_Papers ---------------------------->
                <?php  if($numberofrows__Prognosis!==0)include 'Prognosis/section_prognosis.php';  ?>

                <!---------------------	section 	Research_Papers   end---------------------------->
            </div>
        </div>
    </div>

    <!-- for datatable -->
    <script>
    $(document).ready(function() {
        $('.data_table_').DataTable();
    });
    </script>

    <!-- data table -->
    <link href="css/datatable_.css" rel="stylesheet">
    <link href="css/data_table.min.css" rel="stylesheet">
    <script src="../../../vendor/datatables/jquery.dataTables.min.js"></script>
    <script src="../../../vendor/datatables/dataTables.bootstrap4.min.js"></script>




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







</body>
<?php include '../../../footer.php'; ?>