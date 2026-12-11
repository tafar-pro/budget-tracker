# Budget Tracker

A native PHP and MySQL personal budget tracker foundation for XAMPP.

## Requirements

- PHP 8.1+ with PDO MySQL enabled
- MySQL/MariaDB and the existing `budget_tracker` schema
- Apache configured to serve this folder as `/budget-tracker`

## Configuration

The connection is centralized in `config/database.php`. Defaults target XAMPP (`127.0.0.1`, database `budget_tracker`, user `root`, empty password). You can override these with `DB_HOST`, `DB_NAME`, `DB_USER`, and `DB_PASSWORD` environment variables. Keep deployment credentials outside the web root.

## Try it locally

1. Start Apache and MySQL in the XAMPP Control Panel.
2. Open `http://localhost/budget-tracker/`.
3. Create an account. Registration creates starter categories inside a database transaction and signs you in.
4. Confirm the dashboard shows zero balances and no transactions until you add data.
5. Use the theme control to switch themes; the choice is stored in your user profile.
6. Use the sign-out icon to end the session.

Every dashboard query is scoped to the authenticated user's ID. This foundation does not include account or transaction editing yet; those modules are next.
