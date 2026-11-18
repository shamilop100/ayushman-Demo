<?php
include '../../header.php'; 


$modality_id=$_GET['id'];
// INCLUDE '../../../constant-values.PHP';

// modal for modal notes view
include '../../../modal_notes_view.php';
 
//  note modal for adding 
include "../back_end/notes_modal_modality.php";


// modal for modal editing 
//  Basic Notes
include 'modal_for_editing_to_modality.php';



// notes modal for edit notes/description
include 'edit_note_modal.php';


// general section
include 'General_modaliteis/modal_General_modaliteis.php';

 
// Basic Notes
include 'Basic_Notes/modal_basic_notes.php';


// Procedure
include 'Procedure/modal_procedure.php';


// Indications
include 'Indications/modal_Indications.php';



// Medicine Used
include 'Medicines_Used/modal_medicines_used.php';


// Contra Indications
include 'Contra_Indications/modal_contra_indication.php';


// Pregnency Category
include 'Pregnency_Category/modal_pregnancy.php';

// Breastfeeding Category
include 'Breastfeeding/modal_Breastfeeding.php';


 // Complications
include 'Complications/modal_complications.php';



// Legal_status
include 'Legal_status/modal_legal_status.php';



$_SESSION['modality_id']=$modality_id;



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



<script src="js/general.js"></script>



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
</style>



<?php
	
$row_modality=mysqli_fetch_array(mysqli_query($con, "SELECT * FROM modal___general WHERE id='$modality_id' ")); 
	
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
                        ;><b><?php echo $row_modality['name']; ?></b></span></a>
                <hr>
            </li>
            <li>

                <a href="#general"><i class="fa fa-folder-open"></i><span class="nav-text">General Details</span></a>
            </li>
            <li>

                <a href="#basic"><i class="fa fa-puzzle-piece"></i><span class="nav-text">Basic Note</span></a>
            </li>
            <li>

                <a href="#Procedures"><i class="fa fa-ellipsis-h"></i><span class="nav-text">Procedure</span></a>
            </li>
            <li>

                <a href="#indications"><i class="fa fa-tasks"></i><span class="nav-text">Indications
                    </span></a>
            </li>
            <li>

                <a href="#medicine"><i class="fa fa-plus-square"></i><span class="nav-text">Medicine Used</span></a>
            </li>
            <li>

                <a href="#contra"><i class="fa fa-plus-square-o"></i><span class="nav-text">Contra
                        Indications</span></a>
            </li>
            <li>

                <a href="#preg_cond"><i class="fa fa-check-square"></i><span class="nav-text">Pregnancy
                        Condition</span></a>
            </li>
            <li>

                <a href="#breadfeed"><i class="fa fa-share-alt-square"></i><span
                        class="nav-text">Breastfeeding</span></a>
            </li>
            <li>

                <a href="#compli"><i class="fa fa-share-alt"></i><span class="nav-text">Complications</span></a>
            </li>
            <li>

                <a href="#legalsStatus"><i class="fa fa-search-plus"></i><span class="nav-text">Legal Status</span></a>
            </li>

        </ul>
    </nav>
    <div>
        <div class="main-panel">
            <div class="content" style="margin-top:-5px" id="print_id">
                <?php


    
//		selecting data from the table notes using prepaid statement

	   
		   

?>





                <!-- -------------------	section 	General_modaliteis ---------------------------->
                <?php include 'General_modaliteis/section_General_modaliteis.php';  ?>

                <!---------------------	section 	General_modaliteis  end---------------------------->
                <!-- -------------------	section 	Basic Notes ---------------------------->
                <?php include 'Basic_Notes/section_basic_notes.php';  ?>

                <!---------------------	section 	Basic Notes  end---------------------------->
                <!-- -------------------	section 	Procedure ---------------------------->
                <?php include 'Procedure/section_procedure.php';  ?>

                <!---------------------	section 	Procedure  end---------------------------->
                <!-- -------------------	section 	Idications ---------------------------->
                <?php include 'Indications/section_Indications.php';  ?>

                <!---------------------	section 	Medicines Used  end---------------------------->
                <!-- -------------------	section 	Idications ---------------------------->
                <?php include 'Medicines_Used/section_medicines_used.php';  ?>

                <!---------------------	section 	Medicines Used  end---------------------------->
                <!-- -------------------	section 	Contra Indication ---------------------------->
                <?php include 'Contra_Indications/section_contra_indication.php';  ?>

                <!---------------------	section 	Contra Indication  end---------------------------->
                <!-- -------------------	section 	Pregnency Category ---------------------------->
                <?php include 'Pregnency_Category/section_pregnancy.php';  ?>

                <!---------------------	section 	Pregnency Category  end---------------------------->
                <!-- -------------------	section 	Breastfeeding Category ---------------------------->
                <?php include 'Breastfeeding/section_Breastfeeding.php';  ?>

                <!---------------------	section 	Complications   end---------------------------->
                <!-- -------------------	section 	Breastfeeding Category ---------------------------->
                <?php include 'Complications/section_complications.php';  ?>

                <!---------------------	section 	Complications    end---------------------------->

                <!-- -------------------	section 	Breastfeeding Category ---------------------------->
                <?php include 'Legal_status/section_legal_status.php';  ?>

                <!---------------------	section 	Complications    end---------------------------->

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

        data: "id=" + <?php echo $modality_id; ?>+ "&type=" + 'Modal',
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