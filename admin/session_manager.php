<?php
session_start();
include('constant-values.php');
define('ADMIN_ROLE_ID',1);
define('SUBSCRIBER_ROLE_ID',2);
define('STAFF_ROLE_ID',3);
function create_session()
{
	
	if(!defined('HOST')){
	include("dbConnect.php");
	}
	else{
	$con = mysqli_connect(HOST,USER,PASS,DB);
	if(!$con)
	{
		die("Database Connection Error!");
	}
}
//	0. create new session id
	session_regenerate_id();
//	1. get the ip of the client and store it in session 
	$_SESSION['CLIENT_IP'] = get_client_ip();	
//	2.get the user agent from the client and store it in session
	$_SESSION['USER_AGENT'] = $_SERVER['HTTP_USER_AGENT'];
	
	
//	get the credintional_id from session
	$user_id=$_SESSION['uer_id'];
	
	
	
//	query for the get roles of user logged and stored in an array $user_roles
	
			$user_roles=array();
		  $query_select_user_role = $con->prepare("SELECT role_id FROM login_user_role where user_credential_id=? and status='Active'");
			$query_select_user_role->bind_param("i", $user_id);
			$query_select_user_role->execute();
			$result_user_role = $query_select_user_role->get_result();
	
				while($row = $result_user_role->fetch_assoc()) {
					 
					$user_roles[]=$row['role_id'];
					  
				}
	
//	3.set the user roles/privilages
	
	$_SESSION['USER_ROLES']=$user_roles;
//	$_SESSION['USER_ROLES'];
	


}

//@ array permitted_roles: the roles that are permitted in the page calling this function
function session_validation($permitted_roles)	
{
	
//		header('Location: login.php?'.$permitted_roles);
//	return;
//	check if the current any user role in $_SESSION['USER_ROLES'] is in $permitted_roles 
//	ref: https://www.php.net/manual/en/function.array-intersect.php
	if(!isset($_SESSION['USER_ROLES']))
		{
			header('Location: login.php');		
			return;
		}
	
	$permitted_roles_of_user = array_intersect($_SESSION['USER_ROLES'], $permitted_roles);
	if(count($permitted_roles_of_user)==0)
	{
//		redirect to login page
			session_destroy();
			header('Location: login.php');	
		
			return;
		
	}
//	0. if session is set continue with other checking. else redirect to login page

	if ( !isset($_SESSION['CLIENT_IP'])){
//			redirect to login page
			session_destroy();
			header('Location: login.php');	
			return;
			
		}
	else
		{
					//	1. get the ip of the client and check it with the ip stored in the session
			$true_ip =  get_client_ip() == $_SESSION['CLIENT_IP'];
		//	2.get the user agent from the client and check it with the ip stored in the session
			$true_user_agent = $_SESSION['USER_AGENT'] == $_SERVER['HTTP_USER_AGENT'];
		//	3. if (1) and (2) passes then continue with the session else destroy the session and redirect to login page
			if(!($true_ip && $true_user_agent))
			{
				session_destroy();
		//		redirect to login page
		header('Location: login.php');	
				return;
			}
		}

 

		}
//ref:https://stackoverflow.com/questions/15699101/get-the-client-ip-address-using-php
function get_client_ip() {
    $ipaddress = '';
    if (isset($_SERVER['HTTP_CLIENT_IP']))
        $ipaddress = $_SERVER['HTTP_CLIENT_IP'];
    else if(isset($_SERVER['HTTP_X_FORWARDED_FOR']))
        $ipaddress = $_SERVER['HTTP_X_FORWARDED_FOR'];
    else if(isset($_SERVER['HTTP_X_FORWARDED']))
        $ipaddress = $_SERVER['HTTP_X_FORWARDED'];
    else if(isset($_SERVER['HTTP_FORWARDED_FOR']))
        $ipaddress = $_SERVER['HTTP_FORWARDED_FOR'];
    else if(isset($_SERVER['HTTP_FORWARDED']))
        $ipaddress = $_SERVER['HTTP_FORWARDED'];
    else if(isset($_SERVER['REMOTE_ADDR']))
        $ipaddress = $_SERVER['REMOTE_ADDR'];
    else
        $ipaddress = 'UNKNOWN';
    return $ipaddress;
}

?>