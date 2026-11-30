{#- Converted from admin/Admin/Drugs/front_end/Legal_Status/section_legal_status.php by tools/port/php2jinja.py. Do not edit: convert again. #}
<!-- php section -->
{% do php.assign('query_select_LEGAL_STATUS', none) %}{% do php.assign('query_select_LEGAL_STATUS__rows', query(' SELECT *,(SELECT `drug_Name` FROM `drug___single_drug` WHERE id=drug___legal_status.single_drug_id) NAME_DRUG FROM `drug___legal_status`  INNER JOIN notes on notes.ref_id=drug___legal_status.id  WHERE drug___legal_status.single_drug_id=? AND notes.ref_tableName=\'drug___legal_status\' AND notes.context=\'LEGAL STATUS\' order by drug___legal_status.id', [php.singleDrug_id], true)) %}{% do php.assign('result_LEGAL_STATUS', php['query_select_LEGAL_STATUS__rows']) %}
<!-- php section end -->



<div class="card" style="margin-top:-10px">
    <div class="row" style="padding-left:15px; padding-right:15px" id="schedule">
        <div class="card-content col-md-12">
            <h3 class="title"><b>
                    <font color="green">Legal Status</font>
                </b></h3>





            <table class="table table-bordered">
                <thead class="text-success" bgcolor="#e0ffe0">
                    <td width="10%" align="center"><b>SLNO</b></td>
                    <th><b>Legal Status</b></th>
                    <th><b>Reference</b></th>
                    <th><b>Common Name</b></th>
                    <th><b>Part Used</b></th>
                 

                    <th width="5%" align="center"><b>Notes</b></th>
                    <th width="5%" align="center"><b>Actions</b></th>
                </thead>
                <tbody>
                  
                    {% do php.assign('ref_data', 0) %}{% do php.assign('n', 1) %}{% for _ in forever() %}{% if not truthy(php.assign('row_LEGAL_STATUS', fetch(php.result_LEGAL_STATUS))) %}{% break %}{% endif %}                    <tr>
                        <td>{{ post_inc(php, 'n') }}</td>
                        <td><b>{{ php.row_LEGAL_STATUS['legal_status'] }}</b> </td>
                        <td>{{ php.row_LEGAL_STATUS['refrence'] }}</td>
                        <td>{{ php.row_LEGAL_STATUS['NAME_DRUG'] }}</td>
                        <td>{{ php.row_LEGAL_STATUS['parts_used'] }}</td>
                   
                        <td><a onclick="open_notes_modal({{ php.row_LEGAL_STATUS['id'] }},'notes');"><i
                                    class="fa fa-sticky-note-o" aria-hidden="true"
                                    style='color:blue; cursor: pointer; font-size:15px;'></i>
                            </a>
                        </td>
                        <td>
                            <a
                                onclick="edit_note_modalwithout_form({{ php.row_LEGAL_STATUS['ref_id'] }},'modalEdit_legal_status','Legal_Status');">
                                <i class='fa fa-edit' style='color:black; cursor: pointer; font-size:12px;'></i>

                            </a>
                            <a onclick="return confirm('Are you sure?')"
                                href="../back_end/backend_legal_status.php?del_id={{ php.row_LEGAL_STATUS['ref_id'] }}">
                                <i class='fa fa-trash' style='color:red; cursor: pointer; font-size:14px;'></i>

                            </a></td>
                    </tr>

                    {% endfor %}            </table>
        </div>
        <div class="row" style="padding-left:15px; padding-right:65px; float: right; ">
            <div class="card-content col-md-12">

                <a>

                    <button type="submit" data-toggle="modal" data-toggle="modal" data-target="#modalAdd_legal_status"
                        class=" btn btn-success pull-right"><i class="material-icons ">add</i> Add
                        Legal Status</button>
                </a>
            </div>
        </div>
    </div>
</div>