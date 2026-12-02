"""Deletes are POST requests with a CSRF token (decision Q18).

The PHP Admin pages delete with plain links (``<a href="../back_end/backend_x.php?del_id=5" onclick="return
confirm('Are you sure?')">``): any page on any site could make a logged-in admin's browser follow one. The converted
pages keep those links unchanged (they must match PHP's pages). ``add_script`` adds one script to an Admin page
that has such links: after the admin confirms, the click is sent as a POST to the same address with the page's CSRF
token. ``check`` (used by the save handlers) refuses a delete that is not such a POST.
"""
import json
import re

from django.http import HttpResponseNotAllowed
from django.middleware.csrf import CsrfViewMiddleware, get_token

# the delete parameters of the save handlers (admin/Admin/*/back_end/*.php)
DELETE = re.compile(r'^del_id')
MARKER = 'id="post-deletes"'

SCRIPT = '''<script %s>(function () {
  var token = %s;
  document.addEventListener('click', function (event) {
    var link = event.target.closest ? event.target.closest('a[href]') : null;
    if (!link || event.defaultPrevented) return;   // no link, or the admin cancelled confirm()
    var url = new URL(link.getAttribute('href'), location.href);
    if (!/\\/back_end\\/[^\\/]+\\.php$/i.test(url.pathname)) return;
    var isDelete = false;
    url.searchParams.forEach(function (value, name) { if (/^del_id/.test(name)) isDelete = true; });
    if (!isDelete) return;
    event.preventDefault();
    var form = document.createElement('form');
    form.method = 'post';
    form.action = url.href;
    var field = document.createElement('input');
    field.type = 'hidden';
    field.name = 'csrfmiddlewaretoken';
    field.value = token;
    form.appendChild(field);
    document.body.appendChild(form);
    form.submit();
  });
})();</script>'''

DELETE_LINK = re.compile(r'''href\s*=\s*["'][^"']*back_end/[^"'?]+\.php\?[^"']*\bdel_id''', re.I)


def add_script(request, html):
    """The page with the delete script before ``</body>``, when it has delete links."""
    if not DELETE_LINK.search(html) or MARKER in html:
        return html
    script = SCRIPT % (MARKER, json.dumps(get_token(request)))
    position = html.lower().rfind('</body>')
    return html[:position] + script + html[position:] if position >= 0 else html + script


def is_delete(request):
    return any(DELETE.match(name) for name in request.GET)


def check(request):
    """None when this delete may run; otherwise the refusal (405 for a link followed with GET, 403 without a valid
    CSRF token)."""
    if request.method != 'POST':
        return HttpResponseNotAllowed(['POST'])
    return CsrfViewMiddleware(lambda r: None).process_view(request, None, (), {})
