from django.urls import re_path

from . import views

urlpatterns = [re_path(r'(?i)^review/?$', views.review)]
