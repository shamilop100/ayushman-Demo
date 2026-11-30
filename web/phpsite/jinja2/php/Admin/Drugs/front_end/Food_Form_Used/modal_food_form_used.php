{#- Converted from admin/Admin/Drugs/front_end/Food_Form_Used/modal_food_form_used.php by tools/port/php2jinja.py. Do not edit: convert again. #}
<!-- modal for adding food form used -->



<div class="modal fade modal-drug" id="modalAdd_food_form_used">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">

            <div class="container-fluid">
                <div class="row">
                    <div class="col-md-12">
                        <div class="card">
                            <div class="card-header" data-background-color="green">
                                <button type="button" class="close" data-dismiss="modal"
                                    aria-hidden="true">&times;</button>
                                <h4 class="title"> <b> Add Food Form Used </b></h4>
                            </div>
                            <div class="card-content">
                                <form method="post" enctype="multipart/form-data"
                                    action="../back_end/backend_food_form_used.php">


                                    <div class="well" style="background-color: #f9fcf9;">
                                        <div class="row">
                                            <div class="col-md-12">
                                                <div><br>
                                                    <label>Food Form Used</label>




                                                    <input type="text" id="food_form_used_name"
                                                        name="food_form_used_name" class="form-control" list="food_form_used_fu">
                                                    <datalist id="food_form_used_fu">
                                                        {% do php.assign('qry2_food_form_used', query('SELECT DISTINCT food_form_used	 FROM drug___food_form_used ', [])) %}{% for _ in forever() %}{% if not truthy(php.assign('rw2_food_form_used', fetch(php.qry2_food_form_used))) %}{% break %}{% endif %}{% do php.assign('food_form_used', php.rw2_food_form_used['food_form_used']) %}                                                        <option value="{{ php.food_form_used }}" />
                                                        {% endfor %}                                                    </datalist>
                                                </div>
                                            </div>

                                        </div>
                                    </div>

                                    <div class="well" style="background-color: #f9fcf9;">
                                        <div class="row">
                                            <div class="col-md-12">
                                                <div><br>
                                                    <label>Name Of Product</label>




                                                    <input type="text" id="food_form_used_name_of_product"
                                                        name="food_form_used_name_of_product" class="form-control">

                                                </div>
                                            </div>

                                        </div>
                                    </div>
                                    <div class="well" style="background-color: #f9fcf9;">
                                        <div class="row">
                                            <div class="col-md-12">
                                                <div><br>
                                                    <label>Part Used</label>




                                                    <input type="text" id="food_form_used_part_used"
                                                        name="food_form_used_part_used" class="form-control">

                                                </div>
                                            </div>

                                        </div>
                                    </div>
                                    <div class="well" style="background-color: #f9fcf9;">
                                        <div class="row">
                                            <div class="col-md-12">
                                                <div><br>
                                                    <label>Company Name</label>




                                                    <input type="text" id="food_form_used_company_name"
                                                        name="food_form_used_company_name" class="form-control"
                                                        list="company_name_fu">
                                                    <datalist id="company_name_fu">
                                                        {% do php.assign('qry2_company_name', query('SELECT DISTINCT company_name	 FROM drug___food_form_used ', [])) %}{% for _ in forever() %}{% if not truthy(php.assign('rw2_company_name', fetch(php.qry2_company_name))) %}{% break %}{% endif %}{% do php.assign('company_name', php.rw2_company_name['company_name']) %}                                                        <option value="{{ php.company_name }}" />
                                                        {% endfor %}                                                    </datalist>
                                                </div>
                                            </div>

                                        </div>
                                    </div>
                                    <!---------------------	section 	for notes ---------------------------->
                                    {% include resolve('modal_without_form.php', 'Admin/Drugs/front_end/Food_Form_Used') %}
                                    <!---------------------	section 	for notes  end---------------------------->
                            </div>


                            <button type="submit" name="btn_Add_food_form_used"
                                class="btn btn-success pull-right"><i class="material-icons ">add</i>
                                Add</button>
                            </form>
                        </div>

                    </div>
                </div>
            </div>
        </div>
    </div>
</div>










<!-- modal for editing food form detailes -->








<div class="modal fade modal-drug" id="modalEdit_food_form_used">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">

            <div class="container-fluid">
                <div class="row">
                    <div class="col-md-12">
                        <div class="card">
                            <div class="card-header" data-background-color="green">
                                <button type="button" class="close" data-dismiss="modal"
                                    aria-hidden="true">&times;</button>
                                <h4 class="title"> <b> Edit Food Form Used</b></h4>
                            </div>
                            <div class="card-content">
                                <form method="post" enctype="multipart/form-data"
                                    action="../back_end/backend_food_form_used.php">

                                    <div id="modalEdit_food_form_used1">


                                    </div>



                                    <button type="submit" name="edit_food_form_used"
                                        class="btn btn-success pull-right"><i class="material-icons ">add</i>
                                        Update</button>

                                </form>
                            </div>

                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>