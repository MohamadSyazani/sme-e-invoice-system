# SME E-Invoice System — Complete Technical Snapshot (`docs/SYSTEM_SNAPSHOT.md`)

Generated from a read-only inspection of branch `feat/local-myinvois-upgrade` (`sme-invoice`, UTeM BITU 3923 Workshop II — Group K07, Track 2: SME 4.0 & Green Transition). All file paths, class names, routes, schema columns, formulas, and test counts reflect the exact state of the repository.

---

## 1. System Overview & Tech Stack

### 1.1 Runtime, Framework & Packages
- **Language / Runtime:** PHP `^8.3` (`composer.json`)
- **Framework:** Laravel `^13.17` (`laravel/framework`, MVC + Contracts + Service Layer)
- **Application Timezone:** `Asia/Kuala_Lumpur` configured via `config/app.php` (`env('APP_TIMEZONE', 'Asia/Kuala_Lumpur')`) and `.env.example`
- **Composer Runtime Dependencies (100% Open Source):**
  - `barryvdh/laravel-dompdf` (`^3.1`, MIT) — A4 Portrait PDF e-Invoice & Delivery Order rendering
  - `chillerlan/php-qrcode` (`^6.0`, MIT) — Local QR code generation (`QRGdImagePNG` base64 PNG for DomPDF when `ext-gd` is present; `QRMarkupSVG` base64 SVG for HTML views and fallback)
  - `google-gemini-php/client` (`^2.8`, MIT) — Installed in `composer.json` *(actual Gemini Vision call uses Laravel's `Http` client directly)*
  - `laravel/tinker` (`^3.0`, MIT)
- **Composer Dev Dependencies:** `phpunit/phpunit` (`^12.5.12`), `laravel/pint` (`^1.27`), `mockery/mockery` (`^1.6`), `fakerphp/faker` (`^1.23`), `laravel/pail` (`^1.2.5`), `laravel/pao` (`^1.0.6`), `nunomaduro/collision` (`^8.6`)
- **Frontend UI & Visualization Libraries (100% Open Source CDNs):**
  - **Bootstrap `5.3.0`** & **Bootstrap Icons `1.11.1`** (jsDelivr CDN in `resources/views/layouts/admin.blade.php` and `layouts/app.blade.php`)
  - **Plus Jakarta Sans** (Google Fonts)
  - **Chart.js `4.4.4`** (MIT, `chart.umd.min.js` jsDelivr CDN in `resources/views/dashboard.blade.php`)
  - Vanilla JavaScript (zero third-party SPA frameworks; Vite `^8.0.0` + Tailwind CSS `^4.0.0` devDependencies present in `package.json`)

### 1.2 Database Architecture
- **Production / Shared Team Database:** **Aiven Cloud MySQL** (`config/database.php` supports `MYSQL_ATTR_SSL_CA` TLS). All 20 migrations in `database/migrations/` are additive and guarded with `Schema::hasTable()` / `Schema::hasColumn()` so `php artisan migrate` is safe against an existing shared schema.
- **Automated Test Database:** **Ephemeral SQLite `:memory:`** (`phpunit.xml`: `DB_CONNECTION=sqlite`, `DB_DATABASE=:memory:`, `CACHE_STORE=array`, `SESSION_DRIVER=array`). Every test class uses `RefreshDatabase` and explicitly asserts `sqlite` / `:memory:` in `setUp()`.

### 1.3 Architectural Layers
- **`app/Contracts/` (2 interfaces):** `MyInvoisGatewayInterface`, `ImageSearchProviderInterface`
- **`app/Providers/`:** `AppServiceProvider` binds `MyInvoisGatewayInterface::class` to `MockMyInvoisService::class` (100% local simulator; zero live LHDN Sandbox API dependency).
- **`app/Services/` (15 services + `Providers/`):** `CheckoutService`, `MockMyInvoisService`, `UblBuilderService`, `InvoicePdfService`, `AdjustmentNoteService`, `ConsolidatedEinvoiceService`, `FinancialReportService`, `EsgMetricsService`, `MalaysianTaxIdValidator`, `LoyaltyService`, `AiOrderParserService`, `AiInsightsService`, `GeminiVisionService`, `TelegramDispatchService`, `ProductImageRetrieverService`, `ProductImageDownloaderService`, `DnsHostResolver`, plus `Providers/AbstractImageProvider`, `OpenverseImageProvider`, `PixabayImageProvider`, `PexelsImageProvider`.
- **`app/Http/Controllers/` (15 controllers):** Thin HTTP controllers across Modules 1–5.
- **`app/Http/Middleware/` & `Requests/`:** `OwnerAccess` (RBAC), `CheckoutRequest` (cart JSON & checkout payload validation).
- **`resources/views/` (25 Blade templates):** Shared layouts (`admin.blade.php`, `app.blade.php`) and module views across `auth/`, `staff/`, `settings/`, `products/`, `products/partials/`, `customers/`, `portal/`, `pos/`, `invoices/`, `consolidation/`, and `dashboard.blade.php`.

---

## 2. Complete Route & Access Control Map

Defined in `routes/web.php` (59 named routes total; plus Laravel default `/up` health check in `bootstrap/app.php`).

### 2.1 Public / Guest Routes (No `auth` Required — 6 Routes)
| Method | URI | Name | Controller@Method | Middleware | Purpose |
| :--- | :--- | :--- | :--- | :--- | :--- |
| `GET` | `/` | `login` | `AuthController@showLogin` | — | Display staff login screen |
| `POST` | `/login` | `login.submit` | `AuthController@login` | `throttle:10,1` | Authenticate active user, log login, route by role |
| `POST` | `/logout` | `logout` | `AuthController@logout` | — | Invalidate session & regenerate CSRF token |
| `GET` | `/verify/{uuid}` | `invoice.verify` | `PublicVerificationController@show` | `throttle:30,1` | Public QR verification page (masked buyer PII) |
| `GET` | `/claim/{token}` | `portal.claim.show` | `PublicEinvoiceRequestController@show` | `throttle:20,1` | Public walk-in buyer self-service e-Invoice portal |
| `POST` | `/claim/{token}` | `portal.claim.store` | `PublicEinvoiceRequestController@store` | `throttle:20,1` | Submit buyer TIN/ID/address claim for a POS receipt |

### 2.2 Authenticated Staff Routes — Cashier + Owner (`auth` — 19 Routes)
| Method | URI | Name | Controller@Method | Middleware | Purpose |
| :--- | :--- | :--- | :--- | :--- | :--- |
| `GET` | `/pos` | `pos` | `PosController@index` | `auth` | Load active catalog & customers on POS terminal |
| `POST` | `/pos/checkout` | `pos.checkout` | `PosController@checkout` | `auth` | Execute atomic POS checkout, SST, loyalty & MyInvois |
| `POST` | `/pos/parse-ai-order` | `pos.parse.ai` | `PosController@parseAiOrder` | `auth` | Groq AI Direct Order parser or Estimator bundle JSON |
| `GET` | `/orders` | `orders.index` | `InvoiceController@index` | `auth` | List orders filterable by LHDN status |
| `GET` | `/orders/report` | `orders.report` | `InvoiceController@report` | `auth` | Daily POS & E-Invoice issuance report (+ CSV export) |
| `POST` | `/orders/{id}/send-telegram` | `invoice.telegram` | `PosController@sendTelegram` | `auth` | Dispatch PDF e-Invoice to customer Telegram Chat ID |
| `GET` | `/invoice/{order}` | `invoice.show` | `InvoiceController@show` | `auth` | View Tax E-Invoice / unpriced Lorry DO & QR code |
| `GET` | `/invoice/{order}/pdf` | `invoice.pdf` | `InvoiceController@downloadPdf` | `auth` | Stream A4 PDF (DomPDF + QR) & increment download count |
| `GET` | `/invoice/{order}/ubl` | `invoice.ubl` | `InvoiceController@downloadUbl` | `auth` | Export UBL 2.1 JSON (`format=json`) or XML (`xml`) |
| `POST` | `/invoice/{order}/resubmit` | `invoice.resubmit` | `InvoiceController@resubmit` | `auth` | Submit/resubmit `DRAFT`/`INVALID`/pending order to MyInvois |
| `POST` | `/invoice/{order}/cancel` | `invoice.cancel` | `InvoiceController@cancel` | `auth` | Cancel `VALID` e-Invoice within 72h with reason |
| `GET` | `/invoice/{order}/adjust` | `invoice.adjust.create` | `AdjustmentNoteController@create` | `auth` | Show Credit/Debit/Refund Note form for a `VALID` invoice |
| `POST` | `/invoice/{order}/adjust` | `invoice.adjust.store` | `AdjustmentNoteController@store` | `auth` | Issue Note (`02`/`03`/`04`) linked to parent UUID |
| `GET` | `/customers` | `customers.index` | `CustomerController@index` | `auth` | Browse active/archived buyers & contractors |
| `POST` | `/customers` | `customers.store` | `CustomerController@store` | `auth` | Create customer with Malaysian TIN/BRN/NRIC checks |
| `PUT` | `/customers/{customer}` | `customers.update` | `CustomerController@update` | `auth` | Update customer tax/contact/credit profile |
| `GET` | `/customers/einvoice-requests` | `customers.einvoice-requests.index` | `EinvoiceRequestController@index` | `auth` | View self-service e-Invoice request queue |
| `POST` | `/customers/einvoice-requests/{einvoiceRequest}/approve` | `customers.einvoice-requests.approve` | `EinvoiceRequestController@approve` | `auth` | Approve claim, link/create customer & validate e-Invoice |
| `POST` | `/customers/einvoice-requests/{einvoiceRequest}/reject` | `customers.einvoice-requests.reject` | `EinvoiceRequestController@reject` | `auth` | Reject claim with mandatory reason |

### 2.3 Owner-Only Routes (`auth` + `OwnerAccess` — 34 Routes)
| Method | URI | Name | Controller@Method | Middleware | Purpose |
| :--- | :--- | :--- | :--- | :--- | :--- |
| `GET` | `/dashboard` | `dashboard` | `DashboardController@index` | `auth`, `OwnerAccess` | Period-filtered P&L, Chart.js analytics, ESG & audit view |
| `GET` | `/api/ai-insights` | `api.ai.insights` | `DashboardController@generateAiInsights` | `auth`, `OwnerAccess` | Groq 3-card predictive stock/contractor insights JSON |
| `POST` | `/dashboard/expenses` | `dashboard.expenses.store` | `ExpenseController@store` | `auth`, `OwnerAccess` | Create operating expense record |
| `PUT` | `/expenses/{expense}` | `expenses.update` | `ExpenseController@update` | `auth`, `OwnerAccess` | Update existing operating expense record |
| `DELETE` | `/expenses/{expense}` | `expenses.destroy` | `ExpenseController@destroy` | `auth`, `OwnerAccess` | Delete operating expense record |
| `POST` | `/dashboard/lhdn-consolidate` | `dashboard.lhdn.consolidate` | `DashboardController@consolidateLhdn` | `auth`, `OwnerAccess` | Quick-trigger monthly consolidation from dashboard |
| `GET` | `/dashboard/export-csv` | `dashboard.export.csv` | `DashboardController@exportCsv` | `auth`, `OwnerAccess` | Stream accounting ledger CSV export |
| `GET` | `/consolidation` | `consolidation.index` | `ConsolidatedEinvoiceController@index` | `auth`, `OwnerAccess` | Monthly Consolidation Batcher queue & batch history |
| `POST` | `/consolidation/submit` | `consolidation.submit` | `ConsolidatedEinvoiceController@submit` | `auth`, `OwnerAccess` | Submit `YYYY-MM` batch under `EI00000000010` / `004` |
| `GET` | `/consolidation/{batch}/ubl` | `consolidation.ubl` | `ConsolidatedEinvoiceController@ubl` | `auth`, `OwnerAccess` | Export consolidated batch UBL 2.1 JSON/XML |
| `GET` | `/products` | `products.index` | `ProductController@index` | `auth`, `OwnerAccess` | List active/archived hardware SKUs & alerts |
| `GET` | `/products/report` | `products.report` | `ProductController@report` | `auth`, `OwnerAccess` | Inventory valuation, reorder cost & SST breakdown (+ CSV) |
| `GET` | `/products/create` | `products.create` | `ProductController@create` | `auth`, `OwnerAccess` | Render new SKU creation form |
| `POST` | `/products/scan` | `products.scan` | `ProductController@scan` | `auth`, `OwnerAccess` | Gemini Vision photo SKU extraction |
| `POST` | `/products/images/search` | `products.images.search` | `ProductController@searchImages` | `auth`, `OwnerAccess` | Multi-provider tiered product image search JSON |
| `POST` | `/products/images/import` | `products.images.import` | `ProductController@importImage` | `auth`, `OwnerAccess` | SSRF-hardened download of chosen image to `products/tmp/` |
| `POST` | `/products` | `products.store` | `ProductController@store` | `auth`, `OwnerAccess` | Save new SKU (manual upload or promote tmp image) |
| `GET` | `/products/{product}/edit` | `products.edit` | `ProductController@edit` | `auth`, `OwnerAccess` | Render SKU edit form |
| `PUT` | `/products/{product}` | `products.update` | `ProductController@update` | `auth`, `OwnerAccess` | Update SKU, SST settings & image |
| `POST` | `/products/{product}/archive` | `products.archive` | `ProductController@archive` | `auth`, `OwnerAccess` | Soft-archive product (`status = 'ARCHIVED'`) |
| `POST` | `/products/{product}/restore` | `products.restore` | `ProductController@restore` | `auth`, `OwnerAccess` | Restore archived product to `ACTIVE` |
| `POST` | `/products/{product}/restock` | `products.restock` | `ProductController@restock` | `auth`, `OwnerAccess` | GRN stock-in with margin alert & optional auto-reprice |
| `GET` | `/customers/report` | `customers.report` | `CustomerController@report` | `auth`, `OwnerAccess` | Buyer tax readiness, Hutang utilization & loyalty report (+ CSV) |
| `POST` | `/customers/{customer}/repay` | `customers.repay` | `CustomerController@repayDebt` | `auth`, `OwnerAccess` | Record contractor Hutang debt repayment |
| `POST` | `/customers/{customer}/archive` | `customers.archive` | `CustomerController@archive` | `auth`, `OwnerAccess` | Soft-archive zero-debt non-default buyer |
| `POST` | `/customers/{customer}/restore` | `customers.restore` | `CustomerController@restore` | `auth`, `OwnerAccess` | Restore archived customer to `ACTIVE` |
| `GET` | `/staff` | `staff.index` | `StaffController@index` | `auth`, `OwnerAccess` | List staff accounts & status counts |
| `GET` | `/staff/audit-report` | `staff.audit` | `StaffController@auditReport` | `auth`, `OwnerAccess` | Security login audit report (+ CSV export) |
| `POST` | `/staff` | `staff.store` | `StaffController@store` | `auth`, `OwnerAccess` | Create Owner or Cashier account |
| `PUT` | `/staff/{user}` | `staff.update` | `StaffController@update` | `auth`, `OwnerAccess` | Edit staff profile/role/password (last-Owner protected) |
| `PATCH` | `/staff/{user}/toggle-status` | `staff.toggle-status` | `StaffController@toggleStatus` | `auth`, `OwnerAccess` | Toggle staff `ACTIVE`/`INACTIVE` status |
| `DELETE` | `/staff/{id}` | `staff.destroy` | `StaffController@destroy` | `auth`, `OwnerAccess` | Soft-deactivate staff (`status = 'INACTIVE'`) |
| `GET` | `/settings/supplier` | `settings.supplier.edit` | `SupplierProfileController@edit` | `auth`, `OwnerAccess` | View Supplier LHDN Tax Profile & Simulator controls |
| `PUT` | `/settings/supplier` | `settings.supplier.update` | `SupplierProfileController@update` | `auth`, `OwnerAccess` | Save Supplier TIN/BRN/SST/MSIC & simulator toggles |

---

## 3. Database Schema & Model Relationships

### 3.1 Tables & Key Columns
1. **`users`** (PK: `id`)
   - `name`, `username` (unique), `password` (bcrypt hashed), `role` (`OWNER` / `CASHIER`, default `CASHIER`), `status` (`ACTIVE` / `INACTIVE`, default `ACTIVE`), `remember_token`, `timestamps`.
2. **`user_login_logs`** (PK: `id`)
   - `user_id` (FK -> `users.id` cascade delete), `login_at` (timestamp), `ip_address` (45), `user_agent` (text), `timestamps`.
3. **`supplier_profiles`** (PK: `id`)
   - `company_name`, `lhdn_tin`, `brn_ssm`, `sst_reg_no` (nullable), `msic_code` (default `47520`), `business_activity`, `address`, `postcode`, `city`, `state_code` (default `05`), `phone`, `email`, `default_sst_rate` (decimal 5,2), `einvoice_auto_threshold` (decimal 10,2, default `100.00`), `simulate_validation_error` (boolean), `simulated_error_code` (nullable), `timestamps`.
4. **`products`** (PK: `id`)
   - `sku` (unique), `name`, `category`, `description`, `image_url`, `image_path` (nullable, stores `products/{uuid}.{ext}`), `unit_type` (`PIECE`, `BAG`, `KG`, `METER`, `BOX`, `TIN`, `ROLL`, `SET`), `bulk_unit_type` (nullable), `bulk_conversion_rate` (nullable int), `lhdn_class_code` (default `022`), `sst_type` (`NONE`, `SALES_TAX`, `EXEMPT`), `sst_rate` (decimal 5,2), `sst_exemption_reason` (nullable), `supplier_cost_price` (decimal 10,2), `retail_selling_price` (decimal 10,2), `bulk_selling_price` (nullable decimal 10,2), `stock_quantity` (int), `low_stock_threshold` (int), `status` (`ACTIVE` / `ARCHIVED`), `timestamps`.
5. **`customers`** (PK: `id`)
   - `name`, `phone` (unique), `email` (nullable), `telegram_chat_id` (nullable), `lhdn_tin` (nullable, Walk-In uses `EI00000000010`), `id_type` (`BRN`, `NRIC`, `PASSPORT`, `ARMY`), `id_value`, `sst_reg_no`, `address_line`, `postcode`, `city`, `state_code`, `customer_type` (`WALK_IN` / `CONTRACTOR`), `credit_limit` (decimal 10,2), `current_debt` (decimal 10,2), `loyalty_points` (int), `status` (`ACTIVE` / `ARCHIVED`, default `ACTIVE`), `timestamps`.
6. **`orders`** (PK: `id`)
   - Links & Totals: `user_id` (FK -> `users.id`), `customer_id` (nullable FK -> `customers.id` `SET NULL`), `subtotal` (12,2), `discount_amount` (12,2), `tax_amount` (12,2), `total_amount` (10,2), `points_earned`, `points_redeemed`.
   - POS & Fulfillment: `payment_method` (`CASH`, `DUITNOW_QR`, `BANK_TRANSFER`, `CREDIT_TERM`), `payment_status` (`PAID`, `CREDIT_HUTANG`), `delivery_type` (`COUNTER_PICKUP`, `SITE_DELIVERY`), `delivery_address`, `invoice_type` (`STANDARD_RECEIPT`, `LHDN_EINVOICE`), `raw_ai_prompt`.
   - Local MyInvois Lifecycle: `document_type_code` (default `'01'`; `'02'` Credit, `'03'` Debit, `'04'` Refund), `lhdn_status` (varchar(30): `DRAFT`, `PENDING_CONSOLIDATION`, `VALID`, `VALIDATED`, `INVALID`, `CONSOLIDATED`, `CANCELLED`), `lhdn_uin`, `lhdn_uuid` (indexed), `lhdn_long_id`, `lhdn_validated_at`, `lhdn_cancelled_at`, `cancellation_reason`, `lhdn_errors` (JSON).
   - Adjustments, Consolidation & ESG Telemetry: `original_order_id` (indexed self-reference), `original_lhdn_uuid` (indexed), `adjustment_reason`, `consolidated_batch_id` (indexed FK-link to `consolidated_batches.id`), `claim_token` (64 unique), `is_paperless` (boolean default true), `telegram_dispatched_at`, `telegram_dispatch_count` (unsignedInt), `pdf_download_count` (unsignedInt), `timestamps`.
7. **`order_items`** (PK: `id`)
   - `order_id` (FK -> `orders.id` cascade delete), `product_id` (FK -> `products.id`), `quantity`, `unit_sold`, `recorded_cost_price` (10,2), `lhdn_class_code` (nullable varchar(10)), `sst_rate` (decimal 5,2), `tax_amount` (decimal 12,2), `unit_price` (10,2), `subtotal` (10,2), `timestamps`.
8. **`shop_expenses`** (PK: `id`)
   - `recorded_by` (FK -> `users.id`), `category` (`RENT`, `UTILITIES`, `WAGES`, `TRANSPORT_FUEL`, `MAINTENANCE`, `OTHER`), `amount` (10,2), `expense_date` (date), `description`, `timestamps`.
9. **`einvoice_requests`** (PK: `id`)
   - `order_id` (indexed), `claim_token` (indexed), `buyer_name`, `buyer_tin`, `id_type`, `id_value`, `buyer_email`, `buyer_phone`, `buyer_address`, `postcode`, `city`, `state_code`, `status` (`PENDING`, `APPROVED`, `REJECTED`), `rejection_reason`, `processed_by`, `processed_at`, `timestamps`.
10. **`consolidated_batches`** (PK: `id`)
    - `batch_period` (`YYYY-MM`, indexed), `batch_uin` (unique), `lhdn_uuid` (indexed), `lhdn_long_id`, `buyer_tin` (default `EI00000000010`), `classification_code` (default `004`), `receipt_count`, `total_subtotal`, `total_tax`, `total_grand`, `status` (default `VALID`), `submitted_by`, `submitted_at`, `timestamps`.

### 3.2 Eloquent Model Relationships
- `UserLoginLog::user()` -> `belongsTo(User::class)`
- `Customer::orders()` -> `hasMany(Order::class)`
- `Order::items()` -> `hasMany(OrderItem::class)`
- `Order::user()` -> `belongsTo(User::class)`
- `Order::customer()` -> `belongsTo(Customer::class)`
- `Order::originalOrder()` -> `belongsTo(Order::class, 'original_order_id')`
- `Order::adjustmentNotes()` -> `hasMany(Order::class, 'original_order_id')`
- `Order::einvoiceRequests()` -> `hasMany(EinvoiceRequest::class)` & `einvoiceRequest()` -> `hasOne(EinvoiceRequest::class)->latestOfMany()`
- `Order::consolidatedBatch()` -> `belongsTo(ConsolidatedBatch::class, 'consolidated_batch_id')`
- `OrderItem::product()` -> `belongsTo(Product::class)`
- `ShopExpense::user()` -> `belongsTo(User::class, 'recorded_by')`
- `EinvoiceRequest::order()` -> `belongsTo(Order::class)` & `processor()` -> `belongsTo(User::class, 'processed_by')`
- `ConsolidatedBatch::orders()` -> `hasMany(Order::class, 'consolidated_batch_id')` & `submitter()` -> `belongsTo(User::class, 'submitted_by')`

*(Helper methods: `Customer::isTaxReady()`, `Customer::isDefaultWalkIn()`, `Order::canBeCancelled()`, `Order::remainingCancellationHours()`, `SupplierProfile::current()`, `Product::getFormattedRetailPriceAttribute()`, `Product::getMinimumSafePriceAttribute()`.)*

---

## 4. Module-by-Module Functional Breakdown (Modules 1 to 5 + Extras)

### Module 1 — User, Authentication, RBAC & Supplier Profile
- **Controllers:** `AuthController`, `StaffController`, `SupplierProfileController`
- **Middleware / Models:** `OwnerAccess`, `User`, `UserLoginLog`, `SupplierProfile`
- **Views:** `auth/login.blade.php`, `staff/index.blade.php`, `staff/audit.blade.php`, `settings/supplier.blade.php`, `layouts/admin.blade.php`
- **Features:**
  - Rate-limited login (`throttle:10,1`) checking `status === 'ACTIVE'`, regenerating session, inserting a `user_login_logs` row (`login_at`, `ip_address`, `user_agent`), and redirecting `OWNER` -> `/dashboard` and `CASHIER` -> `/pos`.
  - Owner Staff CRUD: Create staff (`OWNER`/`CASHIER`), edit name/username/role/password, toggle `ACTIVE`/`INACTIVE`, soft-deactivate in `destroy()` (never hard-deletes users tied to orders/expenses). Prevents self-demote, self-deactivation, and deactivating/demoting the last active Owner.
  - Security Login Audit Report (`staff.audit`): Filterable by `user_id`, `date_from`, `date_to`, `ip_address`, showing login KPIs, per-user frequency summary, and CSV export.
  - Supplier LHDN Profile & Simulator Config (`settings.supplier.edit`/`update`): Edits Seller TIN, BRN/SSM, SST Reg No., 5-digit MSIC (`47520`), Malaysian State Code (`01`–`16`), Default SST %, Auto E-Invoice Threshold (`RM 100.00`), and live demo error simulation switch (`simulate_validation_error` + `simulated_error_code`).

### Module 2 — Hardware Product Catalog, *Pecah Pukal*, Gemini Vision & Automated Image Retrieval
- **Controllers:** `ProductController`
- **Contracts & Services:** `ImageSearchProviderInterface`, `GeminiVisionService`, `ProductImageRetrieverService`, `ProductImageDownloaderService`, `DnsHostResolver`, `Providers/{AbstractImageProvider,OpenverseImageProvider,PixabayImageProvider,PexelsImageProvider}`
- **Views:** `products/index.blade.php`, `products/create.blade.php`, `products/edit.blade.php`, `products/report.blade.php`, `products/partials/image-picker.blade.php`
- **Features:**
  - Dual-pricing SKU CRUD enforcing `retail_selling_price >= supplier_cost_price`, LHDN Classification Codes (`022`, `004`, `008`, `020`, `031`, `032`), *Pecah Pukal* bulk units (`bulk_unit_type`, `bulk_conversion_rate >= 2`, `bulk_selling_price`), SST (`NONE`, `SALES_TAX`, `EXEMPT` requiring `sst_exemption_reason`), and soft-archiving/restoring (`ACTIVE` / `ARCHIVED`).
  - GRN Restock (`products.restock`): Adds base units, checks margin if supplier cost increased (`< 15%`), warns or auto-bumps retail price (`cost * 1.20`) when requested.
  - Gemini Vision SKU Scanner (`products.scan`): Sends uploaded hardware photo to Gemini `gemini-2.5-flash` and flashes sanitized `name`, `category`, `sku`, and `unit_type`.
  - **Automated Product Image Retrieval** (zero DB migration; stores on `public` disk under `products/{uuid}.{ext}` written to `products.image_path`; keeps manual `image` upload working side-by-side):
    - UI-only Brand & Model search helper inputs + Bootstrap modal (`#productImagePickerModal`) querying `POST /products/images/search` across Openverse (no key required) -> Pixabay -> Pexels with tiered specific-to-general fallback and fallback query notice.
    - Selecting a photo calls `POST /products/images/import`, deletes any `previous_tmp_path` to prevent orphan temp files, downloads through SSRF-hardened validation into `products/tmp/{uuid}.{ext}`, previews it live, and promotes it to `products/{uuid}.{ext}` upon `store()` or `update()` (manual file upload takes precedence if both are submitted).
  - Inventory Valuation & Tax Report (`products.report`): Active SKU count, total cost & retail valuation, potential gross margin, low-stock reorder cost estimate (`targetStock = threshold * 2`), tax class/SST breakdown, and CSV export.

### Module 3 — Customer Tax Profiles, *Hutang*, Loyalty & Buyer Self-Service Portal
- **Controllers:** `CustomerController`, `PublicEinvoiceRequestController`, `EinvoiceRequestController`
- **Services:** `MalaysianTaxIdValidator`, `LoyaltyService`
- **Views:** `customers/index.blade.php`, `customers/report.blade.php`, `customers/einvoice-requests.blade.php`, `portal/claim.blade.php`
- **Features:**
  - Protected `Walk-In Customer` (`EI00000000010`, cannot be archived or assigned contractor `credit_limit`).
  - Customer CRUD (available to both Cashier and Owner) validating Malaysian TIN, ID Type (`BRN`/`NRIC`/`PASSPORT`/`ARMY`), ID Value, 5-digit postcode, and Malaysian state code (`01`–`17`), plus `telegram_chat_id`.
  - Owner-only debt repayment (`customers.repay`, enforcing `0 < amount <= current_debt`), soft-archive (blocked for default Walk-In or `current_debt > 0`), and restore.
  - Buyer Compliance & Loyalty Report (`customers.report` + CSV): Credit limit utilization %, high-risk contractors (`>= 80%` utilization), tax readiness %, incomplete profiles list, loyalty liability, and top loyal customers.
  - Public Self-Service Portal (`/claim/{token}`): Accessible by walk-in customers scanning receipt QR; validates buyer TIN/ID/address, prevents duplicate active claims or claims on `CANCELLED`/`CONSOLIDATED`/`VALID` orders, and stores `PENDING` `EinvoiceRequest` rows.
  - Staff Review Queue (`/customers/einvoice-requests`): Cashiers/Owners filter claims (`ALL`/`PENDING`/`APPROVED`/`REJECTED`); approving creates/updates the buyer's tax profile inside `DB::transaction`, attaches the buyer to the order, and submits to `MockMyInvoisService` (`VALID`); rejecting records `rejection_reason` (`min:5`).

### Module 4 — Conversational AI POS, Local MyInvois Simulator, Adjustment Notes & Delivery
- **Controllers:** `PosController`, `InvoiceController`, `AdjustmentNoteController`, `PublicVerificationController`
- **Contracts & Services:** `MyInvoisGatewayInterface` (`MockMyInvoisService`), `CheckoutService`, `UblBuilderService`, `InvoicePdfService`, `AdjustmentNoteService`, `AiOrderParserService`, `TelegramDispatchService`
- **Requests:** `CheckoutRequest`
- **Views:** `pos/index.blade.php`, `invoices/index.blade.php`, `invoices/show.blade.php`, `invoices/pdf.blade.php`, `invoices/adjustment-create.blade.php`, `invoices/verify.blade.php`, `invoices/report.blade.php`
- **Features:**
  - **POS Terminal (`pos/index.blade.php`):** Live search/filter (`ALL`/`BULK`/`LOW`/unit), client-side *Pecah Pukal* unit toggling, stock cap popup warnings, Cost + 8% bargain floor lock, Loyalty Point redemption preview (`100 pts = RM 10`), *Hutang* credit limit banner, `SITE_DELIVERY` address requirement, Draft toggle (`save_as_draft`).
  - **Groq AI Assistant (`POST /pos/parse-ai-order`):** Two modes via toggle: `direct` (strict BM/EN contractor order matcher) and `estimator` (job description -> active catalog hardware bill-of-materials + sanitized `project_summary` + `unmatched`).
  - **Local MyInvois Simulator Lifecycle:** Supports `DRAFT`, `PENDING_CONSOLIDATION`, `VALID`/`VALIDATED` (UUIDv4, Long ID, timestamp, `/verify/{uuid}` QR), `INVALID` (`lhdn_errors` JSON with Resubmit button), and `CANCELLED` (enforcing strict 72h lock + mandatory reason).
  - **Credit (`02`), Debit (`03`) & Refund (`04`) Notes:** Linked to `VALID` Type `01` parent UUIDs, supporting per-line or flat amount adjustments, optional stock return restoration, automatic `CREDIT_HUTANG` debt deduction on Credit Notes, and UBL `BillingReference` export.
  - **UBL 2.1, PDF PNG QR, Telegram & Verify:** `UblBuilderService` outputs LHDN UBL 2.1 JSON & XML; `InvoicePdfService` renders A4 PDF with base64 PNG QR (or SVG fallback); `TelegramDispatchService` sends PDF via `sendDocument` and tracks `telegram_dispatched_at` / `telegram_dispatch_count`; `PublicVerificationController` displays masked verification metadata at `/verify/{uuid}`; `InvoiceController::show()` includes Tax Invoice vs. unpriced Lorry Delivery Order (DO) toggle; `orders.report` summarizes daily issuance (+ CSV).

### Module 5 — Financial Ledger, Chart.js Analytics, Monthly Batcher, AI Insights & Track 2 ESG
- **Controllers:** `DashboardController`, `ExpenseController`, `ConsolidatedEinvoiceController`
- **Config & Services:** `config/esg.php`, `FinancialReportService`, `EsgMetricsService`, `ConsolidatedEinvoiceService`, `AiInsightsService`
- **Views:** `dashboard.blade.php`, `consolidation/index.blade.php`
- **Features:**
  - **Operating Expense CRUD:** Owner creates, edits (modal `PUT /expenses/{expense}`), and deletes (`DELETE /expenses/{expense}`) expenses (`RENT`, `UTILITIES`, `WAGES`, `TRANSPORT_FUEL`, `MAINTENANCE`, `OTHER`).
  - **Period-Filtered LHDN P&L & CSV Export (`DashboardController::index`, `exportCsv`):** Date-range filter (`start_date` / `end_date`) computing Net Revenue (ex-SST), SST Collected (Payable), COGS, Gross Profit, OpEx, and True Net Profit.
  - **Upgraded SaaS Chart.js 4.4 Analytics:**
    - *Chart 1 (`monthlyPnlChart`):* 6-month smooth area spline (`tension: 0.42`, vertical blue gradient fill for Net Revenue `#2563EB`, coral `#F95738` COGS, dashed amber `#F59E0B` OpEx, hover crosshair guide, compact RM ticks, dark slate tooltips, interactive header pill series toggles).
    - *Chart 2 (`categoryDoughnutChart`):* Thin doughnut ring (`cutout: '76%'`, centered `"Total"` + RM overlay) paired with right-side Top-5 / `"Others"` percentage progress bars (`RM X,XXX / XX.X%`).
  - **Track 2 Paperless & Green ESG Impact Widget:** Live telemetry card tracking paperless documents, A4/NCR sheets saved, RM printing cost avoided, kg CO2e avoided, trees preserved, RM lorry fuel per site delivery, Telegram PDF dispatches, self-service claims, and consolidated receipts.
  - **Monthly Consolidated E-Invoice Batcher (`/consolidation`):** Groups eligible un-invoiced walk-in `STANDARD_RECEIPT`s by `YYYY-MM` into a single `ConsolidatedBatch` under TIN `EI00000000010` / Class `004`, with UBL 2.1 JSON/XML batch export.
  - **Groq Predictive Intelligence (`/api/ai-insights`):** Generates 3 structured plain-text cards (Monsoon & Site Readiness, Contractor Next-Phase Forecast, Capital & Bundle Strategy) rendered safely via DOM nodes.

---

## 5. Key Business Rules, Formulas & Compliance Logic

- **Margin Floor Lock & GRN Repricing:**
  - `minimum_safe_price` (Base) = `round(supplier_cost_price * 1.08, 2)`.
  - For `BULK` sales mode (`bulk_unit_type` non-null & `bulk_conversion_rate > 1`): `unitCostSnapshot = round(supplier_cost_price * bulk_conversion_rate, 2)`, `minSafePrice = round(unitCostSnapshot * 1.08, 2)`.
  - GRN Restock (`ProductController::restock`): if `newCost > oldCost` and `((retail - newCost) / newCost) * 100 < 15`, recommends `round(newCost * 1.20, 2)` (and auto-updates retail if `auto_adjust_retail` is checked).
- **SST Calculation (`CheckoutService` & `ProductController`):**
  - Only `sst_type === 'SALES_TAX'` with `sst_rate > 0` charges tax: `lineTax = round(lineSubtotal * (sstRate / 100), 2)`. `NONE` and `EXEMPT` force `sst_rate = 0.00`. `EXEMPT` requires `sst_exemption_reason`.
  - Checkout `total_amount = round(max(0, subtotal - discount_amount) + tax_amount, 2)`.
- **Loyalty Program (`LoyaltyService`):**
  - **Earn (on `PAID`, non-`CREDIT_HUTANG` orders for registered customers):** `points_earned = (int) floor(max(0, subtotal) / 10)` (1 pt per RM 10).
  - **Redeem:** Multiples of `100` pts (`100 pts = RM 10.00`), cannot exceed customer `loyalty_points`, and usable blocks capped at `min(requestedBlocks, floor(available / 100), floor(subtotal / 10))`. Blocked for Walk-In buyers.
- **Contractor *Hutang* Rules (`CheckoutService`, `CustomerController`):**
  - Blocked for Walk-In buyers (`customer_id` required).
  - Checkout rejected if `customer.current_debt + total_amount > customer.credit_limit`.
  - Archiving blocked while `current_debt > 0`; Customer Compliance Report flags `current_debt / credit_limit >= 0.80` as high risk.
- **Auto E-Invoice & Consolidation Rules (`CheckoutService`, `ConsolidatedEinvoiceService`):**
  - Auto-submits individual `LHDN_EINVOICE` if `invoice_type === 'LHDN_EINVOICE'` **OR** (`customer->isTaxReady()` AND (`customer_type === 'CONTRACTOR'` OR `total_amount >= supplier.einvoice_auto_threshold`, default `RM 100.00`)). Otherwise issues `STANDARD_RECEIPT` (`PENDING_CONSOLIDATION`) with a 64-char hex `claim_token`.
  - Monthly Consolidation (`YYYY-MM`) selects orders where: `(document_type_code = '01' OR NULL)` AND `lhdn_status = 'PENDING_CONSOLIDATION'` AND `consolidated_batch_id IS NULL` AND `created_at` in month AND no `PENDING`/`APPROVED` `einvoice_requests`. Stamps buyer TIN `EI00000000010` and classification `004`.
- **72-Hour Cancellation Lock (`Order::canBeCancelled()`, `MockMyInvoisService::cancelDocument()`):**
  - Permits cancellation ONLY when `lhdn_status` is `VALID`/`VALIDATED`, `lhdn_validated_at !== null`, `now() <= lhdn_validated_at + 72 hours`, and `strlen(trim($reason)) >= 5`.
- **Adjustment Notes (`AdjustmentNoteService::issue()`):**
  - Parent must be `document_type_code === '01'`, `lhdn_status` in `['VALID', 'VALIDATED']`, and have non-empty `lhdn_uuid`.
  - Credit (`02`) / Refund (`04`) total cannot exceed parent `total_amount + 0.01`; line quantities cannot exceed parent line quantity; optional `restore_stock` increments stock by `qty * bulk_conversion_rate`; Credit Note (`02`) on `CREDIT_HUTANG` decrements `customer.current_debt` by `min(current_debt, totalAmount)`.
- **LHDN-Accurate Financial P&L (`FinancialReportService::summarize()`):**
  - Excludes orders with `lhdn_status` in `['CANCELLED', 'INVALID', 'DRAFT']`.
  - Applies sign `-1` for Credit/Refund notes (`02`/`04`) and `+1` for `01`/`03`:
    - `net_revenue = SUM(sign * (total_amount - tax_amount))`
    - `sst_collected = SUM(sign * tax_amount)`
    - `total_cogs = SUM(order_items.quantity * order_items.recorded_cost_price)` across eligible `01`/null orders
    - `gross_profit = round(net_revenue - total_cogs, 2)`
    - `net_profit = round(gross_profit - total_expenses, 2)`
- **Track 2 Green ESG Formulas (`config/esg.php` + `EsgMetricsService::compute()`):**
  - Eligible orders: `lhdn_status` in `['VALID', 'VALIDATED', 'CONSOLIDATED']` AND (`is_paperless` OR `telegram_dispatch_count > 0` OR `telegram_dispatched_at !== null` OR `pdf_download_count > 0` OR `einvoice_requests_count > 0`).
  - `sheets_saved = (counter_paperless * 2) + (site_delivery_paperless * 3)`
  - `rm_printing_saved = round(sheets_saved * 0.20, 2)`
  - `co2_kg_avoided = round(sheets_saved * 0.00464, 3)`
  - `trees_preserved = round(sheets_saved / 8333, 4)`
  - `fuel_rm_per_delivery = site_delivery_orders_count > 0 ? round(fuel_expenses_rm / site_delivery_orders_count, 2) : 0.0` (`TRANSPORT_FUEL` expenses)
- **Automated Image Retrieval Rules (`ProductImageRetrieverService`, `AbstractImageProvider`):**
  - Filter out URLs failing `https://`, `width < 300`, `height < 300`, or `max(w/h, h/w) > 3.5`.
  - Tiered queries (words deduplicated case-insensitively): `"{brand} {model} {name}"` -> `"{brand} {name}"` -> `"{name} {category}"` -> `"{name}"` -> **Simplified Name** (strips `brand`, digit-bearing tokens, and 2–5 char uppercase prefixes preceding digits like `GSB 120-LI`) -> **Core Noun Phrases** (last 3 words if >3 words, last 2 words if >=3 words).
  - Stops early once `>= 3` candidates are found (caps at 8). Caches non-empty provider+query responses for `86400s` (never caches `[]`). Openverse strips `format=json` from `thumbnail_url` (falling back to `full_url`).

---

## 6. Security, Hardening & External Integrations

### 6.1 Implemented Security & Hardening Controls
- **Zero `env()` Outside `config/`:** Verified across `app/`, `routes/`, and `resources/views/` — all keys and settings read via `config('services.*')`, `config('esg.*')`, and `config('app.*')`.
- **RBAC Enforcement (`OwnerAccess`):** Returns HTTP `403` JSON (`{status: 'error', message: 'Access Denied: Admin privileges required.'}`) for `api/*` or JSON-expecting requests, and redirects non-owners to `route('pos')` on web requests.
- **Brute-Force & Public Portal Throttling:** `POST /login` (`throttle:10,1`), `GET/POST /claim/{token}` (`throttle:20,1`), `GET /verify/{uuid}` (`throttle:30,1`).
- **Checkout Request & Concurrency Safety:** `CheckoutRequest` validates cart JSON schema, enums, and conditional `delivery_address`; `CheckoutService` and `EinvoiceRequestController::approve` wrap stock/credit/loyalty/order writes inside `DB::transaction()` with `lockForUpdate()`.
- **SSRF & Payload Hardening (`ProductImageDownloaderService` + `DnsHostResolver`):**
  - Rejects non-`https://`, URL credentials, non-443 ports, `localhost`/`*.localhost`/`*.local`/`*.internal`, loopback/private/CGNAT (`100.64.0.0/10`)/link-local/ULA/multicast/reserved IPv4 & IPv6 (including `::ffff:` IPv4-mapped IPv6).
  - Disables Guzzle auto-redirects (`allow_redirects => false`) and re-validates up to 3 redirect hops against the same SSRF rules.
  - Enforces `<= 5 MB` (`5242880` bytes) and verifies real binary MIME (`image/jpeg`, `image/png`, `image/webp`) via `finfo` AND `getimagesizefromstring()`.
  - Prevents path traversal on promotion via `^products\/tmp\/[a-zA-Z0-9\-_]+\.(jpg|jpeg|png|webp)$` and cleans up replaced `previous_tmp_path` or overridden tmp files.
- **DOM XSS Mitigation:** `dashboard.blade.php` (`renderAiInsights`), `pos/index.blade.php` (`project_summary` and `showPosPopup` `unmatched` items), and `products/partials/image-picker.blade.php` (`renderCandidates`) construct elements via `document.createElement` and `textContent` without injecting LLM/API output into `innerHTML`.
- **Public PII Masking (`/verify/{uuid}`):** `PublicVerificationController` masks buyer name (`maskName`, e.g., `Ah*** Co********** Sd* Bh*`) and buyer TIN (`maskTin`, showing only first 2 and last 2 characters) while hiding phone/ID/address.
- **TLS & Temp File Hygiene:** Outbound HTTP respects `config('services.http.verify_ssl', true)`; `TelegramDispatchService` writes PDFs via `tempnam()` and deletes them inside `finally { @unlink(...) }`.

### 6.2 External Integrations & Graceful Fallbacks
| Integration | Purpose | Config Key | Fallback / Error Behavior |
| :--- | :--- | :--- | :--- |
| **Groq Chat Completions** (`openai/gpt-oss-20b`) | POS Direct Order parser, POS Project Estimator mode, Dashboard 3-card AI Insights | `services.groq.api_key` | Missing key returns HTTP 500 JSON; HTTP/parse errors logged cleanly and return sanitized error message |
| **Google Gemini REST** (`gemini-2.5-flash`) | Product photo Vision SKU scanner (`POST /products/scan`) | `services.gemini.api_key` | Missing key flashes clear error; HTTP/parse failure logs full body server-side and shows generic retry prompt |
| **Telegram Bot API** (`sendDocument`) | Dispatches A4 PDF e-Invoices (`Checkout` & manual `sendTelegram`) | `services.telegram.bot_token`, `default_chat_id` | Returns `false` cleanly if unconfigured or network fails; logs error without rolling back committed POS order |
| **Openverse / Pixabay / Pexels** | Free licensed hardware image search (`ProductImageRetrieverService`) | `services.openverse.*`, `services.pixabay.api_key`, `services.pexels.api_key` | Unconfigured providers skipped; errors logged as warnings and trigger automatic failover to next provider/query tier |

---

## 7. Seeded Demo Data & Ready-to-Test Scenarios

### 7.1 Local Login Credentials (`password123` for all demo accounts)
- **`DatabaseSeeder.php`** (lightweight baseline used for fresh setup; keeps `Walk-In Customer` + default `SupplierProfile`):
  - `owner` / `password123` (`OWNER`)
  - `cashier` / `password123` (`CASHIER`)
- **`DemoShowcaseSeeder.php`** (standalone, idempotent showcase seeder — run via `php artisan db:seed --class=DemoShowcaseSeeder`, never invoked by PHPUnit tests):
  - `owner` / `password123` (`Shop Owner`, `OWNER`)
  - `cashier1` / `password123` (`Aiman Hakim`, `CASHIER`)
  - `cashier2` / `password123` (`Siti Nurhaliza`, `CASHIER`)
  - Includes 12 `UserLoginLog` entries across the last 14 days and configures `SupplierProfile` (`Syarikat Hardware Senawang Sdn Bhd`, TIN `C2584910200`, BRN `202401012345`, SST `W10-2401-32000123`, MSIC `47520`, threshold `RM 100.00`, `simulate_validation_error = false`).

### 7.2 Pre-Seeded Showcase Records (`DemoShowcaseSeeder.php`)
- **15 Hardware SKUs across 5 Categories:** `Cement & Building`, `Plumbing & PVC`, `Electrical & Wiring`, `Paint & Coatings`, `Power & Hand Tools`:
  - *Low-Stock Alerts:* `CEM-BAR-Y12` (stock `8` vs threshold `20`, `SALES_TAX 6%`) and `ELC-MCB-20` (stock `5` vs threshold `12`, `SALES_TAX 8%`).
  - *Pecah Pukal Bulk SKUs:* `CEM-YTL-50` (`BAG`/`PALLET` x40, `EXEMPT 0%`), `CEM-BRK-01` (`PIECE`/`PALLET` x500, `NONE`), `CEM-BAR-Y12` (`BUNDLE` x20), `PLM-PVC-20` (`BUNDLE` x25, `SALES_TAX 6%`), `PLM-TFE-12` (`BOX` x20), `ELC-MCB-20` (`BOX` x12), `TLS-NAL-3IN` (`KG`/`BOX` x25).
- **6 Buyers:**
  - `Walk-In Customer` (`000-0000000`, `EI00000000010`).
  - 3 Tax-Ready `CONTRACTOR` accounts: `Pembinaan Maju Jaya Sdn Bhd` (TIN `C2109485760`, Limit `RM 15,000`, Debt `RM 2,450`, **420 loyalty pts**), `Kontraktor Sri Seremban Enterprise` (TIN `C2451098230`, Limit `RM 10,000`, Debt `RM 1,120`, **310 loyalty pts**), `Syarikat Elektrik & Paip Wawasan Sdn Bhd` (TIN `C2883401920`, Limit `RM 12,000`, Debt `RM 0`, **260 loyalty pts**).
  - 2 Incomplete `WALK_IN` accounts (`Ah Seng Renovations` `017-5445566` — 90 pts; `Encik Razak Bin Othman` `013-9556677` — 45 pts) for Tax Readiness report comparison.
- **6-Month Order Ledger (~47 Orders across `now()->subMonths(5)` through current month) & LHDN Showcase Cases:**
  - **Cancellable `< 72h` `VALID` e-Invoice:** Current-month order (`cur-valid-today-cancellable`, validated 2 hours ago, buyer `Syarikat Elektrik & Paip Wawasan Sdn Bhd`).
  - **Locked `> 72h` `VALID` e-Invoice:** Order validated 6 days ago (`cur-valid-locked-72h`, buyer `Pembinaan Maju Jaya Sdn Bhd`).
  - **Parent `VALID` Invoice + Linked Credit Note (`02`):** `cur-valid-parent-cn` referenced by Credit Note `cur-credit-note-02` (`"Returned 2 unopened Nippon Weatherbond 5L tins from site."`).
  - **`INVALID` e-Invoice (Resubmit Demo):** `cur-invalid-resubmit` (incomplete buyer `Ah Seng Renovations`, `lhdn_errors` JSON `ERR_INVALID_BUYER_TIN`).
  - **`CANCELLED` e-Invoice (P&L Exclusion Demo):** `cur-cancelled-order` (`Duplicate counter entry by cashier`).
  - **`DRAFT` Order (Submit Demo):** `cur-draft-order` (`lhdn_uin = 'DEMO-DRAFT-01'`).
  - **2 Historical `ConsolidatedBatch`es:** `UIN-CONSOL-DEMO-M3` (month -2, 3 receipts) and `UIN-CONSOL-DEMO-M4` (month -1, 4 receipts) under `EI00000000010` / `004`.
  - **December Batcher Ready + Self-Service Claims:** 3 unclaimed `PENDING_CONSOLIDATION` current-month orders ready for monthly consolidation + 1 `PENDING_CONSOLIDATION` order (`cur-pending-claimed`) linked to a **`PENDING` `EinvoiceRequest`** (`Kejuruteraan Bina Nusantara Sdn Bhd`) in `/customers/einvoice-requests` + 1 **`APPROVED` `EinvoiceRequest`** linked to `cur-valid-approved-claim`.
- **6 Months of `ShopExpense` Records:** Monthly `RENT` (`RM 2,400`), `WAGES` (`RM 3,600`–`3,900`), `UTILITIES` (`RM 475`–`590`), `TRANSPORT_FUEL` (`RM 360`–`620`), and periodic `MAINTENANCE` (`RM 280`–`410`).

---

## 8. Automated Test Suite Inventory & Known Host Caveats

### 8.1 PHPUnit Test Suite (20 Files — 55 Test Methods)
All tests run against SQLite `:memory:` via `RefreshDatabase` and `Http::fake()` / `Storage::fake('public')`:

| Test File | Methods | Focus & Assertions |
| :--- | :---: | :--- |
| `tests/Unit/ExampleTest.php` | 1 | Baseline unit check |
| `tests/Feature/ExampleTest.php` | 1 | Public `GET /` login page returns HTTP 200 |
| `tests/Feature/AuthAndSecurityHardeningTest.php` | 7 | `ACTIVE`/`INACTIVE` login + `user_login_logs`, `throttle:10,1` (429), `CheckoutRequest` validation, Groq `AiInsightsService` script sanitization, Gemini Vision sanitized errors & success split, Telegram temp cleanup |
| `tests/Feature/StaffRouteAccessTest.php` | 3 | Guest redirect, Cashier redirect from `/staff`, Owner staff create/soft-deactivate & self-deactivation block |
| `tests/Feature/StaffManagementAndAuditTest.php` | 2 | Staff edit, `toggleStatus`, soft-deactivate with existing orders, audit filters & CSV export |
| `tests/Feature/OwnerAccessAndConfigTest.php` | 5 | `OwnerAccess` 403 JSON vs web redirect, `config/services.php` wiring, `User::$fillable`, `invoices.pdf`/`show` rendering & Telegram Chat ID privacy, UI regression guards |
| `tests/Feature/SupplierProfileTest.php` | 3 | Cashier 403/redirect block, Owner supplier update & simulator validation toggle, dynamic supplier header in invoice views |
| `tests/Feature/ProductCrudAndReportTest.php` | 3 | `retail >= cost` & SST rules on create/edit, archive/restore status filters, Inventory Valuation & Tax Breakdown report + CSV |
| `tests/Feature/ProductImageRetrievalTest.php` | 6 | Multi-provider failover + dimension/HTTPS filtering + `User-Agent`, tmp orphan cleanup & `store()`/`update()` promotion, SSRF blocking (HTTP/ports/credentials/private IPv4 & IPv6/redirects/`>5MB`/MIME), manual upload priority, `Asia/Kuala_Lumpur` timezone & PDF PNG/SVG QR, SKU query simplification + Openverse `?format=json` thumbnail cleanup |
| `tests/Feature/CustomerTaxValidationAndCrudTest.php` | 4 | `MalaysianTaxIdValidator` rules, Cashier/Owner create & edit, archive protection for Walk-In & debtors, Customer Compliance report + CSV |
| `tests/Feature/LoyaltyRedemptionTest.php` | 3 | Product SST + loyalty point earning (`floor(subtotal/10)`), `100 pts = RM 10` redemption reducing total, invalid redemption blocks |
| `tests/Feature/PosCheckoutComplianceTest.php` | 2 | Item SST snapshot, `claim_token`, Cost + 8% floor & *Hutang* blocks, `save_as_draft` & Daily Issuance report excluding `CANCELLED` |
| `tests/Feature/MockMyInvoisLifecycleTest.php` | 3 | `VALID` UUID/Long ID/timestamp generation, simulator error toggle -> `INVALID` -> `resubmit` -> `VALID`, 72-hour cancellation pass (`<=72h`) & 422 block (`>72h`) |
| `tests/Feature/UblExportAndQrVerifyTest.php` | 3 | UBL 2.1 JSON & XML structure, PDF streaming + `pdf_download_count` increment, `/verify/{uuid}` PII masking & 404 |
| `tests/Feature/AdjustmentNotesTest.php` | 2 | Credit (`02`), Debit (`03`), Refund (`04`) notes linking `original_lhdn_uuid`, stock/Hutang adjustments, UBL `BillingReference`, excess credit & ineligible parent rejections |
| `tests/Feature/SelfServiceEinvoicePortalTest.php` | 2 | Public `/claim/{token}` tax validation, closed/duplicate claim blocks, staff approve -> `VALID` e-Invoice & reject with reason |
| `tests/Feature/MonthlyConsolidationBatchTest.php` | 1 | Monthly batcher filtering, double-batch prevention, `EI00000000010`/`004` totals, batch UBL 2.1 JSON/XML export |
| `tests/Feature/ExpenseCrudAndPnlTest.php` | 2 | Owner expense create/edit/delete + Cashier block, LHDN-accurate P&L (excludes `CANCELLED`/`INVALID`/`DRAFT`, separates SST, applies `02`/`03`/`04`), period filter & Chart.js canvases |
| `tests/Feature/EsgMetricsTest.php` | 1 | Exact `sheets_saved`, `rm_printing_saved`, `co2_kg_avoided`, `trees_preserved`, `fuel_rm_per_delivery` math + zero-delivery case + dashboard widget |
| `tests/Feature/AiProjectEstimatorTest.php` | 1 | `POST /pos/parse-ai-order` `mode=estimator` active-catalog filtering, tag-stripped `project_summary`, backward-compatible `direct` mode & 422 invalid mode |

### 8.2 Known Host & Live-Demo Prerequisites
1. **Storage Symlink (`public/storage`):** Ensure `php artisan storage:link` is linked properly on the host machine so uploaded/retrieved product images (`storage/app/public/products/...`) render in the browser via `/storage/products/...`.
2. **File Cache & Session Drivers on Demo Host:** Set `CACHE_STORE=file` and `SESSION_DRIVER=file` (or keep `database` only after verifying `cache` and `sessions` tables exist in your `.env` MySQL database) so image search 24-hour caching and login sessions never fail on missing cache tables.
3. **Windows TLS (`HTTP_VERIFY_SSL`):** On Windows XAMPP/Laragon without an updated `curl.cainfo` CA bundle configured in `php.ini`, outbound `Http` calls to Groq, Gemini, Telegram, or Openverse/Pixabay/Pexels may fail SSL verification; set `HTTP_VERIFY_SSL=false` in local `.env` ONLY if local CA certs are unavailable (keep `true` in production and tests).
4. **PHP Extensions (`ext-gd`, `ext-fileinfo`, `ext-dom`, `pdo_mysql`, `pdo_sqlite`):** `ext-gd` is required for DomPDF base64 PNG QR rendering (`QRGdImagePNG`, automatically falling back to SVG if missing); `ext-fileinfo` (`finfo`) and `ext-dom` (`DOMDocument`) are required for retrieved image MIME inspection and UBL XML export.
5. **Optional API Keys in `.env`:**
   - Openverse works anonymously out of the box (`OPENVERSE_API_TOKEN` optional).
   - Add `PIXABAY_API_KEY` and/or `PEXELS_API_KEY` for secondary image search failover.
   - Add `GROQ_API_KEY`, `GEMINI_API_KEY`, `TELEGRAM_BOT_TOKEN`, and `TELEGRAM_CHAT_ID` to demo AI POS/Insights, Vision SKU Scanner, and Telegram PDF dispatch.
6. **Sandbox Note & Host Commands:** Sandboxed execution cannot bootstrap `vendor/autoload.php` under Windows ACLs, so run test & formatting verification directly on the host PowerShell terminal:
   ```powershell
   php artisan config:clear
   php artisan test
   vendor/bin/pint --test
   ```
7. **Shared Aiven MySQL Guard:** Never run `migrate:fresh`, `migrate:reset`, `db:wipe`, or unapproved destructive SQL against the shared Aiven MySQL database. Run `php artisan db:seed --class=DemoShowcaseSeeder` only against an intentional demo/staging database.
