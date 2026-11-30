"""Ported pages first; every other address goes to the PHP site (decision Q15)."""
from django.urls import include, re_path

from legacy.proxy import to_php

urlpatterns = [
    re_path('', include('legacy.page_urls')),
    re_path('', include('drugs.urls')),
    re_path('', include('phpsite.urls')),
    re_path(r'^.*$', to_php),
]
