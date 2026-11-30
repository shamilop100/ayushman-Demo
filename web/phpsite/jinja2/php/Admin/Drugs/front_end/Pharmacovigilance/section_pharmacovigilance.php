{#- Converted from admin/Admin/Drugs/front_end/Pharmacovigilance/section_pharmacovigilance.php by tools/port/php2jinja.py. Do not edit: convert again. #}
{{ declare_functions('Admin/Drugs/front_end/Pharmacovigilance/section_pharmacovigilance.php') }}{% from 'php/Admin/Drugs/front_end/Pharmacovigilance/section_pharmacovigilance.php.macros' import pharmacovigilance_discription, pharmacovigilance_table with context %}	<!-- php for selecting -->
	{% do php.assign('query_select_exp', none) %}{% do php.assign('query_select_exp__rows', query('SELECT * FROM drug___pharmacovigilance INNER JOIN notes ON notes.ref_id=drug___pharmacovigilance.id WHERE  drug___pharmacovigilance.single_drug_id=? AND notes.ref_tableName=\'drug___pharmacovigilance\' AND notes.context=\'PHARMACOVIGILANCE\'  order by index_sort,drug___pharmacovigilance.id', [php.singleDrug_id], true)) %}{% do php.assign('result_select_exp', php['query_select_exp__rows']) %}{% do php.assign('pharmacovigilance_data_array', []) %}{% do php.assign('index_sort_values_available', []) %}{% for _ in forever() %}{% if not truthy(php.assign('row_select_exp', fetch(php.result_select_exp))) %}{% break %}{% endif %}{% do array_push(php.pharmacovigilance_data_array, php.row_select_exp) %}{% do array_push(php.index_sort_values_available, php.row_select_exp['index_sort']) %}{% endfor %}
	<!-- php for selecting end -->


	<div class="card" style="margin-top:-10px">
	    <div class="row" style="padding-left:15px; padding-right:15px" id="vigilance">
	        <div class="card-content col-md-12">
	            <h3 class="title"><b>
	                    <font color="green">Pharmacovigilance</font>
	                </b></h3>
					<br>
					{% if truthy(in_array(0, php.index_sort_values_available)) %}{{ pharmacovigilance_table(php.pharmacovigilance_data_array, 0) }}{% endif %}{% if truthy(in_array(1, php.index_sort_values_available)) %}{{ pharmacovigilance_discription(php.pharmacovigilance_data_array, 1) }}{% endif %}{% if truthy(in_array(2, php.index_sort_values_available)) %}{{ pharmacovigilance_discription(php.pharmacovigilance_data_array, 2) }}{% endif %}{% if truthy(in_array(3, php.index_sort_values_available)) %}{{ pharmacovigilance_table(php.pharmacovigilance_data_array, 3) }}{% endif %}{% if truthy(in_array(4, php.index_sort_values_available)) %}{{ pharmacovigilance_table(php.pharmacovigilance_data_array, 4) }}{% endif %}{% if truthy(in_array(5, php.index_sort_values_available)) %}{{ pharmacovigilance_table(php.pharmacovigilance_data_array, 5) }}{% endif %}{% if truthy(in_array(6, php.index_sort_values_available)) %}{{ pharmacovigilance_table(php.pharmacovigilance_data_array, 6) }}{% endif %}{% if truthy(in_array(7, php.index_sort_values_available)) %}{{ pharmacovigilance_discription(php.pharmacovigilance_data_array, 7) }}{% endif %}{% if truthy(in_array(8, php.index_sort_values_available)) %}{{ pharmacovigilance_discription(php.pharmacovigilance_data_array, 8) }}{% endif %}{% if truthy(in_array(9, php.index_sort_values_available)) %}{{ pharmacovigilance_discription(php.pharmacovigilance_data_array, 9) }}{% endif %}
	        </div>
	        <div class="row" style="padding-left:15px; padding-right:65px; float: right; ">
	            <div class="card-content col-md-12">

	                <a>

	                    <button type="submit" data-toggle="modal" data-toggle="modal"
	                        data-target="#modalAdd_Pharmacovigilance"
	                        class="open-AddBookDialog btn btn-success pull-right"><i class="material-icons ">add</i> Add
	                        Pharmacovigilance</button>
	                </a>
	            </div>
	        </div>
	    </div>
	</div>


	