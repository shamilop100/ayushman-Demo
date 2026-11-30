"""Pass every address Django has not ported yet to the PHP site (decision Q15).

Django serves on the public port (8081); PHP runs behind it on ``PHP_UPSTREAM`` (127.0.0.1:8082). PHP's own router
(``admin/router.php``) still applies its checks to everything passed through.
"""
import http.client
from http.cookies import SimpleCookie

from django.conf import settings
from django.http import HttpResponse
from django.views.decorators.csrf import csrf_exempt

HOP_BY_HOP = {'connection', 'keep-alive', 'proxy-authenticate', 'proxy-authorization', 'te', 'trailers',
              'transfer-encoding', 'upgrade', 'content-length', 'set-cookie'}
# PHP's get_client_ip() trusts these first; only the proxy may set the client address.
FORWARDING = {'client-ip', 'x-forwarded-for', 'x-forwarded', 'forwarded-for', 'forwarded'}


def _request_headers(request):
    headers = {}
    for key, value in request.META.items():
        if key.startswith('HTTP_'):
            name = key[5:].replace('_', '-').lower()
        elif key in ('CONTENT_TYPE', 'CONTENT_LENGTH'):
            name = key.replace('_', '-').lower()
        else:
            continue
        if name in HOP_BY_HOP - {'content-length'} or name in FORWARDING:
            continue
        if value != '':
            headers[name] = value
    headers['x-forwarded-for'] = request.META.get('REMOTE_ADDR', '')
    return headers


@csrf_exempt
def to_php(request, *args, **kwargs):
    host, _, port = settings.PHP_UPSTREAM.partition(':')
    conn = http.client.HTTPConnection(host, int(port or 80), timeout=120)
    try:
        conn.request(request.method, request.get_full_path(), body=request.body or None,
                     headers=_request_headers(request))
        upstream = conn.getresponse()
        body = upstream.read()
    except OSError:
        return HttpResponse('The PHP site (%s) is not running.' % settings.PHP_UPSTREAM, status=502,
                            content_type='text/plain; charset=UTF-8')
    finally:
        conn.close()
    response = HttpResponse(body, status=upstream.status, reason=upstream.reason)
    for name, value in upstream.getheaders():
        lower = name.lower()
        if lower in HOP_BY_HOP:
            continue
        response[name] = value
    for value in upstream.msg.get_all('Set-Cookie') or []:
        cookie = SimpleCookie()
        cookie.load(value)
        for key, morsel in cookie.items():
            response.cookies[key] = morsel
    response.from_php = True
    return response
