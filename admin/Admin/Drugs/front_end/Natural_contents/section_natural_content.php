<!-- php section -->
<?php
$query_select_natural_cnstrength = $con->prepare(" SELECT strength FROM `drug___single_drug` where id=?");
$query_select_natural_cnstrength->bind_param("i", $singleDrug_id);
$query_select_natural_cnstrength->execute();
$result_natural_cn_strength = $query_select_natural_cnstrength->get_result();




$query_select_natural_cn = $con->prepare(" SELECT * FROM `drug___natural_content`  INNER JOIN notes on notes.ref_id=drug___natural_content.id  WHERE drug___natural_content.single_drug_id=? AND notes.ref_tableName='drug___natural_content' AND notes.context='NATURAL CONTENT' order by drug___natural_content.type,drug___natural_content.id");
$query_select_natural_cn->bind_param("i", $singleDrug_id);
$query_select_natural_cn->execute();
$result_natural_cn = $query_select_natural_cn->get_result();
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
	while($row_natural_cn_strength= $result_natural_cn_strength->fetch_assoc()) { 
echo $row_natural_cn_strength['strength'];
    }
?>

                <a data-toggle="modal" data-target="#modalAdd_strength_ntContent">
                    <i class='fa fa-plus' style='color:green ; cursor: pointer;'></i>

                </a>
            </h4>
            <table class="table table-bordered">
                <thead class="text-success" bgcolor="#e0ffe0" bgcolor="#e0ffe0">
                    <td  width="10%" align="center"><b>SLNO</b></td>
                    <th><b>Category - Subcategory</b></th>
                    <th><b>Nutrient / Phytochemical </b></th>
                    <th><b>Parts Used</b></th>
                    <th><b>Range/Value</b></th>
                    <th width="5%" align="center"><b>Notes</b></th>
                    <th width="5%" align="center"><b>Actions</b></th>
                </thead>
                <tbody>
                    <tr bgcolor="#e0ffe0">
                        <td colspan=7><b>
                                <font color="green">Major Nutrients / Chemicals</font>
                            </b></td>
                    </tr>
                    <?php 
                $ref_data=0;
                $n=1;
                while($row_natural_cn_= $result_natural_cn->fetch_assoc()) {  
                    
                    if($row_natural_cn_['type']!=$ref_data){
                        $ref_data=$row_natural_cn_['type'];
                        $n=1;
                    ?>


                    <tr bgcolor="#e0ffe0">
                        <td colspan=7><b>
                                <font color="green">Major Phyto Chemical</font>
                            </b></td>
                    </tr>

                    <?php }  ?>
                    <tr>
                        <td><?php echo $n++ ?></td>
                        <td><?php echo $row_natural_cn_['category']; 
                            if($row_natural_cn_['category'] && $row_natural_cn_['sub_category']!=''){
                                echo "-";
                            }
                        
                        ;
                        if($row_natural_cn_['sub_category']!=''){
                           
                            echo $row_natural_cn_['sub_category'];
                        } 
                        ?>

                        </td>
                        <td><b><?php echo $row_natural_cn_['phyto_chemical']; ?></b></td>
                        <td><?php echo $row_natural_cn_['parts_used']; ?></td>
                        <td><?php echo $row_natural_cn_['range_of_value']; ?></td>
                        <td><a onclick="open_notes_modal(<?php echo $row_natural_cn_['id']; ?>,'notes');"><i
                                    class="fa fa-sticky-note-o" aria-hidden="true"
                                    style='color:blue; cursor: pointer; font-size:15px;'></i>
                            </a>
                        </td>
                        <td>
                            <a
                                onclick="edit_note_modalwithout_form(<?php echo $row_natural_cn_['ref_id']; ?>,'modalEdit_natural_contentDetailes','Natural_contents');">
                                <i class='fa fa-edit' style='color:black; cursor: pointer; font-size:12px;'></i>

                            </a>
                            <a onclick="return confirm('Are you sure?')"
                                href="../back_end/backend_natural_content.php?del_id=<?php echo $row_natural_cn_['ref_id']; ?>">
                                <i class='fa fa-trash' style='color:red; cursor: pointer; font-size:14px;'></i>

                            </a></td>
                    </tr>

                    <?php } ?>
            </table>
        </div>
        <div class="row" style="padding-left:15px; padding-right:65px; float: right; ">
            <div class="card-content col-md-12">

                <a>

                    <button type="submit" data-toggle="modal" data-toggle="modal"
                        data-target="#modalAdd_natural_content" class=" btn btn-success pull-right"><i
                            class="material-icons ">add</i> Add
                        Natural Content</button>
                </a>
            </div>
        </div>
    </div>
</div>