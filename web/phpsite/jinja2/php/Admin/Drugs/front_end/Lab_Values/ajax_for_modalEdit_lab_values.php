{#- Converted from admin/Admin/Drugs/front_end/Lab_Values/ajax_for_modalEdit_lab_values.php by tools/port/php2jinja.py. Do not edit: convert again. #}
{% from 'php/Admin/Drugs/front_end/modal_edit_without_form.php.macros' import generate_names_modal with context %}<!-- edit note on important formulations   -->


{% if truthy(isset(_REQUEST['id_of_table_edited'])) %}{% include resolve('../../../../constant-values.PHP', 'Admin/Drugs/front_end/Lab_Values') %}{% include resolve('../../../../dbConnect.php', 'Admin/Drugs/front_end/Lab_Values') %}{% do php.assign('lab_values_id', _REQUEST['id_of_table_edited']) %}{% do php.assign('qry2_drug___lab_values', none) %}{% do php.assign('qry2_drug___lab_values__rows', query('SELECT DISTINCT type FROM drug___lab_values WHERE TYPE NOT IN ("Physical Test","Chemical Test","Heavy Metal Test","Microscopic Test","Bacteriological Test","Test for Pesticides","Chromatographic","Fingerprinting Test","Identity and authentication","Physical constants","Chemical and phytochemical profiling","Chromatographic and spectroscopic fingerprinting","Contaminants and safety")', [], true)) %}{% do php.assign('qry2__drug___lab_values', php['qry2_drug___lab_values__rows']) %}{% do php.assign('query_select_lab_values', none) %}{% do php.assign('query_select_lab_values__rows', query('SELECT * FROM `drug___lab_values`  INNER JOIN notes on notes.ref_id=drug___lab_values.id  WHERE drug___lab_values.id=? AND notes.ref_tableName=\'drug___lab_values\' AND notes.context=\'LAB VALUES\'', [php.lab_values_id], true)) %}{% do php.assign('result_lab_values', php['query_select_lab_values__rows']) %}{% for _ in forever() %}{% if not truthy(php.assign('row__lab_values', fetch(php.result_lab_values))) %}{% break %}{% endif %}
<input type="hidden" value="{{ php.lab_values_id }}" name="lab_values_id">
 

 
                                   
<div class="well" style="background-color: #f9fcf9;">
                                        <div class="row">
                                            <div class="col-md-12">
                                                <div><br>
                                                    <label>Type</label>


                                                    <input type="text"  
                                                        name="lab_values_type" class="form-control" list="type_for_lv" value="{{ php.row__lab_values['type'] }}" required>
                                                        <datalist id="type_for_lv"  >
                                                        <!-- decision record 0003, Lab values: the five Headings replace the old types (Admin rows keep theirs) -->
                                                        <option value="Identity and authentication">Identity and authentication</option>
                                                        <option value="Physical constants">Physical constants</option>
                                                        <option value="Chemical and phytochemical profiling">Chemical and phytochemical profiling</option>
                                                        <option value="Chromatographic and spectroscopic fingerprinting">Chromatographic and spectroscopic fingerprinting</option>
                                                        <option value="Contaminants and safety">Contaminants and safety</option>
                                                        {% for _ in forever() %}{% if not truthy(php.assign('qry2_lab_values', fetch(php.qry2__drug___lab_values))) %}{% break %}{% endif %}{% do php.assign('type', php.qry2_lab_values['type']) %}
                                                        <option value="{{ php.type }}" />
                                                        {% endfor %}                                                    </datalist>

                                                    

                                                </div>
                                            </div>

                                        </div>
                                    </div>
<!-- decision record 0003, Lab values: the Subheading under the Heading (Type), and Name of Drug / Signature
     Phytochemical (empty: the Drug's name is shown) -->
                                    <div class="well" style="background-color: #f9fcf9;">
                                        <div class="row">
                                            <div class="col-md-6">
                                                <div><br>
                                                    <label>Subheading</label>
                                                    <input type="text" name="lab_values_sub_heading" class="form-control" list="sub_heading_for_lv" value="{{ php.row__lab_values['sub_heading'] or '' }}">
                                                    <datalist id="sub_heading_for_lv">
                                                        <option value="Macroscopic / Organoleptic Evaluation">Identity and authentication</option>
                                                        <option value="Qualitative Microscopy">Identity and authentication</option>
                                                        <option value="Quantitative Microscopy">Identity and authentication</option>
                                                        <option value="DNA Barcoding / Molecular Authentication">Identity and authentication</option>
                                                        <option value="Adulterant and Foreign Matter Check">Identity and authentication</option>
                                                        <option value="Moisture Content / Loss on Drying">Physical constants</option>
                                                        <option value="Ash Values">Physical constants</option>
                                                        <option value="Extractive Values">Physical constants</option>
                                                        <option value="Volatile Oil Content">Physical constants</option>
                                                        <option value="Swelling Index, Foaming Index and Haemolytic Activity">Physical constants</option>
                                                        <option value="Bitterness Value">Physical constants</option>
                                                        <option value="Fibre Content">Physical constants</option>
                                                        <option value="Particle Size / Sieve Analysis, Bulk Density and Tapped Density">Physical constants</option>
                                                        <option value="Physicochemical Constants of Extracts and Oils">Physical constants</option>
                                                        <option value="Preliminary Phytochemical Screening">Chemical and phytochemical profiling</option>
                                                        <option value="Total Phenolic, Flavonoid, Tannin, Alkaloid and Saponin Content">Chemical and phytochemical profiling</option>
                                                        <option value="Assay of Marker Compounds">Chemical and phytochemical profiling</option>
                                                        <option value="Antioxidant Capacity">Chemical and phytochemical profiling</option>
                                                        <option value="TLC Profile">Chromatographic and spectroscopic fingerprinting</option>
                                                        <option value="HPTLC Fingerprint">Chromatographic and spectroscopic fingerprinting</option>
                                                        <option value="HPLC / UPLC Fingerprint">Chromatographic and spectroscopic fingerprinting</option>
                                                        <option value="GC-MS Profile">Chromatographic and spectroscopic fingerprinting</option>
                                                        <option value="LC-MS / LC-QTOF Profile">Chromatographic and spectroscopic fingerprinting</option>
                                                        <option value="FTIR, UV-Vis and NMR Fingerprint">Chromatographic and spectroscopic fingerprinting</option>
                                                        <option value="Chemometric Analysis">Chromatographic and spectroscopic fingerprinting</option>
                                                        <option value="Heavy Metals / Toxic Elements">Contaminants and safety</option>
                                                        <option value="Pesticide Residues">Contaminants and safety</option>
                                                        <option value="Aflatoxins and Ochratoxin A">Contaminants and safety</option>
                                                        <option value="Microbial Limit Tests">Contaminants and safety</option>
                                                        <option value="Residual Solvents">Contaminants and safety</option>
                                                        <option value="Radioactivity / Radionuclide Contamination">Contaminants and safety</option>
                                                        <option value="Fumigant Residues and Sulphur Dioxide">Contaminants and safety</option>
                                                        <option value="Adulteration with Synthetic Drugs / Steroids">Contaminants and safety</option>
                                                    </datalist>
                                                </div>
                                            </div>
                                            <div class="col-md-6">
                                                <div><br>
                                                    <label>Name of Drug / Signature Phytochemical (empty for the whole drug)</label>
                                                    <input type="text" name="lab_values_phytochemical" class="form-control" value="{{ php.row__lab_values['phytochemical'] or '' }}">
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="well" style="background-color: #f9fcf9;">
                                        <div class="row">
                                            <div class="col-md-12">
                                                <div><br>
                                                    <label>Part Used</label>




                                                    <input type="text"  
                                                        name="lab_values_part_used" class="form-control" value="{{ php.row__lab_values['part_used'] }}">

                                                </div>
                                            </div>

                                        </div>
                                    </div>
                                    <div class="well" style="background-color: #f9fcf9;">
                                        <div class="row">
                                            <div class="col-md-12">
                                                <div><br>
                                                    <label>Test For</label>




                                          
                                                    <input type="text"  
                                                        name="lab_values_test_for" class="form-control" list="test_for_lv" value="{{ php.row__lab_values['test_for'] }}">
                                                    <datalist id="test_for_lv">
                                                        {% do php.assign('qry2_test_for', query('SELECT DISTINCT test_for	 FROM drug___lab_values ', [])) %}{% for _ in forever() %}{% if not truthy(php.assign('rw2_test_for', fetch(php.qry2_test_for))) %}{% break %}{% endif %}{% do php.assign('test_for', php.rw2_test_for['test_for']) %}                                                        <option value="{{ php.test_for }}" />
                                                        {% endfor %}                                                    </datalist>
                                                </div>
                                            </div>

                                        </div>
                                    </div>
                                    <div class="well" style="background-color: #f9fcf9;">
                                        <div class="row">
                                            <div class="col-md-12">
                                                <div><br>
                                                    <label>Test Name</label>




                                                    <input type="text"  
                                                        name="lab_values_test_name" class="form-control" list="test_name_lv" value="{{ php.row__lab_values['test_name'] }}">
                                                    <datalist id="test_name_lv">
                                                        {% do php.assign('qry2_test_name', query('SELECT DISTINCT test_name	 FROM drug___lab_values ', [])) %}{% for _ in forever() %}{% if not truthy(php.assign('rw2_test_name', fetch(php.qry2_test_name))) %}{% break %}{% endif %}{% do php.assign('test_name', php.rw2_test_name['test_name']) %}                                                        <option value="{{ php.test_name }}" />
                                                        {% endfor %}                                                    </datalist>
                                                </div>
                                            </div>

                                        </div>
                                    </div>


                                    <div class="well" style="background-color: #f9fcf9;">
                                        <div class="row">
                                            <div class="col-md-12">
                                                <div><br>
                                                    <label>Reference Value</label>




                                                    <input type="text"  
                                                        name="lab_values_Reference_Value" class="form-control" value="{{ php.row__lab_values['refrence_value'] }}">

                                                </div>
                                            </div>

                                        </div>
                                    </div>





<!---------------------	section 	for notes ---------------------------->
{% include resolve('../modal_edit_without_form.php', 'Admin/Drugs/front_end/Lab_Values') %}
{{ generate_names_modal(php.row__lab_values['heading'], php.row__lab_values['notes'], php.row__lab_values['link'], php.row__lab_values['link_word'], php.row__lab_values['photo'], php.row__lab_values['photo_tag'], php.row__lab_values['ref_id'], php.row__lab_values['id']) }}
<!---------------------	section 	for notes  end---------------------------->





{% endfor %}{% endif %}