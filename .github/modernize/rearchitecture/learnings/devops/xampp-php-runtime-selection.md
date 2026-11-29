# XAMPP PHP Runtime Selection

Use the XAMPP-bundled PHP executable explicitly when validating a project served by XAMPP Apache, because the global `php` command may resolve to a different version.

## What Happened

For RentEase task t2, `C:\xampp\php\php.exe` reported PHP 8.2.12 and had PDO, `pdo_mysql`, and sessions enabled; Apache loaded the PHP and rewrite modules. The global `php` command resolved to `C:\php85\php.exe` (PHP 8.5.10). A temporary built-in-server probe using the XAMPP binary returned HTTP 200. XAMPP MySQL was installed but stopped.

## Takeaway

Run PHP CLI validation as `& 'C:\xampp\php\php.exe' ...` to keep CLI behavior aligned with Apache. Treat database service readiness separately: `pdo_mysql` can be enabled while MySQL itself is not running.

## History
- 2026-11-26 (RentEase/t2): initial
