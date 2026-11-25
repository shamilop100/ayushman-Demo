"""Where the demo folder is (tools/ai/drugai/paths.py -> demo), as PHP's dirname(__DIR__, 3) from tools/ai/lib."""
import os

DEMO_DIR = os.path.dirname(os.path.dirname(os.path.dirname(os.path.dirname(os.path.abspath(__file__)))))
