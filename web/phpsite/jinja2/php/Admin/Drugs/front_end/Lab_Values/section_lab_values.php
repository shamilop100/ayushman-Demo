{#- Converted from admin/Admin/Drugs/front_end/Lab_Values/section_lab_values.php by tools/port/php2jinja.py. Do not edit: convert again. #}
<!-- php section -->
{% do php.assign('query_select_drug___lab_values', none) %}{% do php.assign('query_select_drug___lab_values__rows', query(' SELECT *,(SELECT `drug_Name` FROM `drug___single_drug` WHERE id=drug___lab_values.single_drug_id) NAME_DRUG FROM `drug___lab_values`  INNER JOIN notes on notes.ref_id=drug___lab_values.id  WHERE drug___lab_values.single_drug_id=? AND notes.ref_tableName=\'drug___lab_values\' AND notes.context=\'LAB VALUES\' order by drug___lab_values.index_sort,drug___lab_values.id', [php.singleDrug_id], true)) %}{% do php.assign('result_lab_values', php['query_select_drug___lab_values__rows']) %}
<!-- php section end -->



<div class="card" style="margin-top:-10px">
    <div class="row" style="padding-left:15px; padding-right:15px" id="heavy">
        <div class="card-content col-md-12">
            <h3 class="title"><b>
                    <font color="green">Lab Values</font>
                </b></h3>
           
            <table class="table table-bordered">
                <thead class="text-success" bgcolor="#e0ffe0">
                    <td width="10%" align="center"><b>SLNO</b></td>
                    <th><b>Common Name</b></th>
                    <th><b>Parts Used</b></th>
                    <th><b>Test For</b></th>
                    <th><b>Test Name</b></th>
                    <th><b>Reference Value</b></th>
                    
                    <th width="5%" align="center"><b>Notes</b></th>
                    <th width="5%" align="center"><b>Actions</b></th>
                </thead>
                <tbody>
                 
                    {{ php.assign('ref_data', '') }}{% do php.assign('ref_data_check', '') %}{% do php.assign('n', 1) %}{% for _ in forever() %}{% if not truthy(php.assign('row_lab_values', fetch(php.result_lab_values))) %}{% break %}{% endif %}{% do php.assign('ref_data', php.row_lab_values['type']) %}{% if truthy(ne(php.ref_data_check, php.ref_data)) %}{% do php.assign('ref_data_check', php.row_lab_values['type']) %}{% do php.assign('n', 1) %}

                    <tr bgcolor="#e0ffe0">
                        <td colspan=8><b>
                                <font color="black">{{ php.ref_data }}</font>
                            </b></td>
                    </tr>

                  
                    {% endif %}                    <tr>
                        <td>{{ post_inc(php, 'n') }}</td>
                        <td>{{ php.row_lab_values['NAME_DRUG'] }}</td>
                        <td>{{ php.row_lab_values['part_used'] }}</td>
                        <td><b>{{ php.row_lab_values['test_for'] }}</b></td>
                        <td><b>{{ php.row_lab_values['test_name'] }}</b></td>
                        <td>{{ php.row_lab_values['refrence_value'] }}</td>
                         
                        <td><a onclick="open_notes_modal({{ php.row_lab_values['id'] }},'notes');"><i
                                    class="fa fa-sticky-note-o" aria-hidden="true"
                                    style='color:blue; cursor: pointer; font-size:15px;'></i>
                            </a>
                        </td>
                        <td>
                            <a
                                onclick="edit_note_modalwithout_form({{ php.row_lab_values['ref_id'] }},'modalEdit_lab_values','Lab_Values');">
                                <i class='fa fa-edit' style='color:black; cursor: pointer; font-size:12px;'></i>

                            </a>
                            <a onclick="return confirm('Are you sure?')"
                                href="../back_end/backend_lab_values.php?del_id={{ php.row_lab_values['ref_id'] }}">
                                <i class='fa fa-trash' style='color:red; cursor: pointer; font-size:14px;'></i>

                            </a></td>
                    </tr>

                    {% endfor %}            </table>
        </div>
        <div class="row" style="padding-left:15px; padding-right:65px; float: right; ">
            <div class="card-content col-md-12">

                <a>

                    <button type="submit" data-toggle="modal" data-toggle="modal"
                        data-target="#modalAdd_lab_values" class=" btn btn-success pull-right"><i
                            class="material-icons ">add</i> Add
                            Lab Values</button>
                </a>
            </div>
        </div>
    </div>
</div>