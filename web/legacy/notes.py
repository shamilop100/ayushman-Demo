"""The NOTES pop-up (port of ``admin/modal_notes_view.php``).

Every page that shows notes includes the empty modal; clicking a note icon POSTs ``note_id_user`` (User pages) or
``note_id`` (Admin pages) and ``tableName`` to ``/modal_notes_view.php`` and shows the returned HTML.

PHP put ``tableName`` straight into the SQL. Here it must be one of the five notes tables (decision Q18: page output
stays identical for every real request; an unknown table returns the empty modal instead of a PHP fatal error).
"""
import re
from urllib.parse import quote

from django.conf import settings
from django.db import DatabaseError
from django.shortcuts import render
from django.views.decorators.csrf import csrf_exempt

from . import db
from .php import php_intval

# The tables the pages ask for, and the Admin/<folder> their uploaded photos are in ("dictionary" falls into PHP's
# else branch, Diseases).
NOTES_TABLES = {'notes': 'Drugs', 'suppliments___note': 'Supplements', 'for___notes': 'Formula',
                'modal___notes': 'Modalities', 'disease___notes': 'Diseases', 'dictionary': 'Diseases'}
LEADING_DOTS = re.compile(r'^(\.\.?/)+')


def notes_popup_img_src(fold, photo):
    """``notes_popup_img_src()``: the image URL, or the "No Image" placeholder when the file is missing."""
    from .site_address import current_root_uri
    base = current_root_uri().rstrip('/') + '/Admin/'
    placeholder = base + 'Drugs/images/No_Image.png'
    rel = LEADING_DOTS.sub('', ('' if photo is None else str(photo)).strip()).lstrip('/')
    if rel == '' or '..' in rel or '\0' in rel or not (settings.PHP_DOCROOT / 'Admin' / fold / rel).is_file():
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
    for row in found:
        row['img_src'] = notes_popup_img_src(fold, row.get('photo'))
    return {'rows': found, 'placeholder': notes_popup_img_src(fold, '')}


def notes_context(request):
    """Template variables for including ``legacy/modal_notes_view.html`` (``$_REQUEST`` = GET and POST)."""
    params = request.GET.copy()
    params.update(request.POST)
    return {'notes_admin': notes_popup(params, 'note_id'), 'notes_user': notes_popup(params, 'note_id_user')}


@csrf_exempt
def modal_notes_view(request):
    return render(request, 'legacy/modal_notes_view.html', notes_context(request))
