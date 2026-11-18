<?php 

include '../header.php'; ?>

<head>
	<link href="css/index.css" rel="stylesheet" />

</head>

<body background="../../assets/img/back.jpg">
	<nav class="navbar navbar-transparent navbar-fixed-top navbar-color-on-scroll">
		<div class="container">
			  <a href="../index.php">
			<div class="navbar-header example2" >
			
					<h3><img src="../../assets/img/1.png" width="45px" alt="Ayushman Logo">
						<font color="#ffffff">AYUSHMAN</font>
					</h3>
			
			</div>
				</a>
	 
			<div class="collapse navbar-collapse"></div>

		</div>
	</nav>

	<div class="wrapper">
		<div class="main-panel" style=" width: calc(100% - 100px); padding-right:100px;">
			<div class="content">
				<div class="container-fluid">
					<div class="row">
						<div class="col-lg-4 col-md-6 col-sm-6">
							<a href="user_detailes.php">
								<div class="card card-stats">
									<div class="card-header" data-background-color="green">
										<i class="material-icons">add_circle_outline</i>
									</div>
									<div class="card-content">
										<p class="category"> &nbsp;</p>
										<h3 class="title"><b>
												<font color="green">USERS
													<!--<small>GB</small>-->
												</font>
											</b></h3>
									</div>
									<div class="card-footer">
										<div class="stats">
											<p><i class="material-icons text-success">playlist_add</i>View All...</p>
										</div>
									</div>
								</div>
							</a>
						</div>
						<div class="col-lg-4 col-md-6 col-sm-6">
							<a href="efficency_view.php">
								<div class="card card-stats">
									<div class="card-header" data-background-color="green">
										<i class="material-icons">add_circle_outline</i>
									</div>
									<div class="card-content">
										<p class="category"> &nbsp;</p>
										<h3 class="title"><b>
												<font color="green">EFFICENCY SET
													<!--<small>GB</small>-->
												</font>
											</b></h3>
									</div>
									<div class="card-footer">
										<div class="stats">
											<p><i class="material-icons text-success">playlist_add</i>View All...</p>
										</div>
									</div>
								</div>
							</a>
						</div>
						<div class="col-lg-4 col-md-6 col-sm-6">
							<a href="databse_generate.php">
								<div class="card card-stats">
									<div class="card-header" data-background-color="green">
										<i class="material-icons">add_circle_outline</i>
									</div>
									<div class="card-content">
										<p class="category"> &nbsp;</p>
										<h3 class="title"><b>
												<font color="green">DATA BASE
													<!--<small>GB</small>-->
												</font>
											</b></h3>
									</div>
									<div class="card-footer">
										<div class="stats">
											<p><i class="material-icons text-success">playlist_add</i>View All...</p>
										</div>
									</div>
								</div>
							</a>
						</div>
						<div class="col-lg-4 col-md-6 col-sm-6">
							<a href="image_backup.php?upload=false">
								<div class="card card-stats">
									<div class="card-header" data-background-color="green">
										<i class="material-icons">add_circle_outline</i>
									</div>
									<div class="card-content">
										<p class="category"> &nbsp;</p>
										<h3 class="title"><b>
												<font color="green">IMAGE BACKUP
													<!--<small>GB</small>-->
												</font>
											</b></h3>
									</div>
									<div class="card-footer">
										<div class="stats">
											<p><i class="material-icons text-success">playlist_add</i>View All...</p>
										</div>
									</div>
								</div>
							</a>
						</div>
					</div>

				 
				</div>
			</div>
		</div>
	</div>

</body>
<?php include '../../footer.php'; ?>