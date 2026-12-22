{#- Converted from admin/Admin/Drugs/front_end/Important_Formulations/section_Important_formulations.php by tools/port/php2jinja.py. Do not edit: convert again. #}
<!-- php section -->
{% do php.assign('query_select_important_formulations', none) %}{% do php.assign('query_select_important_formulations__rows', query(' SELECT *,(SELECT `drug_Name` FROM `drug___single_drug` WHERE id=drug___important_formulations.single_drug_id) NAME_DRUG FROM `drug___important_formulations`  INNER JOIN notes on notes.ref_id=drug___important_formulations.id  WHERE drug___important_formulations.single_drug_id=? AND notes.ref_tableName=\'drug___important_formulations\' AND notes.context=\'IMPORTANT FORMULATION\' order by drug___important_formulations.system_of_medicine,CASE drug___important_formulations.classification WHEN \'Main\' THEN 0 WHEN \'Minor\' THEN 2 ELSE 1 END,drug___important_formulations.id', [php.singleDrug_id], true)) %}{% do php.assign('result_important_formulations', php['query_select_important_formulations__rows']) %}
<!-- php section end -->



<div class="card" style="margin-top:-10px">
    <div class="row" style="padding-left:15px; padding-right:15px" id="important">
        <div class="card-content col-md-12">
            <h3 class="title"><b>
                    <font color="green">Important Formulations</font>
                </b></h3>





            <table class="table table-bordered">
                <thead class="text-success" bgcolor="#e0ffe0">
                    <td width="5%" align="center"><b>SLNO</b></td>
                    <th><b>Formulation Name</b></th>
                    <th><b>Common Name</b></th>
                    <th><b>Part Used</b></th>
                    <th><b>System of Medicine</b></th>
                    <th><b>Classification</b></th>
                    <th><b>Relationship</b></th>
                    <th><b>Dosage Form Under</b></th>
                    <th><b>Dosage Form Described in System of Medicine</b></th>
                    <th><b>Reference</b></th>
                   

                    <th width="5%" align="center"><b>Notes</b></th>
                    <th width="5%" align="center"><b>Actions</b></th>
                </thead>
                <tbody>
                  
                    {% do php.assign('ref_data', 0) %}{% do php.assign('n', 1) %}{% for _ in forever() %}{% if not truthy(php.assign('row_important_formulations', fetch(php.result_important_formulations))) %}{% break %}{% endif %}                    <tr>
                        <td>{{ post_inc(php, 'n') }}</td>
                        <td><b><font color="green">{{ php.row_important_formulations['formulation'] }}</font></b> </td>
                        <td>{{ php.row_important_formulations['NAME_DRUG'] }}</td>
                        <td>{{ php.row_important_formulations['parts_used'] }}</td>
                        <td>{% if truthy(eq(php.row_important_formulations['system_of_medicine'], 0)) %}{{ '<font color="green">Ayurveda</font>' }}{% elif truthy(eq(php.row_important_formulations['system_of_medicine'], 1)) %}{{ '<font color="#6e613c">Homeopathy</font>' }}{% elif truthy(eq(php.row_important_formulations['system_of_medicine'], 2)) %}{{ '<font color="black">Siddha</font>' }}{% elif truthy(eq(php.row_important_formulations['system_of_medicine'], 3)) %}{{ '<font color="#39364d">Unani</font>' }}{% elif truthy(eq(php.row_important_formulations['system_of_medicine'], 4)) %}{{ '<font color="#919cbf">Allopathic</font>' }}{% elif truthy(eq(php.row_important_formulations['system_of_medicine'], 5)) %}{{ '<font color="#7dd49b">Traditional Chinese Medicine</font>' }}{% elif truthy(eq(php.row_important_formulations['system_of_medicine'], 6)) %}{{ '<font color="#0af25a">Western Herbal Medicine</font>' }}{% elif truthy(eq(php.row_important_formulations['system_of_medicine'], 8)) %}{{ '<font color="#b5651d">Sowa-Rigpa</font>' }}{% else %}{{ '<font color="#e08dce">Other</font>' }}{% endif %}</td>
                        <td>{{ php.row_important_formulations['classification'] }}{% if php.row_important_formulations['classification_source'] %}<br><small>{{ php.row_important_formulations['classification_source'] }}</small>{% endif %}</td>
                        <td>{{ php.row_important_formulations['relationship'] }}</td>
                        <td>{{ php.row_important_formulations['dosage_form_under'] }}</td>
                        <td>{{ php.row_important_formulations['dosage_form_som'] }}</td>
                        <td>{{ php.row_important_formulations['refrence'] }}</td>
                        <td><a onclick="open_notes_modal({{ php.row_important_formulations['id'] }},'notes');"><i
                                    class="fa fa-sticky-note-o" aria-hidden="true"
                                    style='color:blue; cursor: pointer; font-size:15px;'></i>
                            </a>
                        </td>
                        <td>
                            <a
                                onclick="edit_note_modalwithout_form({{ php.row_important_formulations['ref_id'] }},'modalEdit_important_formulations','Important_Formulations');">
                                <i class='fa fa-edit' style='color:black; cursor: pointer; font-size:12px;'></i>

                            </a>
                            <a onclick="return confirm('Are you sure?')"
                                href="../back_end/backen_important_formulations.php?del_id={{ php.row_important_formulations['ref_id'] }}">
                                <i class='fa fa-trash' style='color:red; cursor: pointer; font-size:14px;'></i>

                            </a></td>
                    </tr>

                    {% endfor %}            </table>
        </div>
        <div class="row" style="padding-left:15px; padding-right:65px; float: right; ">
            <div class="card-content col-md-12">

                <a>

                    <button type="submit" data-toggle="modal" data-toggle="modal" data-target="#modalAdd_important_formulations"
                        class=" btn btn-success pull-right"><i class="material-icons ">add</i> Add
                        Important Formulations</button>
                </a>
            </div>
        </div>
    </div>
</div>