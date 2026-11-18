
<?php

// common name
$qry0 = mysqli_query($con, "SELECT name,id FROM disease___names WHERE type='0' and dis_id ='$Diseases_id'");
  $row_count_0 = mysqli_num_rows($qry0); 

  $qry1 = mysqli_query($con, "SELECT name,id FROM disease___names WHERE type='1' and dis_id ='$Diseases_id'");
    $row_count_1 = mysqli_num_rows($qry1); 

    $qry2 = mysqli_query($con, "SELECT name,id FROM disease___names WHERE type='2' and dis_id ='$Diseases_id'");
    $row_count_2= mysqli_num_rows($qry2); 

    $qry3 = mysqli_query($con, "SELECT name,id FROM disease___names WHERE type='3' and dis_id ='$Diseases_id'");
    $row_count_3= mysqli_num_rows($qry3); 

    $qry4 = mysqli_query($con, "SELECT category,id FROM disease___category WHERE  dis_id ='$Diseases_id'");
    $row_count4= mysqli_num_rows($qry4); 

    $qry_parts = mysqli_query($con, "SELECT part_effected,area,id FROM disease___parts_effected WHERE  dis_id ='$Diseases_id'");
    $row_count_parts= mysqli_num_rows($qry_parts); 
$src=  $ROOT_URI_IMG_DISEASE  .'/'.   $row_single_dis['photo'];  
 
?>

<div class="row" id="general">
    <div class="col-md-12">
        <div class="card">
            <div class="card-header" data-background-color="green">

                <h2 class="title"><b><?php echo $row_single_dis['name']; ?></b></h2>

            </div>


            <div class="card-content col-md-4">
                <div class="row" style="padding-left:15px; padding-right:15px">
                    <div class="col-md-12">

                        <img src="<?php echo $src; ?>" width=100%  onclick="view_image('<?php echo $src; ?>','<?php echo $row_single_dis['photo_tag']; ?>');"/>



                    </div>

                </div>
                <br>


                
                <hr>
            </div>










            <div class="card-content col-md-8">
                <table class="table" width="100%" cellspacing="0">
                    <tbody>

                        <!--						row for Modern Names-->
                        <?php  if($row_count_0!=0){  ?>
                        <tr>
                            <td><b>
                                    <font color="green">Modern Names</font>
                                </b></td>
                            <td>:</td>
                            <td align="left"><?php
 
while ($row0 = mysqli_fetch_array($qry0)) {
    if ($row0['name'] != "") {
        echo $row0['name'];
        ?>
                                &nbsp;&nbsp;&nbsp;
                               <br />
                                <?php

    }
}
?>

                            </td>
                          
                        </tr>
<?php } if($row_count_1!=0){  ?>	
                        <!--						row for Ayurvedic Names-->
                        <tr>
                            <td><b>
                                    <font color="green">Ayurvedic Names</font>
                                </b></td>
                            <td>:</td>
                            <td align="left"><?php
while ($row1 = mysqli_fetch_array($qry1)) {
    if ($row1['name'] != "") {
        echo $row1['name'];
        ?>
                                &nbsp;&nbsp;&nbsp;
                               <br />
                                <?php

    }
}
?>

                            </td>
                         
                        </tr>
<?php } if($row_count_2!=0){  ?>	
                        <!--						row for Sanskrit  Names-->
                        <tr>
                            <td><b>
                                    <font color="green">Unani Names</font>
                                </b></td>
                            <td>:</td>
                            <td align="left"><?php
while ($row1 = mysqli_fetch_array($qry2)) {
    if ($row1['name'] != "") {
        echo $row1['name'];
        ?>
                                &nbsp;&nbsp;&nbsp;
                              <br />
                                <?php

    }
}
?>

                            </td>
                          
                        </tr>
                        <?php } if($row_count_3!=0){  ?>	
                        <!--						row for Siddha    Names-->
                        <tr>
                            <td><b>
                                    <font color="green">Siddha Names</font>
                                </b></td>
                            <td>:</td>
                            <td align="left"><?php
while ($row1 = mysqli_fetch_array($qry3)) {
    if ($row1['name'] != "") {
        echo $row1['name'];
        ?>
                                &nbsp;&nbsp;&nbsp;
                               <br />
                                <?php

    }
}
?>

                            </td>
                           
                        </tr>
                        <?php } if($row_count4!=0){  ?>	
                        <!--						row for Category-->
                        <tr>
                            <td><b>
                                    <font color="green">Category</font>
                                </b></td>
                            <td>:</td>
                            <td align="left"><?php
while ($row1 = mysqli_fetch_array($qry4)) {
    if ($row1['category'] != "") {
        echo $row1['category'];
        ?>
                                &nbsp;&nbsp;&nbsp;
                               <br />
                                <?php

    }
}
?>

                            </td>
                           
                        </tr>
                        <?php } if($row_count_parts!=0){  ?>	
                        <!--						row for Body Parts Effected-->
                        <tr>
                            <td><b>
                                    <font color="green">Body Parts Effected</font>
                                </b></td>
                            <td>:</td>
                            <td align="left"><?php
while ($row1 = mysqli_fetch_array($qry_parts)) {
    if ($row1['part_effected'] != "") {
		echo "<b>".$row1['part_effected']."</b>";
		if ($row1['area'] != "")echo "- ".$row1['area'];

        ?>
                                &nbsp;&nbsp;&nbsp;
                              <br />
                                <?php

    }
}
?>

                            </td>
                            
                        </tr>
                        <?php }    ?>	
                        <!--						row for Tamil     Names-->

                    </tbody>
                </table>
                <hr>
                <b>
                    <font  >Diseases Code</font>
                </b>
              
                <table width="100%" cellspacing="0" border="1">

                    <tr style="background-color: #aaffbd;">

                        <td align="center"><b>Code Category</b></td>
                        <td align="center"><b>Diseases Name</b></td>
                        <td align="center"><b> Code No</b></td>
                       
                    </tr>
                    <?php $qry_icd = mysqli_query($con, "SELECT id,icd_code,diseases,code_no FROM disease___icd_code WHERE  dis_id ='$Diseases_id'");
while ($row1 = mysqli_fetch_array($qry_icd)) { ?>
                    <tr>
                        <td align="center"> <?php echo $row1['icd_code']; ?></td>
                        <td align="center"> <?php echo $row1['diseases']; ?></td>
                        <td align="center"> <?php echo $row1['code_no']; ?></td>
                     

                    </tr>
                    <?php } ?>
                </table>
            </div>




        </div>




        <div>

        </div>
    </div>



</div>

