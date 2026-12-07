<!-- php section -->
<?php
$query_select_natural_cnstrength = $con->prepare(" SELECT strength FROM `drug___single_drug` where id=?");
$query_select_natural_cnstrength->bind_param("i", $singleDrug_id);
$query_select_natural_cnstrength->execute();
$result_natural_cn_strength = $query_select_natural_cnstrength->get_result();




$query_select_natural_cn = $con->prepare(" SELECT *, if(heading = '' AND notes ='' AND photo ='../images/No_Image.png',0,1) AS NOTE_EXIST
FROM `drug___natural_content`
INNER JOIN notes ON notes.ref_id=drug___natural_content.id
WHERE drug___natural_content.single_drug_id=? AND notes.ref_tableName='drug___natural_content' AND notes.context='NATURAL CONTENT' AND drug___natural_content.`type`=0
ORDER BY drug___natural_content.type");
$query_select_natural_cn->bind_param("i", $singleDrug_id);
$query_select_natural_cn->execute();
$result_natural_cn_mn = $query_select_natural_cn->get_result();


$rwo_count = $result_natural_cn_mn->num_rows;

$query_select_natural_ = $con->prepare(" SELECT *, if(heading = '' AND notes ='' AND photo ='../images/No_Image.png',0,1) AS NOTE_EXIST
FROM `drug___natural_content`
INNER JOIN notes ON notes.ref_id=drug___natural_content.id
WHERE drug___natural_content.single_drug_id=? AND notes.ref_tableName='drug___natural_content' AND notes.context='NATURAL CONTENT' AND drug___natural_content.`type`=1
ORDER BY drug___natural_content.type");
$query_select_natural_->bind_param("i", $singleDrug_id);
$query_select_natural_->execute();
$result_natural_mpc = $query_select_natural_->get_result();
$rwo_count1 = $result_natural_mpc->num_rows;

// the general note above the table (decision record 0002, E14.2), selected as the Medical uses notes
$stmt_selct_natural_notes = $con->prepare("SELECT * FROM notes WHERE ref_tableName=? and ref_id=? and context=? order by heading DESC");
$natural_notes_table = "drug___natural_content";
$natural_notes_context = "NATURAL CONTENT NOTES";
$stmt_selct_natural_notes->bind_param("sis", $natural_notes_table, $singleDrug_id, $natural_notes_context);
$stmt_selct_natural_notes->execute();
$result_natural_notes = $stmt_selct_natural_notes->get_result();
?>

<!-- php section end -->

<div class="card" style="margin-top:-10px">
    <div class="row" style="padding-left:15px; padding-right:15px" id="natural">
    <div class="card-content col-md-12">
    <h3 class="title"><b>
                    <font color="green">Natural Contents</font>
                </b></h3>
            <h4 class="pull-right">
                <b>Strength</b> :
                <?php
	while($row_natural_cn_mnstrength= $result_natural_cn_strength->fetch_assoc()) { 
echo $row_natural_cn_mnstrength['strength'];
    }
?>

                 
            </h4>
        <div class="card-content col-md-12">
<?php // decision record 0002, E14.2: the general note, built as the Medical uses notes
$main_heading=""; while ($row_gen_notes = $result_natural_notes->fetch_assoc()) {
    if( $main_heading !=$row_gen_notes['heading']){ ?>

                        <h4><b>
                        <font color="green"><?php echo $row_gen_notes['heading']; ?></font>
                        </b></h4>

                        <?php  $main_heading=$row_gen_notes['heading']; } ?>
						<table class="table" width="100%" cellspacing="0" >
							<tbody>
								<tr>
									<td width="80%">
										<p align="justify"><?php if ($row_gen_notes['notes'] != "") { echo $row_gen_notes['notes']; } ?></p>
									</td>
<?php if($row_gen_notes['photo']!="../images/No_Image.png" && $row_gen_notes['photo']!=""){ ?>
    <td width="10%">
										<img src="<?php echo $ROOT_URI_IMG ?>/<?php echo $row_gen_notes['photo']; ?>" style="width:100px;" onclick="image_view(this,'<?php echo $row_gen_notes['photo_tag']; ?>');" />
                                        </td>
<?php } ?>

								</tr>
							</tbody>
						</table>
<?php } ?>
          
         




 <?php if($rwo_count!=0){ ?>
<table   class="table table-striped table-bordered data_table_" style="width:100%">
        <thead bgcolor="#e0ffe0">
            <tr>
            <td width="10%" align="center"><b>SLNO</b></td>
                    <th><b>Category - Subcategory</b></th>
                    <th><b>Nutrient / Phytochemical  </b></th>
                    <th><b>Parts Used</b></th>
                    <th><b>Range/Value</b></th>
                    <th width="5%" align="center"><b>Notes</b></th>
            </tr>
                 <tr bgcolor="#e0ffe0">
                        <td colspan=7><b>
                                <font color="green">Major Nutrients / Chemicals</font>
                            </b></td>
                    </tr>
        </thead>
        <tbody>
        
        <?php    $n=1; while($row_natural_cn_mn= $result_natural_cn_mn->fetch_assoc()) {   ?>
            <tr>
            <td><?php echo $n++ ?></td>
                        <td><?php echo $row_natural_cn_mn['category']; 
                            if($row_natural_cn_mn['category'] && $row_natural_cn_mn['sub_category']!=''){
                                echo "-";
                            }
                        
                        ;
                        if($row_natural_cn_mn['sub_category']!=''){
                           
                            echo $row_natural_cn_mn['sub_category'];
                        } 
                        ?>

                        </td>
                        <td><b><?php echo $row_natural_cn_mn['phyto_chemical']; ?></b></td>
                        <td><?php echo $row_natural_cn_mn['parts_used']; ?></td>
                        <td><?php echo $row_natural_cn_mn['range_of_value']; ?></td>
                        <td>
                          <?php if( $row_natural_cn_mn['NOTE_EXIST'] ==1 ){ ?>
                        <a onclick="open_notes_modal(<?php echo $row_natural_cn_mn['id']; ?>,'notes');"><i
                                    class="fa fa-sticky-note-o" aria-hidden="true"
                                    style='color:blue; cursor: pointer; font-size:15px;'></i>
                            </a>
                                <?php } ?>
                        </td>
            </tr>
        <?php } ?>
     
          
        </tbody>
   
    </table>
<hr>
                    <?php } ?>
<br>
 <?php if($rwo_count1!=0){ ?>
<table   class="table table-striped table-bordered data_table_" style="width:100%">
        <thead bgcolor="#e0ffe0">
            <tr>
            <td width="10%" align="center"><b>SLNO</b></td>
                    <th><b>Category - Subcategory</b></th>
                    <th><b>Nutrient / Phytochemical  </b></th>
                    <th><b>Parts Used</b></th>
                    <th><b>Range/Value</b></th>
                    <th width="5%" align="center"><b>Notes</b></th>
            </tr>
                 <tr bgcolor="#e0ffe0">
                        <td colspan=7><b>
                                <font color="green">Major Phyto Chemical</font>
                            </b></td>
                    </tr>
        </thead>
        <tbody>
        
        <?php   $n=1; while($row_natural_cn_mpc= $result_natural_mpc->fetch_assoc()) {   ?>
            <tr>
            <td><?php echo $n++ ?></td>
                        <td><?php echo $row_natural_cn_mpc['category']; 
                            if($row_natural_cn_mpc['category'] && $row_natural_cn_mpc['sub_category']!=''){
                                echo "-";
                            }
                        
                        ;
                        if($row_natural_cn_mpc['sub_category']!=''){
                           
                            echo $row_natural_cn_mpc['sub_category'];
                        } 
                        ?>

                        </td>
                        <td><b><?php echo $row_natural_cn_mpc['phyto_chemical']; ?></b></td>
                        <td><?php echo $row_natural_cn_mpc['parts_used']; ?></td>
                        <td><?php echo $row_natural_cn_mpc['range_of_value']; ?></td>
                        <td>
                         <?php if( $row_natural_cn_mpc['NOTE_EXIST'] ==1 ){ ?>
                        <a onclick="open_notes_modal(<?php echo $row_natural_cn_mpc['id']; ?>,'notes');"><i
                                    class="fa fa-sticky-note-o" aria-hidden="true"
                                    style='color:blue; cursor: pointer; font-size:15px;'></i>
                            </a>
                              <?php } ?>
                        </td>
            </tr>
        <?php } ?>
     
          
        </tbody>
   
    </table>

     <?php } ?>

        </div>
        </div>
       
    </div>
</div>
