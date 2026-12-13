"""The pharmacopoeia library (ticket 12): local copies of the Ayurvedic Pharmacopoeia of India,
which pcimh.gov.in does not serve to automated readers. ai_research/library/api/index.json:
  {"volumes": [{id, label, file, downloaded_from}], "monographs": [{scientific_name, name, volume, pages: [first, last]}]}
A volume is cited as the book, without a url: {"url": "", "label": "<volume label>, p. N", "page": N,
"library": "<volume id>"}. file is the PDF's name in the index's folder; downloaded_from records where
the copy came from (audit only, never cited). A library is the loaded index (load()).

The Unani Pharmacopoeia of India (ticket 09, decision record 0002, E13) has its own index in the same format,
ai_research/library/upi/index.json. Loading the default library (the API index) adds its volumes and monographs
after the API's, so a Drug's API monograph comes first and the UPI's is found when the API lacks the Drug.

The Ayurvedic Formulary of India (ticket 10, decision record 0002, E13) is indexed by ingredient instead of by monograph:
ai_research/library/afi/index.json {"volumes": [...], "names": [{ingredient, scientific_name, note}],
"formulations": [{number, name, synonyms, reference, volume, pages, ingredients: [{name, also, part, amount, page,
scientific_name, main}]}]}. load_formulary() loads it, formulations_containing() answers "formulations containing this
Drug". An ingredient's `main` is true when the formulation is named after it, and means nothing more (decision record
0002, E15.6): the lookup gives it as `named_after`, the formulation's relationship to the Drug, never a classification. Its volume is cited like any other (`library` = its id), so load() lists it among the volumes too.

The floras (ticket 14, decision record 0002, E15.1): Hooker's Flora of British India and the Flora of China volumes,
for the description and the part used only. No online flora can be read automatically, so they are local PDFs too:
ai_research/library/flora/index.json {"volumes": [{id, label, file, downloaded_from, printed_offset, sections}]}.
A flora has no monograph list: flora_pages() finds the pages that print the Drug's scientific name or a synonym in the
volume's text layer (cached beside the PDF as <name>.pages.json). printed_offset is the printed page minus the PDF
page; sections are the Drug file sections the volume counts in. load() lists the flora volumes among the volumes, so
they are cited like the API's.
"""
import json
import os
import re

from .paths import DEMO_DIR


class LibraryError(RuntimeError):
    pass


def default_path():
    return os.path.join(DEMO_DIR, 'ai_research', 'library', 'api', 'index.json')


def upi_path():
    """The Unani Pharmacopoeia of India index (decision record 0002, E13): load() of the default library adds it."""
    return os.path.join(DEMO_DIR, 'ai_research', 'library', 'upi', 'index.json')


def formulary_path():
    return os.path.join(DEMO_DIR, 'ai_research', 'library', 'afi', 'index.json')


def flora_path():
    return os.path.join(DEMO_DIR, 'ai_research', 'library', 'flora', 'index.json')


def empty():
    """An empty library (no volumes): every rule then behaves as without a library."""
    return {'volumes': {}, 'monographs': []}


def _basename(p):
    p = p.rstrip('/')
    return p.rsplit('/', 1)[-1]


def _set(d, *keys):
    return isinstance(d, dict) and all(d.get(k) is not None for k in keys)


def load(path=None):
    """Load and check the index; each volume gets 'path', the absolute path of its PDF."""
    path = path or default_path()
    try:
        with open(path, encoding='utf-8') as f:
            data = json.load(f)
    except (OSError, ValueError):
        data = None
    if not _set(data, 'volumes', 'monographs') or not isinstance(data['volumes'], (list, dict)) \
            or not isinstance(data['monographs'], (list, dict)):
        raise LibraryError('cannot read the library index %s ({"volumes": [...], "monographs": [...]})' % path)
    folder = os.path.realpath(os.path.dirname(path)).replace('\\', '/')
    volumes = {}
    for v in (data['volumes'] if isinstance(data['volumes'], list) else data['volumes'].values()):
        if not _set(v, 'id', 'file', 'label'):
            raise LibraryError('%s: every volume needs id, label and file' % path)
        if v['file'] != _basename(str(v['file']).replace('\\', '/')):
            raise LibraryError("%s: volume %s: file must be a file name in the index's folder, not a path" % (path, v['id']))
        v = dict(v)
        v['path'] = folder + '/' + v['file']
        volumes[str(v['id'])] = v
    if path == default_path():
        volumes.update(_formulary_volumes())   # the AFI volume is citable like the API's
        volumes.update(_flora_volumes())       # and the floras, for the description and the part used (E15.1)
    monographs = data['monographs'] if isinstance(data['monographs'], list) else list(data['monographs'].values())
    for m in monographs:
        pages = m.get('pages') if isinstance(m, dict) else None
        if not _set(m, 'scientific_name', 'volume', 'pages') or str(m['volume']) not in volumes \
                or not isinstance(pages, list) or len(pages) != 2 \
                or not all(isinstance(p, int) and not isinstance(p, bool) for p in pages):
            raise LibraryError('%s: every monograph needs scientific_name, a volume listed in volumes, and pages [first, last]' % path)
    library = {'volumes': volumes, 'monographs': monographs}
    if path == default_path() and os.path.isfile(upi_path()):
        library = _with(library, load(upi_path()), upi_path())
    return library


def _with(library, more, path):
    """The library with another index's volumes and monographs added after its own (the API first, then the UPI)."""
    clash = sorted(set(library['volumes']) & set(more['volumes']))
    if clash:
        raise LibraryError('%s: volume ids already in the library: %s' % (path, ', '.join(clash)))
    volumes = dict(library['volumes'])
    volumes.update(more['volumes'])
    return {'volumes': volumes, 'monographs': list(library['monographs']) + list(more['monographs'])}


def name_key(scientific_name):
    return re.sub(r'\s+', ' ', scientific_name, flags=re.ASCII).strip(' \t\n\r\0\x0b').translate(
        {c: c + 32 for c in range(65, 91)})


def monograph_is_for(monograph, scientific_name):
    """Is this monograph about the Drug? Its scientific name or one of the synonyms the book gives."""
    syn = monograph.get('synonyms')
    syn = [] if syn is None else (syn if isinstance(syn, list) else [syn])
    names = [monograph['scientific_name']] + syn
    return name_key(scientific_name) in [name_key(n) for n in names]


def volume_of(source, library):
    """The library volume a source cites (its `library` field), or None."""
    vid = source.get('library')
    vid = '' if vid is None else str(vid)
    return library['volumes'].get(vid) if vid != '' else None


def monograph_pages(scientific_name, volume_id, library):
    """The monograph pages [first, last] of a Drug in a volume, or None."""
    for m in library['monographs']:
        if m['volume'] == volume_id and monograph_is_for(m, scientific_name):
            return m['pages']
    return None


def annotate(source, scientific_name, library):
    """The source with `local` added when it is a library volume: what the validator reads instead of the web."""
    v = volume_of(source, library)
    if v is None:
        return source
    source = dict(source)
    source['local'] = {
        'file': v['path'],
        'page': source.get('page'),
        'monograph_pages': monograph_pages(scientific_name, v['id'], library),
    }
    return source


def _formulary_volumes():
    """The volumes of the AFI index, or none when the index is not there (a checkout without the AFI)."""
    try:
        return load_formulary()['volumes']
    except LibraryError:
        return {}


def _flora_volumes():
    """The volumes of the flora index, or none when the index is not there."""
    try:
        return load_flora()['volumes']
    except LibraryError:
        return {}


def load_formulary(path=None):
    """Load and check the AFI index; each volume gets 'path', the absolute path of its PDF."""
    path = path or formulary_path()
    try:
        with open(path, encoding='utf-8') as f:
            data = json.load(f)
    except (OSError, ValueError):
        data = None
    if not _set(data, 'volumes', 'formulations') or not isinstance(data['volumes'], list) \
            or not isinstance(data['formulations'], list):
        raise LibraryError('cannot read the formulary index %s ({"volumes": [...], "formulations": [...]})' % path)
    folder = os.path.realpath(os.path.dirname(path)).replace('\\', '/')
    volumes = {}
    for v in data['volumes']:
        if not _set(v, 'id', 'file', 'label'):
            raise LibraryError('%s: every volume needs id, label and file' % path)
        if v['file'] != _basename(str(v['file']).replace('\\', '/')):
            raise LibraryError("%s: volume %s: file must be a file name in the index's folder, not a path" % (path, v['id']))
        v = dict(v)
        v['path'] = folder + '/' + v['file']
        volumes[str(v['id'])] = v
    for f in data['formulations']:
        pages = f.get('pages') if isinstance(f, dict) else None
        if not _set(f, 'number', 'name', 'volume', 'pages', 'ingredients') or str(f['volume']) not in volumes \
                or not isinstance(pages, list) or len(pages) != 2 \
                or not all(isinstance(p, int) and not isinstance(p, bool) for p in pages) \
                or not isinstance(f['ingredients'], list) \
                or not all(_set(i, 'name', 'page') for i in f['ingredients']):
            raise LibraryError('%s: every formulation needs number, name, a volume listed in volumes, pages [first, last] '
                               'and ingredients (each with name and page)' % path)
    names = data.get('names') if isinstance(data.get('names'), list) else []
    return {'volumes': volumes, 'formulations': data['formulations'], 'names': names}


def sanskrit_key(name):
    """The plain spelling a Sanskrit or common name is looked up by (afi_index.key): no diacritics, lower case,
    Aśvagandhā, Ashwagandha and Aswagandha alike."""
    from .afi_index import key
    return key(name)


def formulations_containing(name, formulary, library=None):
    """The formulations containing a Drug, those named after it first, each in the book's order (the order to choose
    from under E14.9's limit of 8; named after is no classification, decision record 0002, E15.6). `name` is a scientific name or a Sanskrit or common name. With the API `library`, the Drug's monographs add
    their synonyms and their heading ("Asvagandha (Rt.)": the Sanskrit name the AFI prints), so "Phyllanthus emblica"
    finds the Āmalakī formulations the AFI names by a botanical name of another spelling.
    Each hit: {number, name, reference, volume, volume_label, pages, page (where the ingredient is printed), ingredient,
    part, amount, position, named_after, matched_on}."""
    latin = {name_key(name)}
    sanskrit = {sanskrit_key(name)}
    if library is not None:
        for m in library['monographs']:
            if monograph_is_for(m, name):
                latin.add(name_key(m['scientific_name']))
                latin.update(name_key(s) for s in _list(m.get('synonyms')))
                sanskrit.add(sanskrit_key(re.sub(r'\([^)]*\)', ' ', m.get('name') or '')))
    sanskrit.discard('')
    hits = []
    for f in formulary['formulations']:
        for position, ing in enumerate(f['ingredients'], 1):
            via = None
            if ing.get('scientific_name') and name_key(ing['scientific_name']) in latin:
                via = ing['scientific_name']
            elif sanskrit_key(ing['name']) in sanskrit or any(sanskrit_key(a) in sanskrit for a in _list(ing.get('also'))):
                via = ing['name']
            if via is None:
                continue
            volume = formulary['volumes'][str(f['volume'])]
            hits.append({
                'number': f['number'], 'name': f['name'], 'reference': f.get('reference', ''),
                'volume': volume['id'], 'volume_label': volume['label'], 'pages': f['pages'], 'page': ing['page'],
                'ingredient': ing['name'], 'part': ing.get('part', ''), 'amount': ing.get('amount', ''),
                'position': position, 'named_after': bool(ing.get('main')), 'matched_on': via,
            })
            break   # a formulation counts once, at its first matching ingredient
    return [h for h in hits if h['named_after']] + [h for h in hits if not h['named_after']]


def _list(v):
    return [] if v is None else (v if isinstance(v, list) else [v])


def load_flora(path=None):
    """Load and check the flora index (ticket 14); each volume gets 'path', the absolute path of its PDF."""
    path = path or flora_path()
    try:
        with open(path, encoding='utf-8') as f:
            data = json.load(f)
    except (OSError, ValueError):
        data = None
    if not _set(data, 'volumes') or not isinstance(data['volumes'], list):
        raise LibraryError('cannot read the flora index %s ({"volumes": [...]})' % path)
    folder = os.path.realpath(os.path.dirname(path)).replace('\\', '/')
    volumes = {}
    for v in data['volumes']:
        if not _set(v, 'id', 'file', 'label', 'printed_offset', 'sections') or not isinstance(v['printed_offset'], int) \
                or not isinstance(v['sections'], list) or not str(v['file']).lower().endswith('.pdf'):
            raise LibraryError('%s: every volume needs id, label, file (a PDF), printed_offset and sections' % path)
        if v['file'] != _basename(str(v['file']).replace('\\', '/')):
            raise LibraryError("%s: volume %s: file must be a file name in the index's folder, not a path" % (path, v['id']))
        v = dict(v)
        v['path'] = folder + '/' + v['file']
        volumes[str(v['id'])] = v
    return {'volumes': volumes}


def flora_page_texts(volume):
    """The text of each page of a flora volume (index 0 = PDF page 1): from the cache beside its PDF, built from the
    PDF's text layer the first time."""
    cache = volume['path'][:-4] + '.pages.json'
    if os.path.isfile(cache):
        try:
            with open(cache, encoding='utf-8') as f:
                pages = json.load(f)
        except (OSError, ValueError):
            pages = None
        if not isinstance(pages, list) or not all(isinstance(t, str) for t in pages):
            raise LibraryError('flora volume %s: cannot read %s (delete it to rebuild it from the PDF)' % (volume['id'], cache))
        return pages
    if not os.path.isfile(volume['path']):
        raise LibraryError('flora volume %s: %s is not there' % (volume['id'], volume['path']))
    from pypdf import PdfReader
    try:
        pages = [(p.extract_text() or '') for p in PdfReader(volume['path']).pages]
    except Exception as e:   # pypdf raises its own errors on a damaged file
        raise LibraryError('flora volume %s: cannot read the text of %s: %s' % (volume['id'], volume['path'], e))
    try:   # written whole, then renamed: Drugs researched in parallel never read half a cache
        tmp = '%s.%d.tmp' % (cache, os.getpid())
        with open(tmp, 'w', encoding='utf-8') as f:
            json.dump(pages, f, ensure_ascii=False)
        os.replace(tmp, cache)
    except OSError:
        pass   # no cache: the next lookup reads the PDF again
    return pages


def flora_missing(flora):
    """The ids of the flora volumes listed in the index whose PDF (and page-text cache) is not on this computer: the
    lookup skips them (a checkout without the git-ignored PDFs, a Flora of China volume not downloaded yet)."""
    return [vid for vid, v in flora['volumes'].items()
            if not os.path.isfile(v['path']) and not os.path.isfile(v['path'][:-4] + '.pages.json')]


def _flat(text):
    """Page text as one lower-case line: a word broken at a line end ("ser-\\nrulate") joined, runs of space one."""
    text = re.sub(r'-[ \t]*\r?\n\s*', '', text)
    return re.sub(r'\s+', ' ', text).strip().lower()


def _name_patterns(name):
    """How a name is found on a page: written out ("prunus persica"), or, for a binomial, with the genus abbreviated
    ("p. persica", Hooker's way) on a page that also names the genus (in its running head or the genus heading)."""
    flat = _flat(name)
    whole = re.compile(r'(?<![a-z])' + re.escape(flat) + r'(?![a-z])')
    words = flat.split(' ')
    if len(words) != 2 or len(words[0]) < 2:
        return whole, None, None
    genus = re.compile(r'(?<![a-z])' + re.escape(words[0]) + r'(?![a-z])')
    short = re.compile(r'(?<![a-z])' + re.escape(words[0][0]) + r'\. ?' + re.escape(words[1]) + r'(?![a-z])')
    return whole, genus, short


def flora_pages(names, flora):
    """The pages of the flora volumes that print one of the names (a scientific name or a synonym, whole words, case
    and spacing ignored; a binomial also with its genus abbreviated, under that genus), in the index's volume order and
    page order. Volumes whose PDF is not here are skipped (flora_missing). Each hit: {volume, page (PDF page), printed_page,
    matched_on (the first name found on the page), source (the citation to copy: the label carries the printed page,
    `page` the PDF page)}."""
    patterns = [(n,) + _name_patterns(n) for n in names if _flat(n)]
    missing = flora_missing(flora)
    hits = []
    for v in flora['volumes'].values():
        if v['id'] in missing:
            continue
        for page, text in enumerate(flora_page_texts(v), 1):
            flat = _flat(text)
            name = next((n for n, whole, genus, short in patterns if whole.search(flat)
                         or (short is not None and short.search(flat) and genus.search(flat))), None)
            if name is None:
                continue
            printed = page + v['printed_offset']
            hits.append({'volume': v['id'], 'page': page, 'printed_page': printed, 'matched_on': name,
                         'source': {'url': '', 'label': '%s, p. %d' % (v['label'], printed), 'page': page,
                                    'library': v['id']}})
    return hits
