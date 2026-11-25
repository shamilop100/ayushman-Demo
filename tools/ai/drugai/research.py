"""Research rules the gate (check_research.py) and the validation step share:
 - research targets: sections every Drug's research must attempt (ticket 13);
 - names: the sites a name may come from and the script it may be written in (ticket 14).
"""
import regex

from . import php
from .clean import source_counts, url_on

# Sections that must be researched; left empty, they need a `searched` line saying what was searched.
TARGETS = ('parts_used', 'basic_pharmacology', 'lab_values', 'important_formulations',
           'dosage_forms', 'pharmacovigilance', 'pharmacodynamics', 'food_forms')

# Scripts a name may use, per name language. Latin is a transliteration the source labels with that language.
NAME_SCRIPTS = {
    '0': ('Latin',),
    '2': ('Devanagari', 'Latin'),
    '3': ('Devanagari', 'Latin'),
    '4': ('Arabic', 'Latin'),
    '5': ('Tamil', 'Latin'),
    '6': ('Malayalam', 'Latin'),
}


def unexplained_targets(doc, only_these=None):
    """Empty research targets with no (non-blank) `searched` line.
    only_these: for an existing Drug, the sections empty in the demo (others are not researched)."""
    explained = set()
    for s in php.values(doc.get('searched') or []):
        if php.trim(s['note']) != '':
            explained.add(s['section'])
    return [key for key in TARGETS
            if not php.truthy(doc[key]) and key not in explained and (only_these is None or key in only_these)]


def wrong_script_names(names):
    """Names with letters outside their language's scripts: a list of (path, lang, value)."""
    wrong = []
    for lang, lst in php.items(names):
        lang = str(lang)
        if lang not in NAME_SCRIPTS:
            continue
        allowed = regex.compile('[' + ''.join(r'\p{%s}' % s for s in NAME_SCRIPTS[lang]) + ']')
        for i, n in enumerate(php.values(lst)):
            # what is left after removing the allowed scripts (letters and their vowel signs) must not be a letter
            rest = allowed.sub('', n['value'])
            if regex.search(r'\p{L}', rest):
                wrong.append(('names.%s[%d]' % (lang, i), lang, n['value']))
    return wrong


def off_list_name_sources(names, allowlist):
    """Name sources that are not on the allowlist's name_sources: a list of (path, url)."""
    off = []
    for lang, lst in php.items(names):
        for i, n in enumerate(php.values(lst)):
            for s in php.values(n['sources']):
                if php.trim(s['url']) == '' and s.get('library') is not None:
                    continue  # the API monograph (a library volume) is a name source
                listed = any(url_on(s['url'], d) for d in allowlist['name_sources'])
                if not listed and source_counts(s, '', allowlist, 'names'):
                    off.append(('names.%s[%d]' % (lang, i), s['url']))
    return off
