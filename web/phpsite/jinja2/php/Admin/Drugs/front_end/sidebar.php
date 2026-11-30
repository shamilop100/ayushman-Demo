{#- Converted from admin/Admin/Drugs/front_end/sidebar.php by tools/port/php2jinja.py. Do not edit: convert again. #}
 <!DOCTYPE html>
<html>
<head>
<meta name="viewport" content="width=device-width, initial-scale=1">
	
		 {% include resolve('header.php', 'Admin/Drugs/front_end') %}<style>
body {
  font-family: "Lato", sans-serif;
}

.sidenav {
  height: 100%;
  width: 0;
  position: fixed;
  z-index: 1;
  top: 0;
  left: 0;
  background-color: #111;
  overflow-x: hidden;
  transition: 0.5s;
  padding-top: 60px;
}

.sidenav a {
  padding: 8px 8px 8px 32px;
  text-decoration: none;
  font-size: 25px;
  color: #818181;
  display: block;
  transition: 0.3s;
}

.sidenav a:hover {
  color: #f1f1f1;
}

.sidenav .closebtn {
  position: absolute;
  top: 0;
  right: 25px;
  font-size: 36px;
  margin-left: 50px;
}

#main {
  transition: margin-left .5s;
  padding: 16px;
}

@media screen and (max-height: 450px) {
  .sidenav {padding-top: 15px;}
  .sidenav a {font-size: 18px;}
}
	
	#second{
		background-color: #111;
	}
</style>
</head>
<body>

<div id="mySidenav" class="sidenav">
  <a href="javascript:void(0)" class="closebtn" onclick="closeNav()">&times;</a>
  <a href="#">About</a>
  <a href="#">Services</a>
  <a href="#">Clients</a>
  <a href="#">Contact</a>
</div>

<div id="main">

  <span style="font-size:30px;cursor:pointer" onclick="openNav()">&#9776; open</span>
	<nav class="main-menu navbar-fixed-left navbar-absolute" style="width:60px" id="second">
	
        <ul>
			<li><a href="index.php"><i class="fa fa-home"></i> </a></li>
			<li></li>
			<li>
			 
			<a ><i class="fa fa"></i> </a> </li>
			
			
			<li>
				 
				<a href="#general"><i class="fa fa-folder-open"></i> </a> 
			</li>
			<li>
				 
				<a href="#parts"><i class="fa fa-puzzle-piece"></i> </a> 
			</li>
			<li>
			 
				<a href="#natural"><i class="fa fa-ellipsis-h"></i> </a></li> 
            <li>
				 
				<a href="#medical"><i class="fa fa-tasks"></i> </a> 
			</li>
            <li>
				 
				<a href="#exp"><i class="fa fa-plus-square"></i> </a> 
			</li>
            <li>
				 
				<a href="#clinical"><i class="fa fa-plus-square-o"></i> </a> 
			</li>
            <li>
				 
				<a href="#basic"><i class="fa fa-check-square"></i> </a>
			</li>
            <li>
				 
				<a href="#kinetics"><i class="fa fa-share-alt-square"></i> </a> 
			</li>
            <li>
				 
				<a href="#dynamics"><i class="fa fa-share-alt"></i> </a> 
			</li>
            <li>
				 
				<a href="#vigilance"><i class="fa fa-search-plus"></i> </a> 
			</li>
            <li>
				 
				<a href="#dosage"><i class="fa fa-braille"></i> </a> 
			</li>
            <li>
				 
				<a href="#food"><i class="fa fa-lemon-o"></i> </a> 
			</li>
            <li>
			 
				<a href="#important"><i class="fa fa-object-group"></i> </a> 
			</li>
            <li>
				 
				<a href="#heavy"><i class="fa fa-tag"></i> </a> 
			</li>
			<li>
			 
				<a href="#schedule"><i class="fa fa-calendar-check-o"></i> </a> 
			</li>
		</ul>
	</nav> 
	</div>

<script>
function openNav() {
  document.getElementById("mySidenav").style.width = "250px";
  document.getElementById("main").style.marginLeft = "250px";
	document.getElementById("second").style.display="none";
}

function closeNav() {
  document.getElementById("mySidenav").style.width = "0";
  document.getElementById("main").style.marginLeft= "0";
	document.getElementById("second").style.display="block";
}
</script>
   
</body>
</html> 
