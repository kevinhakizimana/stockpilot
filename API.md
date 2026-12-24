# API overview

Current routes include GET /api/dashboard; GET /api/purchasing; GET /api/sales; GET /api/sales-report.

Requests and responses use JSON except for the tracking script where applicable. See the backend route definitions for request fields and validation.

## Expenses

Use GET /api/expenses with optional from and to dates and a page number. POST /api/expenses creates a record with description, category, amount_cents, spent_on and optional reference. PATCH and DELETE /api/expenses/{expense} update and remove a record.
