"""The areas that are not in the demo (Diseases, Formulas, Supplements, Modalities, Dictionary, Settings).

Their PHP pages were removed from the demo; they will be ported from the ``php-final`` git tag later
(docs/python-port/porting-an-area.md). Every page address in those folders, under ``/user/`` or ``/Admin/``, answers
with a short notice and a link back, instead of a broken page. Files (styles, photos) in them are not pages: they are
looked up as site files first and are simply not found.
"""
from django.shortcuts import render

AREAS = {'diseases': 'Diseases', 'formulas': 'Formulas', 'formula': 'Formulas', 'supplements': 'Supplements',
         'modalities': 'Modalities', 'dictionary': 'Dictionary', 'settings': 'Settings'}
PATTERN = r'(?i)^(?P<side>user|admin)/(?P<area>%s)(/.*)?$' % '|'.join(sorted(AREAS))


def not_in_demo(request, side, area):
    back = '/Admin/index.php' if side.lower() == 'admin' else '/user/index.php'
    return render(request, 'legacy/not_in_demo.html', {'area': AREAS[area.lower()], 'back': back})
