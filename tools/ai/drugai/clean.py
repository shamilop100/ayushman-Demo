"""Safety rules applied to a Drug JSON document before the importer writes anything:
 - sources: only those on the allowlist (ai_research/sources.json) count; others are dropped,
   and a claim left without a counting source is blanked (GLOSSARY: Blank field);
 - HTML: reduced to what the admin's editor (TinyMCE: bold, italic, underline, sup, sub) produces.
"""
import copy
import json
import os
import re

from . import library as lib
from . import php
from .export import SECTIONS, stated_classification
from .paths import DEMO_DIR

# Sections that are lists of standalone notes rather than table rows.
NOTE_SECTIONS = ('description', 'natural_content_notes', 'medical_uses_notes')
# Sections whose rows a product page may support (ticket 22 round 2; decision record 0001, D6).
PRODUCT_SECTIONS = ('dosage_forms', 'food_forms')
# Decision record 0003, Dosage forms and Food forms (replacing E14.5's "Generic" / "Proprietary"): the company column
# holds one of these or stays empty, never a company name; the product's name stays in its own column.
COMPANY_VALUES = {'dosage_forms': ('Generic', 'OTC', 'POM'), 'food_forms': ('Generic',)}
# The company column of each section that has one.
COMPANY_FIELDS = {'dosage_forms': 'company', 'food_forms': 'company_name'}
# D6's old brand value: no longer written (E14.5); the product's name goes in its place.
GENERIC_PRODUCT = 'Generic product'


class AllowlistError(RuntimeError):
    pass


def allowlist_path():
    return os.path.join(DEMO_DIR, 'ai_research', 'sources.json')


def allowlist_load(path=None, library=None):
    """{'domains': domain => tier, 'url_prefixes': prefix => tier, 'names_only', 'vernacular_only', 'name_sources',
    'section_only': domain => [section], 'never', 'library_volumes', 'library_sections': volume id => [section]}."""
    path = path or allowlist_path()
    library = library or lib.load()
    try:
        with open(path, encoding='utf-8') as f:
            data = json.load(f)
    except (OSError, ValueError):
        data = None
    if not isinstance(data, dict) or not isinstance(data.get('domains'), dict):
        raise AllowlistError('cannot read the source allowlist %s' % path)

    def lst(key):
        v = data.get(key)
        return php.values(v) if isinstance(v, (list, dict)) else []
    return {
        'domains': data['domains'],
        'url_prefixes': {php.strtolower(k): v for k, v in (data.get('url_prefixes') or {}).items()},
        'section_only': {k: php.values(v) for k, v in (data.get('section_only') or {}).items()},
        'never': lst('never'),
        'names_only': lst('names_only'),
        'vernacular_only': lst('vernacular_only'),
        'name_sources': lst('name_sources'),
        'library_volumes': list(library['volumes'].keys()),
        # a volume that lists its sections counts only there (the floras: description and part used, E15.1)
        'library_sections': {vid: list(v['sections']) for vid, v in library['volumes'].items()
                             if isinstance(v.get('sections'), list)},
    }


def host_in(host, domain):
    """Is host the domain or a subdomain of it?"""
    domain = php.strtolower(domain)
    return host == domain or host.endswith('.' + domain)


def on_entry(url, entry):
    """Is the url under an allowlist entry: a url prefix (starting "https://", case ignored) or a domain?"""
    if php.strtolower(entry).startswith('https://'):
        return php.strtolower(php.trim(url)).startswith(php.strtolower(entry))
    host = php.strtolower(php.url_host(php.trim(url)))
    return host != '' and host_in(host, entry)


def allowlisted(url, allowlist):
    """Is the url on an allowlisted domain (or a subdomain of one), or under an allowlisted url prefix (a journal's
    DOIs, decision record 0002, E14.14)? A domain on the never list is never allowlisted."""
    host = php.strtolower(php.url_host(php.trim(url)))
    if host == '' or any(host_in(host, d) for d in allowlist.get('never', [])):
        return False
    if any(host_in(host, d) for d in allowlist['domains']):
        return True
    return any(on_entry(url, prefix) for prefix in allowlist.get('url_prefixes', {}))


def source_counts(source, evidence, allowlist, role, section=None):
    """Does this source count? A url must be https on an allowlisted domain (or a subdomain of one);
    names-only domains (Wikidata) count only for a name or the Drug's taxonomy (role 'names' or
    'taxonomy'), vernacular-only domains only for a name ('names'). Any other https page (a company or
    shop page) counts only for a dosage or food form row itself ('product'; decision record 0001, D6).
    A source without a url
    (a book) counts only for a traditional-use claim, unless it names a volume of the pharmacopoeia
    library (`library`): that book counts for any claim (a volume that lists its sections, a flora, only in those:
    decision record 0002, E15.1). role: 'names' (names.*), 'taxonomy'
    (drug.sources), 'product' (a dosage_forms or food_forms row) or False (any other claim). section: the section
    the claim is in; a section-only domain or url prefix counts only there (GBIF, for the IUCN category: decision
    record 0002, E12; the clinical and secondary safety sources of E14.14, for safety and interactions). A domain on the never list (Scribd, the Egyptian Drug Authority: E14.14) never counts, not even as a
    product page."""
    url = php.trim(source['url'])
    if url == '' and source.get('library') is not None:
        volume = php.strval(source['library'])
        sections = allowlist.get('library_sections', {}).get(volume)
        return volume in allowlist.get('library_volumes', []) and (sections is None or section in sections)
    if url == '':
        return php.trim(source['label']) != '' and evidence == 'traditional-use'
    parts = php.parse_url(url)
    if not parts or 'scheme' not in parts or 'host' not in parts or php.strtolower(parts['scheme']) != 'https':
        return False
    host = php.strtolower(parts['host'])
    for domain in allowlist.get('never', []):
        if host_in(host, domain):
            return False  # before the product rule below, which would otherwise take any https page
    for key, sections in allowlist.get('section_only', {}).items():
        if on_entry(url, key):
            return section in sections
    for domain in allowlist.get('vernacular_only', []):
        if host_in(host, domain):
            return role == 'names'
    for domain in allowlist['names_only']:
        if host_in(host, domain):
            return role in ('names', 'taxonomy')
    if allowlisted(url, allowlist):
        return True
    return role == 'product'


def on_product_page(source, allowlist):
    """Is the source a product (company or shop) page: an https page on no allowlisted domain? (D6)"""
    return php.url_host(php.trim(source['url'])) != '' and not allowlisted(source['url'], allowlist)


def url_on(url, domain):
    """Is the url's host the domain or a subdomain of it?"""
    host = php.strtolower(php.url_host(php.trim(url)))
    return host != '' and host_in(host, domain)


def clean_sources(sources, evidence, allowlist, role, path, log, section=None):
    """Keep only the sources that count; each dropped one is logged."""
    kept = []
    for src in php.values(sources):
        if source_counts(src, evidence, allowlist, role, section):
            kept.append(src)
        else:
            sections = allowlist.get('library_sections', {}).get(php.strval(src.get('library')))
            if src['url'] == '' and sections is not None:
                what = '"%s" (a flora volume: counts only in %s)' % (src['label'], ', '.join(sections))
            else:
                what = src['url'] if src['url'] != '' else '"%s" (no url; only counts for traditional-use, or as a volume of the library index)' % src['label']
            log.append('%s: source %s does not count' % (path, what))
    return kept


# Elements the editor produces, and lists (decision record 0003: the Natural contents general note is bullet points,
# 0003-context/natural_content.md). Anything else is unwrapped (its text kept).
TAGS = ('p', 'strong', 'b', 'em', 'i', 'u', 'sup', 'sub', 'br', 'span', 'a', 'ul', 'ol', 'li')

_DROP_BLOCK = re.compile(r'<(script|style|iframe|object|embed|noscript|template)\b[^>]*>.*?</\1\s*>',
                         re.IGNORECASE | re.DOTALL | re.ASCII)
_DROP_SINGLE = re.compile(r'<(script|style|iframe|object|embed|noscript|template)\b[^>]*/?>', re.IGNORECASE | re.ASCII)
_COMMENT = re.compile(r'<!--.*?-->', re.DOTALL)
_TAG = re.compile(r'<(/?)([a-zA-Z][a-zA-Z0-9]*)((?:[^<>"\']|"[^"<>]*"|\'[^\'<>]*\')*)>')
_UNDERLINE = re.compile(r'style\s*=\s*["\'][^"\']*text-decoration\s*:\s*underline', re.IGNORECASE | re.ASCII)
_HREF = re.compile(r'href\s*=\s*(["\'])(https?://[^"\'<>\s]+)\1', re.IGNORECASE | re.ASCII)


def clean_html(html):
    """Reduce HTML to the editor's tags. Text between tags is kept byte for byte (so admin content that
    is already clean comes out unchanged), except that a "<" that does not start a complete tag is
    escaped, so a broken tag can never become markup on the page. Dropped: script/style (with their
    content), comments, every attribute except a[href] (http/https only) + target="_blank", and spans
    other than the editor's underline span. Tags are re-nested: a closing tag closes everything opened
    inside it, and whatever is still open at the end is closed."""
    html = _DROP_BLOCK.sub('', html)
    html = _DROP_SINGLE.sub('', html)
    html = _COMMENT.sub('', html)

    out = []
    open_ = []  # stack of [tag, emitted?]
    offset = 0
    while True:
        m = _TAG.search(html, offset)
        if not m:
            break
        out.append(html[offset:m.start()].replace('<', '&lt;'))
        offset = m.end()
        tag = php.strtolower(m.group(2))
        attrs = m.group(3)
        if m.group(1) == '/':
            i = len(open_) - 1
            while i >= 0 and open_[i][0] != tag:
                i -= 1
            if i < 0:
                continue  # closes nothing that is open: drop it
            while len(open_) > i:
                t, emitted = open_.pop()
                if emitted:
                    out.append('</%s>' % t)
            continue
        if tag == 'br':
            out.append('<br />')
            continue
        emit = None
        if tag == 'span':
            if _UNDERLINE.search(attrs):
                emit = '<span style="text-decoration: underline;">'
        elif tag == 'a':
            h = _HREF.search(attrs)
            if h:
                emit = '<a href="%s" target="_blank">' % php.htmlspecialchars(php.html_entity_decode(h.group(2)))
        elif tag in TAGS:
            emit = '<%s>' % tag
        if emit is not None:
            out.append(emit)
        if php.rtrim(attrs)[-1:] != '/':  # <x/> opens nothing
            open_.append([tag, emit is not None])
    out.append(html[offset:].replace('<', '&lt;'))
    while open_:
        t, emitted = open_.pop()
        if emitted:
            out.append('</%s>' % t)
    return ''.join(out)


def clean_document(doc, allowlist):
    """Apply the safety rules to a (schema-valid) Drug JSON document.
    Returns (cleaned document, number of claims blanked, core supported?, log)."""
    doc = copy.deepcopy(doc)
    log = []
    blanked = [0]

    def blank(path):
        blanked[0] += 1
        log.append('%s: blanked (no allowlisted source)' % path)

    doc['drug']['sources'] = clean_sources(doc['drug']['sources'], '', allowlist, 'taxonomy', 'drug', log)
    core_supported = bool(doc['drug']['sources'])

    for lang, names in list(php.items(doc['names'])):
        kept = []
        for i, n in enumerate(php.values(names)):
            n['sources'] = clean_sources(n['sources'], '', allowlist, 'names', 'names.%s[%d]' % (lang, i), log)
            if n['sources']:
                kept.append(n)
            else:
                blank('names.%s[%d]' % (lang, i))
        doc['names'][lang] = kept

    for key in SECTIONS:
        kept = []
        for r, row in enumerate(php.values(doc[key])):
            path = '%s[%d]' % (key, r)
            if key in NOTE_SECTIONS:
                row['sources'] = clean_sources(row['sources'], row['evidence'], allowlist, False, path, log, key)
                row['html'] = clean_html(row['html'])
                if row['sources']:
                    kept.append(row)
                else:
                    blank(path)
                continue
            row['sources'] = clean_sources(row['sources'], row['evidence'], allowlist,
                                           'product' if key in PRODUCT_SECTIONS else False, path, log, key)
            # decision record 0003 (replacing E14.5): the company column is one of COMPANY_VALUES or empty, never a company name
            company_field = COMPANY_FIELDS.get(key)
            if company_field is not None and php.trim(row.get(company_field) or '') not in COMPANY_VALUES[key]:
                row[company_field] = ''
            product_only = bool(row['sources']) and all(on_product_page(s, allowlist) for s in row['sources'])
            if product_only:
                # a product page shows only that the form exists: its content, dose, uses and uncited notes need another source
                filled = [f for f in ('content_specification', 'dosage', 'uses_html') if php.trim(row.get(f) or '') != '']
                if filled:
                    for f in filled:
                        row[f] = ''
                    log.append('%s: %s blanked (a product page supports only that the form exists)' % (path, ', '.join(filled)))
            if php.values(row.get('classification_source') or []):
                # decision record 0002, E15.6: Main or Minor only on a counting source, else the formulation is Unclassified
                row['classification_source'] = clean_sources(row['classification_source'], row['evidence'], allowlist,
                                                             False, path + '.classification_source', log, key)
                stated = stated_classification(row.get('classification'), row['classification_source'])
                if stated != row.get('classification'):
                    row['classification'] = stated
                    log.append('%s.classification: %s (no counting source states it)' % (path, stated))
            row_cited = bool(row['sources'])
            notes_cited = False
            for notes_key in ('notes', 'additional_notes'):
                if row.get(notes_key) is None:
                    continue
                row[notes_key] = php.values(row[notes_key])
                for i, nt in enumerate(row[notes_key]):
                    nt['sources'] = clean_sources(nt['sources'], nt['evidence'] if nt['evidence'] != '' else row['evidence'],
                                                  allowlist, False, '%s.%s[%d]' % (path, notes_key, i), log, key)
                    nt['html'] = clean_html(nt['html'])
                    notes_cited = notes_cited or bool(nt['sources'])
            if not row_cited and not notes_cited:
                blank(path)
                continue
            if not row_cited or product_only:
                for notes_key in ('notes', 'additional_notes'):
                    if row.get(notes_key) is None:
                        continue
                    cited = []
                    for i, nt in enumerate(row[notes_key]):
                        if nt['sources']:
                            cited.append(nt)
                        else:
                            blank('%s.%s[%d]' % (path, notes_key, i))
                    row[notes_key] = cited
            for html_key in ('property_html', 'uses_html'):
                if row.get(html_key) is not None:
                    row[html_key] = clean_html(row[html_key])
            kept.append(row)
        doc[key] = kept
    return doc, blanked[0], core_supported, log


def has_section(doc):
    """Does a (cleaned) document have at least one non-blank section?"""
    return any(php.truthy(doc[key]) for key in SECTIONS)
