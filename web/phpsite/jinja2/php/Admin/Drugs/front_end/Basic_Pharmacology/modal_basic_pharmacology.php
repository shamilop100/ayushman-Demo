{#- Converted from admin/Admin/Drugs/front_end/Basic_Pharmacology/modal_basic_pharmacology.php by tools/port/php2jinja.py. Do not edit: convert again. #}
{% from 'php/Admin/Drugs/back_end/notes_modal.php.macros' import create_modal_for_pharmacho with context %}

<!-- add Experimental Pharmacology -->

{% do php.assign('main_heading', '<select class="form-control" name="main_heading">\n<option>Select Heading </option>\n\n<option value=0>General Details</option>\n<option  value=1>Therapeutic Category </option>\n<option value=2>Dosage </option>\n<option value=3>Routes Of Administration </option>\n \n \n \n\n\n</select>') %}{{ create_modal_for_pharmacho('modalAdd_basic_Pharmacology', php.singleDrug_id, 'drug___basic_pharmacology', 'BASIC PHARMACOLOGY', 'btn_add_basic_Pharmacology', 'backend_basic_pharmacology', php.main_heading, 'Basic Pharmacology') }}