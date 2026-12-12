from django.urls import re_path

from legacy.urls import php_path

from . import admin_views, views

urlpatterns = [
    php_path('Admin/set_session_ajax.php', admin_views.set_session_ajax),
    *[php_path(path, admin_views.include_only) for path in admin_views.INCLUDE_ONLY],
    re_path(r'(?i)^(?P<path>admin/(index\.php)?)$', views.php_page),
    re_path(r'(?i)^(?P<path>user/(index\.php)?)$', views.php_page),
    re_path(r'(?i)^(?P<path>admin/drugs/.*)$', views.php_page),
    # a folder without its slash: 301 to "folder/", as PHP's router (admin/router.php) did
    re_path(r'(?i)^(?P<path>admin/drugs(/[^.]*[^/.])?)$', views.add_slash),
]
