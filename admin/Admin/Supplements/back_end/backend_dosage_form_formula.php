 
<?php
include "../../session_manager.php";
session_validation(array(ADMIN_ROLE_ID));

$suppliments_id=$_SESSION['suppliments_id'];
include("php_functions_suppliments.php");
include("../../../dbConnect.php");
 
include("../../function_logs.php");

?>






<!-- this section for adding dosage  -->





<?php
 
if(isset($_POST['btn_Add_dosage_form'])){


    // 1. insert into suppliments___dosage_forms_single


    $stmt_insert____dosage_form = $con->prepare("INSERT INTO suppliments___dosage_forms_ ( formula_name,suppl_id) VALUES (?,?)");
    $stmt_insert____dosage_form->bind_param("si",$formulation_name,$suppliments_id);


   echo  $formulation_name=$_POST['formulation_name'];
 

    
    
 
    
    $stmt_insert____dosage_form->execute();

    // 2. get last inserted id
	echo $food_form_insert_id = $stmt_insert____dosage_form->insert_id;
	 
   // insert into logs
   if($stmt_insert____dosage_form){
    echo logs("SUPPLIMENTS","DOSAGE FORM FORMULATIONS","ADD","suppliments___dosage_forms_",$food_form_insert_id);
    
    }
 

header('Location: ../front_end/add_suppliments.php?id='.$suppliments_id.'#dosage_formula');
return;

    
}

?>




 


<!-- /section for delete detailes of dosage form -->

<?php
if(isset($_GET['del_id'])){
	
	 
	//  delete from suppliments___dosage_forms_single
	$stmt_delte_suppliments___dosage_forms_single= $con->prepare("DELETE FROM suppliments___dosage_forms_ WHERE id = ?");
$stmt_delte_suppliments___dosage_forms_single->bind_param("i", $_GET['del_id']);
$stmt_delte_suppliments___dosage_forms_single->execute();


// insert into logs
if($stmt_delte_suppliments___dosage_forms_single){
	echo logs("SUPPLIMENTS","DOSAGE FORM","DELETE","suppliments___dosage_forms_single",$_GET['del_id']);
	
	}

$stmt_delte_suppliments___dosage_forms_single->close();

 
	 
header('Location: ../front_end/add_suppliments.php?id='.$suppliments_id.'#dosage_formula');
				return;
	
}

?>