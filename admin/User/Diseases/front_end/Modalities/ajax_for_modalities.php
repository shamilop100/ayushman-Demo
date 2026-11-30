 <!-- ajax for show medicine used -->

 <?php

if(isset($_REQUEST['id_show_med_used'])){
   $ROOT_URI = 'http://localhost/FRZ_PROJECTS/7%20.%20AYUSHMAN%20NEW/MRK%2010.1/Admin/Diseases/';
	
         include '../../../../dbConnect.php';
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
    INNER JOIN disease___notes ON disease___modalities_medicin_used.id= disease___notes.ref_id AND disease___notes.ref_tableName='disease___modalities_medicin_used' AND disease___notes.context='MODALITY MEDICINE USED' AND disease___modalities_medicin_used.mod_id=? AND  disease___modalities_medicin_used.type=0 AND disease___modalities_medicin_used.type_id IN (SELECT id FROM drug___single_drug WHERE demo_hidden = 0)");
$query_select_for___single_drug->bind_param("i",$id);
 
$query_select_for___single_drug->execute();
$result_single_drug = $query_select_for___single_drug->get_result();



// select for Suppliments

$query_select_for___suppliments= $con->prepare("SELECT *,(
    SELECT name
    FROM suppliments___general
    WHERE suppliments___general.id=disease___modalities_medicin_used.type_id) AS SUPPL_NAME
    ,(
    SELECT category
    FROM suppliments___general
    WHERE suppliments___general.id=disease___modalities_medicin_used.type_id) AS SUPPL_CAT
    FROM disease___modalities_medicin_used
    INNER JOIN disease___notes ON disease___modalities_medicin_used.id= disease___notes.ref_id AND disease___notes.ref_tableName='disease___modalities_medicin_used' AND disease___notes.context='MODALITY MEDICINE USED' AND disease___modalities_medicin_used.mod_id=? AND  disease___modalities_medicin_used.type=1");
$query_select_for___suppliments->bind_param("i",$id);
 
$query_select_for___suppliments->execute();
$result_supplimets = $query_select_for___suppliments->get_result();





          ?>
 <table class="table table-bordered  ">

     <thead class="text-success" bgcolor="#e0ffe0">
         <td width="5%" align="center"><b>SLNO</b></td>
         <th width="5%"><b>Medicine Used</b></th>
         <th width="5%"><b>SOM / PART USED / CATEGORY</b></th>
         <th width="5%"><b>Dosage Form</b></th>
         <th width="5%"> <b>Dosage</b></th>
         <th><b>Notes</b></th>



     </thead>
     <tbody>


         <?php  $n=1; while($row_ref= $result_content->fetch_assoc()) {   ?>
         <tr>
             <td><?php echo $n++ ?></td>
             <td> <b><?php echo $row_ref['FOR_NAME']; ?></b></td>
             <td> <?php echo $row_ref['som_partused']; ?></td>
             <td> <?php echo $row_ref['dosage_under']; ?></td>
             <td> <?php echo $row_ref['dosage_som']; ?></td>
             <td>


                 <div class="row">

                     <div class="col-md-12">

                         <?php if($row_ref['photo']!="" && $row_ref['photo']!="../images/No_Image.png"){ ?>
                         <div class="col-md-6 mt-5" style="margin-top: 30px;">
                             <img src="<?php echo $ROOT_URI ?>/<?php echo $row_ref['photo']; ?>" width="50%">
                             <br>
                             <p style="text-align:left;  "><?php echo $row_ref['photo_tag']; ?></p>
                         </div>
                         <?php }else{
                echo '';
            } ?>


                         <h5>
                             <b> <?php echo $row_ref['heading']; ?></b>

                         </h5>
                         <p align="justify"><?php echo $row_ref['notes']; ?></p>
                     </div>

                 </div>
                 </div>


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

                         <?php if($row_ref['photo']!="" && $row_ref['photo']!="../images/No_Image.png"){ ?>
                         <div class="col-md-6 mt-5" style="margin-top: 30px;">
                             <img src="<?php echo $ROOT_URI ?>/<?php echo $row_ref['photo']; ?>" width="50%">

                             <br>
                             <p style="text-align:left;  "><?php echo $row_ref['photo_tag']; ?></p>
                         </div>
                         <?php }else{
                echo ' ';
            } ?>
                         <h5>
                         <b>
                             <?php echo $row_ref['heading']; ?></b>
                         </h5>
                         <p align="justify"><?php echo $row_ref['notes']; ?></p>
                     </div>

                 </div>
                 </div>

             </td>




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

                         <?php if($row_ref['photo']!="" && $row_ref['photo']!="../images/No_Image.png"){ ?>
                         <div class="col-md-6 mt-5" style="margin-top: 30px;">
                             <img src="<?php echo $ROOT_URI ?>/<?php echo $row_ref['photo']; ?>" width="50%">

                             <br>
                             <p style="text-align:left;  "><?php echo $row_ref['photo_tag']; ?></p>
                         </div>
                         <?php }else{
                echo ' ';
            } ?>
                         <h5>
                           <b>  <?php echo $row_ref['heading']; ?></b>
                         </h5>
                         <p align="justify"><?php echo $row_ref['notes']; ?></p>
                     </div>

                 </div>
                 </div>

             </td>


             <!-- suppliments -->
         </tr>
         <?php } ?>

         <?php   while($row_ref= $result_supplimets->fetch_assoc()) {   ?>
         <tr>
             <td><?php echo $n++ ?></td>
             <td> <b><?php echo $row_ref['SUPPL_NAME']; ?></b></td>
             <td> <?php echo $row_ref['SUPPL_CAT']; ?></td>
             <td> <?php echo $row_ref['dosage_under']; ?></td>
             <td> <?php echo $row_ref['dosage_som']; ?></td>
             <td>


                 <div class="row">

                     <div class="col-md-12">

                         <?php if($row_ref['photo']!="" && $row_ref['photo']!="../images/No_Image.png"){ ?>
                         <div class="col-md-6 mt-5" style="margin-top: 30px;">
                             <img src="<?php echo $ROOT_URI ?>/<?php echo $row_ref['photo']; ?>" width="50%">

                             <br>
                             <p style="text-align:left;  "><?php echo $row_ref['photo_tag']; ?></p>
                         </div>
                         <?php }else{
                echo ' ';
            } ?>
                         <h5>
                        <b>     <?php echo $row_ref['heading']; ?></b>
                         </h5>
                         <p align="justify"><?php echo $row_ref['notes']; ?></p>
                     </div>

                 </div>
                 </div>


             </td>



         </tr>
         <?php } ?>
     </tbody>
 </table>

 <?php
                 
     }
         
    

 

 