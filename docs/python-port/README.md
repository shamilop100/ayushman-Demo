# Python port of the AYUSHMAN site

The PHP site is being rewritten in Python (Django, `web/`), one area at a time. The decisions are in the project
owner's grilling sessions of 2026-11-30 (Q1-Q24) and 2026-12-12 (removing PHP from the demo, Q1-Q23); the difference
report against the client's snapshot is `mrk-10.1-diff.md`.

## How it runs

The demo is Python only. `start.ps1` starts Django on http://localhost:8081; there is no PHP behind it. The Drugs
area, the login pages (`web/accounts`), the user and Admin home pages and `/demo-status` are ported. The other areas
(Diseases, Formulas, Supplements, Modalities, Dictionary, Settings) answer "not in the demo yet"
(`web/legacy/not_in_demo.py`); an address no route takes is a folder without its slash (301) or 404
(`web/legacy/fallback.py`).

The PHP site left the demo on 2026-12-12. It is kept in the git tag `php-final` (pushed to GitHub), the portable
PHP 7.4 is in `ayushman project\php74\`, and the client's original site in `ayushman project\admin\`. To port
another area, see [porting-an-area.md](porting-an-area.md).

Logins are Django sessions (file sessions in `%LOCALAPPDATA%\ayushman-demo\sessions`, outside OneDrive, written
only when they change, retried when Windows locks a file: `web/legacy/session_store.py`). They hold `$_SESSION` in
PHP's format (`web/legacy/session.py`), so the converted pages read `login_id`, `USER_ROLES`, `drug_id`... as before.
Passwords are checked on the server; PHP's sha256 hashes are upgraded to PBKDF2 at login (`web/accounts/passwords.py`).
A demo user's password is set with `.venv\Scripts\python web\manage.py set_password demo_admin`.

## Rules of the port

- Same addresses as PHP, in any letter case (`web/legacy/urls.py`).
- Same SQL, copied unchanged (`web/<area>/sql.py`); same HTML (Jinja templates mirroring the PHP files).
- Values print and compare as in PHP 7 (`web/legacy/php.py`, `web/legacy/jinja.py`); no autoescaping yet, like PHP.
- Intended changes, each tested: a failed login check stops the page (PHP built it anyway); every Admin page and
  pop-up needs an admin login (some PHP ones checked nothing); `tableName` of the
  notes pop-up must be a notes table (PHP put it into the SQL); queries PHP built by pasting request values use
  placeholders; the public Drug page leaves out any section, table or heading with no rows to show, and a blank
  Natural contents "Strength" line (decision record 0002, E14.7; `tests/web/test_drug_page_empty_tables.py`).
- Site Therapeutic Action, Drug Interactions and Food Interaction are tables with their own columns (decision record
  0002, E14.6): `drug___pharmacodynamics` gains `phytochemical`, `effect`, `mechanism`, `severity` (`ai_import.sql`,
  `schema.sql`); the public page shows Site/Compound/Effect or Interacting drug (Food)/Phytochemical/Mechanism/Severity,
  then Evidence (the note's link) and Notes; the Admin add and edit forms fill them and the Admin list shows them.
  Changed in the PHP files too (`User/` and `Admin/` `Pharmacodynamics/section_pharmacodynamics.php`,
  `modal_pharmacodynamics.php`, `ajax_for_editing_notes.php`, `backend_Pharmacodynamics.php`), so the comparison tests
  still compare like with like; tests in `tests/web/test_drug_page_pharmacodynamics_tables.py` and
  `test_drugs_save_parity.py::test_pharmacodynamics_table_columns`.
- Pharmacovigilance is built the same way (decision record 0002, E14.6, ticket 05): `drug___pharmacovigilance` gains
  `phytochemical`, `severity`, `advice`, `category`, `trimester`, `exposure`; Side Effects, Other ADR, Contraindicated
  in / with, Precautions and Pregnancy / Breast Feeding are tables (Item/Phytochemical or whole drug/Severity, plus
  Advice from heading 3; Classification system/Category/Trimester (Pregnancy only)/Advice/Exposure / preparation), then
  Evidence and Notes; Toxicity and Elderly/Pediatric Use stay heading + notes. Changed in the PHP files too (`User/`
  and `Admin/` `Pharmacovigilance/section_pharmacovigilance.php`, `modal_pharmacovigilance.php`, the Pharmacovigilance
  form of `ajax_for_editing_notes.php`, `backend_Pharmacovigilance.php`); the Admin list computes its columns inline,
  because the converter turns a PHP function into a macro, which returns no value. Tests in
  `tests/web/test_drug_page_pharmacovigilance_tables.py` and
  `test_drugs_save_parity.py::test_pharmacovigilance_table_columns`.
- Preclinical Pharmacological Findings (decision record 0002, E15.4, ticket 17) is a new Pharmacodynamics heading,
  `index_sort` 13, built like the tables above: `drug___pharmacodynamics` gains `model` (`ai_import.sql`, `schema.sql`);
  the public page shows Finding (`sub_heading`)/Phytochemical or preparation/Model/Effect, then Evidence and Notes,
  after the other headings; the Admin add and edit forms offer the heading and the Model field (saved only for 13,
  with Phytochemical and Effect) and the Admin list shows the columns. Tests in
  `tests/web/test_drug_page_pharmacodynamics_tables.py`. Decision record 0003 stops researching it; the rows already
  there are still shown.
- Pharmacodynamics, decision record 0003 (`ai_research/decisions/0003-context/pharmacodynamics.md`): the public page
  shows the context document's exact columns: Site of therapeutic action Site/Compound/Effect/Evidence, Drug and Food
  interactions .../Phytochemical involved/Mechanism/Severity/Notes, the Notes cell the note's text and then the row's
  short reference in brackets (`drugs/sections/_dynamics_table.html`, `views.dynamics_blocks`). Heading 5 is shown as
  Relative Efficacy and Potency. The Admin forms offer Severity Avoid/Caution/Monitor/Not stated; an older
  Mild/Moderate/Severe is kept on edit. Tests in `tests/web/test_drug_page_pharmacodynamics_context.py` (no database).
- Important Formulations (decision record 0002, E15.6, ticket 19): `drug___important_formulations` gains
  `classification` (Main, Minor, Unclassified), `classification_source` ("Label (url)" of the source that states Main
  or Minor) and `relationship` (Named after the Drug, Contains it as an ingredient), all nullable (`ai_import.sql`,
  `schema.sql`). The Admin list shows Classification and Relationship; the Admin add and edit forms set them (only the
  fixed values are saved; the source only for Main or Minor). Decision record 0003, Important formulations: a
  nullable `quantity` column (the AFI amount, not shown, set by the importer only); the public page shows the nine
  columns of the owner's table (no Classification or Relationship; "Dosage Form Described in System of Medicine"),
  the systems Ayurveda, Siddha, Unani, Homeopathy, Sowa-Rigpa (Admin code 8), in each the Main ones first, then in
  the order imported. Tests in `tests/web/test_drug_page_formulations.py`.
- Natural contents has a general note above its table (decision record 0002, E14.2), stored like the Medical uses
  notes: a `notes` row with `ref_tableName` `drug___natural_content`, `ref_id` the Drug's id and context
  `NATURAL CONTENT NOTES`. The Admin adds it with the generic "Add Description" pop-up (`create_modal_code` in
  `modals_drugs.php`; `notes_modal.php` returns to `#natural`), edits and deletes it as the Medical uses notes; the
  public page shows it, and shows the section when the Drug has only the note. Changed in the PHP files too
  (`User/` and `Admin/` `Natural_contents/section_natural_content.php`, `modals_drugs.php`, `notes_modal.php`,
  `sql_querys_drugs.php`); tests in `tests/web/test_drug_page_natural_content_note.py`.

## The converter (from the Drug Admin pages on)

The Admin and the remaining areas are about 90,000 lines, so they are converted mechanically:
`tools/port/php2jinja.py <files or folders>` (read from the PHP copy in `AYUSHMAN_PHP_ROOT`, default `..\php-final`)
turns each PHP file into a Jinja template under
`web/phpsite/jinja2/php/<same path>`, and `web/phpsite/views.py` serves it at the PHP address (folders listed in
`PORTED`). The templates run with `web/legacy/runtime.py`: PHP's variables, operators, queries (`query()`, every
pasted value a placeholder), `include`, `exit`, redirects and `$_SESSION`. Since PHP left the demo the converted
Drug templates are the source and are edited by hand; templates of a newly converted area are not edited by hand
until that area's comparison passes (fix the converter or the runtime and convert again). A few files are hand-written instead (first line says so): the database connection, constants,
session manager, the notes pop-up, and save handlers that a page includes only for their functions
(`--functions-only` converts just those functions).

Kept from PHP because the pages must match: a failing query empties the result (prepared: ends the page), and a file
that declares functions ends the page when included twice (PHP's "Cannot redeclare" fatal error).

## Files, the Admin home page and small Admin addresses

- Styles, scripts, fonts and images are in `web/static/` and the uploaded Drug photos in `web/media/` (not in git),
  each at its PHP path, so the addresses are unchanged (`/assets/css/x.css` is `web/static/assets/css/x.css`).
  `web/legacy/static_files.py` sends them as PHP's router did (redirect for `//`, 404 for blocked or missing files);
  the Drug save handlers write photos to `web/media/Admin/Drugs/images/<section>/`. A production web server should
  send them directly.
- `Admin/index.php` (the Admin home page) is converted like the Drug Admin pages (`PORTED_FILES`).
- `Admin/set_session_ajax.php` (remembers which item an edit page is open on) is Python
  (`web/phpsite/admin_views.py`) and needs an admin login (PHP checked none).
- Files that PHP only includes (the public Drug page's 15 section files, two helper files of the Drug save
  handlers) answer 404 when opened on their own; PHP printed a broken fragment.
- `/Admin/Drugs` without its slash is redirected to `/Admin/Drugs/` by Django, as by PHP's router.

## Save handlers (from the Drug Admin on)

The files that save forms (`Admin/<area>/back_end/*.php`) are written by hand in readable Python, not converted:
`web/drugs/save/` (`common.py` holds the blocks every PHP handler repeats: form values, prepared statements with
mysqli's type conversion, the audit row of `logs()`, photo upload and delete, the section's note). Each function
names its PHP file and keeps PHP's order and SQL. Intended changes, each tested:
- a photo is deleted only inside `images/<section>/` (PHP deleted any file path a form sent);
- an upload is written only with an image extension (PHP stored any file, a `.php` too, in a folder PHP serves);
  the row gets the same path as in PHP;
- `notes_modal.php` needs an admin login (PHP checked none);
- the note delete of General details reads the photo with a placeholder (PHP pasted the id into the SQL:
  `?del_id_notes_genDrugs=5 or 1` deleted the photo of another note);
- a delete (`?del_id...`) must be a POST with Django's CSRF token: a plain link followed with GET gets 405, a POST
  without a valid token 403, so another site cannot make an admin's browser delete. The Admin pages keep PHP's
  delete links; `web/legacy/post_deletes.py` adds one script to pages that have them, which sends the confirmed
  click as that POST. The page comparison ignores this script (and requires it on pages with delete links).

Kept from PHP because the rows must match (each a later fix): some actions write no audit row (PHP checked a
variable that branch never set; marked in the code); Dosage Forms and Basic Pharmacology log the row id for a note
edit; a Medical Use delete removes its efficiency sets of every context; a new Drug is saved only with an icon
image; the pharmacology and Parts Used add forms refuse a non-image photo after the row is already saved.

## Proof: comparison tests

While PHP was in the demo, every ported Drug page, pop-up and save handler was compared with PHP (27 of 27 Drugs,
451 pop-ups, 48 save cases identical). Those tests were retired on 2026-12-12, because PHP's Drug pages no longer
change with Django's; they are in the `php-final` tag (`tests/web/test_drugs_*parity.py`) as examples.

The harness is kept for the next areas: `tests/web/parity.py` starts a PHP copy (`AYUSHMAN_PHP_ROOT`) and Django side
by side on free ports, both logged in, and compares pages ignoring whitespace, comments, attribute order and PHP's own
notices. `SaveServers` compares save handlers on two copies of the demo database: PHP writes to
`ayushman_demo_parity_php`, Django to `ayushman_demo_parity_py` (created once with the MySQL root password by
`tools/port/setup_parity_dbs.ps1`, run in your own PowerShell window). Without a PHP copy these tests are skipped.

    .venv\Scripts\python.exe -m pytest

## Status

| Area | Public pages | Admin pages |
|---|---|---|
| Drugs | done: list, Drug page (15 sections), search menu and 18 search pages, notes pop-up; 27 of 27 Drugs identical | done: list, edit page of all 27 Drugs, 451 edit/notes pop-ups (11 kinds); all 16 save handlers (back_end/), 48 comparison cases; deletes as POST + CSRF; Admin home page, files and set_session_ajax in Python |
| Logins, home pages, /demo-status | done (2026-12-12) | done (2026-12-12) |
| Diseases, Formulas, Supplements, Modalities, Dictionary | to do, from the `php-final` tag (their tables are not in the demo database) | to do |
| Settings | to do (until then: `manage.py set_password`) | to do |

Kept on purpose, because the pages must stay identical for now (each a later fix):
- The Dosage Forms table shows the Drug name under "Part Used".
- Important Formulations prints each formulation name once more above its row.
- Lab Values' "Parts Used" cell has a broken `<td` tag.
- The language search shows the previous Drug's name in rare cases.
