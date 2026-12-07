<!-- modal for editing    // Experimental Pharmacology        -->


<?php 


if(isset($_REQUEST['id_of_table_editedmodalEdit_Experimental_Pharmacology'])){
    include '../../../dbConnect.php';
 
             $used_id=$_REQUEST['id_of_table_editedmodalEdit_Experimental_Pharmacology'];
        
//		selecting data from the table notes using prepaid statement
    
 

$query_select_main_heading = $con->prepare("SELECT DISTINCT main_heading FROM drug___experimental_pharmacology ");
$query_select_main_heading->execute();
$result_main_heading = $query_select_main_heading->get_result();


$query_select_Experimental_Pharmacology= $con->prepare("SELECT * FROM drug___experimental_pharmacology INNER JOIN notes ON notes.ref_id=drug___experimental_pharmacology.id WHERE  drug___experimental_pharmacology.id=? AND notes.ref_tableName='drug___experimental_pharmacology' AND notes.context='EXPERIMENTAL PHARMACOLOGY'");
$query_select_Experimental_Pharmacology->bind_param("i", $used_id);
$query_select_Experimental_Pharmacology->execute();
		$result_ep = $query_select_Experimental_Pharmacology->get_result();
				
            while($row_ep = $result_ep->fetch_assoc()) {

	 ?>

<form method="post" enctype="multipart/form-data" action="../back_end/backend_experimental_pharmacology.php">


    <input type="hidden" name="edit_id" value="<?php echo $row_ep['ref_id']; ?>">

    <div class="well" style="background-color: #f9fcf9;">
        <div class="row">
            <div class="col-md-12">
                <div class="form-group label-floating">
                    <label class="control-label"> Main Heading</label>
                    <input list='experimental_main_heading' class="form-control" name="main_heading" value="<?php echo $row_ep['main_heading']; ?>">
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


    <button type="submit" name="edit_Experimental_Pharmacology" class="btn btn-success pull-right"><i
            class="material-icons ">add</i>
        Update</button>

</form>

<?php
            }
}
?>







<!-- modal for editing    // Clinical Pharmacology        -->




<?php 


if(isset($_REQUEST['id_of_table_editedmodalEdit_clinical_Pharmacology'])){
    include '../../../dbConnect.php';
 
               $used_id=$_REQUEST['id_of_table_editedmodalEdit_clinical_Pharmacology'];
        

// select for datatlist

$query_select_main_heading = $con->prepare("SELECT DISTINCT main_heading FROM drug___clinical_pharmacology ");
$query_select_main_heading->execute();
$result_main_heading = $query_select_main_heading->get_result();


//		selecting data from the table notes using prepaid statement
    
$query_select_Experimental_Pharmacology= $con->prepare("SELECT * FROM drug___clinical_pharmacology INNER JOIN notes ON notes.ref_id=drug___clinical_pharmacology.id WHERE  drug___clinical_pharmacology.id=? AND notes.ref_tableName='drug___clinical_pharmacology' AND notes.context='CLINICAL PHARMACOLOGY'");
$query_select_Experimental_Pharmacology->bind_param("i", $used_id);
$query_select_Experimental_Pharmacology->execute();
		$result_ep = $query_select_Experimental_Pharmacology->get_result();
				
            while($row_ep = $result_ep->fetch_assoc()) {

	 ?>

<form method="post" enctype="multipart/form-data" action="../back_end/backend_clinical_pharmacology.php">


    <input type="hidden" name="edit_id" value="<?php echo $row_ep['ref_id']; ?>">

    <div class="well" style="background-color: #f9fcf9;">
        <div class="row">
            <div class="col-md-12">
                <div class="form-group label-floating">
                    <label class="control-label"> Main Heading</label>
                    <input list='experimental_main_heading' class="form-control" name="main_heading" value="<?php echo $row_ep['main_heading']; ?>">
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


    <button type="submit" name="edit_clinical_Pharmacology" class="btn btn-success pull-right"><i
            class="material-icons ">add</i>
        Update</button>

</form>

<?php
            }
}
?>




<!-- modal for editing    // Basic Pharmacology        -->





<?php 


if(isset($_REQUEST['id_of_table_editedmodalEdit_basic_Pharmacology'])){
    include '../../../dbConnect.php';
 
               $used_id=$_REQUEST['id_of_table_editedmodalEdit_basic_Pharmacology'];
        
//		selecting data from the table notes using prepaid statement
    
$query_select_Experimental_Pharmacology= $con->prepare("SELECT * FROM drug___basic_pharmacology INNER JOIN notes ON notes.ref_id=drug___basic_pharmacology.id WHERE  drug___basic_pharmacology.id=? AND notes.ref_tableName='drug___basic_pharmacology' AND notes.context='BASIC PHARMACOLOGY'");
$query_select_Experimental_Pharmacology->bind_param("i", $used_id);
$query_select_Experimental_Pharmacology->execute();
		$result_ep = $query_select_Experimental_Pharmacology->get_result();
				
            while($row_ep = $result_ep->fetch_assoc()) {

	 ?>

<form method="post" enctype="multipart/form-data" action="../back_end/backend_basic_pharmacology.php">


    <input type="hidden" name="edit_id" value="<?php echo $row_ep['ref_id']; ?>">

    <div class="well" style="background-color: #f9fcf9;">
        <div class="row">
            <div class="col-md-12">
                <div class="form-group label-floating">
                    <label class="control-label"> Main Heading</label>
                    <select class="form-control" name="main_heading">
                        <option value="<?php echo $row_ep['index_sort']; ?>"><?php echo $row_ep['main__heading']; ?>
                        </option>
                        <option value=0>General Details </option>
                        <option value=1>Therapeutic Category </option>
                        <option value=2>Dosage </option>
                        <option value=3>Routes Of Administration </option>


                    </select>




                </div>
            </div>
        </div>
    </div>
    <?php include 'modal_edit_without_form.php';  ?>
    <?php
echo generate_names_modal($row_ep['heading'],$row_ep['notes'],$row_ep['link'],$row_ep['link_word'],$row_ep['photo'],$row_ep['photo_tag'],$row_ep['ref_id'],$row_ep['id']);
?>


    <button type="submit" name="edit_basic_Pharmacology" class="btn btn-success pull-right"><i
            class="material-icons ">add</i>
        Update</button>

</form>

<?php
            }
}
?>




<!-- modal for editing   Pharmacokinetics        -->





<?php 


if(isset($_REQUEST['id_of_table_editedmodalEdit_Pharmacokinetics'])){
    include '../../../dbConnect.php';
 
               $used_id=$_REQUEST['id_of_table_editedmodalEdit_Pharmacokinetics'];
        
//		selecting data from the table notes using prepaid statement
    
$query_select_Experimental_Pharmacology= $con->prepare("SELECT * FROM drug___pharmacokinetics INNER JOIN notes ON notes.ref_id=drug___pharmacokinetics.id WHERE  drug___pharmacokinetics.id=? AND notes.ref_tableName='drug___pharmacokinetics' AND notes.context='PHARMACOKINETICS'");
$query_select_Experimental_Pharmacology->bind_param("i", $used_id);
$query_select_Experimental_Pharmacology->execute();
		$result_ep = $query_select_Experimental_Pharmacology->get_result();
				
            while($row_ep = $result_ep->fetch_assoc()) {

	 ?>

<form method="post" enctype="multipart/form-data" action="../back_end/backend_Pharmacokinetics.php">


    <input type="hidden" name="edit_id" value="<?php echo $row_ep['ref_id']; ?>">

    <div class="well" style="background-color: #f9fcf9;">
        <div class="row">
            <div class="col-md-12">
                <div class="form-group label-floating">
                    <label class="control-label"> Main Heading</label>
                    <select class="form-control" name="main_heading">
                        <option value="<?php echo $row_ep['index_sort']; ?>"><?php echo $row_ep['main_heading']; ?>
                        </option>
                        <option value="0">Absorption</option>
                        <option value="1">Bio Availability</option>
                        <option value="2">Distribution</option>
                        <option value="3">Plasma Protien Binding</option>
                        <option value="4">Biotransformation</option>
                        <option value="5">Effect of First Pass Metabolism</option>
                        <option value="6">Localization/Storage</option>
                        <option value="7">Excertion</option>
                        <option value="8">Drug Clearence</option>
                        <option value="9">Plasma Half Life(t 1/2)</option>


                    </select>




                </div>
            </div>
        </div>
    </div>
    <?php include 'modal_edit_without_form.php';  ?>
    <?php
echo generate_names_modal($row_ep['heading'],$row_ep['notes'],$row_ep['link'],$row_ep['link_word'],$row_ep['photo'],$row_ep['photo_tag'],$row_ep['ref_id'],$row_ep['id']);
?>


    <button type="submit" name="edit_Pharmacokinetics" class="btn btn-success pull-right"><i
            class="material-icons ">add</i>
        Update</button>

</form>

<?php
            }
}
?>




<!-- modal for editing   Pharmacodynamics        -->






<?php 


if(isset($_REQUEST['id_of_table_editedmodalEdit_Pharmacodynamics'])){
    include '../../../dbConnect.php';
 
               $used_id=$_REQUEST['id_of_table_editedmodalEdit_Pharmacodynamics'];
        
//		selecting data from the table notes using prepaid statement
    
$query_select_Experimental_Pharmacology= $con->prepare("SELECT * FROM drug___pharmacodynamics INNER JOIN notes ON notes.ref_id=drug___pharmacodynamics.id WHERE  drug___pharmacodynamics.id=? AND notes.ref_tableName='drug___pharmacodynamics' AND notes.context='PHARMACODYNAMICS'");
$query_select_Experimental_Pharmacology->bind_param("i", $used_id);
$query_select_Experimental_Pharmacology->execute();
		$result_ep = $query_select_Experimental_Pharmacology->get_result();
				
            while($row_ep = $result_ep->fetch_assoc()) {

	 ?>

<form method="post" enctype="multipart/form-data" action="../back_end/backend_Pharmacodynamics.php">


    <input type="hidden" name="edit_id" value="<?php echo $row_ep['ref_id']; ?>">

    <div class="well" style="background-color: #f9fcf9;">
        <div class="row">
            <div class="col-md-12">
                <div class="form-group label-floating">
                    <label class="control-label"> Main Heading</label>
                    <select class="form-control" name="main_heading">
                        <option value="<?php echo $row_ep['index_sort']; ?>"><?php echo $row_ep['main_heading']; ?>
                        </option>
                        <option value="0">Mechanism of Action</option>
                        <option value="1">Site Therapeutic Action</option>
                        <option value="2">Onset of Action</option>
                        <option value="3">Dose-Response Relationship</option>
                        <option value="4">Physiological Effects</option>
                        <option value="5">Relative Efficiency and Potency</option>
                        <option value="6">Drug Interactions</option>
                        <option value="7">Food Interaction</option>
                        <option value="8">Duration of Action</option>
                        <option value="9">Time of Peak Action</option>
                        <option value="10">Frequency of Administration</option>
                        <option value="11">Factors Modifying the Drug Action</option>
                        <option value="12">Duration of Use</option>


                    </select>




                </div>
            </div>
        </div>
    </div>

    <div class="well" style="background-color: #f9fcf9;">
        <div class="row">
            <div class="col-md-12">
                <div><br>
                    <label>Sub Heading</label>




                    <input type="text" name="Sub_heading_experimental_prm" class="form-control"
                        value="<?php echo $row_ep['sub_heading']; ?>">

                </div>
            </div>

        </div>
    </div>
<!-- decision record 0002, E14.6: the table columns of Site Therapeutic Action (1), Drug Interactions (6) and
     Food Interaction (7); saved only for those headings. Evidence is the link of the note. -->
<div class="well" style="background-color: #f9fcf9;">
<div class="row">
    <div class="col-md-6">
        <div><br>
            <label>Compound / Phytochemical (Site, Drug and Food Interactions: "Whole drug" or the full name)</label>
            <input type="text" name="pd_phytochemical" class="form-control" value="<?php echo $row_ep['phytochemical']; ?>">
        </div>
    </div>
    <div class="col-md-6">
        <div><br>
            <label>Effect (Site Therapeutic Action)</label>
            <input type="text" name="pd_effect" class="form-control" value="<?php echo $row_ep['effect']; ?>">
        </div>
    </div>
</div>
<div class="row">
    <div class="col-md-6">
        <div><br>
            <label>Mechanism (Drug and Food Interactions)</label>
            <input type="text" name="pd_mechanism" class="form-control" value="<?php echo $row_ep['mechanism']; ?>">
        </div>
    </div>
    <div class="col-md-6">
        <div><br>
            <label>Severity (Drug and Food Interactions)</label>
            <select class="form-control" name="pd_severity">
                        <option value="<?php echo $row_ep['severity']; ?>"><?php echo $row_ep['severity']; ?></option>
                        <option value="">Not set</option>
                        <option value="Mild">Mild</option>
                        <option value="Moderate">Moderate</option>
                        <option value="Severe">Severe</option>
                        <option value="Not stated">Not stated</option>
            </select>
        </div>
    </div>
</div>
</div>
    <?php include 'modal_edit_without_form.php';  ?>
    <?php
echo generate_names_modal($row_ep['heading'],$row_ep['notes'],$row_ep['link'],$row_ep['link_word'],$row_ep['photo'],$row_ep['photo_tag'],$row_ep['ref_id'],$row_ep['id']);
?>


    <button type="submit" name="edit_Pharmacodynamics" class="btn btn-success pull-right"><i
            class="material-icons ">add</i>
        Update</button>

</form>

<?php
            }
}
?>




<!-- modal for editing   Pharmacovigilance        -->





<?php 


if(isset($_REQUEST['id_of_table_editedmodalEdit_Pharmacovigilance'])){
    include '../../../dbConnect.php';
 
               $used_id=$_REQUEST['id_of_table_editedmodalEdit_Pharmacovigilance'];
        
//		selecting data from the table notes using prepaid statement
    
$query_select_Experimental_Pharmacology= $con->prepare("SELECT * FROM drug___pharmacovigilance INNER JOIN notes ON notes.ref_id=drug___pharmacovigilance.id WHERE  drug___pharmacovigilance.id=? AND notes.ref_tableName='drug___pharmacovigilance' AND notes.context='PHARMACOVIGILANCE'");
$query_select_Experimental_Pharmacology->bind_param("i", $used_id);
$query_select_Experimental_Pharmacology->execute();
		$result_ep = $query_select_Experimental_Pharmacology->get_result();
				
            while($row_ep = $result_ep->fetch_assoc()) {

	 ?>

<form method="post" enctype="multipart/form-data" action="../back_end/backend_Pharmacovigilance.php">


    <input type="hidden" name="edit_id" value="<?php echo $row_ep['ref_id']; ?>">

    <div class="well" style="background-color: #f9fcf9;">
        <div class="row">
            <div class="col-md-12">
                <div class="form-group label-floating">
                    <label class="control-label"> Main Heading</label>
                    <select class="form-control" name="main_heading" required>
                        <option value="<?php echo $row_ep['index_sort']; ?>"><?php echo $row_ep['main_heading']; ?>
                        </option>
                        <option value="0">Side Effects</option>
                        <option value="1">Other Adverse Drug Reaction(ADR)</option>
                        <option value="2">Toxicity / Over dose</option>
                        <option value="3">Contraindicated in (Diseases or Symptoms)</option>
                        <option value="4">Contraindicated with (Other Medicine)</option>
                        <option value="5">Precautions /Warning (in Diseases)</option>
                        <option value="6">Precautions /Warning (with Other Medicines)</option>
                        <option value="7">Pregnancy Category</option>
                        <option value="8">Breast Feeding Category</option>
                        <option value="9">Elderly/Pediatric Use</option>


                    </select>




                </div>
            </div>
        </div>
    </div>
    <div class="well" style="background-color: #f9fcf9;">
        <div class="row">
            <div class="col-md-12">
                <div><br>
                    <label>Sub Heading</label>




                    <input type="text" name="Sub_heading_pharmacov" class="form-control"
                        value="<?php echo $row_ep['sub_heading']; ?>">

                </div>
            </div>

        </div>
    </div>
<!-- decision record 0002, E14.6: the table columns of Side Effects (0), Other ADR (1), Contraindicated in / with (3, 4),
     Precautions (5, 6), Pregnancy (7) and Breast Feeding (8); saved only for those headings. Evidence is the link of the
     note. -->
<div class="well" style="background-color: #f9fcf9;">
<div class="row">
    <div class="col-md-6">
        <div><br>
            <label>Phytochemical or whole drug (Side Effects to Precautions: "Whole drug" or the full name)</label>
            <input type="text" name="pv_phytochemical" class="form-control" value="<?php echo $row_ep['phytochemical']; ?>">
        </div>
    </div>
    <div class="col-md-6">
        <div><br>
            <label>Severity (Side Effects to Precautions)</label>
            <select class="form-control" name="pv_severity">
                        <option value="<?php echo $row_ep['severity']; ?>"><?php echo $row_ep['severity']; ?></option>
                        <option value="">Not set</option>
                        <option value="Mild">Mild</option>
                        <option value="Moderate">Moderate</option>
                        <option value="Severe">Severe</option>
                        <option value="Not stated">Not stated</option>
            </select>
        </div>
    </div>
</div>
<div class="row">
    <div class="col-md-6">
        <div><br>
            <label>Advice (Contraindicated, Precautions, Pregnancy and Breast Feeding)</label>
            <select class="form-control" name="pv_advice">
                        <option value="<?php echo $row_ep['advice']; ?>"><?php echo $row_ep['advice']; ?></option>
                        <option value="">Not set</option>
                        <option value="Avoid">Avoid</option>
                        <option value="Caution">Caution</option>
                        <option value="Monitor">Monitor</option>
            </select>
        </div>
    </div>
    <div class="col-md-6">
        <div><br>
            <label>Category (Pregnancy and Breast Feeding: only as a source states it)</label>
            <input type="text" name="pv_category" class="form-control" value="<?php echo $row_ep['category']; ?>">
        </div>
    </div>
</div>
<div class="row">
    <div class="col-md-6">
        <div><br>
            <label>Trimester (Pregnancy)</label>
            <input type="text" name="pv_trimester" class="form-control" value="<?php echo $row_ep['trimester']; ?>">
        </div>
    </div>
    <div class="col-md-6">
        <div><br>
            <label>Exposure / preparation (Pregnancy and Breast Feeding)</label>
            <input type="text" name="pv_exposure" class="form-control" value="<?php echo $row_ep['exposure']; ?>">
        </div>
    </div>
</div>
</div>
    <?php include 'modal_edit_without_form.php';  ?>
    <?php
echo generate_names_modal($row_ep['heading'],$row_ep['notes'],$row_ep['link'],$row_ep['link_word'],$row_ep['photo'],$row_ep['photo_tag'],$row_ep['ref_id'],$row_ep['id']);
?>


    <button type="submit" name="edit_Pharmacovigilance" class="btn btn-success pull-right"><i
            class="material-icons ">add</i>
        Update</button>

</form>

<?php
            }
}
?>