"""The public Drug pages and the Drug save handlers (Admin), at their PHP addresses (any letter case)."""
from django.urls import re_path

from legacy.urls import php_path

from . import save, search, views

urlpatterns = [
    php_path('User/Drugs/index.php', views.drugs_index),
    php_path('User/Drugs/', views.drugs_index),
    php_path('User/Drugs/front_end/index.php', views.drug_list),
    php_path('User/Drugs/front_end/', views.drug_list),
    php_path('User/Drugs/front_end/drugs.php', views.drug_page),
    php_path('User/Drugs/Search/index.php', search.search_menu),
    php_path('User/Drugs/Search/', search.search_menu),
    re_path(r'(?i)^User/Drugs/Search/(?P<page>%s)\.php$' % '|'.join(sorted(search.QUERIES) + ['langauge']),
            search.search_page),
] + [php_path(save.BACK_END + name, view) for name, view in save.ADDRESSES.items()]
