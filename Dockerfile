# The online copy of the site (Render). See docs/deploy-render.md.
FROM python:3.12-slim
RUN apt-get update && apt-get install -y --no-install-recommends build-essential pkg-config default-libmysqlclient-dev ca-certificates && rm -rf /var/lib/apt/lists/*
WORKDIR /app
COPY requirements.txt .
RUN pip install --no-cache-dir -r requirements.txt gunicorn==23.0.0
COPY web web
# the two documents shown on /review/
COPY ai_research/decisions/0002-reference-comparison.md ai_research/decisions/
COPY ai_research/out/compare/reference-2026-12-03-round4.md ai_research/out/compare/
ENV AYUSHMAN_SERVER=1
WORKDIR /app/web
CMD gunicorn ayushman.wsgi --bind 0.0.0.0:${PORT:-10000} --workers 2 --threads 4 --timeout 60
