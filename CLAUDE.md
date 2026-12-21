# AYUSHMAN demo

The demo is Python only: Django in `web/`, started by `start.ps1` on port 8081; the SQL files are in `db/` and loaded by
`setup.ps1`. There is no PHP in the demo. The PHP site is in the git tag `php-final` and PHP 7.4 in `..\php74\`; to
port another area (Diseases, Formulas, Supplements, Modalities, Dictionary, Settings) follow
`docs/python-port/porting-an-area.md`. The state of the port is in `docs/python-port/README.md`.

Tests: `.venv\Scripts\python -m pytest -p no:cacheprovider`. Some files are CRLF (`git` stores them byte for byte):
keep each file's line endings when editing.

Do not open or search `ai_research/library/`, `ai_research/reference/` or `ai_research/out/` (large PDFs and pipeline
output) unless the task is about them.

## Agent skills

### Issue tracker

Issues live as local markdown files under `.scratch/<feature>/issues/`. See `docs/agents/issue-tracker.md`.

### Triage labels

The five default triage labels (`needs-triage`, `needs-info`, `ready-for-agent`, `ready-for-human`, `wontfix`), recorded as a `Status:` line. See `docs/agents/triage-labels.md`.

### Domain docs

Single-context; decision records live in `ai_research/decisions/`. See `docs/agents/domain.md`.
