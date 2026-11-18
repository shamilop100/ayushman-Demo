

<!-- function for edit modal  for notes/discription without form -->
<?php
function generate_names_modal($note_heading,$note_description,$note_link,$note_link_word,$note_photo_edit,$note_photo_tag,$part_used_id,$note_id)
{
    $edit_note_section2='';
	$edit_note_section1= '<div class="well" style="background-color: #f9fcf9;">
    <div class="row">
        <div class="col-md-12">
            <div class="form-group label-floating">
                <label class="control-label">Heading</label>
                <input type="text" id="note_heading" name="note_heading" class="form-control" value="'.$note_heading.'">

            </div>
        </div>
    </div>
</div>
<div class="well" style="background-color: #f9fcf9;">
    <div class="row">
        <div class="col-md-12">
            <div class="form-group label-floating">
                <label class="control-label">Description</label>
                <textarea cols="40" rows="5" id="note_description" name="note_description" class="form-control textarea_tinymce">'.strip_tags($note_description,'<sub><sup><strong><span><em><p>').'</textarea>
            </div>
        </div>
    </div>
    <div class="row">
        <div class="col-md-6">
            <div class="form-group label-floating">
                <label class="control-label">Link</label>
                <input type="text" id="note_link" name="note_link" class="form-control" value="'.$note_link.'">
            </div>
        </div>

        <div class="col-md-6">
            <div class="form-group label-floating">
                <label class="control-label">Link Word</label>
                <input type="text" id="note_link_word" name="note_link_word" class="form-control" value="'.$note_link_word.'">
            </div>
        </div>
    </div>
</div>
<div class="well" style="background-color: #f9fcf9;">
    <div class="row">
        <div class="col-md-6">
            <div><br>
                <label>Select Image</label>
                <input type="file" id="note_photo_edit" name="note_photo_edit" onchange="readURL(this,\'edit_img_view\',\'delete_icon_image_note\',\'undo_icon_image_note\');" >
                <img src="'.$note_photo_edit.'" width="100px"  id="edit_img_view">
                <input type="hidden" name="old_note_image" id="old_note_image" value="'.$note_photo_edit.'">
                <input type="hidden" name="new_note_image"  id="new_note_image" value="'.$note_photo_edit.'">

                <input type="hidden" name="part_used_id"  id="part_used_id" value="'.$part_used_id.'">
                <input type="hidden" name="notes_id"  id="notes_id" value="'.$note_id.'">
                ';             

                if($note_photo_edit!="../images/No_Image.png"){
                   $edit_note_section2= "<a onclick=\"delete_image('edit_img_view','new_note_image','delete_icon_image_note');\" id=\"delete_icon_image_note\"><i class='fa fa-trash' style='color:red'></i></a>
                   <a onclick=\"reset_image_fnc('old_note_image','edit_img_view','undo_icon_image_note','delete_icon_image_note','note_photo_edit');\" style=\"display:none;\"   id=\"undo_icon_image_note\"><i class='fa fa-undo' style='color:black' ></i></a>
 ";

                    }         
    $edit_note_section3= '</div>
        </div>
        <div class="col-md-6">
            <div class="form-group label-floating">
                <label class="control-label">Photo Tag</label>
                <input type="text" id="note_photo_tag" name="note_photo_tag" class="form-control" value="'.$note_photo_tag.'">
            </div>
        </div>
    </div>
</div>';
return $edit_note_section1.$edit_note_section2.$edit_note_section3;
}

 


function generate_names_modal_description($note_heading,$note_description,$note_link,$note_link_word,$note_photo_edit,$note_photo_tag,$part_used_id,$note_id,$desctipion)
{
    $edit_note_section2='';
	$edit_note_section1= '<div class="well" style="background-color: #f9fcf9;">
    <div class="row">
        <div class="col-md-12">
            <div class="form-group label-floating">
                <label class="control-label">Heading</label>
                <input type="text" id="note_heading" name="note_heading" class="form-control" value="'.$note_heading.'">

            </div>
        </div>
    </div>
</div><div class="well" style="background-color: #f9fcf9;">
<div class="row">
<div class="col-md-12">
    <div class="form-group label-floating">
        <label class="control-label">Notes</label>
        <textarea cols="40" rows="5" id="description" name="description" class="form-control textarea_tinymce">'.strip_tags($desctipion,'<sub><sup><strong><span><em>').'</textarea>
    </div>
</div>
</div></div>
<div class="well" style="background-color: #f9fcf9;">
    <div class="row">
        <div class="col-md-12">
            <div class="form-group label-floating">
                <label class="control-label">Description</label>
                <textarea cols="40" rows="5" id="note_description" name="note_description" class="form-control textarea_tinymce">'.strip_tags($note_description,'<sub><sup><strong><span><em>').'</textarea>
            </div>
        </div>
    </div>
    <div class="row">
        <div class="col-md-6">
            <div class="form-group label-floating">
                <label class="control-label">Link</label>
                <input type="text" id="note_link" name="note_link" class="form-control" value="'.$note_link.'">
            </div>
        </div>

        <div class="col-md-6">
            <div class="form-group label-floating">
                <label class="control-label">Link Word</label>
                <input type="text" id="note_link_word" name="note_link_word" class="form-control" value="'.$note_link_word.'">
            </div>
        </div>
    </div>
</div>
<div class="well" style="background-color: #f9fcf9;">
    <div class="row">
        <div class="col-md-6">
            <div><br>
                <label>Select Image</label>
                <input type="file" id="note_photo_edit" name="note_photo_edit" onchange="readURL(this,\'edit_img_view\',\'delete_icon_image_note\',\'undo_icon_image_note\');" >
                <img src="'.$note_photo_edit.'" width="100px"  id="edit_img_view">
                <input type="hidden" name="old_note_image" id="old_note_image" value="'.$note_photo_edit.'">
                <input type="hidden" name="new_note_image"  id="new_note_image" value="'.$note_photo_edit.'">

                <input type="hidden" name="part_used_id"  id="part_used_id" value="'.$part_used_id.'">
                <input type="hidden" name="notes_id"  id="notes_id" value="'.$note_id.'">
                ';             

                if($note_photo_edit!="../images/No_Image.png"){
                   $edit_note_section2= "<a onclick=\"delete_image('edit_img_view','new_note_image','delete_icon_image_note');\" id=\"delete_icon_image_note\"><i class='fa fa-trash' style='color:red'></i></a>
                   <a onclick=\"reset_image_fnc('old_note_image','edit_img_view','undo_icon_image_note','delete_icon_image_note','note_photo_edit');\" style=\"display:none;\"   id=\"undo_icon_image_note\"><i class='fa fa-undo' style='color:black' ></i></a>
 ";

                    }         
    $edit_note_section3= '</div>
        </div>
        <div class="col-md-6">
            <div class="form-group label-floating">
                <label class="control-label">Photo Tag</label>
                <input type="text" id="note_photo_tag" name="note_photo_tag" class="form-control" value="'.$note_photo_tag.'">
            </div>
        </div>
    </div>
</div>';
return $edit_note_section1.$edit_note_section2.$edit_note_section3;
}


?>

 