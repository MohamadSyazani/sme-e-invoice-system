# SME E-Invoice System — AI Developer & Architecture Guidelines (`AGENTS.md`)

## 1. Project Context
* **System Name:** SME E-Invoice System (AI-Assisted POS, Hardware Inventory, Financial Ledger, ESG Analytics & Local LHDN MyInvois Simulator)
* **Domain:** Malaysian Hardware Retail SMEs (cement, PVC pipes, plumbing supplies, electrical, paint, fasteners, and tools).
* **Course:** BITU 3923 Workshop II (BITS) — Universiti Teknikal Malaysia Melaka (UTeM), Group K07.
* **Theme:** Track 2 — SME 4.0 & Green Transition
* **Target Completion:** December 2026

## 2. Live Technical Stack & Database
* **Backend:** PHP `^8.3`, Laravel `^13.17` (MVC + `app/Contracts/` + `app/Services/`).
* **Frontend:** Laravel Blade (`resources/views/`), Bootstrap 5.3 & Bootstrap Icons 1.11 (CDN), Chart.js 4.4 (MIT CDN), Vanilla JS (Vite + Tailwind CSS available in `package.json` if needed, not required at runtime).
* **Packages (`composer.json`):** `barryvdh/laravel-dompdf` (`^3.1`), `chillerlan/php-qrcode` (`^6.0`), `google-gemini-php/client` (`^2.8`); dev: `phpunit/phpunit` (`^12.5.12`), `laravel/pint` (`^1.27`), `mockery/mockery`, `fakerphp/faker`, `laravel/pail`.
* **Production Database (Shared Aiven Cloud MySQL):** 11 core tables managed via guarded, additive migrations (`database/migrations/`):
  `users`, `user_login_logs`, `failed_login_attempts`, `supplier_profiles`, `products`, `customers`, `orders`, `order_items`, `einvoice_requests`, `shop_expenses`, `consolidated_batches`.
* **Test Database (`phpunit.xml`):** Ephemeral SQLite `:memory:` (`RefreshDatabase`) with `TELEGRAM_BOT_TOKEN=""` and `TELEGRAM_CHAT_ID=""` (`force="true"`) so tests never touch Aiven Cloud MySQL or send live Telegram messages.

## 3. External AI & Integration Boundaries
1. **Groq Chat Completions (`openai/gpt-oss-20b` via `App\Services\AiOrderParserService`):**
   * **POS Direct Order Parsing Only (`POST /pos/parse-ai-order`):** Parses explicit Malay, English, or WhatsApp material/item lists into active catalog cart items (`product_id`, `qty`, `sale_mode` `BASE`/`BULK`) and reports missing or out-of-stock requests in `unavailable_items` (shown via `#aiAssistantResultModal`).
   * Does **not** perform project bundle estimation or dashboard restock/business insights.
2. **Google Gemini Vision REST (`gemini-2.5-flash` via `App\Services\GeminiVisionService`):**
   * **Inventory Photo Scanner (`POST /products/scan`, `throttle:10,1`):** Owner-only photo scan extracting `name`, `category`, `sku`, and `unit_type` (`PIECE`, `BAG`, `KG`, `METER`, `BOX`, `TIN`, `ROLL`, `SET`) with an `is_hardware` guardrail rejecting non-hardware photos.
3. **Optional Stock-Image Search & 3-Tier Image Fallback:**
   * `App\Contracts\ImageSearchProviderInterface` (`OpenverseImageProvider`, `PixabayImageProvider`, `PexelsImageProvider`) via `ProductImageRetrieverService` and `ProductImageDownloaderService` (`DnsHostResolver`).
   * Product thumbnail resolution (`Product::getDisplayImageUrlAttribute`) uses local stored images (`storage/app/public/`) and falls back to category SVGs in `public/images/categories/*.svg` (`cement.svg`, `plumbing.svg`, `electrical.svg`, `paint.svg`, `tools.svg`, `default.svg`).
4. **Local LHDN MyInvois Simulator (`App\Contracts\MyInvoisGatewayInterface` -> `App\Services\MockMyInvoisService`):**
   * Bound in `AppServiceProvider`; works with `UblBuilderService` (UBL 2.1 JSON/XML) and `InvoicePdfService` (`barryvdh/laravel-dompdf`) to simulate statutory LHDN clearance (`lhdn_uuid`, `lhdn_status`, `lhdn_qr_url`, `lhdn_validated_at`) locally without external X.509 certificates.
5. **Telegram Bot API (Outbound-Only via `App\Services\TelegramDispatchService`):**
   * Sends A4 PDF e-invoices (`sendDocument`) automatically after `POST /pos/checkout` and manually via `POST /orders/{id}/send-telegram`, skipping `DRAFT` and `INVALID` orders. There are **no** inbound Telegram webhooks.

## 4. Implemented 5-Module Architecture

### Module 1: User Access, Security Hardening, Audit & Supplier Config
* **Tables / Models:** `users` (`User`), `user_login_logs` (`UserLoginLog`), `failed_login_attempts` (`FailedLoginAttempt`), `supplier_profiles` (`SupplierProfile`).
* **Controllers & Middleware:** `AuthController`, `ProfileController`, `StaffController`, `SupplierProfileController`; middleware `EnsureUserIsActive` (`active`), `EnsurePasswordIsChanged` (`password.changed`), `OwnerAccess`.
* **Features:**
  * Login (`POST /login`, `throttle:10,1`) with `ACTIVE`/`INACTIVE` gating, failed login tracking (`UNKNOWN_USERNAME`, `WRONG_PASSWORD`, `INACTIVE_ACCOUNT`), and a 5-attempt / 60-second lockout countdown.
  * Forced first-login and Owner-reset password change (`must_change_password` + `EnsurePasswordIsChanged`), mid-session deactivation kickout (`EnsureUserIsActive`), and self-service `/profile` updates (`ProfileController`).
  * Owner Staff CRUD (`StaffController`) with smart delete (permanent delete only when 0 linked `orders` and 0 linked `shop_expenses`; otherwise blocked for LHDN/financial audit retention with Deactivate guidance).
  * Dual-tab Security Audit Report (`GET /staff/audit-report`: `user_login_logs` & `failed_login_attempts`) with parsed Browser/OS and CSV formula-injection escaping, plus Supplier Tax Profile config (`/settings/supplier`: `TIN`, `BRN`, `SST`, `MSIC 47520`, RM 100 auto-e-invoice threshold, validation simulator toggles).

### Module 2: Hardware Product Inventory, Cashier Catalog & AI Vision Scanner
* **Table / Model:** `products` (`Product`).
* **Controller & Services:** `ProductController`, `GeminiVisionService`, `ProductImageRetrieverService`, `ProductImageDownloaderService`.
* **Features:**
  * Owner dual-pricing CRUD (`supplier_cost_price`, `retail_selling_price >= supplier_cost_price`, +8% minimum safe price floor), *Pecah Pukal* bulk-to-base conversion, GRN restocking (`POST /products/{product}/restock`), low-stock alerts (`stock_quantity <= low_stock_threshold`), soft archive/restore (`ACTIVE`/`ARCHIVED`), and Valuation & Tax Report (`GET /products/report`).
  * **Cashier Read-Only Catalog (`GET /products`):** Selects non-cost columns only, hiding supplier cost, +8% floor/margin, and Owner action buttons.
  * **AI Photo Scanner & 3-Tier Image Fallback:** Gemini Vision (`POST /products/scan`) + stock-image import + `public/images/categories/*.svg`.

### Module 3: Customer Tax Directory, Loyalty & Self-Service E-Invoice Portal
* **Tables / Models:** `customers` (`Customer`), `einvoice_requests` (`EinvoiceRequest`).
* **Controllers & Services:** `CustomerController`, `EinvoiceRequestController`, `PublicEinvoiceRequestController`, `MalaysianTaxIdValidator`, `LoyaltyService`.
* **Features:**
  * Default `Walk-In Customer` (`lhdn_tin = 'EI00000000010'`, cannot be deleted/archived), `MalaysianTaxIdValidator` (`TIN`, `BRN`, `NRIC`, `PASSPORT`, `ARMY`), contractor *Hutang* credit limit tracking & debt repayment (`POST /customers/{customer}/repay`), and Customer Compliance Report (`GET /customers/report`).
  * **Loyalty Program (`LoyaltyService`):** Earns **1 point per RM 10 spent** (`FLOOR(subtotal / 10)`) and redeems in multiples of 100 (`100 pts = RM 10.00` discount).
  * **Public Self-Service Claim Portal (`/claim/{token}`):** Throttled (`throttle:20,1`) walk-in buyer tax submission reviewed by staff (`/customers/einvoice-requests`).

### Module 4: Smart AI POS, Local MyInvois Simulator & Adjustment Notes
* **Tables / Models:** `orders` (`Order`), `order_items` (`OrderItem`).
* **Controllers, Requests & Services:** `PosController`, `InvoiceController`, `AdjustmentNoteController`, `PublicVerificationController`, `CheckoutRequest`, `CheckoutService`, `AiOrderParserService`, `MockMyInvoisService`, `AdjustmentNoteService`, `UblBuilderService`, `InvoicePdfService`, `TelegramDispatchService`.
* **Features:**
  * POS checkout (`POST /pos/checkout`) with Groq direct item-list parsing (`POST /pos/parse-ai-order`), historical margin lock (`recorded_cost_price`, `recorded_selling_price` in `order_items`), stock deduction, loyalty earn/redeem, and LHDN auto-e-invoice threshold (`>= RM 100` or B2B/toggled).
  * `DRAFT` -> `VALID`/`INVALID` MyInvois lifecycle, resubmission (`POST /invoice/{order}/resubmit`), strict **72-hour cancellation lock** (`POST /invoice/{order}/cancel`), **Credit (`02`), Debit (`03`), and Refund (`04`) Notes** (`/invoice/{order}/adjust`), UBL 2.1 JSON/XML download, inline SVG QR (`chillerlan/php-qrcode`), public `/verify/{uuid}` verification page, Lorry Delivery Order (unpriced DO), and outbound Telegram PDF dispatch.

### Module 5: Operating Expenses, LHDN P&L, Chart.js, Consolidation & Green ESG
* **Tables / Models:** `shop_expenses` (`ShopExpense`), `consolidated_batches` (`ConsolidatedBatch`), plus aggregations on `orders`, `order_items`, `products`, `customers`, `einvoice_requests`, `user_login_logs`.
* **Controllers & Services:** `DashboardController`, `ExpenseController`, `ConsolidatedEinvoiceController`, `FinancialReportService`, `ConsolidatedEinvoiceService`, `EsgMetricsService`.
* **Features:**
  * Operating Expenses CRUD (`POST /dashboard/expenses`, `PUT /expenses/{expense}`, `DELETE /expenses/{expense}`).
  * Period-filtered LHDN-accurate P&L (`FinancialReportService`) excluding `CANCELLED`, `INVALID`, and `DRAFT` orders, separating SST tax from Net Revenue, and applying Credit (`02`) / Refund (`04`) notes:
    * `Net Sales Revenue = SUM(sign * (total_amount - tax_amount))`
    * `Locked Total COGS = SUM(quantity * recorded_cost_price)` (on document type `01`)
    * `Gross Profit = Net Sales Revenue - Locked Total COGS`
    * `Net Profit = Gross Profit - SUM(shop_expenses.amount)`
  * Chart.js 4.4 graphs (6-Month Revenue vs. COGS vs. OpEx and Top-Selling Hardware Categories), LHDN compliance breakdown, CSV ledger export (`GET /dashboard/export-csv`), Monthly Consolidated E-Invoice Batcher (`/consolidation`, `EI00000000010` / Class `004` with 7-day deadline banner), and Track 2 Green ESG metrics (`config/esg.php` + `EsgMetricsService`).

## 5. Strict UI, Database & Code Quality Guardrails
* **UI Modals & Safe DOM:** Always use the global Bootstrap 5 `#appConfirmModal` and `#appFeedbackModal` defined in `resources/views/layouts/admin.blade.php` — **never** use native browser `confirm()` or `alert()`, and **never** inject dynamic or LLM text via raw `innerHTML` (use `textContent` or `createElement` + Blade `{{ }}` escaping).
* **Layout Shell:** Maintain the sticky `100vh` desktop sidebar (`@media (min-width: 992px)` `.app-sidebar`) and mobile Bootstrap Offcanvas drawer (`#mobileMenu`) in `resources/views/layouts/admin.blade.php`.
* **Database Safety:** Write guarded, additive-only migrations (`Schema::hasTable` / `Schema::hasColumn`). **Never** run `migrate:fresh`, `migrate:refresh`, `migrate:reset`, or `db:wipe` against the shared Aiven Cloud MySQL database.
* **Secrets & Config:** Never commit `.env` or API keys, and never call `env()` outside `config/` (`config/services.php`, `config/esg.php`).
* **Pre-Commit Checks:** Always run `vendor/bin/pint --test` and `php artisan test` before committing on a feature branch.
