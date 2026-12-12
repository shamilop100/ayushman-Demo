"""pytest setup for tests/web: web/ (the Django project), tools/ai (the demo database connection) and this folder on
sys.path.

The comparison tests start the PHP and Django sites and read the demo database; they need MySQL running (setup.ps1).
Set AYUSHMAN_PARITY_ALL_DRUGS=1 to compare every Drug in the database, not only the three shown on the site: the test
un-hides all Drugs while it runs and restores the hidden flags afterwards.
"""
import os
import sys

import pytest

HERE = os.path.dirname(os.path.abspath(__file__))
DEMO = os.path.dirname(os.path.dirname(HERE))
for p in (os.path.join(DEMO, 'web'), os.path.join(DEMO, 'tools', 'ai'), HERE):
    if p not in sys.path:
        sys.path.insert(0, p)
os.environ.setdefault('DJANGO_SETTINGS_MODULE', 'ayushman.settings')
# test logins go to a throwaway folder, not the site's .sessions/
import tempfile  # noqa: E402
os.environ.setdefault('AYUSHMAN_SESSION_DIR', tempfile.mkdtemp(prefix='ayushman-test-sessions-'))


@pytest.fixture(scope='session')
def database():
    from drugai import db
    conn = db.connect(autocommit=True)
    yield conn
    conn.close()


@pytest.fixture(scope='session')
def servers():
    from parity import Servers
    with Servers() as running:
        yield running
