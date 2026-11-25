"""The pharmacopoeia library (ticket 12): local copies of the Ayurvedic Pharmacopoeia of India,
which pcimh.gov.in does not serve to automated readers. ai_research/library/api/index.json:
  {"volumes": [{id, label, file, downloaded_from}], "monographs": [{scientific_name, name, volume, pages: [first, last]}]}
A volume is cited as the book, without a url: {"url": "", "label": "<volume label>, p. N", "page": N,
"library": "<volume id>"}. file is the PDF's name in the index's folder; downloaded_from records where
the copy came from (audit only, never cited). A library is the loaded index (load()).
"""
import json
import os
import re

from .paths import DEMO_DIR


class LibraryError(RuntimeError):
    pass


def default_path():
    return os.path.join(DEMO_DIR, 'ai_research', 'library', 'api', 'index.json')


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
    monographs = data['monographs'] if isinstance(data['monographs'], list) else list(data['monographs'].values())
    for m in monographs:
        pages = m.get('pages') if isinstance(m, dict) else None
        if not _set(m, 'scientific_name', 'volume', 'pages') or str(m['volume']) not in volumes \
                or not isinstance(pages, list) or len(pages) != 2 \
                or not all(isinstance(p, int) and not isinstance(p, bool) for p in pages):
            raise LibraryError('%s: every monograph needs scientific_name, a volume listed in volumes, and pages [first, last]' % path)
    return {'volumes': volumes, 'monographs': monographs}


def name_key(scientific_name):
    return re.sub(r'\s+', ' ', scientific_name, flags=re.ASCII).strip(' \t\n\r\0\x0b').translate(
        {c: c + 32 for c in range(65, 91)})


def monograph_is_for(monograph, scientific_name):
    """Is this monograph about the Drug? Its scientific name or one of the synonyms the book gives."""
    syn = monograph.get('synonyms')
    syn = [] if syn is None else (syn if isinstance(syn, list) else [syn])
    names = [monograph['scientific_name']] + syn
    return name_key(scientific_name) in [name_key(n) for n in names]


def for_drug(library, scientific_name):
    """The library cut down to the volumes that hold this Drug's monograph: the ones its dose may stand on (ticket 15)."""
    volumes = {}
    for m in library['monographs']:
        if monograph_is_for(m, scientific_name):
            volumes[str(m['volume'])] = library['volumes'][str(m['volume'])]
    return {'volumes': volumes, 'monographs': library['monographs']}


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
