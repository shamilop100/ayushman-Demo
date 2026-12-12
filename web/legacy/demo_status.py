"""``/demo-status``: what this demo is connected to (the port of ``admin/demo_status.php``). Never shows the password.
Tunnel visitors get 404 (``site_address``)."""
from django.conf import settings
from django.db import connection
from django.http import HttpResponse
from django.utils.html import escape

STYLE = ('body{font:14px/1.5 Arial,sans-serif;margin:40px auto;max-width:760px;padding:0 16px;color:#222}\n'
         ' h1{font-size:20px;color:#2e7d32} table{border-collapse:collapse;width:100%}\n'
         ' td{border-bottom:1px solid #ddd;padding:6px 8px;vertical-align:top} '
         'td:first-child{width:240px;font-weight:bold;color:#555}\n'
         ' .ok{color:#2e7d32;font-weight:bold} .bad{color:#b71c1c;font-weight:bold}')
OK = '<span class="ok">%s</span>'
BAD = '<span class="bad">%s</span>'


def demo_status(request):
    env = settings.ENV
    env_file = settings.DEMO_DIR / '.env'
    rows = [
        ('Configured DB name', escape(env.get('DB_NAME', ''))),
        ('Configured DB host', escape(env.get('DB_HOST', ''))),
        ('Configured DB user', escape(env.get('DB_USER', ''))),
        ('.env source', escape(str(env_file) if env_file.is_file() else '(not found)')),
        ('App URL', escape(env.get('APP_URL') or '(unset)')),
        ('Anthropic API key', 'set (hidden)' if env.get('ANTHROPIC_API_KEY') else 'not set'),
    ]
    try:
        with connection.cursor() as cursor:
            cursor.execute('SELECT DATABASE(), VERSION()')
            server_db, version = cursor.fetchone()
            cursor.execute('SHOW DATABASES')
            visible = [r[0] for r in cursor.fetchall()]
    except Exception as error:  # noqa: BLE001 - the page reports any connection failure
        rows.append(('Connection', BAD % 'failed' + ' ' + escape(str(error))))
    else:
        rows += [
            ('Connection', OK % 'connected'),
            ('Server says DATABASE()', escape(server_db) + ' ' + (OK % 'OK' if server_db == settings.DEMO_DB
                                                                  else BAD % 'UNEXPECTED')),
            ('MySQL version', escape(version)),
            ('Databases visible to demo user', escape(', '.join(visible))),
            ('Production DB `ayushman` visible?', BAD % 'YES - isolation broken' if 'ayushman' in visible
             else OK % 'no'),
        ]
    table = '\n'.join(' <tr><td>%s</td><td>%s</td></tr>' % (escape(k), v) for k, v in rows)
    html = ('<!doctype html>\n<html lang="en">\n<head>\n<meta charset="utf-8">\n<title>Demo status</title>\n'
            '<style>\n %s\n</style>\n</head>\n<body>\n<h1>Ayushman DEMO - isolation status</h1>\n<table>\n%s\n'
            '</table>\n<p>The password is never shown on this page.</p>\n</body>\n</html>\n' % (STYLE, table))
    return HttpResponse(html, content_type='text/html; charset=UTF-8')
