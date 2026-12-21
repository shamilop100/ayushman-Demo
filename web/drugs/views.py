"""The public Drug pages (port of ``admin/User/Drugs/``).

Each view runs the PHP page's queries (``drugs.sql``, copied unchanged) and renders a template that mirrors the PHP
page's HTML. The comparison tests (``tests/web``) check that every page gives the same HTML as the PHP page.

One departure from PHP (decision record 0002, E14.7): a section, sub-table or heading with no rows to show is left out.
PHP counted a section's rows in its own table (``n_*``) but showed the rows of a different query (joined to their
notes, parts, ...), so a section could print its heading and no rows; here each ``n_*`` counts the rows shown.
"""
import re
from itertools import groupby

from django.http import HttpResponseRedirect
from django.shortcuts import render

from legacy import db
from legacy.notes import notes_context
from legacy.php import php_eq, php_intval, php_str
from legacy.session import user_page

from . import medical_uses as medical_use_cells
from . import sql
from .save import sections

NAME_LANGUAGES = range(7)  # 0 common, 1 scientific, 2 Sanskrit, 3 Hindi, 4 Urdu, 5 Tamil, 6 Malayalam


def _label_and_url(reference):
    """A stored "Label (url)" reference as (label, url); a bare link is its own label, other text has no url. The same
    patterns as the pipeline's ``export.ref_sources``."""
    text = php_str(reference).strip()
    found = re.fullmatch(r'(.*?\S)\s+\((https?://\S+)\)', text, re.ASCII)
    if found:
        return found.group(1), found.group(2)
    if re.match(r'^https?://', text, re.ASCII | re.IGNORECASE):
        return text, text
    return (text, '') if text else None


def drugs_index(request):
    """``User/Drugs/index.php``: a redirect, with no login check."""
    return HttpResponseRedirect('./front_end/index.php')


@user_page
def drug_list(request):
    """``User/Drugs/front_end/index.php``: every visible Drug."""
    return render(request, 'drugs/index.html', {'drugs': db.rows(sql.INDEX__QUERY_SELECT)})


def _lab_value_groups(found):
    """``section_lab_values.php``: rows grouped by ``type`` as PHP's while loop groups them; each group is shown with
    the ``index_sort`` of its last row, and only its rows with that ``index_sort`` until the first other one."""
    groups = []
    data, main_type, index_sort = [], '', 0
    for row in found:
        if php_eq(main_type, ''):
            main_type = row['type']
            data.append(row)
            index_sort = row['index_sort']
        elif php_eq(main_type, row['type']):
            data.append(row)
            index_sort = row['index_sort']
        else:
            groups.append((data, index_sort))
            main_type = row['type']
            index_sort = row['index_sort']
            data = [row]
    groups.append((data, index_sort))
    tables = []
    for data, index_sort in groups:
        shown, started = [], False
        for row in data:
            if php_eq(row['index_sort'], index_sort):
                shown.append(row)
                started = True
            elif started:
                break
        tables.append(shown)
    return tables


def lab_value_tables(found):
    """Decision record 0003, Lab values: the tables of ``_lab_value_groups`` (one per type, the Heading) split into one
    table per Subheading, in the order the Subheadings first come; rows without one (Admin rows) stay one table. Each
    table is ``{'type', 'first' (the first table of its type: the Heading is shown above it), 'sub_heading', 'rows'}``."""
    tables = []
    for rows in _lab_value_groups(found):
        if not rows:
            continue
        by_sub = {}
        for row in rows:
            by_sub.setdefault(php_str(row.get('sub_heading')).strip(), []).append(row)
        for n, (sub, sub_rows) in enumerate(by_sub.items()):
            tables.append({'type': rows[0]['type'], 'first': n == 0, 'sub_heading': sub, 'rows': sub_rows})
    return tables


def part_used_rows(found):
    """Decision record 0003, section 7: the rows of the Parts Used query (one per part and note) as the table's rows,
    ``{'sl', 'part', 'name', 'description', 'notes'}``, one per part in the order they come. A part's notes are the ones
    with a heading, text, photo or source; a note with a source or photo gets its icon (NOTE_EXIST), the heading and
    text show in the Description cell after the part's own description."""
    rows, by_part = [], {}
    for row in found:
        key = row['ref_id']
        entry = by_part.get(key)
        if entry is None:
            entry = by_part[key] = {'sl': len(rows) + 1, 'part': php_str(row['part']).strip(),
                                    'name': php_str(row['name_of_partUsed']).strip(),
                                    'description': php_str(row['property_partUsed']).strip(), 'notes': []}
            rows.append(entry)
        heading, text = php_str(row.get('heading')).strip(), php_str(row.get('notes')).strip()
        photo = php_str(row.get('photo')).strip()
        sourced = (php_str(row.get('link')).strip() != '' or php_str(row.get('link_word')).strip() != ''
                   or photo not in ('', '../images/No_Image.png'))
        if heading or text or sourced:
            entry['notes'].append({'id': row['id'], 'heading': heading, 'notes': text, 'NOTE_EXIST': 1 if sourced else 0})
    return rows


def _index_sort_rows(found, index_sort):
    """``pharmacodynamics_table`` / ``pharmacovigilance_table``: the rows with this ``index_sort``, up to the first row
    with another one after them."""
    shown, started = [], False
    for row in found:
        if php_eq(row['index_sort'], index_sort):
            shown.append(row)
            started = True
        elif started:
            break
    return shown


# Decision record 0002, E14.6: the Pharmacodynamics headings shown as tables with their own columns: index_sort =>
# [(header, row key)], the first one the row's sub_heading; Evidence (the note's link) and Notes follow.
DYNAMICS_TABLE_COLUMNS = {
    # decision record 0002, E15.4 (ticket 17): what an animal or laboratory study found, apart from the interactions.
    # Decision record 0003 (pharmacodynamics P2): no longer researched; rows already there are still shown.
    13: [('Finding', 'sub_heading'), ('Phytochemical or preparation', 'phytochemical'), ('Model', 'model'),
         ('Effect', 'effect')],
}
# Decision record 0003, pharmacodynamics P3 and P4: the context document's exact columns (after SLNO), as
# [(header, row key)]; the first is the row's sub_heading. EVIDENCE is the row's short reference (the note's link),
# NOTES the note's text followed by that reference in brackets (drugs/sections/_dynamics_table.html).
EVIDENCE, NOTES = 'evidence', 'notes'
DYNAMICS_CONTEXT_COLUMNS = {
    1: [('Site', 'sub_heading'), ('Compound', 'phytochemical'), ('Effect', 'effect'), ('Evidence', EVIDENCE)],
    6: [('Interacting drug', 'sub_heading'), ('Phytochemical involved', 'phytochemical'), ('Mechanism', 'mechanism'),
        ('Severity', 'severity'), ('Notes', NOTES)],
    7: [('Food', 'sub_heading'), ('Phytochemical involved', 'phytochemical'), ('Mechanism', 'mechanism'),
        ('Severity', 'severity'), ('Notes', NOTES)],
}
# Decision record 0003, pharmacodynamics P6: a heading shown under another name than the one stored (the pipeline's
# export.PHARMACODYNAMICS_SHOWN_HEADINGS)
DYNAMICS_SHOWN_HEADINGS = {5: 'Relative Efficacy and Potency'}


def dynamics_blocks(dynamics):
    """The Pharmacodynamics section as [(kind, rows, columns)], headings 0-13 in order: 1, 6 and 7 the context
    document's tables ('context_table', decision record 0003), 13 a table with Evidence and Notes (0002, E15.4), the
    others descriptions."""
    available = [row['index_sort'] for row in dynamics]
    blocks = []
    for index_sort in range(14):
        if not any(php_eq(value, index_sort) for value in available):
            continue
        if index_sort in DYNAMICS_CONTEXT_COLUMNS:
            blocks.append(('context_table', _index_sort_rows(dynamics, index_sort), DYNAMICS_CONTEXT_COLUMNS[index_sort]))
        elif index_sort in DYNAMICS_TABLE_COLUMNS:
            blocks.append(('table', _index_sort_rows(dynamics, index_sort), DYNAMICS_TABLE_COLUMNS[index_sort]))
        else:
            rows = _index_sort_all(dynamics, index_sort)
            if index_sort in DYNAMICS_SHOWN_HEADINGS:
                rows = [dict(row, main_heading=DYNAMICS_SHOWN_HEADINGS[index_sort]) for row in rows]
            blocks.append(('description', rows, None))
    return blocks
# The same for Pharmacovigilance (decision record 0002, E14.6, ticket 05): Side Effects (0), Other ADR (1),
# Contraindicated in / with (3, 4), Precautions in diseases / with other medicines (5, 6), Pregnancy (7) and Breast
# Feeding (8). Toxicity (2) and Elderly/Pediatric Use (9) stay heading + notes. Decision record 0003
# (0003-context/pharmacovigilance.md, P4, P10, P11): the column is "Severity or category", Evidence is "Evidence /
# reference", and 2 and 9 are bullet points, one row each.
_ITEM_HEADERS = [('Item', 'sub_heading'), ('Phytochemical or whole drug', 'phytochemical'),
                 ('Severity or category', 'severity')]
_ITEM_ADVICE_HEADERS = _ITEM_HEADERS + [('Advice', 'advice')]
VIGILANCE_TABLE_COLUMNS = {
    0: _ITEM_HEADERS, 1: _ITEM_HEADERS,
    3: _ITEM_ADVICE_HEADERS, 4: _ITEM_ADVICE_HEADERS, 5: _ITEM_ADVICE_HEADERS, 6: _ITEM_ADVICE_HEADERS,
    7: [('Classification system', 'sub_heading'), ('Category', 'category'), ('Trimester', 'trimester'),
        ('Advice', 'advice'), ('Exposure / preparation', 'exposure')],
    8: [('Classification system', 'sub_heading'), ('Category', 'category'), ('Advice', 'advice'),
        ('Exposure / preparation', 'exposure')],
}
VIGILANCE_BULLET_HEADINGS = (2, 9)
VIGILANCE_EVIDENCE_HEADER = 'Evidence / reference'


def _index_sort_all(found, index_sort):
    """``pharmacodynamics_discription`` / ``pharmacovigilance_discription``: every row with this ``index_sort``."""
    return [row for row in found if php_eq(row['index_sort'], index_sort)]


@user_page
def drug_page(request):
    """``User/Drugs/front_end/drugs.php?id=``: one Drug and all its sections."""
    raw_id = request.GET.get('id')
    drug_id = php_intval(raw_id)
    context = notes_context(request)
    if db.one(sql.DRUGS__QUERY_VISIBLE_DRUG, [drug_id]) is None:
        return render(request, 'drugs/not_found.html', context)
    text_id = '' if raw_id is None else raw_id

    def count(found):
        return len(found)

    parts_used = db.rows(sql.SQL_QUERYS_DRUGS__QUERY_SELECT_PARTS_USED, [drug_id])
    part_rows = part_used_rows(parts_used)
    adulterants = db.rows(sql.SECTION_ADULTERANTS__QUERY_SELECT, [drug_id])
    natural_content = db.rows(sql.SQL_QUERYS_DRUGS__QUERY_DRUG___NATURAL_CONTENT, [drug_id])
    natural_notes = db.rows(sql.SECTION_NATURAL_CONTENT__STMT_SELCT_GENERAL_NOTES,
                            ['drug___natural_content', drug_id, 'NATURAL CONTENT NOTES'])
    medical_uses = db.rows(sql.SQL_QUERYS_DRUGS__QUERY_DRUG___MEDICAL_USES, [drug_id])
    experimental = db.rows(sql.SQL_QUERYS_DRUGS__QUERY_SELECT_EXP, [text_id])
    clinical = db.rows(sql.SQL_QUERYS_DRUGS__QUERY_SELECT_DRUG___CLINICAL_PHARMACOLOGY, [drug_id])
    basic = db.rows(sql.SQL_QUERYS_DRUGS__QUERY_SELECT_DRUG___BASIC_PHARMACOLOGY, [drug_id])
    kinetics = db.rows(sql.SQL_QUERYS_DRUGS__QUERY_SELECT_DRUG___PHARMACOKINETICS, [drug_id])
    dynamics = db.rows(sql.SQL_QUERYS_DRUGS__QUERY_SELECT_DRUG___PHARMACODYNAMICS, [drug_id])
    vigilance_count = db.rows(sql.SQL_QUERYS_DRUGS__QUERY_SELECT_DRUG___PHARMACOVIGILANCE, [drug_id])
    dosage_form = db.rows(sql.SQL_QUERYS_DRUGS__QUERY_SELECT_DRUG___DOSAGE_FORM, [drug_id])
    food_form = db.rows(sql.SQL_QUERYS_DRUGS__QUERY_SELECT_DRUG___FOOD_FORM_USED, [drug_id])
    formulations = db.rows(sql.SQL_QUERYS_DRUGS__QUERY_SELECT_IMPORTANT_FORMULATIONS, [drug_id])
    lab_values_count = db.rows(sql.SQL_QUERYS_DRUGS__QUERY_DRUG___LAB_VALUES, [drug_id])
    legal_status = db.rows(sql.SQL_QUERYS_DRUGS__QUERY_SELECT_LEGAL_STATUS, [drug_id])

    context.update(
        row_single_drug=db.one(sql.DRUGS__ROW_SINGLE_DRUG, [text_id]) or {},
        parts_used=parts_used, part_rows=part_rows, adulterants=adulterants, experimental=experimental, clinical=clinical, basic=basic, kinetics=kinetics,
        dosage_form=dosage_form, food_form=food_form, legal_status=legal_status,
        n_parts_used=count(part_rows), n_adulterants=count(adulterants), n_natural_content=count(natural_content) + count(natural_notes),
        n_medical_uses=count(medical_uses), n_experimental=count(experimental), n_clinical=count(clinical),
        n_basic=count(basic), n_kinetics=count(kinetics), n_dynamics=count(dynamics),
        n_vigilance=count(vigilance_count), n_dosage_form=count(dosage_form), n_food_form=count(food_form),
        n_formulations=count(formulations), n_lab_values=count(lab_values_count), n_legal_status=count(legal_status),
    )

    # General Details (a language whose names are all blank has no row: E14.7)
    context['names'] = [[row for row in db.rows(sql.SECTION_GENERAL_DRUGS__QRY_NAMES, [str(language), text_id])
                         if not php_eq(row['name'], '')]
                        for language in NAME_LANGUAGES]
    context['general_notes'] = db.rows(sql.SECTION_GENERAL_DRUGS__STMT_SELCT_GENERAL_NOTES,
                                       ['drug___single_drug', drug_id, 'SINGLE DRUG NOTES'])

    # Natural Contents: the general note above the table (E14.2) shows the section even with no rows
    if context['n_natural_content'] != 0:
        context['natural_notes'] = natural_notes
        context['natural_strength'] = db.rows(sql.SECTION_NATURAL_CONTENT__QUERY_SELECT_NATURAL_CNSTRENGTH, [drug_id])
        context['natural_nutrients'] = db.rows(sql.SECTION_NATURAL_CONTENT__QUERY_SELECT_NATURAL_CN, [drug_id])
        context['natural_phyto'] = db.rows(sql.SECTION_NATURAL_CONTENT__QUERY_SELECT_NATURAL_, [drug_id])
        context['n_natural_content'] = (count(context['natural_nutrients']) + count(context['natural_phyto'])
                                        + count(natural_notes))

    # Medical Uses (decision record 0003, Medical uses: Type labels, the short SOM-Reference, the Evidence Level)
    if context['n_medical_uses'] != 0:
        three = [drug_id, drug_id, drug_id]
        context['medical_classical'] = medical_use_cells.decorate(
            db.rows(sql.SECTION_MEDICAL_USERS__QUERY_SELECT_MEDICAL_USERS, three))
        context['medical_pharmacological'] = medical_use_cells.decorate(
            db.rows(sql.SECTION_MEDICAL_USERS__QUERY_SELECT_MEDICAL_USERS_OTHER, three))
        context['medical_notes'] = db.rows(sql.SECTION_MEDICAL_USERS__STMT_SELCT_GENERAL_NOTES,
                                           ['drug___medical_uses', drug_id, 'MEDICAL USES NOTES'])
        context['n_medical_tables'] = count(context['medical_classical']) + count(context['medical_pharmacological'])
        context['n_medical_uses'] = context['n_medical_tables'] + count(context['medical_notes'])

    # Pharmacodynamics: 1, 6 and 7 are the context document's tables (decision record 0003), 13 Preclinical
    # Pharmacological Findings a table (E15.4); the others descriptions
    if context['n_dynamics'] != 0:
        blocks = dynamics_blocks(dynamics)
        context['dynamics_blocks'] = blocks
        context['n_dynamics'] = count(blocks)

    # Pharmacovigilance: the section runs its own query (ordered by index_sort only); 0, 1 and 3-8 are tables with
    # their own columns (E14.6), 2 and 9 bullet points (decision record 0003, §15)
    if context['n_vigilance'] != 0:
        vigilance = db.rows(sql.SECTION_PHARMACOVIGILANCE__QUERY_SELECT_EXP, [drug_id])
        available = [row['index_sort'] for row in vigilance]
        blocks = []
        for index_sort in (0, 1, 2, 3, 4, 5, 6, 7, 8, 9):
            if not any(php_eq(value, index_sort) for value in available):
                continue
            if index_sort in VIGILANCE_TABLE_COLUMNS:
                blocks.append(('table', _index_sort_rows(vigilance, index_sort), VIGILANCE_TABLE_COLUMNS[index_sort]))
            elif index_sort in VIGILANCE_BULLET_HEADINGS:
                blocks.append(('bullets', _index_sort_all(vigilance, index_sort), None))
            else:
                blocks.append(('description', _index_sort_all(vigilance, index_sort), None))
        context['vigilance_blocks'] = blocks
        context['vigilance_evidence_header'] = VIGILANCE_EVIDENCE_HEADER
        context['n_vigilance'] = count(blocks)

    # Important Formulations: each links to the formula with that exact name. Decision record 0002, E15.6 (ticket 19):
    # each system's Main ones first, then Unclassified (also a row no one classified yet), then Minor (the query's
    # order); Main or Minor shows the source that states it. An Admin Main or Minor without a source is shown, and
    # listed, as Unclassified (display only: the row stays as it is, on the Admin fixes report, E3)
    if context['n_formulations'] != 0:
        for row in formulations:
            found = db.one(sql.SECTION_IMPORTANT_FORMULATIONS__FORMULA_ID, [php_str(row['formulation'])])
            row['FORMULA_ID'] = found['id'] if found else None
            row['CLASSIFICATION'] = sections.stated_classification(row['classification'], row['classification_source'])
            row['CLASSIFICATION_SOURCE'] = (_label_and_url(row['classification_source'])
                                            if row['CLASSIFICATION'] != sections.FORMULATION_UNCLASSIFIED else None)
        rank = sections.FORMULATION_CLASSIFICATIONS.index
        context['formulations'] = [row for _, rows in groupby(formulations, key=lambda r: r['system_of_medicine'])
                                   for row in sorted(rows, key=lambda r: rank(r['CLASSIFICATION']))]

    # Lab Values
    if context['n_lab_values'] != 0:
        lab_rows = db.rows(sql.SECTION_LAB_VALUES__QUERY_SELECT_DRUG___LAB_VALUES, [drug_id])
        context['lab_tables'] = lab_value_tables(lab_rows)
        context['n_lab_values'] = count(context['lab_tables'])

    return render(request, 'drugs/drug.html', context)
