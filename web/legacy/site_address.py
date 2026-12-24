"""The site's own address, and what tunnel visitors may open (hosting decisions Q7, Q11, Q15).

The pages print absolute addresses for styles, scripts and photos (PHP's ``$ROOT_URI``, ``http://localhost:8081/``).
A partner who opens the shared link (``https://<REVIEW_HOST>/`` through the Cloudflare tunnel) must get their own
address there instead, or their browser would ask their own computer for every file. ``root_uri`` gives the address
for the request: the shared one for a request that came through the tunnel (its Host is ``REVIEW_HOST`` from
``.env``), ``APP_URL`` otherwise, so pages on this PC stay exactly as before.

``SiteAddressMiddleware`` makes that address available to code without the request (``current_root_uri``) and
refuses the Admin panel and the demo status page to tunnel visitors: 404, as if they did not exist. Photos, styles
and scripts under ``/Admin/`` stay open, because the public Drug pages show the photos from there.
"""
import contextvars
import re

from django.conf import settings
from django.http import HttpResponseNotFound

from .static_files import PATTERN as FILE_PATTERN, _decoded

_root = contextvars.ContextVar('root_uri', default=None)
FILE = re.compile(FILE_PATTERN)
CLOSED = re.compile(r'(?i)^/+(admin(/|$)|demo[-_]status)')


def from_tunnel(request):
    """Came through the tunnel: the shared Host, or Cloudflare's visitor header (which only cloudflared adds)."""
    if settings.SERVER:
        return True   # online: every visitor is outside
    host = request.META.get('HTTP_HOST', '').lower()
    return (bool(settings.REVIEW_HOST) and host == settings.REVIEW_HOST) or 'HTTP_CF_CONNECTING_IP' in request.META


def root_uri(request):
    if from_tunnel(request) and settings.REVIEW_HOST:
        return 'https://%s/' % settings.REVIEW_HOST
    return settings.ROOT_URI


def current_root_uri():
    return _root.get() or settings.ROOT_URI


def root_uris(request):
    """The ``$ROOT_URI...`` variables of ``constant-values.php`` for this request (a template context processor)."""
    root = root_uri(request)
    return {'ROOT_URI': root, 'ROOT_URI_IMG': root + '/Admin/Drugs/', 'ROOT_URI_IMG_SUPPL': root + '/Admin/Supplements/',
            'ROOT_URI_IMG_FORMULA': root + '/Admin/Formula/', 'ROOT_URI_IMG_MODALITY': root + '/Admin/Modalities/',
            'ROOT_URI_IMG_DISEASE': root + '/Admin/Diseases/'}


def closed_to_tunnel(path):
    """An Admin page or the demo status page (not a photo, style or script). The path is decoded repeatedly first,
    as PHP's router does, so ``/%2541dmin/`` cannot slip past."""
    path = _decoded(path)
    return bool(CLOSED.match(path)) and not FILE.match(path.lstrip('/'))


class SiteAddressMiddleware:
    def __init__(self, get_response):
        self.get_response = get_response

    def __call__(self, request):
        tunnel = from_tunnel(request)
        if tunnel and closed_to_tunnel(request.META.get('PATH_INFO') or request.path):
            return HttpResponseNotFound('Not found', content_type='text/plain; charset=UTF-8')
        token = _root.set(root_uri(request))
        try:
            return self.get_response(request)
        finally:
            _root.reset(token)
