"""Raw SQL, run the way the PHP pages ran it.

The ported pages copy each PHP query unchanged (decision Q9). ``rows`` takes the query with PHP's ``?``
placeholders and returns every row as a dict keyed by column name. Like mysqli's ``fetch_assoc``, when two columns
share a name (``SELECT * FROM a INNER JOIN notes``) the later column wins.
"""
from django.db import connection


def _sql(query):
    # PHP placeholders are "?"; MySQLdb's are "%s", and a literal "%" must be doubled.
    return query.replace('%', '%%').replace('?', '%s')


def rows(query, params=()):
    with connection.cursor() as cursor:
        cursor.execute(_sql(query), list(params))
        names = [column[0] for column in cursor.description]
        return [dict(zip(names, row)) for row in cursor.fetchall()]


def execute(query, params=()):
    """A statement without rows (UPDATE, INSERT...): the number of rows it changed."""
    with connection.cursor() as cursor:
        cursor.execute(_sql(query), list(params))
        return cursor.rowcount


def one(query, params=()):
    """The first row, or None (``mysqli_fetch_array`` of an empty result)."""
    found = rows(query, params)
    return found[0] if found else None
