"""Gate for one research (or validated) Drug JSON file, before it goes further in the pipeline.
Ported from PHP (ticket 18).
No database, no web: reads the file, ai_research/schema/drug.schema.json, ai_research/sources.json
and the demo state report (ai_research/examples/demo_drugs_state.json, written by export_drugs).

Errors (exit 1): not JSON or not schema-valid; file name not the scientific-name slug; a source that
does not count or a claim with none (one counting source is enough, ticket 19); a legal status of
absence or "not retrieved" (a searched line instead), an official classification (IUCN via GBIF, FDA GRAS via eCFR,
EMA/HMPC, FSSAI, Drugs and Cosmetics Rules) not citing its official site, or GBIF on anything but the IUCN
category (decision record 0002, E12); for a Drug the demo already has, a filled section, heading or name language; an
empty research target without a `searched` line; a name not written "<Latin> - <native script>" or
from a site that is not a name source; ticket 21's wording rules (banned words from
ai_research/wording.json, one name per cell, natural content and formulation limits and order); an empty
clinical pharmacology, pregnancy or breast-feeding category whose searched note does not name the required
searches (ticket 22 round 2); an animal/lab interaction without D1's label, or a second row of the same dosage form (D6)
(decision record 0001). Decision record 0002: every empty section and every empty
fixed heading has a searched line (E6.4); a human study in clinical pharmacology has a Pharmacological medical use (E6.1);
every part a row or study names is in parts_used (E6.2); a Classical medical use cites a classical source (E6.3);
isolated-compound data only in natural contents and experimental pharmacology (E7); with a reference page, every lead
accounted for (E8); no food product among the dosage forms (E9); at most 12 Major Phyto Chemicals counting the admin's (E4);
the Description one text block under 400 words with no part used in it, a Part used description under 300 words and
an adulterant's under 200, adulterants in their own table and no "Adulterants and substitutes" note (decision record
0003, sections 6 and 7, replacing E14.1 and E14.11);
a Medical uses general note when there are medical uses (E14.3); no AYUSH term in a Medical uses or Dosage forms cell
(E14.4), no invented category (E14.8), no "Not retrieved" row (E14.13), from the lists in ai_research/wording.json;
the pharmacodynamics and pharmacovigilance table columns only on their headings, a phytochemical on every table row
(at Pregnancy and Breast-feeding a category, with a source, never Advice or Severity wording: E14.8), Severity and Advice
fixed values (E14.6); no abbreviation in any table cell but the accepted ones in ai_research/wording.json (E14.12,
E15.3); company "Generic", "OTC", "POM" or empty in dosage forms and "Generic" or empty in food forms, with the dosage form's
generic name in its own column, one row per dosage form, part used and company, and only General Details and
Therapeutic Category in basic pharmacology (decision record 0003); every formulation Main, Minor or Unclassified, Main or Minor only with the classification_source
that states it, with its relationship (Named after the Drug, Contains it as an ingredient), no "Minor ingredient" note (E15.6,
replacing E14.9), the systems in the order Ayurveda, Siddha, Unani, Homeopathy, Sowa-Rigpa and in each the Main ones
first, then the larger quantity first (decision record 0003, Important formulations); a lab value with no pharmacopoeia source
noted "Measured in one sample, <study>", never a limit, after its Heading and Subheading's pharmacopoeia limits
(E14.10; decision record 0003, Lab values: five Headings, their Subheadings in order, a sourced note on every row,
general limits only under Contaminants and safety); in a research
file, Severity and Advice left empty rather than "Not stated", which only the validator writes (E15.2).
For an existing Drug, rows may be added to the admin's list sections (E2). Decision record 0003 (the owner's context,
replacing E14.4 and the evidence and abbreviation parts of E10 and E14.12): evidence labels written "(RCT, Level 1b)"
with the study type's OCEBM level; journal articles cited "Journal year, PMID n" (or DOI), classical texts as
[A.H, C-12, S-56]; every pharmacokinetics, pharmacodynamics and pharmacovigilance row says "Whole drug" or names its
phytochemical in full ("Glycyrrhizin (GZ)"); an abbreviation in a table cell only after its full name; one item in the
first column of every table; AYUSH terms only in Medical uses, with their English ("Jwara-Fever"); the word limits
registered in ai_research/wording.json; Medical uses (0003-context/medical_uses.md): every medical use's Evidence Level,
"Classical" on a classical indication, a human study's "(RCT, Level 1b)" on a pharmacological action, the reference
without its level, a classical one starting with its system of medicine ("Ayu · "), classical column 3 written
"Kasa-Cough". Warnings (exit 0): a new Drug the importer would list as not-enough-evidence.
--reject: on failure, rename the file to <file>.rejected.
--validated: the file is the validator's output; the researcher's follow-through checks (E6.1, E6.2, E8) are skipped,
since validation may have removed the rows they look for, and so is E15.2 (the validator writes "Not stated").
--section <section>: a section rerun (decision record 0003; drugai/sections.py names the sections): only problems in
that section (and schema errors) fail; the others are printed as "not blocking". The file may be named after the section.
--context <file>: in a section rerun, the Drug's validated file (default ai_research/out/validated/<slug>.json, when it
exists): the checks that look across sections (E6.1 a human study's medical use, E6.2 a part's parts_used row) read the
other sections there, since the rerun's file holds only its own.

  .venv\\Scripts\\python tools\\ai\\check_research.py ai_research\\out\\research\\vitex-negundo.json [--state <file>] [--library <index.json>] [--reject] [--validated] [--section <section>]
"""
import os
import sys

from drugai import admin_rows
from drugai import cli
from drugai import description_parts
from drugai import export
from drugai import general_rules
from drugai import lab_values, natural_content
from drugai import pharmacology_tables
from drugai import library as lib
from drugai import php
from drugai import research
from drugai import schema
from drugai import sections
from drugai import wording
from drugai.clean import allowlist_load, clean_document, has_section
from drugai.importer_names import normalise_scientific
from drugai.paths import DEMO_DIR, OUT_DIR

# Decision record 0002, E8: the reference pages the owner supplies (ai_research/reference/<slug>.pdf, not in git).
REFERENCE_DIR = DEMO_DIR + '/ai_research/reference'


def main(argv):
    cli.setup()
    usage = ('Usage: .venv\\Scripts\\python tools\\ai\\check_research.py <file.json> [--state <demo_drugs_state.json>] '
             '[--library <index.json>] [--reject] [--validated] [--reference-dir <folder>] [--section <section>] [--context <validated file>]\n')
    args = argv[1:]
    file = None
    reject = False
    validated = False
    reference_dir = REFERENCE_DIR
    state_path = DEMO_DIR + '/ai_research/examples/demo_drugs_state.json'
    library_path = None
    section = None
    context = None
    i = 0
    while i < len(args):
        a = args[i]
        nxt = args[i + 1] if i + 1 < len(args) else None
        if a == '--state' and nxt is not None and nxt[:2] != '--':
            state_path = nxt
            i += 1
        elif a == '--library' and nxt is not None and nxt[:2] != '--':
            library_path = nxt
            i += 1
        elif a == '--reference-dir' and nxt is not None and nxt[:2] != '--':
            reference_dir = nxt
            i += 1
        elif a == '--section' and nxt is not None and nxt[:2] != '--':
            section = nxt
            i += 1
        elif a == '--context' and nxt is not None and nxt[:2] != '--':
            context = nxt
            i += 1
        elif a == '--reject':
            reject = True
        elif a == '--validated':
            validated = True
        elif file is None and a[:2] != '--':
            file = a
        else:
            cli.err(usage)
            return 1
        i += 1
    if file is None:
        cli.err(usage)
        return 1
    if section is not None and section not in sections.GROUPS:
        cli.err('check_research: "%s" is not a section (%s)\n' % (section, ', '.join(sections.GROUPS)))
        return 1
    errors, warnings = check(file, state_path, library_path, validated, reference_dir, section, context)
    others = []
    if section is not None:
        # a section rerun: the section's own problems (and a file that is no Drug JSON) fail; the rest is reported
        others = [e for e in errors if not (sections.owns(section, e) or e.startswith(('schema: ', 'not readable')))]
        errors = [e for e in errors if e not in others]
    for e in errors:
        cli.out('ERROR: %s\n' % e)
    for w in warnings:
        cli.out('WARNING: %s\n' % w)
    for e in others:
        cli.out('OTHER SECTION (not blocking): %s\n' % e)
    if others:
        cli.out('%d problem(s) in other sections, not blocking a rerun of %s\n' % (len(others), section))
    if errors:
        cli.out('FAIL: %s: %d error(s)\n' % (cli.basename(file), len(errors)))
        if reject and os.path.isfile(file):
            # moved aside, so a resumed batch does not take a failing file as done
            try:
                os.rename(file, file + '.rejected')
                cli.out('Moved to %s.rejected\n' % file)
            except OSError:
                cli.out('Could not move %s aside\n' % file)
        return 1
    cli.out('OK: %s\n' % cli.basename(file))
    return 0


def check(file, state_path, library_path, validated=False, reference_dir=REFERENCE_DIR, section=None, context=None):
    """(errors, warnings) for one file. validated: the validator's output (skip the researcher's follow-through checks).
    section: a section rerun's file, which may be named after its section; context: then the Drug's validated file,
    where the checks across sections find the other sections (default out/validated/<slug>.json)."""
    errors = []
    warnings = []
    doc = export.with_defaults(cli.read_json(file))   # a file written before the Adulterants table has none
    if not isinstance(doc, (dict, list)):
        return ['not readable JSON'], warnings
    errors += ['schema: ' + e for e in schema.validate(doc, schema.load())]
    if errors:
        return errors, warnings

    key = normalise_scientific(doc['drug']['scientific_name'])
    if key == '':
        warnings.append('no scientific name: the importer will list this as not-enough-evidence')
    else:
        expected = key.replace(' ', '-') + '.json'
        if cli.basename(file) != expected and (section is None or cli.basename(file) != section + '.json'):
            errors.append('file name should be %s (the scientific-name slug)' % expected)

    # a section rerun: the other sections, for the checks across sections (E6.1, E6.2), are in the validated file
    across = doc
    if section is not None:
        if context is None and key != '':
            context = os.path.join(OUT_DIR, 'validated', key.replace(' ', '-') + '.json')
        base = export.with_defaults(cli.read_json(context)) if context is not None and os.path.isfile(context) else None
        if isinstance(base, dict) and isinstance(base.get('drug'), dict) \
                and normalise_scientific(base['drug']['scientific_name']) == key:
            across = sections.merge(base, doc, section)[0]

    try:
        library = lib.load(library_path)
    except RuntimeError as e:
        errors.append(str(e))
        return errors, warnings
    allowlist = allowlist_load(None, library)
    clean, _, core_supported, log = clean_document(doc, allowlist)
    errors += log
    for path, url in research.off_list_name_sources(doc['names'], allowlist):
        errors.append('%s: source %s is not a name source (%s)' % (path, url, ', '.join(allowlist['name_sources'])))
    for path, message in research.name_format_problems(doc['names']):
        errors.append('%s: %s' % (path, message))

    # decision record 0003, Medical uses (replacing ticket 20's reference prefix): the Evidence Level ("Classical", or a
    # human study's "(RCT, Level 1b)"), the SOM-Reference ("Ayu · ..."), classical terms "Kasa-Cough"; ticket 20:
    # pharmacology blocks say what they describe, interaction and pharmacovigilance rows name their item
    # decision record 0001: D1 the animal/lab interaction label, D6 generic dosage forms, one per form
    # decision record 0002, E14.6: pharmacodynamics and pharmacovigilance tables (their columns on their headings only,
    # fixed Severity and Advice values, a sourced category at Pregnancy and Breast-feeding); decision record 0003,
    # pharmacodynamics: interaction Severity Avoid, Caution or Monitor, and no research row at heading 13 (its findings
    # go to experimental_pharmacology)
    for path, message in (research.medical_use_problems(doc) + research.pharmacology_block_problems(doc)
                          + research.interaction_label_problems(doc) + research.dosage_form_problems(doc)
                          + research.basic_pharmacology_problems(doc)
                          + research.pharmacokinetics_table_problems(doc)
                          + research.pharmacodynamics_table_problems(doc) + research.preclinical_finding_problems(doc)
                          + research.pharmacovigilance_table_problems(doc)
                          # decision record 0003, 0003-context/pharmacovigilance.md: "Category C" and "L3", human
                          # studies only at Pregnancy and Breast-feeding (P8, P9), evidence labels on journal articles
                          # (P6), no row pointing at other rows (P12)
                          + research.pharmacovigilance_category_problems(doc)
                          + research.pharmacovigilance_evidence_problems(doc) + research.row_reference_problems(doc)):
        errors.append('%s: %s' % (path, message))
    # decision record 0002: classical sources (E6.3), isolated compounds (E7), food products (E9); the researcher's
    # follow-through (E6.1 human studies, E8 leads) only before validation, which may remove the rows they look for
    # E15.6 formulations Main, Unclassified, Minor (replacing E14.9); E14.10 measured lab values labelled
    problems = (research.classical_source_problems(doc) + research.isolated_compound_problems(doc)
                + research.food_in_dosage_problems(doc) + research.formulation_problems(doc)
                + research.lab_value_problems(doc))
    if not validated:
        # E15.2: "Not stated" only from the validator, after it read the source
        problems += research.not_stated_problems(doc)
        for path, message in research.human_study_problems(across):
            if section is not None and section != 'medical_uses':
                # a rerun of another section cannot add the medical use: reported, not blocking (decision record 0003)
                warnings.append('%s: %s (add it in a medical_uses rerun)' % (path, message))
            else:
                problems.append((path, message))
        slug = key.replace(' ', '-')
        problems += research.lead_problems(doc, slug != '' and os.path.isfile(os.path.join(reference_dir, slug + '.pdf')))
    for path, message in problems:
        errors.append('%s: %s' % (path, message))
    # ticket 21: wording, one name per cell, count and order limits, name format
    problems = wording.count_problems(doc)
    try:
        lists = wording.load()
        problems += wording.banned_word_problems(doc, lists) + wording.one_name_problems(doc, lists)
        # decision record 0002: AYUSH terms only in notes (E14.4), no invented categories (E14.8), never a
        # "Not retrieved" row (E14.13)
        problems += (wording.ayush_term_problems(doc, lists) + wording.invented_category_problems(doc, lists)
                     + wording.not_retrieved_problems(doc, lists))
        # decision record 0002, E14.12: no abbreviations in table cells, but the accepted ones (E15.3) and, decision
        # record 0003, one after its full name ("Glycyrrhizin (GZ)") or in an evidence label
        problems += wording.abbreviation_problems(doc, lists)
        # decision record 0003: OCEBM evidence labels, short references, the registered word limits
        problems += (general_rules.evidence_label_problems(doc) + general_rules.reference_problems(doc, lists)
                     + general_rules.origin_problems(doc)
                     + wording.word_limit_problems(doc, lists))
        # decision record 0003, Lab values: Headings and Subheadings, their order, marker assays, sourced notes
        problems += lab_values.problems(doc, lists)
        # decision record 0003, Natural contents: amounts with units, a note on every row, a bulleted general note
        problems += natural_content.problems(doc)
        # decision record 0003, Description and Part used: one description block without the part used, no
        # "Adulterants and substitutes" note on a part (the word limits are in wording.json)
        problems += description_parts.problems(doc)
        # decision record 0003, Experimental and Clinical pharmacology: their columns, evidence levels and sourced notes
        problems += pharmacology_tables.problems(doc)
    except RuntimeError as e:
        errors.append(str(e))
    for path, message in problems:
        errors.append('%s: %s' % (path, message))
    # decision record 0002, E12: legal status only as a readable source states it
    for path, message in research.legal_status_problems(doc):
        errors.append('%s: %s' % (path, message))

    # ticket 22 round 2: an empty trial or safety target must have searched the required sources
    for target, missing in research.missing_searches(doc):
        errors.append('%s: the searched note must name %s (search each of them; brief: Research targets)'
                      % (target, ', '.join(missing)))

    # a Drug the demo already has: only its empty sections and name languages may be researched
    state = cli.read_json(state_path)
    if not isinstance(state, dict) or state.get('drugs') is None:
        errors.append('cannot read the demo state report %s (run .venv\\Scripts\\python tools\\ai\\export_drugs.py)' % state_path)
        return errors, warnings
    existing = None
    for d in php.values(state['drugs']):
        if key != '' and normalise_scientific(d['scientific_name']) == key:
            existing = d
            break
    # ticket 13: an empty research target must say what was searched (an existing Drug: only targets empty in the demo)
    empty_in_demo = None if existing is None else [k for k, v in existing['sections'].items() if v == 'empty']
    for section in research.unexplained_targets(doc, empty_in_demo,
                                                None if existing is None else (existing.get('filled_headings') or {})):
        errors.append('%s is empty with no `searched` line: research it (brief: Research targets), '
                      'or add {"section": "%s", "note": "<what you searched and why nothing qualified>"} to searched'
                      % (section, section))

    # E14.2: natural contents need the Natural contents general note (an existing Drug's admin note counts)
    admin_natural_note = existing is not None and existing['sections'].get('natural_content_notes') == 'filled'
    admin_natural = existing is not None and existing['sections'].get('natural_content') == 'filled'
    for path, message in research.natural_content_note_problems(doc, admin_natural_note, admin_natural):
        errors.append('%s: %s' % (path, message))

    # E14.3: medical uses need the Medical uses general note (an existing Drug's admin note counts)
    admin_note = existing is not None and existing['sections'].get('medical_uses_notes') == 'filled'
    admin_uses = existing is not None and existing['sections'].get('medical_uses') == 'filled'
    for path, message in research.medical_uses_note_problems(doc, admin_note, admin_uses):
        errors.append('%s: %s' % (path, message))

    # E6.2: every part named has a parts_used row (this file's or, for an existing Drug, the admin's; parts_used is an
    # E2 list section since 3 Dec 2026)
    if not validated:
        admin_parts = (existing.get('admin_keys') or {}).get('parts_used', []) if existing is not None else []
        for path, message in research.part_problems(across, admin_parts):
            errors.append('%s: %s' % (path, message))
    # E4, 0003: at most 12 Major Phyto Chemicals on the page, the admin's included
    admin_phyto = php.intval(existing.get('admin_phyto_count')) if existing is not None else 0
    ai_phyto = sum(1 for row in php.values(doc['natural_content']) if php.intval(row['type']) == 1)
    if admin_phyto and ai_phyto + admin_phyto > 12:
        errors.append('natural_content: %d Major Phyto Chemicals here and %d entered by the admins: at most 12 in all, keep '
                      'the %d most linked to the main effects (decision record 0002, E4)' % (ai_phyto, admin_phyto, 12 - admin_phyto))

    if existing is not None:
        who = 'Drug %s %s' % (php.strval(existing['id']), php.strval(existing['drug_name']))
        filled_headings = existing.get('filled_headings') or {}
        if not isinstance(filled_headings, dict):
            filled_headings = {}
        for section, status in existing['sections'].items():
            if status != 'filled' or not php.truthy(doc.get(section)):
                continue
            if section in admin_rows.LIST_SECTIONS:
                continue  # E2: rows may be added to the admin's list sections (the importer skips duplicates)
            if section in export.HEADING_SECTIONS and filled_headings.get(section) is not None:
                # a fixed-heading section is filled per heading: rows at headings the Drug has no row at are allowed
                for i, row in enumerate(php.values(doc[section])):
                    if export.heading_taken(section, row, filled_headings[section]):
                        errors.append('%s[%d]: heading %d is already filled in the demo (%s): leave it out, it is not researched'
                                      % (section, i, export.row_heading(section, row), who))
                continue
            errors.append('%s is already filled in the demo (%s): leave it empty, it is not researched' % (section, who))
        # E2: names may be added to a language the admins filled (the importer skips a name with the same Latin half)
    else:
        missing = []
        if not core_supported:
            missing.append('no allowlisted source in drug.sources')
        if php.trim(doc['drug']['family']) == '':
            missing.append('no family')
        if not has_section(clean):
            missing.append('no researched section')
        if missing:
            warnings.append('new Drug with %s: the importer will list it as not-enough-evidence' % ', '.join(missing))
    return errors, warnings


if __name__ == '__main__':
    sys.exit(main(sys.argv))
