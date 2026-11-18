<!-- php -->
<?php
$query_select_nutritional = $con->prepare("SELECT * FROM for___nurtitional_fact   INNER JOIN for___notes ON for___nurtitional_fact.id= for___notes.ref_id AND for___notes.ref_tableName=?  AND for___notes.context=? AND for___nurtitional_fact.for_id=? order by for___nurtitional_fact.type");
$query_select_nutritional->bind_param("ssi", $for___nutri,$context,$formula_id);
$for___nutri="for___nurtitional_fact";
$context="NUTRITIONAL FACT";
$query_select_nutritional->execute();
$result_nutritional= $query_select_nutritional->get_result();
?>

<!-- php section end -->


<div class="card" style="margin-top:-10px">
    <div class="row" style="padding-left:15px; padding-right:15px" id="Nutrision">
        <div class="card-content col-md-12">
            <h3 class="title"><b>
                    <font color="green">Nutritional Fact</font>
                </b></h3>
            <div align="right"><b>Strength </b> : <?php echo $row_formula['strength_nutrision']; ?></div>
            <br>
            <table class="table table-bordered">
                <thead class="text-success" bgcolor="#e0ffe0">
                    <td width="5%" align="center"><b>SLNO</b></td>
                    <th><b>Category - Subcategory</b></th>
                    <th><b>Nutrient / Phytochemical </b></th>
                    <th><b>Range/Value</b></th>

                    <th><b>Notes</b></th>
                    <th><b>Actions</b></th>

                </thead>
                <tbody>

                    <tr bgcolor="#e0ffe0">
                        <td colspan=12><b>
                                <font color="green">Major Nutrients</font>
                            </b></td>
                    </tr>
                    <?php 
                $ref_data=0;
                $n=1;
                
                while($row_nutrition= $result_nutritional->fetch_assoc()) {  
                   
                    if($row_nutrition['type']!=$ref_data){
                         $ref_data=$row_nutrition['type'];
                        $n=1;
                    ?>
                    <tr bgcolor="#e0ffe0">
                        <td colspan=12><b>
                                <font color="green">Major Phyto Chemical</font>
                            </b></td>
                    </tr>

                    <?php }  ?>
                    <tr>
                        <td><?php echo $n++ ?></td>

                        <td><?php echo $row_nutrition['category'];   if($row_nutrition['sub_category'])echo "-"; echo $row_nutrition['sub_category']; ?>
                        </td>
                        <td><b><?php echo $row_nutrition['phytochemical']; ?> </b></td>
                        <td><?php echo $row_nutrition['value']; ?></td>

                        <td><a onclick="open_notes_modal(<?php echo $row_nutrition['id']; ?>,'for___notes');"><i
                                    class="fa fa-sticky-note-o" aria-hidden="true"
                                    style='color:blue; cursor: pointer; font-size:15px;'></i>
                            </a>
                        </td>
                        <td>
                            <a
                                onclick="edit_note_modalwithout_form(<?php echo $row_nutrition['ref_id']; ?>,'modalEdit_nutrisional','Nutritional_Fact');">
                                <i class='fa fa-edit' style='color:black; cursor: pointer; font-size:12px;'></i>

                            </a>
                            <a onclick="return confirm('Are you sure?')"
                                href="../back_end/backend_nutrision.php?del_id=<?php echo $row_nutrition['ref_id']; ?>">
                                <i class='fa fa-trash' style='color:red; cursor: pointer; font-size:14px;'></i>

                            </a>
                        </td>

                    </tr>
                    <?php } ?>
                </tbody>
            </table>
        </div>
        <div class="row" style="padding-left:15px; padding-right:65px; float: right; ">
            <div class="card-content col-md-12">

                <a>

                    <button type="submit" data-toggle="modal" data-toggle="modal"
                        data-target="#modalAdd_nutritional_fact" class=" btn btn-success pull-right"><i
                            class="material-icons ">add</i> Add
                        Nutritional Fact</button>
                </a>
            </div>
        </div>
    </div>
    <!--			php for selecting the MEDICAL USES notes of drugs-->

    <?php

$stmt_selct_general_notes = $con->prepare("SELECT * FROM for___notes WHERE ref_tableName=? and ref_id=? and context=?");
$stmt_selct_general_notes->bind_param("sis", $ref_table_name, $formula_id, $context);

$ref_table_name = "for___nurtitional_fact";
$context = "NUTRITIONAL FACT NOTES";

$stmt_selct_general_notes->execute();
$result_gen_notes = $stmt_selct_general_notes->get_result();
  $numberofrows = $result_gen_notes->num_rows;
?>
    <!--			php for selecting the MEDICAL USES notes of drugs end-->
    <div class="row" style="padding-left:15px; padding-right:15px">

        <div class="card-content col-md-12">
            <?php if($numberofrows!=0){ ?>
            <h3 class="title"><b>
                    <font color="green">Nutritional Fact Notes</font>
                </b></h3>
            <?php } ?>
            <?php while ($row_gen_notes = $result_gen_notes->fetch_assoc()) {?>
            <font color="green"><b><?php echo $row_gen_notes['heading']; ?> </b></font>
            <?php

    $description = $row_gen_notes['notes'];
 
    
    ?>
            <table class="table" id="dataTable" width="100%" cellspacing="0">
                <tbody>
                    <tr>
                        <td width="80%">
                            <p align="justify"><?php if ($description != "") {
        echo $description ;
    }?></p>
                        </td>
                        <?php if($row_gen_notes['photo']!="../images/No_Image.png"){ ?>
                        <td width="10%">

                            <img src="<?php echo $row_gen_notes['photo']; ?>" style="width:100px;" />
                            <?php $note_id = $row_gen_notes['id'];?>
                        </td>
                        <?php } ?>

                        <td width="10%"><a
                                onclick="edit_note_modal(<?php echo $row_gen_notes['id']; ?>,'Nutritional_Fact');">
                                <i class='fa fa-edit' style='color:green; cursor: pointer;'></i>

                            </a>

                            <a onclick="return confirm('Are you sure?');"
                                href="../back_end/notes_modal_for.php?del_id_notes_gen=<?php echo $row_gen_notes['id']; ?>">
                                <i class='fa fa-trash' style='color:green; color:red '></i>

                            </a>
                        </td>
                    </tr>
                </tbody>
            </table>
            <p><?php }
?></p>


        </div>
    </div>
    <!--			 selecting the general notes of drugs end-->
    <div class="row" style="padding-left:15px; padding-right:65px; float: right; ">
        <div class="card-content col-md-12">

            <a>

                <button type="submit" data-toggle="modal" data-toggle="modal"
                    data-target="#modalAdd_description_nutrision"
                    class="open-AddBookDialog btn btn-success pull-right"><i class="material-icons ">add</i> Add
                    Description</button>
            </a>
            <!--	  add Notes / Description   -->

            <?php 
					
					echo create_modal_code_suppliments("modalAdd_description_nutrision", $formula_id ,"for___nurtitional_fact","NUTRITIONAL FACT NOTES","Nutritional_Fact"); ?>

            <!--	 add Notes / Description end  -->
        </div>
    </div>
</div>