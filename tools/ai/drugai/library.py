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
Drug". Its volume is cited like any other (`library` = its id), so load() lists it among the volumes too.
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
    """The formulations containing a Drug, main-ingredient ones first (decision record 0002, E14.9), each in the book's
    order. `name` is a scientific name or a Sanskrit or common name. With the API `library`, the Drug's monographs add
    their synonyms and their heading ("Asvagandha (Rt.)": the Sanskrit name the AFI prints), so "Phyllanthus emblica"
    finds the Āmalakī formulations the AFI names by a botanical name of another spelling.
    Each hit: {number, name, reference, volume, volume_label, pages, page (where the ingredient is printed), ingredient,
    part, amount, position, main, matched_on}."""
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
                'position': position, 'main': bool(ing.get('main')), 'matched_on': via,
            })
            break   # a formulation counts once, at its first matching ingredient
    return [h for h in hits if h['main']] + [h for h in hits if not h['main']]


def _list(v):
    return [] if v is None else (v if isinstance(v, list) else [v])
