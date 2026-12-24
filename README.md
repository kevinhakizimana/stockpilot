# StockPilot

An open source inventory and sales workspace by **Kevin Hakizimana**. The full product requirements are recorded in [SPECIFICATION.md](SPECIFICATION.md).

## Working alpha scope

- Session-based account registration, sign-in, sign-out, CSRF protection, and private per-user workspaces.
- SKU catalog with category, unit, reorder point, description, and unit cost.
- Stock locations with unique workspace codes.
- Transactional receipts, issues, and inter-location transfers.
- Negative stock prevention, product/location ownership checks, persisted balances, and an immutable movement ledger.
- Reorder watch, inventory value from entered unit cost, search/category filtering, and a responsive Vue 3 interface.
- Suppliers, basic purchase orders, checkout, partial payments, returns, refund records, printable receipts and gross profit reporting.

## Local setup

Requirements: PHP 8.3+, Composer 2, Node.js 22+, npm, and MySQL 8.0+ (MariaDB 10.6+ may work but is not the target database).

```powershell
composer install
Copy-Item .env.example .env
php artisan key:generate
```

Create an empty MySQL database and least-privilege database account, then set `DB_DATABASE`, `DB_USERNAME`, and `DB_PASSWORD` in `.env`. The bundled `.env.example` uses SQLite as a convenient local fallback. Then run:

```powershell
php artisan migrate
npm ci
npm run build
php artisan serve
```

Open `http://127.0.0.1:8000`, create an account, add at least one product and one stock location, then record a receipt before attempting an issue or transfer.

## Verification

```powershell
php artisan test --compact
npm run build
```

Feature tests use an in-memory SQLite database and cover login protection, registration, SKU ownership, receipt/issue ledger consistency, negative-stock rejection, and atomic transfers. MySQL-specific behavior still needs a MySQL service for final verification.

## Security notes

- Stock and location records are scoped to the authenticated account. Cross-account product/location references fail closed.
- Laravel session authentication and CSRF protection guard state-changing routes. Passwords use Laravel's supported password hashing.
- Stock changes and transfers run in a database transaction while locking the product and balance records. The ledger records each successful movement.
- Do not deploy with `APP_DEBUG=true`. Use HTTPS and a least-privilege MySQL account in production.

## Expenses

Record, edit and delete operating expenses. Filter by date and review totals by category. Amounts are stored in cents and displayed in USD.

## Scope still missing

See [IMPLEMENTATION_STATUS.md](IMPLEMENTATION_STATUS.md) for module coverage. Purchase approval and partial deliveries, full invoicing, advanced expense workflows, staff workflows, bulk import and export, and notifications remain incomplete.

## License

MIT. See [LICENSE](LICENSE).
