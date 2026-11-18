<?php
	require_once __DIR__ . '/../env.php';
	$con = mysqli_connect(HOST,USER,PASS,DB);
	if(!$con)
	{
		die("Database Connection Error!");
	}
?>