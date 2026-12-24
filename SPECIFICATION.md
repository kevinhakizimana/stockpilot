# Master specification

# 6. PROJECT 04: STOCKPILOT

Repository: stockpilot

Product category: Inventory, Sales and Point of Sale.

## 6.1 Product objective

Build a complete inventory and commercial management platform for small and medium-sized businesses.

The application must support actual purchasing, sales, inventory movements and financial reporting.

## 6.2 User roles

- Super administrator.
- Business owner.
- General manager.
- Store manager.
- Cashier.
- Stock manager.
- Accountant.
- Auditor.

Implement granular role and permission management.

## 6.3 Business management

Implement:
- Business registration.
- Business profile.
- Logo.
- Contact information.
- Currency.
- Time zone.
- Tax configuration.
- Invoice settings.
- Business branches.
- Business users.

## 6.4 Product management

Each product must support:
- Product name.
- SKU.
- Barcode.
- Description.
- Category.
- Brand.
- Cost price.
- Selling price.
- Tax rate.
- Unit of measurement.
- Minimum stock.
- Product image.
- Active or inactive status.

Support:
- Product creation.
- Editing.
- Deletion or archiving.
- Product search.
- Category filtering.
- Bulk import.
- Bulk export.
- Barcode lookup.
- Product variants.

## 6.5 Warehouse management

Implement:
- Multiple warehouses.
- Warehouse creation.
- Warehouse editing.
- Warehouse managers.
- Warehouse addresses.
- Product stock per warehouse.
- Stock transfers.
- Transfer approval.
- Transfer history.
- Stock reconciliation.

## 6.6 Inventory engine

Implement actual inventory accounting.

Support:
- Initial stock.
- Purchase receipts.
- Sales deductions.
- Returns.
- Adjustments.
- Transfers.
- Damaged stock.
- Reserved stock.

Every stock movement must be recorded.

Maintain an auditable movement ledger.

Use database transactions to prevent inconsistent stock quantities.

Prevent negative stock unless an authorized business setting explicitly allows it.

## 6.7 Supplier management

Implement:
- Supplier registration.
- Supplier contact details.
- Supplier addresses.
- Supplier products.
- Purchase history.
- Outstanding balances.
- Supplier payment records.
- Supplier status.
- Supplier notes.

## 6.8 Purchase management

Support complete purchase workflows:

1. Create purchase order.
2. Select supplier.
3. Add products.
4. Set quantities.
5. Set purchase prices.
6. Calculate taxes.
7. Calculate totals.
8. Save draft.
9. Submit purchase order.
10. Approve or reject.
11. Receive goods.
12. Record partial deliveries.
13. Complete delivery.
14. Update stock.
15. Record supplier invoice.
16. Record payment.
17. Track outstanding balance.

Support cancellation and purchase returns.

## 6.9 Point of Sale

Build a professional POS interface optimized for rapid transactions.

Features:
- Product search.
- Barcode input.
- Product categories.
- Shopping cart.
- Quantity modification.
- Item removal.
- Discounts.
- Tax calculations.
- Customer selection.
- Cash payment.
- Other configurable payment methods.
- Partial payments.
- Multiple payment records.
- Change calculation.
- Receipt generation.
- Receipt printing.
- Transaction cancellation with permissions.

## 6.10 Sales management

Implement:
- Sales creation.
- Sales drafts.
- Sales completion.
- Sales returns.
- Refunds.
- Customer assignment.
- Invoice generation.
- Payment tracking.
- Sales history.
- Sales filtering.
- Sales details.
- Sales export.

## 6.11 Customer management

Implement:
- Customer registration.
- Contact information.
- Addresses.
- Purchase history.
- Outstanding balances.
- Customer credit settings.
- Customer activity.

## 6.12 Invoicing

Support:
- Invoice numbering.
- Invoice templates.
- Business logo.
- Customer details.
- Product details.
- Tax breakdown.
- Discounts.
- Total amounts.
- Payment status.
- PDF generation.
- Invoice email delivery.
- Invoice download.
- Invoice cancellation.
- Credit notes where appropriate.

## 6.13 Expenses and financial reporting

Implement:
- Expense categories.
- Expense records.
- Expense dates.
- Expense amounts.
- Payment methods.
- Expense attachments.
- Expense reports.

Provide:
- Revenue reports.
- Purchase reports.
- Expense reports.
- Gross profit calculations.
- Inventory valuation.
- Sales by product.
- Sales by category.
- Sales by cashier.
- Sales by branch.
- Payment summaries.
- Tax summaries.

Do not present revenue as profit.

Document the accounting assumptions.

## 6.14 Notifications

Support:
- Low stock.
- Out-of-stock products.
- Pending purchases.
- Outstanding customer payments.
- Supplier payment reminders.
- Important business events.

## 6.15 Acceptance tests

Verify:
1. Create business.
2. Create warehouse.
3. Create products.
4. Receive purchase order.
5. Verify stock increase.
6. Sell products through POS.
7. Verify stock decrease.
8. Generate receipt.
9. Register partial payment.
10. Process a return.
11. Verify inventory adjustment.
12. Generate sales report.
13. Verify profit calculations.

---
