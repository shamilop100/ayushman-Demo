"""Django's copy of ``admin/demo_guard.php``: every response says ``noindex``, and every full HTML page Django
renders gets the robots meta tag and the red "DEMO - not production" banner. Responses passed through from PHP
already have them (PHP's own guard ran)."""
import re

META = '<meta name="robots" content="noindex,nofollow">'
BANNER = ('<div id="demo-banner" style="position:fixed;top:0;left:0;right:0;z-index:2147483647;'
          'background:#b71c1c;color:#fff;font:bold 12px/20px Arial,sans-serif;text-align:center;'
          'letter-spacing:.5px;pointer-events:none;opacity:.92">DEMO - not production</div>')
HEAD = re.compile(r'<head\b[^>]*>', re.I)
BODY = re.compile(r'<body\b[^>]*>', re.I)


def inject(html):
    if not HEAD.search(html) and not BODY.search(html):
        return html  # an AJAX fragment
    if 'name="robots"' not in html.lower():
        if HEAD.search(html):
            html = HEAD.sub(lambda m: m.group(0) + META, html, count=1)
        else:
            html = META + html
    if 'id="demo-banner"' not in html:
        if BODY.search(html):
            html = BODY.sub(lambda m: m.group(0) + BANNER, html, count=1)
        else:
            html += BANNER
    return html


class DemoGuardMiddleware:
    def __init__(self, get_response):
        self.get_response = get_response

    def __call__(self, request):
        response = self.get_response(request)
        response['X-Robots-Tag'] = 'noindex, nofollow'
        if getattr(response, 'from_php', False) or getattr(response, 'streaming', False):
            return response
        if 'text/html' not in response.get('Content-Type', ''):
            return response
        charset = response.charset or 'utf-8'
        response.content = inject(response.content.decode(charset, 'replace')).encode(charset)
        return response
