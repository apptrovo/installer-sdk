# Changelog

## 3.1.1

- Security: the installer's form steps now refuse to run once the app is installed. Before, only the pages were blocked. **If your product uses an earlier version, update `InstallController.php`.**
- Fixed: the license step failed when `AppTrovoLicense.php` had the namespace the README asked for. The file now includes it.
- Fixed: values written to `.env` are escaped, so database passwords with `"`, `$` or `#` work.
- Fixed: the installer sets `DB_CONNECTION=mysql`. New Laravel apps default to SQLite.

## 3.1.0

- Customers can send bug reports and feature requests from inside your app.
