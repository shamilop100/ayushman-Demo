"""The Drug search pages (port of ``admin/User/Drugs/Search/``): one query each, one row per result."""
from django.http import Http404
from django.shortcuts import render

from legacy import db
from legacy.php import php_eq
from legacy.session import user_page

from . import medical_uses, sql

# page -> its query (every page lists only Drugs that are not hidden)
QUERIES = {
    'breast_feed': sql.BREAST_FEED__QUERY_DRUG___TERAPUTIC,
    'cintra_int': sql.CINTRA_INT__QUERY_DRUG___TERAPUTIC,
    'dosage_form': sql.DOSAGE_FORM__QUERY_DRUG___DOSAGE,
    'drug_inraction': sql.DRUG_INRACTION__QUERY_DRUG___TERAPUTIC,
    'family': sql.FAMILY__QUERY_DRUG___LANGUAG,
    'food_form_used': sql.FOOD_FORM_USED__QUERY_DRUG___FOOD,
    'food_interaction': sql.FOOD_INTERACTION__QUERY_DRUG___TERAPUTIC,
    'lab_values': sql.LAB_VALUES__QUERY_DRUG___,
    'legal_status': sql.LEGAL_STATUS__QUERY_DRUG___,
    'medical_uses': sql.MEDICAL_USES__QUERY_DRUG___MEDICAL_USES,
    'natural_content': sql.NATURAL_CONTENT__QUERY_DRUG__NATURAL,
    'origin': sql.ORIGIN__QUERY_DRUG___LANGUAG,
    'other_advice': sql.OTHER_ADVICE__QUERY_DRUG___TERAPUTIC,
    'part_used': sql.PART_USED__QUERY_DRUG___PARTS,
    'adulterants': sql.ADULTERANTS__QUERY_DRUG___,
    'pregnancy': sql.PREGNANCY__QUERY_DRUG___TERAPUTIC,
    'side_effect': sql.SIDE_EFFECT__QUERY_DRUG___TERAPUTIC,
    'site_of_theraputi_action': sql.SITE_OF_THERAPUTI_ACTION__QUERY_DRUG___TERAPUTIC,
}


def language_rows(found):
    """``langauge.php``: rows come grouped by Drug and language; a Drug's row is printed when the next Drug starts,
    and once more after the loop (an empty row when there are no names). As in PHP, a Drug whose first group starts
    the row keeps the previous Drug's name until one of its own groups sets it."""
    rows = []
    names = [''] * 7
    drug_id, drug_name = '', None

    def store(row):
        language = row['LANGUAGE']
        for index in range(6):
            if php_eq(language, index):
                names[index] = row['name']
                return
        names[6] = row['name']

    for row in found:
        if php_eq(drug_id, '') or php_eq(drug_id, row['drug_id']):
            store(row)
            drug_name = row['DRUG_NAME']
        else:
            rows.append({'names': list(names), 'drug_id': drug_id, 'DRUG_NAME': drug_name})
            names = [''] * 7
            store(row)
        drug_id = row['drug_id']
    rows.append({'names': list(names), 'drug_id': drug_id, 'DRUG_NAME': drug_name})
    return rows


@user_page
def search_menu(request):
    return render(request, 'drugs/search_index.html')


@user_page
def search_page(request, page):
    page = page.lower()  # the address matches in any letter case; the page names are lower case
    if page == 'langauge':
        rows = language_rows(db.rows(sql.LANGAUGE__QUERY_DRUG___LANGUAG))
    elif page in QUERIES:
        rows = db.rows(QUERIES[page])
        if page == 'medical_uses':
            rows = medical_uses.decorate(rows)   # decision record 0003, Medical uses: as on the Drug page
    else:
        raise Http404
    return render(request, 'drugs/search/%s.html' % page, {'rows': rows})
