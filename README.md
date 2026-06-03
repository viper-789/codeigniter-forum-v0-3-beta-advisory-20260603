# Codeigniter-Forum v0.3-beta installer trusts `db_name` cookie and can create tables in an arbitrary existing database

Published: 2026-06-03

## Summary

Codeigniter-Forum v0.3-beta contains an installer vulnerability in the `tables_creation` step. The installer validates the POST parameter `db_name_cookie` but actually uses the cookie value `db_name` when selecting the target database for table creation.

As a result, if the installer is reachable and the configured database user has privileges on another existing schema, an unauthenticated attacker can cause the application to create forum tables in an unintended existing database.

## Affected version

- Project: `hedii/Codeigniter-Forum`
- Version: `v0.3-beta`
- Tag commit: `8349542aff00a6af8a17a6abad82676da35e1fe9`
- Repository: <https://github.com/hedii/Codeigniter-Forum>

## Root cause

The installer validates the POST field:

- `db_name_cookie`

but then uses:

- `$_COOKIE['db_name']`

Relevant code locations:

- `application/controllers/Install.php` (`tables_creation`)
- `application/models/Install_model.php` (`create_tables`)

The model then issues raw database-selection queries such as:

```php
$this->db->query('USE ' . $database_name);
```

followed by multiple `CREATE TABLE IF NOT EXISTS` statements.

## Security impact

This issue allows unauthorized integrity impact during installation. An attacker can cause the installer to create these application tables in an arbitrary existing database/schema accessible to the configured DB user:

- `ci_sessions`
- `forums`
- `options`
- `posts`
- `topics`
- `users`

## Reproduction summary

1. Reach the installer `tables_creation` step.
2. Send a valid POST value such as `db_name_cookie=forum`.
3. Set a different cookie value such as `db_name=mysql`.
4. The application validates the POST field but uses the cookie value instead.
5. The installer executes `USE mysql` and then creates the application tables in the `mysql` schema.

## Notes on classification

This issue is **not** a general SQL injection.

Reproduction with the real CodeIgniter `mysqli` driver showed that classic payloads such as the following fail with MySQL syntax errors:

- `v10_ok' UNION SELECT 1,2,3,4,5--`
- `v10_ok; SELECT user()`
- `v10_ok'; DROP TABLE users; --`

The security issue is an installer logic flaw / improper input validation issue that allows unauthorized database selection and schema modification during installation.

## Suggested CWE

- `CWE-20` Improper Input Validation
- `CWE-565` Reliance on Cookies without Validation and Integrity Checking

## Suggested CVE description

Codeigniter-Forum v0.3-beta allows an unauthenticated attacker to create application tables in an arbitrary existing database accessible to the configured DB user because the installer `tables_creation` step uses the `db_name` cookie instead of the validated `db_name_cookie` POST parameter.

## References

- <https://github.com/hedii/Codeigniter-Forum>
- <https://github.com/hedii/Codeigniter-Forum/tree/v0.3-beta>
- <https://github.com/hedii/Codeigniter-Forum/blob/v0.3-beta/application/controllers/Install.php#L180-L200>
- <https://github.com/hedii/Codeigniter-Forum/blob/v0.3-beta/application/models/Install_model.php#L54-L76>
