 <!--AJAX FOR EDITING SINGLE DRUG  -->






 <?php


if(isset($_REQUEST['id_content'])){
   

    include '../../../dbConnect.php';
        $mod_id= $_REQUEST['id_content'];

    
$query_select_single_drug= $con->prepare("SELECT * ,(
    SELECT id
    FROM modal___general
    WHERE name=FORMULA.DMU_SUPPL_MODALITY) MOD_ID
FROM(
SELECT DMU.dis_id DMU_DIS_ID,DMU.id DMU_ID,DMU.conditions DMU_USE_CONDT,DMU.`modality` DMU_SUPPL_MODALITY,
	DMU.modality_under DMU_MOD_UNDER,DMU.procedures DMU_PROCEDURES,DMU.reference DMU_REF
FROM disease___modalities DMU
WHERE DMU.id=?) AS  FORMULA
LEFT OUTER
JOIN
	(
SELECT disease___notes.ID NOTE_ID,disease___notes.link NOTE_LINK,disease___notes.heading NOTE_HEADING,disease___notes.NOTES NOTE_NOTES,disease___notes.link_word NOTE_LINK_WORD,
	disease___notes.photo NOTE_PHOTO, disease___notes.photo_tag NOTE_PHOTO_TAG,disease___notes.ref_id NOTE_REF_ID
FROM disease___notes
WHERE disease___notes.ref_id IN (
SELECT ID
FROM disease___modalities
WHERE disease___modalities.id=?) AND disease___notes.context='MODALITY' AND disease___notes.ref_tableName='disease___modalities'
	) AS DIS_NOTES ON DIS_NOTES.NOTE_REF_ID=FORMULA.DMU_ID
LEFT OUTER
JOIN
	(
SELECT REF_ID EFF_REF_ID, GROUP_CONCAT(efficiency SEPARATOR ', ') EFF_EFFICENCY
FROM(
SELECT *,(
SELECT efficency_indicator
FROM efficency_set
WHERE id=efficency_set_map.efficency_id) AS efficiency
FROM efficency_set_map
WHERE ref_id IN (
SELECT ID
FROM disease___modalities
WHERE disease___modalities.id=?) AND CONTEXT='MODALITY' AND ref_tableName='disease___modalities') AS efficency_set
GROUP BY ref_id) EFF ON EFF_REF_ID=DMU_ID");
$query_select_single_drug->bind_param("iii",$mod_id,$mod_id, $mod_id);

 

$query_select_single_drug->execute();
    $result_single_drug = $query_select_single_drug->get_result();



// select for single drug
$query_select_drug_Name= $con->prepare("SELECT DISTINCT name,id FROM modal___general");
$query_select_drug_Name->execute();
$result__Name= $query_select_drug_Name->get_result();


// function for selecting option efficency set / Reliability set
function select_options(){

    if(!isset($con)){
        $con = mysqli_connect(HOST,USER,PASS,DB);
    
    }
    $id_content=$_REQUEST['id_content'];




$query_select_efficency_set= $con->prepare("SELECT DISTINCT efficency_id FROM `efficency_set_map` WHERE `ref_id`='$id_content' and `ref_tableName`='disease___modalities' and `context`='MODALITY' ");
$query_select_efficency_set->execute();
$selected = $query_select_efficency_set->get_result();
$selected_efficency_ids = array();
while($selected_id = $selected->fetch_assoc())
{
array_push($selected_efficency_ids,$selected_id['efficency_id']);
}
                      
        $query_select_single_drug= $con->prepare("SELECT efficency_indicator,id FROM efficency_set ");
        $query_select_single_drug->execute();
                 $result_single_drug = $query_select_single_drug->get_result();
                        
                   
                    $output = '';
                    foreach($result_single_drug as $item){
                        
                        $output.= '<option value="' . $item['id'] . '"' . (in_array($item['id'], $selected_efficency_ids) ? ' selected' : '') . '>' . $item['efficency_indicator'] . '</option>';
                    }
                    return $output;
                }



    
    while($row_modality = $result_single_drug->fetch_assoc()) {

$modality_input="";
$modality_select="";
           $modality_name= $row_modality['DMU_SUPPL_MODALITY'];
         $query_select = $con->prepare("SELECT * FROM modal___general where name='$modality_name'");
		$query_select->execute();
        $result = $query_select->get_result();
        if($result->num_rows === 0) {
            $modality_input=$modality_name;
        }else{
            $modality_select=$modality_name;
        }
?>



 <input type="hidden" name="edit_id" value="<?php echo $mod_id; ?>">
 <input type="hidden" name="mod_hoodden" value="<?php echo $modality_name; ?>">
 <div class="well" style="background-color: #f9fcf9;  ">
     <div class="row">

         <div class="col-md-12">
             <label> Condition </label>
             <input type="text" name="mod_condition" class="form-control"
                 value="<?php echo $row_modality['DMU_USE_CONDT']; ?>">
         </div>

     </div>
 </div>
 <div class="well" style="background-color: #f9fcf9;  ">
     <div class="row">
         <div class="col-md-6">

             <input type="button" checked onclick="change_select_edit('input');" id="chech_input" value="show">
             <label> Modality </label>
             <input type="text" class="form-control" id="input_for_mod_edit" value="<?php echo $modality_input; ?>"
                 disabled>
         </div>
         <div class="col-md-6"> <input type="button" value="show" id="chech_select"
                 onclick="change_select_edit('select');">
             <label> Modality </label>
             <select class="form-control" onchange="change_modality_edit(this.value);" id="select_for_mod_edit"
                 disabled>
                 <option value="<?php echo $modality_select; ?>"><?php echo $modality_select; ?></option>
                 <?php
												
                                                while($result_nme=mysqli_fetch_array($result__Name))
                                                {
                                                    $name=$result_nme['name'];
                                                 ?>

                 <option value="<?php echo $result_nme['name']; ?>">
                     <?php echo $name; ?>
                 </option>
                 <?php } ?>


             </select>
         </div>

     </div>
 </div>
 <div id="change_section_modaltity_edit">
     <div class="well" style="background-color: #f9fcf9;  ">

         <div class="row">
             <div class="col-md-12">
                 <label> Modality Under </label>
                 <input type="text" class="form-control" name="mod_under"
                     value="<?php echo $row_modality['DMU_MOD_UNDER']; ?>">
             </div>


         </div>

     </div>

 </div>
 <div class="well" style="background-color: #f9fcf9;  ">
     <div class="row">

         <div class="col-md-6">
             <label> Procedures</label>
             <input type="text" name="mod_procedures" class="form-control"
                 value="<?php echo $row_modality['DMU_PROCEDURES']; ?>">
         </div>
         <div class="col-md-6">
             <label> Reference </label>
             <input type="text" name="mod_reference" class="form-control"
                 value="<?php echo $row_modality['DMU_REF']; ?>">
         </div>

     </div>
 </div>
 <div class="well" style="background-color: #f9fcf9;  ">
     <div class="row">

         <div class="col-md-12">
             <div class="form-group label-floating">
                 <label class="control-label">
                     Reliability</label>

                 <div class="panel-body">
                     <select class="tokenize-sample-demo1 form-group" multiple id="eff_set_select"
                         name="eff_set_select[]">

                         <?php echo select_options() ?>
                     </select>
                 </div>
             </div>
         </div>

     </div>
 </div>
 <script>
$('.tokenize-sample-demo1').chosen({

    width: "95%"
})
</script>
 <?php include '../modal_edit_without_form.php';  ?>
 <?php
echo generate_names_modal($row_modality['NOTE_HEADING'],$row_modality['NOTE_NOTES'],$row_modality['NOTE_LINK'],$row_modality['NOTE_LINK_WORD'],$row_modality['NOTE_PHOTO'],$row_modality['NOTE_PHOTO_TAG'],$row_modality['NOTE_REF_ID'],$row_modality['NOTE_ID']);
?>


 <?php
    }
}

?>






 <!-- section for ajax. when change supplay name -->
 <?php

if(isset($_REQUEST['mod_id'])){
		 
	
         include '../../../dbConnect.php';
               $mod_id=$_REQUEST['mod_id'];
           
     
           
     //		selecting data from the table notes using prepaid statement
         
     $query_select_name= $con->prepare("SELECT roa FROM modal___general WHERE name=?");
     $query_select_name->bind_param("s", $mod_id);
     $query_select_name->execute();
             $result_names = $query_select_name->get_result();
                     
                 while($row_names = $result_names->fetch_assoc()) {
                       
      ?>


 <div class="well" style="background-color: #f9fcf9;  ">

     <div class="row">
         <div class="col-md-12">
             <label> Modality Under </label>
             <input type="text" class="form-control" value="<?php echo $row_names['roa']; ?>" name="mod_under">
         </div>


     </div>

 </div>




 <?php
                 }
     }
         
     
     ?>





 <!-- section for ajax. when change formula name  in edit-->
 <?php

if(isset($_REQUEST['mod_id_edit'])){
		 
	
         include '../../../dbConnect.php';
               $name=$_REQUEST['mod_id_edit'];
           
     
           
     //		selecting data from the table notes using prepaid statement
         
     $query_select_name= $con->prepare("SELECT roa FROM modal___general WHERE name=?");
     $query_select_name->bind_param("s", $name);
     $query_select_name->execute();
             $result_names = $query_select_name->get_result();
                     
                 while($row_names = $result_names->fetch_assoc()) {
                       
      ?>


 <div class="well" style="background-color: #f9fcf9;  ">

     <div class="row">
         <div class="col-md-12">
             <label> Modality Under </label>
             <input type="text" class="form-control" value="<?php echo $row_names['roa']; ?>" name="mod_under">
         </div>


     </div>

 </div>



 <?php
                 }
     }
         
     
     ?>




 <!-- ajax for select SOM in add medicine used -->


 <?php

if(isset($_REQUEST['id_content_formula'])){
		 
	
         include '../../../dbConnect.php';
                $id=$_REQUEST['id_content_formula'];
           
     
           
     //		selecting data from the table notes using prepaid statement
         
     $query_select_name= $con->prepare("SELECT sub_category FROM for___general WHERE id=?");
     $query_select_name->bind_param("i", $id);
     $query_select_name->execute();
             $result_names = $query_select_name->get_result();
             if($result_names->num_rows !=0) {
                 while($row_names = $result_names->fetch_assoc()) {
                       
      ?>


 <div class="well" style="background-color: #f9fcf9;  ">

     <div class="row">
         <div class="col-md-12">
             <label> S O M </label>
             <input type="text" class="form-control" value="<?php echo $row_names['sub_category']; ?>" name="mod_som">
         </div>


     </div>

 </div>



 <?php
                 }}else{

                 ?>

 <div class="well" style="background-color: #f9fcf9;  ">

     <div class="row">
         <div class="col-md-12">
             <label> S O M </label>
             <input type="text" class="form-control" name="mod_som">
         </div>


     </div>

 </div>

 <?php
     }}
         
     
     ?>




 <!-- ajax for show medicine used -->

 <?php

if(isset($_REQUEST['id_show_med_used'])){
    $ROOT_URI = 'http://localhost:8081/Admin/Diseases/';
	
         include '../../../dbConnect.php';
                  $id=$_REQUEST['id_show_med_used'];
           
      
// select for Formulas

$query_select_for___contents = $con->prepare("SELECT *,(
    SELECT name
    FROM for___general
    WHERE for___general.id=disease___modalities_medicin_used.type_id) AS FOR_NAME
    FROM disease___modalities_medicin_used
    INNER JOIN disease___notes ON disease___modalities_medicin_used.id= disease___notes.ref_id AND disease___notes.ref_tableName='disease___modalities_medicin_used' AND disease___notes.context='MODALITY MEDICINE USED' AND disease___modalities_medicin_used.mod_id=?  AND  disease___modalities_medicin_used.type=2 ORDER BY CASE WHEN disease___modalities_medicin_used.som_partused = 'Ayurveda' THEN '1'
              WHEN disease___modalities_medicin_used.som_partused = 'Homeopathy' THEN '2'
               WHEN disease___modalities_medicin_used.som_partused = 'Siddha' THEN '3'
                WHEN disease___modalities_medicin_used.som_partused = 'Unani' THEN '4'
                 WHEN disease___modalities_medicin_used.som_partused = 'Allopathic' THEN '5'
                  WHEN disease___modalities_medicin_used.som_partused = 'Traditional Chinese Medicine' THEN '6'
               WHEN disease___modalities_medicin_used.som_partused = 'Western Herbal Medicine' THEN '7'
               WHEN disease___modalities_medicin_used.som_partused = 'Other' THEN '7'
                WHEN disease___modalities_medicin_used.som_partused = '' THEN '7'
              ELSE disease___modalities_medicin_used.som_partused END ASC");
$query_select_for___contents->bind_param("i",$id);

$query_select_for___contents->execute();
$result_content = $query_select_for___contents->get_result();



  
// select for MANUAL

$query_select_for___manual_add = $con->prepare("SELECT *,(
    SELECT name
    FROM disease___modalities_medicin_used_names
    WHERE disease___modalities_medicin_used_names.id=disease___modalities_medicin_used.type_id) AS MANUAL_NAME
    FROM disease___modalities_medicin_used
    INNER JOIN disease___notes ON disease___modalities_medicin_used.id= disease___notes.ref_id AND disease___notes.ref_tableName='disease___modalities_medicin_used' AND disease___notes.context='MODALITY MEDICINE USED' AND disease___modalities_medicin_used.mod_id=? AND  disease___modalities_medicin_used.type=3");
$query_select_for___manual_add->bind_param("i",$id);
 
$query_select_for___manual_add->execute();
$result_content_manual = $query_select_for___manual_add->get_result();




// select for single drugs

$query_select_for___single_drug = $con->prepare("SELECT *,(
    SELECT drug_Name
    FROM drug___single_drug
    WHERE drug___single_drug.id=disease___modalities_medicin_used.type_id) AS drug_NAME
    FROM disease___modalities_medicin_used
    INNER JOIN disease___notes ON disease___modalities_medicin_used.id= disease___notes.ref_id AND disease___notes.ref_tableName='disease___modalities_medicin_used' AND disease___notes.context='MODALITY MEDICINE USED' AND disease___modalities_medicin_used.mod_id=? AND  disease___modalities_medicin_used.type=0");
$query_select_for___single_drug->bind_param("i",$id);
 
$query_select_for___single_drug->execute();
$result_single_drug = $query_select_for___single_drug->get_result();



// select for Suppliments

$query_select_for___suppliments= $con->prepare("SELECT *,(
    SELECT name
    FROM suppliments___general
    WHERE suppliments___general.id=disease___modalities_medicin_used.type_id) AS SUPPL_NAME,(
    SELECT category
    FROM suppliments___general
    WHERE suppliments___general.id=disease___modalities_medicin_used.type_id) AS SUPPL_CAT
    FROM disease___modalities_medicin_used
    INNER JOIN disease___notes ON disease___modalities_medicin_used.id= disease___notes.ref_id AND disease___notes.ref_tableName='disease___modalities_medicin_used' AND disease___notes.context='MODALITY MEDICINE USED' AND disease___modalities_medicin_used.mod_id=? AND disease___modalities_medicin_used.type=1");
$query_select_for___suppliments->bind_param("i",$id);
 
$query_select_for___suppliments->execute();
$result_supplimets = $query_select_for___suppliments->get_result();





          ?>
 <table class="table table-bordered  ">

     <thead class="text-success" bgcolor="#e0ffe0">
         <td width="5%" align="center"><b>SLNO</b></td>
         <th width="5%"><b>Medicine Used</b></th>
         <th width="5%"><b>SOM / PART USED</b></th>
         <th width="5%"><b>Dosage Form</b></th>
         <th width="5%"> <b>Dosage</b></th>
         <th><b>Notes</b></th>
         <th width="5%"><b>Notes</b></th>


     </thead>
     <tbody>


         <?php  $n=1; while($row_ref= $result_content->fetch_assoc()) {   ?>
         <tr>
             <td><?php echo $n++ ?></td>
             <td><b> <?php echo $row_ref['FOR_NAME']; ?></b></td>
             <td> <?php echo $row_ref['som_partused']; ?></td>
             <td> <?php echo $row_ref['dosage_under']; ?></td>
             <td> <?php echo $row_ref['dosage_som']; ?></td>
             <td>


                 <div class="row">

                     <div class="col-md-12">
                         <div class="col-md-6 mt-5" style="margin-top: 30px;">
                             <?php if($row_ref['photo']!=""){ ?>
                             <img src="<?php echo $ROOT_URI ?>/<?php echo $row_ref['photo']; ?>" width="50%">
                             <?php }else{
                echo ' <img src="'.  $ROOT_URI .'/images/No_Image.png" width="100%" style="border:solid">';
            } ?>
                             <br>
                             <p style="text-align:left;  "><?php echo $row_ref['photo_tag']; ?></p>
                         </div>

                         <h5><b>                             <?php echo $row_ref['heading']; ?></b>

                         </h5>
                         <p align="justify"><?php echo $row_ref['notes']; ?></p>
                     </div>

                 </div>
                 </div>


             </td>
             <td> <a onclick="edit_medicine_used(<?php echo $row_ref['ref_id']; ?>);"><i class="fa fa-edit"></i></a>
             <a onclick="return confirm('Are you sure?')"
                                href="../back_end/backend_modalities.php?del_id_med_sed=<?php echo $row_ref['ref_id']; ?>">
                                <i class='fa fa-trash' style='color:red; cursor: pointer; font-size:14px;'></i>

                            </a>
             </td>

         </tr>
         <?php } ?>


         <!-- section for manual added medicine used  -->


         <?php   while($row_ref= $result_content_manual->fetch_assoc()) {   ?>
         <tr>
             <td><?php echo $n++ ?></td>
             <td> <b><?php echo $row_ref['MANUAL_NAME']; ?></b></td>
             <td> <?php echo $row_ref['som_partused']; ?></td>
             <td> <?php echo $row_ref['dosage_under']; ?></td>
             <td> <?php echo $row_ref['dosage_som']; ?></td>
             <td>


                 <div class="row">

                     <div class="col-md-12">
                         <div class="col-md-6 mt-5" style="margin-top: 30px;">
                             <?php if($row_ref['photo']!=""){ ?>
                             <img src="<?php echo $ROOT_URI ?>/<?php echo $row_ref['photo']; ?>" width="50%">
                             <?php }else{
                echo ' <img src="'.  $ROOT_URI .'/images/No_Image.png" width="100%" style="border:solid">';
            } ?>
                             <br>
                             <p style="text-align:left;  "><?php echo $row_ref['photo_tag']; ?></p>
                         </div>

                         <h5>
                        <b>     <?php echo $row_ref['heading']; ?></b>
                         </h5>
                         <p align="justify"><?php echo $row_ref['notes']; ?></p>
                     </div>

                 </div>
                 </div>

             </td>
             <td> <a onclick="edit_medicine_used(<?php echo $row_ref['ref_id']; ?>);"><i class="fa fa-edit"></i></a>
             <a onclick="return confirm('Are you sure?')"
                                href="../back_end/backend_modalities.php?del_id_med_sed=<?php echo $row_ref['ref_id']; ?>">
                                <i class='fa fa-trash' style='color:red; cursor: pointer; font-size:14px;'></i>

                            </a>



         </tr>
         <?php } ?>

         <!-- section for Single Drug -->


         <?php    while($row_ref= $result_single_drug->fetch_assoc()) {   ?>
         <tr>
             <td><?php echo $n++ ?></td>
             <td> <b><?php echo $row_ref['drug_NAME']; ?></b></td>
             <td> <?php echo $row_ref['som_partused']; ?></td>
             <td> <?php echo $row_ref['dosage_under']; ?></td>
             <td> <?php echo $row_ref['dosage_som']; ?></td>
             <td>


                 <div class="row">

                     <div class="col-md-12">
                         <div class="col-md-6 mt-5" style="margin-top: 30px;">
                             <?php if($row_ref['photo']!=""){ ?>
                             <img src="<?php echo $ROOT_URI ?>/<?php echo $row_ref['photo']; ?>" width="50%">
                             <?php }else{
                echo ' <img src="'.  $ROOT_URI .'/images/No_Image.png" width="100%" style="border:solid">';
            } ?>
                             <br>
                             <p style="text-align:left;  "><?php echo $row_ref['photo_tag']; ?></p>
                         </div>

                         <h5>
                         <b>    <?php echo $row_ref['heading']; ?></b>
                         </h5>
                         <p align="justify"><?php echo $row_ref['notes']; ?></p>
                     </div>

                 </div>
                 </div>

             </td>
             <td> <a onclick="edit_medicine_used(<?php echo $row_ref['ref_id']; ?>);"><i class="fa fa-edit"></i></a>
             <a onclick="return confirm('Are you sure?')"
                                href="../back_end/backend_modalities.php?del_id_med_sed=<?php echo $row_ref['ref_id']; ?>">
                                <i class='fa fa-trash' style='color:red; cursor: pointer; font-size:14px;'></i>

                            </a>

                 <!-- suppliments -->
         </tr>
         <?php } ?>

         <?php   while($row_ref= $result_supplimets->fetch_assoc()) {   ?>
         <tr>
             <td><?php echo $n++ ?></td>
             <td><b> <?php echo $row_ref['SUPPL_NAME']; ?></b></td>
             <td> <?php echo $row_ref['SUPPL_CAT']; ?></td>
             <td> <?php echo $row_ref['dosage_under']; ?></td>
             <td> <?php echo $row_ref['dosage_som']; ?></td>
             <td>


                 <div class="row">

                     <div class="col-md-12">
                         <div class="col-md-6 mt-5" style="margin-top: 30px;">
                             <?php if($row_ref['photo']!=""){ ?>
                             <img src="<?php echo $ROOT_URI ?>/<?php echo $row_ref['photo']; ?>" width="50%">
                             <?php }else{
                echo ' <img src="'.  $ROOT_URI .'/images/No_Image.png" width="100%" style="border:solid">';
            } ?>
                             <br>
                             <p style="text-align:left;  "><?php echo $row_ref['photo_tag']; ?></p>
                         </div>

                         <h5>
                           <b>  <?php echo $row_ref['heading']; ?></b>
                         </h5>
                         <p align="justify"><?php echo $row_ref['notes']; ?></p>
                     </div>

                 </div>
                 </div>


             </td>
             <td> <a onclick="edit_medicine_used(<?php echo $row_ref['ref_id']; ?>);"><i class="fa fa-edit"></i></a>
             <a onclick="return confirm('Are you sure?')"
                                href="../back_end/backend_modalities.php?del_id_med_sed=<?php echo $row_ref['ref_id']; ?>">
                                <i class='fa fa-trash' style='color:red; cursor: pointer; font-size:14px;'></i>

                            </a>


         </tr>
         <?php } ?>
     </tbody>
 </table>

 <?php
                 
     }
         
    

 




// <!-- ajax for editing medicine used -->
 

if(isset($_REQUEST['id_edit_med_used'])){
		 
	
         include '../../../dbConnect.php';
                $id=$_REQUEST['id_edit_med_used'];
           
     

$query_select__mod_singl_drug= $con->prepare("SELECT DISTINCT drug_Name,id FROM drug___single_drug ");
$query_select__mod_singl_drug->execute();
$result__Name_mod_single_= $query_select__mod_singl_drug->get_result();


$query_select__mod_singl_supplim= $con->prepare("SELECT DISTINCT name,id FROM suppliments___general ");
$query_select__mod_singl_supplim->execute();
$result__Name_mod_suppl= $query_select__mod_singl_supplim->get_result();

$query_select__mod_singl_for= $con->prepare("SELECT DISTINCT name,id FROM for___general ");
$query_select__mod_singl_for->execute();
$result__Name_mod_for= $query_select__mod_singl_for->get_result();

            
$query_select_ = $con->prepare("SELECT * 
FROM `disease___modalities_medicin_used`
INNER JOIN disease___notes ON disease___notes.ref_id=disease___modalities_medicin_used.id
WHERE disease___modalities_medicin_used.id=? AND disease___notes.ref_tableName='disease___modalities_medicin_used' AND disease___notes.context='MODALITY MEDICINE USED'
 ");
$query_select_->bind_param("i",$id);
 
$query_select_->execute();
$result_singl = $query_select_->get_result();


$hidden_division_drug="display:none;";
$hidden_division_supplimets="display:none;";
$hidden_division_formula="display:none;";
$hidden_division_other="display:none;";

while($row_ref= $result_singl->fetch_assoc()) {          
    $type=    $row_ref['type'];


    // type
    if($type==0){
        $type_name='Single Drug';
        $hidden_division_drug="display:block;";
    }else if($type==1){
        $type_name='Supplement';
        $hidden_division_supplimets="display:block;";
    }else if($type==2){
        $type_name='Formula';
        $hidden_division_formula="display:block;";
    }else{
        $type_name='Other';
        $hidden_division_other="display:block;";
    }

      ?>
<input type="hidden" value="<?php echo $id; ?>" name="edit_id">

 <div class="well" style="background-color: #f9fcf9;">
     <div class="row">
         <div class="col-md-12">
             <div><br>
                 <label> Type </label>

                 <select name="type_content_edit" id="type" class="form-control"
                     onchange="getTypeDetails_edit(this.value)" required="">
                     <option value="<?php echo $type; ?>"><?php echo $type_name;  ?></option>
                     <option value="0">Single Drug</option>
                     <option value="1">Supplement</option>
                     <option value="2">Formula</option>
                     <option value="3">Other</option>
                 </select>

             </div>
         </div>

     </div>

 </div>
 <!-- single drug -->
 <div class="well" style="background-color: #f9fcf9;<?php echo $hidden_division_drug; ?>" id="single_drug_edit">
     <div class="row">
         <div class="col-md-6">
             <div><br>
                 <label> Single Drug </label>

                 <select class="form-control" name="select_for_mod_med_single_drug_edit">
                     <option value=" ">Select Single Drug</option>
                     <?php
												
                                                while($result_nme=mysqli_fetch_array($result__Name_mod_single_))
                                                {
                                                    $name=$result_nme['drug_Name'];
                                                 ?>

                     <option value="<?php echo $result_nme['id']; ?>">
                         <?php echo $name; ?>
                     </option>
                     <?php } ?>


                 </select>

             </div>
         </div>
         <div class="col-md-6">
             <label> Part Used</label>
             <input type="text" class="form-control" name="mod_part_used_edit">
         </div>
     </div>

 </div>
 <!-- Suppliments-->
 <div class="well" style="background-color: #f9fcf9; <?php echo $hidden_division_supplimets; ?>" id="suppliments_edit">
     <div class="row">
         <div class="col-md-12">
             <div><br>
                 <label>Suppliments</label>

                 <select class="form-control" name="select_for_mod_med_suppli_edit">
                     <option value=" ">Select Suppliments</option>
                     <?php
												
                                                while($result_nme=mysqli_fetch_array($result__Name_mod_suppl))
                                                {
                                                    $name=$result_nme['name'];
                                                 ?>

                     <option value="<?php echo $result_nme['id']; ?>">
                         <?php echo $name; ?>
                     </option>
                     <?php } ?>


                 </select>


             </div>
         </div>

     </div>

 </div>
 <!-- Formulas-->
 <div id="Formula_edit" style="  <?php echo $hidden_division_formula; ?>">
     <div class="well" style="background-color: #f9fcf9;  ">
         <div class="row">
             <div class="col-md-12">
                 <div><br>
                     <label>Formulas</label>

                     <select class="form-control" name="select_for_mod_med_form_edit"
                         onchange="change_formulas_edit(this.value)">
                         <option value=" ">Select Formulas</option>
                         <?php
												
                                                while($result_nme=mysqli_fetch_array($result__Name_mod_for))
                                                {
                                                    $name=$result_nme['name'];
                                                 ?>

                         <option value="<?php echo $result_nme['id']; ?>">
                             <?php echo $name; ?>
                         </option>
                         <?php } ?>


                     </select>

                 </div>
             </div>

         </div>

     </div>
     <div class="well" style="background-color: #f9fcf9;  " id="change_formulasSom_edit">
         <div class="row">
             <div class="col-md-12">
                 <label> S O M </label>
                 <input type="text" class="form-control" name="mod_som">
             </div>
         </div>
     </div>
 </div>
 <div class="well" style="background-color: #f9fcf9; <?php echo $hidden_division_other; ?> " id="change_other_edit">
     <div class="row">
         <div class="col-md-12">
             <label>Medicine Used </label>
             <input type="text" class="form-control" name="mod_med_used_edit">
             
         </div>
     </div>
 </div>
 <div class="well" style="background-color: #f9fcf9;  ">
     <div class="row">

         <div class="col-md-6">
             <label> Dosage Form </label>
             <input type="text" name="mod_dosage_under_edit" class="form-control" value="<?php echo $row_ref['dosage_under']; ?>">
         </div>
         <div class="col-md-6">
             <label> Dosage  </label>
             <input type="text" name="mod_som_dosag_edit" class="form-control"  value="<?php echo $row_ref['dosage_som']; ?>">
         </div>

     </div>
 </div>
 <?php include '../modal_edit_without_form.php';  ?>
 <?php
echo generate_names_modal($row_ref['heading'],$row_ref['notes'],$row_ref['link'],$row_ref['link_word'],$row_ref['photo'],$row_ref['photo_tag'],$row_ref['ref_id'],$row_ref['id']);
?>

 <?php
             
     }}
         
     
     ?>