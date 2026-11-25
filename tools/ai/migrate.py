"""Apply ai_import.sql to the existing demo database (no reset, no root password: runs as the demo user).
Idempotent. Python port of migrate.php (ticket 18); setup.ps1 runs the same file when it (re)creates the demo database.

  .venv\\Scripts\\python tools\\ai\\migrate.py
"""
import sys

import pymysql
from pymysql.constants import CLIENT

from drugai import cli
from drugai import db
from drugai.paths import DEMO_DIR


def main():
    cli.setup()
    try:
        env = db.env_load()
    except db.EnvError as e:
        cli.err('migrate: %s\n' % e)
        return 1
    path = DEMO_DIR + '/ai_import.sql'
    try:
        with open(path, 'rb') as f:
            sql = f.read().decode('utf-8')
    except OSError:
        cli.err('migrate: cannot read %s\n' % path)
        return 1
    try:
        con = db.connect(env, autocommit=True, client_flag=CLIENT.MULTI_STATEMENTS)
    except pymysql.MySQLError as e:
        cli.err('migrate: cannot connect to the demo database (mysql error %s)\n' % (e.args[0] if e.args else '?'))
        return 1
    try:
        with con.cursor() as cur:
            cur.execute(sql)
            while cur.nextset():
                pass
    except pymysql.MySQLError as e:
        cli.err('migrate: ai_import.sql failed: %s\n' % (e.args[1] if len(e.args) > 1 else e))
        return 1
    finally:
        con.close()
    cli.out('ai_import.sql applied to the demo database.\n')
    return 0


if __name__ == '__main__':
    sys.exit(main())
