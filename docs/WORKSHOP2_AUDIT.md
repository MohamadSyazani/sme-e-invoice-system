# SME E-Invoice System — UTeM BITU 3923 Workshop II Comprehensive Codebase Audit

**Project:** SME E-Invoice System (`sme-invoice`) — Malaysian Hardware Retail SMEs  
**Course & Track:** UTeM BITU 3923 Workshop II (BITS), Group K07 — **Track 2 (SME 4.0 & Green Transition)**  
**Audit Mode:** Read-only inspection (no application code, routes, migrations, views, configs, or tests modified)  
**Branch & Commit Audited:** `fix/core-bugs-and-config` @ `f48a403` (preceded by `2a3aa82`)  
**Audit Date:** 2026-12-01  

> **Critical Architecture Constraint (Local MyInvois Simulator Only):**  
> As a student project without an SSM-registered business account, **no live LHDN MyInvois Sandbox API integration is possible**. All LHDN MyInvois capabilities are audited and architected as a **100% local, self-contained Laravel simulator** (`App\Contracts\MyInvoisGatewayInterface` + `App\Services\MockMyInvoisService`) backed by our own MySQL/SQLite database.  
> All **5 system modules** must remain cleanly separated across controllers, services, models, migrations, routes, and Blade views so each module is independently defensible during Workshop II evaluation.

---

## Executive Summary

| Dimension | Current State | Assessment |
| :--- | :--- | :--- |
| **Domain Split** | ~85% Hardware Retail POS / ERP vs. ~15% E-Invoicing | Strong retail foundation (*Pecah Pukal*, Cost + 8% floor lock, *Hutang* gatekeeper, GRN restock), thin LHDN compliance layer |
| **5-Module Rubric Parity** | Missing Edit/Delete/Reports across multiple modules | **P0 Rubric Blockers** in all 5 modules (missing edit flows, soft-archive vs. hard-delete issues, and missing module-level reports) |
| **Service Layer (`app/Services/`)** | Directory does not exist | All AI (Groq/Gemini), DomPDF, Telegram cURL, and mock LHDN logic live inside controllers |
| **Track 2 (SME 4.0 & Green ESG)** | Strong SME automation & AI foundations; zero explicit ESG metrics/UI | Needs a data-driven **Paperless & Green ESG Savings** widget and Chart.js visualizations |
| **Security (Ch. 5.3)** | `auth` + `OwnerAccess` RBAC, CSRF, `config/services.php` wired | **P0 gaps**: TLS verification disabled (`CURLOPT_SSL_VERIFYPEER => false`, `withoutVerifying()`), `innerHTML` LLM XSS, unvalidated `checkout()` |
| **Testing (Ch. 6)** | 4 test files (10 test methods) on SQLite `:memory:` | Hand-written DDL in `setUp()` due to migration/schema drift; zero tests for checkout, LHDN lifecycle, or financial P&L |
| **Software Licensing** | 119 Composer packages + 6 NPM dev/opt packages audited | **PASS — Zero trial, evaluation, or proprietary dependencies** |

---

## 1. 5-Module Inventory & BITS Workshop II Rubric Compliance

### Cross-Cutting Infrastructure
- **Middleware:** `App\Http\Middleware\OwnerAccess` ([`app/Http/Middleware/OwnerAccess.php`](../app/Http/Middleware/OwnerAccess.php)) enforces `Auth::check() && Auth::user()->role === 'OWNER'`, returning HTTP 403 JSON for `api/*` / JSON requests and redirecting web requests to `route('pos')` with an error flash.
- **Layouts:** [`resources/views/layouts/admin.blade.php`](../resources/views/layouts/admin.blade.php) (main authenticated shell with role-gated sidebar links & double-confirmation logout modal) and [`resources/views/layouts/app.blade.php`](../resources/views/layouts/app.blade.php) (guest shell for login).
- **Schema Drift Baseline:** [`database/schema/mysql-schema.sql`](../database/schema/mysql-schema.sql) defines `users`, `user_login_logs`, `products`, `shop_expenses`, `customers`, `orders`, `order_items`, `sessions`, `cache`, `cache_locks`, plus legacy `transactions`/`transaction_items` (later dropped by `2026_11_13_202039_upgrade_schema_for_sme_hardware_features.php`). Active migrations in [`database/migrations/`](../database/migrations/) do **not** create `users`, `user_login_logs`, `products`, or `shop_expenses`, nor `customers.telegram_chat_id`.

---

### Module 1: User Access, Security & Supplier E-Invoice Config

- **Controllers:** [`app/Http/Controllers/AuthController.php`](../app/Http/Controllers/AuthController.php), [`app/Http/Controllers/StaffController.php`](../app/Http/Controllers/StaffController.php) *(No `SupplierProfileController` exists)*
- **Middleware:** [`app/Http/Middleware/OwnerAccess.php`](../app/Http/Middleware/OwnerAccess.php)
- **Models:** [`app/Models/User.php`](../app/Models/User.php) (`#[Fillable(['name', 'username', 'password', 'role', 'status'])]`); `user_login_logs` is queried via `DB::table('user_login_logs')` (no Eloquent model); no `SupplierProfile` model.
- **Migrations / Schema:** `users` and `user_login_logs` exist only in [`database/schema/mysql-schema.sql`](../database/schema/mysql-schema.sql) (`database/migrations/completed/0001_01_01_000000_create_users_table.php` uses `email`, not `username`/`role`/`status`).
- **Views:** [`resources/views/auth/login.blade.php`](../resources/views/auth/login.blade.php), [`resources/views/staff/index.blade.php`](../resources/views/staff/index.blade.php), [`resources/views/layouts/admin.blade.php`](../resources/views/layouts/admin.blade.php), [`resources/views/layouts/app.blade.php`](../resources/views/layouts/app.blade.php). *(Supplier TIN `C2584910200` and Senawang address are hardcoded in `invoices/show.blade.php` and `invoices/pdf.blade.php`.)*
- **Routes (`routes/web.php`):**
  - Public: `GET /` (`login`), `POST /login` (`login.submit`), `POST /logout` (`logout`)
  - Owner-only (`auth` + `OwnerAccess`): `GET /staff` (`staff.index`), `POST /staff` (`staff.store`), `DELETE /staff/{id}` (`staff.destroy`)

| Rubric Criterion | Status | Current Implementation & Gaps |
| :--- | :--- | :--- |
| **(a) Data Entry (Create)** | **PARTIAL** | `StaffController::store()` creates `OWNER`/`CASHIER` users with `Hash::make()`; `AuthController::login()` inserts audit rows into `user_login_logs`. **Missing:** Supplier E-Invoice Profile creation (`supplier_profiles` table/UI for TIN, BRN, SST, MSIC `47520`, simulator controls). |
| **(b) Data Update (Edit)** | **MISSING (P0)** | No route/form to edit staff (`name`, `role`, password reset) or toggle `users.status` (`ACTIVE`/`INACTIVE`), even though `AuthController::login()` checks `$user->status !== 'ACTIVE'`. No Supplier Config edit UI. |
| **(c) Data Delete / Soft-Archive** | **FLAWED** | `StaffController::destroy()` prevents self-deletion (`(int) $id === Auth::id()`), but performs a hard `delete()`. Because `orders.user_id` and `shop_expenses.recorded_by` have non-cascading FKs to `users.id`, deleting any staff member with historical orders or expenses throws a SQL FK integrity error. Must soft-deactivate (`status = 'INACTIVE'`). |
| **(d) Calculations and/or Reports** | **P0 RUBRIC BLOCKER (MISSING)** | Only a 4-row static snippet (`$recentLogins->take(4)`) appears inside Module 5's [`dashboard.blade.php`](../resources/views/dashboard.blade.php#L486-L512). Module 1 has **no dedicated Security & Login Audit Report** (filterable by user/date/IP, login frequency KPIs, active/inactive user counts, CSV/print export) and **no Supplier MyInvois Readiness Summary**. |

---

### Module 2: Product Catalog, Tax Classification & Inventory

- **Controllers:** [`app/Http/Controllers/ProductController.php`](../app/Http/Controllers/ProductController.php) *(No `GeminiVisionService`; Gemini REST call is inline in `scan()`)*
- **Models:** [`app/Models/Product.php`](../app/Models/Product.php) (accessors `getFormattedRetailPriceAttribute()` and `getMinimumSafePriceAttribute()` = `round($supplier_cost_price * 1.08, 2)`).
- **Migrations / Schema:** Base `products` table is only in [`database/schema/mysql-schema.sql`](../database/schema/mysql-schema.sql); incremental migrations [`2026_11_04_154345_add_image_path_to_products_table.php`](../database/migrations/2026_11_04_154345_add_image_path_to_products_table.php) and [`2026_11_13_202039_upgrade_schema_for_sme_hardware_features.php`](../database/migrations/2026_11_13_202039_upgrade_schema_for_sme_hardware_features.php) add `image_path`, `bulk_unit_type`, `bulk_conversion_rate`, and `bulk_selling_price`. Missing SST tax rate/type/exemption columns.
- **Views:** [`resources/views/products/index.blade.php`](../resources/views/products/index.blade.php), [`resources/views/products/create.blade.php`](../resources/views/products/create.blade.php).
- **Routes (`routes/web.php`, all Owner-only):** `GET /products` (`products.index`), `GET /products/create` (`products.create`), `POST /products/scan` (`products.scan`), `POST /products` (`products.store`), `POST /products/{product}/archive` (`products.archive`), `POST /products/{product}/restock` (`products.restock`). *(Note: Cashiers currently have no dedicated read-only inventory screen beyond the POS catalog.)*

| Rubric Criterion | Status | Current Implementation & Gaps |
| :--- | :--- | :--- |
| **(a) Data Entry (Create)** | **PRESENT (Minor Gap)** | `ProductController::store()` creates SKUs with `unit_type`, `lhdn_class_code`, `Pecah Pukal` bulk fields, cost/retail/bulk prices, stock, threshold, and image upload; `scan()` pre-fills via Gemini Vision. **Gap:** Does not validate `retail_selling_price >= supplier_cost_price` or capture SST tax rate/exemption fields. |
| **(b) Data Update (Edit)** | **PARTIAL (P0 Gap)** | Only `ProductController::restock()` (GRN Stock-In modal) updates `stock_quantity`, `supplier_cost_price`, and optionally `retail_selling_price`. **Missing:** Full Product Edit (`GET /products/{product}/edit`, `PUT /products/{product}`) for name, SKU, category, `lhdn_class_code`, SST rate, bulk settings, low-stock threshold, image, or un-archiving. |
| **(c) Data Delete / Soft-Archive** | **PRESENT** | `ProductController::archive()` soft-archives via `status = 'ARCHIVED'`, preserving `order_items` history. **Gap:** No UI toggle to view or restore archived SKUs. |
| **(d) Calculations and/or Reports** | **P0 RUBRIC BLOCKER (Missing Report)** | **Calculations present:** `+8%` minimum floor price (`minimum_safe_price`) and GRN margin-compression check (`(currentRetail - newCost) / newCost * 100` with optional auto-bump to `newCost * 1.20`). **Missing Report:** No Inventory Valuation Report (total stock value at cost vs. retail), Low-Stock Reorder Cost Report, or LHDN Tax Classification / SST Breakdown Summary. |

---

### Module 3: Buyer Tax Directory, Self-Service E-Invoice Request Portal & Loyalty

- **Controllers:** [`app/Http/Controllers/CustomerController.php`](../app/Http/Controllers/CustomerController.php) *(No `PublicEinvoiceRequestController` or `EinvoiceRequestController`)*
- **Models:** [`app/Models/Customer.php`](../app/Models/Customer.php) (`$fillable`: `name`, `phone`, `email`, `telegram_chat_id`, `customer_type`, `credit_limit`, `current_debt`, `loyalty_points`).
- **Migrations / Schema:** [`2026_11_04_134203_create_customers_table.php`](../database/migrations/2026_11_04_134203_create_customers_table.php) + [`2026_11_13_202039_upgrade_schema_for_sme_hardware_features.php`](../database/migrations/2026_11_13_202039_upgrade_schema_for_sme_hardware_features.php). **Drift:** `telegram_chat_id` is absent from both `mysql-schema.sql` and migrations. **Missing columns:** `lhdn_tin`, `id_type` (`BRN`/`NRIC`/`PASSPORT`/`ARMY`), `id_value`, `sst_reg_no`, address/state/postcode, `status`; no `einvoice_requests` table; no seeded default `Walk-In Customer` (`ID=1`, `EI00000000010`).
- **Views:** [`resources/views/customers/index.blade.php`](../resources/views/customers/index.blade.php).
- **Routes (`routes/web.php`):**
  - Shared (`auth`): `GET /customers` (`customers.index`)
  - Owner-only (`auth` + `OwnerAccess`): `POST /customers` (`customers.store`), `POST /customers/{customer}/repay` (`customers.repay`)

| Rubric Criterion | Status | Current Implementation & Gaps |
| :--- | :--- | :--- |
| **(a) Data Entry (Create)** | **PARTIAL** | `CustomerController::store()` registers `WALK_IN`/`CONTRACTOR` with credit limit & `telegram_chat_id`, but is Owner-only (Cashiers cannot add buyers per `AGENTS.md`). **Missing:** Malaysian TIN/BRN/NRIC & address fields, and the **Public Buyer Self-Service E-Invoice Request Portal** (`/claim/{token}`). |
| **(b) Data Update (Edit)** | **PARTIAL (P0 Gap)** | `CustomerController::repayDebt()` decrements `current_debt` (validates `repayment_amount <= current_debt`); `PosController` updates `telegram_chat_id` as a checkout side-effect. **Missing:** Customer Profile Edit (`PUT /customers/{customer}`) for TIN/BRN, phone, email, tier, credit limit, and loyalty adjustment. |
| **(c) Data Delete / Soft-Archive** | **MISSING (P0)** | No delete or soft-archive route/action, and no `status` column or guard protecting the default `Walk-In Customer` seed. |
| **(d) Calculations and/or Reports** | **P0 RUBRIC BLOCKER (Missing Report)** | **Calculations present:** Per-row `availableCredit` and `usagePct` in `customers/index.blade.php`; checkout awards `floor(total_amount / 10)` loyalty points (redemption `100 pts = RM 10` is **not implemented**). **Missing Report:** No Contractor Credit Aging / Exposure Report, Buyer LHDN Tax Readiness Report, Loyalty Points Ledger, or Self-Service Claim Request Report. |

---

### Module 4: Smart POS & Local LHDN E-Invoice Engine

- **Controllers:** [`app/Http/Controllers/PosController.php`](../app/Http/Controllers/PosController.php), [`app/Http/Controllers/InvoiceController.php`](../app/Http/Controllers/InvoiceController.php) *(No `app/Services/` layer; no `MyInvoisGatewayInterface` / `MockMyInvoisService`)*
- **Models:** [`app/Models/Order.php`](../app/Models/Order.php), [`app/Models/OrderItem.php`](../app/Models/OrderItem.php).
- **Migrations / Schema:** [`2026_11_04_121427_create_orders_table.php`](../database/migrations/2026_11_04_121427_create_orders_table.php), [`2026_11_04_121439_create_order_items_table.php`](../database/migrations/2026_11_04_121439_create_order_items_table.php), [`2026_11_04_134230_add_customer_id_to_orders_table.php`](../database/migrations/2026_11_04_134230_add_customer_id_to_orders_table.php), [`2026_11_13_202039_upgrade_schema_for_sme_hardware_features.php`](../database/migrations/2026_11_13_202039_upgrade_schema_for_sme_hardware_features.php).
- **Views:** [`resources/views/pos/index.blade.php`](../resources/views/pos/index.blade.php), [`resources/views/invoices/index.blade.php`](../resources/views/invoices/index.blade.php), [`resources/views/invoices/show.blade.php`](../resources/views/invoices/show.blade.php), [`resources/views/invoices/pdf.blade.php`](../resources/views/invoices/pdf.blade.php).
- **Routes (`routes/web.php`, all `auth` shared):** `GET /pos` (`pos`), `POST /pos/checkout` (`pos.checkout`), `POST /pos/parse-ai-order` (`pos.parse.ai`), `GET /orders` (`orders.index`), `POST /orders/{id}/send-telegram` (`invoice.telegram`), `GET /invoice/{order}` (`invoice.show`).

| Rubric Criterion | Status | Current Implementation & Gaps |
| :--- | :--- | :--- |
| **(a) Data Entry (Create)** | **PRESENT (Partial E-Invoice)** | `PosController::checkout()` creates `Order` + `OrderItem` records atomically; `parseAiOrder()` uses Groq to populate cart from BM/EN text. **Missing:** Draft e-Invoice save/submit, Credit/Debit/Refund Notes (`02`/`03`/`04`), loyalty redemption, AI Project Estimator mode, auto RM 100 / B2B e-Invoice trigger, Telegram inbound pre-orders. |
| **(b) Data Update (Edit)** | **MISSING (P0)** | No Draft order/e-Invoice editing, and no `INVALID` e-Invoice correction & resubmission to `MockMyInvoisService`. |
| **(c) Data Delete / Soft-Archive** | **MISSING (P0)** | No 72-hour LHDN E-Invoice Cancellation flow (`CANCELLED` status with mandatory cancellation reason and strict post-72h lock), and no POS void workflow. |
| **(d) Calculations and/or Reports** | **PARTIAL (Compliance Upgrade Needed)** | **Implemented:** Line subtotals, `Pecah Pukal` conversion (`qty * bulk_conversion_rate`), Cost + 8% minimum price guardrail, *Hutang* credit limit check, `floor(total / 10)` loyalty award, printable Invoice / Lorry DO toggle (`invoices/show.blade.php`), DomPDF Telegram attachment. **Missing:** SST tax calculations (`subtotal`, `tax_amount`, `grand_total`), loyalty discount math, direct PDF download route, UBL 2.1 JSON/XML export, public `/verify/{uuid}` QR page, and Daily POS / E-Invoice Issuance Summary Report. |

---

### Module 5: Consolidated E-Invoice, Financial Ledger & Green ESG Analytics

- **Controllers:** [`app/Http/Controllers/DashboardController.php`](../app/Http/Controllers/DashboardController.php) *(Handles KPIs, P&L, expenses, LHDN consolidation, CSV export, and Groq insights in one controller)*
- **Models:** [`app/Models/ShopExpense.php`](../app/Models/ShopExpense.php), plus aggregations on `Order`, `OrderItem`, `Product`, `Customer`, and `user_login_logs`. *(No `ConsolidatedBatch` model)*
- **Migrations / Schema:** `shop_expenses` exists only in [`database/schema/mysql-schema.sql`](../database/schema/mysql-schema.sql); no `consolidated_batches` table.
- **Views:** [`resources/views/dashboard.blade.php`](../resources/views/dashboard.blade.php).
- **Routes (`routes/web.php`, all Owner-only):** `GET /dashboard` (`dashboard`), `GET /api/ai-insights` (`api.ai.insights`), `POST /dashboard/expenses` (`dashboard.expenses.store`), `POST /dashboard/lhdn-consolidate` (`dashboard.lhdn.consolidate`), `GET /dashboard/export-csv` (`dashboard.export.csv`).

| Rubric Criterion | Status | Current Implementation & Gaps |
| :--- | :--- | :--- |
| **(a) Data Entry (Create)** | **PRESENT** | `storeExpense()` logs operational expenses (`RENT`, `UTILITIES`, `WAGES`, `TRANSPORT_FUEL`, `MAINTENANCE`, `OTHER`); `consolidateLhdn()` batches `PENDING_CONSOLIDATION` orders. |
| **(b) Data Update (Edit)** | **MISSING (P0)** | No route/modal to edit an existing `ShopExpense` (`PUT /expenses/{expense}`); consolidation has no month/period filter (batches all pending orders indiscriminately). |
| **(c) Data Delete / Soft-Archive** | **MISSING (P0)** | No route/action to delete or archive an erroneous `ShopExpense` (`DELETE /expenses/{expense}`). |
| **(d) Calculations and/or Reports** | **PARTIAL (High-Priority Gaps)** | **Implemented:** Revenue, COGS (`SUM(quantity * recorded_cost_price)`), OpEx, Gross/Net Profit, *Hutang* totals, LHDN counts, CSV accounting export, Groq AI insights. **Gaps:** (1) P&L does not exclude `CANCELLED`/`INVALID` orders or subtract `tax_amount`; (2) **Zero Chart.js graphs** exist (Chart.js CDN is not loaded anywhere); (3) No monthly Consolidated E-Invoice batch history or UBL 2.1 export; (4) No Track 2 **Green ESG & Paperless Savings** analytics widget. |

---

## 2. Hardware POS vs. Local MyInvois Simulator Gap Analysis

### 2.1 Quantitative Scope Breakdown (~85% Hardware POS vs. ~15% E-Invoicing)

- **~85% Generic Hardware Retail POS / ERP:** Authentication & staff accounts, *Pecah Pukal* bulk/loose conversions, GRN restock with margin-compression protection, Cost + 8% minimum price guardrail, contractor *Hutang* credit-limit gatekeeper & repayments, Lorry Delivery Order (unpriced DO toggle), BM/EN Groq AI cart parser, Gemini Vision SKU scanner, and operating expense P&L.
- **~15% E-Invoicing Functionality (Currently Implemented):**
  1. Checkout toggle `invoice_type` (`STANDARD_RECEIPT` vs. `LHDN_EINVOICE`) generating a single mock string `'UIN-MY-'.strtoupper(uniqid())` in [`PosController.php:180-181`](../app/Http/Controllers/PosController.php#L180-L181).
  2. Static `lhdn_class_code` (`022`) stored on `products` and printed on invoices.
  3. One-click `DashboardController::consolidateLhdn()` updating all `PENDING_CONSOLIDATION` orders to `CONSOLIDATED` under `'UIN-CONSOL-' . now()->format('Ym') . '-' ...` ([`DashboardController.php:91-112`](../app/Http/Controllers/DashboardController.php#L91-L112)).
  4. DomPDF invoice rendering ([`invoices/pdf.blade.php`](../resources/views/invoices/pdf.blade.php)) dispatched via Telegram `sendDocument`.

### 2.2 Audit of Existing E-Invoice, PDF, Telegram & AI Implementations

1. **Mock LHDN (`PosController.php:180-195`, `DashboardController.php:91-112`):**
   - No `MyInvoisGatewayInterface` or `MockMyInvoisService` abstraction.
   - No `lhdn_uuid` (UUIDv4), `lhdn_long_id`, `lhdn_validated_at`, `lhdn_errors`, `lhdn_cancelled_at`, or `cancellation_reason`.
   - No server-side validation rules (TIN/BRN, buyer address, item classification, SST consistency) and no demo error simulation toggle.
2. **PDF Generation (`PosController.php:333-336`, `invoices/pdf.blade.php`):**
   - DomPDF (`barryvdh/laravel-dompdf` ^3.1) is only invoked inside `dispatchTelegramInvoice()`; **there is no direct browser PDF download route**.
   - Writes to non-unique `storage_path("app/E-Invoice_{$invoiceNo}.pdf")` (risks concurrent collision; does not use `tempnam()` or stream directly).
   - Hardcodes supplier header (`SME Hardware Hub`, `LHDN TIN: C2584910200`, `SST Reg: N/A`); omits QR code, UBL UUID/Long ID, validation timestamp, buyer TIN/BRN, and SST tax breakdown.
3. **Telegram Dispatch (`PosController.php:261-370`):**
   - Executed **synchronously** inside `checkout()` after `DB::commit()` using raw cURL with `CURLOPT_SSL_VERIFYPEER => false` ([line 352](../app/Http/Controllers/PosController.php#L352)).
   - Silently swallows exceptions (`catch (\Exception $e) { return false; }`, [line 367-369](../app/Http/Controllers/PosController.php#L367-L369)).
   - **No database audit columns** record `telegram_status`, `telegram_dispatched_at`, or `telegram_dispatch_count` on `orders` (those columns only existed on the dropped `transactions` table).
   - No inbound Telegram webhook (`DRAFT_REMOTE`) exists.
4. **Groq & Gemini AI Parsers:**
   - **POS Parser (`PosController::parseAiOrder`, lines 24-140):** Uses Groq (`openai/gpt-oss-20b`) via raw cURL (`CURLOPT_SSL_VERIFYPEER => false`, line 83) with strict BM/EN catalog matching returning `{items, unmatched}`. Works cleanly for direct orders, but has no AI Project Estimator mode and resides directly in the controller.
   - **Dashboard AI Insights (`DashboardController::generateAiInsights`, lines 164-339):** Uses Groq (`openai/gpt-oss-20b`) via raw cURL (`CURLOPT_SSL_VERIFYPEER => false`, line 293) and prompts the LLM to output raw HTML injected via `container.innerHTML = data.insights` ([`dashboard.blade.php:580`](../resources/views/dashboard.blade.php#L580)) — a stored/reflected XSS risk.
   - **Vision Scanner (`ProductController::scan`, lines 32-82):** Calls Gemini REST v1 (`gemini-2.5-flash`) via `Http::withoutVerifying()` ([line 66](../app/Http/Controllers/ProductController.php#L66)), ignoring the installed `google-gemini-php/client` (`^2.8`) dependency. Extracts `name`, `category`, `sku`, `unit_type`, but does not suggest `lhdn_class_code` or SST applicability, and leaks Google error details + model lists on failure ([lines 76-81](../app/Http/Controllers/ProductController.php#L76-L81)).

### 2.3 Local MyInvois Simulator Gap Matrix (7 Required Capabilities)

| # | Target Local Simulator Capability | Current State | Required Local Implementation |
| :-: | :--- | :--- | :--- |
| **1** | **Supplier Tax Profile & Simulator Controls** | Hardcoded TIN `C2584910200` & `SST Reg: N/A` in Blade views | `supplier_profiles` table + `SupplierProfileController` storing Company Name, TIN, BRN, SST Reg No., **MSIC `47520`**, Business Activity, Address/State/Phone, Default SST Rate (`0%`/`6%`/`8%`), Auto E-Invoice Threshold (`RM 100.00`), and **`simulate_validation_error` + `simulated_error_code` demo toggles**. |
| **2** | **Product LHDN Classification & SST Fields** | `products.lhdn_class_code` defaults to `'022'`; no SST columns | Add `sst_type` (`NONE`/`SALES_TAX`/`EXEMPT`), `sst_rate` (decimal 5,2), and `sst_exemption_reason`; provide curated LHDN classification picker (`022` Others, `004` Consolidated, hardware/building codes) in Product Create & Edit. |
| **3** | **Buyer Malaysian TIN/BRN Validation & Self-Service Portal** | `customers` has only `name`, `phone`, `email`, `telegram_chat_id`, `customer_type`, `credit_limit`, `current_debt`, `loyalty_points` | Add `lhdn_tin`, `id_type` (`BRN`/`NRIC`/`PASSPORT`/`ARMY`), `id_value`, `sst_reg_no`, `address_line`, `postcode`, `city`, `state_code`, `status`. Enforce Malaysian TIN regex (`C`/`IG`/`EI00000000010`) & BRN (12 digits) / NRIC (12 digits) via `MalaysianTaxIdValidator`. Build **Public Self-Service E-Invoice Request Portal** (`/claim/{token}` QR on POS receipt) storing requests in `einvoice_requests` for buyer TIN submission -> validated individual e-Invoice. |
| **4** | **Full E-Invoice Lifecycle (`Draft` → `Valid` / `Invalid` → `Cancelled` 72h Lock)** | Only `VALIDATED` or `PENDING_CONSOLIDATION` at checkout | Implement `MyInvoisGatewayInterface` + `MockMyInvoisService` supporting: `DRAFT` -> `SUBMITTED` -> `VALID` (UUIDv4, Long ID, `lhdn_validated_at`, `qr_verification_url`) or `INVALID` (`lhdn_errors` JSON when rules fail or simulator error toggle is ON) -> `CANCELLED` (`lhdn_cancelled_at`, mandatory `cancellation_reason`, **strictly rejected if `now() > lhdn_validated_at + 72 hours`**). |
| **5** | **Credit Note (`02`), Debit Note (`03`) & Refund Note (`04`)** | None | Add `document_type_code` (`01` Invoice, `02` Credit Note, `03` Debit Note, `04` Refund Note), `original_order_id`, and `original_lhdn_uuid` on `orders`; build `AdjustmentNoteService` + `AdjustmentNoteController` to issue notes linked to a `VALID` parent invoice UUID, restoring stock / adjusting *Hutang* on Credit/Refund Notes and validating through `MockMyInvoisService`. |
| **6** | **UBL 2.1 JSON/XML Export & Public `/verify/{uuid}` QR Page** | No UBL export, no QR image, no public verify route | Build `UblBuilderService` generating LHDN MyInvois-structured UBL 2.1 JSON and XML (`GET /invoice/{order}/ubl?format=json\|xml`); embed QR code (`chillerlan/php-qrcode` or SVG) in `invoices/show.blade.php` & `invoices/pdf.blade.php` pointing to public `GET /verify/{uuid}` (`PublicVerificationController`) displaying status, UUID, supplier/buyer masked metadata, and totals. |
| **7** | **Monthly Consolidated E-Invoice Batcher (`EI00000000010` / `004`)** | `consolidateLhdn()` bulk-updates all pending orders with one string | Create `consolidated_batches` table + `ConsolidatedEinvoiceService` grouping eligible un-invoiced `STANDARD_RECEIPT` orders by `YYYY-MM` (excluding `CANCELLED`, `INVALID`, and orders already claimed individually via self-service portal), generating a single Consolidated E-Invoice UUID under General Public TIN `EI00000000010` and Classification Code `004`, with batch UBL 2.1 export. |

---

## 3. Track 2 (SME 4.0 & Green Transition) Readiness

### 3.1 Alignment Across Track 2 Pillars

| Track 2 Pillar | Current Evidence | Readiness | Gaps to Close |
| :--- | :--- | :---: | :--- |
| **SME Automation** | Atomic `DB::transaction` + `lockForUpdate()` checkout, *Pecah Pukal* bulk conversion, Cost + 8% margin lock, *Hutang* gatekeeper, GRN auto-reprice, Lorry DO toggle | **Strong** | Add loyalty redemption, Draft/Claim automation, and auto RM 100 / B2B e-Invoice trigger |
| **e-Invoicing** | Basic `lhdn_status` + `lhdn_uin` + bulk consolidation | **Weak (~15%)** | Deliver full 7-capability Local MyInvois Simulator (Section 2.3) |
| **AI for Operations & Finance** | Groq `openai/gpt-oss-20b` BM/EN POS parser; Groq 3-card predictive stock/contractor insights; Gemini `gemini-2.5-flash` Vision SKU scanner | **Good** | Extract to `app/Services/`, return safe JSON (no `innerHTML` XSS), add AI Project Estimator mode |
| **Green Tech / ESG / Cost Reduction** | Digital Telegram PDF dispatch & Lorry DO view exist functionally | **Low (Implicit Only)** | Zero ESG calculations, zero paperless telemetry columns, zero dashboard ESG widgets or fuel/cost metrics |

### 3.2 Exact Database Columns & Formulas for the Paperless & Green ESG Savings Widget

#### (A) Existing DB Columns Usable Immediately (Zero Migration Required)
1. **Paperless Invoice / DO Count:** `orders` rows where `lhdn_status IN ('VALIDATED', 'CONSOLIDATED')` or `orders` where `customer_id` joins `customers` with `telegram_chat_id IS NOT NULL`.
2. **Saved Lorry DO Copies:** `orders` rows where `delivery_type = 'SITE_DELIVERY'` (each site delivery traditionally prints an extra 2–3 ply NCR delivery order).
3. **Consolidated Receipt Paper Reduction:** `orders` rows with `lhdn_status = 'CONSOLIDATED'` (bulk-submitted into 1 monthly UBL batch instead of per-transaction paper filing).
4. **Delivery Fuel Cost Baseline:** `shop_expenses` rows where `category = 'TRANSPORT_FUEL'` (track RM spent on lorry fuel vs. total `SITE_DELIVERY` orders to show RM fuel per delivery).

#### (B) Recommended Additive Telemetry Columns (Low-Risk Migration)
- On `orders`: `is_paperless` (`boolean`, default `true` when dispatched digitally or claimed online), `telegram_dispatched_at` (`timestamp nullable`), `telegram_dispatch_count` (`unsignedInteger`, default `0`), `pdf_download_count` (`unsignedInteger`, default `0`).
- On `einvoice_requests` & `consolidated_batches`: counts of self-service digital claims and monthly consolidated receipts.

#### (C) Transparent Calculation Formulas (Externalized in `config/esg.php`)
- **Paper Sheets Saved:**  
  `sheets_saved = (paperless_counter_orders * 2) + (paperless_site_delivery_orders * 3)`  
  *(2 A4/NCR sheets per counter sale: customer copy + accounting archive copy; 3 sheets per site delivery: customer + accounting + lorry DO).*
- **Printing Cost Saved (RM):**  
  `rm_saved = round(sheets_saved * 0.20, 2)` *(RM 0.20/sheet benchmark covering A4/NCR paper + laser/thermal toner).*
- **Estimated CO2 Avoided (kg CO2e):**  
  `co2_kg_avoided = round(sheets_saved * 0.00464, 3)` *(standard 80gsm virgin A4 lifecycle emission factor ≈ 4.64 g CO2e per sheet; equivalent trees preserved = `sheets_saved / 8333`).*

---

## 4. Final Report & Showcase Technical Readiness

### 4.1 Security Characteristics (Chapter 5.3)

**Verified Security Controls Currently in Place:**
- **Authentication & Account Status:** `Auth::attempt()` with bcrypt hashing (`users.password`) and `ACTIVE` status gate ([`AuthController.php:24-30`](../app/Http/Controllers/AuthController.php#L24-L30)), `session()->regenerate()` on login, `session()->invalidate()` + `regenerateToken()` on logout, and login audit trail (`user_login_logs`).
- **RBAC Middleware:** `OwnerAccess` separates `OWNER` routes from shared `CASHIER` routes and returns JSON `403` for `api/*` / JSON expectations ([`OwnerAccess.php:14-25`](../app/Http/Middleware/OwnerAccess.php#L14-L25)).
- **CSRF & Concurrency Integrity:** All Blade forms include `@csrf`; `PosController::checkout()` wraps stock/credit/order writes in `DB::beginTransaction()` with `lockForUpdate()` ([`PosController.php:162-259`](../app/Http/Controllers/PosController.php#L162-L259)) and re-enforces the Cost + 8% margin floor and *Hutang* limit server-side.
- **Secret Handling:** Verified **zero** `env()` calls in `app/`, `resources/views/`, or `routes/`; all API keys and Telegram tokens are read via `config/services.php` ([`config/services.php:38-49`](../config/services.php#L38-L49)) and `.env` is gitignored.

**Unprotected Routes Check:**
- Confirmed in [`routes/web.php`](../routes/web.php): **only** `GET /`, `POST /login`, `POST /logout` (plus Laravel health route `/up` in `bootstrap/app.php`) sit outside `auth`. Zero business routes are exposed without authentication.
- *Future Public Routes (`/verify/{uuid}`, `/claim/{token}`):* Must use unguessable UUIDv4/64-char random tokens, rate-limiting (`throttle:30,1`), and masked buyer PII (no full NRIC/address dump on public pages).

**Security Vulnerabilities & Reliability Gaps to Remediate (P0):**
1. **Disabled TLS Certificate Verification:** `CURLOPT_SSL_VERIFYPEER => false` in [`PosController.php:83,352`](../app/Http/Controllers/PosController.php#L83) and [`DashboardController.php:293`](../app/Http/Controllers/DashboardController.php#L293); `Http::withoutVerifying()` in [`ProductController.php:66,76`](../app/Http/Controllers/ProductController.php#L66). Must verify TLS by default (and use a configurable CA bundle only if needed on local Windows PHP).
2. **DOM XSS via `innerHTML`:** [`dashboard.blade.php:580`](../resources/views/dashboard.blade.php#L580) injects raw Groq HTML via `container.innerHTML = data.insights`; [`pos/index.blade.php:477,899`](../resources/views/pos/index.blade.php#L477) interpolates `data.unmatched` into `innerHTML`. Replace with structured JSON + `textContent`/DOM node creation.
3. **Missing Request Validation on Checkout & Telegram:** [`PosController::checkout()`](../app/Http/Controllers/PosController.php#L142-L156) reads `$request->input()` without `$request->validate()` (no JSON structure check on `cart_data` or enum validation on `payment_status`/`payment_method`/`delivery_type`/`invoice_type`).
4. **Missing Login Rate Limiting:** `POST /login` has no `throttle` middleware against brute-force attempts.
5. **Missing Resource Authorization on Shared Order Routes:** Any authenticated `CASHIER` can call `POST /orders/{id}/send-telegram` for any order and overwrite `customer->telegram_chat_id` ([`PosController.php:291-293`](../app/Http/Controllers/PosController.php#L291-L293)).
6. **Silent Exception Swallowing & Temp File Collision:** [`PosController.php:335,367-369`](../app/Http/Controllers/PosController.php#L335) uses a fixed temp PDF path and swallows exceptions without `Log::error()`.
7. **Diagnostic API Error Exposure:** [`ProductController.php:76-81`](../app/Http/Controllers/ProductController.php#L76-L81) fetches and flashes all available Gemini model IDs to the UI on API failure.

### 4.2 System Testing Readiness (Chapter 6)

- **PHPUnit Configuration:** [`phpunit.xml`](../phpunit.xml) safely targets `DB_CONNECTION=sqlite` and `DB_DATABASE=:memory:`, protecting the shared Aiven Cloud MySQL database.
- **Current Test Inventory (4 files, 10 test methods):**
  1. [`tests/Unit/ExampleTest.php`](../tests/Unit/ExampleTest.php) (1 trivial assertion)
  2. [`tests/Feature/ExampleTest.php`](../tests/Feature/ExampleTest.php) (`GET /` returns 200)
  3. [`tests/Feature/StaffRouteAccessTest.php`](../tests/Feature/StaffRouteAccessTest.php) (3 tests: guest redirect, cashier blocked from `/staff`, owner staff CRUD + self-delete guard)
  4. [`tests/Feature/OwnerAccessAndConfigTest.php`](../tests/Feature/OwnerAccessAndConfigTest.php) (5 tests: `OwnerAccess` 403/redirect, `config/services.php` wiring, `User::$fillable`, `invoices.pdf`/`show` rendering & Telegram chat ID non-leakage, dashboard/customers/POS UI guards)
- **Critical Test Infrastructure Gap:** `RefreshDatabase` cannot be used because `database/migrations/` cannot build `users`, `user_login_logs`, `products`, `shop_expenses`, or `customers.telegram_chat_id` from scratch. Both feature tests currently duplicate raw `Schema::create(...)` DDL in `setUp()`.
- **Environment Observation During Audit:** In the Windows sandbox environment, running `php vendor/bin/phpunit` exited with `Cannot open bootstrap script ".../vendor/autoload.php"` because PHP's `is_readable()` returned `false` under sandbox ACLs (`file_exists()` returned `true`). Run `php artisan test` on the developer host terminal to execute the suite.
- **Missing Feature & Unit Tests Needed for Workshop II:**
  - `AuthAndAuditTest`: active/inactive login check, `user_login_logs` insertion, login throttling, staff soft-deactivation.
  - `SupplierProfileTest`: Owner CRUD for supplier TIN/BRN/SST/MSIC and simulator toggle.
  - `ProductManagementTest`: SKU create/edit/archive/restore, `retail >= cost` rule, GRN margin alert & auto-bump, `Http::fake()` Gemini scan.
  - `CustomerAndPortalTest`: Malaysian TIN/BRN validation, customer edit/archive, loyalty point earn & `100 pts = RM 10` redemption, public `/claim/{token}` submission & claim approval.
  - `PosCheckoutTest`: *Pecah Pukal* stock deduction, Cost + 8% floor rejection, *Hutang* credit limit block, validation rules, `Http::fake()` Groq order parse.
  - `MyInvoisSimulatorTest`: `DRAFT` -> `VALID` (UUIDv4 + timestamp) / `INVALID` (when error toggle ON), 72-hour cancellation lock (`<= 72h` succeeds, `> 72h` blocked with 422), Credit/Debit/Refund notes (`02`/`03`/`04`), UBL 2.1 JSON/XML structure, public `/verify/{uuid}`.
  - `ConsolidationAndLedgerTest`: Monthly batcher (`EI00000000010` / `004`) idempotency & exclusion of cancelled/claimed orders, Expense edit/delete, P&L excluding `CANCELLED` and `tax_amount`, ESG widget calculations.

### 4.3 Licensing Compliance (Zero Trial / Evaluation Software)

Audited [`composer.json`](../composer.json), [`composer.lock`](../composer.lock) (119 total resolved packages), [`package.json`](../package.json), and Blade CDN includes:

| Layer | Package / Asset | Version | License | Status |
| :--- | :--- | :--- | :--- | :---: |
| **Composer Runtime** | `laravel/framework` | `v13.44.1` | MIT | Open Source |
| **Composer Runtime** | `barryvdh/laravel-dompdf` | `v3.1.2` | MIT | Open Source |
| **Composer Runtime** | `google-gemini-php/client` | `2.8.0` | MIT | Open Source |
| **Composer Runtime** | `laravel/tinker` | `v3.2.0` | MIT | Open Source |
| **Composer Dev** | `fakerphp/faker`, `laravel/pail`, `laravel/pao`, `laravel/pint`, `nunomaduro/collision` | `v1.24.1`–`v8.9.6` | MIT | Open Source |
| **Composer Dev** | `mockery/mockery`, `phpunit/phpunit` | `1.6.15`, `12.5.45` | BSD-3-Clause | Open Source |
| **Composer Transitive (119 total)** | 84 MIT, 29 BSD-3-Clause, 3 LGPL (`dompdf/*`), 2 BSD-3-Clause/GPL (`nette/*`), 1 Apache-2.0 (`phpoption/phpoption`) | Lock verified | Permissive / Weak-Copyleft OSS | **0 Trial / Proprietary** |
| **NPM (`package.json`)** | `vite` (`^8.0.0`), `tailwindcss` (`^4.0.0`), `@tailwindcss/vite`, `laravel-vite-plugin`, `concurrently`, `@laravel/multiplex` | `package.json` | MIT *(Note: `node_modules` & `package-lock.json` absent)* | Open Source |
| **Frontend CDNs** | Bootstrap `5.3.0`/`5.3.2`, Bootstrap Icons `1.11.1`, `Plus Jakarta Sans` | CDN | MIT / SIL OFL 1.1 | Open Source |
| **Planned Additions** | Chart.js (CDN), `chillerlan/php-qrcode` (Composer) | Planned | MIT | Open Source |

**Verdict:** **100% compliant** — zero trial, evaluation, or commercial-only licenses present.

### 4.4 Documentation Drift Flagged

1. [`docs/ARCHITECTURE.md`](../docs/ARCHITECTURE.md#L115): Claims `GROQ_API_KEY`, `GEMINI_API_KEY`, `TELEGRAM_BOT_TOKEN`, and `TELEGRAM_CHAT_ID` are read via direct `env()` calls and `config/services.php` is unconfigured — **outdated** (already fixed in `2a3aa82`; `config/services.php` is wired and controllers use `config('services.*')`).
2. [`docs/ARCHITECTURE.md`](../docs/ARCHITECTURE.md#L91): Flow 4.3 still cites `env('TELEGRAM_CHAT_ID')` instead of `config('services.telegram.default_chat_id')`.
3. [`docs/ARCHITECTURE.md`](../docs/ARCHITECTURE.md#L117): Claims `App\Models\User` lists `email` in `#[Fillable]` instead of `username`/`role`/`status` — **outdated** (already fixed in [`app/Models/User.php:13`](../app/Models/User.php#L13)).
4. [`docs/ARCHITECTURE.md`](../docs/ARCHITECTURE.md#L13): Summarizes `OwnerAccess` as redirecting non-owners, omitting the `403` JSON branch added for `api/*` / JSON requests.
5. [`GEMINI.md`](../GEMINI.md#L48-L67): Structure tree lists `app/Services/`, and tech stack claims `google-gemini-php/client` powers POS parsing/restock advisor and Chart.js CDN is used — **inaccurate** (`app/Services/` does not exist, Groq via raw cURL powers POS & Dashboard AI, Gemini uses `Http::post()`, and Chart.js is not loaded).
6. [`GEMINI.md`](../GEMINI.md#L40): Claims Vite + Tailwind CSS are used in frontend; all Blade views use Bootstrap 5 CDN without `@vite`.
7. [`AGENTS.md`](../AGENTS.md#L21-L72): References `transactions`/`transaction_items` tables (dropped by migration `2026_11_13_202039`) and `products.image_url` (views/controller use `image_path`).
8. [`README.md`](../README.md#L33-L49): Claims Laravel 11 and `gemini-1.5-flash` (actual: Laravel `13.44.1`, `gemini-2.5-flash` + Groq `openai/gpt-oss-20b`), and onboarding instructions truncate abruptly at line 49.
9. [`database/factories/UserFactory.php`](../database/factories/UserFactory.php#L25-L34) and [`database/seeders/DatabaseSeeder.php`](../database/seeders/DatabaseSeeder.php#L20-L23): Reference non-existent `users.email` and `email_verified_at` columns.

---

## 5. Ordered Build Roadmap (P0 / P1 / P2)

> Every milestone below is scoped to keep `php artisan test` green on SQLite `:memory:` and preserve strict 5-module separation across controllers, services, and views.

### Milestone 0 (P0) — Foundation, Schema Parity, Service Extraction & Security Hardening
- **Migrations (Additive & `RefreshDatabase`-safe):**
  - Create baseline-if-not-exists migrations (`if (!Schema::hasTable(...))` so shared Aiven MySQL is untouched while SQLite `:memory:` builds cleanly) for `users`, `user_login_logs`, `products`, `shop_expenses`, and additive `customers.telegram_chat_id`.
  - Update `UserFactory.php` and `DatabaseSeeder.php` to match `username`/`role`/`status` and seed default `Walk-In Customer` (`ID=1`, `EI00000000010`).
- **Services (`app/Services/`):**
  - `AiOrderParserService` (extract Groq POS parser; remove `CURLOPT_SSL_VERIFYPEER => false`)
  - `AiInsightsService` (extract Groq dashboard insights; return structured JSON instead of raw HTML)
  - `GeminiVisionService` (extract Gemini scan; remove `Http::withoutVerifying()`, sanitize errors)
  - `TelegramDispatchService` (extract PDF/Telegram delivery; unique `tempnam()` path, structured logging, remove `CURLOPT_SSL_VERIFYPEER => false`)
- **Requests & Routes:** Create `CheckoutRequest` (`$request->validate()`), add `throttle:10,1` on `POST /login`.
- **Views:** Replace `innerHTML` LLM injections in `dashboard.blade.php` and `pos/index.blade.php` with safe DOM construction.
- **PHPUnit Tests:** Convert test `setUp()` to `RefreshDatabase`; add `AuthAndAuditTest` and `SecurityHardeningTest`.

### Milestone 1 (P0) — Module 1 & Module 2 Rubric Completion
- **Migrations:**
  - `create_supplier_profiles_table` (`company_name`, `lhdn_tin`, `brn_ssm`, `sst_reg_no`, `msic_code` default `'47520'`, `business_activity`, `address`, `postcode`, `city`, `state_code`, `phone`, `email`, `default_sst_rate`, `einvoice_auto_threshold`, `simulate_validation_error`, `simulated_error_code`).
  - `add_sst_fields_to_products_table` (`sst_type`, `sst_rate`, `sst_exemption_reason`).
- **Models & Controllers:**
  - `SupplierProfile`, `UserLoginLog`
  - `SupplierProfileController` (`edit`, `update` — Module 1)
  - `StaffController` (`update`, `toggleStatus`, `auditReport` — replace hard `delete()` with soft `INACTIVE` deactivation)
  - `ProductController` (`edit`, `update`, `restore`, `report`; enforce `retail_selling_price >= supplier_cost_price`)
- **Routes & Views:**
  - Module 1: `/staff/{user}` (`PUT`), `/staff/{user}/toggle-status` (`PATCH`), `/staff/audit-report` (`GET`), `/settings/supplier` (`GET`/`PUT`) -> `staff/audit.blade.php`, `settings/supplier.blade.php`, edit modal in `staff/index.blade.php`.
  - Module 2: `/products/{product}/edit`, `/products/{product}` (`PUT`), `/products/{product}/restore` (`POST`), `/products/report` (`GET`) -> `products/edit.blade.php`, `products/report.blade.php`.
- **PHPUnit Tests:** `SupplierProfileTest`, `StaffManagementAndAuditTest`, `ProductCrudAndReportTest`.

### Milestone 2 (P0) — Module 3 Buyer Tax Profile, CRUD, Loyalty Redemption & Report
- **Migrations:**
  - `add_lhdn_tax_profile_to_customers_table` (`lhdn_tin`, `id_type`, `id_value`, `sst_reg_no`, `address_line`, `postcode`, `city`, `state_code`, `status`).
  - `add_loyalty_and_tax_totals_to_orders_table` (`subtotal`, `discount_amount`, `points_earned`, `points_redeemed`, `tax_amount`).
- **Services & Validators:** `MalaysianTaxIdValidator` (TIN/BRN/NRIC rules), `LoyaltyService` (`floor(subtotal / 10)` earn; `100 pts = RM 10.00` redeem).
- **Controllers, Routes & Views:**
  - `CustomerController` (`store`, `edit`, `update`, `archive`, `report`; allow `CASHIER` to create/edit walk-in/contractor buyers while keeping `repayDebt` Owner-gated).
  - Routes: `/customers/{customer}` (`PUT`), `/customers/{customer}/archive` (`POST`), `/customers/report` (`GET`).
  - Views: edit modal/page & tax profile fields in `customers/index.blade.php`, `customers/report.blade.php`, loyalty redemption toggle in `pos/index.blade.php`.
- **PHPUnit Tests:** `CustomerTaxValidationAndCrudTest`, `LoyaltyRedemptionTest`.

### Milestone 3 (P0) — Module 4 Local MyInvois Simulator, Lifecycle, UBL 2.1 & QR Verification
- **Packages:** Install `chillerlan/php-qrcode` (MIT) via Composer for local SVG/PNG QR generation.
- **Migrations:**
  - `add_myinvois_lifecycle_to_orders_table` (`document_type_code` default `'01'`, `lhdn_uuid`, `lhdn_long_id`, `lhdn_validated_at`, `lhdn_cancelled_at`, `cancellation_reason`, `lhdn_errors`, `claim_token`, `is_paperless`, `telegram_dispatched_at`, `telegram_dispatch_count`, `pdf_download_count`).
  - `add_tax_fields_to_order_items_table` (`lhdn_class_code`, `sst_rate`, `tax_amount`).
- **Contracts & Services:**
  - `App\Contracts\MyInvoisGatewayInterface` (`submitDocument`, `cancelDocument`, `validatePayload`)
  - `App\Services\MockMyInvoisService` (bound in `AppServiceProvider`; implements `DRAFT` -> `VALID`/`INVALID` with simulator error toggle, and strict `<= 72h` cancellation enforcement)
  - `App\Services\UblBuilderService` (UBL 2.1 JSON & XML serializer)
  - `App\Services\CheckoutService` (orchestrates atomic POS checkout, SST, loyalty, auto RM 100 / B2B e-Invoice trigger)
  - `App\Services\InvoicePdfService` (renders & streams downloadable PDF with QR code)
- **Controllers, Routes & Views:**
  - `PosController` (draft save/submit + `CheckoutService`), `InvoiceController` (`show`, `downloadPdf`, `downloadUbl`, `resubmit`, `cancel`, `dailyReport`), `PublicVerificationController` (`show` at `GET /verify/{uuid}`).
  - Views: updated `invoices/show.blade.php`, `invoices/pdf.blade.php` (supplier TIN/BRN/SST, buyer TIN/BRN, SST totals, QR code, UUID/Long ID), `invoices/verify.blade.php`, `invoices/report.blade.php`.
- **PHPUnit Tests:** `MockMyInvoisLifecycleTest` (including 72-hour boundary & error simulation), `UblExportAndQrVerifyTest`, `PosCheckoutComplianceTest`.

### Milestone 4 (P1) — Credit/Debit/Refund Notes, Buyer Self-Service Portal & Monthly Consolidation
- **Migrations:**
  - `add_adjustment_links_to_orders_table` (`original_order_id`, `original_lhdn_uuid`, `adjustment_reason`).
  - `create_einvoice_requests_table` (`order_id`, `claim_token`, `buyer_name`, `buyer_tin`, `id_type`, `id_value`, `buyer_email`, `buyer_phone`, `buyer_address`, `status`, `processed_by`, `processed_at`).
  - `create_consolidated_batches_table` (`batch_period`, `batch_uin`, `lhdn_uuid`, `buyer_tin` = `'EI00000000010'`, `classification_code` = `'004'`, `receipt_count`, `total_subtotal`, `total_tax`, `total_grand`, `status`, `submitted_by`, `submitted_at`), plus `orders.consolidated_batch_id`.
- **Services & Controllers:**
  - `AdjustmentNoteService` + `AdjustmentNoteController` (Module 4: `02` Credit, `03` Debit, `04` Refund notes)
  - `PublicEinvoiceRequestController` (`GET /claim/{token}`, `POST /claim/{token}` — Module 3 public portal) & `EinvoiceRequestController` (staff review/approve -> triggers `MockMyInvoisService`)
  - `ConsolidatedEinvoiceService` + `ConsolidatedEinvoiceController` (Module 5: monthly period batching, UBL 2.1 export, batch history)
- **Views:** `invoices/adjustment-create.blade.php`, `portal/claim.blade.php`, `customers/einvoice-requests.blade.php`, `consolidation/index.blade.php`.
- **PHPUnit Tests:** `AdjustmentNotesTest`, `SelfServiceEinvoicePortalTest`, `MonthlyConsolidationBatchTest`.

### Milestone 5 (P1 / P2) — Module 5 Analytics, Track 2 Green ESG Widget, AI Project Estimator & Docs Sync
- **Module 5 Ledger & Analytics (P1):**
  - `ExpenseController` (`edit`, `update`, `destroy`) + routes `PUT /expenses/{expense}`, `DELETE /expenses/{expense}`.
  - `FinancialReportService` (period-filtered P&L strictly excluding `CANCELLED`/`INVALID` orders and subtracting `tax_amount`).
  - Load Chart.js CDN in `dashboard.blade.php` for Monthly Revenue vs. COGS vs. OpEx bar/line chart and Top-Selling Hardware Categories doughnut chart.
- **Track 2 Green ESG Widget (P1):**
  - `config/esg.php` + `EsgMetricsService` powering a Paperless & Green ESG Savings card on `dashboard.blade.php` (digital invoices/DOs count, sheets saved, RM printing saved, kg CO2e avoided, fuel RM per lorry delivery).
- **P2 Polish & Cleanup:**
  - Add **AI Project Estimator** mode toggle in `AiOrderParserService` + `pos/index.blade.php` (problem description -> recommended catalog hardware bundle).
  - Either wire `GeminiVisionService` through `google-gemini-php/client` or remove the unused dependency from `composer.json`.
  - Resync `GEMINI.md`, `docs/ARCHITECTURE.md`, and `README.md`; run `vendor/bin/pint` and full `php artisan test`.
- **PHPUnit Tests:** `ExpenseCrudAndPnlTest`, `EsgMetricsTest`, `AiProjectEstimatorTest`.
