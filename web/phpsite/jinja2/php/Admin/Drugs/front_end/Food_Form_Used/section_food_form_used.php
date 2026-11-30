{#- Converted from admin/Admin/Drugs/front_end/Food_Form_Used/section_food_form_used.php by tools/port/php2jinja.py. Do not edit: convert again. #}
<!-- php section -->
{% do php.assign('query_select_food_form_used', none) %}{% do php.assign('query_select_food_form_used__rows', query(' SELECT *,(SELECT `drug_Name` FROM `drug___single_drug` WHERE id=drug___food_form_used.single_drug_id) NAME_DRUG FROM `drug___food_form_used`  INNER JOIN notes on notes.ref_id=drug___food_form_used.id  WHERE drug___food_form_used.single_drug_id=? AND notes.ref_tableName=\'drug___food_form_used\' AND notes.context=\'FOOD FORM USED\' order by drug___food_form_used.id', [php.singleDrug_id], true)) %}{% do php.assign('result_food_form_used', php['query_select_food_form_used__rows']) %}
<!-- php section end -->



<div class="card" style="margin-top:-10px">
    <div class="row" style="padding-left:15px; padding-right:15px" id="food">
        <div class="card-content col-md-12">
            <h3 class="title"><b>
                    <font color="green">Food Form Used</font>
                </b></h3>





            <table class="table table-bordered">
                <thead class="text-success" bgcolor="#e0ffe0">
                    <td width="10%" align="center"><b>SLNO</b></td>
                    <th><b>Common Name</b></th>
                    <th><b>Food Form Used</b></th>
                    <th><b>Name of Product</b></th>
                    <th><b>Part Used</b></th>
                    <th><b>Company Name</b></th>

                    <th width="5%" align="center"><b>Notes</b></th>
                    <th width="5%" align="center"><b>Actions</b></th>
                </thead>
                <tbody>
                  
                    {% do php.assign('ref_data', 0) %}{% do php.assign('n', 1) %}{% for _ in forever() %}{% if not truthy(php.assign('row_food_form_used', fetch(php.result_food_form_used))) %}{% break %}{% endif %}                    <tr>
                        <td>{{ post_inc(php, 'n') }}</td>
                        <td>{{ php.row_food_form_used['NAME_DRUG'] }} </td>
                        <td><b>{{ php.row_food_form_used['food_form_used'] }}</b></td>
                        <td>{{ php.row_food_form_used['name_of_product'] }}</td>
                        <td>{{ php.row_food_form_used['parts_used'] }}</td>
                        <td>{{ php.row_food_form_used['company_name'] }}</td>
                        <td><a onclick="open_notes_modal({{ php.row_food_form_used['id'] }},'notes');"><i
                                    class="fa fa-sticky-note-o" aria-hidden="true"
                                    style='color:blue; cursor: pointer; font-size:15px;'></i>
                            </a>
                        </td>
                        <td>
                            <a
                                onclick="edit_note_modalwithout_form({{ php.row_food_form_used['ref_id'] }},'modalEdit_food_form_used','Food_Form_Used');">
                                <i class='fa fa-edit' style='color:black; cursor: pointer; font-size:12px;'></i>

                            </a>
                            <a onclick="return confirm('Are you sure?')"
                                href="../back_end/backend_food_form_used.php?del_id={{ php.row_food_form_used['ref_id'] }}">
                                <i class='fa fa-trash' style='color:red; cursor: pointer; font-size:14px;'></i>

                            </a></td>
                    </tr>

                    {% endfor %}            </table>
        </div>
        <div class="row" style="padding-left:15px; padding-right:65px; float: right; ">
            <div class="card-content col-md-12">

                <a>

                    <button type="submit" data-toggle="modal" data-toggle="modal" data-target="#modalAdd_food_form_used"
                        class=" btn btn-success pull-right"><i class="material-icons ">add</i> Add
                        Food Form Used</button>
                </a>
            </div>
        </div>
    </div>
</div>