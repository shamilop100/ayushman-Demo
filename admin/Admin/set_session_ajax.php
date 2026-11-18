

<?php


if(isset($_REQUEST['id'])){


    session_start();
 
    $_REQUEST['type'] ;

  if($_REQUEST['type']=='Suppliment'){
   $_SESSION['suppliments_id']=$_REQUEST['id'];
  }else if($_REQUEST['type']=='Disease'){
       $_SESSION['Diseases_id']=$_REQUEST['id'];
  }else if($_REQUEST['type']=='Drugs'){
       $_SESSION['drug_id']=$_REQUEST['id'];
  }else if($_REQUEST['type']=='Formulas'){
       $_SESSION['formula_id']=$_REQUEST['id'];
  }else if($_REQUEST['type']=='Modal'){
       $_SESSION['modality_id']=$_REQUEST['id'];
  }else{
       
  }


}


?>