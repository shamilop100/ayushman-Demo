"""The Drug save handlers (``admin/Admin/Drugs/back_end``) in Python. ``ADDRESSES`` maps each PHP file to its view."""
from . import general, pharmacology, sections

BACK_END = 'Admin/Drugs/back_end/'

ADDRESSES = {
    'backend_legal_status.php': sections.legal_status,
    'backend_food_form_used.php': sections.food_form_used,
    'backen_important_formulations.php': sections.important_formulations,
    'backend_dosage_form.php': sections.dosage_form,
    'backend_lab_values.php': sections.lab_values,
    'backend_natural_content.php': sections.natural_content,
    'backend_parts_used.php': sections.parts_used,
    'backend_adulterants.php': sections.adulterants,
    'backend_medical_users.php': sections.medical_uses,
    'backend_basic_pharmacology.php': pharmacology.basic,
    'backend_clinical_pharmacology.php': pharmacology.clinical,
    'backend_experimental_pharmacology.php': pharmacology.experimental,
    'backend_Pharmacodynamics.php': pharmacology.pharmacodynamics,
    'backend_Pharmacokinetics.php': pharmacology.pharmacokinetics,
    'backend_Pharmacovigilance.php': pharmacology.pharmacovigilance,
    'backend_addGenereal_drugs.php': general.general,
    'notes_modal.php': general.notes_modal,
}
