"""Django settings for the AYUSHMAN demo site (the Python port of ``admin/``).

Reads ``demo/.env`` like the PHP site (``admin/env.php``) and the pipeline (``tools/ai/drugai/db.py``), and refuses to
run unless ``DB_NAME`` is exactly ``ayushman_demo``.

Django never creates or changes tables: there are no migrations of our own, and the apps' contrib tables are not used
(sessions are files, not a table).
"""
import os
import tempfile
from pathlib import Path

from django.core.exceptions import ImproperlyConfigured

WEB_DIR = Path(__file__).resolve().parent.parent
DEMO_DIR = WEB_DIR.parent
DEMO_DB = 'ayushman_demo'
# The online copy (Render, see docs/deploy-render.md): settings come from environment variables instead of .env,
# and every visitor is an outside visitor (no Admin panel, no status page).
SERVER = os.environ.get('AYUSHMAN_SERVER') == '1'


def _env():
    if SERVER:
        values = dict(os.environ)
        if values.get('DB_NAME') != DEMO_DB:
            raise ImproperlyConfigured('DEMO: refusing to run - DB_NAME must be exactly ayushman_demo.')
        return values
    path = DEMO_DIR / '.env'
    if not path.is_file():
        raise ImproperlyConfigured('DEMO: .env not found. Run setup.ps1 first.')
    values = {}
    for i, line in enumerate(path.read_text(encoding='utf-8').splitlines()):
        if i == 0:
            line = line.lstrip('﻿')
        line = line.strip()
        if not line or line.startswith('#') or '=' not in line:
            continue
        key, value = line.split('=', 1)
        values[key.strip()] = value.strip(' \t"\'')
    if values.get('DB_NAME') != DEMO_DB:
        raise ImproperlyConfigured('DEMO: refusing to run - DB_NAME must be exactly ayushman_demo.')
    return values


ENV = _env()

SECRET_KEY = ENV.get('DJANGO_SECRET_KEY') or 'demo-only-not-a-secret-' + ENV.get('DB_NAME', '')
DEBUG = os.environ.get('AYUSHMAN_DEBUG') == '1' and not SERVER
if SERVER and not ENV.get('DJANGO_SECRET_KEY'):
    raise ImproperlyConfigured('DEMO: set DJANGO_SECRET_KEY on the server.')
# The shared address of the Cloudflare tunnel (hosting Q11), e.g. review.example.com; empty when not sharing.
# share.ps1 -Quick passes the random trycloudflare.com address in AYUSHMAN_REVIEW_HOST instead.
REVIEW_HOST = (os.environ.get('AYUSHMAN_REVIEW_HOST') or ENV.get('REVIEW_HOST', '')
               or (os.environ.get('RENDER_EXTERNAL_HOSTNAME', '') if SERVER else '')).strip().lower()
ALLOWED_HOSTS = ['localhost', '127.0.0.1', '[::1]'] + [h for h in ENV.get('ALLOWED_HOSTS', '').split(',') if h] + ([REVIEW_HOST] if REVIEW_HOST else [])
CSRF_TRUSTED_ORIGINS = ['https://' + REVIEW_HOST] if REVIEW_HOST else []

# What PHP's constant-values.php calls $ROOT_URI (it ends with "/" and pages add "/assets/...", as in PHP).
ROOT_URI = ENV.get('APP_URL') or ('https://%s/' % REVIEW_HOST if SERVER else 'http://localhost:8081/')
if SERVER:   # Render ends HTTPS in front of the site
    SECURE_PROXY_SSL_HEADER = ('HTTP_X_FORWARDED_PROTO', 'https')
    SESSION_COOKIE_SECURE = True
    CSRF_COOKIE_SECURE = True
# The site's files, at the same addresses as in PHP (legacy/static_files.py): uploaded photos
# (web/media/Admin/Drugs/images/..., not in git) are looked up first, then styles, scripts, fonts and icons (web/static).
SITE_MEDIA_DIR = WEB_DIR / 'media'
SITE_STATIC_DIR = WEB_DIR / 'static'
SITE_FILE_DIRS = [SITE_MEDIA_DIR, SITE_STATIC_DIR]

# The login (web/accounts): Django's file sessions (no database table), retried when Windows locks a file
# (legacy/session_store.py). The files are outside OneDrive, which locks files while it syncs them. A session is
# written only when it changes, not on every request for a style or script; a login lasts 8 hours from then.
SESSION_ENGINE = 'legacy.session_store'
SESSION_FILE_PATH = os.environ.get('AYUSHMAN_SESSION_DIR') or os.path.join(
    os.environ.get('LOCALAPPDATA') or tempfile.gettempdir(), 'ayushman-demo', 'sessions')
os.makedirs(SESSION_FILE_PATH, exist_ok=True)
SESSION_COOKIE_AGE = 8 * 60 * 60
SESSION_SAVE_EVERY_REQUEST = False
SESSION_COOKIE_HTTPONLY = True

INSTALLED_APPS = [
    'legacy',
    'accounts',
    'drugs',
    'phpsite',
    'review',
]

MIDDLEWARE = [
    'django.middleware.security.SecurityMiddleware',
    'django.contrib.sessions.middleware.SessionMiddleware',
    'django.middleware.common.CommonMiddleware',
    'legacy.site_address.SiteAddressMiddleware',   # tunnel visitors: own address, no Admin (hosting Q7)
    'django.middleware.csrf.CsrfViewMiddleware',   # deletes need a token (Q18); PHP-style forms are exempt
    'legacy.demo_guard.DemoGuardMiddleware',
]
APPEND_SLASH = False

ROOT_URLCONF = 'ayushman.urls'
WSGI_APPLICATION = 'ayushman.wsgi.application'

TEMPLATES = [{
    'BACKEND': 'django.template.backends.jinja2.Jinja2',
    'DIRS': [],
    'APP_DIRS': True,
    'OPTIONS': {'environment': 'legacy.jinja.environment',
                'context_processors': ['legacy.site_address.root_uris']},
}]

# The comparison tests (tests/web) run a server against one of two test copies; only these names are accepted.
PARITY_DBS = ('ayushman_demo_parity_php', 'ayushman_demo_parity_py')
PARITY_DB = os.environ.get('AYUSHMAN_PARITY_DB') if os.environ.get('AYUSHMAN_PARITY_DB') in PARITY_DBS else None

DATABASES = {
    'default': {
        'ENGINE': 'django.db.backends.mysql',
        'NAME': PARITY_DB or ENV['DB_NAME'],
        'USER': ENV.get('DB_USER', ''),
        'PASSWORD': ENV.get('DB_PASS', ''),
        'HOST': ENV.get('DB_HOST', '127.0.0.1') or '127.0.0.1',
        'PORT': ENV.get('DB_PORT', ''),
        'OPTIONS': {'charset': 'utf8mb4'},
    }
}

if SERVER and ENV.get('DB_SSL', '1') == '1':   # the online database accepts only verified, encrypted connections
    DATABASES['default']['OPTIONS'].update(
        ssl_mode='VERIFY_IDENTITY', ssl={'ca': '/etc/ssl/certs/ca-certificates.crt'})

USE_TZ = False
TIME_ZONE = 'Asia/Kolkata'
USE_I18N = False
DEFAULT_CHARSET = 'utf-8'
DATA_UPLOAD_MAX_MEMORY_SIZE = 64 * 1024 * 1024

LOGGING = {
    'version': 1,
    'disable_existing_loggers': False,
    'handlers': {'console': {'class': 'logging.StreamHandler'}},
    'root': {'handlers': ['console'], 'level': 'WARNING'},
}
