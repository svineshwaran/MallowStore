# MallowStore — Billing & Inventory Management Software

A full-stack, reusable retail Billing & Inventory Management Software built with **Laravel 11**, **MySQL 8**, and **React 19 + Vite + Bootstrap 5**.

---

## Features

- **Dashboard:** Today / Week / Month / Year sales, profit estimate, outstanding balance, total products/customers/invoices, low-stock count, interactive 14-day sales chart, top-selling products, and recent invoices.
- **Business Profile:** Shop name, owner, mobile, email, address, GSTIN, logo upload/remove, configurable invoice prefix, invoice footer text, and default low-stock threshold. Snapshotted onto every invoice so future edits never change historical bills.
- **Products / Items & Categories:** SKU, category filter, purchase price, selling price, GST %, opening stock, current stock, low-stock threshold, unit of measurement, and automatic margin calculation.
- **Customers:** Contact & GST details, search, purchase history, total purchase amount, total paid, and computed outstanding balance.
- **POS Billing / New Invoice:** Fast product tiles, search by name/SKU, cart quantity controls, order-level discount (`%` or `₹` pro-rated across lines), exact **BCMath `HALF_UP`** GST calculations, payment methods (`Cash`, `UPI`, `Card`, `Bank Transfer`), payment status (`Paid`, `Partial`, `Unpaid`), follow-up payment recording, duplicate-submission lock, row-locked concurrency protection (`lockForUpdate()`), printable A4 invoice / PDF (`window.print()` & `/api/orders/{id}/print`), and queued email confirmation.
- **Inventory & Stock History:** Configurable low-stock alerts, manual stock adjustments (`purchase_in`, `adjustment_in`, `adjustment_out`, `return`), and complete `stock_movements` audit ledger.
- **Sales & Financial Reports:** Daily, Weekly, Monthly, Yearly (with YoY comparison), Product Sales, Customer Sales, Profit Report (`selling ex-tax − historical purchase cost`), Purchase vs Sales, Stock Valuation, Payment Collection, and Outstanding Balance — with **Print / PDF** and **Excel-ready UTF-8 CSV Export**.

---

## Technology Stack

- **Backend:** PHP 8.2+, Laravel 11, MySQL 8, Eloquent ORM, BCMath, Queue Jobs, Mailable, PHPUnit 11
- **Frontend:** React 19, Vite 8, Bootstrap 5, Axios, History-API SPA Router, responsive SVG charts (zero extra chart/router packages required)

---

## Currency & Rounding Strategy

- **Currency:** INR (`₹`)
- **Database Precision:** `DECIMAL(12, 2)` for monetary amounts, `DECIMAL(5, 2)` for tax percentages
- **Rounding:** **`HALF_UP`** to 2 decimal places using **BCMath** (`App\Support\Money`, intermediate scale `6` → final scale `2`).
- **Profit Formula:** `(line_subtotal − line_discount) − (historical_purchase_price × quantity)` (revenue is never treated as profit; tax is excluded from profit).

---

## Project Structure

```text
MallowStore/
├── app/
│   ├── Exceptions/InsufficientStockException.php
│   ├── Http/Controllers/Api/
│   │   ├── BusinessProfileController.php
│   │   ├── CustomerController.php
│   │   ├── InventoryController.php
│   │   ├── OrderController.php
│   │   ├── ProductCategoryController.php
│   │   ├── ProductController.php
│   │   └── ReportController.php
│   ├── Jobs/SendOrderConfirmationJob.php
│   ├── Mail/OrderConfirmationMail.php
│   ├── Models/ (BusinessProfile, ProductCategory, Product, Customer, Order, OrderItem, StockMovement, Payment)
│   ├── Services/ (OrderService, InventoryService, ReportService)
│   └── Support/Money.php
├── database/migrations/  (safe, additive, Schema::hasTable / hasColumn guarded)
├── resources/views/
│   ├── emails/order-confirmation.blade.php
│   └── invoices/print.blade.php
├── routes/api.php
├── tests/Feature/
│   ├── BusinessProfileApiTest.php
│   ├── CustomerApiTest.php
│   ├── OrderAndInventoryApiTest.php
│   ├── ProductApiTest.php
│   └── ReportApiTest.php
└── frontend/src/
    ├── components/ (Common, Icon, InvoiceModal, SalesChart)
    ├── layouts/MainLayout.jsx
    ├── pages/ (Dashboard, BusinessProfile, Products, Customers, Billing, Invoices, Inventory, Reports, Settings)
    ├── services/ (api, businessProfile, product, customer, order, inventory, report)
    └── utils/ (format, router)
```

---

## Setup & Commands (Ubuntu / Linux)

### 1. Backend Setup
```bash
composer install
cp .env.example .env
php artisan key:generate
```
Configure MySQL credentials in `.env` (`DB_DATABASE=mallow_store`). Create a separate `mallow_store_test` database for PHPUnit:
```bash
sudo mysql -e "CREATE DATABASE IF NOT EXISTS mallow_store_test CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;"
```

### 2. Migrations, Storage Link & Idempotent Seeder
```bash
php artisan migrate
php artisan storage:link
php artisan db:seed
```
`DatabaseSeeder` uses `firstOrCreate`, so running it repeatedly will not duplicate sample records.

### 3. Run Backend API & Queue Worker
```bash
php artisan serve
# In a second terminal:
php artisan queue:work
```
With `MAIL_MAILER=log` in `.env`, order confirmation emails are written cleanly to `storage/logs/laravel.log` without requiring SMTP credentials.

### 4. Frontend Setup
```bash
cd frontend
cp .env.example .env
npm install
npm run dev
```
Production build:
```bash
cd frontend && npm run build
```

### 5. Automated Testing
`phpunit.xml` is locked to `DB_CONNECTION=mysql` and `DB_DATABASE=mallow_store_test` (`force="true"`) so tests never touch your development database.
```bash
php artisan test
```
*Note on concurrency tests:* True multi-counter race-condition testing (two simultaneous requests locking the same row with `lockForUpdate()`) requires MySQL with two parallel connections rather than single-threaded PHPUnit requests or SQLite.

---

## Main API Endpoints

| Group | Endpoints |
| --- | --- |
| Health & Dashboard | `GET /api/health`, `GET /api/dashboard/summary` |
| Business Profile | `GET/PUT /api/business-profile`, `POST/DELETE /api/business-profile/logo` |
| Categories | `GET/POST/PUT/DELETE /api/categories` |
| Products | `GET /api/products/low-stock`, `GET/POST/PUT/DELETE /api/products` |
| Customers | `GET /api/customers/order-history?email=`, `GET /api/customers/{email}/orders`, `GET/POST/PUT/DELETE /api/customers` |
| Orders / Invoices | `GET/POST /api/orders`, `GET /api/orders/{id}`, `POST /api/orders/{id}/payments`, `GET /api/orders/{id}/print` |
| Inventory | `GET /api/inventory/low-stock?threshold=10`, `GET /api/inventory/movements`, `POST /api/inventory/adjust` |
| Reports | `GET /api/reports/{daily,weekly,monthly,yearly,product-sales,customer-sales,stock,purchase-vs-sales,profit,payments,outstanding}` |
| Export | `GET /api/reports/export/{type}` (UTF-8 CSV compatible with Excel) |

---

## Walkthrough Checklist (5–10 min Demo)

1. Architecture overview (Laravel API + Services + MySQL + React SPA).
2. Database schema (`orders` snapshots, `stock_movements`, `payments`, `business_profiles`).
3. Business Profile update & logo upload.
4. Product/Category CRUD with purchase price, selling price, GST, and opening stock log.
5. Customer CRUD, GST details, and purchase history.
6. POS billing flow: cart, discount, tax, partial payment, duplicate-line protection, insufficient-stock error.
7. Printable A4 invoice & follow-up payment settlement.
8. Inventory low-stock threshold & stock movement ledger.
9. Daily/Weekly/Monthly/Yearly & Profit reports + CSV export.
10. Queued email job (`SendOrderConfirmationJob` + `OrderConfirmationMail`) & PHPUnit test suite.
