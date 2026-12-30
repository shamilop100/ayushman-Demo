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

function open_notes_modal(note_id, tableName, attempt) {
    // alert(note_id);
    attempt = attempt || 1;

    document.getElementById("spin_image").setAttribute("class", "lds-facebook");
    $.ajax({
        type: "POST",
        url: "../../../modal_notes_view.php",
        data: "note_id_user=" + note_id + "&tableName=" + tableName,
        cache: false,
        timeout: 90000, // the free server can need a minute to wake up

        success: function(response) {
            // alert(response);
            document.getElementById("spin_image").setAttribute("class", "");
            if (response) {
                $("#modal_view_notesMain").modal("show");
                $("#note_view_description").html(response);
            }
        },

        error: function() {
            // a server that is starting answers with an error: try again before giving up
            if (attempt < 4) {
                setTimeout(function() {
                    open_notes_modal(note_id, tableName, attempt + 1);
                }, 3000);
                return;
            }
            document.getElementById("spin_image").setAttribute("class", "");
            alert("The note did not load. Please click the icon again.");
        }

    });
}