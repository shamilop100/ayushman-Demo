


<!--  php function for rendering division -->


<?php

function render_notes($heading,$description ){

$notes='<div class="well" style="background-color: #f9fcf9;">
<b>'.$heading.'</b>
<div class="row">
    <div class="col-md-12">
        <div class="form-group label-floating">
            <label class="control-label">Description</label>
            <textarea cols="40" rows="5"   name="'.$description.'" class="form-control textarea_tinymce"></textarea>
        </div>
    </div>
</div>

</div>';
return $notes;

}
?>