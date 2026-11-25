"""Small helpers the command-line scripts share, so their output matches the PHP scripts byte for byte."""
import json
import os
import sys

from . import php


def setup():
    """UTF-8 and plain "\\n" line ends on stdout/stderr (PHP's echo writes bytes as they are)."""
    for stream in (sys.stdout, sys.stderr):
        stream.reconfigure(encoding='utf-8', newline='\n')


def out(text):
    sys.stdout.write(text)


def err(text):
    sys.stderr.write(text)


def read(path):
    """File contents as text, or '' when unreadable (PHP: (string) @file_get_contents())."""
    try:
        with open(path, 'rb') as f:
            return f.read().decode('utf-8')
    except (OSError, UnicodeDecodeError):
        return ''


def read_json(path):
    """json_decode((string) @file_get_contents($path), true): the decoded value, or None."""
    text = read(path)
    try:
        return json.loads(text) if text != '' else None
    except ValueError:
        return None


def write(path, text):
    """Write text as UTF-8 bytes, no newline translation. False on failure."""
    try:
        with open(path, 'wb') as f:
            f.write(text.encode('utf-8'))
        return True
    except OSError:
        return False


def pretty(value):
    """json_encode($value, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE)."""
    return php.json_encode(value, pretty=True)


def plain(value):
    """json_encode($value) with PHP's default flags (escaped slashes and unicode)."""
    return php.json_encode(value, unescaped_slashes=False, unescaped_unicode=False)


def basename(path):
    return os.path.basename(path.rstrip('/\\')) if path.rstrip('/\\') else ''


def dirname(path):
    d = os.path.dirname(path)
    return d if d else '.'


def makedirs(path):
    try:
        os.makedirs(path, exist_ok=True)
        return True
    except OSError:
        return False
