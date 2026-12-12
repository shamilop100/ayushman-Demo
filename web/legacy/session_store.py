"""Django's file sessions, made safe on Windows.

On Windows a file that another request has open cannot be replaced, and one being replaced cannot be opened (OneDrive
and antivirus scanners open files too). Django's file backend then fails a save with ``PermissionError`` and, worse,
reads a locked file as "no session", which logged users out while a page loaded its styles and scripts. This store
retries both for up to about a second. Settings also keep the files outside OneDrive and write a session only when it
changes (``SESSION_SAVE_EVERY_REQUEST = False``), so collisions are rare in the first place.
"""
import os
import tempfile
import time

from django.contrib.sessions.backends import file
from django.contrib.sessions.backends.base import CreateError, UpdateError

ATTEMPTS = 10


def _pause(attempt):
    time.sleep(0.02 * (attempt + 1))


class SessionStore(file.SessionStore):
    def load(self):
        key = self._session_key
        for attempt in range(ATTEMPTS):
            data = super().load()
            # Django sets the key to None when it could not read the file; retry while the file is there (locked)
            if self._session_key is not None or key is None or not self._file_exists(key):
                return data
            self._session_key = key
            _pause(attempt)
        self._session_key = None
        return data

    def _file_exists(self, key):
        try:
            return os.path.exists(self._key_to_file(key))
        except Exception:  # noqa: BLE001 - an invalid key: there is no file
            return False

    def save(self, must_create=False):
        """Django's file save, except that a locked file is retried, and a save that still fails raises (Django's
        own save ignores every OSError, so a login could be lost without a trace)."""
        if self.session_key is None:
            return self.create()
        session_data = self._get_session(no_load=must_create)
        name = self._key_to_file()
        if must_create:
            try:
                os.close(os.open(name, os.O_WRONLY | os.O_CREAT | os.O_EXCL | getattr(os, 'O_BINARY', 0)))
            except FileExistsError:
                raise CreateError
        elif not os.path.exists(name):
            raise UpdateError
        folder, prefix = os.path.split(name)
        fd, temporary = tempfile.mkstemp(dir=folder, prefix=prefix + '_out_')
        try:
            try:
                os.write(fd, self.encode(session_data).encode())
            finally:
                os.close(fd)
            for attempt in range(ATTEMPTS):
                try:
                    os.replace(temporary, name)
                    return
                except PermissionError:
                    if attempt == ATTEMPTS - 1:
                        raise
                    _pause(attempt)
        finally:
            if os.path.exists(temporary):
                os.unlink(temporary)
