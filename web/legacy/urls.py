"""Addresses of ported pages: the PHP file paths, unchanged (decision Q12).

The PHP site runs on Windows, where ``/user/`` and ``/User/``, ``drugs/`` and ``Drugs/`` are the same folder, and the
pages link to both spellings. ``php_path`` matches a path in any letter case (decision Q24).
"""
import re

from django.urls import re_path


def php_path(path, view, kwargs=None, name=None):
    pattern = r'(?i)^' + re.escape(path.lstrip('/')) + r'$'
    return re_path(pattern, view, kwargs, name=name)
