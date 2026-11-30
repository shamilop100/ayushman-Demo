{#- Converted from admin/Admin/Drugs/front_end/Dosage_Forms/ajax_for_modalEdit_dosage_form.php by tools/port/php2jinja.py. Do not edit: convert again. #}
{% from 'php/Admin/Drugs/front_end/modal_edit_without_form.php.macros' import generate_names_modal with context %}<!-- edit note on food form used   -->


{% if truthy(isset(_REQUEST['id_of_table_edited'])) %}{% include resolve('../../../../constant-values.PHP', 'Admin/Drugs/front_end/Dosage_Forms') %}{% include resolve('../../../../dbConnect.php', 'Admin/Drugs/front_end/Dosage_Forms') %}{% do php.assign('drug___dosage_id', _REQUEST['id_of_table_edited']) %}{% do php.assign('query_drug___dosage_form', none) %}{% do php.assign('query_drug___dosage_form__rows', query('SELECT * FROM `drug___dosage_form`  INNER JOIN notes on notes.ref_id=drug___dosage_form.id  WHERE drug___dosage_form.id=? AND notes.ref_tableName=\'drug___dosage_form\' AND notes.context=\'DOSAGE FORM\' ', [php.drug___dosage_id], true)) %}{% do php.assign('result_drug___dosage_form', php['query_drug___dosage_form__rows']) %}{% for _ in forever() %}{% if not truthy(php.assign('row_drug___dosage_form', fetch(php.result_drug___dosage_form))) %}{% break %}{% endif %}
<input type="hidden" value="{{ php.drug___dosage_id }}" name="drug___dosage_id">
 
                                    
<div class="well" style="background-color: #f9fcf9;">
                                        <div class="row">
                                            <div class="col-md-12">
                                                <div><br>
                                                    <label>Part Used</label>




                                                    <input type="text"  
                                                        name="dosage_form_part" class="form-control"   value="{{ php.row_drug___dosage_form['part_used'] }}">
                                                    
                                                </div>
                                            </div>

                                        </div>
                                    </div>

                                    <div class="well" style="background-color: #f9fcf9;">
                                        <div class="row">
                                            <div class="col-md-12">
                                                <div><br>
                                                    <label>Brand Name</label>




                                                    <input type="text" 
                                                        name="dosage_form_brand_name" class="form-control" value="{{ php.row_drug___dosage_form['brand_name'] }}">

                                                </div>
                                            </div>

                                        </div>
                                    </div>
                                    <div class="well" style="background-color: #f9fcf9;">
                                        <div class="row">
                                            <div class="col-md-12">
                                                <div><br>
                                                    <label>Content Specification</label>




                                                    <input type="text" 
                                                        name="dosage_form_csp" class="form-control" value="{{ php.row_drug___dosage_form['content_specification'] }}">

                                                </div>
                                            </div>

                                        </div>
                                    </div>
                                    <div class="well" style="background-color: #f9fcf9;">
                                        <div class="row">
                                            <div class="col-md-12">
                                                <div><br>
                                                    <label>Company</label>




                                                    <input type="text" 
                                                        name="dosage_form_ccompany" class="form-control" list="company_df" value="{{ php.row_drug___dosage_form['company'] }}">
                                                    <datalist id="company_df">
                                                        {% do php.assign('qry2_company', query('SELECT DISTINCT company	 FROM drug___dosage_form ', [])) %}{% for _ in forever() %}{% if not truthy(php.assign('rw2_company', fetch(php.qry2_company))) %}{% break %}{% endif %}{% do php.assign('company', php.rw2_company['company']) %}                                                        <option value="{{ php.company }}" />
                                                        {% endfor %}                                                    </datalist>
                                                </div>
                                            </div>

                                        </div>
                                    </div>
                                    <div class="well" style="background-color: #f9fcf9;">
                                        <div class="row">
                                            <div class="col-md-12">
                                                <div><br>
                                                    <label>Dosage Form</label>




                                                    <input type="text"  
                                                        name="dosage_form_dform" class="form-control" list="dosage_form_df" value="{{ php.row_drug___dosage_form['dosage_form'] }}">
                                                    <datalist id="dosage_form_df">
                                                        {% do php.assign('qry2_dosage_form', query('SELECT DISTINCT dosage_form	 FROM drug___dosage_form ', [])) %}{% for _ in forever() %}{% if not truthy(php.assign('rw2_dosage_form', fetch(php.qry2_dosage_form))) %}{% break %}{% endif %}{% do php.assign('dosage_form', php.rw2_dosage_form['dosage_form']) %}                                                        <option value="{{ php.dosage_form }}" />
                                                        {% endfor %}                                                    </datalist>
                                                </div>
                                            </div>

                                        </div>
                                    </div>
                                    <div class="well" style="background-color: #f9fcf9;">
                                        <div class="row">
                                            <div class="col-md-12">
                                                <div><br>
                                                    <label>Form Used Inside</label>




                                                    <input type="text"  
                                                        name="dosage_form_fuinside" class="form-control" list="dosage_form_fuin" value="{{ php.row_drug___dosage_form['form_used_inside'] }}">
                                                    <datalist id="dosage_form_fuin">
                                                        {% do php.assign('qry2_form_used_inside', query('SELECT DISTINCT form_used_inside	 FROM drug___dosage_form ', [])) %}{% for _ in forever() %}{% if not truthy(php.assign('rw2_form_used_inside', fetch(php.qry2_form_used_inside))) %}{% break %}{% endif %}{% do php.assign('form_used_inside', php.rw2_form_used_inside['form_used_inside']) %}                                                        <option value="{{ php.form_used_inside }}" />
                                                        {% endfor %}                                                    </datalist>
                                                </div>
                                            </div>

                                        </div>
                                    </div>
                                    <div class="well" style="background-color: #f9fcf9;">
                                        <div class="row">
                                            <div class="col-md-12">
                                                <div><br>
                                                    <label>R O A</label>




                                                    <input type="text"  
                                                        name="dosage_form_roa" class="form-control" list="dosage_form_roa" value="{{ php.row_drug___dosage_form['roa'] }}">
                                                    <datalist id="dosage_form_roa">
                                                        {% do php.assign('qry2_roa', query('SELECT DISTINCT roa	 FROM drug___dosage_form ', [])) %}{% for _ in forever() %}{% if not truthy(php.assign('rw2qry2_roa', fetch(php.qry2_roa))) %}{% break %}{% endif %}{% do php.assign('roa', php.rw2qry2_roa['roa']) %}                                                        <option value="{{ php.roa }}" />
                                                        {% endfor %}                                                    </datalist>
                                                </div>
                                            </div>

                                        </div>
                                    </div>
                                    <div class="well" style="background-color: #f9fcf9;">
                                        <div class="row">
                                            <div class="col-md-12">
                                                <div><br>
                                                    <label>Dosage</label>




                                                    <input type="text" 
                                                        name="dosage_form_dosage" class="form-control" value="{{ php.row_drug___dosage_form['dosage'] }}">

                                                </div>
                                            </div>

                                        </div>
                                    </div>    <div class="well" style="background-color: #f9fcf9;">
                                        <div class="row">
                                            <div class="col-md-12">
                                                <div><br>
                                                    <label>Usage</label>




                                                    <input type="text"  
                                                        name="dosage_form_usage" class="form-control" value="{{ php.row_drug___dosage_form['uses'] }}">

                                                </div>
                                            </div>

                                        </div>
                                    </div>






<!---------------------	section 	for notes ---------------------------->
{% include resolve('../modal_edit_without_form.php', 'Admin/Drugs/front_end/Dosage_Forms') %}
{{ generate_names_modal(php.row_drug___dosage_form['heading'], php.row_drug___dosage_form['notes'], php.row_drug___dosage_form['link'], php.row_drug___dosage_form['link_word'], php.row_drug___dosage_form['photo'], php.row_drug___dosage_form['photo_tag'], php.row_drug___dosage_form['ref_id'], php.row_drug___dosage_form['id']) }}
<!---------------------	section 	for notes  end---------------------------->





{% endfor %}{% endif %}