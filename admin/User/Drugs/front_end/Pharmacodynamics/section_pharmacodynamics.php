 <div class="card" style="margin-top:-10px">
     <div class="row" style="padding-left:15px; padding-right:15px" id="dynamics">
         <div class="card-content col-md-12">
             <h3 class="title"><b>
                     <font color="green">Pharmacodynamics</font>
                 </b></h3>
             <?php 
				$n=1;
									  
                                          
                                         
// collect all data into an array
$pharmacovigilance_data_array=array();
$index_sort_values_available = array();
while($row_select_exp = $result_select_pharmacodynamics->fetch_assoc())
{
    array_push($pharmacovigilance_data_array,$row_select_exp);
    array_push($index_sort_values_available,$row_select_exp['index_sort']);
}

                                        ?>

             <?php
                    //  Mechanism of Action
                    if(in_array(0,$index_sort_values_available))
                    {
                        pharmacodynamics_discription($pharmacovigilance_data_array,0,$ROOT_URI_IMG);
                    }

                     //  Site Therapeutic Action
                      if(in_array(1,$index_sort_values_available))
                     {
                        pharmacodynamics_table($pharmacovigilance_data_array,1);
                     }

                       //  Onset of Action
                       if(in_array(2,$index_sort_values_available))
                       {
                          pharmacodynamics_discription($pharmacovigilance_data_array,2,$ROOT_URI_IMG);
                       }
                         //  Dose-Response Relationship
                     if(in_array(3,$index_sort_values_available))
                     {
                        pharmacodynamics_discription($pharmacovigilance_data_array,3,$ROOT_URI_IMG);
                     }
                       //  Physiological Effects
                       if(in_array(4,$index_sort_values_available))
                       {
                        pharmacodynamics_discription($pharmacovigilance_data_array,4,$ROOT_URI_IMG);
                       }
                         //  Relative Efficiency and Potency
                     if(in_array(5,$index_sort_values_available))
                     {
                        pharmacodynamics_discription($pharmacovigilance_data_array,5,$ROOT_URI_IMG);
                     }
                       //  Drug Interactions
                       if(in_array(6,$index_sort_values_available))
                       {
                        pharmacodynamics_table($pharmacovigilance_data_array,6);
                       }
                         //   Food Interaction
                     if(in_array(7,$index_sort_values_available))
                     {
                        pharmacodynamics_table($pharmacovigilance_data_array,7);
                     }
                       //   Duration of Action
                       if(in_array(8,$index_sort_values_available))
                       {
                          pharmacodynamics_discription($pharmacovigilance_data_array,8,$ROOT_URI_IMG);
                       }
                        //    Time of Peak Action
                       if(in_array(9,$index_sort_values_available)){
                        pharmacodynamics_discription($pharmacovigilance_data_array,9,$ROOT_URI_IMG);
                       }
 //     Frequency of Administration
					   if(in_array(10,$index_sort_values_available)){
                        pharmacodynamics_discription($pharmacovigilance_data_array,10,$ROOT_URI_IMG);
                       }
                       //     Factors Modifying the Drug Action
					   if(in_array(11,$index_sort_values_available)){
                        pharmacodynamics_discription($pharmacovigilance_data_array,11,$ROOT_URI_IMG);
                       }
                       //    Duration of Use
					   if(in_array(12,$index_sort_values_available)){
                        pharmacodynamics_discription($pharmacovigilance_data_array,12,$ROOT_URI_IMG);
                       }
                     


                    ?>



         </div>

     </div>
 </div>




 <?php 
    
    // Decision record 0002, E14.6: Site Therapeutic Action (1), Drug Interactions (6) and Food Interaction (7) are
    // tables with their own columns: [header => column], the first one the row's sub_heading; Evidence (the note's
    // link) and Notes follow. Same page as web/drugs/jinja2/drugs/sections/_index_sort_blocks.html.
    function pharmacodynamics_table_columns($index_sort_value)
    {
        if($index_sort_value==1){
            return array('Site'=>'sub_heading','Compound'=>'phytochemical','Effect'=>'effect');
        }
        $first = $index_sort_value==6 ? 'Interacting drug' : 'Food';
        return array($first=>'sub_heading','Phytochemical'=>'phytochemical','Mechanism'=>'mechanism','Severity'=>'severity');
    }

    function pharmacodynamics_table($data,$index_sort_value)
    {
        // this fuction is to render table for the index_sort value passed in $index_sort from the data in array $data
        // 1. loop through the data ; if the title match with
        $render_started=False;
        $n=1;
        $columns=pharmacodynamics_table_columns($index_sort_value);
        foreach($data as $row_select_exp){
            // check if the row.index_sort = $index_sort
            if($row_select_exp['index_sort']==$index_sort_value)
            {
                if(!$render_started){
                // render table
                ?>
                    <hr style="  border: 1px solid gray;">
 <h4><b>
         <font color="green"><?php echo $row_select_exp['main_heading']; ?></font>
     </b></h4>
 <table class="table table-bordered data_table_">
     <thead class="text-success" bgcolor="#e0ffe0">
         <td width="5%" align="center"><b>SLNO</b></td>
<?php foreach($columns as $header=>$key){ ?>         <th><b><?php echo $header; ?></b></th>
<?php } ?>         <th><b>Evidence</b></th>
         <th width="5%"><b> Notes</b></th>

     </thead>
     <tbody>
         <?php 
                    $render_started=True;
                    
                }
                    ?>

         <tr>
             <td width="5%" align="center"><?php echo $n++ ?></td>
<?php $first=True; foreach($columns as $header=>$key){ if($first){ $first=False; ?>             <td><b>
                     <font color="black"><?php echo $row_select_exp[$key]; ?></font>
                 </b></td>
<?php } else { ?>             <td><?php echo $row_select_exp[$key]; ?></td>
<?php } } ?>             <td><?php if($row_select_exp['link']!=''){ ?><a href="<?php echo $row_select_exp['link']; ?>" target="_blank"><?php echo $row_select_exp['link_word']!='' ? $row_select_exp['link_word'] : $row_select_exp['link']; ?></a><?php } else { echo $row_select_exp['link_word']; } ?></td>

             <td width="5%">
               <?php if( $row_select_exp['NOTE_EXIST'] ==1 ){ ?>
             <a onclick="open_notes_modal(<?php echo $row_select_exp['id']; ?>,'notes');"><i
                         class="fa fa-sticky-note-o" aria-hidden="true"
                         style='color:blue; cursor: pointer; font-size:15px;'></i>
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




    function pharmacodynamics_discription($data,$index_sort_value,$ROOT_URI_IMG){
        $render_started=False;
        $n=1;
        foreach($data as $row_select_exp){
            // check if the row.index_sort = $index_sort
            if($row_select_exp['index_sort']==$index_sort_value)
            {
                if(!$render_started){
                // render table
                ?>
                    <hr style="  border: 1px solid gray;">
 <h4><b>
         <font color="green"><?php echo $row_select_exp['main_heading']; ?></font>
     </b></h4>

 <?php 
                    $render_started=True;
                    
                }
                    ?>
 <font color="black"><b><?php echo $row_select_exp['sub_heading']; ?></b></font>
 <?php if($row_select_exp['heading']!=""){ echo '-'; }?>

 <font color="green"><?php echo $row_select_exp['heading']; ?></font>
 <table class="table" id="dataTable" width="100%" cellspacing="0">
     <tbody>
         <tr>
             <td width="80%">
                 <p align="justify"><?php echo $row_select_exp['notes']; ?></p>
             </td>
             <?php if($row_select_exp['photo']!="" && $row_select_exp['photo']!="../images/No_Image.png"){?>

             <td width="10%">
                 <img src="<?php echo $ROOT_URI_IMG ?>/<?php echo $row_select_exp['photo']; ?>" style="width:100px;"
                     onclick="image_view(this,'<?php echo $row_select_exp['photo_tag']; ?>');" />
             </td>
             <?php } else{ echo ""; }?>


         </tr>

     </tbody>
 </table>


 <?php
                
            }
            
        }

    }
    ?>