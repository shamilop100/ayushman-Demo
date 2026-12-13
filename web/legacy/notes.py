"""The NOTES pop-up (port of ``admin/modal_notes_view.php``).

Every page that shows notes includes the empty modal; clicking a note icon POSTs ``note_id_user`` (User pages) or
``note_id`` (Admin pages) and ``tableName`` to ``/modal_notes_view.php`` and shows the returned HTML.

PHP put ``tableName`` straight into the SQL. Here it must be one of the five notes tables (decision Q18: page output
stays identical for every real request; an unknown table returns the empty modal instead of a PHP fatal error).
"""
import re
from urllib.parse import quote

from django.db import DatabaseError
from django.shortcuts import render
from django.views.decorators.csrf import csrf_exempt

from . import db
from .php import php_intval
from .static_files import find

# The tables the pages ask for, and the Admin/<folder> their uploaded photos are in ("dictionary" falls into PHP's
# else branch, Diseases).
NOTES_TABLES = {'notes': 'Drugs', 'suppliments___note': 'Supplements', 'for___notes': 'Formula',
                'modal___notes': 'Modalities', 'disease___notes': 'Diseases', 'dictionary': 'Diseases'}
LEADING_DOTS = re.compile(r'^(\.\.?/)+')
# Ticket 13: what a source's url or label holds when there is no source.
NO_SOURCE = {'', '-', '#', 'n/a', 'na', 'nil', 'none', 'null'}
WEB_URL = re.compile(r'^https?://\S+$', re.IGNORECASE)


def note_sources(link, link_word, extras, text=''):
    """Ticket 13: the sources the NOTES pop-up names under a note, in order, as [{'url', 'label'}]: the note's link /
    link_word first, then ``extras`` (its ai_note_source rows). A source counts when its url is a web address (shown
    as a link) or its label is not blank or a placeholder (shown as text, e.g. a book and page); a url that is not a
    web address is dropped and its label kept. The same url, or the same label without a url, is named once. A url the
    note's ``text`` already links to (the Admin's prepare_notes_with_link puts the link in the text) is not repeated."""
    text = '' if text is None else str(text)
    found, seen = [], set()
    for source in [{'url': link, 'label': link_word}] + list(extras):
        url = ('' if source['url'] is None else str(source['url'])).strip()
        label = ('' if source['label'] is None else str(source['label'])).strip()
        url = url if WEB_URL.match(url) else ''
        label = '' if label.lower() in NO_SOURCE else label
        if url == '' and label == '':
            continue
        key = url.lower() if url != '' else label.lower()
        if key in seen or (url != '' and _links_to(text, url)):
            continue
        seen.add(key)
        found.append({'url': url, 'label': label if label != '' else url})
    return found


def _links_to(text, url):
    """True when the note text has a link to url (as typed, or HTML-escaped)."""
    escaped = url.replace('&', '&amp;').replace('"', '&quot;')
    return any(('href=%s%s%s' % (q, u, q)) in text for u in {url, escaped} for q in ('"', "'"))


def _further_sources(note_ids):
    """{note id: [{'url', 'label'}]} from ai_note_source; nothing when the database has no such table."""
    if not note_ids:
        return {}
    try:
        stored = db.rows('SELECT note_id, url, label FROM ai_note_source WHERE note_id IN (%s) ORDER BY note_id, position, id'
                         % ', '.join('?' * len(note_ids)), note_ids)
    except DatabaseError:
        return {}
    found = {}
    for row in stored:
        found.setdefault(row['note_id'], []).append({'url': row['url'], 'label': row['label']})
    return found


def notes_popup_img_src(fold, photo):
    """``notes_popup_img_src()``: the image URL, or the "No Image" placeholder when the file is missing."""
    from .site_address import current_root_uri
    base = current_root_uri().rstrip('/') + '/Admin/'
    placeholder = base + 'Drugs/images/No_Image.png'
    rel = LEADING_DOTS.sub('', ('' if photo is None else str(photo)).strip()).lstrip('/')
    if rel == '' or '..' in rel or '\0' in rel or find('/Admin/%s/%s' % (fold, rel)) is None:
        return placeholder
    return base + fold + '/' + '/'.join(quote(part, safe='') for part in rel.split('/'))


def _fold(table_name):
    return NOTES_TABLES.get(table_name, 'Diseases')


def notes_popup(params, id_key):
    """The rows for ``note_id`` / ``note_id_user``, or None when the request did not ask for one."""
    if id_key not in params:
        return None
    table_name = params.get('tableName', '')
    fold = _fold(table_name)
    found = []
    if table_name in NOTES_TABLES:
        try:
            found = db.rows('SELECT * FROM %s where id=?' % table_name, [php_intval(params.get(id_key))])
        except DatabaseError:
            found = []  # the demo database has only the Drug tables; PHP stopped with a fatal error here
    further = _further_sources([row['id'] for row in found]) if table_name == 'notes' else {}
    for row in found:
        row['img_src'] = notes_popup_img_src(fold, row.get('photo'))
        row['sources'] = note_sources(row.get('link'), row.get('link_word'), further.get(row['id'], []), row.get('notes'))
    return {'rows': found, 'placeholder': notes_popup_img_src(fold, '')}


def notes_context(request):
    """Template variables for including ``legacy/modal_notes_view.html`` (``$_REQUEST`` = GET and POST)."""
    params = request.GET.copy()
    params.update(request.POST)
    return {'notes_admin': notes_popup(params, 'note_id'), 'notes_user': notes_popup(params, 'note_id_user')}


@csrf_exempt
def modal_notes_view(request):
    return render(request, 'legacy/modal_notes_view.html', notes_context(request))
