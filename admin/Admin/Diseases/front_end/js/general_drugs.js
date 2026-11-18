//script for general grugs
//

// function for edit note modal

function edit_note_modal(note_id) {
	// alert(note_id);
	document.getElementById('spin_image').setAttribute('class', 'lds-facebook');
	$.ajax({
		type: 'POST',
		url: 'General_drugs/ajax_for _drugs.php',
		data: 'note_id=' + note_id,
		cache: false,

		success: function(response) {
			if (response) {
				document.getElementById('spin_image').setAttribute('class', '');
				$('#modalEdit_description').modal('show');
				$('#results_edit_note').html(response);
			}
			tinyMCE.remove();
			tinymce.init({
				selector: '.textarea_tinymce',
				plugins: 'paste',
				menubar: false,
				toolbar: true,
				paste_as_text: true,
				toolbar: 'bold italic underline |superscript | subscript',
			});
		},
	});
}

// function for edit note modal without form

function edit_note_modalwithout_form(id_of_table_edited, modal_id, folder_name) {
	alert(modal_id + id_of_table_edited);
	document.getElementById('spin_image').setAttribute('class', 'lds-facebook');
	// alert(folder_name + "/ajax_for_" + modal_id + ".php" + id_of_table_edited);
	$.ajax({
		type: 'POST',
		url: folder_name + '/ajax_for_' + modal_id + '.php',

		data: 'id_of_table_edited=' + id_of_table_edited,
		cache: false,

		success: function(response) {
			if (response) {
				document.getElementById('spin_image').setAttribute('class', '');
				$('#' + modal_id).modal('show');
				// alert(response);
				$('#' + modal_id + '1').html(response);
			}
			tinyMCE.remove();
			tinymce.init({
				selector: '.textarea_tinymce',
				plugins: 'paste',
				menubar: false,
				toolbar: true,
				paste_as_text: true,
				toolbar: 'bold italic underline |superscript | subscript',
			});
		},
	});
}

// function for deleting the image of table
function delete_image(image_id, new_icon_name_hidden_filed_id, id_of_button_to_hide) {
	if (confirm('Are you sure')) {
		//1. set the image src attribute to the 'noimage.png'
		document.getElementById(image_id).setAttribute('src', '../images/No_Image.png');
		// 2. set the newimage hidden field to 'noimage'
		document.getElementById(new_icon_name_hidden_filed_id).setAttribute('value', '../images/No_Image.png');

		// hide delete icon when cilck delete

		$('#' + id_of_button_to_hide).attr('style', 'display:none');
	}
}

// function for changing image when click change file
function readURL(input, preview_img_id, id_of_button_to_hide, id_of_button_to_show) {
	// alert(id_of_button_to_hide);
	if (input.files && input.files[0]) {
		var reader = new FileReader();

		reader.onload = function(e) {
			$('#' + preview_img_id).attr('src', e.target.result);
		};

		reader.readAsDataURL(input.files[0]);
	}

	// hide and show of icons
	$('#' + id_of_button_to_hide).attr('style', 'display:none');
	$('#' + id_of_button_to_show).attr('style', 'display:block');
}

// function for reset image when click reload icon in edit modal

function reset_image_fnc(old_iamge, id_of_imageTag, id_of_button_to_hide, id_of_button_to_show, id_of_file_input) {
	// 1 . get the value of image on database , that stored in text feild as hiiden
	var image_path = $('#' + old_iamge).val();

	// 2 . set the value to the image tag
	$('#' + id_of_imageTag).attr('src', image_path);
	// hide and show of icons
	$('#' + id_of_button_to_hide).attr('style', 'display:none');
	$('#' + id_of_button_to_show).attr('style', 'display:block');

	//   alert(id_of_file_input);
	document.getElementById(id_of_file_input).value = '';
}

// section for text aera editing option that in tinymce pluggin
tinymce.init({
	selector: '.textarea_tinymce',
	plugins: 'paste',
	menubar: false,
	toolbar: true,
	paste_as_text: true,
	toolbar: 'bold italic underline |superscript | subscript',
});

// function for show notes modal

function open_notes_modal(note_id, tableName) {
	// alert(note_id);

	document.getElementById('spin_image').setAttribute('class', 'lds-facebook');
	$.ajax({
		type: 'POST',
		url: '../../../modal_notes_view.php',
		data: 'note_id=' + note_id + '&tableName=' + tableName,
		cache: false,

		success: function(response) {
			// alert(response);
			if (response) {
				document.getElementById('spin_image').setAttribute('class', '');
				$('#modal_view_notesMain').modal('show');
				$('#note_view_description').html(response);
			}
		},
	});
}

// function for edit with notes and main heading

function edit_notes_with_main_head(id_of_table_edited, modal_id) {
	// alert(modal_id + id_of_table_edited);

	document.getElementById('spin_image').setAttribute('class', 'lds-facebook');
	// alert(folder_name + "/ajax_for_" + modal_id + ".php" + id_of_table_edited);
	$.ajax({
		type: 'POST',
		url: 'ajax_for_editing_notes.php',

		data: 'id_of_table_edited' + modal_id + '=' + id_of_table_edited,
		cache: false,

		success: function(response) {
			// alert(response);
			if (response) {
				document.getElementById('spin_image').setAttribute('class', '');
				$('#' + modal_id).modal('show');
				$('#' + modal_id + '1').html(response);
			}

			tinyMCE.remove();
			tinymce.init({
				selector: '.textarea_tinymce',
				plugins: 'paste',
				menubar: false,
				toolbar: true,
				paste_as_text: true,
				toolbar: 'bold italic underline |superscript | subscript',
			});
		},
	});
}

// function for viewing of other or general names of SECTIONS

function open_notes_names(type_of_content, content_id) {
	// alert(content_id);
	// $("#modal_show_names").modal("show");

	// alert(refid);
	document.getElementById('spin_image').setAttribute('class', 'lds-facebook');
	// alert(folder_name + "/ajax_for_" + modal_id + ".php" + id_of_table_edited);
	$.ajax({
		type: 'POST',
		url: 'ajax_for_sections.php',

		data: 'type_of_content=' + type_of_content + '&content_id=' + content_id,
		cache: false,

		success: function(response) {
			// alert(response);
			if (response) {
				document.getElementById('spin_image').setAttribute('class', '');
				$('#modal_show_names').modal('show');
				$('#content_result_names').html(response);
			}
		},
	});
}

// editing contents

// AJAX FOR EDITTING THE Single Drug

function edit_content(id_content, content_type) {
	// alert(id_content);

	document.getElementById('spin_image').setAttribute('class', 'lds-facebook');

	$.ajax({
		type: 'POST',
		url: 'Single_drug/ajax_for_single_drug.php',

		data: 'id_content=' + id_content + '&content_type=' + content_type,
		cache: false,

		success: function(response) {
			// alert(response);
			if (response) {
				document.getElementById('spin_image').setAttribute('class', '');
				$('#modalEdit_drug').modal('show');
				$('#content_edit_result').html(response);
			}
			tinyMCE.remove();
			tinymce.init({
				selector: '.textarea_tinymce',
				plugins: 'paste',
				menubar: false,
				toolbar: true,
				paste_as_text: true,
				toolbar: 'bold italic underline |superscript | subscript',
			});
		},
	});
}

// change formula when adding formula

function change_formula(id) {
	// alert(id);

	$.ajax({
		type: 'POST',
		url: 'Fomulations/ajax_for_formulations.php',

		data: 'formula_id=' + id,
		cache: false,

		success: function(response) {
			// alert(response);

			$('#change_section').html(response);
		},
	});
}

// / change formula when edit formula

function change_formula_edit(id) {
	// alert(id);

	$.ajax({
		type: 'POST',
		url: 'Fomulations/ajax_for_formulations.php',

		data: 'formula_id_edit=' + id,
		cache: false,

		success: function(response) {
			// alert(response);

			$('#change_section_edit').html(response);
		},
	});
}

// AJAX FOR EDITTING THE Formulas
function edit_formula(id_content) {
	// alert(id_content);

	document.getElementById('spin_image').setAttribute('class', 'lds-facebook');

	$.ajax({
		type: 'POST',
		url: 'Fomulations/ajax_for_formulations.php',

		data: 'id_content=' + id_content,
		cache: false,

		success: function(response) {
			// alert(response);
			if (response) {
				document.getElementById('spin_image').setAttribute('class', '');
				$('#modalEdit_formula').modal('show');
				$('#content_edit_result_form').html(response);
			}
			tinyMCE.remove();
			tinymce.init({
				selector: '.textarea_tinymce',
				plugins: 'paste',
				menubar: false,
				toolbar: true,
				paste_as_text: true,
				toolbar: 'bold italic underline |superscript | subscript',
			});
		},
	});
}

// AJAX FOR EDITTING anonymouse THE Formulas
function edit_anon_formula(id_content) {
	// alert(id_content);

	document.getElementById('spin_image').setAttribute('class', 'lds-facebook');

	$.ajax({
		type: 'POST',
		url: 'Anonymous_Fomulations/ajax_for_formulations.php',

		data: 'id_content=' + id_content,
		cache: false,

		success: function(response) {
			// alert(response);
			if (response) {
				document.getElementById('spin_image').setAttribute('class', '');
				$('#modalEdit_anoo_formula').modal('show');
				$('#content_anony_form').html(response);
			}
			tinyMCE.remove();
			tinymce.init({
				selector: '.textarea_tinymce',
				plugins: 'paste',
				menubar: false,
				toolbar: true,
				paste_as_text: true,
				toolbar: 'bold italic underline |superscript | subscript',
			});
		},
	});
}

// ajax for get category and sub category when channge the suppliments name . in add suppliments
function change_suppliments(id) {
	// alert(id);

	$.ajax({
		type: 'POST',
		url: 'Suppliments/ajax_for_suppliments.php',

		data: 'suppl_id=' + id,
		cache: false,

		success: function(response) {
			// alert(response);

			$('#change_section_sippli').html(response);
		},
	});
}

// ajax for edit suppliments
function edit_suppliments(id_content) {
	// alert(id_content);

	document.getElementById('spin_image').setAttribute('class', 'lds-facebook');

	$.ajax({
		type: 'POST',
		url: 'Suppliments/ajax_for_suppliments.php',

		data: 'id_content=' + id_content,
		cache: false,

		success: function(response) {
			// alert(response);
			if (response) {
				document.getElementById('spin_image').setAttribute('class', '');
				$('#modalEdit_suppliments').modal('show');
				$('#content_edit_result_form_suppli').html(response);
			}
			tinyMCE.remove();
			tinymce.init({
				selector: '.textarea_tinymce',
				plugins: 'paste',
				menubar: false,
				toolbar: true,
				paste_as_text: true,
				toolbar: 'bold italic underline |superscript | subscript',
			});
		},
	});
}

// cahnge category and sub category when edit suppliments
function change_suppliments_edit(id) {
	// alert(id);

	$.ajax({
		type: 'POST',
		url: 'Suppliments/ajax_for_suppliments.php',

		data: 'suppl_id_edit=' + id,
		cache: false,

		success: function(response) {
			// alert(response);

			$('#change_section_sippli_edit').html(response);
		},
	});
}

// ajax for edit Modern Medicine
function edit_modern_med(id_content) {
	// alert(id_content);

	document.getElementById('spin_image').setAttribute('class', 'lds-facebook');

	$.ajax({
		type: 'POST',
		url: 'Modern_medicine/ajax_for_modern_medicine.php',

		data: 'id_content=' + id_content,
		cache: false,

		success: function(response) {
			// alert(response);
			if (response) {
				document.getElementById('spin_image').setAttribute('class', '');
				$('#modalEdit_modern_med').modal('show');
				$('#modalEdit_modern_med_result').html(response);
			}

			tinyMCE.remove();
			tinymce.init({
				selector: '.textarea_tinymce',
				plugins: 'paste',
				menubar: false,
				toolbar: true,
				paste_as_text: true,
				toolbar: 'bold italic underline |superscript | subscript',
			});
		},
	});
}

// function for change input box, select box, when click check box, in add modalities

function change_select(value) {
	// 1. select select box
	var select_box = document.querySelector('#select_for_mod');
	// 2. select text check box
	var input_box = document.querySelector('#input_for_mod');

	if (value == 'select') {
		// alert("select");
		// when click botton on modality text box and its unchecked

		// 3 . remove disable attribute
		select_box.removeAttribute('disabled');

		// 4. and set its as disable
		input_box.setAttribute('disabled', '');

		// 5. remove name attributes of text box
		input_box.removeAttribute('name');

		// 6 . set name attribute of select box
		select_box.setAttribute('name', 'mod_mod_name');

		// 7. Set value is null of text

		document.getElementById('input_for_mod').value = '';
	} else {
		// when click botton on select box

		// 7. disable select box
		select_box.setAttribute('disabled', '');
		// 8 . enalbe  input box
		input_box.removeAttribute('disabled');
		//  9. set name of input box
		input_box.setAttribute('name', 'mod_mod_name');
		// 10. remove name of select box
		select_box.removeAttribute('name');

		// 11. Set value null of select box
		document.getElementById('select_for_mod').value = '';
	}
}

// function for change input box, select box, when click check box, in Edit modalities

function change_select_edit(value) {
	// 1. select select box
	var select_box = document.querySelector('#select_for_mod_edit');
	// 2. select text check box
	var input_box = document.querySelector('#input_for_mod_edit');

	if (value == 'select') {
		// alert("select");
		// when click botton on modality text box and its unchecked

		// 3 . remove disable attribute
		select_box.removeAttribute('disabled');

		// 4. and set its as disable
		input_box.setAttribute('disabled', '');

		// 5. remove name attributes of text box
		input_box.removeAttribute('name');

		// 6 . set name attribute of select box
		select_box.setAttribute('name', 'mod_mod_name');

		// 7. Set value is null of text

		document.getElementById('input_for_mod_edit').value = '';
	} else {
		// when click botton on select box

		// 7. disable select box
		select_box.setAttribute('disabled', '');
		// 8 . enalbe  input box
		input_box.removeAttribute('disabled');
		//  9. set name of input box
		input_box.setAttribute('name', 'mod_mod_name');
		// 10. remove name of select box
		select_box.removeAttribute('name');

		// 11. Set value null of select box
		document.getElementById('select_for_mod_edit').value = '';
	}
}

// ajax for get 	Modality Under when channge the modality name . in add modality
function change_modality(id) {
	// alert(id);

	$.ajax({
		type: 'POST',
		url: 'Modalities/ajax_for_modalities.php',

		data: 'mod_id=' + id,
		cache: false,

		success: function(response) {
			// alert(response);

			$('#change_section_modaltity').html(response);
		},
	});
}

// ajax for get 	Modality Under when channge the modality name . in Edit modality
function change_modality_edit(id) {
	// alert(id);

	$.ajax({
		type: 'POST',
		url: 'Modalities/ajax_for_modalities.php',

		data: 'mod_id_edit=' + id,
		cache: false,

		success: function(response) {
			// alert(response);

			$('#change_section_modaltity_edit').html(response);
		},
	});
}

// ajax for edit Modality
function edit_modality(id_content) {
	// alert(id_content);

	document.getElementById('spin_image').setAttribute('class', 'lds-facebook');

	$.ajax({
		type: 'POST',
		url: 'Modalities/ajax_for_modalities.php',

		data: 'id_content=' + id_content,
		cache: false,

		success: function(response) {
			// alert(response);
			if (response) {
				document.getElementById('spin_image').setAttribute('class', '');
				$('#modalEdit_modality').modal('show');
				$('#content_edit_result_form_modal').html(response);
			}

			tinyMCE.remove();
			tinymce.init({
				selector: '.textarea_tinymce',
				plugins: 'paste',
				menubar: false,
				toolbar: true,
				paste_as_text: true,
				toolbar: 'bold italic underline |superscript | subscript',
			});
		},
	});
}

// change section single drugs, suppliments, and formulation when adding medicine used
function getTypeDetailsss(select_value) {
	if (select_value == 0) {
		document.getElementById('single_drug').style.display = 'block';

		document.getElementById('suppliments').style.display = 'none';
		document.getElementById('Formula').style.display = 'none';
		document.getElementById('change_other').style.display = 'none';
	}
	if (select_value == 1) {
		document.getElementById('suppliments').style.display = 'block';

		document.getElementById('single_drug').style.display = 'none';
		document.getElementById('Formula').style.display = 'none';
		document.getElementById('change_other').style.display = 'none';
	}
	if (select_value == 2) {
		document.getElementById('Formula').style.display = 'block';

		document.getElementById('single_drug').style.display = 'none';
		document.getElementById('suppliments').style.display = 'none';
		document.getElementById('change_other').style.display = 'none';
	}
	if (select_value == 3) {
		document.getElementById('change_other').style.display = 'block';

		document.getElementById('single_drug').style.display = 'none';
		document.getElementById('suppliments').style.display = 'none';
		document.getElementById('Formula').style.display = 'none';
	}
}

// change section single drugs, suppliments, and formulation when edit medicine used
function getTypeDetails_edit(select_value) {
	if (select_value == 0) {
		document.getElementById('single_drug_edit').style.display = 'block';

		document.getElementById('suppliments_edit').style.display = 'none';
		document.getElementById('Formula_edit').style.display = 'none';
		document.getElementById('change_other_edit').style.display = 'none';
	}
	if (select_value == 1) {
		document.getElementById('suppliments_edit').style.display = 'block';

		document.getElementById('single_drug_edit').style.display = 'none';
		document.getElementById('Formula_edit').style.display = 'none';
		document.getElementById('change_other_edit').style.display = 'none';
	}
	if (select_value == 2) {
		document.getElementById('Formula_edit').style.display = 'block';

		document.getElementById('single_drug_edit').style.display = 'none';
		document.getElementById('suppliments_edit').style.display = 'none';
		document.getElementById('change_other_edit').style.display = 'none';
	}
	if (select_value == 3) {
		document.getElementById('change_other_edit').style.display = 'block';

		document.getElementById('single_drug_edit').style.display = 'none';
		document.getElementById('suppliments_edit').style.display = 'none';
		document.getElementById('Formula_edit').style.display = 'none';
	}
}

// ajax for changing formula SOA when add medicine Used

function change_formulas(id_content) {
	// alert(id_content);

	$.ajax({
		type: 'POST',
		url: 'Modalities/ajax_for_modalities.php',

		data: 'id_content_formula=' + id_content,
		cache: false,

		success: function(response) {
			// alert(response);
			if (response) {
				$('#change_formulasSom').html(response);
			}
		},
	});
}

// ajax for changing formula SOA when add medicine Used

function change_formulas_edit(id_content) {
	// alert(id_content);

	$.ajax({
		type: 'POST',
		url: 'Modalities/ajax_for_modalities.php',

		data: 'id_content_formula=' + id_content,
		cache: false,

		success: function(response) {
			// alert(response);
			if (response) {
				$('#change_formulasSom_edit').html(response);
			}
		},
	});
}

// ajax for showing medicine used names on modality
function show_med_used(id_content) {
	// alert(id_content);

	document.getElementById('spin_image').setAttribute('class', 'lds-facebook');

	$.ajax({
		type: 'POST',
		url: 'Modalities/ajax_for_modalities.php',

		data: 'id_show_med_used=' + id_content,
		cache: false,

		success: function(response) {
			// alert(response);
			if (response) {
				document.getElementById('spin_image').setAttribute('class', '');
				$('#modal_show_medicine').modal('show');
				$('#show_medicine_used').html(response);
			}
		},
	});
}

// ajax for showing medicine used names on modality
function add_medicine_used(id_content, name) {
	// alert(id_content);

	var input_box = document.querySelector('#select_for_mod_med_ref');
	var input_box_for_name = document.querySelector('#select_for_mod_med_refs');
	input_box.setAttribute('value', id_content);
	input_box_for_name.setAttribute('value', name);

	$('#modalAdd_medicineUsed').modal('show');
}

// function for editing medicine used

function edit_medicine_used(id) {
	// alert(id);
	$('#modal_show_medicine').modal('hide');

	$.ajax({
		type: 'POST',
		url: 'Modalities/ajax_for_modalities.php',

		data: 'id_edit_med_used=' + id,
		cache: false,

		success: function(response) {
			// alert(response);
			if (response) {
				$('#modal_edit_medicine_used').modal('show');
				$('#modal_edit_medicine_useds').html(response);
			}
			tinyMCE.remove();
			tinymce.init({
				selector: '.textarea_tinymce',
				plugins: 'paste',
				menubar: false,
				toolbar: true,
				paste_as_text: true,
				toolbar: 'bold italic underline |superscript | subscript',
			});
		},
	});
}

// edit diet and lyf cycle table
function edit_diet_lifestyle(id) {
	// alert(id);

	$.ajax({
		type: 'POST',
		url: 'Diet_and_Lifestyle/ajax_for_diet_and_lifestyle.php',

		data: 'id_diet_edit=' + id,
		cache: false,

		success: function(response) {
			// alert(response);
			if (response) {
				$('#modalEdit_diet').modal('show');
				$('#modalEdit_diet_res').html(response);
			}
		},
	});
}
