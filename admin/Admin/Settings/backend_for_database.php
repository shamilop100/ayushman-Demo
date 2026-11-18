<?php
include "../session_manager.php";
session_validation(array(ADMIN_ROLE_ID));

include '../dbConnect.php';


//section for generate databse and add to the databse database_backup

if(isset($_POST['database']))
{

    set_time_limit(1200);
    mysqli_query($con, "SET NAMES 'utf8'");
    //get all of the tables
    // $tables = '*';
    // if($tables == '*')
    // {
    //     $tables = array();
    //     $result = mysqli_query($con, 'SHOW TABLES');
    //     while($row = mysqli_fetch_row($result))
    //     {
    //         $tables[] = $row[0];
    //     }
    // }
    // else
    // {
    //     $tables = is_array($tables) ? $tables : explode(',',$tables);
    // }

    // $return = '';

    $tables = array(
        "suppliments___general",
        "modal___general"
        ,"for___general"
        ,"drug___single_drug"
        ,"disease___general"
        ,"drug___part"
        ,"modal___breastfeeding"
        ,"disease___modalities_medicin_used_names"
        ,"login_user_role"
,"login_user_profile_data",
"login_user_credential"
,"login_roles"
        ,"suppliments___sources",
"suppliments___pharmacovigilance",
"suppliments___pharmacokinetics",
"suppliments___pharmacodynamics",
"suppliments___note",
"suppliments___medical_uses",
"suppliments___legal_status",
"suppliments___lab_values",
"suppliments___general_names",
"suppliments___experimental_pharmacology",
"suppliments___dosage_forms_single",
"suppliments___dosage_forms_",
"suppliments___clinical_pharmacology",
"suppliments___basic_pharmacology",
"suppliments___basic_note",
"notes"
,"modal___system_of_medicine"
,"modal___procedure"
,"modal___pregnency_conditions"
,"modal___part_effected"
,"modal___notes"
,"modal___names"
,"modal___medicine_used"
,"modal___legal_status"
,"modal___indications"
,"modal___contra_indication"
,"modal___complications"

,"modal___basic_note"
,"logs"
,"for___references"
,"for___pharmacovigilance"
,"for___pharmacokinetics"
,"for___pharmacodynamics"
,"for___other_name"
,"for___nurtitional_fact"
,"for___notes"
,"for___medical_uses"
,"for___legal_status"
,"for___lab_values"
,"for___experimental_pharmacology"
,"for___dosage_form"
,"for___contents"
,"for___clinical_pharmacology"
,"for___basic_pharmacology"
,"efficency_set_map"
,"efficency_set"
,"drug___single_drug_names"

,"drug___pharmacovigilance"
,"drug___pharmacokinetics"
,"drug___pharmacodynamics"
,"drug___part_used"

,"drug___natural_content"
,"drug___medical_uses"
,"drug___legal_status"
,"drug___lab_values"
,"drug___important_formulations"
,"drug___food_form_used"
,"drug___experimental_pharmacology"
,"drug___dosage_form"
,"drug___clinical_pharmacology"
,"drug___basic_pharmacology"
,"disease___suppliments"
,"disease___single_drug"
,"disease___sign_symptoms_description"
,"disease___sign_symptoms"
,"disease___reserch_paper"
,"disease___prognosis"
,"disease___parts_effected"
,"disease___notes"
,"disease___names"
,"disease___modern_medicine"

,"disease___modalities_medicin_used"
,"disease___modalities"
,"disease___lab"
,"disease___icd_code"

,"disease___formulations"
,"disease___etiology"
,"disease___differential_diagnosis_description"
,"disease___differential_diagnosis"
,"disease___diet_life_cycle_table"
,"disease___diet_life_cycle"
,"disease___clinical"
,"disease___classic"
,"disease___category"
,"disease___basic_notes"
,"disease___anonymous_formulations"
,"disease___aim_protocol_description"
,"disease___aim_protocol"
,"dictionary"
,"database_backup"
    );


 $tables = is_array($tables) ? $tables : explode(',',$tables);

    //cycle through
    foreach($tables as $table)
    {
        $result = mysqli_query($con, 'SELECT * FROM '.$table);
        $num_fields = mysqli_num_fields($result);
        $num_rows = mysqli_num_rows($result);

        $return.= 'DROP TABLE IF EXISTS '.$table.';';
        $row2 = mysqli_fetch_row(mysqli_query($con, 'SHOW CREATE TABLE '.$table));
        $return.= "\n\n".$row2[1].";\n\n";
        $counter = 1;

        //Over tables
        for ($i = 0; $i < $num_fields; $i++)
        {   //Over rows
            while($row = mysqli_fetch_row($result))
            {
                if($counter == 1){
                    $return.= 'INSERT INTO '.$table.' VALUES(';
                } else{
                    $return.= '(';
                }

                //Over fields
                for($j=0; $j<$num_fields; $j++)
                {
                    $row[$j] = addslashes($row[$j]);
                    $row[$j] = str_replace("\n","\\n",$row[$j]);
                    if (isset($row[$j])) { $return.= '"'.$row[$j].'"' ; } else { $return.= '""'; }
                    if ($j<($num_fields-1)) { $return.= ','; }
                }

                if($num_rows == $counter){
                    $return.= ");\n";
                } else{
                    $return.= "),\n";
                }
                ++$counter;
            }
        }
        $return.="\n\n\n";
    }
     date_default_timezone_set('Asia/Kolkata');
       
   $date   = new DateTime(); //this returns the current date time
   $result = $date->format('d-M-y__h-i-s');
    
   $krr    = explode('-', $result);
   $result = implode("-", $krr);
    //save file
    $folder="myBackups/";
    $fileName = $folder.'db-backup-'.$result.'.sql';
    $handle = fopen($fileName,'w+');
    $insert2=mysqli_query($con," INSERT INTO database_backup(backup_path,database_name,action) VALUE ('$fileName','ayushman','GENERATE DATABSE')");
    
								 
   

    fwrite($handle,$return);
    
    if(fclose($handle)){
        
        echo "Database Backup Generated Succesfully !";

        exit;
     
    }
}





// section for restore datatabse 

if(isset($_POST['file_name']))
{



    // Set Server Timout
    set_time_limit(1200);

// 1 . select all data from  database_backup
            $sql_select_dbbackup = "SELECT * FROM database_backup";
            $result_select_dbbackup = $con->query($sql_select_dbbackup);
            
            $array_data =array();

// 2. store in to an array $array_data

            while($row_sel_db_back = $result_select_dbbackup->fetch_assoc()) {
            
                
                $array_data[] =  ['id' => $row_sel_db_back['id'],'backup_path'=> $row_sel_db_back['backup_path'],'database_name' => $row_sel_db_back['database_name'],'action' => $row_sel_db_back['action'],'added_on' => $row_sel_db_back['added_on'],'updated_on' => $row_sel_db_back['updated_on']];
    
        // array_push($array_data,$row_sel_db_back['id'],$row_sel_db_back['backup_path'],$row_sel_db_back['database_name'],$row_sel_db_back['database_name'],$row_sel_db_back['added_on'],$row_sel_db_back['updated_on']);
    
    
    
    }
    
    

// 2.1 Drop the all table in database

$query = 'DROP TABLE `dictionary`, `disease___aim_protocol`, `disease___aim_protocol_description`, `disease___anonymous_formulations`, `disease___basic_notes`, `disease___category`, `disease___classic`, `disease___clinical`, `disease___diet_life_cycle`, `disease___diet_life_cycle_table`, `disease___differential_diagnosis`, `disease___differential_diagnosis_description`, `disease___etiology`, `disease___formulations`, `disease___icd_code`, `disease___lab`, `disease___modalities`, `disease___modalities_medicin_used`, `disease___modern_medicine`, `disease___names`, `disease___notes`, `disease___parts_effected`, `disease___prognosis`, `disease___reserch_paper`, `disease___sign_symptoms`, `disease___sign_symptoms_description`, `disease___single_drug`, `disease___suppliments`, `drug___basic_pharmacology`, `drug___clinical_pharmacology`, `drug___dosage_form`, `drug___experimental_pharmacology`, `drug___food_form_used`, `drug___important_formulations`, `drug___lab_values`, `drug___legal_status`, `drug___medical_uses`, `drug___natural_content`, `drug___part_used`, `drug___pharmacodynamics`, `drug___pharmacokinetics`, `drug___pharmacovigilance`, `drug___single_drug_names`, `efficency_set`, `efficency_set_map`, `for___basic_pharmacology`, `for___clinical_pharmacology`, `for___contents`, `for___dosage_form`, `for___experimental_pharmacology`, `for___lab_values`, `for___legal_status`, `for___medical_uses`, `for___notes`, `for___nurtitional_fact`, `for___other_name`, `for___pharmacodynamics`, `for___pharmacokinetics`, `for___pharmacovigilance`, `for___references`, `modal___basic_note`, `modal___complications`, `modal___contra_indication`, `modal___indications`, `modal___legal_status`, `modal___medicine_used`, `modal___names`, `modal___notes`, `modal___part_effected`, `modal___pregnency_conditions`, `modal___procedure`, `modal___system_of_medicine`, `notes`, `suppliments___basic_note`, `suppliments___basic_pharmacology`, `suppliments___clinical_pharmacology`, `suppliments___dosage_forms_`, `suppliments___dosage_forms_single`, `suppliments___experimental_pharmacology`, `suppliments___general_names`, `suppliments___lab_values`, `suppliments___legal_status`, `suppliments___medical_uses`, `suppliments___note`, `suppliments___pharmacodynamics`, `suppliments___pharmacokinetics`, `suppliments___pharmacovigilance`, `suppliments___sources`, `modal___breastfeeding`, `disease___modalities_medicin_used_names`,`suppliments___general`, `modal___general`, `for___general`, `drug___single_drug`, `disease___general`,`drug___part`;';


$row = mysqli_query($con,$query);

// 3 .   restore data with posted file. ( restore database in to table )
                    $filename = "myBackups/".$_POST['file_name'];
                    // Temporary variable, used to store current query
                    $templine = '';
                    // Read in entire file
                    $lines = file($filename);
                    // Loop through each line
                    foreach ($lines as $line)
                    {
                        // Skip it if it's a comment
                        if (substr($line, 0, 2) == '--' || $line == '')
                            continue;

                        // Add this line to the current segment
                        $templine .= $line;
                        // If it has a semicolon at the end, it's the end of the query
                        if (substr(trim($line), -1, 1) == ';')
                        {
                            // Perform the query
                            mysqli_query($con,$templine) or print('Error Occured. Plz Try Again!');
                            // Reset temp variable to empty
                            $templine = '';
                        }
                    }
    




// 4 . drop database_backup, if exist
                $query_drop_backup= $con->prepare("DROP TABLE IF EXISTS database_backup; ");
                

                $query_drop_backup->execute();


 

//  5 . create table database_backup as new
                    $sql = "CREATE TABLE `database_backup` (
                        `id` INT NOT NULL AUTO_INCREMENT,
                        `backup_path` VARCHAR(500) NOT NULL DEFAULT '0',
                        `database_name` VARCHAR(500) NOT NULL DEFAULT '0',
                        `action` VARCHAR(500) NOT NULL DEFAULT '0',
                        `added_on` DATETIME NOT NULL DEFAULT noW(),
                        `updated_on` DATETIME NOT NULL DEFAULT noW() ON UPDATE noW(),
                        PRIMARY KEY (`id`)
                    )
                    ";
                    if(mysqli_query($con, $sql)){
                        echo "Table created successfully.";
                    } else{
                        echo "ERROR: Could not able to execute $sql. " . mysqli_error($con);
                    }
                    
 

 
 // 6.  insert data into database, from  $array_data
                    
                    foreach($array_data as $data){
                        $id= $data['id'];
                        $backup_path= $data['backup_path'];
                        $database_name= $data['database_name'];
                        $action= $data['action'];
                        $added_on= $data['added_on'];
                        $updated_on= $data['updated_on'];

                        $stmt_insert = $con->prepare("INSERT INTO database_backup (id,backup_path,database_name,action,added_on,updated_on) VALUES (?, ?,?, ?, ?, ? )");
                        $stmt_insert->bind_param("isssss",$id,$backup_path,$database_name ,$action,$added_on, $updated_on);
                    
                        $stmt_insert->execute();
                        
                    }
                    

                    //save file
                    
                    $insert2=mysqli_query($con," INSERT INTO database_backup(backup_path,database_name,action) VALUE ('$filename ','ayushman','RESTORE DATABSE')");
                    
                    

                        echo "Backup Restored Successfully";
                    }

















                    // section Remove databackup from folder and databse

                    

                    if(isset($_GET['remove_file']))
{
  echo  $file=$_GET['remove_file'];

    // delete from file

    $delete=unlink("myBackups/".$file);

    header('Location:  databse_generate.php ');
				return;

}
?>
 