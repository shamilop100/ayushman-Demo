"""Demo database connection (ticket 18: ported from PHP).

Reads demo/.env and fails closed: refuses to run unless DB_NAME is exactly "ayushman_demo".
Credentials are never printed or written. Every query is parameterised.
"""
import os
import re

import pymysql
import pymysql.cursors

from .paths import DEMO_DIR, data_file

DEMO_DB = 'ayushman_demo'


class EnvError(RuntimeError):
    pass


def env_load(path=None):
    """KEY=value lines of demo/.env (BOM, blank lines and # comments tolerated)."""
    path = path or data_file(os.path.join(DEMO_DIR, '.env'))   # a worktree without one: the main checkout's
    try:
        with open(path, 'rb') as f:
            text = f.read().decode('utf-8', 'replace')
    except OSError:
        raise EnvError('DEMO: .env not found. Run setup.ps1 first.')
    values = {}
    for i, line in enumerate(text.split('\n')):
        if i == 0 and line.startswith('﻿'):
            line = line[1:]
        line = line.strip(' \t\n\r\0\x0b')
        if line == '' or line[0] == '#' or '=' not in line:
            continue
        k, v = line.split('=', 1)
        values[k.strip(' \t\n\r\0\x0b')] = v.strip(' \t"\'')
    if values.get('DB_NAME') != DEMO_DB:
        raise EnvError('DEMO: refusing to run - DB_NAME must be exactly ayushman_demo.')
    return values


def password(env=None):
    """The DB password, only to check that nothing written contains it."""
    return (env or env_load()).get('DB_PASS', '')


def connect(env=None, autocommit=False, client_flag=0):
    """A connection to the demo database: utf8mb4, dict rows; autocommit as asked (the importer needs it on)."""
    env = env or env_load()
    if env.get('DB_NAME') != DEMO_DB:
        raise EnvError('DEMO: refusing to run - DB_NAME must be exactly ayushman_demo.')
    return pymysql.connect(host=env.get('DB_HOST', '127.0.0.1') or '127.0.0.1', user=env.get('DB_USER', ''),
                           password=env.get('DB_PASS', ''), database=DEMO_DB, charset='utf8mb4',
                           cursorclass=pymysql.cursors.DictCursor, autocommit=autocommit,
                           client_flag=client_flag)


def text_row(row):
    """A fetched row with byte strings decoded (mysqli returns BLOB/BINARY columns as strings too)."""
    return {k: (v.decode('utf-8', 'replace') if isinstance(v, (bytes, bytearray)) else v) for k, v in row.items()}


def select(con, sql, params=()):
    """Run one SELECT (refused otherwise) and return all rows."""
    if not re.match(r'\s*SELECT\s', sql, re.IGNORECASE) or ';' in sql:
        raise RuntimeError('select() runs single SELECT statements only')
    with con.cursor() as cur:
        cur.execute(sql, tuple(params) if params else None)
        return [text_row(r) for r in cur.fetchall()]
