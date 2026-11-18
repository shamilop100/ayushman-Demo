<?php require_once __DIR__ . '/demo_guard.php'; // DEMO: banner + noindex (also loaded via auto_prepend_file) ?>
<!doctype html>
<html lang="en">

<head>
<?php 
include("dbConnect.php");
include('constant-values.php');
include("session_manager.php");




	session_validation(array(SUBSCRIBER_ROLE_ID,ADMIN_ROLE_ID));
?>

	<meta charset="utf-8" />
    <link rel="apple-touch-icon" sizes="76x76" href="<?php echo $ROOT_URI?>/assets/img/apple-icon.png" />
    <link rel="icon" type="image/png" href="<?php echo $ROOT_URI?>/assets/img/favicon.png" />
    <meta http-equiv="X-UA-Compatible" content="IE=edge,chrome=1" />
    <title>Ayushman</title>
    <meta content='width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=0' name='viewport' />
    <meta name="viewport" content="width=device-width" />
    <!-- Bootstrap core CSS     -->
    <link href="<?php echo $ROOT_URI?>/css/index.css" rel="stylesheet" />

	<link href="<?php echo $ROOT_URI?>/assets/css/bootstrap.min.css" rel="stylesheet" />
    <!--  Material Dashboard CSS    -->
    <link href="<?php echo $ROOT_URI?>/assets/css/material-dashboard.css?v=1.2.0" rel="stylesheet" />
    <!--  CSS for Demo Purpose, don't include it in your project     -->
    <link href="<?php echo $ROOT_URI?>/assets/css/demo.css" rel="stylesheet" />
    <!--     Fonts and icons     -->
    <link href='<?php echo $ROOT_URI?>/assets/css/font-awesome.min.css' rel="stylesheet" type='text/css'>
	<link href='<?php echo $ROOT_URI?>/assets/css/hidebar.css' rel="stylesheet" type='text/css'>
	<link href='<?php echo $ROOT_URI?>/assets/css/hide.css' rel="stylesheet" type='text/css'>
	
    <link href='<?php echo $ROOT_URI?>/assets/css/font-awesome.css' rel="stylesheet" type='text/css'>
    <link href='<?php echo $ROOT_URI?>/assets/css/material-icons.css' rel='stylesheet' type='text/css'>
	<!-- <script src='<?php echo $ROOT_URI?>/assets/js/jquery.js' ></script>  -->

	<style>
		h6 {
		   width: 100%; 
		   text-align: center; 
		   border-bottom: 1px solid #43a047; 
		   line-height: 0.1em;
		   margin: 15px 0 15px; 
		} 

		h6 span { 
			background:#fff; 
			padding:0 3px; 
		}
			.example2 {
  border: 1px solid;
  padding: 4px;
  box-shadow: 3px 5px #888888;
  border-radius: 30px;
}
	</style>

	<script>
	$(window).focus(function() {
		alert('Done');
    // if (!interval_id)
    //     interval_id = setInterval(hard_work, 1000);
});
	</script>
</head>