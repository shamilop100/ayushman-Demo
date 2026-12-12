"""Every address no other route takes.

PHP's router (``admin/router.php``) redirected a folder without its slash to the folder (``/user/drugs`` ->
``/user/drugs/``), as Apache does; here a folder is an address that some route serves once the slash is added.
Anything else is 404 "Not found", as the router answered.
"""
from django.http import HttpResponseNotFound, HttpResponsePermanentRedirect
from django.urls import Resolver404, resolve


def fallback(request, *args, **kwargs):
    path = request.path
    if not path.endswith('/'):
        try:
            match = resolve(path + '/')
        except Resolver404:
            match = None
        if match is not None and match.func is not fallback:
            query = request.META.get('QUERY_STRING', '')
            return HttpResponsePermanentRedirect(path + '/' + ('?' + query if query else ''))
    return not_found()


def not_found():
    return HttpResponseNotFound('Not found', content_type='text/plain; charset=UTF-8')
