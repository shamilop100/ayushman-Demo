"""Decision record 0003 (ai_research/decisions/0003-context.md): general rules of the owner's context document that
every section shares, as pieces the gate (check_research.py) and the section chats reuse:
 - evidence labels: the study type and its OCEBM level, written "(RCT, Level 1b)"; "Classical" for a classical
   indication with no study (owner, 21 Dec 2026: the OCEBM 2009 table, each study type with its own levels);
 - short references: a journal article as "Journal year, PMID n" or "Journal year, DOI 10..."; a classical text as
   [A.H, C-12, S-56] (text, sthana-chapter, shloka; owner, 21 Dec 2026), its texts and sthanas listed in
   ai_research/wording.json (classical_texts, classical_sections).
The other general rules live where the rules they extend live: whole drug or phytochemical in
research.pharmacology_block_problems; "Glycyrrhizin (GZ)", one item per row, word limits, vague terms and AYUSH terms in
wording.py. Each check returns a list of (path, message).
"""
import regex

from . import php
from .clean import url_on

# Study types (the docx's short forms; "NRTC" in the docx is the non-randomised controlled trial, NRCT) and the OCEBM
# 2009 levels each may have: a systematic review 1a (of RCTs), 2a (of cohort studies), 3a (of case-control studies);
# an RCT 1b, 2b when of low quality; a cohort study 2b, 4 when poor; a case-control study 3b, 4 when poor; case series
# and case reports 4; expert opinion, and the bench and animal research OCEBM puts with it, 5.
STUDY_TYPES = {
    'SR/MA': ('Systematic review and meta-analysis', ('1a', '2a', '3a')),
    'SR': ('Systematic review', ('1a', '2a', '3a')),
    'MA': ('Meta-analysis', ('1a', '2a', '3a')),
    'RCT': ('Randomised controlled trial', ('1b', '2b')),
    'NRCT': ('Non-randomised controlled trial', ('2b',)),
    'Coh': ('Cohort study', ('2b', '4')),
    'CC': ('Case-control study', ('3b', '4')),
    'CS': ('Case series', ('4',)),
    'CR': ('Case report', ('4',)),
    'EO': ('Expert opinion', ('5',)),
    'Animal': ('Animal study', ('5',)),
    'In vitro': ('In vitro study', ('5',)),
}
OCEBM_LEVELS = ('1a', '1b', '1c', '2a', '2b', '2c', '3a', '3b', '4', '5')
CLASSICAL = 'Classical'
_TYPES = '|'.join(regex.escape(t) for t in sorted(STUDY_TYPES, key=len, reverse=True))
EVIDENCE_LABEL = regex.compile(r'\(\s*(%s)\s*,\s*Level\s+(%s)\s*\)' % (_TYPES, '|'.join(OCEBM_LEVELS)))
# Anything written like an evidence label ("(Trial, Level 1b)", "(RCT, Level 6)"), to be checked
LABEL_LIKE = regex.compile(r'\([^()]{1,40},\s*Level\s*[^()]{0,6}\)', regex.IGNORECASE)
LABEL_EXAMPLE = '"(RCT, Level 1b)"'


def evidence_label(text):
    """(study type, level) of an evidence label "(RCT, Level 1b)", ('Classical', '') for "Classical", else None (a
    level not in OCEBM included)."""
    text = php.trim(php.strval(text))
    if text == CLASSICAL:
        return CLASSICAL, ''
    m = EVIDENCE_LABEL.fullmatch(text)
    return (m.group(1), m.group(2)) if m else None


def evidence_label_problem(text):
    """'' for a good evidence label, else what is wrong with it."""
    found = evidence_label(text)
    if found is None:
        return ('an evidence label is written %s: the study type (%s) and its OCEBM level, or "%s"'
                % (LABEL_EXAMPLE, ', '.join(STUDY_TYPES), CLASSICAL))
    kind, level = found
    if kind != CLASSICAL and level not in STUDY_TYPES[kind][1]:
        return ('"%s": an OCEBM level for a %s is %s (decision record 0003, the OCEBM 2009 table)'
                % (php.trim(text), STUDY_TYPES[kind][0].lower(), ' or '.join('Level ' + lv for lv in STUDY_TYPES[kind][1])))
    return ''


def evidence_label_problems(doc):
    """Every evidence label written in a cell or note (anything shaped "(<type>, Level <n>)") that is not a good one."""
    from .wording import content_cells
    problems = []
    for path, text in content_cells(doc):
        for m in LABEL_LIKE.finditer(text):
            message = evidence_label_problem(m.group(0))
            if message:
                problems.append((path, '"%s": %s' % (m.group(0), message)))
                break
    return problems


# ---- short references --------------------------------------------------------------------------

# Where a journal article is cited: its PubMed or PMC page, or its DOI
ARTICLE_SITES = ('pubmed.ncbi.nlm.nih.gov', 'pmc.ncbi.nlm.nih.gov', 'doi.org')
ARTICLE_PATHS = ('ncbi.nlm.nih.gov/pmc/', 'ncbi.nlm.nih.gov/pubmed/')
# "J Ethnopharmacol 2020, PMID 31883475", "Phytother Res 2019, DOI 10.1002/ptr.6355"
JOURNAL_LABEL = regex.compile(r'[^,\[\]·]{2,80}? (?:1[89]|20)\d\d, (?:PMID \d{1,9}|DOI 10\.\d{4,9}/\S+)')
# Decision record 0002, E10 (until the Medical uses chat moves the level to its own column): a medical use's first
# source label starts "<level> · " or "Classical · <system> · "
LEGACY_PREFIX = regex.compile(r'^(?:[^·]{1,40} · ){1,2}')
LEADING_EVIDENCE_LABEL = regex.compile(r'^\([^()]{1,40},\s*Level\s*[^()]{0,6}\)\s+')
# [A.H, C-12, S-56]: text, sthana-chapter, shloka (a range "S-10-12" too)
CLASSICAL_REF = regex.compile(r'\[([A-Z][A-Za-z]*(?:\.[A-Z][A-Za-z]*)*), ([A-Z][a-z]{0,2})-(\d+), S-(\d+(?:-\d+)?)\]')
BRACKET = regex.compile(r'\[[^\[\]]*\]')
CLASSICAL_EXAMPLE = '[A.H, C-12, S-56] (Ashtanga Hridaya, Chikitsa sthana chapter 12, shloka 56)'


def _is_article(url):
    u = php.strtolower(php.strval(url))
    return any(url_on(u, site) for site in ARTICLE_SITES) or any(p in u for p in ARTICLE_PATHS)


def classical_ref_problem(text, lists):
    """'' for a good classical short form "[A.H, C-12, S-56]", else what is wrong (texts and sthanas from wording.json)."""
    m = CLASSICAL_REF.fullmatch(text)
    if not m:
        return '"%s": a classical text is cited as %s' % (text, CLASSICAL_EXAMPLE)
    texts = lists.get('classical_texts') or {}
    sthanas = lists.get('classical_sections') or {}
    if m.group(1) not in texts:
        return ('"%s": "%s" is not a classical text of ai_research/wording.json (classical_texts: %s); the owner adds texts there'
                % (text, m.group(1), ', '.join(sorted(texts))))
    if m.group(2) not in sthanas:
        return ('"%s": "%s" is not a sthana of ai_research/wording.json (classical_sections: %s); the owner adds them there'
                % (text, m.group(2), ', '.join(sorted(sthanas))))
    return ''


def reference_label_problem(source, lists):
    """'' when a source's label is in the short form decision record 0003 asks for, else what is wrong:
    a journal article (its PubMed, PMC or DOI page) "Journal year, PMID n" or "Journal year, DOI 10..."; a classical
    text cited by name (no url, not a library volume) with its short form [A.H, C-12, S-56]; every bracket in a label
    is such a short form. Other sources (MSKCC, WHO, eCFR ...) keep their short name."""
    label = php.trim(php.strval(source.get('label')))
    plain = LEGACY_PREFIX.sub('', label) if ' · ' in label else label
    # 0003-context/pharmacovigilance.md, P6: an evidence label may come first, "(SR/MA, Level 1a) J Hypertens 2017,
    # PMID 28660884" (its level is checked where it is required)
    plain = LEADING_EVIDENCE_LABEL.sub('', plain)
    for m in BRACKET.finditer(plain):
        message = classical_ref_problem(m.group(0), lists)
        if message:
            return message
    url = php.trim(php.strval(source.get('url')))
    if url != '' and _is_article(url) and not JOURNAL_LABEL.fullmatch(plain):
        return ('the label "%s" of %s: cite a journal article as "Journal, year, PMID or DOI", e.g. '
                '"J Ethnopharmacol 2020, PMID 31883475" (decision record 0003)' % (label, url))
    if url == '' and not php.trim(php.strval(source.get('library'))) and not BRACKET.search(plain):
        return ('the label "%s": a classical text is cited in its short form, %s (decision record 0003)'
                % (label, CLASSICAL_EXAMPLE))
    return ''


def _sources(doc):
    """Every source of a Drug JSON document, as (path, source)."""
    from .export import SECTIONS
    out = [('drug.sources[%d]' % i, s) for i, s in enumerate(php.values(doc['drug']['sources']))]
    for lang, names in php.items(doc['names']):
        for i, n in enumerate(php.values(names)):
            out += [('names.%s[%d].sources[%d]' % (lang, i, j), s) for j, s in enumerate(php.values(n['sources']))]
    for key in SECTIONS:
        for r, row in enumerate(php.values(doc[key])):
            path = '%s[%d]' % (key, r)
            out += [('%s.sources[%d]' % (path, j), s) for j, s in enumerate(php.values(row.get('sources') or []))]
            out += [('%s.classification_source[%d]' % (path, j), s)
                    for j, s in enumerate(php.values(row.get('classification_source') or []))]
            for notes_key in ('notes', 'additional_notes'):
                for i, nt in enumerate(php.values(row.get(notes_key) or [])):
                    out += [('%s.%s[%d].sources[%d]' % (path, notes_key, i, j), s)
                            for j, s in enumerate(php.values(nt.get('sources') or []))]
    return out


def reference_problems(doc, lists):
    """Every source whose label is not in the short form (reference_label_problem)."""
    problems = []
    for path, source in _sources(doc):
        message = reference_label_problem(source, lists)
        if message:
            problems.append((path, message))
    return problems


# ---- decision record 0003, §4: the Drug's origin ------------------------------------------

ORIGINS = ('Plant', 'Mineral', 'Animal')


def origin_problems(doc):
    """drug.origin is Plant, Mineral or Animal (or blank: an existing Drug keeps the admin's)."""
    origin = php.trim(php.strval((doc.get('drug') or {}).get('origin')))
    if origin == '' or origin in ORIGINS:
        return []
    return [('drug.origin', '"%s": the origin is Plant, Mineral or Animal (decision record 0003, section 4)' % origin)]
