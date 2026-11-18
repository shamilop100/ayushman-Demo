// function for image modal view

function image_view(image, image_tag) {
    // alert(image_tag);
    // Get the modal
    var modal = document.getElementById("modal_view_image");

    // Get the image and insert it inside the modal - use its "alt" text as a caption


    var modalImg = document.getElementById("img01");

    var captionText = document.getElementById("caption");

    modal.style.display = "block";
    modalImg.src = image.src;
    captionText.innerHTML = image_tag;


    // Get the <span> element that closes the modal
    var span = document.getElementsByClassName("close")[0];

    // When the user clicks on <span> (x), close the modal
    span.onclick = function() {

        modal.style.display = "none";
    }
    document.getElementById('modal_view_image').onclick = function(e) {

        if (e.target != document.getElementById('img01')) {
            // alert("clicked otside");
            modal.style.display = "none";
            // modal.style.display = "none";
        } else {
            // alert("clicked inside");
        }


    }
}




// function for show notes modal

function open_notes_modal(note_id, tableName) {
    // alert(note_id);

    document.getElementById("spin_image").setAttribute("class", "lds-facebook");
    $.ajax({
        type: "POST",
        url: "../../../modal_notes_view.php",
        data: "note_id_user=" + note_id + "&tableName=" + tableName,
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



// function for viewing of other or general names of contents


function open_notes_names(type_of_content, content_id) {

    // alert(content_id);
    // $("#modal_show_names").modal("show");

    // alert(refid);
    document.getElementById("spin_image").setAttribute("class", "lds-facebook");
    // alert(folder_name + "/ajax_for_" + modal_id + ".php" + id_of_table_edited);
    $.ajax({
        type: "POST",
        url: "Contents/ajax_for_contents.php",

        data: "type_of_content=" + type_of_content + "&content_id=" + content_id,
        cache: false,

        success: function(response) {
            // alert(response);
            if (response) {
                document.getElementById("spin_image").setAttribute("class", "");
                $("#modal_show_names").modal("show");
                $("#content_result_names").html(response);
            }






        }

    });


}




// show referenece description function

function open_moal_show_ref(refid) {
    $("#modal_show_referenece").modal("show");
    // alert(refid);
    document.getElementById("spin_image").setAttribute("class", "lds-facebook");
    // alert(folder_name + "/ajax_for_" + modal_id + ".php" + id_of_table_edited);
    $.ajax({
        type: "POST",
        url: "Contents/ajax_for_contents.php",

        data: "refid=" + refid,
        cache: false,

        success: function(response) {
            // alert(response);
            if (response) {
                document.getElementById("spin_image").setAttribute("class", "");

                $("#content_result").html(response);
            }






        }

    });
}