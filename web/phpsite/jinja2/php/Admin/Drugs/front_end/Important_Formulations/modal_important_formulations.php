{#- Converted from admin/Admin/Drugs/front_end/Important_Formulations/modal_important_formulations.php by tools/port/php2jinja.py. Do not edit: convert again. #}
<!-- modal for adding Important Formulations -->



<div class="modal fade modal-drug" id="modalAdd_important_formulations">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">

            <div class="container-fluid">
                <div class="row">
                    <div class="col-md-12">
                        <div class="card">
                            <div class="card-header" data-background-color="green">
                                <button type="button" class="close" data-dismiss="modal"
                                    aria-hidden="true">&times;</button>
                                <h4 class="title"> <b> Add Important Formulations </b></h4>
                            </div>
                            <div class="card-content">
                                <form method="post" enctype="multipart/form-data"
                                    action="../back_end/backen_important_formulations.php">



                                    <div class="well" style="background-color: #f9fcf9;">
                                        <div class="row">
                                            <div class="col-md-12">
                                                <div><br>
                                                    <label>Formulation Name</label>




                                                    <select id="important_formulation_name"
                                                        name="important_formulation_name" class="form-control" required>
                                                    <option value=''>Select Formulation</option>
                                                    {% do php.assign('for___general', query('SELECT DISTINCT name FROM for___general ', [])) %}{% for _ in forever() %}{% if not truthy(php.assign('rw2for___general', fetch(php.for___general))) %}{% break %}{% endif %}{% do php.assign('dosage_form_unde', php.rw2for___general['name']) %}                                                        <option value="{{ php.dosage_form_unde }}" >{{ php.dosage_form_unde }}</option>
                                                        {% endfor %}                                                    </select  >
                                               

                                                </div>
                                            </div>

                                        </div>
                                    </div>
                                    <div class="well" style="background-color: #f9fcf9;">
                                        <div class="row">
                                            <div class="col-md-12">
                                                <div><br>
                                                    <label>Part Used</label>



                                                    <input type="text" id="important_formulation_part_used"
                                                        name="important_formulation_part_used" class="form-control">

                                                </div>
                                            </div>

                                        </div>
                                    </div>
                                    <div class="well" style="background-color: #f9fcf9;">
                                        <div class="row">
                                            <div class="col-md-12">
                                                <div><br>
                                                    <label>System of Medicine</label>


                                                    <select name="important_formulation_sy_medicine"
                                                        class="form-control" required>
                                                        <option value="">Select System</option>
                                                        <option value="0">Ayurveda</option>
                                                        <option value="1">Homeopathy</option>
                                                        <option value="2">Siddha</option>
                                                        <option value="3">Unani</option>
                                                        <option value="4">Allopathic</option>
                                                        <option value="5">Traditional Chinese Medicine</option>
                                                        <option value="6">Western Herbal Medicine</option>
                                                        <option value="7">Other</option>
                                                        <option value="8">Sowa-Rigpa</option>
                                                    </select>



                                                </div>
                                            </div>

                                        </div>
                                    </div>
                                    <div class="well" style="background-color: #f9fcf9;">
                                        <div class="row">
                                            <div class="col-md-12">
                                                <div><br>
                                                    <label>Dosage Form Under</label>




                                                    <input type="text" id="important_formulation_do_form_under"
                                                        name="important_formulation_do_form_under" class="form-control"
                                                        list="dosage_form_unde_if">
                                                    <datalist id="dosage_form_unde_if">
                                                        {% do php.assign('qry2_dosage_form_unde', query('SELECT DISTINCT dosage_form_under FROM drug___important_formulations ', [])) %}{% for _ in forever() %}{% if not truthy(php.assign('rw2_dosage_form_unde', fetch(php.qry2_dosage_form_unde))) %}{% break %}{% endif %}{% do php.assign('dosage_form_unde', php.rw2_dosage_form_unde['dosage_form_under']) %}                                                        <option value="{{ php.dosage_form_unde }}" />
                                                        {% endfor %}                                                    </datalist>
                                                </div>
                                            </div>

                                        </div>
                                    </div>
                                    <div class="well" style="background-color: #f9fcf9;">
                                        <div class="row">
                                            <div class="col-md-12">
                                                <div><br>
                                                    <label>Dosage Form Described in System of Medicine</label>




                                                    <input type="text" id="important_formulation_do_form_SOM"
                                                        name="important_formulation_do_form_SOM" class="form-control"
                                                        list="dosage_form_som_if">
                                                    <datalist id="dosage_form_som_if">
                                                        {% do php.assign('qry2_dosage_form_som', query('SELECT DISTINCT dosage_form_som	 FROM drug___important_formulations ', [])) %}{% for _ in forever() %}{% if not truthy(php.assign('rw2_dosage_form_som', fetch(php.qry2_dosage_form_som))) %}{% break %}{% endif %}{% do php.assign('dosage_form_som', php.rw2_dosage_form_som['dosage_form_som']) %}                                                        <option value="{{ php.dosage_form_som }}" />
                                                        {% endfor %}                                                    </datalist>
                                                </div>
                                            </div>

                                        </div>
                                    </div>
                                    <div class="well" style="background-color: #f9fcf9;">
                                        <div class="row">
                                            <div class="col-md-12">
                                                <div><br>
                                                    <label>Reference</label>




                                                    <input type="text" id="important_formulation_referenece"
                                                        name="important_formulation_referenece" class="form-control"
                                                        list="refrence_if">
                                                    <datalist id="refrence_if">
                                                        {% do php.assign('qry2_refrence', query('SELECT DISTINCT refrence	 FROM drug___important_formulations ', [])) %}{% for _ in forever() %}{% if not truthy(php.assign('rw2_refrence', fetch(php.qry2_refrence))) %}{% break %}{% endif %}{% do php.assign('refrence', php.rw2_refrence['refrence']) %}                                                        <option value="{{ php.refrence }}" />
                                                        {% endfor %}                                                    </datalist>
                                                </div>
                                            </div>

                                        </div>
                                    </div>
                                    <!-- decision record 0002, E15.6 (ticket 19): Main or Minor only when a source states it (its
                                         "Label (url)" below), otherwise Unclassified; and, apart from that, the relationship -->
                                    <div class="well" style="background-color: #f9fcf9;">
                                        <div class="row">
                                            <div class="col-md-6">
                                                <div><br>
                                                    <label>Classification (Main or Minor only when a source states it)</label>
                                                    <select name="important_formulation_classification" class="form-control">
                                                        <option value="">Not set</option>
                                                        <option value="Main">Main</option>
                                                        <option value="Unclassified">Unclassified</option>
                                                        <option value="Minor">Minor</option>
                                                    </select>
                                                </div>
                                            </div>
                                            <div class="col-md-6">
                                                <div><br>
                                                    <label>Relationship to the Drug</label>
                                                    <select name="important_formulation_relationship" class="form-control">
                                                        <option value="">Not set</option>
                                                        <option value="Named after the Drug">Named after the Drug</option>
                                                        <option value="Contains it as an ingredient">Contains it as an ingredient</option>
                                                    </select>
                                                </div>
                                            </div>
                                        </div>
                                        <div class="row">
                                            <div class="col-md-12">
                                                <div><br>
                                                    <label>Classification source (the source that states Main or Minor: "Label (url)")</label>
                                                    <input type="text" name="important_formulation_classification_source" class="form-control">
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                    <!---------------------	section 	for notes ---------------------------->
                                    {% include resolve('modal_without_form.php', 'Admin/Drugs/front_end/Important_Formulations') %}
                                    <!---------------------	section 	for notes  end---------------------------->
                            </div>


                            <button type="submit" name="btn_Add_important_formulations"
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








<div class="modal fade modal-drug" id="modalEdit_important_formulations">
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
                                    action="../back_end/backen_important_formulations.php">

                                    <div id="modalEdit_important_formulations1">


                                    </div>



                                    <button type="submit" name="edit_important_formulations"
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