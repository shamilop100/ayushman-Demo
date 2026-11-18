<!-- modal for add medical users table -->

<?php

// selecting datalist data 
$qry2_posiible_complications = $con->prepare("SELECT DISTINCT posiible_complications  FROM modal___complications ");
$qry2_posiible_complications->execute();
$posiible_complications = $qry2_posiible_complications->get_result();
 
?>

<div class="modal fade modal-drug" id="modalAdd_complications">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">

            <div class="container-fluid">
                <div class="row">
                    <div class="col-md-12">
                        <div class="card">
                            <div class="card-header" data-background-color="green">
                                <button type="button" class="close" data-dismiss="modal"
                                    aria-hidden="true">&times;</button>
                                <h4 class="title"> <b> Add Complications </b></h4>
                            </div>
                            <div class="card-content">
                                <form method="post" enctype="multipart/form-data"
                                    action="../back_end/backend_complications.php">
                                    <div class="well" style="background-color: #f9fcf9;">



                                        <div class="row">
                                            <div class="col-md-12">
                                                <div class="form-group label-floating">


                                                    <label class="control-label">Possible Complication</label>

                                                    <input type="text" name="possible_compination" class="form-control"
                                                        list="contra_roa">
                                                    <datalist id="contra_roa">
                                                        <?php

                                                while($posiible=mysqli_fetch_array($posiible_complications))
                                                {
                                                    $posiible_complication=$posiible['posiible_complications'];
                                                ?>

                                                        <option value="<?php echo $posiible_complication; ?>" />
                                                        <?php } ?>
                                                    </datalist>

                                                </div>
                                            </div>
                                        </div>
                                    </div>

                                    <?php include 'complication_function.php';  
                                    
                                    echo    render_notes("Complication Notes","description_complication" );
                                    echo    render_notes("Possible Cause","description_possible_cause" );
                                    echo    render_notes("Management","description_management" );


                                        ?>
                                    <div class="well" style="background-color: #f9fcf9;">
                                        <div class="row">
                                            <div class="col-md-6">
                                                <div class="form-group label-floating">
                                                    <label class="control-label">Link</label>
                                                    <input type="text" name="link_complication" class="form-control">
                                                </div>
                                            </div>

                                            <div class="col-md-6">
                                                <div class="form-group label-floating">
                                                    <label class="control-label">Link Word</label>
                                                    <input type="text" name="link_word_complication"
                                                        class="form-control">
                                                </div>
                                            </div>
                                        </div>
                                    </div>

                                    <div class="well" style="background-color: #f9fcf9;">
                                        <div class="row">
                                            <div class="col-md-6">
                                                <div><br>
                                                    <label>Select Image</label>
                                                    <input type="file" id="note_photo" name="note_photo"
                                                        accept="image/*">
                                                </div>
                                            </div>
                                            <div class="col-md-6">
                                                <div class="form-group label-floating">
                                                    <label class="control-label">Photo Tag</label>
                                                    <input type="text" id="note_photo_tag" name="note_photo_tag"
                                                        class="form-control" value="">
                                                </div>
                                            </div>
                                        </div>
                                    </div>




                                    <button type="submit" name="add__complications"
                                        class="btn btn-success pull-right"><i class="material-icons ">add</i>
                                        Add</button>

                                </form>
                            </div>

                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>










<!-- modal for editing Complications -->








<div class="modal fade modal-drug" id="modalEdit_complications">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">

            <div class="container-fluid">
                <div class="row">
                    <div class="col-md-12">
                        <div class="card">
                            <div class="card-header" data-background-color="green">
                                <button type="button" class="close" data-dismiss="modal"
                                    aria-hidden="true">&times;</button>
                                <h4 class="title"> <b> Edit Complications </b></h4>
                            </div>
                            <div class="card-content">
                                <form method="post" enctype="multipart/form-data"
                                    action="../back_end/backend_complications.php">

                                    <div id="modalEdit_complications1">


                                    </div>



                                    <button type="submit" name="edit_complications"
                                        class="btn btn-success pull-right"><i class="material-icons ">add</i>
                                        Update</button>

                                </form>
                            </div>

                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>