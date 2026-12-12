# Porting another area from PHP

PHP left the demo on 2026-12-12 (grilling of that day, Q1-Q23). Diseases, Formulas, Supplements, Modalities,
Dictionary and Settings are still to be ported, as exact copies, one area at a time, after the Drugs area is
finished. The PHP they are ported from is kept in three places:

| Where | What |
|---|---|
| git tag `php-final` (on GitHub) | the demo's whole PHP site (`admin/`) on the last commit that had it, with the comparison tests of the Drugs area |
| `ayushman project\php74\` | portable PHP 7.4 (`php.exe`, `php.ini`): not in git |
| `ayushman project\admin\` | the client's original site (MRK 10.1); the differences from the demo's copy are in `mrk-10.1-diff.md` |

Before starting, the demo database needs the area's tables (and ideally data) from the client: the demo has only the
Drug tables, so another area's pages cannot be compared without them.

## 1. Bring the PHP back next to the demo

In PowerShell, in the demo folder:

    git worktree add --detach ..\php-final php-final
    Copy-Item .env ..\php-final\.env
    $env:AYUSHMAN_PHP_ROOT = (Resolve-Path ..\php-final).Path
    .venv\Scripts\python.exe -m pytest tests\web\test_parity_harness.py

The two harness tests must pass: they start the PHP copy with `..\php74\php.exe` and Django side by side, both logged
in, and open PHP's Diseases search page. (PHP reads the database settings from `..\php-final\.env`.)

## 2. Port the area

- Pages: `.venv\Scripts\python.exe tools\port\php2jinja.py ..\php-final\admin\Admin\<Area>\front_end` (folders or
  files) writes templates under `web\phpsite\jinja2\php\`; add the folder to `PORTED` in `web\phpsite\views.py`.
  The public Drug pages were ported by hand into `web\drugs\` instead; either way works.
- Save handlers (`back_end\*.php`): by hand, in readable Python, like `web\drugs\save\`.
- Site files of the area (its `css`, `js`, images): copy from `..\php-final\admin\` to `web\static\` at the same
  relative path; uploaded photos go to `web\media\Admin\<Area>\images\<section>\` (keep a `.gitkeep` per folder).
- Remove the area from `AREAS` in `web\legacy\not_in_demo.py`, so its addresses reach the new pages.

## 3. Prove it is an exact copy

Write the area's comparison tests with `tests\web\parity.py`: `servers` (a fixture) for pages, `SaveServers` for save
handlers (PHP writes to `ayushman_demo_parity_php`, Django to `ayushman_demo_parity_py`; run
`tools\port\setup_parity_dbs.ps1` once if they are missing). The Drugs area's tests are examples:

    git show php-final:tests/web/test_drugs_parity.py
    git show php-final:tests/web/test_drugs_save_parity.py

Compare only the area being ported: the PHP copy's Drug pages are older than Django's. PHP's delete links really
delete: never send PHP a case that deletes an existing photo.

Until the comparison passes, fix the converter or `web\legacy\runtime.py` and convert again instead of editing the new
templates by hand.

## 4. Put the PHP away again

    Remove-Item ..\php-final\.env
    git worktree remove ..\php-final
    Remove-Item Env:\AYUSHMAN_PHP_ROOT

Without `AYUSHMAN_PHP_ROOT` the comparison tests are skipped; the rest of the suite needs no PHP. Keep the area's
comparison tests until the client asks for changes the PHP never had.
