<!doctype html>
<html lang="en">

<head>
	
	<script src="../js/jquery-latest.js" type="text/javascript"></script>
	<script src="../js/sha256.jquery.debug.js" type="text/javascript"></script>
	<meta charset="utf-8" />
    <link rel="apple-touch-icon" sizes="76x76" href="../assets/img/apple-icon.png" />
    <link rel="icon" type="image/png" href="../assets/img/favicon.png" />
    <meta http-equiv="X-UA-Compatible" content="IE=edge,chrome=1" />
    <title>Ayushman</title>
    <meta content='width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=0' name='viewport' />
    <meta name="viewport" content="width=device-width" />
    <!-- Bootstrap core CSS     -->
    <link href="../assets/css/bootstrap.min.css" rel="stylesheet" />
    <!--  Material Dashboard CSS    -->
    <link href="../assets/css/material-dashboard.css?v=1.2.0" rel="stylesheet" />
    <!--  CSS for Demo Purpose, don't include it in your project     -->
    <link href="../assets/css/demo.css" rel="stylesheet" />
    <!--     Fonts and icons     -->
    <link href='../assets/css/font-awesome.min.css' rel="stylesheet" type='text/css'>
	<link href='../assets/css/hidebar.css' rel="stylesheet" type='text/css'>
	<link href='../assets/css/hide.css' rel="stylesheet" type='text/css'>
	<link href='../assets/css/font-awesome2.css' rel="stylesheet" type='text/css'>
    <link href='../assets/css/font-awesome.css' rel="stylesheet" type='text/css'>
    <link href='../assets/css/material-icons.css' rel='stylesheet' type='text/css'>
<!--	<script src='../assets/js/jquery.js' ></script> -->
	
		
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
	</style>
</head>

<body background="../assets/img/back.jpg">
	<div class="content">
		<div class="container-fluid">
			<br><br><br>
			<div class="row">
				<div class="col-md-4"></div>
				<div class="col-md-4">
					<div class="card">
						<div class="card-header" data-background-color="green">
							<h4 class="title">Log In</h4>
							<p class="category">AYUSHMAN Admin Panel</p>
						</div>
						<div class="card-content">
							<form method="POST" action="backend_login.php">
								<div class="row">
								   <div class="col-md-12">
									   <input type="hidden" id="random_number" name="random_number" value="<?php echo(rand(10,100)); ?>">
									   	<input type="hidden" id="final_password" name="final_password">
										<div class="form-group label-floating">
											<label class="control-label">Username</label>
											<input type="text" class="form-control" name="ayush_username" id="ayush_username">
										</div>
									</div>
								</div>
								<div class="row">
									<div class="col-md-12">
										<div class="form-group label-floating">
											<label class="control-label">Password</label>
											<input type="password" class="form-control" id="password">
										</div>
									</div>
								</div>
								<br>
								<div class="row">
									<div class="col-md-12">
										<button type="submit" class="btn btn-success pull-right" name="btnLogin" id="btnLogin">Log In</button>
										<div class="clearfix"></div>
									</div>
								</div>
							</form>
						 
						</div>
					</div>
				</div>
			</div>
		</div>
	</div>
	
	<script>
		//script for hashing password

		$("#btnLogin").click(function() {
 
			//get passwor from text feild

			var user_password = $('#password').val();

			// hashing to pasword and store to variable hash_password
			var hash_password = $.sha256(user_password);
 
			 
			//get random number in text feild
			var random_number = $("#random_number").val();

			//appent hashed password and random number
			var appented_password = hash_password + random_number;
			 


			//hash again appented password
			var password = $.sha256(appented_password);
			console.log(password);


			//assign final hashed password in to a hidden text box 
			document.getElementById("final_password").value = password;



		});

	</script>
	
</body>
<?php include '../footer.php'; ?>	
	
</html>