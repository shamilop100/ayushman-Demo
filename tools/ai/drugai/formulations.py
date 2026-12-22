"""Decision record 0003, Important formulations (ai_research/decisions/0003-context/important_formulations.md, docx
section 18): the order of the rows.

Rows go by system (research.SYSTEMS); within a system the formulations a source states are a Main formulation of this
Drug come first, then the others, each group by the Drug's quantity in the formulation, largest first. The quantity is
the AFI ingredient list's amount ("4.800 kg"), copied into the row's `quantity`; only it can be compared, so a row with
no quantity, an amount that is no measure ("Prakshepa dravya", "Q.S.") or a unit of another kind than the row before
it is never the reason for a problem. Classification and relationship are still recorded; they no longer set the order.
"""
import re

from . import php

CLASSIFICATION_MAIN = 'Main'

# the number and the unit at the start of an amount; the unit's kind and its factor to the base unit (g, ml, part)
AMOUNT = re.compile(r'^\s*(\d+(?:[.,]\d+)?)\s*(kg|g|mg|ml|l|parts?)\b', re.IGNORECASE)
UNITS = {'kg': ('mass', 1000.0), 'g': ('mass', 1.0), 'mg': ('mass', 0.001), 'l': ('volume', 1000.0),
         'ml': ('volume', 1.0), 'part': ('part', 1.0), 'parts': ('part', 1.0)}


def quantity_value(text):
    """("mass" | "volume" | "part", amount in g, ml or parts) of a written quantity, or None when it is not a measure."""
    found = AMOUNT.match(php.strval(text))
    if not found:
        return None
    kind, factor = UNITS[found.group(2).lower()]
    return kind, float(found.group(1).replace(',', '.')) * factor


def is_main(row):
    """A formulation a source states is a main (principal) one: Main with its classification_source."""
    return (php.trim(php.strval(row.get('classification'))) == CLASSIFICATION_MAIN
            and bool(php.values(row.get('classification_source') or [])))


def order_problems(rows):
    """[(path, message)] for each row out of the order: in a system a Main formulation after one that is not Main, or a
    formulation after a smaller one of the same kind of quantity in its group (Main, or not Main)."""
    problems = []
    seen_other = {}   # system => index of its first row that is not Main
    last = {}         # (system, is Main) => (index, (kind, amount)) of the last row with a quantity
    for i, row in enumerate(rows):
        system = php.trim(php.strval(row.get('system_of_medicine')))
        main = is_main(row)
        path = 'important_formulations[%d]' % i
        if main and system in seen_other:
            problems.append((path, 'a Main formulation after one that is not Main (important_formulations[%d]): in each '
                                   'system the Main ones come first (decision record 0003, Important formulations)'
                             % seen_other[system]))
        elif not main:
            seen_other.setdefault(system, i)
        value = quantity_value(row.get('quantity'))
        if value is None:
            continue
        before = last.get((system, main))
        if before is not None and before[1][0] == value[0] and before[1][1] < value[1]:
            problems.append((path, 'quantity %s is larger than the %s of important_formulations[%d]: in each system '
                                   'the larger quantity comes first (decision record 0003, Important formulations)'
                             % (php.strval(row.get('quantity')), php.strval(rows[before[0]].get('quantity')), before[0])))
        else:
            last[(system, main)] = (i, value)
    return problems
