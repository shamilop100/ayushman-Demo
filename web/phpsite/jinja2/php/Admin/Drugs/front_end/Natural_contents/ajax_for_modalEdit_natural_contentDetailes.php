{#- Converted from admin/Admin/Drugs/front_end/Natural_contents/ajax_for_modalEdit_natural_contentDetailes.php by tools/port/php2jinja.py. Do not edit: convert again. #}
{% from 'php/Admin/Drugs/front_end/modal_edit_without_form.php.macros' import generate_names_modal with context %}
<!-- edit note on natural drugs   -->


{% if truthy(isset(_REQUEST['id_of_table_edited'])) %}{% include resolve('../../../../constant-values.PHP', 'Admin/Drugs/front_end/Natural_contents') %}{% include resolve('../../../../dbConnect.php', 'Admin/Drugs/front_end/Natural_contents') %}{% do php.assign('part_id', _REQUEST['id_of_table_edited']) %}{% do php.assign('query_select_natural_content', none) %}{% do php.assign('query_select_natural_content__rows', query('SELECT * FROM `drug___natural_content`  INNER JOIN notes on notes.ref_id=drug___natural_content.id  WHERE drug___natural_content.id=? AND notes.ref_tableName=\'drug___natural_content\' AND notes.context=\'NATURAL CONTENT\'  order by drug___natural_content.type', [php.part_id], true)) %}{% do php.assign('result_natural_content', php['query_select_natural_content__rows']) %}{% for _ in forever() %}{% if not truthy(php.assign('row_natural_content', fetch(php.result_natural_content))) %}{% break %}{% endif %}
<input type="hidden"  value="{{ php.part_id }}" name="natural_content_id">
<div class="well" style="background-color: #f9fcf9;">
                                        <div class="row">
                                            <div class="col-md-12">
                                                <div><br>
                                                    <label>Type </label>
                                                    <select class="form-control" name="type_naturalContent" >
                                                        <option value="{{ php.row_natural_content['type'] }}">
                                                        
                                                        
                                                        {% if truthy(eq(php.row_natural_content['type'], 0)) %}{{ 'Major Nutrients' }}{% else %}{{ 'Major Phyto Chemical' }}{% endif %}</option>
                                                        <option value="{{ MAJOR_NUTRIENTS }}">Major Nutrients / Chemicals</option>
                                                        <option value="{{ MAJOR_PHYTO_CHEMICAL }}">Major Phyto Chemical</option>
                                                    </select>
                                                </div>
                                            </div>

                                        </div>
                                    </div>

                                    <div class="well" style="background-color: #f9fcf9;">
                                        <div class="row">
                                            <div class="col-md-12">
                                                <div><br>
                                                    <label>Category</label>




                                                    <input type="text" id="category_naturalContent"
                                                        name="category_naturalContent" class="form-control"
                                                        list="category_nc"  value="{{ php.row_natural_content['category'] }}">
                                                    <datalist id="category_nc">
                                                        {% include resolve(cat('/Admin/Drugs/front_end/Natural_contents', '/../../back_end/natural_content_categories.php'), 'Admin/Drugs/front_end/Natural_contents') %}{% for _k, _v in items(natural_content_categories(con)) %}{% do php.assign('category', _v) %}                                                        <option value="{{ htmlspecialchars(php.category, ENT_QUOTES, 'UTF-8') }}" />
                                                        {% endfor %}                                                    </datalist>
                                                </div>
                                            </div>

                                        </div>
                                    </div>
                                    <div class="well" style="background-color: #f9fcf9;">
                                        <div class="row">
                                            <div class="col-md-12">
                                                <div><br>
                                                    <label>Sub Category</label>




                                                    <input type="text" id="sub_category_naturalContent"
                                                        name="sub_category_naturalContent" class="form-control"
                                                        list="sub_category_nc"  value="{{ php.row_natural_content['sub_category'] }}">
                                                    <datalist id="sub_category_nc">
                                                        {% do php.assign('qry2_nc_sub__category', query('SELECT DISTINCT sub_category	 FROM drug___natural_content ', [])) %}{% for _ in forever() %}{% if not truthy(php.assign('rw2_ncsub__category', fetch(php.qry2_nc_sub__category))) %}{% break %}{% endif %}{% do php.assign('sub_category', php.rw2_ncsub__category['sub_category']) %}                                                        <option value="{{ php.sub_category }}" />
                                                        {% endfor %}                                                    </datalist>
                                                </div>
                                            </div>

                                        </div>
                                    </div>
                                    <div class="well" style="background-color: #f9fcf9;">
                                        <div class="row">
                                            <div class="col-md-12">
                                                <div><br>
                                                    <label>Nutrient / Phytochemical </label>




                                                    <input type="text" id="PhytoChemical_naturalContent"
                                                        name="PhytoChemical_naturalContent" class="form-control" value="{{ php.row_natural_content['phyto_chemical'] }}">

                                                </div>
                                            </div>

                                        </div>
                                    </div>
                                    <div class="well" style="background-color: #f9fcf9;">
                                        <div class="row">
                                            <div class="col-md-12">
                                                <div><br>
                                                    <label>Range of Value</label>




                                                    <input type="text" id="range_of_naturalContent"
                                                        name="range_of_naturalContent" class="form-control" value="{{ php.row_natural_content['range_of_value'] }}">

                                                </div>
                                            </div>

                                        </div>
                                    </div>
                                    <div class="well" style="background-color: #f9fcf9;">
                                        <div class="row">
                                            <div class="col-md-12">
                                                <div><br>
                                                    <label>Pats Used</label>




                                                    <input type="text" id="parts_used_naturalContent"
                                                        name="parts_used_naturalContent" class="form-control"  value="{{ php.row_natural_content['parts_used'] }}">

                                                </div>
                                            </div>

                                        </div>
                                    </div>
                                    <input type="hidden" name="ref_table_name" value="drug___natural_content" />
									 	<!---------------------	section 	for notes ---------------------------->
								{% include resolve('../modal_edit_without_form.php', 'Admin/Drugs/front_end/Natural_contents') %}								
{{ generate_names_modal(php.row_natural_content['heading'], php.row_natural_content['notes'], php.row_natural_content['link'], php.row_natural_content['link_word'], php.row_natural_content['photo'], php.row_natural_content['photo_tag'], php.row_natural_content['ref_id'], php.row_natural_content['id']) }} 
<!---------------------	section 	for notes  end---------------------------->
			 
	
 											 

     
 {% endfor %}{% endif %}




 




