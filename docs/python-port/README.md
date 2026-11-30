# Python port of the AYUSHMAN site

The PHP site (`admin/`) is being rewritten in Python (Django, `web/`), one area at a time. The decisions are in the
project owner's grilling session of 2026-11-30 (Q1-Q24); the difference report against the client's snapshot is
`mrk-10.1-diff.md`.

## How it runs

`start.ps1` starts Django on http://localhost:8081 and PHP behind it on 127.0.0.1:8082. Django serves the ported
pages and passes every other address to PHP (`web/legacy/proxy.py`). Users still log in on the PHP login page; Django
reads PHP's session files in `.php-sessions/` (`web/legacy/session.py`) until the login pages are ported.

## Rules of the port

- Same addresses as PHP, in any letter case (`web/legacy/urls.py`).
- Same SQL, copied unchanged (`web/<area>/sql.py`); same HTML (Jinja templates mirroring the PHP files).
- Values print and compare as in PHP 7 (`web/legacy/php.py`, `web/legacy/jinja.py`); no autoescaping yet, like PHP.
- Intended changes, each tested: a failed login check stops the page (PHP built it anyway); `tableName` of the
  notes pop-up must be a notes table (PHP put it into the SQL); queries PHP built by pasting request values use
  placeholders.

## Proof: comparison tests

`tests/web/test_*_parity.py` start PHP and Django side by side on free ports, log both in with a prepared PHP
session, and require the same page from both (ignoring whitespace, comments, attribute order and PHP's own notices).

    .venv\Scripts\python.exe -m pytest tests/web
    $env:AYUSHMAN_PARITY_ALL_DRUGS = '1'; .venv\Scripts\python.exe -m pytest tests/web   # every Drug, not only the 3 shown

## Status

| Area | Public pages | Admin pages |
|---|---|---|
| Drugs | done: list, Drug page (15 sections), search menu and 18 search pages, notes pop-up; 27 of 27 Drugs identical | to do |
| Diseases, Formulas, Supplements, Modalities, Dictionary | to do (their tables are not in the demo database) | to do |
| Settings and logins | to do | to do |

Kept on purpose, because the pages must stay identical for now (each a later fix):
- The Dosage Forms table shows the Drug name under "Part Used".
- Important Formulations prints each formulation name once more above its row.
- Lab Values' "Parts Used" cell has a broken `<td` tag.
- The language search shows the previous Drug's name in rare cases.
