{#- Converted from admin/Admin/Drugs/front_end/Clinical_Pharmacology/section_clinical_pharmacology.php by tools/port/php2jinja.py. Do not edit: convert again. #}
	<!-- php for selecting -->
	{% do php.assign('query_select_exp', none) %}{% do php.assign('query_select_exp__rows', query('SELECT * FROM drug___clinical_pharmacology INNER JOIN notes ON notes.ref_id=drug___clinical_pharmacology.id WHERE  drug___clinical_pharmacology.single_drug_id=? AND notes.ref_tableName=\'drug___clinical_pharmacology\' AND notes.context=\'CLINICAL PHARMACOLOGY\' order by drug___clinical_pharmacology.main_heading,drug___clinical_pharmacology.id ASC', [php.singleDrug_id], true)) %}{% do php.assign('result_select_exp', php['query_select_exp__rows']) %}
	<!-- php for selecting end -->


	<div class="card" style="margin-top:-10px">
	    <div class="row" style="padding-left:15px; padding-right:15px" id="clinical">
	        <div class="card-content col-md-12">
	            <h3 class="title"><b>
	                    <font color="green">Clinical Pharmacology</font>
	                </b></h3>
				{% do php.assign('main_heading', '') %}{% for _ in forever() %}{% if not truthy(php.assign('row_select_exp', fetch(php.result_select_exp))) %}{% break %}{% endif %}{% if truthy(ne(php.main_heading, php.row_select_exp['main_heading'])) %}                                        								 
	                <h4><b>
	                        <font color="green">{{ php.row_select_exp['main_heading'] }}</font>
	                    </b></h4>
										 {% do php.assign('main_heading', php.row_select_exp['main_heading']) %}{% endif %}	            <font color="black"><b>{{ php.row_select_exp['heading'] }}</b></font>
	            <table class="table" id="dataTable" width="100%" cellspacing="0">
	                <tbody>
	                    <tr>
	                        <td width="80%">
	                            <p align="justify">{{ php.row_select_exp['notes'] }}</p>
	                        </td>

	                        <td width="10%">
	                            <img src="{{ php.row_select_exp['photo'] }}" style="width:100px;" />

	                        </td>
	                        <td width="10%">


	                            <a onclick="edit_experimentl_pharmacology({{ php.row_select_exp['ref_id'] }},'modalEdit_clinical_Pharmacology');">
	                                <i class='fa fa-edit' style='color:green; cursor: pointer;'></i>

	                            </a>
	                            <a onclick="return confirm('Are you sure?');"
	                                href="../back_end/backend_clinical_pharmacology.php?del_id_exp={{ php.row_select_exp['ref_id'] }}">
	                                <i class='fa fa-trash' style='color:green; color:red '></i>

	                            </a>



	                        </td>

	                    </tr>

	                </tbody>
	            </table>
	            {% endfor %}
	        </div>
	        <div class="row" style="padding-left:15px; padding-right:65px; float: right; ">
	            <div class="card-content col-md-12">

	                <a>

	                    <button type="submit" data-toggle="modal" data-toggle="modal"
	                        data-target="#modalAdd_clicnical_Pharmacology"
	                        class="open-AddBookDialog btn btn-success pull-right"><i class="material-icons ">add</i> Add
	                        Clinical Pharmacology</button>
	                </a>
	            </div>
	        </div>
	    </div>
	</div>