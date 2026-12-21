{#- Decision record 0003, section 7 (ai_research/decisions/0003-context/parts_used.md): the Adulterants table under Parts Used. Written like Legal_Status/section_legal_status.php; the notes context is ADULTERANTS. #}
<!-- php section -->
{% do php.assign('query_select_ADULTERANTS', none) %}{% do php.assign('query_select_ADULTERANTS__rows', query(' SELECT * FROM `drug___adulterants`  INNER JOIN notes on notes.ref_id=drug___adulterants.id  WHERE drug___adulterants.single_drug_id=? AND notes.ref_tableName=\'drug___adulterants\' AND notes.context=\'ADULTERANTS\' order by drug___adulterants.id', [php.singleDrug_id], true)) %}{% do php.assign('result_ADULTERANTS', php['query_select_ADULTERANTS__rows']) %}
<!-- php section end -->



<div class="card" style="margin-top:-10px">
    <div class="row" style="padding-left:15px; padding-right:15px" id="adulterants">
        <div class="card-content col-md-12">
            <h3 class="title"><b>
                    <font color="green">Adulterants</font>
                </b></h3>

            <table class="table table-bordered">
                <thead class="text-success" bgcolor="#e0ffe0">
                    <td width="10%" align="center"><b>SL No</b></td>
                    <th><b>Adulterant drug name</b></th>
                    <th><b>Scientific name</b></th>
                    <th><b>Common name</b></th>
                    <th><b>Part used</b></th>
                    <th><b>Description</b></th>

                    <th width="5%" align="center"><b>Notes</b></th>
                    <th width="5%" align="center"><b>Actions</b></th>
                </thead>
                <tbody>

                    {% do php.assign('n', 1) %}{% for _ in forever() %}{% if not truthy(php.assign('row_ADULTERANTS', fetch(php.result_ADULTERANTS))) %}{% break %}{% endif %}
                    <tr>
                        <td>{{ post_inc(php, 'n') }}</td>
                        <td><b>{{ php.row_ADULTERANTS['adulterant_name'] }}</b></td>
                        <td>{{ php.row_ADULTERANTS['scientific_name'] }}</td>
                        <td>{{ php.row_ADULTERANTS['common_name'] }}</td>
                        <td>{{ php.row_ADULTERANTS['part_used'] }}</td>
                        <td>{{ php.row_ADULTERANTS['adulterant_description'] }}</td>

                        <td><a onclick="open_notes_modal({{ php.row_ADULTERANTS['id'] }},'notes');"><i
                                    class="fa fa-sticky-note-o" aria-hidden="true"
                                    style='color:blue; cursor: pointer; font-size:15px;'></i>
                            </a>
                        </td>
                        <td>
                            <a
                                onclick="edit_note_modalwithout_form({{ php.row_ADULTERANTS['ref_id'] }},'modalEdit_adulterants','Adulterants');">
                                <i class='fa fa-edit' style='color:black; cursor: pointer; font-size:12px;'></i>

                            </a>
                            <a onclick="return confirm('Are you sure?')"
                                href="../back_end/backend_adulterants.php?del_id_adulterant={{ php.row_ADULTERANTS['ref_id'] }}">
                                <i class='fa fa-trash' style='color:red; cursor: pointer; font-size:14px;'></i>

                            </a></td>
                    </tr>

                    {% endfor %}            </table>
        </div>
        <div class="row" style="padding-left:15px; padding-right:65px; float: right; ">
            <div class="card-content col-md-12">

                <a>

                    <button type="submit" data-toggle="modal" data-toggle="modal" data-target="#modalAdd_adulterants"
                        class=" btn btn-success pull-right"><i class="material-icons ">add</i> Add
                        Adulterant</button>
                </a>
            </div>
        </div>
    </div>
</div>
