{#- Converted from admin/Admin/Drugs/front_end/Legal_Status/modal_legal_status.php by tools/port/php2jinja.py. Do not edit: convert again. #}
<!-- modal for adding Important Formulations -->



<div class="modal fade modal-drug" id="modalAdd_legal_status">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">

            <div class="container-fluid">
                <div class="row">
                    <div class="col-md-12">
                        <div class="card">
                            <div class="card-header" data-background-color="green">
                                <button type="button" class="close" data-dismiss="modal"
                                    aria-hidden="true">&times;</button>
                                <h4 class="title"> <b> Add Legal Status </b></h4>
                            </div>
                            <div class="card-content">
                                <form method="post" enctype="multipart/form-data"
                                    action="../back_end/backend_legal_status.php">


                                    <div class="well" style="background-color: #f9fcf9;">
                                        <div class="row">
                                            <div class="col-md-12">
                                                <div><br>
                                                    <label>Classification Name (IUCN Conservation Status, CITES Trade Regulation, CAMP, Drugs and Cosmetics Rules Schedule E(1) ...)</label>
                                                    <input type="text" name="legal_status_classification_name" class="form-control">
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="well" style="background-color: #f9fcf9;">
                                        <div class="row">
                                            <div class="col-md-12">
                                                <div><br>
                                                    <label>Classification Status (two or three words)</label>




                                                    <input type="text" 
                                                        name="legal_status_name" class="form-control" list="legal_status_ls" autocomplete="off">
                                                    <datalist id="legal_status_ls">
                                                        {% do php.assign('qry2_legal_status', query('SELECT DISTINCT legal_status	 FROM drug___legal_status ', [])) %}{% for _ in forever() %}{% if not truthy(php.assign('rw2_legal_status', fetch(php.qry2_legal_status))) %}{% break %}{% endif %}{% do php.assign('legal_status', php.rw2_legal_status['legal_status']) %}                                                        <option value="{{ php.legal_status }}" />
                                                        {% endfor %}                                                    </datalist>
                                                </div>
                                            </div>

                                        </div>
                                    </div>
                                    <div class="well" style="background-color: #f9fcf9;">
                                        <div class="row">
                                            <div class="col-md-12">
                                                <div><br>
                                                    <label>Reference (the official list or body, short form)</label>




                                                    <input type="text"  
                                                        name="legal_status_refrence" class="form-control" list="refrence_ls">
                                                    <datalist id="refrence_ls">
                                                        {% do php.assign('qry2_refrence', query('SELECT DISTINCT refrence	 FROM drug___legal_status ', [])) %}{% for _ in forever() %}{% if not truthy(php.assign('rw2_srefrence', fetch(php.qry2_refrence))) %}{% break %}{% endif %}{% do php.assign('refrence', php.rw2_srefrence['refrence']) %}                                                        <option value="{{ php.refrence }}" />
                                                        {% endfor %}                                                    </datalist>
                                                </div>
                                            </div>

                                        </div>
                                    </div>
                                     
                                    <div class="well" style="background-color: #f9fcf9;">
                                        <div class="row">
                                            <div class="col-md-12">
                                                <div><br>
                                                    <label>Part Used</label>




                                                    <input type="text"  
                                                        name="legal_status_part_used" class="form-control">

                                                </div>
                                            </div>

                                        </div>
                                    </div>
                                   
                                    
                                 
                                    <!---------------------	section 	for notes ---------------------------->
                                    {% include resolve('modal_without_form.php', 'Admin/Drugs/front_end/Legal_Status') %}
                                    <!---------------------	section 	for notes  end---------------------------->
                            </div>


                            <button type="submit" name="btn_Add_legal_status"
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










<!-- modal for editing food form detailes -->








<div class="modal fade modal-drug" id="modalEdit_legal_status">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">

            <div class="container-fluid">
                <div class="row">
                    <div class="col-md-12">
                        <div class="card">
                            <div class="card-header" data-background-color="green">
                                <button type="button" class="close" data-dismiss="modal"
                                    aria-hidden="true">&times;</button>
                                <h4 class="title"> <b> Edit Important Formulations</b></h4>
                            </div>
                            <div class="card-content">
                                <form method="post" enctype="multipart/form-data"
                                    action="../back_end/backend_legal_status.php">

                                    <div id="modalEdit_legal_status1">


                                    </div>



                                    <button type="submit" name="edit_legal_status"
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