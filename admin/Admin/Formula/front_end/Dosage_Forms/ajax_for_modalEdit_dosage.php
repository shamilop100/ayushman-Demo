<!-- edit note on sources  -->


<?php 

if(isset($_REQUEST['id_of_table_edited'])){
		 
	INCLUDE '../../../../constant-values.PHP';
    include '../../../../dbConnect.php';
	       $formula_id=$_REQUEST['id_of_table_edited'];
	 
// company
$query_select_company= $con->prepare("SELECT DISTINCT company FROM for___dosage_form ");
$query_select_company->execute();
$result_company= $query_select_company->get_result();

// dosage_form_under
$query_select_dosage_form_under= $con->prepare("SELECT DISTINCT dosage_form_under FROM for___dosage_form ");
$query_select_dosage_form_under->execute();
$result_dosage_form_under= $query_select_dosage_form_under->get_result();


// doasge_form_name
$query_select_doasge_form_name= $con->prepare("SELECT DISTINCT doasge_form_name FROM for___dosage_form ");
$query_select_doasge_form_name->execute();
$result_doasge_form_name= $query_select_doasge_form_name->get_result();


// roa	
$query_select_roa	= $con->prepare("SELECT DISTINCT roa	 FROM for___dosage_form ");
$query_select_roa->execute();
$result_doasge_roa= $query_select_roa->get_result();
 


//		selecting data from the table notes using prepaid statement
    
$query_for___dosage_form= $con->prepare("SELECT * FROM for___dosage_form   INNER JOIN for___notes ON for___dosage_form.id= for___notes.ref_id AND for___notes.ref_tableName=?  AND for___notes.context=? and for___dosage_form.id=?");
$query_for___dosage_form->bind_param("ssi",$for___dosage_form,$SOURCES, $formula_id);
$for___dosage_form="for___dosage_form";
$SOURCES="DOSAGE FORMS";
$query_for___dosage_form->execute();
		$result_sources = $query_for___dosage_form->get_result();
				
            while($row_sources = $result_sources->fetch_assoc()) {
                  
 ?>

<input type="hidden" value="<?php echo $formula_id; ?>" name="formula_id">







<div class="well" style="background-color: #f9fcf9;">
    <div class="row">
        <div class="col-md-6">
            <div class="form-group label-floating">
                <label class="control-label">Name</label>

                <input type="text" class="form-control" name="dosage_name"
                    value="<?php echo $row_sources['name']; ?>"></input>
            </div>
        </div>
        <div class="col-md-6">
            <div class="form-group label-floating">
                <label class="control-label">Company</label>

                <input type="text" name="dosage_company" class="form-control" list="company_dosage"
                    value="<?php echo $row_sources['company']; ?>">
                <datalist id="company_dosage">
                    <?php
												
                                                while($result_companys=mysqli_fetch_array($result_company))
                                                {
                                                    $company=$result_companys['company'];
                                                 ?>

                    <option value="<?php echo $company; ?>" />
                    <?php } ?>



                </datalist>

            </div>
        </div>

    </div>

</div>




<div class="well" style="background-color: #f9fcf9;">
    <div class="row">
        <div class="col-md-6">
            <div class="form-group label-floating">
                <label class="control-label">Dosage Form Under</label>

                <input type="text" name="dosage_form_under" class="form-control" list="company_dosage_under"
                    value="<?php echo $row_sources['dosage_form_under']; ?>">
                <datalist id="company_dosage_under">
                    <?php
												
                                                while($result_dosage_form_unders=mysqli_fetch_array($result_dosage_form_under))
                                                {
                                                    $dosage_form_under=$result_dosage_form_unders['dosage_form_under'];
                                                 ?>

                    <option value="<?php echo $dosage_form_under; ?>" />
                    <?php } ?>



                </datalist>

            </div>
        </div>
        <div class="col-md-6">
            <div class="form-group label-floating">
                <label class="control-label">Dosage Form SOM</label>

                <input type="text" name="dosage_name_som" class="form-control" list="company_dosage_name"
                    value="<?php echo $row_sources['doasge_form_name']; ?>">
                <datalist id="company_dosage_name">
                    <?php
												
                                                while($result_doasge_form_names=mysqli_fetch_array($result_doasge_form_name))
                                                {
                                                    $doasge_form_name=$result_doasge_form_names['doasge_form_name'];
                                                 ?>

                    <option value="<?php echo $doasge_form_name; ?>" />
                    <?php } ?>



                </datalist>

            </div>
        </div>

    </div>

</div>

<div class="well" style="background-color: #f9fcf9;">
    <div class="row">
        <div class="col-md-6">
            <div class="form-group label-floating">
                <label class="control-label">R O A</label>

                <input type="text" name="dosage_roa" class="form-control" list="company_roa"
                    value="<?php echo $row_sources['roa']; ?>">
                <datalist id="company_roa">
                    <?php
												
                                                while($result_doasge_roaa=mysqli_fetch_array($result_doasge_roa))
                                                {
                                                    $roa=$result_doasge_roaa['roa'];
                                                 ?>

                    <option value="<?php echo $roa; ?>" />
                    <?php } ?>



                </datalist>

            </div>
        </div>
        <div class="col-md-6">
            <div class="form-group label-floating">
                <label class="control-label">Dosage</label>

                <input type="text" class="form-control" name="dosage_dosage" value="<?php echo $row_sources['dosage']; ?>"></input>
            </div>
        </div>

    </div>

</div>













<!---------------------	section 	for notes ---------------------------->
<?php include '../modal_edit_without_form_form.php';  ?>

<?php
echo generate_names_modal($row_sources['heading'],$row_sources['notes'],$row_sources['link'],$row_sources['link_word'],$row_sources['photo'],$row_sources['photo_tag'],$row_sources['ref_id'],$row_sources['id']);
?>

<!---------------------	section 	for notes  end---------------------------->





<?php
            }
}
      ?>