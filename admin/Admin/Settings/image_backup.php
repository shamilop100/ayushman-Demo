<?php 

include '../header.php'; ?>

<head>
    <link href="css/index.css" rel="stylesheet" />
    <meta name="viewport" content="width=device-width, initial-scale=1">
  <link rel="stylesheet" href="https://maxcdn.bootstrapcdn.com/bootstrap/3.4.1/css/bootstrap.min.css">
  <script src="https://ajax.googleapis.com/ajax/libs/jquery/3.5.1/jquery.min.js"></script>
 
</head>


<!-- Modal upload Drugs -->
<div class="modal fade modal-drug" id="upload_drugs">
    <div class="modal-dialog modal-md">
        <div class="modal-content">

            <div class="container-fluid">
                <div class="row">
                    <div class="col-md-12">
                        <div class="card">
                            <div class="card-header" data-background-color="green">
                                <button type="button" class="close" data-dismiss="modal"
                                    aria-hidden="true">&times;</button>
                                <h4 class="title"> <b> Upload   Image File</b></h4>
                            </div>
                            <div class="card-content">
                                <form method="post" enctype="multipart/form-data" action="backend_upload.php">

                                    <div class="m-5">
                                        <input type="file" class="form-control" name="drug_photo">

                                    </div>

                                  

                                    <button type="submit" name="upload" class="btn btn-success pull-right"><i
                                            class="material-icons ">add</i>
                                        Update</button>

                                </form>
                            </div>

                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

 
 
 

<body background="../../assets/img/back.jpg">
    <nav class="navbar navbar-transparent navbar-fixed-top navbar-color-on-scroll">
        <div class="container">
         	 <a href="settings.php">
			<div class="navbar-header example2" >
			
					<h3><img src="../../assets/img/1.png" width="45px" alt="Ayushman Logo">
						<font color="#ffffff">AYUSHMAN</font>
					</h3>
			
			</div>
				</a>

            <div class="collapse navbar-collapse text-right">
            <p class="" style="color:white"> <b>Note </b>: Dowload one file at a time</p>
            </div>

        </div>
    </nav>

    <div class="wrapper">
        <div class="main-panel" style=" width: calc(100% - 100px); padding-right:100px;">
            <div class="content">
                <div class="container-fluid">

                <?php if($_REQUEST['upload']=='true'){?>
                    <div class="alert alert-success alert-dismissible fade in">
                        <a href="#" class="close" data-dismiss="alert" aria-label="close">&times;</a>
                        Backup Image Updated  <strong>Successfully!</strong> 
                    </div>
                <?php } else if($_REQUEST['upload']=='unknown'){?>
                    <div class="alert alert-danger alert-dismissible fade in">
                        <a href="#" class="close" data-dismiss="alert" aria-label="close">&times;</a>
                       Unknown Backup File  <strong>Alert!</strong> 
                    </div>
                <?php } ?>
                    <div class="row">
                        <div class="col-lg-4 col-md-6 col-sm-6">

                            <div class="card card-stats">
                                <a href="image_backup_function.php?name=image">
                                    <div class="card-header" data-background-color="green">
                                        <i class="material-icons">cloud_download</i> <br>
                                        Dowload Backup
                                    </div>
                                </a>
                                <a href="" data-toggle="modal" data-toggle="modal" data-target="#upload_drugs">
                                    <div class="card-header" data-background-color="green">
                                        <i class="material-icons">cloud_upload</i> <br>
                                        Upload
                                    </div>
                                </a>
                                <div class="card-content">
                                    <p class="category"> &nbsp;</p>

                                </div> <br> <br> <br>
                                <div class="card-footer">
                                    <div class="stats">
                                        <h3 class="title"><b>
                                                <!-- <font color="green">DRUGS
                                                    <!--<small>GB</small>-->
                                                <!-- </font> -->  
                                            </b></h3>
                                    </div>
                                </div>
                            </div>

                        </div>
                      
                    </div>


                </div>
            </div>
        </div>
    </div>

</body>
<?php include '../../footer.php'; ?>