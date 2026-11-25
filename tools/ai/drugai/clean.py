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
from .export import SECTIONS
from .paths import DEMO_DIR

# Sections that are lists of standalone notes rather than table rows.
NOTE_SECTIONS = ('description', 'medical_uses_notes')


class AllowlistError(RuntimeError):
    pass


def allowlist_path():
    return os.path.join(DEMO_DIR, 'ai_research', 'sources.json')


def allowlist_load(path=None, library=None):
    """{'domains': domain => tier, 'names_only', 'vernacular_only', 'name_sources', 'library_volumes'}."""
    path = path or allowlist_path()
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
        'names_only': lst('names_only'),
        'vernacular_only': lst('vernacular_only'),
        'name_sources': lst('name_sources'),
        'library_volumes': list((library or lib.load())['volumes'].keys()),
    }


def host_in(host, domain):
    """Is host the domain or a subdomain of it?"""
    domain = php.strtolower(domain)
    return host == domain or host.endswith('.' + domain)


def source_counts(source, evidence, allowlist, for_names):
    """Does this source count? A url must be https on an allowlisted domain (or a subdomain of one);
    names-only domains (Wikidata) count only for a name or the Drug's taxonomy (for_names 'names' or
    'taxonomy'), vernacular-only domains only for a name ('names'). A source without a url (a book)
    counts only for a traditional-use claim, unless it names a volume of the pharmacopoeia library
    (`library`): that book counts for any claim. for_names: 'names' (names.*), 'taxonomy' (drug.sources)
    or False (any other claim)."""
    url = php.trim(source['url'])
    if url == '' and source.get('library') is not None:
        return php.strval(source['library']) in allowlist.get('library_volumes', [])
    if url == '':
        return php.trim(source['label']) != '' and evidence == 'traditional-use'
    parts = php.parse_url(url)
    if not parts or 'scheme' not in parts or 'host' not in parts or php.strtolower(parts['scheme']) != 'https':
        return False
    host = php.strtolower(parts['host'])
    for domain in allowlist.get('vernacular_only', []):
        if host_in(host, domain):
            return for_names == 'names'
    for domain in allowlist['names_only']:
        if host_in(host, domain):
            return for_names in ('names', 'taxonomy')
    for domain in allowlist['domains']:
        if host_in(host, domain):
            return True
    return False


def url_on(url, domain):
    """Is the url's host the domain or a subdomain of it?"""
    host = php.strtolower(php.url_host(php.trim(url)))
    return host != '' and host_in(host, domain)


def pmid(value):
    """A PubMed id as digits without leading zeros, or None when it is not one."""
    value = php.trim(php.strval(value))
    return value.lstrip('0') if value != '' and php.is_digits(value) and value.lstrip('0') != '' else None


def publication(source, pmids=None):
    """The publication a source comes from: "pmid: N", "pmc: N", "library: id", "book: label" or the site."""
    pmids = pmids or {}
    url = php.trim(source['url'])
    if url == '':
        if source.get('library') is not None:
            return 'library: ' + php.strval(source['library'])
        return 'book: ' + php.strtolower(php.trim(source['label']))
    host = re.sub(r'^www\.', '', php.strtolower(php.url_host(url)))
    path = php.url_path(url).rstrip('/')
    if not re.search(r'(?:^|\.)ncbi\.nlm\.nih\.gov$', host):
        return host
    m = re.fullmatch(r'/0*(\d+)', path, re.ASCII) if host == 'pubmed.ncbi.nlm.nih.gov' else None
    m = m or re.fullmatch(r'/pubmed/0*(\d+)', path, re.ASCII)
    if m:
        return 'pmid: ' + m.group(1)
    m = re.search(r'/PMC0*(\d+)(?:/|$)', path + '/', re.ASCII | re.IGNORECASE)
    if m:
        given = pmids[url] if url in pmids else source.get('pmid', '')
        p = pmid(given)
        return 'pmid: ' + p if p is not None else 'pmc: ' + m.group(1)
    return host


def clean_sources(sources, evidence, allowlist, for_names, path, log):
    """Keep only the sources that count; each dropped one is logged."""
    kept = []
    for src in php.values(sources):
        if source_counts(src, evidence, allowlist, for_names):
            kept.append(src)
        else:
            what = src['url'] if src['url'] != '' else '"%s" (no url; only counts for traditional-use, or as a volume of the library index)' % src['label']
            log.append('%s: source %s does not count' % (path, what))
    return kept


# Elements the editor produces. Anything else is unwrapped (its text kept).
TAGS = ('p', 'strong', 'b', 'em', 'i', 'u', 'sup', 'sub', 'br', 'span', 'a')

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
                row['sources'] = clean_sources(row['sources'], row['evidence'], allowlist, False, path, log)
                row['html'] = clean_html(row['html'])
                if row['sources']:
                    kept.append(row)
                else:
                    blank(path)
                continue
            row['sources'] = clean_sources(row['sources'], row['evidence'], allowlist, False, path, log)
            row_cited = bool(row['sources'])
            notes_cited = False
            for notes_key in ('notes', 'additional_notes'):
                if row.get(notes_key) is None:
                    continue
                row[notes_key] = php.values(row[notes_key])
                for i, nt in enumerate(row[notes_key]):
                    nt['sources'] = clean_sources(nt['sources'], nt['evidence'] if nt['evidence'] != '' else row['evidence'],
                                                  allowlist, False, '%s.%s[%d]' % (path, notes_key, i), log)
                    nt['html'] = clean_html(nt['html'])
                    notes_cited = notes_cited or bool(nt['sources'])
            if not row_cited and not notes_cited:
                blank(path)
                continue
            if not row_cited:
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
