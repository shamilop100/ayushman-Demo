{#- Converted from admin/Admin/index.php by tools/port/php2jinja.py. Do not edit: convert again. #}
{% include resolve('header.php', 'Admin') %}
<head>
	<link href="../css/index.css" rel="stylesheet" />

</head>

<body background="../assets/img/back.jpg">
	<nav class="navbar navbar-transparent navbar-fixed-top navbar-color-on-scroll">
		<div class="container">
			<a href="index.php"  >
			<div class="navbar-header example2" >
			
					<h3><img src="../assets/img/1.png" width="45px" alt="Ayushman Logo" >
						<font color="#ffffff">AYUSHMAN</font>
					</h3>
			
			</div>
				</a>
			<div style="float:right; margin-top:1% ; border: 1px solid black;
  padding: 20px;
  border-radius: 5px;">
				<div class="dropdown">
					<i class="fa fa-user-circle" style="font-size:30px"></i>

					<font color="white" face="verdana" size="3"> {{ session_get('login_id') }} </font>
					<div class="dropdown-content">

						<ul>
						{% do php.assign('check_arr', []) %}{% do array_push(php.check_arr, 2) %}{% do php.assign('permitted_roles_of_user', array_intersect(php.check_arr, session_get('USER_ROLES'))) %}{% if truthy(not_same(count(php.permitted_roles_of_user), 0)) %}<ul>
							<a href="../user/index.php">
									<font color="white"><i class="material-icons"> </i>User</font>
								</a>
								</ul>
{% endif %}								
								<ul>  <hr></ul>

							<ul><a href="./logout.php?id">
									<font color="white"><i class="material-icons"> </i>Logout</font>
								</a></ul>

						</ul>



					</div>

				</div>
			</div>
	

		</div>
	</nav>

	<div class="wrapper">
		<div class="main-panel" style=" width: calc(100% - 100px); padding-right:100px;">
			<div class="content">
				<div class="container-fluid">
					<div class="row">
						<div class="col-lg-4 col-md-6 col-sm-6">
							<a href="Diseases">
								<div class="card card-stats">
									<div class="card-header" data-background-color="green">
										<i class="material-icons">add_circle_outline</i>
									</div>
									<div class="card-content">
										<p class="category"> &nbsp;</p>
										<h3 class="title"><b>
												<font color="green">DISEASES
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
							<a href="Drugs">
								<div class="card card-stats">
									<div class="card-header" data-background-color="green">
										<i class="material-icons">local_pharmacy</i>
									</div>
									<div class="card-content">
										<p class="category"> &nbsp;</p>
										<h3 class="title"><b>
												<font color="green">DRUGS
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
							<a href="Modalities">
								<div class="card card-stats">
									<div class="card-header" data-background-color="green">
										<i class="material-icons">airline_seat_flat_angled</i>
									</div>
									<div class="card-content">
										<p class="category"> &nbsp;</p>
										<h3 class="title"><b>
												<font color="green">MODALITY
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

					<div class="row">
						<div class="col-lg-4 col-md-6 col-sm-6">
							<a href="Formula">
								<div class="card card-stats">
									<div class="card-header" data-background-color="green">
										<i class="material-icons">videogame_asset</i>
									</div>
									<div class="card-content">
										<p class="category"> &nbsp;</p>
										<h3 class="title"><b>
												<font color="green">FORMULA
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
							<a href="Supplements">
								<div class="card card-stats">
									<div class="card-header" data-background-color="green">
										<i class="material-icons">loyalty</i>
									</div>
									<div class="card-content">
										<p class="category"> &nbsp;</p>
										<h3 class="title"><b>
												<font color="green">SUPPLEMENTS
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


						<div class="row">
							<div class="col-lg-4 col-md-6 col-sm-6">
								<a href="Settings/settings.php">
									<div class="card card-stats">
										<div class="card-header" data-background-color="green">
											<i class="material-icons">settings</i>
										</div>
										<div class="card-content">
											<p class="category"> &nbsp;</p>
											<h3 class="title"><b>
													<font color="green">SETTINGS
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
						<div class="row">
							<div class="col-lg-4 col-md-6 col-sm-6">
								<a href="Dictionary/ ">
									<div class="card card-stats">
										<div class="card-header" data-background-color="green">
											<i class="material-icons">settings</i>
										</div>
										<div class="card-content">
											<p class="category"> &nbsp;</p>
											<h3 class="title"><b>
													<font color="green">DICTIONARY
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
	</div>

</body>
{% include resolve('../footer.php', 'Admin') %}