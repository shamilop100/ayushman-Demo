"""Gate for one research (or validated) Drug JSON file, before it goes further in the pipeline.
Ported from PHP (ticket 18).
No database, no web: reads the file, ai_research/schema/drug.schema.json, ai_research/sources.json
and the demo state report (ai_research/examples/demo_drugs_state.json, written by export_drugs).

Errors (exit 1): not JSON or not schema-valid; file name not the scientific-name slug; a source that
does not count or a claim with none (one counting source is enough, ticket 19); a legal status of
"not listed" / "not yet assessed" that does not cite the own site of the authority it names; for a Drug the demo already has, a filled section, heading or name language; an
empty research target without a `searched` line; a name not written "<Latin> - <native script>" or
from a site that is not a name source; ticket 21's wording rules (banned words from
ai_research/wording.json, one name per cell, natural content and formulation limits and order); an empty
clinical pharmacology, pregnancy or breast-feeding category whose searched note does not name the required
searches (ticket 22 round 2); an animal/lab interaction without D1's label, a dosage form with a company, a brand
or a second row of the same form (D6) (decision record 0001). Warnings (exit 0): a new Drug the importer would list as not-enough-evidence.
--reject: on failure, rename the file to <file>.rejected.

  .venv\\Scripts\\python tools\\ai\\check_research.py ai_research\\out\\research\\vitex-negundo.json [--state <file>] [--library <index.json>] [--reject]
"""
import os
import re
import sys

from drugai import cli
from drugai import export
from drugai import library as lib
from drugai import php
from drugai import research
from drugai import schema
from drugai import wording
from drugai.clean import allowlist_load, clean_document, has_section, url_on
from drugai.importer_names import normalise_scientific
from drugai.paths import DEMO_DIR

# Legal-status authorities whose own (search) page may state "not listed" (ticket 19): authority => its site.
LEGAL_AUTHORITIES = {'IUCN': 'iucnredlist.org', 'CITES': 'cites.org'}

ABSENCE = re.compile(r'^\s*(not\s+(yet\s+)?(listed|evaluated|assessed|included)|unlisted)\b', re.IGNORECASE | re.ASCII)


def main(argv):
    cli.setup()
    usage = ('Usage: .venv\\Scripts\\python tools\\ai\\check_research.py <file.json> [--state <demo_drugs_state.json>] '
             '[--library <index.json>] [--reject]\n')
    args = argv[1:]
    file = None
    reject = False
    state_path = DEMO_DIR + '/ai_research/examples/demo_drugs_state.json'
    library_path = None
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
        elif a == '--reject':
            reject = True
        elif file is None and a[:2] != '--':
            file = a
        else:
            cli.err(usage)
            return 1
        i += 1
    if file is None:
        cli.err(usage)
        return 1
    errors, warnings = check(file, state_path, library_path)
    for e in errors:
        cli.out('ERROR: %s\n' % e)
    for w in warnings:
        cli.out('WARNING: %s\n' % w)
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


def authority_site(authority):
    """The site of a known authority named in the text ("IUCN", "IUCN Red List", "cites"), or None."""
    for name, site in LEGAL_AUTHORITIES.items():
        if re.search(r'\b%s\b' % name, authority, re.IGNORECASE):
            return site
    return None


def legal_status_sources(row):
    """A legal status row's sources: its own and its notes' (the status is stated in either)."""
    sources = list(php.values(row['sources']))
    for nt in php.values(row['notes']):
        sources += php.values(nt['sources'])
    return sources


def check(file, state_path, library_path):
    """(errors, warnings) for one file."""
    errors = []
    warnings = []
    doc = cli.read_json(file)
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
        if cli.basename(file) != expected:
            errors.append('file name should be %s (the scientific-name slug)' % expected)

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

    # ticket 20: evidence level (and system) on medical uses, human evidence only; pharmacology blocks say
    # what they describe, interaction and pharmacovigilance rows name their item
    # decision record 0001: D1 the animal/lab interaction label, D6 generic dosage forms, one per form
    for path, message in (research.medical_use_reference_problems(doc) + research.pharmacology_block_problems(doc)
                          + research.interaction_label_problems(doc) + research.dosage_form_problems(doc)):
        errors.append('%s: %s' % (path, message))
    # ticket 21: wording, one name per cell, count and order limits, name format
    problems = wording.count_problems(doc)
    try:
        lists = wording.load()
        problems += wording.banned_word_problems(doc, lists) + wording.one_name_problems(doc, lists)
    except RuntimeError as e:
        errors.append(str(e))
    for path, message in problems:
        errors.append('%s: %s' % (path, message))
    # ticket 19: "not listed" stands only on the own (search) page of the authority it names
    for i, row in enumerate(php.values(doc['legal_status'])):
        if not ABSENCE.search(row['legal_status']):
            continue
        site = authority_site(row['authority'])
        if site is None:
            errors.append('legal_status[%d]: "%s" needs the own page of the authority it names, and no site is known for "%s" '
                          '(known: %s): leave it out' % (i, row['legal_status'], row['authority'],
                                                         ', '.join(LEGAL_AUTHORITIES)))
        elif not any(url_on(s['url'], site) for s in legal_status_sources(row)):
            errors.append('legal_status[%d]: "%s" must cite the %s page that shows it (%s), e.g. its search for this species'
                          % (i, row['legal_status'], row['authority'], site))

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

    if existing is not None:
        who = 'Drug %s %s' % (php.strval(existing['id']), php.strval(existing['drug_name']))
        filled_headings = existing.get('filled_headings') or {}
        if not isinstance(filled_headings, dict):
            filled_headings = {}
        for section, status in existing['sections'].items():
            if status != 'filled' or not php.truthy(doc.get(section)):
                continue
            if section in export.HEADING_SECTIONS and filled_headings.get(section) is not None:
                # a fixed-heading section is filled per heading: rows at headings the Drug has no row at are allowed
                for i, row in enumerate(php.values(doc[section])):
                    if export.heading_taken(section, row, filled_headings[section]):
                        errors.append('%s[%d]: heading %d is already filled in the demo (%s): leave it out, it is not researched'
                                      % (section, i, export.row_heading(section, row), who))
                continue
            errors.append('%s is already filled in the demo (%s): leave it empty, it is not researched' % (section, who))
        for lang, status in php.items(existing['names']):
            # language 1 is the scientific name: it lives in drug.scientific_name, not in names
            if str(lang) != '1' and status == 'filled' and php.truthy(
                    doc['names'].get(str(lang)) if isinstance(doc['names'], dict) else None):
                errors.append('names.%s is already filled in the demo (%s): leave it empty, it is not researched' % (lang, who))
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
