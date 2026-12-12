"""What every Drug save handler (``admin/Admin/Drugs/back_end/*.php``) does, written once.

The PHP handlers repeat the same blocks in every file: read the form, run a prepared statement, write an audit row
with ``logs()`` (``admin/Admin/function_logs.php``), save an uploaded photo, insert or update the section's note, and
redirect back to the Drug's edit page. These functions are those blocks. They save exactly what PHP saves
(decision Q10: the comparison tests require the same rows), with two intended changes:

- ``delete_image`` deletes only a photo inside a section folder of ``admin/Admin/Drugs/images``; PHP deleted any file
  path the form sent (``unlink($_POST['old_note_image'])``).
- ``new_photo`` writes only files with an image extension; PHP saved any upload (a ``.php`` file too) into the
  images folder. The database row still gets the same path as in PHP.
"""
import os
import random
import re
import time
from functools import wraps
from pathlib import Path

from django.conf import settings
from django.db import DatabaseError, connection
from django.http import HttpResponse
from django.views.decorators.csrf import csrf_exempt

from legacy import post_deletes
from legacy.php import php_eq, php_float, php_intval, php_ne, php_str
from legacy.phpfuncs import prepare_notes_with_link
from legacy.runtime import write_php_session
from legacy.session import ADMIN_ROLE_ID, php_session, session_check

# Photos are in web/media at their PHP addresses; rows store them relative to PHP's working directory
# (Admin/Drugs/back_end/), e.g. ../images/General/1795...png.
IMAGES = Path(settings.SITE_MEDIA_DIR) / 'Admin' / 'Drugs' / 'images'
BACK_END = IMAGES.parent / 'back_end'   # only for resolving those paths; not a real folder
NO_IMAGE = '../images/No_Image.png'
IMAGE_EXTENSIONS = {'jpg', 'jpeg', 'png', 'gif', 'webp', 'bmp'}


class Save:
    """One request to a save handler: its form, its PHP session, and what PHP would have printed.

    Form values are ``None`` when the form did not send them (PHP: ``null`` and a notice). Pages that end without a
    redirect show what PHP echoed; ``echo`` collects it.
    """

    def __init__(self, request, session):
        self.request = request
        self.session = session
        self.output = []

    def post(self, name):
        return self.request.POST.get(name)

    def get(self, name):
        return self.request.GET.get(name)

    def posted(self, name):
        """``isset($_POST[name])``."""
        return self.request.POST.get(name) is not None

    def has_get(self, name):
        """``isset($_GET[name])``."""
        return self.request.GET.get(name) is not None

    def post_list(self, name):
        """``$_POST[name]`` of a ``name[]`` field: the list of values (empty when none were sent)."""
        return self.request.POST.getlist(name + '[]')

    def upload(self, field):
        """The uploaded file of ``field``, or None (PHP: ``empty($_FILES[field]['name'])``)."""
        file = self.request.FILES.get(field)
        return file if file is not None and file.name else None

    @property
    def drug_id(self):
        """``$_SESSION['drug_id']``: the Drug whose edit page the admin opened last (set by add_drug.php)."""
        return self.session.get('drug_id')

    def set_session(self, name, value):
        self.session[name] = value
        write_php_session(self.request, self.session)

    def echo(self, *values):
        self.output.extend(php_str(value) for value in values)

    def redirect(self, location):
        """``header('Location: ...'); return;``: the same relative address PHP sends."""
        response = HttpResponse(status=302)
        response['Location'] = location
        return response

    def page(self):
        """The page PHP shows when a handler ends without redirecting: what it echoed."""
        return HttpResponse(''.join(self.output))


def save_handler(handler):
    """A save handler's view: admin login required (decision Q18), then the handler.

    The handler returns a response (a redirect) or None; None means PHP reached the end of the file and showed what
    it had echoed. Add and edit forms are posted without a CSRF token as in PHP; a delete must be a POST with one
    (``legacy.post_deletes``).
    """
    @csrf_exempt
    @wraps(handler)
    def view(request):
        denied = session_check(request, (ADMIN_ROLE_ID,), '/Admin/login.php')
        if denied is not None:
            return denied
        if post_deletes.is_delete(request):
            refused = post_deletes.check(request)   # decision Q18: a delete is a POST with a CSRF token
            if refused is not None:
                return refused
        save = Save(request, php_session(request))
        return handler(save) or save.page()
    return view


# ---- database: mysqli prepared statements ---------------------------------------------------------------------

def _bind(kind, value):
    """What ``bind_param`` sends for one value: NULL for null, otherwise the value converted to the given type."""
    if value is None:
        return None
    if kind == 'i':
        return php_intval(value)
    if kind == 'd':
        return php_float(value)
    return php_str(value)


def execute(sql, types, *values):
    """``prepare`` + ``bind_param`` + ``execute``; returns ``insert_id`` (0 when nothing was inserted).

    PHP 7 does not stop on a failing statement (a too-long value, a NULL in a NOT NULL column): the statement just
    changes nothing and ``insert_id`` is 0. So here."""
    params = [_bind(kind, value) for kind, value in zip(types, values)]
    try:
        with connection.cursor() as cursor:
            cursor.execute(sql.replace('%', '%%').replace('?', '%s'), params)
            return cursor.lastrowid or 0
    except DatabaseError:
        return 0


def select(sql, types, *values):
    """A prepared SELECT: the rows as dicts."""
    params = [_bind(kind, value) for kind, value in zip(types, values)]
    with connection.cursor() as cursor:
        cursor.execute(sql.replace('%', '%%').replace('?', '%s'), params)
        names = [column[0] for column in cursor.description]
        return [dict(zip(names, row)) for row in cursor.fetchall()]


def logs(save, module, section, action, table_effected, id_of_table):
    """``logs()`` from ``admin/Admin/function_logs.php``: one audit row naming the logged-in user."""
    logged_id = save.session.get('uer_id')
    # PHP pasted the id into the SQL; a placeholder gives the same row (none when the session has no id)
    found = select('SELECT user_id,login_id from login_user_credential where id=?', 's', logged_id)
    user = found[0] if found else {}
    execute('INSERT INTO logs (user_id,user_name,logged_id,module,section,action,table_effected,id_of_table) '
            'VALUES (?, ?,?, ?, ?, ? ,?, ?)', 'isissssi',
            user.get('user_id'), user.get('login_id'), logged_id, module, section, action, table_effected, id_of_table)


def find_or_add_part(save, name):
    """The ``drug___part`` id of a part name, adding the part when it is new. Returns (id, added)."""
    found = select('SELECT part,id FROM drug___part WHERE part = ? ', 's', name)
    if not found:
        return execute('INSERT INTO drug___part (part) VALUES (?)', 's', name), True
    return found[0]['id'], False


# ---- photos ---------------------------------------------------------------------------------------------------

def _extension(filename):
    """``strtolower(pathinfo($name, PATHINFO_EXTENSION))``: '' when the name has no dot."""
    base = re.split(r'[\\/]', filename)[-1]
    return base.rpartition('.')[2].lower() if '.' in base else ''


def new_photo(file, folder):
    """Save an upload as ``images/<folder>/<time><random>.<ext>`` and return the path PHP stores in the row."""
    extension = _extension(file.name)
    name = '%d%d.%s' % (int(time.time()), random.randint(1, 10000000), extension)
    target = IMAGES / folder / name
    if extension in IMAGE_EXTENSIONS and target.parent.is_dir():
        with open(target, 'wb') as out:
            for chunk in file.chunks():
                out.write(chunk)
    return '../images/%s/%s' % (folder, name)


def has_image_extension(file):
    """The add forms of some sections accept only these (PHP: "Sorry, only JPG, JPEG, PNG & GIF files are allowed.")."""
    return _extension(file.name) in ('jpg', 'png', 'jpeg', 'gif')


def is_real_image(file):
    """``natural_content_upload_is_image()`` (Natural Content only): an image extension and image content."""
    if _extension(file.name) not in ('jpg', 'jpeg', 'png', 'gif', 'webp'):
        return False
    head = file.read(16)
    file.seek(0)
    return (head.startswith(b'\xff\xd8\xff') or head.startswith(b'\x89PNG\r\n\x1a\n')
            or head[:6] in (b'GIF87a', b'GIF89a') or (head[:4] == b'RIFF' and head[8:12] == b'WEBP'))


def delete_image(path):
    """``unlink($path)`` for a photo path from a form or a row, limited to ``images/<section>/<file>``."""
    if not path:
        return
    target = Path(os.path.normcase(os.path.abspath(BACK_END / php_str(path))))
    images = Path(os.path.normcase(os.path.abspath(IMAGES)))
    if target.parent.parent == images and target.is_file():
        try:
            target.unlink()
        except OSError:
            pass


def add_photo(save, folder, field='note_photo', accept=None):
    """The photo block of an add handler: the saved upload's path, or ``No_Image.png`` when none (or when ``accept``
    rejects it)."""
    file = save.upload(field)
    if file is not None and (accept is None or accept(file)):
        return new_photo(file, folder)
    return NO_IMAGE


def edit_photo(save, folder, field='note_photo_edit', old='old_note_image', new='new_note_image', accept=None):
    """The photo block of an edit handler.

    A new upload replaces the old photo (deleted unless it was ``No_Image.png``); otherwise the form's hidden
    ``new`` value is kept, and when the admin removed the photo (``new`` differs from ``old``) the old file goes."""
    file = save.upload(field)
    old_photo, new_photo_value = save.post(old), save.post(new)
    if file is not None and (accept is None or accept(file)):
        photo = new_photo(file, folder)
        if old_photo != NO_IMAGE:
            delete_image(old_photo)
        return photo
    if php_ne(new_photo_value, old_photo):
        delete_image(old_photo)
    return new_photo_value


# ---- notes ----------------------------------------------------------------------------------------------------

NOTE_INSERT = ('INSERT INTO notes (heading, notes,link, link_word, photo_tag , ref_id, ref_tableName, context, photo) '
               'VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)')
NOTE_UPDATE = 'UPDATE notes SET heading = ?,notes = ?,link = ?,link_word = ?,photo = ?,photo_tag = ? WHERE id = ?'
NOTES_DELETE = 'DELETE FROM notes WHERE ref_id = ? and ref_tableName=? and context=?'


def note_text(save):
    """The note as saved: the description with the link word made a link, when both link and word were given."""
    description, link, word = save.post('note_description'), save.post('note_link'), save.post('note_link_word')
    if php_ne(link, '') and php_ne(word, ''):
        return prepare_notes_with_link(description, word, link)
    return description


def insert_note(save, ref_id, ref_table, context, photo):
    """Insert the section's note from the form; returns its id."""
    return execute(NOTE_INSERT, 'sssssisss', save.post('note_heading'), note_text(save), save.post('note_link'),
                   save.post('note_link_word'), save.post('note_photo_tag'), ref_id, ref_table, context, photo)


def update_note(save, photo, note_id=None):
    """Update the note ``notes_id`` (or ``note_id``) from the form."""
    execute(NOTE_UPDATE, 'ssssssi', save.post('note_heading'), note_text(save), save.post('note_link'),
            save.post('note_link_word'), photo, save.post('note_photo_tag'),
            save.post('notes_id') if note_id is None else note_id)


def delete_notes(ref_id, ref_table, context):
    execute(NOTES_DELETE, 'iss', ref_id, ref_table, context)


def back_to_drug(save, anchor, drug_id=None):
    """Redirect to the Drug's edit page at a section (``../front_end/add_drug.php?id=<drug>#<anchor>``)."""
    return save.redirect('../front_end/add_drug.php?id=%s%s' % (php_str(save.drug_id if drug_id is None else drug_id),
                                                               anchor))


def php_heading(index, headings, default):
    """PHP's ``if($i==0){...} else if($i==1){...} ... else {default}`` with loose ``==`` ('' and 'x' equal 0)."""
    for number, heading in enumerate(headings):
        if php_eq(index, number):
            return heading
    return default
