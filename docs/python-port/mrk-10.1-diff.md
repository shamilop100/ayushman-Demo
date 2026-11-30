# Demo vs `MRK 10.1`: what the Python port starts from

Checked 2026-11-30. The Python port starts from `demo/admin`; `MRK 10.1` (`ayushman project/admin/MRK 10.1/MRK 10.1`) is the client's complete code snapshot.

**Result: the demo is missing no feature that `MRK 10.1` has.** 68 files differ, as follows.

## 1. Our own demo changes (36 files)

Files whose first demo version was identical to `MRK 10.1` (ignoring whitespace and line endings); every difference is a later demo commit:
- Drug hiding (`demo_hidden`, 26 User files plus `sql_querys_disease.php` / `sql_querys_formulas.php`).
- Natural content categories (`Admin/Drugs/.../Natural_contents/*`, `backend_natural_content.php`).
- Notes pop-up images (`modal_notes_view.php`).
- Header changes.

Plus demo-only files: `demo_guard.php`, `demo_status.php`, `router.php`, `env.php`, `.htaccess`, `robots.txt`, `404.shtml`, `layout-styles.css` and `Admin/Drugs/back_end/natural_content_categories.php`.

## 2. Production copy vs `MRK 10.1` (32 files)

The demo base was copied from the production copy (`ayushman project/admin`), which differs from `MRK 10.1` in these files. Every difference is one of these kinds:

| Kind | Files | Example |
|---|---|---|
| Letter case in links or includes | 17 Diseases back-end files; `Admin/index.php`; `add_drug.php`; `efficency_view.php`; `index.php` | `add_diseases.php` vs `add_Diseases.php`; `Part_used/` vs `part_used/` |
| Local settings | `constant-values.php`, both `dbConnect.php` | `$ROOT_URI`, DB credentials (the demo reads `.env`) |
| External scripts removed in the demo | `footer.php` (Google Maps), `User/Dictionary/index.php` (jQuery from Google) | |
| Small UI changes | `Admin/Formula/.../section_nutritional_fact.php` | Bold moved from phytochemical to category |
| Small UI changes | `Admin/Formula/front_end/js/general.js` | Production re-initialises TinyMCE after a modal opens |
| Small UI changes | `Admin/index.php` | Menu labels "SETTINGS"/"DICTIONARY" in capitals |

The production copy has these and `MRK 10.1` doesn't, so production is the newer code. The demo already has them.

## For the port

- Port the demo as it is.
- The letter-case differences are why Django must accept both spellings of an address (decision Q24).
