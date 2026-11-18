<div class="card" style="margin-top:-10px">
    <div class="row" style="padding-left:15px; padding-right:15px" id="dosage">
        <div class="card-content col-md-12">
            <h3 class="title"><b>
                    <font color="green">Dosage Forms</font>
                </b> </h3>





            <table class="table table-bordered data_table_" style="width:100%">
                <thead class="text-success" bgcolor="#e0ffe0">
                    <th><strong>SLNO</strong></th>
                    <th><strong>Part Used</strong></th>
                    <th><strong>Common Name</strong></th>
                    <th><strong>Brand Name</strong></th>
                    <th><strong>Content Specification</strong></th>
                    <th><strong>Company</strong></th>
                    <th><strong>Dosage Form</strong></th>
                    <th><strong>Form Used Inside</strong></th>
                    <th><strong>ROA</strong></th>
                    <th><strong>Dosage</strong></th>
                    <th><strong>Uses</strong></th>
                    <th><strong>Notes</strong></th>

                </thead>
                <tbody>

                    <?php 
              
                $n=1;
                while($row_food_form_used= $result_dosage_form->fetch_assoc()) {  
                    
                ?>
                    <tr>
                        <td><?php echo $n++ ?></td>
                        <td><?php echo $row_food_form_used['NAME_DRUG'];     ?> </td>
                        <td><?php echo $row_food_form_used['part_used']; ?></td>
                        <td><?php echo $row_food_form_used['brand_name']; ?></td>
                        <td><?php echo $row_food_form_used['content_specification']; ?></td>
                        <td><?php echo $row_food_form_used['company']; ?></td>
                        <td><b><?php echo $row_food_form_used['dosage_form'];     ?></b> </td>
                        <td><?php echo $row_food_form_used['form_used_inside']; ?></td>
                        <td><?php echo $row_food_form_used['roa']; ?></td>
                        <td><?php echo $row_food_form_used['dosage']; ?></td>
                        <td><?php echo $row_food_form_used['uses']; ?></td>


                        <td>
                          <?php if( $row_food_form_used['NOTE_EXIST'] ==1 ){ ?>
                        <a onclick="open_notes_modal(<?php echo $row_food_form_used['id']; ?>,'notes');"><i
                                    class="fa fa-sticky-note-o" aria-hidden="true"
                                    style='color:blue; cursor: pointer; font-size:15px;'></i>
                            </a>
                              <?php } ?>
                        </td>

                    </tr>

                    <?php } ?>
            </table>
        </div>

    </div>
</div>