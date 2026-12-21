"""The Medical uses tables of the public Drug page and the Medical uses search page (decision record 0003, Medical uses:
``ai_research/decisions/0003-context/medical_uses.md``, M1, M2 and M5-M7).

- Type in the context document's words: Therapeutic action, In diseases, In signs & symptoms (column ``type``).
- The SOM-Reference (``referene``, stored "Label (url)") shown as its label cut at ``SHORT_REFERENCE`` characters with
  "…"; the whole reference is the hover text, and the label links to the url in a new tab.
- The Evidence Level (``evidence_level``), or for a row without one (an Admin row) its Reliability (``efficency_set``).
"""
import re

from legacy.php import php_eq, php_str

TYPE_LABELS = ('Therapeutic action', 'In diseases', 'In signs & symptoms')
SHORT_REFERENCE = 25
ELLIPSIS = '…'


def label_and_url(reference):
    """A stored "Label (url)" reference as (label, url); a bare link is its own label, other text has no url; None for
    no reference. The same patterns as the pipeline's ``export.ref_sources``."""
    text = php_str(reference).strip()
    found = re.fullmatch(r'(.*?\S)\s+\((https?://\S+)\)', text, re.ASCII)
    if found:
        return found.group(1), found.group(2)
    if re.match(r'^https?://', text, re.ASCII | re.IGNORECASE):
        return text, text
    return (text, '') if text else None


def type_label(value):
    """The Type column: 0 Therapeutic action, 1 In diseases, anything else In signs & symptoms (PHP's else branch)."""
    if php_eq(value, 0):
        return TYPE_LABELS[0]
    if php_eq(value, 1):
        return TYPE_LABELS[1]
    return TYPE_LABELS[2]


def reference_cell(reference):
    """{'short', 'full', 'url'} for the SOM-Reference cell, None for no reference."""
    found = label_and_url(reference)
    if found is None:
        return None
    label, url = found
    short = label if len(label) <= SHORT_REFERENCE else label[:SHORT_REFERENCE].rstrip() + ELLIPSIS
    return {'short': short, 'full': php_str(reference).strip(), 'url': url}


def evidence_level(row):
    """The Evidence Level cell: the row's evidence_level, else its Reliability (an Admin row, M7)."""
    level = php_str(row.get('DMU_EVIDENCE_LEVEL')).strip()
    return level if level else php_str(row.get('EFF_EFFICENCY'))


def decorate(rows):
    """The rows of a Medical uses query with TYPE_LABEL, REFERENCE and EVIDENCE_LEVEL for the templates."""
    for row in rows:
        row['TYPE_LABEL'] = type_label(row.get('DMU_TYPE'))
        row['REFERENCE'] = reference_cell(row.get('DMU_REFRENCE'))
        row['EVIDENCE_LEVEL'] = evidence_level(row)
    return rows
