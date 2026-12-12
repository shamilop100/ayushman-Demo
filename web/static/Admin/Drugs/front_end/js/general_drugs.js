//script for general grugs 
//




// function for edit note modal

function edit_note_modal(note_id) {
    // alert(note_id);
    document.getElementById("spin_image").setAttribute("class", "lds-facebook");
    $.ajax({
        type: "POST",
        url: "General_drugs/ajax_for _drugs.php",
        data: "note_id=" + note_id,
        cache: false,

        success: function(response) {
            if (response) {
                document.getElementById("spin_image").setAttribute("class", "");
                $("#modalEdit_description").modal("show");
                $("#results_edit_note").html(response);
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


        }

    });
}



// function for edit note modal without form

function edit_note_modalwithout_form(id_of_table_edited, modal_id, folder_name) {
    // alert(modal_id + id_of_table_edited);
    document.getElementById("spin_image").setAttribute("class", "lds-facebook");
    // alert(folder_name + "/ajax_for_" + modal_id + ".php" + id_of_table_edited);
    $.ajax({
        type: "POST",
        url: folder_name + "/ajax_for_" + modal_id + ".php",

        data: "id_of_table_edited=" + id_of_table_edited,
        cache: false,

        success: function(response) {
            if (response) {
                document.getElementById("spin_image").setAttribute("class", "");
                $("#" + modal_id).modal("show");
                // alert(response);
                $("#" + modal_id + "1").html(response);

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


        }

    });
}


// function for deleting the image of table
function delete_image(image_id, new_icon_name_hidden_filed_id, id_of_button_to_hide) {


    if (confirm("Are you sure")) {
        //1. set the image src attribute to the 'noimage.png'
        document.getElementById(image_id).setAttribute("src", "../images/No_Image.png");
        // 2. set the newimage hidden field to 'noimage' 
        document.getElementById(new_icon_name_hidden_filed_id).setAttribute("value", "../images/No_Image.png");

        // hide delete icon when cilck delete

        $("#" + id_of_button_to_hide).attr('style', 'display:none');
    }

}





// function for changing image when click change file
function readURL(input, preview_img_id, id_of_button_to_hide, id_of_button_to_show) {

    // alert(id_of_button_to_hide);
    if (input.files && input.files[0]) {
        var reader = new FileReader();

        reader.onload = function(e) {
            $('#' + preview_img_id).attr('src', e.target.result);
        }

        reader.readAsDataURL(input.files[0]);
    }





    // hide and show of icons
    $("#" + id_of_button_to_hide).attr('style', 'display:none');
    $("#" + id_of_button_to_show).attr('style', 'display:block');


}



// function for reset image when click reload icon in edit modal

function reset_image_fnc(old_iamge, id_of_imageTag, id_of_button_to_hide, id_of_button_to_show, id_of_file_input) {
    // 1 . get the value of image on database , that stored in text feild as hiiden
    var image_path = $('#' + old_iamge).val();

    // 2 . set the value to the image tag
    $('#' + id_of_imageTag).attr('src', image_path);
    // hide and show of icons
    $("#" + id_of_button_to_hide).attr('style', 'display:none');
    $("#" + id_of_button_to_show).attr('style', 'display:block');

    //   alert(id_of_file_input);
    document.getElementById(id_of_file_input).value = "";


}


// section for text aera editing option that in tinymce pluggin
tinymce.init({
    selector: '.textarea_tinymce',
    plugins: "paste",
    menubar: false,
    toolbar: true,
    paste_as_text: true,
    toolbar: 'bold italic underline |superscript | subscript'
});







// function for show notes modal

function open_notes_modal(note_id, tableName) {
    // alert(note_id);

    document.getElementById("spin_image").setAttribute("class", "lds-facebook");
    $.ajax({
        type: "POST",
        url: "../../../modal_notes_view.php",
        data: "note_id=" + note_id + "&tableName=" + tableName,
        cache: false,

        success: function(response) {
            // alert(response);
            if (response) {
                document.getElementById("spin_image").setAttribute("class", "");
                $("#modal_view_notesMain").modal("show");
                $("#note_view_description").html(response);
            }
        }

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

    document.getElementById("spin_image").setAttribute("class", "lds-facebook");
    // alert(folder_name + "/ajax_for_" + modal_id + ".php" + id_of_table_edited);
    $.ajax({
        type: "POST",
        url: "ajax_for_editing_notes.php",

        data: "id_of_table_edited" + modal_id + "=" + id_of_table_edited,
        cache: false,

        success: function(response) {
            // alert(response);
            if (response) {
                document.getElementById("spin_image").setAttribute("class", "");
                $("#" + modal_id).modal("show");
                $("#" + modal_id + "1").html(response);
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


        }

    });
}