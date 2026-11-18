	<!-- php for selecting -->
	<?php

// collect all data into an array
$pharmacovigilance_data_array=array();
$index_sort_values_available = array();
while($row_select_exp = $result_select_dynamics->fetch_assoc())
{
    array_push($pharmacovigilance_data_array,$row_select_exp);
    array_push($index_sort_values_available,$row_select_exp['index_sort']);
}


?>

	<!-- php for selecting end -->


	<div class="card" style="margin-top:-10px">
	    <div class="row" style="padding-left:15px; padding-right:15px" id="dynamics">
	        <div class="card-content col-md-12">
	            <h3 class="title"><b>
	                    <font color="green">Pharmacodynamics</font>
	                </b></h3>
					<?php
                    //  this section for rendering side effects
                    if(in_array(0,$index_sort_values_available))
                    {
                        pharmacodynamics_discription($pharmacovigilance_data_array,0,$ROOT_URI_IMG_FORMULA);
                    }

                     //  this section for rendering Other Adverse Drug Reaction(ADR)
                      if(in_array(1,$index_sort_values_available))
                     {
                        pharmacodynamics_table($pharmacovigilance_data_array,1);
                     }

                       //  this section for rendering Toxicity / Over dose
                       if(in_array(2,$index_sort_values_available))
                       {
                          pharmacodynamics_discription($pharmacovigilance_data_array,2,$ROOT_URI_IMG_FORMULA);
                       }
                         //  this section for rendering Contraindicated in (Diseases or Symptoms)
                     if(in_array(3,$index_sort_values_available))
                     {
                        pharmacodynamics_discription($pharmacovigilance_data_array,3,$ROOT_URI_IMG_FORMULA);
                     }
                       //  this section for rendering Contraindicated with (Other Medicine)
                       if(in_array(4,$index_sort_values_available))
                       {
                        pharmacodynamics_discription($pharmacovigilance_data_array,4,$ROOT_URI_IMG_FORMULA);
                       }
                         //  this section for rendering Precautions /Warning (in Diseases)
                     if(in_array(5,$index_sort_values_available))
                     {
                        pharmacodynamics_discription($pharmacovigilance_data_array,5,$ROOT_URI_IMG_FORMULA);
                     }
                       //  this section for rendering Precautions /Warning (with Other Medicines)
                       if(in_array(6,$index_sort_values_available))
                       {
                        pharmacodynamics_table($pharmacovigilance_data_array,6);
                       }
                         //  this section for rendering Pregnancy Category
                     if(in_array(7,$index_sort_values_available))
                     {
                        pharmacodynamics_table($pharmacovigilance_data_array,7);
                     }
                       //  this section for rendering  Breast Feeding Category
                       if(in_array(8,$index_sort_values_available))
                       {
                          pharmacodynamics_discription($pharmacovigilance_data_array,8,$ROOT_URI_IMG_FORMULA);
                       } if(in_array(9,$index_sort_values_available)){
                        pharmacodynamics_discription($pharmacovigilance_data_array,9,$ROOT_URI_IMG_FORMULA);
                       }
					   if(in_array(10,$index_sort_values_available)){
                        pharmacodynamics_discription($pharmacovigilance_data_array,10,$ROOT_URI_IMG_FORMULA);
					   }
					   if(in_array(11,$index_sort_values_available)){
                        pharmacodynamics_discription($pharmacovigilance_data_array,11,$ROOT_URI_IMG_FORMULA);
					   }
					   if(in_array(12,$index_sort_values_available)){
                        pharmacodynamics_discription($pharmacovigilance_data_array,12,$ROOT_URI_IMG_FORMULA);
                       }
                     
                     


                    ?>

	        </div>
	         
	    </div>
	</div>



	
	<?php 
    
    function pharmacodynamics_table($data,$index_sort_value)
    {
        // this fuction is to render table for the index_sort value passed in $index_sort from the data in array $data
        // 1. loop through the data ; if the title match with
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
              
                <table class="table table-bordered data_table_">
                <thead class="text-success" bgcolor="#e0ffe0">
	                    <td width="10%" align="center"><b>SLNO</b></td>
	                    <th width="70%"><b><?php echo $row_select_exp['main_heading']; ?></b></th>
	                    <th width="10%"><b> Notes</b></th>
	                 
	                </thead>
                    <tbody>
                    <?php 
                    $render_started=True;
                    
                }
                    ?>
					   
                    <tr>
	                    <td width="10%" align="center"><?php echo $n++ ?></td>
	                    <td width="70%"><b>
	                            <font color="black"><?php echo $row_select_exp['sub_heading']; ?></font>
	                        </b></td>
	                    <td width="10%">
                          <?php if( $row_select_exp['NOTE_EXIST'] ==1 ){ ?>
                        <a onclick="open_notes_modal(<?php echo $row_select_exp['id']; ?>,'for___notes');"><i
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




    function pharmacodynamics_discription($data,$index_sort_value,$ROOT_URI_IMG_FORMULA){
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
	            <table class="table"  width="100%" cellspacing="0">
	                <tbody>
	                    <tr>
	                        <td width="80%">
	                            <p align="justify"><?php echo $row_select_exp['notes']; ?></p>
	                        </td>
							<?php if($row_select_exp['photo']!="" && $row_select_exp['photo']!="../images/No_Image.png"){ ?>

	                        <td width="10%">
	                            <img src="<?php echo $ROOT_URI_IMG_FORMULA ?>/<?php echo $row_select_exp['photo']; ?>" style="width:100px;"  onclick="image_view(this,'<?php echo $row_select_exp['photo_tag']; ?>');"/>

	                        </td>
                            <?php }else{ echo ""; } ?>
	                       

	                    </tr>

	                </tbody>
	            </table>

	                
                <?php
                
            }
            
        }

    }
    ?>