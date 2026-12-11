# Windows client release

## Deliver this file

Give the client `release/Qasr E Zauq-1.1.3-setup.exe`. It is a self-contained
Windows x64 installer: it bundles the Electron desktop runtime, PHP, Laravel,
the application, and all production dependencies. The client does not need
PHP, Composer, Laravel, Node.js, or an internet connection.

The client installs it by double-clicking the installer. Running a newer
installer again updates the installed application and retains the data.

## Persistent data and backup

The production database is deliberately outside the installation directory:

`%APPDATA%\\qasr-e-zauq\\database\\database.sqlite`

NativePHP uses that file when the installed executable launches. The installer
is configured not to delete app data during uninstall, so an update or normal
uninstall does not erase invoices. Do not copy or replace the database while
the app is open.

For normal backup and restore, use **Settings → Complete Backup** and
**Settings → Restore Complete Backup** inside the app. A `.qez-backup` archive
contains the whole SQLite database and every stored company asset, including
the company logo. Restore validates the archive and database, makes a complete
safety backup first, and restores the database and stored files together.

## Making a future release

1. Close every running Qasr E Zauq window.
2. Increment `NATIVEPHP_APP_VERSION` in `.env` (for example, `1.1.3` to
   `1.1.4`). This makes NativePHP apply any new database migrations on the
   client’s next launch.
3. From the project root, run:

   ```powershell
   php artisan native:build win x64
   ```

4. Give the newly generated installer from `nativephp/electron/dist` to the
   client. They run it over the existing installation; no database file is
   replaced.
