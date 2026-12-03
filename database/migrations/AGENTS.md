# AI Migration Guidelines

Migrations in this project are separated by database driver. `AppServiceProvider::loadDriverMigrations()` automatically loads the folder matching the active `DB_CONNECTION` driver (`sqlite`, `mysql`, `mariadb`, `sqlsrv` -> `sqlserver`).

## When Reading Migrations
- Inspect the folder matching the target driver (`sqlite/`, `mysql/`, `mariadb/`, `sqlserver/`).
- Do not assume all drivers share identical column types, foreign key syntax, or UUID handling.

## When Creating a New Migration
1. **Always create 4 versions** of every new migration—one in each folder (`sqlite/`, `mysql/`, `mariadb/`, `sqlserver/`), unless explicitly told otherwise.
2. **Keep filenames & timestamps identical** across all 4 folders so migration tracking stays consistent when switching databases.
3. **Adapt driver-specific syntax** per folder (e.g., foreign keys, `uuid()`, `json`, enum/check constraints, index lengths).
4. **Never place driver-specific migrations in the root** `database/migrations/` directory (the root is loaded for all drivers).
