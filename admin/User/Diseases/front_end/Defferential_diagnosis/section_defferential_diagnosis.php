 
 <!-- php function end -->

 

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
               
                </thead>
                <tbody>

                    <?php 
                 $main_heading="";
                 $sub_heading="";
              
                $n=1;
                while($row_lab_values= $result_lab_diffre->fetch_assoc()) {  
                 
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



                        <td>
                          <?php if( $row_lab_values['NOTE_EXIST'] ==1 ){ ?>
                        <a onclick="open_notes_modal(<?php echo $row_lab_values['id']; ?>,'disease___notes');"><i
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