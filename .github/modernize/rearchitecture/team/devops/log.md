## [t2] Prepared native PHP/XAMPP runtime
- Codebase/domain discoveries: XAMPP is installed under `C:\xampp`; it bundles PHP 8.2.12 with PDO MySQL/session support and Apache has PHP and rewrite modules enabled. The global `php` command instead resolves to PHP 8.5.10, so validation must use the explicit XAMPP PHP binary. MySQL binaries exist but its service is not running.
- Wrong assumptions and corrections: The system-default `php` was not the runtime Apache uses; explicit CLI path avoids version drift.
- Debugging dead-ends and what actually worked: A first inline `php -r` expression hit a parse error from mixed comma/ternary expression construction; a simpler version/extension check passed. Apache configuration syntax and an ephemeral PHP HTTP probe both passed.
- Techniques/patterns worth reusing for future tasks: Use `C:\xampp\php\php.exe` explicitly for CLI checks; probe HTTP with a temporary file only after confirming the target was absent, then remove only that file and stop the specific server process.
- Learnings consumed: []
