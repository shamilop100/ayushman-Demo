"""``/review/``: where the partner starts (hosting decision Q13).

One page, in this order: what to look at, links to the three Drugs shown on the site, the Musta round 3
comparison, and the decision record it applied. The two documents are rendered from the repository's Markdown files,
so the page always shows their current text. Cloudflare Access already checked the visitor's email; the Drug pages
themselves need the site's subscriber login.
"""
from pathlib import Path

import markdown
from django.conf import settings
from django.shortcuts import render

DEMO = Path(settings.PHP_DOCROOT).parent
DOCUMENTS = [
    ('comparison', 'Musta: round 3 compared with round 2', DEMO / 'ai_research/out/compare/cyperus-rotundus.md'),
    ('decisions', 'Decision record 0001 (applied in round 3)', DEMO / 'ai_research/decisions/0001-musta-round1.md'),
]
DRUGS = [(952, 'Musta (Cyperus rotundus)', 'researched by the AI pipeline, round 3'),
         (362, 'Amalaki (Phyllanthus emblica)', 'entered by the admins'),
         (363, 'Nirgundi (Vitex negundo)', 'entered by the admins')]


def _html(path):
    try:
        text = path.read_text(encoding='utf-8')
    except OSError:
        return '<p><em>Not available.</em></p>'
    return markdown.markdown(text, extensions=['tables', 'sane_lists'])


def review(request):
    documents = [(key, title, _html(path)) for key, title, path in DOCUMENTS]
    return render(request, 'review/index.html', {'documents': documents, 'drugs': DRUGS})
