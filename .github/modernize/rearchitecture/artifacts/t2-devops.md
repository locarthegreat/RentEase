# t2 — Native PHP/XAMPP Target Environment

## Summary

Prepared the empty target root at `C:\xampp\htdocs\rentease` and verified the bundled XAMPP PHP/Apache runtime. The target directory was absent before preparation and remains free of generated application files so the implementation task can scaffold it safely.

## Target Environment Preparation

- **Status:** READY for native PHP implementation and local HTTP startup.
- **Preparation actions taken:** Created the previously absent target directory. Verified the XAMPP PHP CLI, PDO/MySQL and session extensions, Apache configuration, loaded Apache PHP and rewrite modules, and a temporary HTTP request handled by PHP 8.2.12. The probe file and temporary server were removed after verification.
- **Requested target versions:** No exact PHP version was specified. Use the PHP version bundled with this XAMPP installation.
- **Installed versions:** XAMPP PHP 8.2.12 at `C:\xampp\php\php.exe`; global PHP 8.5.10 at `C:\php85\php.exe`; Node.js 24.18.0; Composer 2.10.3 is globally installed but is not required for the native target.
- **Active default versions:** `php` resolves to `C:\php85\php.exe` (8.5.10), not XAMPP PHP. XAMPP Apache's loaded `php_module` uses the bundled XAMPP PHP.
- **Command-resolution evidence:** `Get-Command php` → `C:\php85\php.exe`; `C:\xampp\php\php.exe -v` → PHP 8.2.12; `C:\xampp\php\php.exe --ini` → `C:\xampp\php\php.ini`; extension checks for `PDO`, `pdo_mysql`, and `session` returned true; `httpd.exe -M` showed `php_module` and `rewrite_module`; `httpd.exe -t -f C:\xampp\apache\conf\httpd.conf` → `Syntax OK`.
- **Version planned build/test commands will use:** Explicitly invoke `C:\xampp\php\php.exe` for CLI syntax checks and PHP commands to match XAMPP's Apache runtime, e.g. `& 'C:\xampp\php\php.exe' -l '<file.php>'`.
- **Activation commands/environment:** For CLI commands, invoke `C:\xampp\php\php.exe` explicitly. To serve through XAMPP, open `C:\xampp\xampp-control.exe` and start Apache; its configured PHP module is already available. For a temporary development server, run `& 'C:\xampp\php\php.exe' -S 127.0.0.1:8000 -t 'C:\xampp\htdocs\rentease'`.
- **Missing tools:** None for PHP or Apache. XAMPP MySQL binaries exist and `pdo_mysql` is enabled, but the MySQL service was not running during preparation (port 3306 did not accept connections). Start MySQL from the XAMPP Control Panel if the implementation uses its MySQL database; the target does not have a database configured or provisioned.
- **Blockers:** None for PHP runtime implementation. Database-backed runtime tests will require the XAMPP MySQL service and a target-specific database configuration.
- **Downstream implications:** Do not rely on the global PHP command because it resolves to PHP 8.5.10. Use the explicit XAMPP binary for syntax/tests to match Apache. Keep target database configuration separate; no `.env`, source database, or credentials were copied. The target contains no application code yet.

## Upstream Artifacts Consumed

- none — no dependency artifacts provided

## Evidence Mapping

- none — no dependency artifacts provided

## Test Results

- **Command:** `& 'C:\xampp\php\php.exe' -r "echo PHP_VERSION, PHP_EOL; var_dump(extension_loaded('PDO'), extension_loaded('pdo_mysql'), extension_loaded('session'));"` — **Passed:** 1 environment check (PHP 8.2.12; all required extensions true).
- **Command:** `& 'C:\xampp\apache\bin\httpd.exe' -t -f 'C:\xampp\apache\conf\httpd.conf'` — **Passed:** 1 configuration check (`Syntax OK`).
- **Command:** Temporary PHP built-in server at `127.0.0.1:18888`, GET `/__env_probe.php` — **Passed:** 1 HTTP smoke probe (`200`, body `native-php-env-ok 8.2.12`); temporary file and server removed.
- **Passed:** 3 checks. **Failed:** 0. **Skipped:** 1 (application PHP syntax, because implementation files have not been scaffolded yet).
- **Database service:** Not available on port 3306; reported as a downstream prerequisite, not treated as an application test.
