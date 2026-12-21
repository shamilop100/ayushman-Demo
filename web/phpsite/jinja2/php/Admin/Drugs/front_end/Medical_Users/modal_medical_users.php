{#- Converted from admin/Admin/Drugs/front_end/Medical_Users/modal_medical_users.php by tools/port/php2jinja.py. Do not edit: convert again. #}
{{ declare_functions('Admin/Drugs/front_end/Medical_Users/modal_medical_users.php') }}{% from 'php/Admin/Drugs/front_end/Medical_Users/modal_medical_users.php.macros' import select_options with context %}{% do php.assign('query_select_parts_used', none) %}{% do php.assign('query_select_parts_used__rows', query('SELECT DISTINCT part,id FROM drug___part ', [], true)) %}{% do php.assign('result_parts_used', php['query_select_parts_used__rows']) %}{% do php.assign('qry2_diseasess', none) %}{% do php.assign('qry2_diseasess__rows', query('SELECT DISTINCT diseases  FROM drug___medical_uses ', [], true)) %}{% do php.assign('qry2_diseases', php['qry2_diseasess__rows']) %}

<!-- modal for add medical users table -->

<div class="modal fade modal-drug" id="modalAdd_medical_users">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">

            <div class="container-fluid">
                <div class="row">
                    <div class="col-md-12">
                        <div class="card">
                            <div class="card-header" data-background-color="green">
                                <button type="button" class="close" data-dismiss="modal"
                                    aria-hidden="true">&times;</button>
                                <h4 class="title"> <b> Add Medical Uses </b></h4>
                            </div>
                            <div class="card-content">
                                <form method="post" enctype="multipart/form-data"
                                    action="../back_end/backend_medical_users.php">
                                    <div class="well" style="background-color: #f9fcf9;">
                                        <div class="row">
                                            <div class="col-md-6">
                                                <div class="form-group label-floating">
                                                    <label class="control-label">Type</label>

                                                    <select class="form-control" name="type_medical_users">
                                                        <option>Select Type</option>
                                                        <option value="{{ CLASSICAL }}">Classical</option>
                                                        <option value="{{ PHARMACOLOGICAL_STUDY }}">
                                                            Pharmacological Action</option>
                                                    </select>

                                                </div>
                                            </div>
                                            <div class="col-md-6">
                                                <div class="form-group label-floating">
                                                    <label class="control-label">Type 2</label>

                                                    <select class="form-control" name="type2_medical_users">
                                                        <option>Select Type</option>
                                                        <option value="{{ THERAPUTIC_ACTION }}">Therapeutic action
                                                        </option>
                                                        <option value="{{ IN_DISEASE }}">In diseases</option>
                                                        <option value="{{ IN_SIGNS_AND_SYMPTOMS }}">In signs &amp;
                                                            symptoms</option>


                                                    </select>
                                                </div>
                                            </div>
                                        </div>


                                        <div class="row">
                                            <div class="col-md-6">
                                                <div class="form-group label-floating">
                                                    <label class="control-label">Diseases</label>

                                                    <input type="text" id="disease_medical_users"
                                                        name="disease_medical_users" class="form-control"
                                                        list="diseases_mu">
                                                    <datalist id="diseases_mu">
                                                        {% for _ in forever() %}{% if not truthy(php.assign('qry2_diseasess', fetch(php.qry2_diseases))) %}{% break %}{% endif %}{% do php.assign('diseases', php.qry2_diseasess['diseases']) %}
                                                        <option value="{{ php.diseases }}" />
                                                        {% endfor %}                                                    </datalist>

                                                </div>
                                            </div>
                                            <div class="col-md-6">
                                                <div class="form-group label-floating">
                                                    <label class="control-label">Diseases Condition</label>

                                                    <input type="text" class="form-control"
                                                        name="diseaseCondition_medical_users"></inpu>
                                                </div>
                                            </div>
                                        </div>

                                        <div class="row">
                                            <div class="col-md-6">
                                                <div class="form-group label-floating">
                                                    <label class="control-label">Parts Used</label>

                                                    <input type="text" id="parts_used_medical_users"
                                                        name="parts_used_medical_users" class="form-control"
                                                        list="parts_useds">
                                                    <datalist id="parts_useds">
                                                        {% for _ in forever() %}{% if not truthy(php.assign('result_parts_useds', fetch(php.result_parts_used))) %}{% break %}{% endif %}{% do php.assign('part', php.result_parts_useds['part']) %}
                                                        <option value="{{ php.result_parts_useds['id'] }}" />
                                                        {% endfor %}


                                                    </datalist>

                                                </div>
                                            </div>
                                            <div class="col-md-6">
                                                <div class="form-group label-floating">
                                                    <label class="control-label">R O A</label>

                                                    <input type="text" class="form-control"
                                                        name="roa_medical_users"></input>
                                                </div>
                                            </div>
                                        </div>
                                        <div class="row">
                                            <div class="col-md-6">
                                                <div class="form-group label-floating">
                                                    <label class="control-label">Dosage Form</label>

                                                    <input type="text" class="form-control"
                                                        name="dosage_form_medical_users"></input>

                                                </div>
                                            </div>
                                            <div class="col-md-6">
                                                <div class="form-group label-floating">
                                                    <label class="control-label">Dosage</label>

                                                    <input type="text" class="form-control"
                                                        name="dosage_medical_users"></input>
                                                </div>
                                            </div>
                                        </div>
                                        <div class="row">
                                            <div class="col-md-6">
                                                <div class="form-group label-floating">
                                                    <label class="control-label">SOM-Reference</label>

                                                    <input type="text" class="form-control"
                                                        name="Reference_medical_users"></input>

                                                </div>
                                            </div>
                                            <!-- decision record 0003, Medical uses: "(RCT, Level 1b)", or "Classical" -->
                                            <div class="col-md-6">
                                                <div class="form-group label-floating">
                                                    <label class="control-label">Evidence Level</label>

                                                    <input type="text" class="form-control" maxlength="40"
                                                        name="evidence_level_medical_users"></input>

                                                </div>
                                            </div>
                                            <div class="col-md-6">
                                                <div class="form-group label-floating">
                                                    <label class="control-label">
                                                        Reliability</label>

                                                    <div class="panel-body">
                                                        <select class="tokenize-sample-demo1 form-group" multiple
                                                            id="eff_set_select" name="eff_set_select[]">

                                                            {{ select_options() }}                                                        </select>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                    </div>

                                    <!---------------------	section 	for notes ---------------------------->
                                    {% include resolve('modal_without_form.php', 'Admin/Drugs/front_end/Medical_Users') %}
                                    <!---------------------	section 	for notes  end---------------------------->

                                    <button type="submit" name="add_medical_users" class="btn btn-success pull-right"><i
                                            class="material-icons ">add</i> Add</button>

                                </form>
                            </div>

                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>







<!-- modal for editing Medical Users detailes -->








<div class="modal fade modal-drug" id="modalEdit_medical_usesDetailes">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">

            <div class="container-fluid">
                <div class="row">
                    <div class="col-md-12">
                        <div class="card">
                            <div class="card-header" data-background-color="green">
                                <button type="button" class="close" data-dismiss="modal"
                                    aria-hidden="true">&times;</button>
                                <h4 class="title"> <b> Edit Medical Uses </b></h4>
                            </div>
                            <div class="card-content">
                                <form method="post" enctype="multipart/form-data"
                                    action="../back_end/backend_medical_users.php">

                                    <div id="modalEdit_medical_usesDetailes1">


                                    </div>



                                    <button type="submit" name="edit_medical_uses" class="btn btn-success pull-right"><i
                                            class="material-icons ">add</i>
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