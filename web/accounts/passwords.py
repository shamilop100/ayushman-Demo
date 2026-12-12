"""Login passwords: PHP's old hashes, upgraded at login (decision Q18).

PHP stored ``sha256(plain)`` as hex in ``login_user_credential.PASSWORD``: anyone who reads that column can log in
with it, because PHP's login page sent ``sha256(sha256(plain) + random)``, with the random number chosen by the page
itself. The ported login receives the password as typed and checks it here. An old hash that matches is replaced by
``make_password(sha256(plain))`` (Django's PBKDF2), so the column no longer works as a password. Wrapping the old
hash, not the plain password, means every row could also be upgraded at once, without anyone logging in.
"""
import hashlib
import hmac

from django.contrib.auth.hashers import check_password, make_password

PREFIX = 'pbkdf2_sha256$'


def sha256_hex(plain):
    return hashlib.sha256(plain.encode('utf-8')).hexdigest()


def hash_password(plain):
    """What ``PASSWORD`` holds for this password from now on."""
    return make_password(sha256_hex(plain))


def verify(plain, stored):
    """(password matches, the stored value is an old hash that should be upgraded)."""
    stored = stored or ''
    if stored.startswith(PREFIX):
        return check_password(sha256_hex(plain), stored), False
    matches = hmac.compare_digest(sha256_hex(plain).encode(), stored.encode())
    return matches, matches
