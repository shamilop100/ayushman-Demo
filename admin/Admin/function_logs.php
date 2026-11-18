

<!-- this file for add logs ,,when action did -->


<?php


function logs($module,$section,$action,$table_effected,$id_of_table){

    if(!defined('HOST')){
        include("dbConnect.php");
        }else{
            $con = mysqli_connect(HOST,USER,PASS,DB);
            if(!$con)
            {
                die("Database Connection Error!");
            }
        }
     
    
    
    $logged_id=$_SESSION['uer_id'];
    
    $selct_detailes=mysqli_fetch_array(mysqli_query($con,"SELECT user_id,login_id from login_user_credential where id=$logged_id"));
    
    $user_id=$selct_detailes['user_id'];
    $user_name=$selct_detailes['login_id'];

    $stmt_insert_log = $con->prepare("INSERT INTO logs (user_id,user_name,logged_id,module,section,action,table_effected,id_of_table) VALUES (?, ?,?, ?, ?, ? ,?, ?)");
    $stmt_insert_log->bind_param("isissssi", $user_id, $user_name,$logged_id,$module,$section,$action,$table_effected,$id_of_table);
    $stmt_insert_log->execute();
}