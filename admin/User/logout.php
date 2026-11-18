

<?php
if (isset($_GET['id'])) {
	include("../session_manager.php");
	
	
	session_destroy();
	
	 //		//		redirect to login page
			header('Location: login.php');
	return;
}


?>