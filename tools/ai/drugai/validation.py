"""Validation step of the AI research pipeline (spec decision 3, ticket 07).
 - claims(): every claim of a research file with its sources: what the validator agent judges,
   one verdict per (claim, source).
 - apply(): applies those verdicts. It can only remove: a source counts only if it is supported
   AND on the allowlist; a claim left without one is blanked; dosage, pharmacovigilance and legal
   status need two independent publications. A source without a verdict counts as unsupported.
"""
import copy
import re

from . import library as lib
from . import php
from .clean import NOTE_SECTIONS, clean_document, publication, pmid as clean_pmid, source_counts, url_on
from .export import PHARMACOVIGILANCE_HEADINGS, SECTIONS
from .research import TARGETS

VERDICTS = ('supported', 'unsupported', 'unreachable')

LANGUAGES = {'0': 'Common (English)', '2': 'Sanskrit', '3': 'Hindi', '4': 'Urdu', '5': 'Tamil', '6': 'Malayalam'}

# Legal-status authorities whose own page states the status (ticket 17): authority => its site.
LEGAL_AUTHORITIES = {'IUCN': 'iucnredlist.org', 'CITES': 'cites.org'}

# Sections whose rows are a heading only: their content is in the notes, so a row goes when all its notes do.
NOTE_CONTENT_SECTIONS = ('experimental_pharmacology', 'basic_pharmacology', 'clinical_pharmacology',
                         'pharmacokinetics', 'pharmacodynamics', 'pharmacovigilance')

# Sections whose claims need two independent publications (spec decision 3, ticket 17).
TWO_PUBLICATION_SECTIONS = ('pharmacovigilance', 'legal_status', 'medical_uses', 'dosage_forms')


def source_key(source):
    """How a verdict names a source: its url, or for a source without one (a book), its label."""
    return source['url'] if source['url'] != '' else source['label']


def needs_two_publications(key, row, dose_library=None):
    """Does this row's claim need two independent publications (dosage, pharmacovigilance, legal status)?"""
    if key == 'pharmacovigilance':
        return True
    if key == 'legal_status':
        site = LEGAL_AUTHORITIES.get(row['authority'])
        for s in (publication_sources(key, row) if site is not None else []):
            if url_on(s['url'], site):
                return False
        return True
    if key not in ('medical_uses', 'dosage_forms') or php.trim(row['dosage']) == '':
        return False
    for s in (php.values(row['sources']) if dose_library else []):
        if lib.volume_of(s, dose_library) is not None:
            return False
    return True


def publication_sources(key, row):
    """The sources that count towards a row's two publications (a dose: the row's own; PV and legal: row and notes)."""
    sources = list(php.values(row['sources']))
    if key in ('pharmacovigilance', 'legal_status'):
        for nt in php.values(row['notes']):
            sources += php.values(nt['sources'])
    return sources


def publication_count(sources, pmids=None):
    """Number of different publications among sources; pmids: url => PubMed id, as the validator recorded it."""
    keys = []
    for s in sources:
        k = publication(s, pmids or {})
        if k not in keys:
            keys.append(k)
    pm = sum(1 for k in keys if k.startswith('pmid: '))
    pmc = sum(1 for k in keys if k.startswith('pmc: '))
    other = len(keys) - pm - pmc
    # a PMC article with an unknown PubMed id may be any of the PubMed articles: count the fewest possible
    return other + max(pm, pmc)


def row_text(key, row):
    """A section row's own fields as "field: value" text (not notes, sources or evidence)."""
    parts = []
    if key == 'pharmacovigilance':
        parts.append('heading: ' + PHARMACOVIGILANCE_HEADINGS[php.intval(row['index'])])
    for field, value in row.items():
        if field in ('evidence', 'sources', 'notes', 'additional_notes', 'index'):
            continue
        if php.is_array(value):
            value = ', '.join(php.strval(x) for x in php.values(value))
        if value != '' and value is not None:
            parts.append('%s: %s' % (field, php.trim(php.strip_tags(php.strval(value)))))
    return '%s: %s' % (key, '; '.join(parts))


def note_text(nt):
    """A note as plain text: "Heading: text"."""
    return php.trim((nt['heading'] + ': ' if nt['heading'] != '' else '') + php.html_entity_decode(php.strip_tags(nt['html'])))


def _genus(name):
    for tok in name.split(' '):
        if tok != '':
            return tok
    return ''


def claims(doc, library=None):
    """Every claim of a Drug JSON document, in document order: {path, text, evidence, needs_two_publications, sources}."""
    dose_library = lib.for_drug(library or lib.empty(), doc['drug']['scientific_name'])
    out = []

    def add(path, text, evidence, two, sources):
        out.append({'path': path, 'text': text, 'evidence': evidence, 'needs_two_publications': two,
                    'sources': php.values(sources)})
    d = doc['drug']
    # the Drug's own fields are two claims on the same sources: a page often states the name but not the family
    add('drug', 'scientific name: %s; common name: %s; synonyms: %s; origin: %s' % (
        d['scientific_name'], d['common_name'], ', '.join(php.values(d['synonyms'])), d['origin']), '', False, d['sources'])
    if php.trim(d['family']) != '':
        add('drug.family', 'family of %s (the family of its genus %s): %s' % (
            d['scientific_name'], _genus(d['scientific_name']), d['family']), '', False, d['sources'])
    for lang, names in php.items(doc['names']):
        for i, n in enumerate(php.values(names)):
            add('names.%s[%d]' % (lang, i), '%s name of %s: %s' % (LANGUAGES[str(lang)], d['scientific_name'], n['value']),
                '', False, n['sources'])
    for key in SECTIONS:
        for r, row in enumerate(php.values(doc[key])):
            if key in NOTE_SECTIONS:
                add('%s[%d]' % (key, r), '%s: %s' % (key, note_text(row)), row['evidence'], False, row['sources'])
                continue
            two = needs_two_publications(key, row, dose_library)
            add('%s[%d]' % (key, r), row_text(key, row), row['evidence'], two, row['sources'])
            for notes_key in ('notes', 'additional_notes'):
                for i, nt in enumerate(php.values(row.get(notes_key) or [])):
                    add('%s[%d].%s[%d]' % (key, r, notes_key, i), note_text(nt),
                        nt['evidence'] if nt['evidence'] != '' else row['evidence'], two, nt['sources'])
    return out


def apply(doc, verdicts, allowlist, library=None):
    """Apply verdicts ([{path, source, verdict, reason, pmid?}]) to a research document.
    Returns (validated document, report)."""
    doc = copy.deepcopy(doc)
    library = library or lib.empty()
    dose_library = lib.for_drug(library, doc['drug']['scientific_name'])
    researched_targets = [key for key in TARGETS if php.truthy(doc[key])]
    all_claims = claims(doc, library)
    cited = {}
    for c in all_claims:
        for s in c['sources']:
            cited.setdefault(c['path'], {})[source_key(s)] = True
    judged = {}
    ignored = {}
    pmids = {}
    for v in php.values(verdicts):
        v = v if isinstance(v, dict) else {}
        path = php.strval(v['path']) if v.get('path') is not None else ''
        source = php.strval(v['source']) if v.get('source') is not None else ''
        if source not in cited.get(path, {}):
            # a verdict can only judge a source the research file cites for that claim
            ignored['%s @ %s' % (path if path != '' else '(no path)', source)] = True
            continue
        valid = v.get('verdict') is not None and php.in_array_strict(v['verdict'], VERDICTS)
        p = clean_pmid(v['pmid']) if v.get('pmid') is not None else None
        if p is not None:
            # the article this url is, as the validator found it; a url given two different ids is unknown
            pmids[source] = '' if source in pmids and pmids[source] != p else p
        judged.setdefault(path, {})[source] = {
            'verdict': v['verdict'] if valid else 'unsupported',
            'reason': (php.strval(v['reason']) if v.get('reason') is not None else '') if valid
            else 'invalid verdict ' + php.json_encode(v.get('verdict'), unescaped_slashes=False, unescaped_unicode=False),
        }

    # per claim: each source's verdict; a source counts only if supported and on the allowlist
    report = {}
    counts = {}
    for c in all_claims:
        entry = {'path': c['path'], 'text': c['text'], 'outcome': 'kept', 'reason': '', 'sources': []}
        for_names = 'taxonomy' if c['path'] in ('drug', 'drug.family') else ('names' if c['path'].startswith('names.') else False)
        for s in c['sources']:
            k = source_key(s)
            j = judged.get(c['path'], {}).get(k, {'verdict': 'unsupported', 'reason': 'no verdict'})
            entry['sources'].append({'source': k, 'verdict': j['verdict'], 'reason': j['reason']})
            counts.setdefault(c['path'], {})[k] = j['verdict'] == 'supported' and source_counts(s, c['evidence'], allowlist, for_names)
        report[c['path']] = entry

    def keep(sources, path):
        return [s for s in php.values(sources) if counts.get(path, {}).get(source_key(s))]

    # the Drug: its sources must support the name; the family additionally needs one of its own
    name_sources = keep(doc['drug']['sources'], 'drug')
    family_sources = keep(doc['drug']['sources'], 'drug.family') if 'drug.family' in report else []
    if 'drug.family' in report and (not name_sources or not family_sources):
        doc['drug']['family'] = ''
        report['drug.family']['outcome'] = 'blanked'
        report['drug.family']['reason'] = ('no supported source: family left blank' if name_sources
                                           else 'no supported source for the Drug itself: family left blank')
    doc['drug']['sources'] = [s for s in php.values(doc['drug']['sources'])
                              if counts.get('drug', {}).get(source_key(s)) or counts.get('drug.family', {}).get(source_key(s))
                              ] if name_sources else []

    for lang, names in php.items(doc['names']):
        for i, n in enumerate(php.values(names)):
            n['sources'] = keep(n['sources'], 'names.%s[%d]' % (lang, i))
    for key in SECTIONS:
        doc[key] = php.values(doc[key])
        for r, row in enumerate(doc[key]):
            original = copy.deepcopy(row)
            row['sources'] = keep(original['sources'], '%s[%d]' % (key, r))
            notes = 0
            rejected = 0
            for notes_key in ('notes', 'additional_notes'):
                if row.get(notes_key) is None:
                    continue
                row[notes_key] = php.values(row[notes_key])
                for i, nt in enumerate(row[notes_key]):
                    path = '%s[%d].%s[%d]' % (key, r, notes_key, i)
                    had_sources = bool(php.values(nt['sources']))
                    nt['sources'] = keep(nt['sources'], path)
                    notes += 1
                    if had_sources and not nt['sources']:
                        # the note cited sources and none supports it: its text goes, even if the row's own source would cover it
                        nt['heading'] = ''
                        nt['html'] = ''
                        report[path]['outcome'] = 'blanked'
                        report[path]['reason'] = 'no supported source: its own sources were judged unsupported or unreachable'
                        rejected += 1
            if notes > 0 and rejected == notes and key in NOTE_CONTENT_SECTIONS:
                row['sources'] = []  # a row whose content is its notes goes with them

    # two independent counting publications for dosage, pharmacovigilance and legal status
    one_reason = 'only one publication supports it; two independent publications are needed'
    for key in TWO_PUBLICATION_SECTIONS:
        for r, row in enumerate(doc[key]):
            if not needs_two_publications(key, row, dose_library) \
                    or publication_count(publication_sources(key, row), pmids) != 1:
                continue
            if key in ('medical_uses', 'dosage_forms'):
                row['dosage'] = ''
                report['%s[%d]' % (key, r)]['reason'] = 'dosage blanked: ' + one_reason
            else:
                row['sources'] = []
                for nt in php.values(row['notes']):
                    nt['sources'] = []
                report['%s[%d]' % (key, r)]['reason'] = one_reason

    # blank what is left without a counting source (same rules as the importer)
    validated, _, core_supported, log = clean_document(doc, allowlist)
    for line in log:
        m = re.match(r'(\S+): blanked', line, re.ASCII)
        if not m:
            continue
        for path, entry in report.items():
            if path == m.group(1) or path.startswith(m.group(1) + '.'):
                entry['outcome'] = 'blanked'
                if entry['reason'] == '' or entry['reason'].startswith('dosage blanked'):
                    entry['reason'] = 'no supported source'
    if not core_supported:
        report['drug']['outcome'] = 'blanked'
        report['drug']['reason'] = 'no supported source: a new Drug will be not-enough-evidence'
    # a research target the validation emptied: say so, so the file still explains every empty target
    for key in researched_targets:
        if not validated[key]:
            validated.setdefault('searched', [])
            validated['searched'] = php.values(validated['searched'])
            validated['searched'].append({'section': key,
                                          'note': 'Researched, but all rows were blanked by validation (no supported source); see the report.'})

    summary = {'claims': len(report), 'kept': 0, 'blanked': 0, 'supported': 0, 'unsupported': 0, 'unreachable': 0}
    for entry in report.values():
        summary[entry['outcome']] += 1
        for s in entry['sources']:
            summary[s['verdict']] += 1
    return validated, {'summary': summary, 'claims': list(report.values()), 'ignored_verdicts': list(ignored.keys())}
