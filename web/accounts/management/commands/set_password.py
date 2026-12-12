"""Set a demo user's password (the Settings area, which managed users in PHP, is not ported yet).

    .venv\\Scripts\\python web\\manage.py set_password demo_subscriber

Asks for the new password twice, without showing it; it never appears on the command line or in a file. Stores it as
the login page expects (accounts/passwords.py).
"""
import getpass

from django.core.management.base import BaseCommand, CommandError

from accounts import passwords
from legacy import db


class Command(BaseCommand):
    help = "Set a demo user's password (asks for it twice, without showing it)."

    def add_arguments(self, parser):
        parser.add_argument('login_id', help='the user name, e.g. demo_admin or demo_subscriber')

    def handle(self, *args, login_id, **options):
        user = db.one('SELECT id FROM login_user_credential WHERE login_id = ?', [login_id])
        if user is None:
            names = ', '.join(r['login_id'] for r in db.rows('SELECT login_id FROM login_user_credential'))
            raise CommandError('No user "%s". Users: %s' % (login_id, names))
        first = getpass.getpass('New password for %s: ' % login_id)
        if not first:
            raise CommandError('Empty password: nothing changed.')
        if getpass.getpass('Again: ') != first:
            raise CommandError('The two passwords differ: nothing changed.')
        db.execute('UPDATE login_user_credential SET `PASSWORD` = ? WHERE id = ?',
                   [passwords.hash_password(first), user['id']])
        self.stdout.write('Password of %s changed.' % login_id)
