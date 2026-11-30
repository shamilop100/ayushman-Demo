{#- Converted from admin/Admin/Drugs/front_end/Food_Form_Used/ajax_for_modalEdit_food_form_used.php by tools/port/php2jinja.py. Do not edit: convert again. #}
{% from 'php/Admin/Drugs/front_end/modal_edit_without_form.php.macros' import generate_names_modal with context %}<!-- edit note on food form used   -->


{% if truthy(isset(_REQUEST['id_of_table_edited'])) %}{% include resolve('../../../../constant-values.PHP', 'Admin/Drugs/front_end/Food_Form_Used') %}{% include resolve('../../../../dbConnect.php', 'Admin/Drugs/front_end/Food_Form_Used') %}{% do php.assign('food_form_id', _REQUEST['id_of_table_edited']) %}{% do php.assign('query_select_food_form_used', none) %}{% do php.assign('query_select_food_form_used__rows', query('SELECT *,(SELECT `drug_Name` FROM `drug___single_drug` WHERE id=drug___food_form_used.single_drug_id) NAME_DRUG FROM `drug___food_form_used`  INNER JOIN notes on notes.ref_id=drug___food_form_used.id  WHERE drug___food_form_used.id=? AND notes.ref_tableName=\'drug___food_form_used\' AND notes.context=\'FOOD FORM USED\' order by drug___food_form_used.id', [php.food_form_id], true)) %}{% do php.assign('result_food_form_used', php['query_select_food_form_used__rows']) %}{% for _ in forever() %}{% if not truthy(php.assign('row__food_form_used', fetch(php.result_food_form_used))) %}{% break %}{% endif %}
<input type="hidden" value="{{ php.food_form_id }}" name="food_form_id">
<div class="well" style="background-color: #f9fcf9;">
                                        <div class="row">
                                            <div class="col-md-12">
                                                <div><br>
                                                    <label>Food Form Used</label>




                                                    <input type="text" id="food_form_used_name"
                                                        name="food_form_used_name" class="form-control" list="food_form_used_fu" value="{{ php.row__food_form_used['food_form_used'] }}">
                                                    <datalist id="food_form_used_fu">
                                                        {% do php.assign('qry2_food_form_used', query('SELECT DISTINCT food_form_used	 FROM drug___food_form_used ', [])) %}{% for _ in forever() %}{% if not truthy(php.assign('rw2_food_form_used', fetch(php.qry2_food_form_used))) %}{% break %}{% endif %}{% do php.assign('food_form_used', php.rw2_food_form_used['food_form_used']) %}                                                        <option value="{{ php.food_form_used }}" />
                                                        {% endfor %}                                                    </datalist>
                                                </div>
                                            </div>

                                        </div>
                                    </div>

                                    <div class="well" style="background-color: #f9fcf9;">
                                        <div class="row">
                                            <div class="col-md-12">
                                                <div><br>
                                                    <label>Name Of Product</label>




                                                    <input type="text" id="food_form_used_name_of_product"
                                                        name="food_form_used_name_of_product" class="form-control" value="{{ php.row__food_form_used['name_of_product'] }}">

                                                </div>
                                            </div>

                                        </div>
                                    </div>
                                    <div class="well" style="background-color: #f9fcf9;">
                                        <div class="row">
                                            <div class="col-md-12">
                                                <div><br>
                                                    <label>Part Used</label>




                                                    <input type="text" id="food_form_used_part_used"
                                                        name="food_form_used_part_used" class="form-control" value="{{ php.row__food_form_used['parts_used'] }}">

                                                </div>
                                            </div>

                                        </div>
                                    </div>
                                    <div class="well" style="background-color: #f9fcf9;">
                                        <div class="row">
                                            <div class="col-md-12">
                                                <div><br>
                                                    <label>Company Name</label>




                                                    <input type="text" id="food_form_used_company_name"
                                                        name="food_form_used_company_name" class="form-control"
                                                        list="company_name_fu" value="{{ php.row__food_form_used['company_name'] }}">
                                                    <datalist id="company_name_fu">
                                                        {% do php.assign('qry2_company_name', query('SELECT DISTINCT company_name	 FROM drug___food_form_used ', [])) %}{% for _ in forever() %}{% if not truthy(php.assign('rw2_company_name', fetch(php.qry2_company_name))) %}{% break %}{% endif %}{% do php.assign('company_name', php.rw2_company_name['company_name']) %}                                                        <option value="{{ php.company_name }}" />
                                                        {% endfor %}                                                    </datalist>
                                                </div>
                                            </div>

                                        </div>
                                    </div>







<!---------------------	section 	for notes ---------------------------->
{% include resolve('../modal_edit_without_form.php', 'Admin/Drugs/front_end/Food_Form_Used') %}
{{ generate_names_modal(php.row__food_form_used['heading'], php.row__food_form_used['notes'], php.row__food_form_used['link'], php.row__food_form_used['link_word'], php.row__food_form_used['photo'], php.row__food_form_used['photo_tag'], php.row__food_form_used['ref_id'], php.row__food_form_used['id']) }}
<!---------------------	section 	for notes  end---------------------------->





{% endfor %}{% endif %}