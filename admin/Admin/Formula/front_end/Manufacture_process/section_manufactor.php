 
       <?php

$stmt_selct_general_notes = $con->prepare("SELECT * FROM for___notes WHERE ref_tableName=? and ref_id=? and context=?");
$stmt_selct_general_notes->bind_param("sis", $ref_table_name, $formula_id, $context);

$ref_table_name = "for___contents";
$context = "MANUFACTURING PROCESS";

$stmt_selct_general_notes->execute();
$result_gen_notes = $stmt_selct_general_notes->get_result()
?>


<div class="card" style="margin-top:-10px">
    <div class="row" style="padding-left:15px; padding-right:15px" id="manufacture">
        <div class="card-content col-md-12">
            <h3 class="title"><b>
                    <font color="green">Manufacturing Process</font>
                </b></h3>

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

                                <td width="10%">

                                    <img src="<?php echo $row_gen_notes['photo']; ?>" style="width:100px;" />
                                    <?php $note_id = $row_gen_notes['id'];?>
                                </td>

                                <td width="10%"><a onclick="edit_note_modal(<?php echo $row_gen_notes['id']; ?>,'Manufacture_process');">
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
        <div class="row" style="padding-left:15px; padding-right:65px; float: right; ">
            <div class="card-content col-md-12">

                <a>

                <button type="submit" data-toggle="modal" data-toggle="modal"
                            data-target="#modalAdd_description_manufactor" class="open-AddBookDialog btn btn-success pull-right"><i
                                class="material-icons ">add</i> Add Manufacturing Process</button>
                </a>
                   <!--	  add Notes / Description   -->

                   <?php 
					
					echo create_modal_code_suppliments("modalAdd_description_manufactor", $formula_id ,"for___contents","MANUFACTURING PROCESS","Manufacture_process"); ?>

                    <!--	 add Notes / Description end  -->
            </div>
        </div>
    </div>
</div>