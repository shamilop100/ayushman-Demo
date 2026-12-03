"""``/review/``: where the partner starts (hosting decision Q13).

One page, in this order: what to look at, links to the Drugs shown on the site, the round 4 reference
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
    ('comparison', 'Round 4 compared with the client''s pages', DEMO / 'ai_research/out/compare/reference-2026-12-03-round4.md'),
    ('decisions', 'Decision record 0002 (applied in round 4)', DEMO / 'ai_research/decisions/0002-reference-comparison.md'),
]
DRUGS = [(1181, 'Musta (Cyperus rotundus)', 'AI pipeline, round 4'),
         (1182, 'Almond (Prunus dulcis)', 'AI pipeline, round 4'),
         (24, 'Ashoka (Saraca asoca)', 'the admins'' Drug, filled by the AI pipeline, round 4'),
         (1, 'Manjista (Rubia cordifolia)', 'the admins'' Drug, filled by the AI pipeline, round 4; admin rows checked (E11)'),
         (1167, 'Amalaki (Phyllanthus emblica)', 'AI pipeline, round 1 (before the decision records)'),
         (1168, 'Nirgundi (Vitex negundo)', 'AI pipeline, round 1 (before the decision records)')]


def _html(path):
    try:
        text = path.read_text(encoding='utf-8')
    except OSError:
        return '<p><em>Not available.</em></p>'
    return markdown.markdown(text, extensions=['tables', 'sane_lists'])


def review(request):
    documents = [(key, title, _html(path)) for key, title, path in DOCUMENTS]
    return render(request, 'review/index.html', {'documents': documents, 'drugs': DRUGS})
