//script for general grugs
//

// function for edit note modal

function edit_note_modal(note_id, image_folderName) {
    // alert(image_folderName);
    document.getElementById('spin_image').setAttribute('class', 'lds-facebook');
    $.ajax({
        type: 'POST',
        url: 'ajax_for_edit_note.php',
        data: 'note_id=' + note_id + '&image_folderName=' + image_folderName,
        cache: false,

        success: function(response) {
            if (response) {
                // alert(response);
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
    // alert(modal_id + id_of_table_edited);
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
    toolbar: 'bold italic underline | superscript | subscript',
});

// section for adding name of generic in suppliments
tinymce.init({
    selector: '.textarea_suppliments_tinymce',
    plugins: 'paste',
    menubar: false,
    toolbar: true,
    paste_as_text: true,
    toolbar: ' superscript | subscript',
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

// function for edit

// Experimental Pharmacology
// Clinical Pharmacology
// Basic Pharmacology
// Pharmacokinetics
// Pharmacodynamics
// Pharmacovigilance

function edit_experimentl_pharmacology(id_of_table_edited, modal_id) {
    // alert(modal_id + id_of_table_edited);

    document.getElementById('spin_image').setAttribute('class', 'lds-facebook');
    // alert(folder_name + "/ajax_for_" + modal_id + ".php" + id_of_table_edited);
    $.ajax({
        type: 'POST',
        url: 'ajax_for_edit_note.php',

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

// show referenece description function

function open_moal_show_ref(refid) {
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
                $('#modal_show_referenece').modal('show');
                $('#content_result').html(response);
            }
        },
    });
}

// -------------------- area for condents ------------------

// function for change divsion when change type on condents

function getTypeDetails(select_value) {
    // alert(select_value);

    if (select_value == 0) {
        document.getElementById('single_drug').style.display = 'block';

        document.getElementById('suppliments').style.display = 'none';
        document.getElementById('Formula').style.display = 'none';
    }
    if (select_value == 1) {
        document.getElementById('suppliments').style.display = 'block';

        document.getElementById('single_drug').style.display = 'none';
        document.getElementById('Formula').style.display = 'none';
    }
    if (select_value == 2) {
        document.getElementById('Formula').style.display = 'block';

        document.getElementById('single_drug').style.display = 'none';
        document.getElementById('suppliments').style.display = 'none';
    }
}

// function for ajax, change drug name

// 1. create function
// 2 . get valeu of names, pass as variable
// 3.  store names to variable , $language
// 4 . create an array, and store all names of drugs array_names
//  5 .in for each loop, throgh array_names
//  6 . get value of array,
//  7 . and check $names and array.name is same or not
//  8. its not same , get that text box using that name as id , and set value to null

// 9 . go throgh ajax pass, names and get drug name
// 10 . and set to the drug name text box

function set_drugNames(selected_language, drug_name) {
    // alert(selected_language + drug_name);

    var arry_all_language = [
        'common_name',
        'scientific_name',
        'Sanskrit_name',
        'Hindi_name',
        'Urdu_name',
        'Tamil_name',
        'Malayalam_name',
    ];
    arry_all_language.forEach((language) => function_setNull(language, selected_language));

    $.ajax({
        type: 'POST',
        url: 'Contents/ajax_for_contents.php',

        data: 'drug_names=' + drug_name + '&language=' + selected_language,
        cache: false,

        success: function(response) {
            // alert(response);

            $('#drug_name_result').html(response);
        },
    });
    set_legal_status('drug', drug_name);
}

function function_setNull(languages, selected_language) {
    // alert(typeof languages);
    // alert(typeof selected_language);
    console.log('languages =' + languages, '    ' + ' selected_language =' + selected_language);

    if (languages == selected_language) {
        // alert("equal" + selected_language);
    } else {
        // alert("not_equal" + languages);
        $('#' + languages).val('');
    }
}

// adding function for suppliments ajax

function change_suppliments(suppliment_name) {
    // alert(selected_language + drug_name);

    $.ajax({
        type: 'POST',
        url: 'Contents/ajax_for_contents.php',

        data: 'suppliment_name=' + suppliment_name,
        cache: false,

        success: function(response) {
            $('#suppliments_result').html(response);
        },
    });
    set_legal_status('suppliment', suppliment_name);
}

// ajax for change formula

function change_formula(formula_name) {
    // alert(selected_language + drug_name);

    $.ajax({
        type: 'POST',
        url: 'Contents/ajax_for_contents.php',

        data: 'formula_name=' + formula_name,
        cache: false,

        success: function(response) {
            $('#formula_result').html(response);
        },
    });

    set_legal_status('formula', formula_name);
}

// function ajax for legal status

// eg ; if type = drugs, sing_drug_id

function set_legal_status(type, value) {
    // alert(type);
    // alert(value);
    $.ajax({
        type: 'POST',
        url: 'Contents/ajax_for_contents.php',

        data: 'type_of_condent=' + type + '&value=' + value,
        cache: false,

        success: function(response) {
            $('#legal_status_result').html(response);
        },
    });
}

// function for viewing of other or general names of contents

function open_notes_names(type_of_content, content_id) {
    // alert("content_id");
    // $("#modal_show_names").modal("show");

    // alert(refid);
    document.getElementById('spin_image').setAttribute('class', 'lds-facebook');
    // alert(folder_name + "/ajax_for_" + modal_id + ".php" + id_of_table_edited);
    $.ajax({
        type: 'POST',
        url: 'Contents/ajax_for_contents.php',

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

// AJAX FOR EDITTING THE CONTENT TABLE

function edit_content(id_content, content_type) {
    // alert(id_content);

    document.getElementById('spin_image').setAttribute('class', 'lds-facebook');

    $.ajax({
        type: 'POST',
        url: 'Contents/ajax_for_contents.php',

        data: 'id_content=' + id_content + '&content_type=' + content_type,
        cache: false,

        success: function(response) {
            // alert(response);
            if (response) {
                document.getElementById('spin_image').setAttribute('class', '');
                $('#modalEdit_condent').modal('show');
                $('#content_edit_result').html(response);
            }
            tinyMCE.remove()
            tinymce.init({
                selector: '.textarea_tinymce',
                plugins: "paste",
                menubar: false,
                toolbar: true,
                paste_as_text: true,
                toolbar: 'bold italic underline |superscript | subscript'
            });
        },
    });
}

// change viewing division , when edit

function getTypeDetails_edit(select_value) {
    // alert(select_value);

    if (select_value == 0) {
        document.getElementById('single_drug_edit').style.display = 'block';

        document.getElementById('suppliments_edit').style.display = 'none';
        document.getElementById('Formula_edit').style.display = 'none';
    }
    if (select_value == 1) {
        document.getElementById('suppliments_edit').style.display = 'block';

        document.getElementById('single_drug_edit').style.display = 'none';
        document.getElementById('Formula_edit').style.display = 'none';
    }
    if (select_value == 2) {
        document.getElementById('Formula_edit').style.display = 'block';

        document.getElementById('single_drug_edit').style.display = 'none';
        document.getElementById('suppliments_edit').style.display = 'none';
    }
}

// set drug names edit

function set_drugNames_edit(selected_language, drug_name) {
    // alert(selected_language + drug_name);

    var arry_all_language = [
        'common_name_edit',
        'Scientific_name_drug_edit',
        'Sanskrit_name_drug_edit',
        'Hindi_name_drug_edit',
        'Urdu_name_drug_edit',
        'Tamil_name_drug_edit',
        'Malayalam_name_drug_edit',
    ];
    arry_all_language.forEach((language) => function_setNull(language, selected_language));

    $.ajax({
        type: 'POST',
        url: 'Contents/edit_content_ajax.php',

        data: 'drug_names=' + drug_name + '&language=' + selected_language,
        cache: false,

        success: function(response) {
            // alert(response);

            $('#drug_name_result_edit').html(response);
        },
    });
    set_legal_status_edit('drug', drug_name);
}

// change suppliment name when edit

function change_suppliments_edit(suppliment_name) {
    // alert(selected_language + drug_name);

    $.ajax({
        type: 'POST',
        url: 'Contents/edit_content_ajax.php',

        data: 'suppliment_name=' + suppliment_name,
        cache: false,

        success: function(response) {
            $('#suppliments_result_edit').html(response);
        },
    });
    set_legal_status_edit('suppliment', suppliment_name);
}

// formula change

function change_formula_edit(formula_name) {
    // alert(selected_language + drug_name);

    $.ajax({
        type: 'POST',
        url: 'Contents/edit_content_ajax.php',

        data: 'formula_name=' + formula_name,
        cache: false,

        success: function(response) {
            $('#formula_result_edit').html(response);
        },
    });

    set_legal_status_edit('formula', formula_name);
}

// legal status edit

function set_legal_status_edit(type, value) {
    // alert(type);
    // alert(value);
    $.ajax({
        type: 'POST',
        url: 'Contents/edit_content_ajax.php',

        data: 'type_of_condent=' + type + '&value=' + value,
        cache: false,

        success: function(response) {
            // alert(response);
            $('#legal_status_result_edit').html(response);
        },
    });
}