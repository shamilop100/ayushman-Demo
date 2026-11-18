<?php
// USE IN MODAL NATURAL CONTENT MODAL [modalAdd_natural_content] IN MODAL_NATURAL_CONTENT.PHP
if(!defined("MAJOR_NUTRIENTS")){
define("MAJOR_NUTRIENTS",0);
define("MAJOR_PHYTO_CHEMICAL",1);



// USE IN MEDICAL USERS [modalAdd_medical_users] IN MODAL_MEDICAL_USERS.PHP
define("CLASSICAL", 0);
define("PHARMACOLOGICAL_STUDY",1);


define("THERAPUTIC_ACTION",0);
define("IN_DISEASE", 1);
define("IN_SIGNS_AND_SYMPTOMS", 2);

// USE IN MODALITY
define("OTHER",1);
}


$ROOT_PATH = realpath(__DIR__.'//..');
$ROOT_URI = 'http://localhost:8081/';
$ROOT_URI_IMG =  $ROOT_URI.'/Admin/Drugs/';





?>