 <!-- Modal For Drgs -->

 <?php
include "../session_manager.php";
session_validation(array(ADMIN_ROLE_ID));

 

if(isset($_POST['upload'])){
  
 
// Connection 
  include("../dbConnect.php");

 
 






//  1 .Delete all File from Image_backups
  $dir = 'Image_backups';
  $it = new RecursiveDirectoryIterator($dir, RecursiveDirectoryIterator::SKIP_DOTS);
  $files = new RecursiveIteratorIterator($it,
               RecursiveIteratorIterator::CHILD_FIRST);
  foreach($files as $file) {
      if ($file->isDir()){
          rmdir($file->getRealPath());
      } else {
          unlink($file->getRealPath());
      }
  }

















// 2 . Move uploaded file to that folder
     $file_name1 = $_FILES['drug_photo']['name'];
     $file_tmp1 =$_FILES['drug_photo']['tmp_name'];
 
     $imageFileType = strtolower(pathinfo($file_name1,PATHINFO_EXTENSION));

     if($imageFileType != "zip" ){
      echo "Sorry, only zip files are allowed.";
      return;
     }
     
  move_uploaded_file($file_tmp1,"Image_backups/". $file_name1);



  // 2.1 Hash zip file and check its exist in database
 



//     // Hashing file path
$hash_value= hash_file("md5","Image_backups/". $file_name1);


 
// Check On databse, its already exist
$backup= $con->prepare("SELECT * FROM backup_hash where md5_hash =?  ");
$backup->bind_param("s", $hash_value);
 
$backup->execute();
$result = $backup->get_result();


$count = $result->num_rows;


// Check count not 0
if($count==0){

 


  header('Location: image_backup.php?upload=unknown');
  return;
}

























//  3 . extract file
    $unzip = new ZipArchive;
    $out = $unzip->open("Image_backups/". $file_name1 );
    if ($out === TRUE) {

   // Unzip path
     $path =  "Image_backups/" ;

        // Extract file
        $unzip->extractTo($path);


        $unzip->close();

   
    } else {
      echo 'Error';
    }


    // Dlete zip file
    unlink("Image_backups/". $file_name1 );
















//  4 . move all files with a loop

// Get all directory names in Folder Image_backups
 $directories = glob('Image_backups' . '/*' , GLOB_ONLYDIR);


 foreach($directories as $module){
 echo $module;
 echo '<br>';

if($module=='Image_backups/Diseases'){
  $modules_path= '../Diseases';
}else if($module=='Image_backups/Drugs'){
   $modules_path= '../Drugs';
}else if($module=='Image_backups/Formula'){
   $modules_path= '../Formula';
}else if($module=='Image_backups/Modalities'){
   $modules_path= '../Modalities';
}else{
   $modules_path= '../Supplements';
}






// Enter Inside folder and zip

// Move file to file directory , Eg: if Disease then move to disease file path
// Extract there


// Get real path for our folder
$rootPath = realpath($module.'/images');

$file_rote=$modules_path.'/images.zip';
// Initialize archive object
$zip = new ZipArchive();
$zip->open($file_rote, ZipArchive::CREATE | ZipArchive::OVERWRITE);

// Create recursive directory iterator
/** @var SplFileInfo[] $files */
$files = new RecursiveIteratorIterator(
   new RecursiveDirectoryIterator($rootPath),
   RecursiveIteratorIterator::LEAVES_ONLY
);

foreach ($files as $name => $file)
{

   // Skip directories (they would be added automatically)
   if (!$file->isDir())
   {
       // Get real and relative path for current file
       $filePath = $file->getRealPath();
       $relativePath = substr($filePath, strlen($rootPath) + 1);
 
       // Add current file to archive
       $zip->addFile($filePath,   $relativePath);
       
   }
}

// Zip archive will be created only after closing object
$zip->close();





// Delete Old image folder
 
// 
  $dir = $modules_path.'/images';
  $it = new RecursiveDirectoryIterator($dir, RecursiveDirectoryIterator::SKIP_DOTS);
  $files = new RecursiveIteratorIterator($it,
               RecursiveIteratorIterator::CHILD_FIRST);
  foreach($files as $file) {
      if ($file->isDir()){
          rmdir($file->getRealPath());
      } else {
          unlink($file->getRealPath());
      }
  }


  // rmdir($modules_path.'/images');



// Extract Current Zip file
 $unzip = new ZipArchive;
    $out = $unzip->open($modules_path.'/images.zip' );
    if ($out === TRUE) {

   // Unzip path
     $path =$modules_path.'/images' ;

        // Extract file
        $unzip->extractTo($path);


        $unzip->close();

   
    } else {
      echo 'Error';
    }



       
// Delte Zip folder
unlink($modules_path.'/images.zip');




 }
 















//  --------------------------------------------------------------------------------------

 

  //   // Extract file
  //   $unzip = new ZipArchive;
  //   $out = $unzip->open($file_tmp1 );
  //   if ($out === TRUE) {

  //  // Unzip path
  //    $path =  "../".$modlule."/";

  //       // Extract file
  //       $unzip->extractTo($path);


  //       $unzip->close();

   
  //   } else {
  //     echo 'Error';
  //   }










// if($_POST['module']=='drugs'){
// $modlule='Drugs';
// }else if($_POST['module']=='disease'){
//   $modlule='Diseases';
// }else if($_POST['module']=='suppl'){
//   $modlule='Supplements';
// }else if($_POST['module']=='formulas'){
//   $modlule='Formula';
// }else{
//   $modlule='Modalities';
// }






 




//     // Hashing file path
// $hash_value= hash_file("md5","../".$modlule."/".$file_name1);


// $module_name=strtolower($modlule);
// // Check On databse, its already exist
// $backup= $con->prepare("SELECT * FROM backup_hash where md5_hash =? and module_name=?");
// $backup->bind_param("ss", $hash_value,$module_name);
 
// $backup->execute();
// $result = $backup->get_result();


// $count = $result->num_rows;


// // Check count not 0
// if($count==0){

// // Dlete uploaded File
// unlink("../".$modlule."/".$file_name1); 


//   header('Location: image_backup.php?upload=unknown');
//   return;
// }







 
// // Rename Images folder to test

// // / Old Name Of The file 
// $old_name = "../".$modlule."/images";  
  
// // New Name For The File 
// $new_name = "../".$modlule."/test_new" ;  
  
// // using rename() function to rename the file 
// rename( $old_name, $new_name) ; 













 
//   // Remove old Images folder
//   $dir = '../'.$modlule.'/test_new';
//   $it = new RecursiveDirectoryIterator($dir, RecursiveDirectoryIterator::SKIP_DOTS);
//   $files = new RecursiveIteratorIterator($it,
//                RecursiveIteratorIterator::CHILD_FIRST);
//   foreach($files as $file) {
//       if ($file->isDir()){
//           rmdir($file->getRealPath());
//       } else {
//           unlink($file->getRealPath());
//       }
//   }
//   rmdir($dir);









 


  

//     // Extract file
//     $unzip = new ZipArchive;
//     $out = $unzip->open('../'.$modlule.'/'.$file_name1 );
//     if ($out === TRUE) {

//    // Unzip path
//      $path =  "../".$modlule."/";

//         // Extract file
//         $unzip->extractTo($path);


//         $unzip->close();

   
//     } else {
//       echo 'Error';
//     }




// // remove extension and 
//        $folder_name = pathinfo($file_name1, PATHINFO_FILENAME); 


   












 
// // Rename folder

// // / Old Name Of The file 
// echo $old_name = "../".$modlule."/".$folder_name ;  
  
// // New Name For The File 
// $new_name = "../".$modlule."/images" ;  
  
// // using rename() function to rename the file 
// rename($old_name,$new_name) ; 



// // Remove zip file of new updated
// unlink ('../'.$modlule.'/'.$file_name1);




header('Location: image_backup.php?upload=true');
return;

//   }
}