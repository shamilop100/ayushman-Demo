<!-- php section -->
<?php

$query_select_for___lab_values= $con->prepare("SELECT *,(
    SELECT `name`
    FROM `for___general`
    WHERE id=MAIN.dis_id) NAME_DRUG
    FROM (
    SELECT *
    FROM (
    SELECT main_heading AS MAIN_HEAD, id AS MIAN_ID, dis_id AS DIS_ID_MAIN
    FROM `disease___differential_diagnosis`) AS SIGN
    INNER JOIN
    (
    SELECT *
    FROM disease___differential_diagnosis_description) AS DISCRIPTION ON DISCRIPTION.sign_id=SIGN.MIAN_ID
    ) AS MAIN
    INNER JOIN
    (
    SELECT *
    FROM disease___notes) AS NOTES ON NOTES.ref_id=MAIN.id
    WHERE MAIN.DIS_ID=? AND NOTES.ref_tableName=? AND NOTES.context=?
    ORDER BY MAIN.MIAN_ID,NOTES.heading,NOTES.id");
 
$query_select_for___lab_values->bind_param("iss", $Diseases_id,$ref_table___labVall,$context_labVall);
$ref_table___labVall="disease___differential_diagnosis";
$context_labVall="DEFFERENTIAL DIAGNOSIS";
$query_select_for___lab_values->execute();
$result_lab_values = $query_select_for___lab_values->get_result();
?>

<!-- php section end -->



<div class="card" style="margin-top:-10px">
    <div class="row" style="padding-left:15px; padding-right:15px" id="differential">
        <div class="card-content col-md-12">
            <h3 class="title"><b>
                    <font color="green">Differential
                        Diagnosis</font>
                </b></h3>

            <table class="table table-bordered">
                <thead class="text-success" bgcolor="#e0ffe0">
                    <td width="10%" align="center"><b>SLNO</b></td>
                    <th><b>Differential
                        Diagnosis</b></th>



                    <th width="5%" align="center"><b>Notes</b></th>
                    <th width="5%" align="center"><b>Actions</b></th>
                </thead>
                <tbody>

                    <?php 
                 $main_heading="";
                 $sub_heading="";
              
                $n=1;
                while($row_lab_values= $result_lab_values->fetch_assoc()) {  
                 
                            if($row_lab_values['MAIN_HEAD']!=$main_heading){
                                $main_heading=$row_lab_values['MAIN_HEAD'];
                                $sub_heading="";
                               $n=1;
                        
                       
                    ?>


                    <tr bgcolor="#e0ffe0">
                        <td colspan=8><b>
                        <span style="font-size: 18px; margin-left: 10px;"><?php echo $main_heading; ?></span>
                               
                            </b></td>
                    </tr>

                  

                    <?php }?>
                    <?php
 if($row_lab_values['heading']!=$sub_heading){
    $sub_heading=$row_lab_values['heading'];
    $n=1;
                    ?>
                    <tr bgcolor="#e0ffe0">
                        <td colspan=8><b>
                                <font color="green"><?php echo $sub_heading; ?></font>
                            </b></td>
                    </tr>
 <?php } ?>
                    <tr>
                        <td><?php echo $n++ ?></td>
                        <td><?php echo $row_lab_values['description']; ?></td>



                        <td><a onclick="open_notes_modal(<?php echo $row_lab_values['id']; ?>,'disease___notes');"><i
                                    class="fa fa-sticky-note-o" aria-hidden="true"
                                    style='color:blue; cursor: pointer; font-size:15px;'></i>
                            </a>
                        </td>
                        <td>
                            <a
                                onclick="edit_notes_with_main_head(<?php echo $row_lab_values['id']; ?>,'modalEdit_deffrence','Defferential_diagnosis');">
                                <i class='fa fa-edit' style='color:black; cursor: pointer; font-size:12px;'></i>

                            </a>
                            <a onclick="return confirm('Are you sure?')"
                                href="../back_end/backend_defferential_diagnosis.php?del_id=<?php echo $row_lab_values['ref_id']; ?>">
                                <i class='fa fa-trash' style='color:red; cursor: pointer; font-size:14px;'></i>

                            </a></td>
                    </tr>

                    <?php } ?>
            </table>
        </div>
        <div class="row" style="padding-left:15px; padding-right:65px; float: right; ">
            <div class="card-content col-md-12">

                <a>

                    <button type="submit" data-toggle="modal" data-toggle="modal" data-target="#modalAdd_deffrent"
                        class="open-AddBookDialog btn btn-success pull-right"><i class="material-icons ">add</i> Add
                        Differential
                        Diagnosis</button>
                </a>
            </div>
        </div>
    </div>
</div>