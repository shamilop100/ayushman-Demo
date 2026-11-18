<!-- php section -->

<?php

$query_select_for___reference= $con->prepare("SELECT * FROM `for___references` where for_id=?");
$query_select_for___reference->bind_param("i", $formula_id);

 
$query_select_for___reference->execute();
$result_reference = $query_select_for___reference->get_result();






// select for contents detailes of drugs


$query_select_for___contents = $con->prepare("SELECT *,(SELECT drug_Name FROM drug___single_drug WHERE drug___single_drug.id=for___contents.content_id) AS DRUG_NAME,(SELECT legal_status FROM drug___legal_status WHERE drug___legal_status.id=for___contents.legal_status_id) AS LEGAL_STATUS
FROM for___contents
INNER JOIN for___notes ON for___contents.id= for___notes.ref_id AND for___notes.ref_tableName=? AND for___notes.context=? AND for___contents.for_id=? AND for___contents.type_of_contetnts=0");
$query_select_for___contents->bind_param("ssi",$for___contents,$SOURCES, $formula_id);

$for___contents="for___contents";
$SOURCES="CONTENTS FORMULA";
$query_select_for___contents->execute();
$result_content = $query_select_for___contents->get_result();


// select for contents detailes of Suppliments

$query_select_for___contents_suppl = $con->prepare("SELECT *,(SELECT name FROM suppliments___general WHERE suppliments___general.id=for___contents.content_id) AS SUPPLIMENT_NAME,(SELECT legal_status FROM suppliments___legal_status WHERE suppliments___legal_status.id=for___contents.legal_status_id) AS LEGAL_STATUS
FROM for___contents
INNER JOIN for___notes ON for___contents.id= for___notes.ref_id AND for___notes.ref_tableName=? AND for___notes.context=? AND for___contents.for_id=? AND for___contents.type_of_contetnts=1");
$query_select_for___contents_suppl->bind_param("ssi",$for___contents,$SOURCES, $formula_id);

$for___contents="for___contents";
$SOURCES="CONTENTS FORMULA";
$query_select_for___contents_suppl->execute();
$result_content_suppl = $query_select_for___contents_suppl->get_result();



// select for contents detailes of Suppliments

$query_select_for___contents_form = $con->prepare("SELECT *,(SELECT name FROM for___general WHERE for___general.id=for___contents.content_id) AS FORMULA_NAME,(SELECT legal_status FROM for___legal_status WHERE for___legal_status.id=for___contents.legal_status_id) AS LEGAL_STATUS
FROM for___contents
INNER JOIN for___notes ON for___contents.id= for___notes.ref_id AND for___notes.ref_tableName=? AND for___notes.context=? AND for___contents.for_id=? AND for___contents.type_of_contetnts=2");
$query_select_for___contents_form->bind_param("ssi",$for___contents,$SOURCES, $formula_id);

$for___contents="for___contents";
$SOURCES="CONTENTS FORMULA";
$query_select_for___contents_form->execute();
$result_content_formula = $query_select_for___contents_form->get_result();


?>


<div class="card" style="margin-top:-10px">
    <div class="row" style="padding-left:15px; padding-right:15px" id="Contents">
        <div class="card-content col-md-12">
            <h3 class="title"><b>
                    <font color="green">Contents</font>
                </b></h3>
           
            <div align="right"><b>Strength </b> : <?php echo $row_formula['strength_of_content']; ?></div>
            <br>
            <table width="100%">
                <tr bgcolor="#e0ffe0">
                    <td width="80%"><b>
                            <font color="black">Reference</font>
                        </b></td>
                    <td align="right"><a data-toggle="modal" data-target="#modal_addRef">
                            <i class='fa fa-plus' style='color:green ; cursor: pointer;'></i>

                        </a></td>
                </tr>
            </table>
            <table class="table table-bordered  ">

                <thead class="text-success" bgcolor="#e0ffe0">
                    <td width="5%" align="center"><b>SLNO</b></td>
                    <th><b>Name</b></th>
                    <th><b>Note</b></th>
                    <th><b>Action</b></th>



                </thead>
                <tbody>


                    <?php  $n=1; while($row_ref= $result_reference->fetch_assoc()) {   ?>
                    <tr>
                        <td><?php echo $n++ ?></td>
                        <td> <?php echo $row_ref['reference']; ?></td>
                        <td> <a onclick="open_moal_show_ref(<?php echo $row_ref['id']; ?>);"><i
                                    class="fa fa-sticky-note-o" aria-hidden="true"
                                    style='color:blue; cursor: pointer; font-size:15px;'></i>
                            </a></td>

                        <td> <a onclick="return confirm('Are you sure?')"
                                href="../back_end/backend_contents.php?del_id=<?php echo $row_ref['id']; ?>">
                                <i class='fa fa-trash' style='color:red; cursor: pointer; font-size:14px;'></i>

                            </a></td>
                    </tr>
                    <?php } ?>
                </tbody>
            </table>







            <br>

            <table class="table table-bordered">
                <thead class="text-success" bgcolor="#e0ffe0">
                    <td width="5%" align="center"><b>SLNO</b></td>
                    <th><b>Common Name</b></th>
                    <th><b>Other Names</b></th>
                    <th><b>Parts Used/Category</b></th>
                    <th><b> Forms Used</b></th>
                    <th><b> Quantity</b></th>
                    <th><b> Legal Status</b></th>
                    <th width="5%" align="center"><b>Notes</b></th>
                    <th width="5%" align="center"><b>Actions</b></th>
                </thead>
                <tbody>
                    <?php 
           
           $n=1;
           while($row_content= $result_content->fetch_assoc()) {  
               
           ?>
                    <tr>
                        <td><?php echo $n++ ?></td>
                        <td><b><?php  echo $row_content['DRUG_NAME'];  ?> </b></td>
                        <td align="center"><a
                                onclick="open_notes_names(<?php  echo $row_content['type_of_contetnts'];  ?>,<?php  echo $row_content['content_id'];  ?>);"><i
                                    class="fa fa-eye"></i></a></td>
                        <td><?php echo $row_content['part_used_category']; ?></td>
                        <td><?php echo $row_content['form_used']; ?></td>
                        <td><?php echo $row_content['quantity']; ?></td>
                        <td><?php echo $row_content['LEGAL_STATUS'];   ?></td>


                        <td><a onclick="open_notes_modal(<?php echo $row_content['id']; ?>,'for___notes');"><i
                                    class="fa fa-sticky-note-o" aria-hidden="true"
                                    style='color:blue; cursor: pointer; font-size:15px;'></i>
                            </a>
                        </td>
                        <td>
                            <a onclick="edit_content(<?php echo $row_content['ref_id']; ?>,0);">
                                <i class='fa fa-edit' style='color:black; cursor: pointer; font-size:12px;'></i>

                            </a>
                            <a onclick="return confirm('Are you sure?')"
                                href="../back_end/backend_contents.php?del_id_contents=<?php echo $row_content['ref_id']; ?>">
                                <i class='fa fa-trash' style='color:red; cursor: pointer; font-size:14px;'></i>

                            </a></td>
                    </tr>


                    <?php }  
                    
                    while($row_content_suppl= $result_content_suppl->fetch_assoc()) {  
                    ?>

                    <tr>
                        <td><?php echo $n++ ?></td>
                        <td><b><?php  echo $row_content_suppl['SUPPLIMENT_NAME'];  ?> </b></td>
                        <td align="center"><a
                                onclick="open_notes_names(<?php  echo $row_content_suppl['type_of_contetnts'];  ?>,<?php  echo $row_content_suppl['content_id'];  ?>);"><i
                                    class="fa fa-eye"></i></a></td>
                        <td><?php echo $row_content_suppl['part_used_category']; ?></td>
                        <td><?php echo $row_content_suppl['form_used']; ?></td>
                        <td><?php echo $row_content_suppl['quantity']; ?></td>
                        <td><?php echo $row_content_suppl['LEGAL_STATUS'];   ?></td>


                        <td><a onclick="open_notes_modal(<?php echo $row_content_suppl['id']; ?>,'for___notes');"><i
                                    class="fa fa-sticky-note-o" aria-hidden="true"
                                    style='color:blue; cursor: pointer; font-size:15px;'></i>
                            </a>
                        </td>
                        <td>
                            <a onclick="edit_content(<?php echo $row_content_suppl['ref_id']; ?>,1);">
                                <i class='fa fa-edit' style='color:black; cursor: pointer; font-size:12px;'></i>

                            </a>
                            <a onclick="return confirm('Are you sure?')"
                                href="../back_end/backend_contents.php?del_id_contents=<?php echo $row_content_suppl['ref_id']; ?>">
                                <i class='fa fa-trash' style='color:red; cursor: pointer; font-size:14px;'></i>

                            </a></td>
                    </tr>


                    <?php }    while($row_content_formula= $result_content_formula->fetch_assoc()) { ?>

                    <tr>
                        <td><?php echo $n++ ?></td>
                        <td><b><?php  echo $row_content_formula['FORMULA_NAME'];  ?> </b></td>
                        <td align="center"><a
                                onclick="open_notes_names(<?php  echo $row_content_formula['type_of_contetnts'];  ?>,<?php  echo $row_content_formula['content_id'];  ?>);"><i
                                    class="fa fa-eye"></i></a></td>
                        <td><?php echo $row_content_formula['part_used_category']; ?></td>
                        <td><?php echo $row_content_formula['form_used']; ?></td>
                        <td><?php echo $row_content_formula['quantity']; ?></td>
                        <td><?php echo $row_content_formula['LEGAL_STATUS'];   ?></td>


                        <td><a onclick="open_notes_modal(<?php echo $row_content_formula['id']; ?>,'for___notes');"><i
                                    class="fa fa-sticky-note-o" aria-hidden="true"
                                    style='color:blue; cursor: pointer; font-size:15px;'></i>
                            </a>
                        </td>
                        <td>
                            <a onclick="edit_content(<?php echo $row_content_formula['ref_id']; ?>,2);">
                                <i class='fa fa-edit' style='color:black; cursor: pointer; font-size:12px;'></i>

                            </a>
                            <a onclick="return confirm('Are you sure?')"
                                href="../back_end/backend_contents.php?del_id_contents=<?php echo $row_content_formula['ref_id']; ?>">
                                <i class='fa fa-trash' style='color:red; cursor: pointer; font-size:14px;'></i>

                            </a></td>
                    </tr>

                    <?php } ?>
                </tbody>
            </table>

        </div>
        <div class="row" style="padding-left:15px; padding-right:65px; float: right; ">
            <div class="card-content col-md-12">

                <a>

                    <button type="submit" data-toggle="modal" data-toggle="modal" data-target="#modalAdd_condent"
                        class=" btn btn-success pull-right"><i class="material-icons ">add</i> Add
                        Contents</button>
                </a>
            </div>
        </div>
    </div>
</div>