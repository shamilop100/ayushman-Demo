"""Every address of the site. There is no PHP behind Django any more: an address no route takes is a folder without its
slash (301 to the folder) or 404 (legacy/fallback.py)."""
from django.urls import include, re_path

from legacy import fallback, not_in_demo, static_files

urlpatterns = [
    re_path('', include('accounts.urls')),
    re_path('', include('legacy.page_urls')),
    re_path('', include('drugs.urls')),
    re_path('', include('phpsite.urls')),
    re_path('', include('review.urls')),
    re_path(static_files.PATTERN, static_files.asset),
    re_path(not_in_demo.PATTERN, not_in_demo.not_in_demo),
    re_path(r'^.*$', fallback.fallback),
]
