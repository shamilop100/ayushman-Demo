<?php
include '../../../header.php'; 


$formula_id=$_GET['id'];
// INCLUDE '../constant-values.PHP';

// modal for view image
include '../../../modal_for_image_view.php'; 


  // modal for modal notes view
include '../../../modal_notes_view.php';


  // modal for content section
  include 'Contents/modal_contents.php';



// sql query file
include '../../../sql_querys_formulas.php';

// $_SESSION['drug_id']=$formula_id;



?>
<!--	link for boostrap modal-->

<!------------------------------------------------------------------------------------------------------- 
	link for boostrap modal-->

<link href="css/index.css" rel="stylesheet" />


<!-- link for tiny description -->

<!-- link for multiselect dropdown -->
<!-- <script src="../../../chosen/chosen.jquery.min.js"></script> -->
<link href="../../../chosen/chosen.min.css" rel="stylesheet" />

<link href="css/main.css" rel="stylesheet" />



<script src="js/general_drugs.js"></script>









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
body  {
  background-image: url("../../../assets/img/back.jpg");
  background-repeat: no-repeat;
  background-attachment: fixed;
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
	
    $row_formula=mysqli_fetch_array(mysqli_query($con, "SELECT * FROM for___general WHERE id='$formula_id' ")); 
	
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

                <a><i class="fa fa"></i><span class="nav-text" style="color:black"
                        ;><b><?php echo $row_formula['name']; ?></b></span></a>
                <hr>
            </li>

            <li>

                <a href="#general"><i class="fa fa-folder-open"></i><span class="nav-text">General Details</span></a>
            </li>

            <?php if($numberofrows____note_content!==0){ ?>

            <li>

                <a href="#Contents"><i class="fa fa-ellipsis-h"></i><span class="nav-text">Contents</span></a>
            </li><?php } ?>
            <?php if($numberofrows____note_manufacture!==0){ ?>

            <li>

                <a href="#manufacture"><i class="fa fa-tasks"></i><span class="nav-text">Manufacturing Process </span></a>
            </li><?php } ?>
            <?php if($numberofrows____dosage!==0){ ?>

            <li>

                <a href="#dosage_single"><i class="fa fa-plus-square"></i><span class="nav-text">Dosage Forms</span></a>
            </li><?php } ?>

            <?php if($numberofrows____nutrision!==0){ ?>

            <li>

                <a href="#Nutrision"><i class="fa fa-plus-square"></i><span class="nav-text">Nutritional
                        Fact</span></a>
            </li><?php } ?>



            <?php   if($numberofrows____medical_uses!==0){ ?>
            <li>

                <a href="#medical"><i class="fa fa-plus-square-o"></i><span class="nav-text">Medical Uses</span></a>
            </li><?php } ?>
            <?php if($numberofrows___exp_pharmacos!==0){ ?>

            <li>

                <a href="#ex_paramacho"><i class="fa fa-check-square"></i><span class="nav-text">Experimental
                        Pharmacology</span></a>
            </li><?php } ?>
            <?php if($numberofrows___clinical_pharmacology!==0){ ?>
            <li>

                <a href="#clinical"><i class="fa fa-share-alt-square"></i><span class="nav-text">Clinical
                        Pharmacology</span></a>
            </li><?php } ?>
            <?php if($numberofrows___basic_pharmacology!==0){ ?>

            <li>

                <a href="#basic_phar"><i class="fa fa-share-alt"></i><span class="nav-text">Basic
                        Pharmacology</span></a>
            </li><?php } ?>
            <?php if($numberofrows___pharmacokinetics!==0){ ?>

            <li>

                <a href="#kinetics"><i class="fa fa-search-plus"></i><span class="nav-text">Pharmacokinetics</span></a>
            </li><?php } ?>
            <?php if($numberofrows___pharmacodynamics!==0){ ?>

            <li>

                <a href="#dynamics"><i class="fa fa-braille"></i><span class="nav-text">Pharmacodynamics</span></a>
            </li><?php } ?>
            <?php if($numberofrows___pharmacovigilance!==0){ ?>

            <li>

                <a href="#vigilance"><i class="fa fa-lemon-o"></i><span class="nav-text">Pharmacovigilance</span></a>
            </li><?php } ?>
            <?php if($numberofrows___lab_values!==0){ ?>

            <li>

                <a href="#heavy"><i class="fa fa-object-group"></i><span class="nav-text">Lab Values</span></a>
            </li><?php } ?>
            <?php if($numberofrows___LEGAL_STATUS!==0){ ?>

            <li>

                <a href="#schedule"><i class="fa fa-tag"></i><span class="nav-text">Legal Status</span></a>
            </li><?php } ?>

        </ul>
    </nav>
    <div>
        <div class="main-panel">
            <div class="content" style="margin-top:-5px" id="print_id">


                <!-- -------------------	section 	General  ---------------------------->
                <?php include 'General_Formula/section_General_Formula.php';  ?>

                <!---------------------	section 	General   end---------------------------->
                <!-- -------------------	section 	Contents ---------------------------->
                <?php if($numberofrows____note_content!==0)include 'Contents/section_contents.php';  ?>

                <!---------------------	section 	Contents  end---------------------------->
                <!-- -------------------	section 	Manufacturing Process ---------------------------->
                <?php if($numberofrows____note_manufacture!==0)include 'Manufacture_process/section_manufactor.php';  ?>

                <!---------------------	section 	Manufacturing Process  end---------------------------->
                <!-- -------------------	section 	Dosage ---------------------------->
                <?php if($numberofrows____dosage!==0)include 'Dosage_Forms/section_dosage_form.php';  ?>

                <!---------------------	section 	Dosage end---------------------------->


                <!-- -------------------	section 	Nutrision Fact ---------------------------->
                <?php if($numberofrows____nutrision!==0)include 'Nutritional_Fact/section_nutritional_fact.php';  ?>

                <!---------------------	section 	Nutrision Fact end---------------------------->

                <!-- -------------------	section 	Medical uses Fact ---------------------------->
                <?php if($numberofrows____medical_uses!==0)include 'Medical_uses/section_medical_uses.php';  ?>

                <!---------------------	section 	Medical usesend---------------------------->
                

                <!-- -------------------	section 	Experimental Pharmacology ---------------------------->

                <?php if($numberofrows___exp_pharmacos!==0)include 'Experimental_Pharmacology/section_experimental_pharmacology.php';  ?>
                <!---------------------	section 	Experimental Pharmacology  end---------------------------->

                <!-- -------------------	section 	Clinical Pharmacology ---------------------------->

                <?php if($numberofrows___clinical_pharmacology!==0)include 'Clinical_Pharmacology/section_clinical_pharmacology.php';  ?>
                <!---------------------	section 	Clinical Pharmacology  end---------------------------->

                <!-- -------------------	section 	Basic Pharmacology ---------------------------->

                <?php if($numberofrows___basic_pharmacology!==0)include 'Basic_Pharmacology/section_basic_pharmacology.php';  ?>
                <!---------------------	section 	Basic Pharmacology  end---------------------------->

                <!-- -------------------	section 	pharmacokinetics Pharmacology ---------------------------->

                <?php if($numberofrows___pharmacokinetics!==0)include 'Pharmacokinetics/section_pharmacokinetics.php';  ?>
                <!---------------------	section 	pharmacokinetics Pharmacology  end---------------------------->


                <!-- -------------------	section 	Pharmacodynamics Pharmacology ---------------------------->

                <?php if($numberofrows___pharmacodynamics!==0)include 'Pharmacodynamics/section_pharmacodynamics.php';  ?>
                <!---------------------	section 	Pharmacodynamics Pharmacology  end---------------------------->


                <!-- -------------------	section 	Pharmacovigilance Pharmacology ---------------------------->

                <?php if($numberofrows___pharmacovigilance!==0)include 'Pharmacovigilance/section_pharmacovigilance.php';  ?>
                <!---------------------	section 	Pharmacovigilance Pharmacology  end---------------------------->

                <!-- -------------------	section 	Lab_Values   ---------------------------->

                <?php if($numberofrows___lab_values!==0)include 'Lab_Values/section_lab_values.php';  ?>
                <!---------------------	section 	Lab_Values    end---------------------------->
                <!-- -------------------	section 	Legal_Status   ---------------------------->

                <?php if($numberofrows___LEGAL_STATUS!==0)include 'Legal_Status/section_legal_status.php';  ?>
                <!---------------------	section 	  Legal_Status  end---------------------------->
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