<!-- 1 . select values from suppliments___lab_values order by index_sort, type
    2 .  set $main_type="";
    3 .  through wile loop select data in row wise $row_labvalues
    4 .   check , if( $main_type=""), then  set $index_sort=$row_labvalues['index_sort'];
    4.1 .  store data in to array 
    5 . check , else if($main_type=$row_labvalues['type'])
    6 . append data in to array
    7 . else, pass that array through function to render table
    8 . function render_table_labvalues() for rendering table 
    9 . ending while

 -->





<!-- php section -->


<div class="card" style="margin-top:-10px">
    <div class="row" style="padding-left:15px; padding-right:15px" id="heavy">
        <div class="card-content col-md-12">
            <h3 class="title"><b>
                    <font color="green">Lab Values</font>
                </b></h3>

            <?php

 

$data_array_type=array();
$main_type="";
$index_sort=0;
while($row_lab_values= $result_lab_values->fetch_assoc()) { 

    if($main_type==""){
        $main_type=$row_lab_values['type'];
        array_push($data_array_type,$row_lab_values);
        $index_sort=$row_lab_values['index_sort'];
    }
    
    else if($main_type==$row_lab_values['type']){
        array_push($data_array_type,$row_lab_values);
        $index_sort=$row_lab_values['index_sort'];
    } 
    else{
        
        labValues_table($data_array_type,$index_sort);
        $main_type=$row_lab_values['type'];
      
        $index_sort=$row_lab_values['index_sort'];
        $data_array_type=array();
         array_push($data_array_type,$row_lab_values);
       
        
    }

   
}
labValues_table($data_array_type,$index_sort);
?>
            <!-- php section end-->


        </div>

    </div>
</div>



<!-- php function -->

<?php 
    
    function labValues_table($data,$index_sort_value)
    {
        // this fuction is to render table for the index_sort value passed in $index_sort from the data in array $data
        // 1. loop through the data ; if the title match with
        $render_started=False;
        $n=1;
        foreach($data as $row_select_exp){
            // check if the row.index_sort = $index_sort
            if($row_select_exp['index_sort']===$index_sort_value)
            {
				?> <?php
                if(!$render_started){
                // render table
                ?>
<h4><b>
        <font color="black"><?php echo $row_select_exp['type']; ?></font>
    </b></h4>
<table class="table table-bordered data_table_">
    <thead class="text-success" bgcolor="#e0ffe0">
        <td align="center"><b>SLNO</b></td>
        <th><b>Supplements Name</b></th>
     
        <th><b> Test For</b></th>
        <th><b> Test Name</b></th>
        <th><b> Reference Value</b></th>
        <th><b> Notes</b></th>

    </thead>

    <tbody>
        <?php 
                    $render_started=True;
                    
                }
                    ?>

        <tr>
            <td align="center"><?php echo $n++ ?></td>
            <td>
                    <font color="green"><?php echo $row_select_exp['NAME_DRUG']; ?></font>
                </td>
            
            <td><b>
                    <font color="black"><?php echo $row_select_exp['test_for']; ?></font>
                </b></td>
            <td><b>
                    <font color="black"><?php echo $row_select_exp['test_name']; ?></font>
                </b></td>
            <td>
                    <font color="green"><?php echo $row_select_exp['refrence_value']; ?></font>
               </td>
            <td>
             <?php if( $row_select_exp['NOTE_EXIST'] ==1 ){ ?>
            <a onclick="open_notes_modal(<?php echo $row_select_exp['id']; ?>,'suppliments___note');"><i class="fa fa-sticky-note-o"
                        aria-hidden="true" style='color:blue; cursor: pointer; font-size:15px;'></i>
                </a>
                   <?php } ?>
            </td>

        </tr>



        <?php
                
            }
            else if($render_started==True)
            {
                // This means, since the data is sorted by the index_sort value, if the $render_started is True
                // and reached here, then the section under the $index_sort_value has finished.Hence we can exit the loop
           
            break;
            }
        }
        ?>
    </tbody>

</table>
<?php
    }

    ?>


<!-- php function end -->