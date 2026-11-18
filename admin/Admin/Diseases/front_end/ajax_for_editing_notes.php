<!-- modal for editing    //Classic     -->


<?php 


if(isset($_REQUEST['id_of_table_editedmodalEdit_Classic'])){
    include '../../../dbConnect.php';
 
             $used_id=$_REQUEST['id_of_table_editedmodalEdit_Classic'];
        
//		selecting data from the table notes using prepaid statement
    
 

$query_select_main_heading = $con->prepare("SELECT DISTINCT main_heading FROM disease___classic ");
$query_select_main_heading->execute();
$result_main_heading = $query_select_main_heading->get_result();


$query_select_Experimental_Pharmacology= $con->prepare("SELECT * FROM disease___classic INNER JOIN disease___notes ON disease___notes.ref_id=disease___classic.id WHERE  disease___notes.id=? AND disease___notes.ref_tableName='disease___classic' AND disease___notes.context='CLASSIC'");
$query_select_Experimental_Pharmacology->bind_param("i", $used_id);
$query_select_Experimental_Pharmacology->execute();
		$result_ep = $query_select_Experimental_Pharmacology->get_result();
				
            while($row_ep = $result_ep->fetch_assoc()) {

	 ?>

<form method="post" enctype="multipart/form-data" action="../back_end/backend_classic.php">


    <input type="hidden" name="edit_id" value="<?php echo $row_ep['ref_id']; ?>">

    <div class="well" style="background-color: #f9fcf9;">
        <div class="row">
            <div class="col-md-12">
                <div class="form-group label-floating">
                    <label class="control-label"> Main Heading</label>
                    <input list='experimental_main_heading' class="form-control" name="main_heading"
                        value="<?php echo $row_ep['main_heading']; ?>">
                    <datalist id="experimental_main_heading">
                        <?php while($row_main_heading= $result_main_heading->fetch_assoc()) {  ?>
                        <option><?php echo $row_main_heading['main_heading'] ; ?></option>

                        <?php } ?>
                    </datalist>

                </div>
            </div>
        </div>
    </div>
    <?php include 'modal_edit_without_form.php';  ?>
    <?php
echo generate_names_modal($row_ep['heading'],$row_ep['notes'],$row_ep['link'],$row_ep['link_word'],$row_ep['photo'],$row_ep['photo_tag'],$row_ep['ref_id'],$row_ep['id']);
?>


    <button type="submit" name="edit_classic" class="btn btn-success pull-right"><i class="material-icons ">add</i>
        Update</button>

</form>

<?php
            }
}
?>







<!-- modal for editing    //Basic NOtes        -->




<?php 


if(isset($_REQUEST['id_of_table_editedmodalEdit_basic_notes'])){
    include '../../../dbConnect.php';
 
               $used_id=$_REQUEST['id_of_table_editedmodalEdit_basic_notes'];
        

// select for datatlist

$query_select_main_heading = $con->prepare("SELECT DISTINCT main_heading FROM disease___basic_notes ");
$query_select_main_heading->execute();
$result_main_heading = $query_select_main_heading->get_result();


//		selecting data from the table notes using prepaid statement
    
$query_select_Experimental_Pharmacology= $con->prepare("SELECT * FROM disease___basic_notes INNER JOIN disease___notes ON disease___notes.ref_id=disease___basic_notes.id WHERE  disease___notes.id=? AND disease___notes.ref_tableName='disease___basic_notes' AND disease___notes.context='BASIC NOTES'");
$query_select_Experimental_Pharmacology->bind_param("i", $used_id);
$query_select_Experimental_Pharmacology->execute();
		$result_ep = $query_select_Experimental_Pharmacology->get_result();
				
            while($row_ep = $result_ep->fetch_assoc()) {

	 ?>

<form method="post" enctype="multipart/form-data" action="../back_end/backend_basic_notes.php">


    <input type="hidden" name="edit_id" value="<?php echo $row_ep['ref_id']; ?>">

    <div class="well" style="background-color: #f9fcf9;">
        <div class="row">
            <div class="col-md-12">
                <div class="form-group label-floating">
                    <label class="control-label"> Main Heading</label>
                    <input list='experimental_main_heading' class="form-control" name="main_heading"
                        value="<?php echo $row_ep['main_heading']; ?>">
                    <datalist id="experimental_main_heading">
                        <?php while($row_main_heading= $result_main_heading->fetch_assoc()) {  ?>
                        <option><?php echo $row_main_heading['main_heading'] ; ?></option>

                        <?php } ?>
                    </datalist>




                </div>
            </div>
        </div>
    </div>
    <?php include 'modal_edit_without_form.php';  ?>
    <?php
echo generate_names_modal($row_ep['heading'],$row_ep['notes'],$row_ep['link'],$row_ep['link_word'],$row_ep['photo'],$row_ep['photo_tag'],$row_ep['ref_id'],$row_ep['id']);
?>


    <button type="submit" name="edit_basic_notes" class="btn btn-success pull-right"><i class="material-icons ">add</i>
        Update</button>

</form>

<?php
            }
}
?>





<!-- modal for editing    //Etiology/Pathology       -->




<?php 


if(isset($_REQUEST['id_of_table_editedmodalEdit_ethiology'])){
    include '../../../dbConnect.php';
 
               $used_id=$_REQUEST['id_of_table_editedmodalEdit_ethiology'];
        

// select for datatlist

$query_select_main_heading = $con->prepare("SELECT DISTINCT main_heading FROM disease___etiology ");
$query_select_main_heading->execute();
$result_main_heading = $query_select_main_heading->get_result();


//		selecting data from the table notes using prepaid statement
    
$query_select_Experimental_Pharmacology= $con->prepare("SELECT * FROM disease___etiology INNER JOIN disease___notes ON disease___notes.ref_id=disease___etiology.id WHERE  disease___notes.id=? AND disease___notes.ref_tableName='disease___etiology' AND disease___notes.context='ETHIOLOGY'");
$query_select_Experimental_Pharmacology->bind_param("i", $used_id);
$query_select_Experimental_Pharmacology->execute();
		$result_ep = $query_select_Experimental_Pharmacology->get_result();
				
            while($row_ep = $result_ep->fetch_assoc()) {

	 ?>

<form method="post" enctype="multipart/form-data" action="../back_end/backend_ethiology.php">


    <input type="hidden" name="edit_id" value="<?php echo $row_ep['ref_id']; ?>">

    <div class="well" style="background-color: #f9fcf9;">
        <div class="row">
            <div class="col-md-12">
                <div class="form-group label-floating">
                    <label class="control-label"> Main Heading</label>
                    <input list='experimental_main_heading' class="form-control" name="main_heading"
                        value="<?php echo $row_ep['main_heading']; ?>">
                    <datalist id="experimental_main_heading">
                        <?php while($row_main_heading= $result_main_heading->fetch_assoc()) {  ?>
                        <option><?php echo $row_main_heading['main_heading'] ; ?></option>

                        <?php } ?>
                    </datalist>




                </div>
            </div>
        </div>
    </div>
    <?php include 'modal_edit_without_form.php';  ?>
    <?php
echo generate_names_modal($row_ep['heading'],$row_ep['notes'],$row_ep['link'],$row_ep['link_word'],$row_ep['photo'],$row_ep['photo_tag'],$row_ep['ref_id'],$row_ep['id']);
?>


    <button type="submit" name="edit_ethiology" class="btn btn-success pull-right"><i class="material-icons ">add</i>
        Update</button>

</form>

<?php
            }
}
?>






<!-- modal for editing    lab      -->




<?php 


if(isset($_REQUEST['id_of_table_editedmodalEdit_lab'])){
    include '../../../dbConnect.php';
 
               $used_id=$_REQUEST['id_of_table_editedmodalEdit_lab'];
        

// select for datatlist

$query_select_main_heading = $con->prepare("SELECT DISTINCT main_heading FROM disease___lab ");
$query_select_main_heading->execute();
$result_main_heading = $query_select_main_heading->get_result();


//		selecting data from the table notes using prepaid statement
    
$query_select_Experimental_Pharmacology= $con->prepare("SELECT * FROM disease___lab INNER JOIN disease___notes ON disease___notes.ref_id=disease___lab.id WHERE  disease___notes.id=? AND disease___notes.ref_tableName='disease___lab' AND disease___notes.context='LAB_IMAGING'");
$query_select_Experimental_Pharmacology->bind_param("i", $used_id);
$query_select_Experimental_Pharmacology->execute();
		$result_ep = $query_select_Experimental_Pharmacology->get_result();
				
            while($row_ep = $result_ep->fetch_assoc()) {

	 ?>

<form method="post" enctype="multipart/form-data" action="../back_end/backend_lab_imaging.php">


    <input type="hidden" name="edit_id" value="<?php echo $row_ep['ref_id']; ?>">

    <div class="well" style="background-color: #f9fcf9;">
        <div class="row">
            <div class="col-md-12">
                <div class="form-group label-floating">
                    <label class="control-label"> Main Heading</label>
                    <input list='experimental_main_heading' class="form-control" name="main_heading"
                        value="<?php echo $row_ep['main_heading']; ?>">
                    <datalist id="experimental_main_heading">
                        <?php while($row_main_heading= $result_main_heading->fetch_assoc()) {  ?>
                        <option><?php echo $row_main_heading['main_heading'] ; ?></option>

                        <?php } ?>
                    </datalist>




                </div>
            </div>
        </div>
    </div>
    <?php include 'modal_edit_without_form.php';  ?>
    <?php
echo generate_names_modal($row_ep['heading'],$row_ep['notes'],$row_ep['link'],$row_ep['link_word'],$row_ep['photo'],$row_ep['photo_tag'],$row_ep['ref_id'],$row_ep['id']);
?>


    <button type="submit" name="edit_lab" class="btn btn-success pull-right"><i class="material-icons ">add</i>
        Update</button>

</form>

<?php
            }
}
?>






<!-- modal for editing    Signs & Symptoms      -->

<?php 


if(isset($_REQUEST['id_of_table_editedmodalEdit_signs'])){
    include '../../../dbConnect.php';
 
                $used_id=$_REQUEST['id_of_table_editedmodalEdit_signs'];
        

// select for datatlist

$query_select_main_heading = $con->prepare("SELECT DISTINCT main_heading FROM disease___sign_symptoms ");
$query_select_main_heading->execute();
$result_main_heading = $query_select_main_heading->get_result();


//		selecting data from the table notes using prepaid statement
    
$query_select_Experimental_Pharmacology= $con->prepare("SELECT * 
    FROM (
    SELECT *
    FROM (
    SELECT main_heading AS MAIN_HEAD, id AS MIAN_ID, dis_id AS DIS_ID_MAIN
    FROM `disease___sign_symptoms`) AS SIGN
    INNER JOIN
    (
    SELECT *
    FROM disease___sign_symptoms_description) AS DISCRIPTION ON DISCRIPTION.sign_id=SIGN.MIAN_ID
    ) AS MAIN
    INNER JOIN
    (
    SELECT *
    FROM disease___notes) AS NOTES ON NOTES.ref_id=MAIN.id WHERE  NOTES.id=? AND NOTES.ref_tableName='disease___sign_symptoms' AND NOTES.context='SIGN_AND_SYMPTOMS'");
$query_select_Experimental_Pharmacology->bind_param("i", $used_id);
$query_select_Experimental_Pharmacology->execute();
		$result_ep = $query_select_Experimental_Pharmacology->get_result();
				
            while($row_ep = $result_ep->fetch_assoc()) {

	 ?>

<form method="post" enctype="multipart/form-data" action="../back_end/backend_sign_symptoms.php">


    <input type="hidden" name="edit_id" value="<?php echo $row_ep['ref_id']; ?>">

    <div class="well" style="background-color: #f9fcf9;">
        <div class="row">
            <div class="col-md-12">
                <div class="form-group label-floating">
                    <label class="control-label"> Main Heading</label>
                    <input list='experimental_main_heading' class="form-control" name="main_heading"
                        value="<?php echo $row_ep['MAIN_HEAD']; ?>">
                    <datalist id="experimental_main_heading">
                        <?php while($row_main_heading= $result_main_heading->fetch_assoc()) {  ?>
                        <option><?php echo $row_main_heading['main_heading'] ; ?></option>

                        <?php } ?>
                    </datalist>




                </div>
            </div>
        </div>
    </div>
 
    <?php include 'modal_edit_without_form.php';  ?>
    <?php
echo generate_names_modal_description($row_ep['heading'],$row_ep['notes'],$row_ep['link'],$row_ep['link_word'],$row_ep['photo'],$row_ep['photo_tag'],$row_ep['ref_id'],$row_ep['id'],$row_ep['description']);
?>


    <button type="submit" name="edit_sign_symptom" class="btn btn-success pull-right"><i class="material-icons ">add</i>
        Update</button>

</form>

<?php
            }
}
?>










<!-- modal for editing    Differential Diagnosis     -->

<?php 


if(isset($_REQUEST['id_of_table_editedmodalEdit_deffrence'])){
    include '../../../dbConnect.php';
 
                $used_id=$_REQUEST['id_of_table_editedmodalEdit_deffrence'];
        

// select for datatlist

$query_select_main_heading = $con->prepare("SELECT DISTINCT main_heading FROM disease___differential_diagnosis ");
$query_select_main_heading->execute();
$result_main_heading = $query_select_main_heading->get_result();


//		selecting data from the table notes using prepaid statement
    
$query_select_Experimental_Pharmacology= $con->prepare("SELECT * 
    FROM (
    SELECT *
    FROM (
    SELECT main_heading AS MAIN_HEAD, id AS MIAN_ID, dis_id AS DIS_ID_MAIN
    FROM `disease___differential_diagnosis`) AS SIGN
    INNER JOIN
    (
    SELECT *
    FROM disease___differential_diagnosis_description) AS DISCRIPTION ON DISCRIPTION.sign_id=SIGN.MIAN_ID
    ) AS MAIN
    INNER JOIN
    (
    SELECT *
    FROM disease___notes) AS NOTES ON NOTES.ref_id=MAIN.id
    WHERE NOTES.id=? AND NOTES.ref_tableName='disease___differential_diagnosis' AND NOTES.context='DEFFERENTIAL DIAGNOSIS'
    ");
$query_select_Experimental_Pharmacology->bind_param("i", $used_id);
$query_select_Experimental_Pharmacology->execute();
		$result_ep = $query_select_Experimental_Pharmacology->get_result();
				
            while($row_ep = $result_ep->fetch_assoc()) {

	 ?>

<form method="post" enctype="multipart/form-data" action="../back_end/backend_defferential_diagnosis.php">


    <input type="hidden" name="edit_id" value="<?php echo $row_ep['ref_id']; ?>">

    <div class="well" style="background-color: #f9fcf9;">
        <div class="row">
            <div class="col-md-12">
                <div class="form-group label-floating">
                    <label class="control-label"> Main Heading</label>
                    <input list='experimental_main_heading' class="form-control" name="main_heading"
                        value="<?php echo $row_ep['MAIN_HEAD']; ?>">
                    <datalist id="experimental_main_heading">
                        <?php while($row_main_heading= $result_main_heading->fetch_assoc()) {  ?>
                        <option><?php echo $row_main_heading['main_heading'] ; ?></option>

                        <?php } ?>
                    </datalist>




                </div>
            </div>
        </div>
    </div>
 
    <?php include 'modal_edit_without_form.php';  ?>
    <?php
echo generate_names_modal_description($row_ep['heading'],$row_ep['notes'],$row_ep['link'],$row_ep['link_word'],$row_ep['photo'],$row_ep['photo_tag'],$row_ep['ref_id'],$row_ep['id'],$row_ep['description']);
?>


    <button type="submit" name="edit_deffer" class="btn btn-success pull-right"><i class="material-icons ">add</i>
        Update</button>

</form>

<?php
            }
}
?>









<!-- modal for editing    Treatment Aim/Protocol    -->

<?php 


if(isset($_REQUEST['id_of_table_editedmodalEdit_aim'])){
    include '../../../dbConnect.php';
 
                $used_id=$_REQUEST['id_of_table_editedmodalEdit_aim'];
        

// select for datatlist

$query_select_main_heading = $con->prepare("SELECT DISTINCT main_heading FROM disease___aim_protocol ");
$query_select_main_heading->execute();
$result_main_heading = $query_select_main_heading->get_result();


//		selecting data from the table notes using prepaid statement
    
$query_select_Experimental_Pharmacology= $con->prepare("SELECT * 
    FROM (
    SELECT *
    FROM (
    SELECT main_heading AS MAIN_HEAD, id AS MIAN_ID, dis_id AS DIS_ID_MAIN
    FROM `disease___aim_protocol`) AS SIGN
    INNER JOIN
    (
    SELECT *
    FROM disease___aim_protocol_description) AS DISCRIPTION ON DISCRIPTION.sign_id=SIGN.MIAN_ID
    ) AS MAIN
    INNER JOIN
    (
    SELECT *
    FROM disease___notes) AS NOTES ON NOTES.ref_id=MAIN.id
    WHERE NOTES.id=? AND NOTES.ref_tableName='disease___aim_protocol' AND NOTES.context='TREATMENT AIM/PROTOCOL'
    ORDER BY MAIN.MIAN_ID,NOTES.ref_id");
$query_select_Experimental_Pharmacology->bind_param("i", $used_id);
$query_select_Experimental_Pharmacology->execute();
		$result_ep = $query_select_Experimental_Pharmacology->get_result();
				
            while($row_ep = $result_ep->fetch_assoc()) {

	 ?>

<form method="post" enctype="multipart/form-data" action="../back_end/backend_aim.php">


    <input type="hidden" name="edit_id" value="<?php echo $row_ep['ref_id']; ?>">

    <div class="well" style="background-color: #f9fcf9;">
        <div class="row">
            <div class="col-md-12">
                <div class="form-group label-floating">
                    <label class="control-label"> Main Heading</label>
                    <input list='experimental_main_heading' class="form-control" name="main_heading"
                        value="<?php echo $row_ep['MAIN_HEAD']; ?>">
                    <datalist id="experimental_main_heading">
                        <?php while($row_main_heading= $result_main_heading->fetch_assoc()) {  ?>
                        <option><?php echo $row_main_heading['main_heading'] ; ?></option>

                        <?php } ?>
                    </datalist>




                </div>
            </div>
        </div>
    </div>
 
    <?php include 'modal_edit_without_form.php';  ?>
    <?php
echo generate_names_modal_description($row_ep['heading'],$row_ep['notes'],$row_ep['link'],$row_ep['link_word'],$row_ep['photo'],$row_ep['photo_tag'],$row_ep['ref_id'],$row_ep['id'],$row_ep['description']);
?>


    <button type="submit" name="edit_aim" class="btn btn-success pull-right"><i class="material-icons ">add</i>
        Update</button>

</form>

<?php
            }
}
?>











<!-- modal for editing  Diet & Lifestyle       -->




<?php 


if(isset($_REQUEST['id_of_table_editedmodalEdit_diet_and_lyf'])){
    include '../../../dbConnect.php';
 
                $used_id=$_REQUEST['id_of_table_editedmodalEdit_diet_and_lyf'];
        

// select for datatlist

$query_select_main_heading = $con->prepare("SELECT DISTINCT main_heading FROM disease___diet_life_cycle ");
$query_select_main_heading->execute();
$result_main_heading = $query_select_main_heading->get_result();


//		selecting data from the table notes using prepaid statement
    
$query_select_Experimental_Pharmacology= $con->prepare("SELECT * 
FROM `disease___diet_life_cycle`
INNER JOIN disease___notes ON disease___notes.ref_id=disease___diet_life_cycle.id
WHERE disease___notes.id=? AND disease___notes.ref_tableName=? AND disease___notes.context=?
ORDER BY disease___diet_life_cycle.main_heading,disease___notes.heading");
$query_select_Experimental_Pharmacology->bind_param("iss", $used_id ,$ref_table___labVall,$context_labVall);
$ref_table___labVall="disease___diet_life_cycle";
$context_labVall="DIET AND LIFESTYLE";
$query_select_Experimental_Pharmacology->execute();
		$result_ep = $query_select_Experimental_Pharmacology->get_result();
				
            while($row_ep = $result_ep->fetch_assoc()) {

	 ?>

<form method="post" enctype="multipart/form-data" action="../back_end/backend_diet_and_lifestyle.php">


    <input type="hidden" name="edit_id" value="<?php echo $row_ep['ref_id']; ?>">

    <div class="well" style="background-color: #f9fcf9;">
        <div class="row">
            <div class="col-md-12">
                <div class="form-group label-floating">
                    <label class="control-label"> Main Heading</label>
                    <input list='experimental_main_heading' class="form-control" name="main_heading"
                        value="<?php echo $row_ep['main_heading']; ?>">
                    <datalist id="experimental_main_heading">
                        <?php while($row_main_heading= $result_main_heading->fetch_assoc()) {  ?>
                        <option><?php echo $row_main_heading['main_heading'] ; ?></option>

                        <?php } ?>
                    </datalist>




                </div>
            </div>
        </div>
    </div>
    <?php include 'modal_edit_without_form.php';  ?>
    <?php
echo generate_names_modal($row_ep['heading'],$row_ep['notes'],$row_ep['link'],$row_ep['link_word'],$row_ep['photo'],$row_ep['photo_tag'],$row_ep['ref_id'],$row_ep['id']);
?>


    <button type="submit" name="edit_diet" class="btn btn-success pull-right"><i class="material-icons ">add</i>
        Update</button>

</form>

<?php
            }
}
?>










<!-- modal for editing  Research Papers     -->




<?php 


if(isset($_REQUEST['id_of_table_editedmodalEdit_reserch_paper'])){
    include '../../../dbConnect.php';
 
                  $used_id=$_REQUEST['id_of_table_editedmodalEdit_reserch_paper'];
        

// select for datatlist

$query_select_main_heading = $con->prepare("SELECT DISTINCT main_heading FROM disease___reserch_paper ");
$query_select_main_heading->execute();
$result_main_heading = $query_select_main_heading->get_result();


//		selecting data from the table notes using prepaid statement
    
$query_select_Experimental_Pharmacology= $con->prepare("SELECT * FROM disease___reserch_paper INNER JOIN disease___notes ON disease___notes.ref_id=disease___reserch_paper.id WHERE  disease___notes.id=? AND disease___notes.ref_tableName='disease___reserch_paper' AND disease___notes.context='RESERCH PAPER'");
$query_select_Experimental_Pharmacology->bind_param("i", $used_id);
$query_select_Experimental_Pharmacology->execute();
		$result_ep = $query_select_Experimental_Pharmacology->get_result();
				
            while($row_ep = $result_ep->fetch_assoc()) {

	 ?>

<form method="post" enctype="multipart/form-data" action="../back_end/backend_research_papers.php">


    <input type="hidden" name="edit_id" value="<?php echo $row_ep['ref_id']; ?>">

    <div class="well" style="background-color: #f9fcf9;">
        <div class="row">
            <div class="col-md-12">
                <div class="form-group label-floating">
                    <label class="control-label"> Main Heading</label>
                    <input list='experimental_main_heading' class="form-control" name="main_heading"
                        value="<?php echo $row_ep['main_heading']; ?>">
                    <datalist id="experimental_main_heading">
                        <?php while($row_main_heading= $result_main_heading->fetch_assoc()) {  ?>
                        <option><?php echo $row_main_heading['main_heading'] ; ?></option>

                        <?php } ?>
                    </datalist>




                </div>
            </div>
        </div>
    </div>
    <?php include 'modal_edit_without_form.php';  ?>
    <?php
echo generate_names_modal($row_ep['heading'],$row_ep['notes'],$row_ep['link'],$row_ep['link_word'],$row_ep['photo'],$row_ep['photo_tag'],$row_ep['ref_id'],$row_ep['id']);
?>


    <button type="submit" name="edit_reserch" class="btn btn-success pull-right"><i class="material-icons ">add</i>
        Update</button>

</form>

<?php
            }
}
?>





<!-- modal for editing  Prognosis     -->




<?php 


if(isset($_REQUEST['id_of_table_editedmodalEdit_prognosis'])){
    include '../../../dbConnect.php';
 
                   $used_id=$_REQUEST['id_of_table_editedmodalEdit_prognosis'];
        

// select for datatlist

$query_select_main_heading = $con->prepare("SELECT DISTINCT main_heading FROM disease___prognosis ");
$query_select_main_heading->execute();
$result_main_heading = $query_select_main_heading->get_result();


//		selecting data from the table notes using prepaid statement
    
$query_select_Experimental_Pharmacology= $con->prepare("SELECT * FROM disease___prognosis INNER JOIN disease___notes ON disease___notes.ref_id=disease___prognosis.id WHERE  disease___notes.id=? AND disease___notes.ref_tableName='disease___prognosis' AND disease___notes.context='PROGNOSIS'");
$query_select_Experimental_Pharmacology->bind_param("i", $used_id);
$query_select_Experimental_Pharmacology->execute();
		$result_ep = $query_select_Experimental_Pharmacology->get_result();
				
            while($row_ep = $result_ep->fetch_assoc()) {

	 ?>

<form method="post" enctype="multipart/form-data" action="../back_end/backend_prognosis.php">


    <input type="hidden" name="edit_id" value="<?php echo $row_ep['ref_id']; ?>">

    <div class="well" style="background-color: #f9fcf9;">
        <div class="row">
            <div class="col-md-12">
                <div class="form-group label-floating">
                    <label class="control-label"> Main Heading</label>
                    <input list='experimental_main_heading' class="form-control" name="main_heading"
                        value="<?php echo $row_ep['main_heading']; ?>">
                    <datalist id="experimental_main_heading">
                        <?php while($row_main_heading= $result_main_heading->fetch_assoc()) {  ?>
                        <option><?php echo $row_main_heading['main_heading'] ; ?></option>

                        <?php } ?>
                    </datalist>




                </div>
            </div>
        </div>
    </div>
    <?php include 'modal_edit_without_form.php';  ?>
    <?php
echo generate_names_modal($row_ep['heading'],$row_ep['notes'],$row_ep['link'],$row_ep['link_word'],$row_ep['photo'],$row_ep['photo_tag'],$row_ep['ref_id'],$row_ep['id']);
?>


    <button type="submit" name="edit_prognosis" class="btn btn-success pull-right"><i class="material-icons ">add</i>
        Update</button>

</form>

<?php
            }
}
?>

