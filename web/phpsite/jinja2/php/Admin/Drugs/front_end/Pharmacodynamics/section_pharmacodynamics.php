{#- Converted from admin/Admin/Drugs/front_end/Pharmacodynamics/section_pharmacodynamics.php by tools/port/php2jinja.py. Do not edit: convert again. #}
{{ declare_functions('Admin/Drugs/front_end/Pharmacodynamics/section_pharmacodynamics.php') }}{% from 'php/Admin/Drugs/front_end/Pharmacodynamics/section_pharmacodynamics.php.macros' import pharmacodynamics_discription, pharmacodynamics_table with context %}	<!-- php for selecting -->
	{% do php.assign('query_select_exp', none) %}{% do php.assign('query_select_exp__rows', query('SELECT * FROM drug___pharmacodynamics INNER JOIN notes ON notes.ref_id=drug___pharmacodynamics.id WHERE  drug___pharmacodynamics.single_drug_id=? AND notes.ref_tableName=\'drug___pharmacodynamics\' AND notes.context=\'PHARMACODYNAMICS\' order by index_sort,drug___pharmacodynamics.id', [php.singleDrug_id], true)) %}{% do php.assign('result_select_exp', php['query_select_exp__rows']) %}{% do php.assign('pharmacovigilance_data_array', []) %}{% do php.assign('index_sort_values_available', []) %}{% for _ in forever() %}{% if not truthy(php.assign('row_select_exp', fetch(php.result_select_exp))) %}{% break %}{% endif %}{% do array_push(php.pharmacovigilance_data_array, php.row_select_exp) %}{% do array_push(php.index_sort_values_available, php.row_select_exp['index_sort']) %}{% endfor %}
	<!-- php for selecting end -->


	<div class="card" style="margin-top:-10px">
	    <div class="row" style="padding-left:15px; padding-right:15px" id="dynamics">
	        <div class="card-content col-md-12">
	            <h3 class="title"><b>
	                    <font color="green">Pharmacodynamics</font>
	                </b></h3>
					{% if truthy(in_array(0, php.index_sort_values_available)) %}{{ pharmacodynamics_discription(php.pharmacovigilance_data_array, 0) }}{% endif %}{% if truthy(in_array(1, php.index_sort_values_available)) %}{{ pharmacodynamics_table(php.pharmacovigilance_data_array, 1) }}{% endif %}{% if truthy(in_array(2, php.index_sort_values_available)) %}{{ pharmacodynamics_discription(php.pharmacovigilance_data_array, 2) }}{% endif %}{% if truthy(in_array(3, php.index_sort_values_available)) %}{{ pharmacodynamics_discription(php.pharmacovigilance_data_array, 3) }}{% endif %}{% if truthy(in_array(4, php.index_sort_values_available)) %}{{ pharmacodynamics_discription(php.pharmacovigilance_data_array, 4) }}{% endif %}{% if truthy(in_array(5, php.index_sort_values_available)) %}{{ pharmacodynamics_discription(php.pharmacovigilance_data_array, 5) }}{% endif %}{% if truthy(in_array(6, php.index_sort_values_available)) %}{{ pharmacodynamics_table(php.pharmacovigilance_data_array, 6) }}{% endif %}{% if truthy(in_array(7, php.index_sort_values_available)) %}{{ pharmacodynamics_table(php.pharmacovigilance_data_array, 7) }}{% endif %}{% if truthy(in_array(8, php.index_sort_values_available)) %}{{ pharmacodynamics_discription(php.pharmacovigilance_data_array, 8) }}{% endif %}{% if truthy(in_array(9, php.index_sort_values_available)) %}{{ pharmacodynamics_discription(php.pharmacovigilance_data_array, 9) }}{% endif %}{% if truthy(in_array(10, php.index_sort_values_available)) %}{{ pharmacodynamics_discription(php.pharmacovigilance_data_array, 10) }}{% endif %}{% if truthy(in_array(11, php.index_sort_values_available)) %}{{ pharmacodynamics_discription(php.pharmacovigilance_data_array, 11) }}{% endif %}{% if truthy(in_array(12, php.index_sort_values_available)) %}{{ pharmacodynamics_discription(php.pharmacovigilance_data_array, 12) }}{% endif %}{% if truthy(in_array(13, php.index_sort_values_available)) %}{{ pharmacodynamics_table(php.pharmacovigilance_data_array, 13) }}{% endif %}
	        </div>
	        <div class="row" style="padding-left:15px; padding-right:65px; float: right; ">
	            <div class="card-content col-md-12">

	                <a>

	                    <button type="submit" data-toggle="modal" data-toggle="modal"
	                        data-target="#modalAdd_Pharmacodynamics"
	                        class="open-AddBookDialog btn btn-success pull-right"><i class="material-icons ">add</i> Add
	                        Pharmacodynamics</button>
	                </a>
	            </div>
	        </div>
	    </div>
	</div>



	
	