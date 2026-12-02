"""Small Admin addresses written in Python by hand.

- ``set_session_ajax``: ``admin/Admin/set_session_ajax.php``. Each area's edit page calls it in the background
  whenever its window gets focus, so the save handlers (which read ``$_SESSION['drug_id']`` etc.) work on the
  item of the tab the admin is looking at.
- ``include_only``: PHP files that only other PHP files include (the public Drug page's section files, the Drug
  save handlers' helper files). They are part of ported pages; opened on their own they printed a broken fragment
  full of PHP notices. Django answers 404.
"""
from django.http import HttpResponse, HttpResponseNotFound
from django.views.decorators.csrf import csrf_exempt

from legacy.php import php_eq
from legacy.runtime import write_php_session
from legacy.session import ADMIN_ROLE_ID, php_session, session_check

# $_REQUEST['type'] -> the session variable it sets
SESSION_KEYS = [('Suppliment', 'suppliments_id'), ('Disease', 'Diseases_id'), ('Drugs', 'drug_id'),
                ('Formulas', 'formula_id'), ('Modal', 'modality_id')]


def _request_value(request, name):
    """``$_REQUEST[name]``: POST wins over GET (php.ini request_order = "GP")."""
    value = request.POST.get(name)
    return request.GET.get(name) if value is None else value


@csrf_exempt
def set_session_ajax(request):
    """Remember which item the admin is editing. PHP checked no login; Django requires an admin (decision Q18)."""
    denied = session_check(request, (ADMIN_ROLE_ID,), '/Admin/login.php')
    if denied is not None:
        return denied
    item_id = _request_value(request, 'id')
    if item_id is not None:
        kind = _request_value(request, 'type')
        for name, key in SESSION_KEYS:
            if php_eq(kind, name):
                session = php_session(request)
                session[key] = item_id
                write_php_session(request, session)
                break
    return HttpResponse('')


INCLUDE_ONLY = [
    'User/Drugs/front_end/%s' % name for name in (
        'Basic_Pharmacology/section_basic_pharmacology.php',
        'Clinical_Pharmacology/section_clinical_pharmacology.php',
        'Dosage_Forms/section_dosage_form.php',
        'Experimental_Pharmacology/section_experimental_pharmacology.php',
        'Food_Form_Used/section_food_form_used.php',
        'General_drugs/section_general_drugs.php',
        'Important_Formulations/section_Important_formulations.php',
        'Lab_Values/section_lab_values.php',
        'Legal_Status/section_legal_status.php',
        'Medical_Users/section_medical_users.php',
        'Natural_contents/section_natural_content.php',
        'Part_used/section_part_used.php',
        'Pharmacodynamics/section_pharmacodynamics.php',
        'Pharmacokinetics/section_pharmacokinetics.php',
        'Pharmacovigilance/section_pharmacovigilance.php')
] + ['Admin/Drugs/back_end/natural_content_categories.php', 'Admin/Drugs/back_end/php_functions_drugs.php']


def include_only(request):
    return HttpResponseNotFound('Not found', content_type='text/plain; charset=UTF-8')
