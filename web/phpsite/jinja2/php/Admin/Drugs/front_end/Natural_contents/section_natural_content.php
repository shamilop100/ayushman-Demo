{#- Converted from admin/Admin/Drugs/front_end/Natural_contents/section_natural_content.php by tools/port/php2jinja.py. Do not edit: convert again. #}
<!-- php section -->
{% do php.assign('query_select_natural_cnstrength', none) %}{% do php.assign('query_select_natural_cnstrength__rows', query(' SELECT strength FROM `drug___single_drug` where id=?', [php.singleDrug_id], true)) %}{% do php.assign('result_natural_cn_strength', php['query_select_natural_cnstrength__rows']) %}{% do php.assign('query_select_natural_cn', none) %}{% do php.assign('query_select_natural_cn__rows', query(' SELECT * FROM `drug___natural_content`  INNER JOIN notes on notes.ref_id=drug___natural_content.id  WHERE drug___natural_content.single_drug_id=? AND notes.ref_tableName=\'drug___natural_content\' AND notes.context=\'NATURAL CONTENT\' order by drug___natural_content.type,drug___natural_content.id', [php.singleDrug_id], true)) %}{% do php.assign('result_natural_cn', php['query_select_natural_cn__rows']) %}{% do php.assign('stmt_selct_natural_notes', none) %}{% do php.assign('natural_notes_table', 'drug___natural_content') %}{% do php.assign('natural_notes_context', 'NATURAL CONTENT NOTES') %}{% do php.assign('stmt_selct_natural_notes__rows', query('SELECT * FROM notes WHERE ref_tableName=? and ref_id=? and context=? order by heading DESC', [php.natural_notes_table, php.singleDrug_id, php.natural_notes_context], true)) %}{% do php.assign('result_natural_notes', php['stmt_selct_natural_notes__rows']) %}
<!-- php section end -->



<div class="card" style="margin-top:-10px">
    <div class="row" style="padding-left:15px; padding-right:15px" id="natural">
        <div class="card-content col-md-12">
            <h3 class="title"><b>
                    <font color="green">Natural Contents</font>
                </b></h3>
            <h4 class="pull-right">
                <b>Strength</b> :
                {% for _ in forever() %}{% if not truthy(php.assign('row_natural_cn_strength', fetch(php.result_natural_cn_strength))) %}{% break %}{% endif %}{{ php.row_natural_cn_strength['strength'] }}{% endfor %}
                <a data-toggle="modal" data-target="#modalAdd_strength_ntContent">
                    <i class='fa fa-plus' style='color:green ; cursor: pointer;'></i>

                </a>
            </h4>
{% do php.assign('main_heading', '') %}{% for _ in forever() %}{% if not truthy(php.assign('row_gen_notes', fetch(php.result_natural_notes))) %}{% break %}{% endif %}{% if truthy(ne(php.main_heading, php.row_gen_notes['heading'])) %}
                        <h4><b>
                        <font color="green">{{ php.row_gen_notes['heading'] }}</font>
                        </b></h4>

                        {% do php.assign('main_heading', php.row_gen_notes['heading']) %}{% endif %}						<table class="table" width="100%" cellspacing="0" >
							<tbody>
								<tr>
									<td width="80%">
										<p align="justify">{% if truthy(ne(php.row_gen_notes['notes'], '')) %}{{ php.row_gen_notes['notes'] }}{% endif %}</p>
									</td>
{% if truthy(ne(php.row_gen_notes['photo'], '../images/No_Image.png')) %}									<td width="10%">
										<img src="{{ php.row_gen_notes['photo'] }}" style="width:100px;" />
									</td>
{% endif %}									<td width="10%"><a onclick="edit_note_modal({{ php.row_gen_notes['id'] }});">
											<i class='fa fa-edit' style='color:green; cursor: pointer;'></i>
										</a>
										<a onclick="return confirm('Are you sure?');" href="../back_end/backend_addGenereal_drugs.php?del_id_notes_genDrugs={{ php.row_gen_notes['id'] }}">
											<i class='fa fa-trash'  style='color:green; color:red '></i>
										</a>
									</td>
								</tr>
							</tbody>
						</table>
{% endfor %}            <table class="table table-bordered">
                <thead class="text-success" bgcolor="#e0ffe0" bgcolor="#e0ffe0">
                    <td  width="10%" align="center"><b>SLNO</b></td>
                    <th><b>Category - Subcategory</b></th>
                    <th><b>Nutrient / Phytochemical </b></th>
                    <th><b>Parts Used</b></th>
                    <th><b>Range/Value</b></th>
                    <th width="5%" align="center"><b>Notes</b></th>
                    <th width="5%" align="center"><b>Actions</b></th>
                </thead>
                <tbody>
                    <tr bgcolor="#e0ffe0">
                        <td colspan=7><b>
                                <font color="green">Major Nutrients / Chemicals</font>
                            </b></td>
                    </tr>
                    {% do php.assign('ref_data', 0) %}{% do php.assign('n', 1) %}{% for _ in forever() %}{% if not truthy(php.assign('row_natural_cn_', fetch(php.result_natural_cn))) %}{% break %}{% endif %}{% if truthy(ne(php.row_natural_cn_['type'], php.ref_data)) %}{% do php.assign('ref_data', php.row_natural_cn_['type']) %}{% do php.assign('n', 1) %}

                    <tr bgcolor="#e0ffe0">
                        <td colspan=7><b>
                                <font color="green">Major Phyto Chemical</font>
                            </b></td>
                    </tr>

                    {% endif %}                    <tr>
                        <td>{{ post_inc(php, 'n') }}</td>
                        <td>{{ php.row_natural_cn_['category'] }}{% if truthy((truthy(php.row_natural_cn_['category']) and truthy(ne(php.row_natural_cn_['sub_category'], '')))) %}{{ '-' }}{% endif %}{% if truthy(ne(php.row_natural_cn_['sub_category'], '')) %}{{ php.row_natural_cn_['sub_category'] }}{% endif %}
                        </td>
                        <td><b>{{ php.row_natural_cn_['phyto_chemical'] }}</b></td>
                        <td>{{ php.row_natural_cn_['parts_used'] }}</td>
                        <td>{{ php.row_natural_cn_['range_of_value'] }}</td>
                        <td><a onclick="open_notes_modal({{ php.row_natural_cn_['id'] }},'notes');"><i
                                    class="fa fa-sticky-note-o" aria-hidden="true"
                                    style='color:blue; cursor: pointer; font-size:15px;'></i>
                            </a>
                        </td>
                        <td>
                            <a
                                onclick="edit_note_modalwithout_form({{ php.row_natural_cn_['ref_id'] }},'modalEdit_natural_contentDetailes','Natural_contents');">
                                <i class='fa fa-edit' style='color:black; cursor: pointer; font-size:12px;'></i>

                            </a>
                            <a onclick="return confirm('Are you sure?')"
                                href="../back_end/backend_natural_content.php?del_id={{ php.row_natural_cn_['ref_id'] }}">
                                <i class='fa fa-trash' style='color:red; cursor: pointer; font-size:14px;'></i>

                            </a></td>
                    </tr>

                    {% endfor %}            </table>
        </div>
        <div class="row" style="padding-left:15px; padding-right:65px; float: right; ">
            <div class="card-content col-md-12">

                <a>

                    <button type="submit" data-toggle="modal" data-toggle="modal"
                        data-target="#modalAdd_natural_content" class=" btn btn-success pull-right"><i
                            class="material-icons ">add</i> Add
                        Natural Content</button>
                </a>
                <a>
                    <button type="submit" data-toggle="modal" data-toggle="modal"
                        data-target="#modalAdd_description_natural_content" class=" btn btn-success pull-right"><i
                            class="material-icons ">add</i> Add
                        General Note</button>
                </a>
            </div>
        </div>
    </div>
</div>