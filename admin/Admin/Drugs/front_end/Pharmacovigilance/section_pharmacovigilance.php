	<!-- php for selecting -->
	<?php
$query_select_exp= $con->prepare("SELECT * FROM drug___pharmacovigilance INNER JOIN notes ON notes.ref_id=drug___pharmacovigilance.id WHERE  drug___pharmacovigilance.single_drug_id=? AND notes.ref_tableName='drug___pharmacovigilance' AND notes.context='PHARMACOVIGILANCE'  order by index_sort,drug___pharmacovigilance.id");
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
	    <div class="row" style="padding-left:15px; padding-right:15px" id="vigilance">
	        <div class="card-content col-md-12">
	            <h3 class="title"><b>
	                    <font color="green">Pharmacovigilance</font>
	                </b></h3>
					<br>
					<?php
                    //  this section for rendering side effects
                    if(in_array(0,$index_sort_values_available))
                    {
                        pharmacovigilance_table($pharmacovigilance_data_array,0);
                    }

                     //  this section for rendering Other Adverse Drug Reaction(ADR)
                      if(in_array(1,$index_sort_values_available))
                     {
                        pharmacovigilance_table($pharmacovigilance_data_array,1);
                     }

                       //  this section for rendering Toxicity / Over dose
                       if(in_array(2,$index_sort_values_available))
                       {
                          pharmacovigilance_discription($pharmacovigilance_data_array,2);
                       }
                         //  this section for rendering Contraindicated in (Diseases or Symptoms)
                     if(in_array(3,$index_sort_values_available))
                     {
                        pharmacovigilance_table($pharmacovigilance_data_array,3);
                     }
                       //  this section for rendering Contraindicated with (Other Medicine)
                       if(in_array(4,$index_sort_values_available))
                       {
                        pharmacovigilance_table($pharmacovigilance_data_array,4);
                       }
                         //  this section for rendering Precautions /Warning (in Diseases)
                     if(in_array(5,$index_sort_values_available))
                     {
                        pharmacovigilance_table($pharmacovigilance_data_array,5);
                     }
                       //  this section for rendering Precautions /Warning (with Other Medicines)
                       if(in_array(6,$index_sort_values_available))
                       {
                        pharmacovigilance_table($pharmacovigilance_data_array,6);
                       }
                         //  this section for rendering Pregnancy Category
                     if(in_array(7,$index_sort_values_available))
                     {
                        pharmacovigilance_table($pharmacovigilance_data_array,7);
                     }
                       //  this section for rendering  Breast Feeding Category
                       if(in_array(8,$index_sort_values_available))
                       {
                          pharmacovigilance_table($pharmacovigilance_data_array,8);
                       } if(in_array(9,$index_sort_values_available)){
                        pharmacovigilance_discription($pharmacovigilance_data_array,9);
                       }

                     


                    ?>

	        </div>
	        <div class="row" style="padding-left:15px; padding-right:65px; float: right; ">
	            <div class="card-content col-md-12">

	                <a>

	                    <button type="submit" data-toggle="modal" data-toggle="modal"
	                        data-target="#modalAdd_Pharmacovigilance"
	                        class="open-AddBookDialog btn btn-success pull-right"><i class="material-icons ">add</i> Add
	                        Pharmacovigilance</button>
	                </a>
	            </div>
	        </div>
	    </div>
	</div>


	<?php 
    
    function pharmacovigilance_table($data,$index_sort_value)
    {
        // this fuction is to render table for the index_sort value passed in $index_sort from the data in array $data
        // 1. loop through the data ; if the title match with
        $render_started=False;
        $n=1;
        // Decision record 0002, E14.6: the columns after the heading's first one (sub_heading) of the tables Side
        // Effects (0), Other ADR (1), Contraindicated in / with (3, 4), Precautions (5, 6), Pregnancy (7) and Breast
        // Feeding (8): [header => column]. Same columns as the public page (User/Drugs/front_end/Pharmacovigilance).
        // Inline, not a function: the converter makes functions macros, which return no value.
        if($index_sort_value==7 || $index_sort_value==8){
            $columns = array('Category'=>'category');
            if($index_sort_value==7){
                $columns['Trimester'] = 'trimester';
            }
            $columns['Advice'] = 'advice';
            $columns['Exposure / preparation'] = 'exposure';
        } else {
            $columns = array('Phytochemical or whole drug'=>'phytochemical','Severity'=>'severity');
            if($index_sort_value>=3){
                $columns['Advice'] = 'advice';
            }
        }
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
<?php foreach($columns as $header=>$key){ ?>	                    <th><b><?php echo $header; ?></b></th>
<?php } ?>	                    <th width="10%"><b> Notes</b></th>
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
<?php foreach($columns as $header=>$key){ ?>	                    <td><?php echo $row_select_exp[$key]; ?></td>
<?php } ?>	                    <td width="10%"><a onclick="open_notes_modal(<?php echo $row_select_exp['id']; ?>,'notes');"><i
	                                class="fa fa-sticky-note-o" aria-hidden="true"
	                                style='color:blue; cursor: pointer; font-size:15px;'></i>
	                        </a>
	                    </td>
	                    <td width="10%">
	                        <a
	                            onclick="edit_experimentl_pharmacology(<?php echo $row_select_exp['ref_id']; ?>,'modalEdit_Pharmacovigilance');">
	                            <i class='fa fa-edit' style='color:green; cursor: pointer;'></i>

	                        </a>
	                        <a onclick="return confirm('Are you sure?');"
	                            href="../back_end/backend_Pharmacovigilance.php?del_id_exp=<?php echo $row_select_exp['ref_id']; ?>">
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
        ?> </tbody>

        </table>
        <?php
    }




    function pharmacovigilance_discription($data,$index_sort_value){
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

	                        <td width="10%">
	                            <img src="<?php echo $row_select_exp['photo']; ?>" style="width:100px;" />

	                        </td>
                            <td width="10%">


<a
    onclick="edit_experimentl_pharmacology(<?php echo $row_select_exp['ref_id']; ?>,'modalEdit_Pharmacovigilance');">
    <i class='fa fa-edit' style='color:green; cursor: pointer;'></i>

</a>
<a onclick="return confirm('Are you sure?');"
    href="../back_end/backend_Pharmacovigilance.php?del_id_exp=<?php echo $row_select_exp['ref_id']; ?>">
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