"""Step 4 of removing PHP: the site's files and the Drug photos are served from web/static and web/media, at the
addresses they had in PHP, without reading admin/.

Runs inside Django (no servers). PHP_DOCROOT points at an empty folder, so nothing can come from admin/.
"""
import io

import django
import pytest

django.setup()

from django.conf import settings  # noqa: E402
from django.core.files.uploadedfile import SimpleUploadedFile  # noqa: E402
from django.test import Client, override_settings  # noqa: E402

from drugs.save import common  # noqa: E402
from legacy.notes import notes_popup_img_src  # noqa: E402
from login import USER_AGENT, log_in  # noqa: E402


@pytest.fixture
def client(tmp_path):
    with override_settings(ALLOWED_HOSTS=['localhost'], PHP_DOCROOT=tmp_path / 'no-admin'):
        c = Client(HTTP_USER_AGENT=USER_AGENT)
        yield c


def a_photo():
    folder = settings.SITE_MEDIA_DIR / 'Admin' / 'Drugs' / 'images'
    return next(p for p in folder.rglob('*') if p.is_file() and p.name != '.gitkeep')


@pytest.mark.parametrize('path, content_type', [
    ('/assets/css/bootstrap.min.css', 'text/css'),
    ('/js/jquery-latest.js', 'application/javascript'),
    ('/assets/img/back.jpg', 'image/jpeg'),
    ('/assets/css/material/CWB0XYA8bzo0kSThX0UTuA.woff2', 'font/woff2'),
    ('/Admin/Drugs/images/No_Image.png', 'image/png'),
    ('/robots.txt', 'text/plain; charset=UTF-8'),
    ('/ASSETS/CSS/BOOTSTRAP.MIN.CSS', 'text/css'),   # any letter case, as on Windows
])
def test_site_files_are_served_from_web_static(client, path, content_type):
    response = client.get(path, HTTP_HOST='localhost')
    assert response.status_code == 200 and response['Content-Type'] == content_type, path
    relative = path.lstrip('/')
    assert b''.join(response.streaming_content) == (settings.SITE_STATIC_DIR / relative).read_bytes()


def test_drug_photos_are_served_from_web_media(client):
    photo = a_photo()
    path = '/' + photo.relative_to(settings.SITE_MEDIA_DIR).as_posix()
    response = client.get(path, HTTP_HOST='localhost')
    assert response.status_code == 200 and b''.join(response.streaming_content) == photo.read_bytes()


@pytest.mark.parametrize('path, status', [
    ('/assets/css/missing.css', 404), ('/assets/../env.php.css', 404), ('/.gitignore.css', 404),
    ('/assets//css/demo.css', 301),
])
def test_missing_and_unsafe_paths(client, path, status):
    assert client.get(path, HTTP_HOST='localhost').status_code == status, path


def test_the_notes_popup_finds_photos_in_web_media(client):
    photo = a_photo()
    rel = photo.relative_to(settings.SITE_MEDIA_DIR / 'Admin' / 'Drugs').as_posix()
    assert notes_popup_img_src('Drugs', '../' + rel).endswith('/Admin/Drugs/' + rel)
    assert notes_popup_img_src('Drugs', '../images/General/not-there.png').endswith('/Drugs/images/No_Image.png')


def test_a_saved_photo_goes_to_web_media_and_can_be_deleted(tmp_path, monkeypatch):
    images = tmp_path / 'media' / 'Admin' / 'Drugs' / 'images'
    (images / 'General').mkdir(parents=True)
    monkeypatch.setattr(common, 'IMAGES', images)
    monkeypatch.setattr(common, 'BACK_END', images.parent / 'back_end')
    upload = SimpleUploadedFile('leaf.png', b'\x89PNG\r\n\x1a\n' + b'0' * 20, content_type='image/png')
    stored = common.new_photo(upload, 'General')
    assert stored.startswith('../images/General/') and stored.endswith('.png')
    saved = images / 'General' / stored.rsplit('/', 1)[1]
    assert saved.is_file()
    common.delete_image(stored)
    assert not saved.exists()
    common.delete_image('../images/No_Image.png')   # never deletes outside a section folder (no error either)


def test_the_folders_photos_need_exist():
    images = settings.SITE_MEDIA_DIR / 'Admin' / 'Drugs' / 'images'
    for section in ('General', 'Natural_contents', 'Pharmacovigilance', 'Parts_used'):
        assert (images / section).is_dir(), section
