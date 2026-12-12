from django.urls import re_path

from legacy.demo_status import demo_status
from legacy.urls import php_path

from . import views

urlpatterns = [
    re_path(r'^(?:index\.php)?$', views.front_door),
    re_path(r'(?i)^demo-status/?$', demo_status),
    re_path(r'(?i)^user$', views.add_slash),
    *[php_path(area + '/login.php', views.login_page, {'area': area}) for area in ('user', 'admin')],
    *[php_path(area + '/backend_login.php', views.backend_login, {'area': area}) for area in ('user', 'admin')],
    *[php_path(area + '/logout.php', views.logout, {'area': area}) for area in ('user', 'admin')],
    # any other ".../login.php": PHP's router sent it to the login page of its area
    re_path(r'(?i)^(?P<path>.*/)?login\.php$', views.stray_login),
]
