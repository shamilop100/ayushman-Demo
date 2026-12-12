"""The login pages and ported pages first, then the site's files (styles, scripts, images); every other address goes to the PHP site
(decision Q15)."""
from django.urls import include, re_path

from legacy import static_files
from legacy.proxy import to_php

urlpatterns = [
    re_path('', include('accounts.urls')),
    re_path('', include('legacy.page_urls')),
    re_path('', include('drugs.urls')),
    re_path('', include('phpsite.urls')),
    re_path('', include('review.urls')),
    re_path(static_files.PATTERN, static_files.asset),
    re_path(r'^.*$', to_php),
]
