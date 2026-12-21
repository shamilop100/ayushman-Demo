"""Where the demo folder is (tools/ai/drugai/paths.py -> demo), and the main checkout whose git-ignored data (library
PDFs, the pipeline's output, .env) a git worktree of it uses."""
import os

DEMO_DIR = os.path.dirname(os.path.dirname(os.path.dirname(os.path.dirname(os.path.abspath(__file__)))))


def main_dir(demo_dir=DEMO_DIR):
    """The main checkout: demo_dir itself, or <main> for a worktree at <main>/.claude/worktrees/<name> (where Claude
    Code puts them)."""
    parent = os.path.dirname(demo_dir)
    if os.path.basename(parent) == 'worktrees' and os.path.basename(os.path.dirname(parent)) == '.claude':
        return os.path.dirname(os.path.dirname(parent))
    return demo_dir


MAIN_DIR = main_dir()
# The pipeline's output (ai_research/out): always the main checkout's, so every chat reads and writes the same files.
OUT_DIR = os.path.join(MAIN_DIR, 'ai_research', 'out')


def data_file(path):
    """A git-ignored file under DEMO_DIR (a library PDF, .env), or the main checkout's copy when this checkout (a
    worktree) does not have it."""
    if os.path.exists(path) or MAIN_DIR == DEMO_DIR:
        return path
    rel = os.path.relpath(os.path.abspath(path), DEMO_DIR)
    if rel.startswith('..'):
        return path
    other = os.path.join(MAIN_DIR, rel)
    return other if os.path.exists(other) else path
