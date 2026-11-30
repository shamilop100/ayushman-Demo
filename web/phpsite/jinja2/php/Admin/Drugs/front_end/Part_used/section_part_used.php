{#- Converted from admin/Admin/Drugs/front_end/Part_used/section_part_used.php by tools/port/php2jinja.py. Do not edit: convert again. #}
{% from 'php/Admin/Drugs/back_end/notes_modal.php.macros' import create_modal_code with context %}	<!-- php for selecting -->
	{% do php.assign('query_select_parts_used', none) %}{% do php.assign('query_select_parts_used__rows', query('\nSELECT *,\n/*0. get the part using part_id*/\n(\nSELECT drug___part.part\nFROM drug___part\nWHERE drug___part.id=sdpu.part_used_id) part\nFROM \n/*1. select the parts_used of the choosen single drug*/\n(SELECT * FROM  drug___part_used\nWHERE drug___part_used.single_drug_id = ?) sdpu\nINNER JOIN \n(\n/*2. select the notes that are of the section parts used of every drug*/\nSELECT *\nFROM notes\nWHERE notes.ref_tableName =\'drug___part_used\' AND notes.context =\'PARTS USED NOTES\' OR notes.context = \'PARTS USED NOTES ADDITIONAL\') nts \n/*3. inner join the results of (1.) and (2.) accordingly*/\nON nts.ref_id = sdpu.id\nORDER BY nts.ref_id, nts.context', [php.singleDrug_id], true)) %}{% do php.assign('result_parts_used', php['query_select_parts_used__rows']) %}
	<!-- php for selecting end -->



	<div class="card" style="margin-top:-10px">
	    <div class="row" style="padding-left:15px; padding-right:15px" id="parts">
	        <div class="card-content col-md-12">
	            <h3 class="title"><b>
	                    <font color="green">Parts Used</font>
	                </b></h3>

	            {% do php.assign('ref_ref_id', 0) %}{% for _ in forever() %}{% if not truthy(php.assign('row_part_used', fetch(php.result_parts_used))) %}{% break %}{% endif %}	            <div id="part_used_detailes">

	                {% if truthy(ne(php.row_part_used['ref_id'], php.ref_ref_id)) %}{% do php.assign('ref_ref_id', php.row_part_used['ref_id']) %}	                <h4><b>
	                        <font color="green">{{ php.row_part_used['part'] }}</font>
	                    </b>

{% if truthy((truthy(ne(php.row_part_used['part'], ' ')) and truthy(ne(php.row_part_used['name_of_partUsed'], ' ')))) %}	                    -
{% endif %}

	                    {{ php.row_part_used['name_of_partUsed'] }}</h4>


	                <b>
	                    <font color="green">{{ php.row_part_used['property_partUsed'] }}</font>
	                </b>
	                <div align="right ">
	                    <button type="submit" data-toggle="modal" data-toggle="modal"
	                        data-target="#modalAdd_description_partsUsed" data-id="{{ php.row_part_used['ref_id'] }}"
	                        class="open-AddBookDialog btn btn-primary btn-sm pull-right"><i
	                            class="material-icons ">add</i>Add more Notes</button>
	                    <!--	parts used  add Notes / Description   -->
	                    {{ create_modal_code('modalAdd_description_partsUsed', php.ref_ref_id, 'drug___part_used', 'PARTS USED NOTES ADDITIONAL') }}
	                    <!--	parts used  add Notes / Description end  -->

	                </div>
	                {% endif %}	                <font color="black"><b>{{ php.row_part_used['heading'] }}</b></font>
	                <table class="table" id="dataTable" width="100%" cellspacing="0">
	                    <tbody>
	                        <tr>
	                            <td width="80%">
	                                <p align="justify">{{ php.row_part_used['notes'] }}</p>
	                            </td>

	                            <td width="10%">
	                                <img src="{{ php.row_part_used['photo'] }}" style="width:100px;" />

	                            </td>
	                            <td width="10%">

	                                {% if truthy(eq(php.row_part_used['context'], 'PARTS USED NOTES')) %}
	                                <a
	                                    onclick="edit_note_modalwithout_form({{ php.row_part_used['ref_id'] }},'modalEdit_part_used','part_Used');">
	                                    <i class='fa fa-edit' style='color:green; cursor: pointer;'></i>

	                                </a>
	                                <a onclick="return confirm('Are you sure?');"
	                                    href="../back_end/backend_parts_used.php?del_id_parts={{ php.row_part_used['ref_id'] }}">
	                                    <i class='fa fa-trash' style='color:green; color:red '></i>

	                                </a>

	                                {% else %}	                                <a onclick="edit_note_modal({{ php.row_part_used['id'] }});">
	                                    <i class='fa fa-edit' style='color:green; cursor: pointer;'></i>

	                                </a>
	                                <a onclick="return confirm('Are you sure?');"
	                                    href="../back_end/backend_parts_used.php?del_id_parts_add={{ php.row_part_used['ref_id'] }}">
	                                    <i class='fa fa-trash' style='color:green; color:red '></i>

	                                </a>
	                                {% endif %}


	                            </td>

	                        </tr>

	                    </tbody>
	                </table>



	            </div>
	            {% endfor %}	        </div>
	        <div class="row" style="padding-left:15px; padding-right:65px; float: right; ">
	            <div class="card-content col-md-12">

	                <a>

	                    <button type="submit" data-toggle="modal" data-toggle="modal" data-target="#modalAdd_partsUsed"
	                        class="open-AddBookDialog btn btn-success pull-right"><i class="material-icons ">add</i> Add
	                        Parts Used</button>
	                </a>
	            </div>
	        </div>
	    </div>
	</div>