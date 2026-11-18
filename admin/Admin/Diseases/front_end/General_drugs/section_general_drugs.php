<div class="row" id="general">
    <div class="col-md-12">
        <div class="card">
            <div class="card-header" data-background-color="green">

                <h2 class="title"><b><?php echo $row_single_dis['name']; ?></b></h2>

            </div>


            <div class="card-content col-md-4">
                <div class="row" style="padding-left:15px; padding-right:15px">
                    <div class="col-md-12">

                        <img src="<?php echo $row_single_dis['photo']; ?>" width=100% />



                    </div>

                </div>
                <br>


                <div align="right">
                    <a style="color:black; cursor: pointer;" data-toggle="modal"
                        data-target="#edit_moadl_common_detalies"><b>Edit<i class='fa fa-edit'
                                style=' font-size: 1em;'></i></b></a>

                </div>
                <hr>
            </div>


            <div class="card-content col-md-8">
                <table class="table" width="100%" cellspacing="0">
                    <tbody>

                        <!--						row for Modern Names-->
                        <tr>
                            <td><b>
                                    <font color="green">Modern Names</font>
                                </b></td>
                            <td>:</td>
                            <td align="right"><?php
$qry0 = mysqli_query($con, "SELECT name,id FROM disease___names WHERE type='0' and dis_id ='$Diseases_id'");
while ($row0 = mysqli_fetch_array($qry0)) {
    if ($row0['name'] != "") {
        echo $row0['name'];
        ?>
                                &nbsp;&nbsp;&nbsp;
                                <a onclick="return confirm('Are you sure?')"
                                    href="../back_end/backend_addGenereal_Diseases.php?del_id=<?php echo $row0['id']; ?>"
                                    style="text-align: left; "><i class='fa fa-trash' style='color:red'></i></a> <br />
                                <?php

    }
}
?>

                            </td>
                            <td><a data-toggle="modal" data-target="#modalAddModern_Names">
                                    <i class='fa fa-plus' style='color:green ; cursor: pointer;'></i>

                                </a></td>
                        </tr>
                        <!--						row for Ayurvedic Names-->
                        <tr>
                            <td><b>
                                    <font color="green">Ayurvedic Names</font>
                                </b></td>
                            <td>:</td>
                            <td align="right"><?php
$qry1 = mysqli_query($con, "SELECT name,id FROM disease___names WHERE type='1' and dis_id ='$Diseases_id'");
while ($row1 = mysqli_fetch_array($qry1)) {
    if ($row1['name'] != "") {
        echo $row1['name'];
        ?>
                                &nbsp;&nbsp;&nbsp;
                                <a onclick="return confirm('Are you sure?')"
                                    href="../back_end/backend_addGenereal_Diseases.php?del_id=<?php echo $row1['id']; ?>"
                                    style="text-align: left;"><i class='fa fa-trash' style='color:red'></i></a> <br />
                                <?php

    }
}
?>

                            </td>
                            <td><a data-toggle="modal" data-target="#modalAddAyurvedic_Names">
                                    <i class='fa fa-plus' style='color:green; cursor: pointer;'></i>

                                </a></td>
                        </tr>
                        <!--						row for Sanskrit  Names-->
                        <tr>
                            <td><b>
                                    <font color="green">Unani Names</font>
                                </b></td>
                            <td>:</td>
                            <td align="right"><?php
$qry1 = mysqli_query($con, "SELECT name,id FROM disease___names WHERE type='2' and dis_id ='$Diseases_id'");
while ($row1 = mysqli_fetch_array($qry1)) {
    if ($row1['name'] != "") {
        echo $row1['name'];
        ?>
                                &nbsp;&nbsp;&nbsp;
                                <a onclick="return confirm('Are you sure?')"
                                    href="../back_end/backend_addGenereal_Diseases.php?del_id=<?php echo $row1['id']; ?>"
                                    style="text-align: left;"><i class='fa fa-trash' style='color:red'></i></a> <br />
                                <?php

    }
}
?>

                            </td>
                            <td><a data-toggle="modal" data-target="#modalAddUnani_Names">
                                    <i class='fa fa-plus' style='color:green; cursor: pointer;'></i>

                                </a></td>
                        </tr>
                        <!--						row for Siddha    Names-->
                        <tr>
                            <td><b>
                                    <font color="green">Siddha Names</font>
                                </b></td>
                            <td>:</td>
                            <td align="right"><?php
$qry1 = mysqli_query($con, "SELECT name,id FROM disease___names WHERE type='3' and dis_id ='$Diseases_id'");
while ($row1 = mysqli_fetch_array($qry1)) {
    if ($row1['name'] != "") {
        echo $row1['name'];
        ?>
                                &nbsp;&nbsp;&nbsp;
                                <a onclick="return confirm('Are you sure?')"
                                    href="../back_end/backend_addGenereal_Diseases.php?del_id=<?php echo $row1['id']; ?>"
                                    style="text-align: left;"><i class='fa fa-trash' style='color:red'></i></a> <br />
                                <?php

    }
}
?>

                            </td>
                            <td><a data-toggle="modal" data-target="#modalAddSiddha_Names">
                                    <i class='fa fa-plus' style='color:green; cursor: pointer;'></i>

                                </a></td>
                        </tr>
                        <!--						row for Category-->
                        <tr>
                            <td><b>
                                    <font color="green">Category</font>
                                </b></td>
                            <td>:</td>
                            <td align="right"><?php
$qry1 = mysqli_query($con, "SELECT category,id FROM disease___category WHERE  dis_id ='$Diseases_id'");
while ($row1 = mysqli_fetch_array($qry1)) {
    if ($row1['category'] != "") {
        echo $row1['category'];
        ?>
                                &nbsp;&nbsp;&nbsp;
                                <a onclick="return confirm('Are you sure?')"
                                    href="../back_end/backend_addGenereal_Diseases.php?del_id_cat=<?php echo $row1['id']; ?>"
                                    style="text-align: left;"><i class='fa fa-trash' style='color:red'></i></a> <br />
                                <?php

    }
}
?>

                            </td>
                            <td><a data-toggle="modal" data-target="#modal_forAdd_Category">
                                    <i class='fa fa-plus' style='color:green; cursor: pointer;'></i>

                                </a></td>
                        </tr>
                        <!--						row for Body Parts Effected-->
                        <tr>
                            <td><b>
                                    <font color="green">Body Parts Effected</font>
                                </b></td>
                            <td>:</td>
                            <td align="right"><?php
$qry1 = mysqli_query($con, "SELECT part_effected,area,id FROM disease___parts_effected WHERE  dis_id ='$Diseases_id'");
while ($row1 = mysqli_fetch_array($qry1)) {
    if ($row1['part_effected'] != "") {
		echo "<b>".$row1['part_effected']."</b>";
		if ($row1['area'] != "")echo "- ".$row1['area'];

        ?>
                                &nbsp;&nbsp;&nbsp;
                                <a onclick="return confirm('Are you sure?')"
                                    href="../back_end/backend_addGenereal_Diseases.php?del_id_part=<?php echo $row1['id']; ?>"
                                    style="text-align: left;"><i class='fa fa-trash' style='color:red'></i></a> <br />
                                <?php

    }
}
?>

                            </td>
                            <td><a data-toggle="modal" data-target="#modal_forAdd_BODY_PART">
                                    <i class='fa fa-plus' style='color:green; cursor: pointer;'></i>

                                </a></td>
                        </tr>
                        <!--						row for Tamil     Names-->

                    </tbody>
                </table>
                <hr>
                <b>
                    <font>Diseases Code</font>
                </b>
                <a data-toggle="modal" data-target="#modal_forAdd_icd_code">
                    <i class='fa fa-plus' style='color:green; cursor: pointer; float: right;'></i>

                </a>
                <table width="100%" cellspacing="0" border="1">

                    <tr  style="background-color: #aaffbd;">

                        <td align="center"><b>Code Category</b></td>
                        <td align="center"><b>Diseases Name</b></td>
                        <td align="center"><b> Code No</b></td>
                        <td align="center"><b>Remove</b></td>
                    </tr>
                    <?php $qry_icd = mysqli_query($con, "SELECT id,icd_code,diseases,code_no FROM disease___icd_code WHERE  dis_id ='$Diseases_id'");
while ($row1 = mysqli_fetch_array($qry_icd)) { ?>
                    <tr>
                        <td align="center"> <?php echo $row1['icd_code']; ?></td>
                        <td align="center"> <?php echo $row1['diseases']; ?></td>
                        <td align="center"> <?php echo $row1['code_no']; ?></td>
                        <td align="center"> <a onclick="return confirm('Are you sure?')"
                                href="../back_end/backend_addGenereal_Diseases.php?del_id_icd=<?php echo $row1['id']; ?>"
                                style="text-align: left;"><i class='fa fa-trash' style='color:red'></i></a> </td>

                    </tr>
                    <?php } ?>
                </table>
            </div>




        </div>




        <div>

        </div>
    </div>



</div>