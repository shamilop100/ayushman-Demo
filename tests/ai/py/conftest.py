"""pytest setup for tests/ai/py: tools/ai on sys.path (so `from drugai import ...` works) and this folder (fixtures)."""
import os
import sys

HERE = os.path.dirname(os.path.abspath(__file__))
TOOLS_AI = os.path.join(os.path.dirname(os.path.dirname(os.path.dirname(HERE))), 'tools', 'ai')
for p in (TOOLS_AI, HERE):
    if p not in sys.path:
        sys.path.insert(0, p)
