<!-- edit note on sources  -->


<?php 

if(isset($_REQUEST['id_of_table_edited'])){
		 
	INCLUDE '../../../../constant-values.PHP';
    include '../../../../dbConnect.php';
	       $sources_id=$_REQUEST['id_of_table_edited'];
	 

 


//		selecting data from the table notes using prepaid statement
    
$query_suppliments___sources= $con->prepare("SELECT * FROM suppliments___sources   INNER JOIN suppliments___note ON suppliments___sources.id= suppliments___note.ref_id AND suppliments___note.ref_tableName=?  AND suppliments___note.context=? and suppliments___sources.id=?");
$query_suppliments___sources->bind_param("ssi",$suppliments___sources,$SOURCES, $sources_id);
$suppliments___sources="suppliments___sources";
$SOURCES="SOURCES";
$query_suppliments___sources->execute();
		$result_sources = $query_suppliments___sources->get_result();
				
            while($row_sources = $result_sources->fetch_assoc()) {
                  
 ?>

<input type="hidden" value="<?php echo $sources_id; ?>" name="sources_id">
 
 
 
                               
                             
                                
<div class="well" style="background-color: #f9fcf9;">
                                    <div class="row">
                                            <div class="col-md-12">
                                                <div><br>
                                                    <label>Name</label>




                                                    <input type="text" 
                                                        name="sources_name" class="form-control" list="sources_name" value="<?php echo $row_sources['name']; ?>">
                                                    <datalist id="sources_name">
                                                        <?php
													$qry2_name=mysqli_query($con, "SELECT DISTINCT name	 FROM suppliments___sources ");
													while($rw2_name=mysqli_fetch_array($qry2_name))
													{
														$name=$rw2_name['name'];
													?>
                                                        <option value="<?php echo $name; ?>" />
                                                        <?php } ?>
                                                    </datalist>
                                                </div>
                                            </div>

                                        </div>
</div>
 

                                
                                   
                                    
                              
                                 
                                 
                                    <div class="well" style="background-color: #f9fcf9;">
                                        <div class="row">
                                            <div class="col-md-6">
                                                <div><br>
                                                    <label>Strength / Serving size</label>




                                                    <input type="text"  
                                                        name="sources_strength" class="form-control" value="<?php echo $row_sources['strength']; ?>">

                                                </div>
                                            </div>

                                     
                                      
                                            <div class="col-md-6">
                                                <div><br>
                                                    <label>Quantity</label>




                                                    <input type="text"  
                                                        name="sources_quantity" class="form-control" value="<?php echo $row_sources['quantity']; ?>">

                                                </div>
                                            </div>
                                            </div>
                                        </div>





<!---------------------	section 	for notes ---------------------------->
<?php include '../modal_edit_without_form_suppliments.php';  ?>

<?php
echo generate_names_modal($row_sources['heading'],$row_sources['notes'],$row_sources['link'],$row_sources['link_word'],$row_sources['photo'],$row_sources['photo_tag'],$row_sources['ref_id'],$row_sources['id']);
?>

<!---------------------	section 	for notes  end---------------------------->





<?php
            }
}
      ?>