<div class="card" style="margin-top:-10px">
    <div class="row" style="padding-left:15px; padding-right:15px" id="diet">
        <div class="card-content col-md-12">
            <h3 class="title"><b>
                    <font color="green">Diet & Lifestyle</font>
                </b></h3>


            <?php 
									 
									  $main_heading="";
									while($row_select_exp = $resultdietand->fetch_assoc()) { 
	$src=  $ROOT_URI_IMG_DISEASE  .'/'.   $row_select_exp['photo']; 
										
if( $main_heading !=$row_select_exp['main_heading']){

                                        ?>

            <h4><b>
                    <font color="green"><?php echo $row_select_exp['main_heading']; ?></font>
                </b></h4>

            <?php  $main_heading=$row_select_exp['main_heading']; }  ?>
            <font color="black"><b><?php echo $row_select_exp['heading']; ?></b></font>
            <table class="table" id="dataTable" width="100%" cellspacing="0">
                <tbody>
                    <tr>
                        <td width="80%">
                            <p align="justify"><?php echo $row_select_exp['notes']; ?></p>
                        </td>

                        <?php if($row_select_exp['photo']!="" && $row_select_exp['photo']!="../images/No_Image.png"){ ?>

                        <td width="10%">
                            <img src="<?php echo $ROOT_URI_IMG_DISEASE ?>/<?php echo $row_select_exp['photo']; ?>"
                                style="width:100px;"
                                onclick="view_image('<?php echo $src; ?>','<?php echo $row_select_exp['photo_tag']; ?>');"/>

                        </td>
                        <?php }else{ echo ""; } ?>


                    </tr>

                </tbody>
            </table>
            <?php
                                    }
										?>
        </div>







        <div class="row" style="padding-left:35px; padding-right:65px; float: right; ">




            <?php


$data_array_type=array();

 
$main_heading="";

while($row_lab_values= $result_life->fetch_assoc()) { 


    
    if($main_heading!=0 && $main_heading!=1){
        $main_heading=$row_lab_values['DMU_USE_TYPE'];
        array_push($data_array_type,$row_lab_values);
    }
else   if($main_heading==$row_lab_values['DMU_USE_TYPE']){
        $main_heading=$row_lab_values['DMU_USE_TYPE'];
        array_push($data_array_type,$row_lab_values);
    }else{
        disease_diet_and_table($data_array_type);
        $main_heading=$row_lab_values['DMU_USE_TYPE'];
        $data_array_type=array();
        array_push($data_array_type,$row_lab_values);
    }
}
disease_diet_and_table($data_array_type);
?>


            <br>
        </div>


    </div><br>
</div>




<!-- php function -->

<?php 
    
    function disease_diet_and_table($data)
    {
        // this fuction is to render table for the index_sort value passed in $index_sort from the data in array $data
        // 1. loop through the data ; if the title match with
        $render_started=False;
        $n=1;
        foreach($data as $row_res){
            // check if the row.index_sort = $index_sort
            $heading=$row_res['DMU_USE_TYPE'];

            if($heading==0){
                $heading='Diet';
            }else{
                $heading='Lifestyle';
            }


				?> <?php
                if(!$render_started){
                // render table
                ?>

<table class="table table-bordered data_table_">
    <thead class="text-success" bgcolor="#e0ffe0">
        <td width="10%" align="center"><b>SLNO</b></td>
        <th><b></b></th>
        <th><b>Status</b></th>
        <th><b>Reliability </b></th>


        <th width="5%" align="center"><b>Notes</b></th>

        <tr bgcolor="#e0ffe0">
            <td colspan=8><b>
                    <font color="green"><?php echo $heading; ?></font>
                </b></td>
        </tr>
    </thead>

    <tbody>
        <?php 
                    $render_started=True;
                    
                }
                    ?>

        <tr>
            <td align="center"><?php echo $n++ ?></td>
            <td><?php echo $row_res['DMU_REM']; ?></td>
            <td><?php echo $row_res['DMU_STATS']; ?></td>
            <td><?php echo $row_res['EFF_EFFICENCY']; ?></td>


            <td>
            <?php if( $row_res['NOTE_EXIST'] ==1 ){ ?>
            <a onclick="open_notes_modal(<?php echo $row_res['NOTE_ID']; ?>,'disease___notes');"><i
                        class="fa fa-sticky-note-o" aria-hidden="true"
                        style='color:blue; cursor: pointer; font-size:15px;'></i>
                </a>
                 <?php } ?>
            </td>

        </tr>



        <?php
                
             
                // This means, since the data is sorted by the index_sort value, if the $render_started is True
                // and reached here, then the section under the $index_sort_value has finished.Hence we can exit the loop
           
           
            
        }
        ?>
    </tbody>

</table>
<?php
    }

    ?>


<!-- php function end -->