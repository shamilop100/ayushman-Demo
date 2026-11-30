from django.urls import re_path

from . import views

urlpatterns = [
    re_path(r'(?i)^(?P<path>admin/drugs/.*)$', views.php_page),
]
