{#- Decision record 0003, section 7: the add and edit modals of the Adulterants table. Written like Legal_Status/modal_legal_status.php. #}
<!-- modal for adding an adulterant -->



<div class="modal fade modal-drug" id="modalAdd_adulterants">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">

            <div class="container-fluid">
                <div class="row">
                    <div class="col-md-12">
                        <div class="card">
                            <div class="card-header" data-background-color="green">
                                <button type="button" class="close" data-dismiss="modal"
                                    aria-hidden="true">&times;</button>
                                <h4 class="title"> <b> Add Adulterant </b></h4>
                            </div>
                            <div class="card-content">
                                <form method="post" enctype="multipart/form-data"
                                    action="../back_end/backend_adulterants.php">

                                    <div class="well" style="background-color: #f9fcf9;">
                                        <div class="row">
                                            <div class="col-md-12">
                                                <div><br>
                                                    <label>Adulterant drug name</label>
                                                    <input type="text" name="adulterant_name" class="form-control" autocomplete="off">
                                                </div>
                                            </div>
                                        </div>
                                        <div class="row">
                                            <div class="col-md-6">
                                                <div><br>
                                                    <label>Scientific name</label>
                                                    <input type="text" name="adulterant_scientific_name" class="form-control" autocomplete="off">
                                                </div>
                                            </div>
                                            <div class="col-md-6">
                                                <div><br>
                                                    <label>Common name</label>
                                                    <input type="text" name="adulterant_common_name" class="form-control" autocomplete="off">
                                                </div>
                                            </div>
                                        </div>
                                        <div class="row">
                                            <div class="col-md-12">
                                                <div><br>
                                                    <label>Part used</label>
                                                    <input type="text" name="adulterant_part_used" class="form-control" autocomplete="off">
                                                </div>
                                            </div>
                                        </div>
                                        <div class="row">
                                            <div class="col-md-12">
                                                <div><br>
                                                    <label>Description (under 200 words)</label>
                                                    <textarea name="adulterant_description" class="form-control" rows="5"></textarea>
                                                </div>
                                            </div>
                                        </div>
                                    </div>

                                    <!---------------------	section 	for notes ---------------------------->
                                    {% include resolve('modal_without_form.php', 'Admin/Drugs/front_end/Adulterants') %}
                                    <!---------------------	section 	for notes  end---------------------------->
                            </div>


                            <button type="submit" name="add_adulterant"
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










<!-- modal for editing an adulterant -->








<div class="modal fade modal-drug" id="modalEdit_adulterants">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">

            <div class="container-fluid">
                <div class="row">
                    <div class="col-md-12">
                        <div class="card">
                            <div class="card-header" data-background-color="green">
                                <button type="button" class="close" data-dismiss="modal"
                                    aria-hidden="true">&times;</button>
                                <h4 class="title"> <b> Edit Adulterant</b></h4>
                            </div>
                            <div class="card-content">
                                <form method="post" enctype="multipart/form-data"
                                    action="../back_end/backend_adulterants.php">

                                    <div id="modalEdit_adulterants1">


                                    </div>



                                    <button type="submit" name="edit_adulterant"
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
