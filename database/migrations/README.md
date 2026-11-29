# Migration runner

Schema migrations are versioned and executed automatically from `app/Database.php` during the first application boot. `migration_versions` tracks completed versions. The runner is intentionally non-destructive and does not drop user tables or data. The core schema version is `001_core`; a follow-up safe column migration is `002_account_token`. New migrations should follow the same versioned-check pattern in the database bootstrap, and should never be destructive without an explicit migration plan.
