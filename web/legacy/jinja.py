"""The Jinja environment for the ported PHP pages.

- Every ``{{ value }}`` prints what PHP's ``echo`` printed (``finalize=php_str``: None -> "").
- No autoescaping, like PHP's ``echo``: the pages show admin-written HTML (TinyMCE) as it is (decision Q22).
  Cleaning that HTML is a later, separate step.
- A missing column prints "" (PHP printed a notice and then "").
- ``eq``/``ne``/``truthy``/``in_array`` are PHP's loose ``==``, ``!=``, truthiness and ``in_array``.
"""
from django.conf import settings
from jinja2 import Environment, Undefined

from .php import php_bool, php_eq, php_in_array, php_str


class PhpUndefined(Undefined):
    def __str__(self):
        return ''

    def __bool__(self):
        return False

    def __eq__(self, other):
        return php_eq(None, other)

    def __ne__(self, other):
        return not self.__eq__(other)

    __hash__ = Undefined.__hash__


def _finalize(value):
    if isinstance(value, Undefined):
        return ''
    return php_str(value)


def _defined(value):
    """A missing key or column is PHP's null."""
    return None if isinstance(value, Undefined) else value


def _eq(a, b):
    return php_eq(_defined(a), _defined(b))


def _ne(a, b):
    return not _eq(a, b)


def _truthy(value):
    return php_bool(_defined(value))


def environment(**options):
    options['autoescape'] = False
    options['undefined'] = PhpUndefined
    options['finalize'] = _finalize
    options.setdefault('keep_trailing_newline', True)
    options['extensions'] = list(options.get('extensions', [])) + ['jinja2.ext.do', 'jinja2.ext.loopcontrols']
    env = Environment(**options)
    from .runtime import PURE_GLOBALS
    env.globals.update(PURE_GLOBALS)
    env.globals.update(eq=_eq, ne=_ne, truthy=_truthy, in_array=php_in_array, str=php_str,
                       ROOT_URI=settings.ROOT_URI)
    env.globals['ROOT_URI_IMG'] = settings.ROOT_URI + '/Admin/Drugs/'
    env.globals['ROOT_URI_IMG_SUPPL'] = settings.ROOT_URI + '/Admin/Supplements/'
    env.globals['ROOT_URI_IMG_FORMULA'] = settings.ROOT_URI + '/Admin/Formula/'
    env.globals['ROOT_URI_IMG_MODALITY'] = settings.ROOT_URI + '/Admin/Modalities/'
    env.globals['ROOT_URI_IMG_DISEASE'] = settings.ROOT_URI + '/Admin/Diseases/'
    return env
