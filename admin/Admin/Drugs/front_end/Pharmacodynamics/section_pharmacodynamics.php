	<!-- php for selecting -->
	<?php
$query_select_exp= $con->prepare("SELECT * FROM drug___pharmacodynamics INNER JOIN notes ON notes.ref_id=drug___pharmacodynamics.id WHERE  drug___pharmacodynamics.single_drug_id=? AND notes.ref_tableName='drug___pharmacodynamics' AND notes.context='PHARMACODYNAMICS' order by index_sort,drug___pharmacodynamics.id");
$query_select_exp->bind_param("i", $singleDrug_id);
$query_select_exp->execute();
$result_select_exp = $query_select_exp->get_result();

  
// collect all data into an array
$pharmacovigilance_data_array=array();
$index_sort_values_available = array();
while($row_select_exp = $result_select_exp->fetch_assoc())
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
                    //  Mechanism of Action
                    if(in_array(0,$index_sort_values_available))
                    {
                        pharmacodynamics_discription($pharmacovigilance_data_array,0);
                    }

                     //  Site Therapeutic Action
                      if(in_array(1,$index_sort_values_available))
                     {
                        pharmacodynamics_table($pharmacovigilance_data_array,1);
                     }

                       //   Onset of Action
                       if(in_array(2,$index_sort_values_available))
                       {
                          pharmacodynamics_discription($pharmacovigilance_data_array,2);
                       }
                         //  Dose-Response Relationship
                     if(in_array(3,$index_sort_values_available))
                     {
                        pharmacodynamics_discription($pharmacovigilance_data_array,3);
                     }
                       //  Physiological Effects
                       if(in_array(4,$index_sort_values_available))
                       {
                        pharmacodynamics_discription($pharmacovigilance_data_array,4);
                       }
                         //  Relative Efficiency and Potency
                     if(in_array(5,$index_sort_values_available))
                     {
                        pharmacodynamics_discription($pharmacovigilance_data_array,5);
                     }
                       //   Drug Interactions
                       if(in_array(6,$index_sort_values_available))
                       {
                        pharmacodynamics_table($pharmacovigilance_data_array,6);
                       }
                         //  Food Interaction
                     if(in_array(7,$index_sort_values_available))
                     {
                        pharmacodynamics_table($pharmacovigilance_data_array,7);
                     }
                       //  Duration of Action
                       if(in_array(8,$index_sort_values_available))
                       {
                          pharmacodynamics_discription($pharmacovigilance_data_array,8);
                       } 
                    //    Time of Peak Action
                       if(in_array(9,$index_sort_values_available)){
                        pharmacodynamics_discription($pharmacovigilance_data_array,9);
                       }
                    //     Frequency of Administration
					   if(in_array(10,$index_sort_values_available)){
                        pharmacodynamics_discription($pharmacovigilance_data_array,10);
                       }
                    //     Factors Modifying the Drug Action
					   if(in_array(11,$index_sort_values_available)){
                        pharmacodynamics_discription($pharmacovigilance_data_array,11);
                       }
                    //    Duration of Use
					   if(in_array(12,$index_sort_values_available)){
                        pharmacodynamics_discription($pharmacovigilance_data_array,12);
                       }
                     
                     


                    ?>

	        </div>
	        <div class="row" style="padding-left:15px; padding-right:65px; float: right; ">
	            <div class="card-content col-md-12">

	                <a>

	                    <button type="submit" data-toggle="modal" data-toggle="modal"
	                        data-target="#modalAdd_Pharmacodynamics"
	                        class="open-AddBookDialog btn btn-success pull-right"><i class="material-icons ">add</i> Add
	                        Pharmacodynamics</button>
	                </a>
	            </div>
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
              
                <table class="table table-bordered ">
                <thead class="text-success" bgcolor="#e0ffe0">
	                    <td width="10%" align="center"><b>SLNO</b></td>
	                    <th width="30%"><b><?php echo $row_select_exp['main_heading']; ?></b></th>
	                    <?php if($index_sort_value==1){ ?>
	                    <th><b>Compound</b></th>
	                    <th><b>Effect</b></th>
	                    <?php } else { ?>
	                    <th><b>Phytochemical</b></th>
	                    <th><b>Mechanism</b></th>
	                    <th><b>Severity</b></th>
	                    <?php } ?>
	                    <th width="10%"><b> Notes</b></th>
	                    <th width="10%">Action</th>
	                </thead>
                    <tbody>
                    <?php 
                    $render_started=True;
                    
                }
                    ?>
					   
                    <tr>
	                    <td width="10%" align="center"><?php echo $n++ ?></td>
	                    <td width="30%"><b>
	                            <font color="black"><?php echo $row_select_exp['sub_heading']; ?></font>
	                        </b></td>
	                    <?php if($index_sort_value==1){ ?>
	                    <td><?php echo $row_select_exp['phytochemical']; ?></td>
	                    <td><?php echo $row_select_exp['effect']; ?></td>
	                    <?php } else { ?>
	                    <td><?php echo $row_select_exp['phytochemical']; ?></td>
	                    <td><?php echo $row_select_exp['mechanism']; ?></td>
	                    <td><?php echo $row_select_exp['severity']; ?></td>
	                    <?php } ?>
	                    <td width="10%"><a onclick="open_notes_modal(<?php echo $row_select_exp['id']; ?>,'notes');"><i
	                                class="fa fa-sticky-note-o" aria-hidden="true"
	                                style='color:blue; cursor: pointer; font-size:15px;'></i>
	                        </a>
	                    </td>
                        <td>
						<a
	                                onclick="edit_experimentl_pharmacology(<?php echo $row_select_exp['ref_id']; ?>,'modalEdit_Pharmacodynamics');">
	                                <i class='fa fa-edit' style='color:green; cursor: pointer;'></i>

	                            </a>
	                            <a onclick="return confirm('Are you sure?');"
	                                href="../back_end/backend_Pharmacodynamics.php?del_id_exp=<?php echo $row_select_exp['ref_id']; ?>">
	                                <i class='fa fa-trash' style='color:green; color:red '></i>

	                            </a>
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




    function pharmacodynamics_discription($data,$index_sort_value){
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

	                        <td width="10%">
	                            <img src="<?php echo $row_select_exp['photo']; ?>" style="width:100px;" />

	                        </td>
	                        <td width="10%">


	                            <a
	                                onclick="edit_experimentl_pharmacology(<?php echo $row_select_exp['ref_id']; ?>,'modalEdit_Pharmacodynamics');">
	                                <i class='fa fa-edit' style='color:green; cursor: pointer;'></i>

	                            </a>
	                            <a onclick="return confirm('Are you sure?');"
	                                href="../back_end/backend_Pharmacodynamics.php?del_id_exp=<?php echo $row_select_exp['ref_id']; ?>">
	                                <i class='fa fa-trash' style='color:green; color:red '></i>

	                            </a>



	                        </td>

	                    </tr>

	                </tbody>
	            </table>

	                
                <?php
                
            }
            
        }

    }
    ?>