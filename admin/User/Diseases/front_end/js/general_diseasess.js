// function for image modal view

function view_image(img, img_tag) {
	$.ajax({
		type: 'POST',
		url: 'General_dis/ajax_image_view.php',

		data: 'img=' + img + '&img_tag=' + img_tag,
		cache: false,

		success: function(response) {
			if (response) {
				// document.getElementById('spin_image').setAttribute('class', '');
				$('#modal_image_view').modal('show');
				$('#image_result').html(response);
			}
		},
		error: function(err) {
			console.log(err);
		},
	});
}

// function for show notes modal

function open_notes_modal(note_id, tableName) {
	// alert(note_id);

	document.getElementById('spin_image').setAttribute('class', 'lds-facebook');
	$.ajax({
		type: 'POST',
		url: '../../../modal_notes_view.php',
		data: 'note_id_user=' + note_id + '&tableName=' + tableName,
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

// function for viewing of other or general names of SECTIONS

function open_notes_names(type_of_content, content_id) {
	// alert(content_id);
	// $("#modal_show_names").modal("show");

	// alert(refid);
	document.getElementById('spin_image').setAttribute('class', 'lds-facebook');
	// alert(folder_name + "/ajax_for_" + modal_id + ".php" + id_of_table_edited);
	$.ajax({
		type: 'POST',
		url: 'Single_drug/ajax_for_single_drug.php',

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

// show referenece description function

function open_moal_show_ref(refid) {
	$('#modal_show_referenece').modal('show');
	// alert(refid);
	document.getElementById('spin_image').setAttribute('class', 'lds-facebook');
	// alert(folder_name + "/ajax_for_" + modal_id + ".php" + id_of_table_edited);
	$.ajax({
		type: 'POST',
		url: 'Contents/ajax_for_contents.php',

		data: 'refid=' + refid,
		cache: false,

		success: function(response) {
			// alert(response);
			if (response) {
				document.getElementById('spin_image').setAttribute('class', '');

				$('#content_result').html(response);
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
