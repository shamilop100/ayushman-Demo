<?php
include "../session_manager.php";
session_validation(array(ADMIN_ROLE_ID));

if(isset($_GET['name'])){
   

    
  // Remove old Images folder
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
//   rmdir($dir);

include("../dbConnect.php");

    $modules = array( "Drugs","Diseases","Supplements","Formula","Modalities");


foreach ($modules as $folder  ) {
 
 

// Get real path for our folder
$rootPath = realpath('../'.$folder.'/images/');

$file_rote='Image_backups/'.$folder.'.zip';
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
       $zip->addFile($filePath, 'images/'.$relativePath);
       
   }
}

// Zip archive will be created only after closing object
$zip->close();





}










// Extract all flolder
foreach ($modules as $folder  ) {

    // Extract file
    $unzip = new ZipArchive;
    $out = $unzip->open('Image_backups/'.$folder.'.zip' );
    if ($out === TRUE) {
   
   // Unzip path
     $path =  'Image_backups/'.$folder;
    
   
        // Extract file
        $unzip->extractTo($path);
   
   
        $unzip->close();
   
   
    } else {
      echo 'Error';
    }
   
   
// Delte Zip folder
unlink('Image_backups/'.$folder.'.zip');

   }
   







// Zip folder imagBackup

   // Get real path for our folder
   $rootPath = realpath('Image_backups');

//    Set time zone to indian
      date_default_timezone_set('Asia/Kolkata');
       
   $date   = new DateTime(); //this returns the current date time
   $result = $date->format('d-M-y__h-i-s');
    
   $krr    = explode('-', $result);
   $result = implode("-", $krr);
   // echo $result;
   
   
   $filepath='Image_backups/Image_backups'.$result.'.zip';
   // Initialize archive object
   $zip = new ZipArchive();
   $zip->open($filepath, ZipArchive::CREATE | ZipArchive::OVERWRITE);
   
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
           $zip->addFile($filePath, $relativePath);
       }
   }
   
   // Zip archive will be created only after closing object
   $zip->close();

   




   



// Hashing file path
$hash_value= hash_file('md5',$filepath);

// Insert Hash value to database
$insert = $con->prepare("INSERT INTO backup_hash (md5_hash) VALUES (?)");
$insert->bind_param("s", $hash_value);

   
   
 $insert->execute();

 
     header('Content-Type: application/zip');
       header('Content-disposition: attachment; filename='.$filepath);
      header('Content-Length: ' . filesize($filepath));
    readfile($filepath);
    # code...
 
      
      
      
 
} 