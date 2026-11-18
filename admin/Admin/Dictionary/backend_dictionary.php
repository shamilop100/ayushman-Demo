<?php 
include("../../dbConnect.php");


if(isset($_POST['btn_add_general'])){

    if(!empty($_FILES['note_photo']['name']))
    {
//get file name from text box
  $file_name1 = $_FILES['note_photo']['name'];
//get file extension
    $imageFileType = strtolower(pathinfo($file_name1,PATHINFO_EXTENSION));
    
//time stamp for appending
 $timeStamp=time();
//		random number for appending
$random_number=rand(1,10000000);

//		appended file name with extension
 $file_name1= $timeStamp.$random_number.".".$imageFileType;
$file_size1 =$_FILES['note_photo']['size'];
$file_tmp1 =$_FILES['note_photo']['tmp_name'];
$file_type1=$_FILES['note_photo']['type'];

if(empty($errors)==true){
    
//			move file to folder
   move_uploaded_file($file_tmp1,"images/".$file_name1);
   $photo_general="images/".$file_name1;
}
}else{
$photo_general="images/No_Image.png";
}





$note_heading=$_POST['note_heading'];
$note_description=$_POST['note_description'];
$note_link=$_POST['note_link'];
$note_link_word=$_POST['note_link_word'];
$note_photo_tag=$_POST['note_photo_tag'];


if($note_link!='' && $note_link_word!=''){
	$prepared_note_description = prepare_notes_with_link($note_description,$note_link_word,$note_link);
	}
	else{
		$prepared_note_description = $note_description;
    }
    
$context='dictionary';

    $stmt_notes_general = $con->prepare("INSERT INTO dictionary (heading, notes,link, link_word, photo_tag  , photo) VALUES (?,  ?, ?, ?, ?, ?)");
	$stmt_notes_general->bind_param("ssssss", $note_heading,$prepared_note_description,$note_link,$note_link_word,$note_photo_tag,$photo_general);
	
$stmt_notes_general->execute();



$LAST_INSERTED_ID = $stmt_notes_general->insert_id;

   // insert into logs
   if($stmt_notes_general){
 
 

    // echo logs("DICTIONARY",$context.' DESCRIPTION',"ADD","notes",$LAST_INSERTED_ID);
	header('Location: ./ ');
	return;

}

}

 
if(isset($_POST['edit_note_detailes_general'])){
 
 
	if(!empty($_FILES['note_photo']['name']))
	{
//get file name from text box
  $file_name1 = $_FILES['note_photo']['name'];
//get file extension
	$imageFileType = strtolower(pathinfo($file_name1,PATHINFO_EXTENSION));
	
//time stamp for appending
 $timeStamp=time();
//		random number for appending
$random_number=rand(1,10000000);

//		appended file name with extension
 $file_name1= $timeStamp.$random_number.".".$imageFileType;
$file_size1 =$_FILES['note_photo']['size'];
$file_tmp1 =$_FILES['note_photo']['tmp_name'];
$file_type1=$_FILES['note_photo']['type'];

if(empty($errors)==true){
	
//			move file to folder
   move_uploaded_file($file_tmp1,"images/".$file_name1);
   $photo_general="images/".$file_name1;
   if($_POST['old_note_image']!=="../images/No_Image.png"){
   unlink( $_POST['old_note_image'] ); 
}
}
}else if($_POST['new_note_image']!=$_POST['old_note_image']){
	// if the image is deleted the new_image_icon_name != old_note_image
	$photo_general=$_POST['new_note_image'];
	// delete the old image from the file sysytem

	
	unlink( $_POST['old_note_image'] );
	

}else
{
	$photo_general=$_POST['new_note_image'];
}






	$note_heading=$_POST['note_heading'];
	$note_description=$_POST['note_description'];
	$note_link=$_POST['note_link'];
	$note_link_word=$_POST['note_link_word'];
	$note_photo_tag=$_POST['note_photo_tag'];
	$ref_id=$_POST['note_id'];
 

	if($note_link!='' && $note_link_word!=''){
		$prepared_note_description = prepare_notes_with_link($note_description,$note_link_word,$note_link);
		}
		else{
			$prepared_note_description = $note_description;
		}

	$stmt_update_notes = $con->prepare("UPDATE dictionary SET heading = ?,notes = ?,link = ?,link_word = ?,photo = ?,photo_tag= ? WHERE id = ?");
$stmt_update_notes->bind_param("ssssssi", $note_heading,$prepared_note_description,$note_link,$note_link_word,$photo_general,$note_photo_tag,$ref_id);
$stmt_update_notes->execute();

  // insert into logs
  if($stmt_update_notes){
 
 
	$context = 'dictionary';

    // echo logs("DICTIORY",$context.' DESCRIPTION',"EDIT","notes",$ref_id);

}
echo $ref_table_name = $_POST['ref_table_name'];
// checking ref table name for angering id

// checking ref table name for angering id
 
 
header('Location: ./ ');
return;
}



if(isset($_GET['del_id_notes'])){
	
	$stmt_delte_name = $con->prepare("DELETE FROM notes WHERE id = ?");
$stmt_delte_name->bind_param("i", $_GET['del_id_notes']);
$stmt_delte_name->execute();
$stmt_delte_name->close();
	 
 
header('Location: ./ ');
return;
}

// ---------------------------------------------------------------------------------
// Section of more notes inside 


if(isset($_POST['add_more_notes'])){

    if(!empty($_FILES['note_photo']['name']))
    {
//get file name from text box
  $file_name1 = $_FILES['note_photo']['name'];
//get file extension
    $imageFileType = strtolower(pathinfo($file_name1,PATHINFO_EXTENSION));
    
//time stamp for appending
 $timeStamp=time();
//		random number for appending
$random_number=rand(1,10000000);

//		appended file name with extension
 $file_name1= $timeStamp.$random_number.".".$imageFileType;
$file_size1 =$_FILES['note_photo']['size'];
$file_tmp1 =$_FILES['note_photo']['tmp_name'];
$file_type1=$_FILES['note_photo']['type'];

if(empty($errors)==true){
    
//			move file to folder
   move_uploaded_file($file_tmp1,"images/".$file_name1);
   $photo_general="images/".$file_name1;
}
}else{
$photo_general="images/No_Image.png";
}




$ref_id=$_POST['ref_id'];
 
$note_description=$_POST['note_description'];
$note_link=$_POST['note_link'];
$note_link_word=$_POST['note_link_word'];
$note_photo_tag=$_POST['note_photo_tag'];


if($note_link!='' && $note_link_word!=''){
	$prepared_note_description = prepare_notes_with_link($note_description,$note_link_word,$note_link);
	}
	else{
		$prepared_note_description = $note_description;
    }
    
 $context='DICTIONARY';
$ref_table='dictionary';

    // $stmt_notes_general = $con->prepare("INSERT INTO dictionary ( notes,link, link_word, photo_tag  , photo,ref_id,ref_tableName,context) VALUES (  ?, ?, ?, ?, ?,?,? ,?)");
	// $stmt_notes_general->bind_param("sssssiss", $prepared_note_description,$note_link,$note_link_word,$note_photo_tag,$photo_general,$ref_id,$ref_table,$context);
	
	    $stmt_notes_general = $con->prepare("INSERT INTO notes ( notes,link, link_word, photo_tag  , photo ,ref_id,ref_tableName,context) VALUES (  ?, ?, ?, ?, ? ,?, ?, ?)");
	$stmt_notes_general->bind_param("sssssiss", $prepared_note_description,$note_link,$note_link_word,$note_photo_tag,$photo_general,$ref_id ,$ref_table, $context);
	
$stmt_notes_general->execute();




// $LAST_INSERTED_ID = $stmt_notes_general->insert_id;

   // insert into logs
   if($stmt_notes_general){
 
 

    // echo logs("DICTIONARY",$context.' DESCRIPTION',"ADD","notes",$LAST_INSERTED_ID);
	header('Location: ./notes.php?id='.$ref_id);
	return;

}

}





// Edit More notes
if(isset($_POST['edit_more_notes'])){
 
 
	if(!empty($_FILES['note_photo']['name']))
	{
//get file name from text box
  $file_name1 = $_FILES['note_photo']['name'];
//get file extension
	$imageFileType = strtolower(pathinfo($file_name1,PATHINFO_EXTENSION));
	
//time stamp for appending
 $timeStamp=time();
//		random number for appending
$random_number=rand(1,10000000);

//		appended file name with extension
 $file_name1= $timeStamp.$random_number.".".$imageFileType;
$file_size1 =$_FILES['note_photo']['size'];
$file_tmp1 =$_FILES['note_photo']['tmp_name'];
$file_type1=$_FILES['note_photo']['type'];

if(empty($errors)==true){
	
//			move file to folder
   move_uploaded_file($file_tmp1,"images/".$file_name1);
   $photo_general="images/".$file_name1;
   if($_POST['old_note_image']!=="images/No_Image.png"){
   unlink( $_POST['old_note_image'] ); 
}
}
}else if($_POST['new_note_image']!=$_POST['old_note_image']){
	// if the image is deleted the new_image_icon_name != old_note_image
	$photo_general=$_POST['new_note_image'];
	// delete the old image from the file sysytem

	
	unlink( $_POST['old_note_image'] );
	

}else
{
	$photo_general=$_POST['new_note_image'];
}






 $dictioary_id=$_POST['ref_id'];
	$note_description=$_POST['note_description'];
	$note_link=$_POST['note_link'];
	$note_link_word=$_POST['note_link_word'];
	$note_photo_tag=$_POST['note_photo_tag'];
	$ref_id=$_POST['note_id'];
 

	if($note_link!='' && $note_link_word!=''){
		$prepared_note_description = prepare_notes_with_link($note_description,$note_link_word,$note_link);
		}
		else{
			$prepared_note_description = $note_description;
		}

	$stmt_update_notes = $con->prepare("UPDATE notes SET notes = ?,link = ?,link_word = ?,photo = ?,photo_tag= ? WHERE id = ?");
$stmt_update_notes->bind_param("sssssi", $prepared_note_description,$note_link,$note_link_word,$photo_general,$note_photo_tag,$ref_id);
$stmt_update_notes->execute();

  // insert into logs
  if($stmt_update_notes){
 
 
	$context = 'dictionary';

    // echo logs("DICTIORY",$context.' DESCRIPTION',"EDIT","notes",$ref_id);

}
echo $ref_table_name = $_POST['ref_table_name'];
// checking ref table name for angering id

// checking ref table name for angering id
 
 
	header('Location: ./notes.php?id='.$dictioary_id);
return;
}


// --------------------------------------------------------------------------------
function prepare_notes_with_link($notes,$link_word,$link)
{

	// explode the notes on every ' '
	$link_word = trim($link_word);
	$link_word_original = $link_word;
		//  Replace '&'
		$link_word = str_replace("&",'&amp;',$link_word);
		$link_word_original = str_replace("&",'&amp;',$link_word_original);
		//  less than
		$link_word = str_replace("<",'&lt;',$link_word);
		$link_word_original = str_replace("<",'&lt;',$link_word_original);
		// Grater then
		$link_word = str_replace(">",'&gt;',$link_word);
		$link_word_original = str_replace(">",'&gt;',$link_word_original);

		$link_word=str_replace(" ",'_',$link_word);
	// preprocess text: we remove the complex tag with spaces with a custom tag After processing we revrese the tag to original one before storing to db
	$notes = str_replace('.', ' .',$notes);
	$notes = str_replace('(', '( ',$notes);
	$notes = str_replace(')', ' )',$notes);
	$notes = str_replace('&nbsp;', ' ',$notes);
		$notes = str_replace("\n", " ", $notes);
		$notes = str_replace("\r", "", $notes);

	$notes = str_replace('<span style="text-decoration: underline;">', '<underlinespan>', $notes);
	$notes = str_replace($link_word_original, $link_word, $notes);
	$notes_exploded = explode(' ',$notes);
	$prepared_note = '';
	foreach($notes_exploded as $word)
	{
		// explode to get the opening and closing tags if any except <sub> and <sup> since they are part of word
		$clean_word = strip_tags($word,'<sup><sub>');
		if($clean_word!=""){
			// if the word consist NOT only of tags then seperate tag and text
			$tags_arrray = explode($clean_word,$word);
			// if the clean text is link word then wrap a hyperlink tag around it
			if(strcasecmp($link_word,$clean_word)==0)
			{
				$prepared_word = '<a href="'.$link.'" target="_blank">'.$clean_word.'</a>';

			}
			else{
				// if the clean text is NOT THE link word then it remains the same
				$prepared_word = $clean_word;
			}
			// append a space, then append opening tag, then the text, then the closing tag
			$prepared_note=$prepared_note.' '.$tags_arrray[0].$prepared_word.$tags_arrray[1];
		}
		else{
			// if the word consist only of tags then just append it following a space 
			$prepared_note=$prepared_note.' '.$word;

		}
		
	}
	$prepared_note = str_replace($link_word,$link_word_original, $prepared_note);
	$prepared_note = str_replace('<underlinespan>','<span style="text-decoration: underline;">', $prepared_note);
	$prepared_note = str_replace(' .','.', $prepared_note);
	$prepared_note = str_replace('( ','(', $prepared_note);
	$prepared_note = str_replace(' ) ',')', $prepared_note);
	return $prepared_note;
}