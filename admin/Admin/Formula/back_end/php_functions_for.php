<?php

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

	$link_word = str_replace(" ",'_',$link_word);
	// preprocess text: we remove the complex tag with spaces with a custom tag After processing we revrese the tag to original one before storing to db
	$notes = str_replace('.', ' .',$notes);
	$notes = str_replace('(', '( ',$notes);
	$notes = str_replace(')', ' )',$notes);
		$notes = str_replace('&nbsp;', ' ',$notes);
		$notes = str_replace("\n", " ", $notes);
		$notes = str_replace("\r", "", $notes);
		 
	$notes = str_replace('<span style="text-decoration: underline;">', '<underlinespan>', $notes);
	$notes = str_replace($link_word_original, $link_word, $notes);
	$notes_exploded = explode(" ",$notes);
	// print_r($notes_exploded) ;
	// return;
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




 